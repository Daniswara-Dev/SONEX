<?php

namespace App\Services\Agent;

use App\Services\Agent\Exceptions\GeminiApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class GeminiClient
{
    private const MAX_RETRIES = 2;

    /**
     * Send a generateContent request to the real Google Gemini REST API.
     *
     * @param  array<int, array<string, mixed>>  $contents
     * @param  array<int, array<string, mixed>>  $functionDeclarations
     * @param  array<string, mixed>  $generationConfig
     * @param  array<string, mixed>|null  $toolConfig
     * @return array{
     *     raw: array<string, mixed>,
     *     candidate_content: array<string, mixed>,
     *     function_calls: array<int, array{name: string, args: array<string, mixed>}>,
     *     text: string,
     *     finish_reason: ?string,
     *     usage: array<string, mixed>
     * }
     */
    public function generateContent(
        string $systemInstruction,
        array $contents,
        array $functionDeclarations = [],
        array $generationConfig = [],
        ?array $toolConfig = null,
    ): array {
        $apiKey = (string) config('sonex.gemini.api_key');

        if (blank($apiKey)) {
            throw GeminiApiException::missingApiKey();
        }

        $baseUrl = rtrim((string) config('sonex.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = (string) config('sonex.gemini.model', 'gemini-2.5-flash');
        $timeout = (int) config('sonex.gemini.timeout', 45);
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => $contents,
            'generationConfig' => array_merge([
                'temperature' => 0.2,
            ], $generationConfig),
        ];

        if ($functionDeclarations !== []) {
            $payload['tools'] = [
                [
                    'functionDeclarations' => array_values($functionDeclarations),
                ],
            ];

            $payload['toolConfig'] = $toolConfig ?? [
                'functionCallingConfig' => [
                    'mode' => 'AUTO',
                ],
            ];
        }

        $response = $this->sendWithRetry($endpoint, $apiKey, $payload, $timeout);
        $body = $response->json();

        if (! is_array($body)) {
            throw GeminiApiException::invalidResponse('Body respons bukan JSON.');
        }

        $candidate = data_get($body, 'candidates.0');

        if (! is_array($candidate)) {
            $blockReason = data_get($body, 'promptFeedback.blockReason');
            $reason = $blockReason
                ? "Prompt diblokir oleh safety filter ({$blockReason})."
                : 'Tidak ada kandidat respons yang dikembalikan.';

            throw GeminiApiException::invalidResponse($reason, $body);
        }

        $content = data_get($candidate, 'content', ['role' => 'model', 'parts' => []]);
        $parts = is_array(data_get($content, 'parts')) ? $content['parts'] : [];

        $functionCalls = [];
        $textSegments = [];

        foreach ($parts as $part) {
            if (! is_array($part)) {
                continue;
            }

            if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                $callName = (string) ($part['functionCall']['name'] ?? '');
                $callArgs = $part['functionCall']['args'] ?? [];

                if ($callName !== '') {
                    $functionCalls[] = [
                        'name' => $callName,
                        'args' => is_array($callArgs) ? $callArgs : [],
                    ];
                }
            }

            // Skip internal thinking parts if Gemini 2.5 returns thought: true
            if (isset($part['text']) && is_string($part['text']) && empty($part['thought'])) {
                $textSegments[] = $part['text'];
            }
        }

        return [
            'raw' => $body,
            'candidate_content' => [
                'role' => (string) ($content['role'] ?? 'model'),
                'parts' => $parts,
            ],
            'function_calls' => $functionCalls,
            'text' => trim(implode("\n", $textSegments)),
            'finish_reason' => data_get($candidate, 'finishReason'),
            'usage' => is_array(data_get($body, 'usageMetadata')) ? $body['usageMetadata'] : [],
        ];
    }

    /**
     * Convenience helper for structured JSON generation (also reusable by Phase 2 Brief Audit).
     *
     * @param  array<string, mixed>|null  $responseSchema
     * @return array<string, mixed>
     */
    public function generateJson(
        string $systemInstruction,
        string $userPrompt,
        ?array $responseSchema = null,
    ): array {
        $generationConfig = [
            'temperature' => 0.2,
            'responseMimeType' => 'application/json',
        ];

        if ($responseSchema !== null) {
            $generationConfig['responseSchema'] = $responseSchema;
        }

        $result = $this->generateContent(
            systemInstruction: $systemInstruction,
            contents: [
                [
                    'role' => 'user',
                    'parts' => [['text' => $userPrompt]],
                ],
            ],
            generationConfig: $generationConfig,
        );

        $decoded = $this->decodeJsonText($result['text']);

        if (! is_array($decoded)) {
            throw GeminiApiException::invalidResponse('Output JSON terstruktur tidak dapat di-parse.', $result['raw']);
        }

        return $decoded;
    }

    /**
     * Decode JSON even if wrapped in markdown code fences.
     *
     * @return array<string, mixed>|null
     */
    public function decodeJsonText(string $text): ?array
    {
        $trimmed = trim($text);

        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/```(?:json)?\s*(\{.*\}|\[.*\])\s*```/s', $trimmed, $matches)) {
            $trimmed = $matches[1];
        }

        $decoded = json_decode($trimmed, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendWithRetry(string $endpoint, string $apiKey, array $payload, int $timeout): \Illuminate\Http\Client\Response
    {
        $attempt = 0;

        while (true) {
            try {
                $response = Http::timeout($timeout)
                    ->acceptJson()
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post($endpoint, $payload);
            } catch (ConnectionException $exception) {
                if ($attempt < self::MAX_RETRIES) {
                    $attempt++;
                    usleep($attempt * 400_000);
                    continue;
                }

                throw new GeminiApiException(
                    'Koneksi ke server Google Gemini API terputus atau timeout. Periksa koneksi internet Anda lalu coba lagi.',
                    null,
                    null,
                    $exception
                );
            }

            if ($response->successful()) {
                return $response;
            }

            $status = $response->status();
            $shouldRetry = in_array($status, [429, 503], true) && $attempt < self::MAX_RETRIES;

            if ($shouldRetry) {
                $attempt++;
                usleep($attempt * 450_000);
                continue;
            }

            throw GeminiApiException::requestFailed($status, $response->json());
        }
    }
}
