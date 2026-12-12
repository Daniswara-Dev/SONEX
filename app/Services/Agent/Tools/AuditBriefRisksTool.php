<?php

namespace App\Services\Agent\Tools;

use App\Enums\RiskLevel;

class AuditBriefRisksTool
{
    /**
     * Bobot skor risiko per tingkat keparahan red flag.
     */
    private const SEVERITY_WEIGHTS = [
        'low' => 5,
        'medium' => 15,
        'high' => 35,
    ];

    /**
     * Validasi & normalisasi hasil ekstraksi Gemini sebelum disimpan ke database.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public function normalize(array $raw): array
    {
        $redFlags = $this->normalizeRedFlags($raw['red_flags'] ?? []);
        $riskScore = $this->resolveRiskScore($raw['risk_score'] ?? null, $redFlags);

        return [
            'title' => $this->cleanString($raw['title'] ?? null, 200),
            'client_name' => $this->cleanString($raw['client_name'] ?? null, 150),
            'client_email' => $this->cleanEmail($raw['client_email'] ?? null),
            'base_budget' => $this->parseRupiah($raw['base_budget'] ?? 0),
            'max_revisions' => $this->parseMaxRevisions($raw['max_revisions'] ?? null),
            'deadline' => $this->parseDeadline($raw['deadline'] ?? null),
            'scope_items' => $this->normalizeScopeItems($raw['scope_items'] ?? []),
            'red_flags' => $redFlags,
            'risk_score' => $riskScore,
            'risk_level' => RiskLevel::fromScore($riskScore),
            'audit_summary' => $this->cleanString($raw['audit_summary'] ?? null, 1200),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $redFlags
     */
    public function deriveScore(array $redFlags): int
    {
        $score = 0;

        foreach ($redFlags as $flag) {
            $score += self::SEVERITY_WEIGHTS[$flag['severity']] ?? 0;
        }

        return min(100, $score);
    }

    /**
     * @return array<int, array{code: string, severity: string, title: string, explanation: string, recommendation: string}>
     */
    private function normalizeRedFlags(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $result = [];
        $index = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $this->cleanString($item['title'] ?? null, 180);

            if ($title === '') {
                continue;
            }

            $index++;
            $severity = strtolower((string) ($item['severity'] ?? 'medium'));
            $severity = array_key_exists($severity, self::SEVERITY_WEIGHTS) ? $severity : 'medium';
            $code = strtoupper((string) preg_replace('/[^A-Za-z0-9_]+/', '_', (string) ($item['code'] ?? '')));
            $code = trim($code, '_') !== '' ? trim($code, '_') : 'FLAG_'.$index;

            $result[] = [
                'code' => mb_substr($code, 0, 60),
                'severity' => $severity,
                'title' => $title,
                'explanation' => $this->cleanString($item['explanation'] ?? null, 600),
                'recommendation' => $this->cleanString($item['recommendation'] ?? null, 600),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array{title: string, description: string}>
     */
    private function normalizeScopeItems(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $result = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $this->cleanString($item['title'] ?? null, 200);

            if ($title === '') {
                continue;
            }

            $result[] = [
                'title' => $title,
                'description' => $this->cleanString($item['description'] ?? null, 600),
            ];

            if (count($result) >= 20) {
                break;
            }
        }

        return $result;
    }

    /**
     * @param  array<int, array{severity: string}>  $redFlags
     */
    private function resolveRiskScore(mixed $provided, array $redFlags): int
    {
        $score = is_numeric($provided)
            ? max(0, min(100, (int) round((float) $provided)))
            : 0;

        return max($score, $this->deriveScore($redFlags));
    }

    private function cleanString(mixed $value, int $maxLength): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        $text = trim((string) $value);

        return mb_substr($text, 0, $maxLength);
    }

    private function cleanEmail(mixed $value): string
    {
        $email = strtolower($this->cleanString($value, 180));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    private function parseRupiah(mixed $value): int
    {
        if (is_int($value) || is_float($value)) {
            return max(0, (int) $value);
        }

        if (is_string($value)) {
            // "Rp2.000.000" / "2.000.000,-" / "IDR 2,000,000" -> 2000000
            $digits = (string) preg_replace('/\D+/', '', $value);

            return $digits === '' ? 0 : (int) $digits;
        }

        return 0;
    }

    private function parseMaxRevisions(mixed $value): int
    {
        if (! is_numeric($value)) {
            return 2;
        }

        return max(0, min(99, (int) $value));
    }

    private function parseDeadline(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        $timestamp = strtotime($value);

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }
}
