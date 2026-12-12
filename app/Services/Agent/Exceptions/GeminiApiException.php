<?php

namespace App\Services\Agent\Exceptions;

use RuntimeException;

class GeminiApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $statusCode = null,
        public readonly ?array $responseBody = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode ?? 0, $previous);
    }

    public static function missingApiKey(): self
    {
        return new self(
            'GEMINI_API_KEY belum diisi di file .env. Masukkan kunci Google Gemini API terlebih dahulu untuk menjalankan agen AI SONEX.'
        );
    }

    public static function requestFailed(int $statusCode, ?array $body = null): self
    {
        $apiMessage = data_get($body, 'error.message');

        $message = match ($statusCode) {
            401, 403 => 'Autentikasi Gemini API ditolak. Periksa kembali GEMINI_API_KEY Anda di file .env.',
            429 => 'Kuota atau batas permintaan Gemini API tercapai sementara. Coba lagi beberapa saat lagi.',
            default => $apiMessage
                ? "Permintaan ke Gemini API gagal (HTTP {$statusCode}): {$apiMessage}"
                : "Permintaan ke Gemini API gagal dengan kode HTTP {$statusCode}.",
        };

        return new self($message, $statusCode, $body);
    }

    public static function invalidResponse(string $reason, ?array $body = null): self
    {
        return new self("Respons Gemini API tidak valid: {$reason}", null, $body);
    }
}
