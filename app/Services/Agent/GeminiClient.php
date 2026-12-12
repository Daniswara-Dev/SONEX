<?php

namespace App\Services\Agent;

use App\Services\Agent\Exceptions\GeminiApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GeminiClient
{
    private const MAX_RETRIES = 2;

    /** @var list<int> */
    private const RETRYABLE_STATUSES = [429, 500, 503];

    public function __construct(
        private ?string $apiKey = null,
        private ?string $model = null,
        private ?string $baseUrl = null,
        private ?int $timeout = null,
    ) {}

    public function ensureConfigured(): void
    {
        if (blank($this->resolvedApiKey())) {
            throw GeminiApiException::missingApiKey();
        }
    }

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
        $this->ensureConfigured();

        $apiKey = $this->resolvedApiKey();
        $baseUrl = rtrim($this->resolvedBaseUrl(), '/');
        $model = $this->resolvedModel();
        $timeout = $this->resolvedTimeout();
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

        $blockReason = data_get($body, 'promptFeedback.blockReason');
        if (is_string($blockReason) && $blockReason !== '') {
            throw GeminiApiException::blocked($blockReason, $body);
        }

        $candidate = data_get($body, 'candidates.0');
        if (! is_array($candidate)) {
            throw GeminiApiException::invalidResponse('Tidak ada kandidat respons yang dikembalikan.', $body);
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
     * Convenience helper for structured JSON generation (accepts string prompt or Gemini contents array).
     *
     * @param  string|array<int, array<string, mixed>>  $promptOrContents
     * @param  array<string, mixed>|null  $responseSchema
     * @return array<string, mixed>
     */
    public function generateJson(
        string $systemInstruction,
        string|array $promptOrContents,
        ?array $responseSchema = null,
    ): array {
        $contents = is_string($promptOrContents)
            ? [[
                'role' => 'user',
                'parts' => [['text' => $promptOrContents]],
            ]]
            : $promptOrContents;

        $generationConfig = [
            'temperature' => 0.2,
            'responseMimeType' => 'application/json',
        ];

        if ($responseSchema !== null) {
            $generationConfig['responseSchema'] = $responseSchema;
        }

        $result = $this->generateContent(
            systemInstruction: $systemInstruction,
            contents: $contents,
            generationConfig: $generationConfig,
        );

        return self::decodeJson(self::extractText($result));
    }

    /**
     * Extract text from either generateContent() normalized array or raw Gemini JSON response.
     *
     * @param  array<string, mixed>  $response
     */
    public static function extractText(array $response): string
    {
        $raw = is_array($response['raw'] ?? null) ? $response['raw'] : $response;

        $blockReason = data_get($raw, 'promptFeedback.blockReason');
        if (is_string($blockReason) && $blockReason !== '') {
            throw GeminiApiException::blocked($blockReason, $raw);
        }

        if (isset($response['text']) && is_string($response['text']) && trim($response['text']) !== '') {
            return $response['text'];
        }

        $parts = data_get($raw, 'candidates.0.content.parts', []);
        $text = '';

        foreach ((array) $parts as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text']) && empty($part['thought'])) {
                $text .= $part['text'];
            }
        }

        if (trim($text) === '') {
            $finishReason = (string) ($response['finish_reason'] ?? data_get($raw, 'candidates.0.finishReason', 'UNKNOWN'));

            throw GeminiApiException::emptyResponse($finishReason, $raw);
        }

        return $text;
    }

    /**
     * Strictly decode JSON from Gemini text output (strips markdown fences and extracts outer braces).
     *
     * @return array<string, mixed>
     */
    public static function decodeJson(string $raw): array
    {
        $text = trim($raw);

        if (str_starts_with($text, '```')) {
            $text = (string) preg_replace('/^```[a-zA-Z]*\s*/', '', $text);
            $text = (string) preg_replace('/\s*```$/', '', $text);
        }

        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $text = substr($text, $start, $end - $start + 1);
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            throw GeminiApiException::invalidJson($raw);
        }

        return $decoded;
    }

    /**
     * Leniently decode JSON text; returns null when output is plain text instead of JSON.
     *
     * @return array<string, mixed>|null
     */
    public function decodeJsonText(string $text): ?array
    {
        $trimmed = trim($text);

        if ($trimmed === '') {
            return null;
        }

        try {
            return self::decodeJson($trimmed);
        } catch (GeminiApiException) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendWithRetry(string $endpoint, string $apiKey, array $payload, int $timeout): Response
    {
        $attempt = 0;

        while (true) {
            try {
                $response = Http::timeout($timeout)
                    ->acceptJson()
                    ->asJson()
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

                throw GeminiApiException::timeout($exception->getMessage(), $exception);
            }

            if ($response->successful()) {
                return $response;
            }

            $status = $response->status();
            $shouldRetry = in_array($status, self::RETRYABLE_STATUSES, true) && $attempt < self::MAX_RETRIES;

            if ($shouldRetry) {
                $attempt++;
                usleep($attempt * 450_000);

                continue;
            }

            $decoded = $response->json();

            throw is_array($decoded)
                ? GeminiApiException::requestFailed($status, $decoded)
                : GeminiApiException::httpError($status, $response->body());
        }
    }

    private function resolvedApiKey(): string
    {
        return trim((string) ($this->apiKey ?? config('sonex.gemini.api_key', '')));
    }

    private function resolvedModel(): string
    {
        return (string) ($this->model ?? config('sonex.gemini.model', 'gemini-2.5-flash'));
    }

    private function resolvedBaseUrl(): string
    {
        return (string) ($this->baseUrl ?? config('sonex.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'));
    }

    private function resolvedTimeout(): int
    {
        return (int) ($this->timeout ?? config('sonex.gemini.timeout', 45));
    }
}
