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

        // 1. Email addresses
        $masked = (string) preg_replace_callback(
            '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',
            fn (array $match): string => $this->tokenFor('EMAIL', $match[0]),
            $text,
        );

        // 2. Indonesian phone / WhatsApp numbers (+62, 62, 08)
        $masked = $this->replace(
            $masked,
            '/(?<!\d)(?:\+62|62|0)8[1-9](?:[\s.\-]?\d){6,11}(?!\d)/',
            'PHONE',
        );

        // 3. Indonesian NIK (16 consecutive digits) — mask before bank account patterns
        $masked = $this->replace(
            $masked,
            '/(?<!\d)\d{16}(?!\d)/',
            'NIK',
        );

        // 4. Bank / e-wallet account numbers with explicit labels or Indonesian bank names
        $masked = (string) preg_replace_callback(
            '/\b((?:no\.?\s*)?(?:rek(?:ening)?|account|a\/n|bca|bni|bri|mandiri|bsi|cimb|permata|danamon|jago|seabank|blu)\b[^\d\n]{0,12})(\d[\d\s.\-]{6,22}\d)\b/i',
            function (array $match): string {
                $number = trim($match[2], " \t\n\r\0\x0B.-");

                return $match[1].$this->tokenFor('ACCOUNT', $number);
            },
            $masked,
        );

        // 5. Unlabeled account numbers: 10–16 consecutive digits
        $masked = $this->replace(
            $masked,
            '/(?<!\d)\d{10,16}(?!\d)/',
            'ACCOUNT',
        );

        return $masked;
    }

    /**
     * Restore masked tokens back to original values locally.
     *
     * @param  array<string, string>|null  $tokenMap
     */
    public function unmask(string $text, ?array $tokenMap = null): string
    {
        $map = $tokenMap ?? $this->tokens;

        return $map === []
            ? $text
            : strtr($text, $map);
    }

    /**
     * Unmask semua string di dalam struktur array secara rekursif.
     *
     * @param  array<mixed>  $data
     * @param  array<string, string>|null  $tokenMap
     * @return array<mixed>
     */
    public function unmaskArray(array $data, ?array $tokenMap = null): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result[$key] = $this->unmaskArray($value, $tokenMap);

                continue;
            }

            $result[$key] = is_string($value) ? $this->unmask($value, $tokenMap) : $value;
        }

        return $result;
    }

    /**
     * Recursively unmask strings or nested arrays.
     *
     * @param  array<string, string>|null  $tokenMap
     */
    public function unmaskRecursive(mixed $data, ?array $tokenMap = null): mixed
    {
        if (is_string($data)) {
            return $this->unmask($data, $tokenMap);
        }

        if (is_array($data)) {
            return $this->unmaskArray($data, $tokenMap);
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public function tokenMap(): array
    {
        return $this->tokens;
    }

    /**
     * Ambil daftar nilai asli berdasarkan tipe token (mis. 'EMAIL', 'PHONE') sesuai urutan kemunculan.
     *
     * @return list<string>
     */
    public function tokensByType(string $type): array
    {
        $prefix = '['.strtoupper($type).'_';
        $values = [];

        foreach ($this->tokens as $token => $original) {
            if (str_starts_with($token, $prefix)) {
                $values[] = $original;
            }
        }

        return $values;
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
