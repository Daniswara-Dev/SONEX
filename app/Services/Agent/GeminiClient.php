<?php

namespace App\Services\Agent;

use App\Services\Agent\Exceptions\GeminiApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class GeminiClient
{
    private const RETRYABLE_STATUSES = [429, 500, 503];

    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private ?string $apiKey = null,
        private ?string $model = null,
        private ?string $baseUrl = null,
        private ?int $timeout = null,
    ) {
        $this->apiKey ??= (string) config('sonex.gemini.api_key');
        $this->model ??= (string) config('sonex.gemini.model', 'gemini-2.5-flash');
        $this->baseUrl ??= (string) config('sonex.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
        $this->timeout ??= (int) config('sonex.gemini.timeout', 45);
    }

    /**
     * Kirim satu giliran generateContent ke Gemini API.
     *
     * @param  array<int, array{role: string, parts: array<int, array<string, mixed>>}>  $contents
     * @param  array<int, array<string, mixed>>  $functionDeclarations
     * @param  array<string, mixed>  $generationConfig
     * @return array<string, mixed> Respons JSON mentah dari Gemini.
     */
    public function generateContent(
        string $systemInstruction,
        array $contents,
        array $functionDeclarations = [],
        array $generationConfig = [],
    ): array {
        $this->ensureConfigured();

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => $contents,
            'generationConfig' => array_merge(
                ['temperature' => 0.2],
                $generationConfig,
            ),
        ];

        if ($functionDeclarations !== []) {
            $payload['tools'] = [
                ['functionDeclarations' => $functionDeclarations],
            ];
        }

        $url = rtrim($this->baseUrl, '/').'/models/'.$this->model.':generateContent';

        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                $response = Http::withHeaders([
                    'x-goog-api-key' => $this->apiKey,
                ])
                    ->acceptJson()
                    ->asJson()
                    ->timeout($this->timeout)
                    ->post($url, $payload);
            } catch (ConnectionException $exception) {
                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw GeminiApiException::timeout($exception->getMessage());
                }

                $this->backoff($attempt);

                continue;
            }

            if ($response->successful()) {
                return (array) $response->json();
            }

            if (in_array($response->status(), self::RETRYABLE_STATUSES, true) && $attempt < self::MAX_ATTEMPTS) {
                $this->backoff($attempt);

                continue;
            }

            throw GeminiApiException::httpError($response->status(), $response->body());
        }
    }

    /**
     * Panggil Gemini dalam mode JSON dan kembalikan array hasil decode.
     *
     * @param  array<int, array{role: string, parts: array<int, array<string, mixed>>}>  $contents
     * @return array<string, mixed>
     */
    public function generateJson(string $systemInstruction, array $contents): array
    {
        $response = $this->generateContent(
            $systemInstruction,
            $contents,
            generationConfig: ['responseMimeType' => 'application/json'],
        );

        return self::decodeJson(self::extractText($response));
    }

    /**
     * @param  array<string, mixed>  $response
     */
    public static function extractText(array $response): string
    {
        $blockReason = data_get($response, 'promptFeedback.blockReason');

        if (is_string($blockReason) && $blockReason !== '') {
            throw GeminiApiException::blocked($blockReason);
        }

        $parts = data_get($response, 'candidates.0.content.parts', []);
        $text = '';

        foreach ((array) $parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }

        if (trim($text) === '') {
            $finishReason = (string) data_get($response, 'candidates.0.finishReason', 'UNKNOWN');

            throw GeminiApiException::emptyResponse($finishReason);
        }

        return $text;
    }

    /**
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

    public function ensureConfigured(): void
    {
        if (trim((string) $this->apiKey) === '') {
            throw GeminiApiException::missingApiKey();
        }
    }

    private function backoff(int $attempt): void
    {
        usleep(min(2000, 400 * $attempt) * 1000);
    }
}
