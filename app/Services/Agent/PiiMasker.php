<?php

namespace App\Services\Agent;

class PiiMasker
{
    /**
     * Mask sensitive PII (email, Indonesian phone/WA numbers, NIK, bank account numbers)
     * before sending raw text to external LLMs.
     *
     * @param  array<string, string>  $existingTokenMap  Optional token map to keep numbering consistent across multiple texts
     * @return array{masked_text: string, token_map: array<string, string>, masked_count: int}
     */
    public function mask(string $text, array $existingTokenMap = []): array
    {
        $tokenMap = $existingTokenMap;
        $reverseMap = array_flip($tokenMap);
        $counters = $this->seedCounters($tokenMap);
        $maskedCount = 0;

        $register = function (string $prefix, string $original) use (&$tokenMap, &$reverseMap, &$counters, &$maskedCount): string {
            if (isset($reverseMap[$original])) {
                return $reverseMap[$original];
            }

            $counters[$prefix] = ($counters[$prefix] ?? 0) + 1;
            $token = "[{$prefix}_{$counters[$prefix]}]";
            $tokenMap[$token] = $original;
            $reverseMap[$original] = $token;
            $maskedCount++;

            return $token;
        };

        $masked = $text;

        // 1. Email addresses
        $masked = (string) preg_replace_callback(
            '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/',
            fn (array $m) => $register('EMAIL', $m[0]),
            $masked
        );

        // 2. Indonesian NIK (16 consecutive digits)
        $masked = (string) preg_replace_callback(
            '/(?<!\d)\d{16}(?!\d)/',
            fn (array $m) => $register('NIK', $m[0]),
            $masked
        );

        // 3. Bank / e-wallet account numbers preceded by financial keywords
        $masked = (string) preg_replace_callback(
            '/\b((?:no\.?\s*)?(?:rek(?:ening)?|bca|bni|bri|mandiri|bsi|cimb|permata|danamon|jago|seabank|blu)\s*[:#\-]?\s*)(\d[\d\-\s]{7,18}\d)\b/i',
            fn (array $m) => $m[1].$register('ACCOUNT', trim($m[2])),
            $masked
        );

        // 4. Phone / WhatsApp numbers (+62, 628, 08, or international +XX formats)
        $masked = (string) preg_replace_callback(
            '/(?<!\d)(?:\+62|62|0)8[\d\-\s]{7,13}\d(?!\d)/',
            fn (array $m) => $register('PHONE', $m[0]),
            $masked
        );

        return [
            'masked_text' => $masked,
            'token_map' => $tokenMap,
            'masked_count' => $maskedCount,
        ];
    }

    /**
     * Restore masked PII tokens back to their original values locally.
     *
     * @param  array<string, string>  $tokenMap
     */
    public function unmask(string $text, array $tokenMap): string
    {
        if ($tokenMap === []) {
            return $text;
        }

        return strtr($text, $tokenMap);
    }

    /**
     * Recursively unmask strings within nested arrays.
     *
     * @param  array<string, string>  $tokenMap
     */
    public function unmaskRecursive(mixed $data, array $tokenMap): mixed
    {
        if ($tokenMap === []) {
            return $data;
        }

        if (is_string($data)) {
            return $this->unmask($data, $tokenMap);
        }

        if (is_array($data)) {
            $restored = [];
            foreach ($data as $key => $value) {
                $restored[$key] = $this->unmaskRecursive($value, $tokenMap);
            }

            return $restored;
        }

        return $data;
    }

    /**
     * @param  array<string, string>  $tokenMap
     * @return array<string, int>
     */
    private function seedCounters(array $tokenMap): array
    {
        $counters = [];

        foreach (array_keys($tokenMap) as $token) {
            if (preg_match('/^\[([A-Z]+)_(\d+)\]$/', $token, $matches)) {
                $prefix = $matches[1];
                $number = (int) $matches[2];
                $counters[$prefix] = max($counters[$prefix] ?? 0, $number);
            }
        }

        return $counters;
    }
}
