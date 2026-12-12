<?php

namespace App\Services\Agent\Exceptions;

use RuntimeException;

class GeminiApiException extends RuntimeException
{
    public static function missingApiKey(): self
    {
        return new self('GEMINI_API_KEY belum diisi di .env. Lengkapi kunci API terlebih dahulu sebelum menjalankan agen.');
    }

    public static function timeout(string $message): self
    {
        return new self('Koneksi ke Gemini API timeout: '.$message);
    }

    public static function httpError(int $status, string $body): self
    {
        $snippet = trim(mb_substr($body, 0, 400));

        return new self(sprintf('Gemini API mengembalikan HTTP %d. %s', $status, $snippet));
    }

    public static function blocked(string $reason): self
    {
        return new self('Permintaan diblokir oleh Gemini API dengan alasan: '.$reason);
    }

    public static function emptyResponse(string $finishReason): self
    {
        return new self('Gemini API tidak mengembalikan teks (finishReason: '.$finishReason.'). Coba ulangi dengan brief yang lebih jelas.');
    }

    public static function invalidJson(string $raw): self
    {
        return new self('Respons Gemini bukan JSON yang valid. Cuplikan: '.trim(mb_substr($raw, 0, 300)));
    }
}
