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
            'GEMINI_API_KEY belum diisi di file .env. Lengkapi kunci Google Gemini API terlebih dahulu sebelum menjalankan agen AI SONEX.'
        );
    }

    public static function timeout(string $message, ?\Throwable $previous = null): self
    {
        return new self('Koneksi ke Gemini API timeout: '.$message, null, null, $previous);
    }

    public static function httpError(int $status, string $body): self
    {
        $decoded = json_decode($body, true);
        $snippet = trim(mb_substr($body, 0, 400));

        return new self(
            sprintf('Gemini API mengembalikan HTTP %d. %s', $status, $snippet),
            $status,
            is_array($decoded) ? $decoded : null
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

    public static function blocked(string $reason, ?array $body = null): self
    {
        return new self('Permintaan diblokir oleh Gemini API dengan alasan: '.$reason, null, $body);
    }

    public static function emptyResponse(string $finishReason, ?array $body = null): self
    {
        return new self(
            'Gemini API tidak mengembalikan teks (finishReason: '.$finishReason.'). Coba ulangi dengan brief yang lebih jelas.',
            null,
            $body
        );
    }

    public static function invalidJson(string $raw, ?array $body = null): self
    {
        return new self(
            'Respons Gemini bukan JSON yang valid. Cuplikan: '.trim(mb_substr($raw, 0, 300)),
            null,
            $body
        );
    }

    public static function invalidResponse(string $reason, ?array $body = null): self
    {
        return new self("Respons Gemini API tidak valid: {$reason}", null, $body);
    }
}
