<?php

namespace App\Services\Agent;

class PiiMasker
{
    /**
     * Peta token => nilai asli, dipakai untuk unmask().
     *
     * @var array<string, string>
     */
    private array $tokens = [];

    /**
     * Peta "TIPE|nilai asli" => token agar nilai yang sama tidak menghasilkan token ganda.
     *
     * @var array<string, string>
     */
    private array $valueTokens = [];

    /**
     * @var array<string, int>
     */
    private array $counters = [
        'EMAIL' => 0,
        'PHONE' => 0,
        'NIK' => 0,
        'ACCOUNT' => 0,
    ];

    public function mask(string $text): string
    {
        if (trim($text) === '') {
            return $text;
        }

        $masked = preg_replace_callback(
            '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',
            fn (array $match): string => $this->tokenFor('EMAIL', $match[0]),
            $text,
        );

        $masked = $this->replace(
            (string) $masked,
            '/(?<!\d)(?:\+62|62|0)8[1-9](?:[\s.\-]?\d){6,11}(?!\d)/',
            'PHONE',
        );

        // NIK selalu 16 digit berurutan; mask sebelum pola rekening agar tidak salah klasifikasi.
        $masked = $this->replace(
            $masked,
            '/(?<!\d)\d{16}(?!\d)/',
            'NIK',
        );

        // Rekening dengan label: "Rek: 1234 5678 9012", "a/n ...", "account #...".
        $masked = (string) preg_replace_callback(
            '/\b(?:rek(?:ening)?|account|a\/n)\b([^\d\n]{0,10})(\d[\d\s.\-]{6,22}\d)/i',
            function (array $match): string {
                $number = trim($match[2], " \t\n\r\0\x0B.-");

                return $match[0] === $match[2]
                    ? $this->tokenFor('ACCOUNT', $number)
                    : str_replace($match[2], $this->tokenFor('ACCOUNT', $number), $match[0]);
            },
            $masked,
        );

        // Rekening tanpa label: 10-16 digit berurutan.
        $masked = $this->replace(
            $masked,
            '/(?<!\d)\d{10,16}(?!\d)/',
            'ACCOUNT',
        );

        return $masked;
    }

    public function unmask(string $text): string
    {
        return $this->tokens === []
            ? $text
            : strtr($text, $this->tokens);
    }

    /**
     * Unmask semua string di dalam struktur array secara rekursif.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public function unmaskArray(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result[$key] = $this->unmaskArray($value);

                continue;
            }

            $result[$key] = is_string($value) ? $this->unmask($value) : $value;
        }

        return $result;
    }

    /**
     * Ringkasan jumlah token per jenis, aman ditulis ke trace tanpa membocorkan PII.
     *
     * @return array<string, int>
     */
    public function summary(): array
    {
        return array_filter($this->counters, fn (int $count): bool => $count > 0);
    }

    public function tokenCount(): int
    {
        return count($this->tokens);
    }

    private function replace(string $text, string $pattern, string $type): string
    {
        return (string) preg_replace_callback(
            $pattern,
            fn (array $match): string => $this->tokenFor($type, trim($match[0])),
            $text,
        );
    }

    private function tokenFor(string $type, string $value): string
    {
        $key = $type.'|'.$value;

        if (isset($this->valueTokens[$key])) {
            return $this->valueTokens[$key];
        }

        $this->counters[$type]++;
        $token = '['.$type.'_'.$this->counters[$type].']';

        $this->tokens[$token] = $value;
        $this->valueTokens[$key] = $token;

        return $token;
    }
}
