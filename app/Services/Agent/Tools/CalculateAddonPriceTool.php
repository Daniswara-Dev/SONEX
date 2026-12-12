<?php

namespace App\Services\Agent\Tools;

use App\Models\Project;
use App\Services\Agent\Contracts\AgentToolInterface;

class CalculateAddonPriceTool implements AgentToolInterface
{
    public function name(): string
    {
        return 'calculate_addon_price';
    }

    public function label(): string
    {
        return 'Menghitung estimasi biaya add-on secara deterministik';
    }

    public function declaration(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Menghitung biaya tambahan (add-on fee) dalam Rupiah secara deterministik berdasarkan estimasi jam kerja, tarif per jam freelancer, dan tingkat kompleksitas (low, medium, high). Wajib dipanggil sebelum create_approval_task ketika permintaan terdeteksi Out-of-Scope.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'estimated_hours' => [
                        'type' => 'NUMBER',
                        'description' => 'Total estimasi jam pengerjaan tambahan (contoh: 4 atau 5.5).',
                    ],
                    'hourly_rate' => [
                        'type' => 'INTEGER',
                        'description' => 'Tarif per jam freelancer dalam Rupiah penuh (contoh: 150000).',
                    ],
                    'complexity' => [
                        'type' => 'STRING',
                        'enum' => ['low', 'medium', 'high'],
                        'description' => 'Tingkat kompleksitas pekerjaan tambahan: low (1.0x), medium (1.25x), atau high (1.5x).',
                    ],
                    'line_items' => [
                        'type' => 'ARRAY',
                        'description' => 'Opsional: rincian per pekerjaan tambahan untuk pemecahan biaya pada invoice.',
                        'items' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'title' => [
                                    'type' => 'STRING',
                                    'description' => 'Nama pekerjaan tambahan.',
                                ],
                                'estimated_hours' => [
                                    'type' => 'NUMBER',
                                    'description' => 'Estimasi jam kerja khusus item ini.',
                                ],
                            ],
                            'required' => ['title', 'estimated_hours'],
                        ],
                    ],
                ],
                'required' => ['estimated_hours', 'complexity'],
            ],
        ];
    }

    public function execute(array $arguments, array $context = []): array
    {
        $estimatedHours = round(max(0.5, min(500.0, (float) ($arguments['estimated_hours'] ?? 1))), 2);

        /** @var Project|null $project */
        $project = $context['project'] ?? null;
        $userHourlyRate = (int) ($project?->user?->hourly_rate ?? 0);
        $argHourlyRate = (int) ($arguments['hourly_rate'] ?? 0);

        // Ground hourly rate in authenticated freelancer's DB rate card when available
        $hourlyRate = $userHourlyRate > 0
            ? $userHourlyRate
            : ($argHourlyRate > 0 ? $argHourlyRate : (int) config('sonex.pricing.default_hourly_rate', 150000));

        $complexity = strtolower((string) ($arguments['complexity'] ?? 'medium'));
        $multipliers = config('sonex.pricing.complexity_multipliers', [
            'low' => 1.0,
            'medium' => 1.25,
            'high' => 1.5,
        ]);

        if (! array_key_exists($complexity, $multipliers)) {
            $complexity = 'medium';
        }

        $multiplier = (float) $multipliers[$complexity];
        $rawAmount = (int) round($estimatedHours * $hourlyRate * $multiplier);
        $roundingIncrement = max(1, (int) config('sonex.pricing.rounding_increment', 50000));
        $recommendedFee = (int) (ceil($rawAmount / $roundingIncrement) * $roundingIncrement);

        $lineItems = $this->calculateLineItems(
            is_array($arguments['line_items'] ?? null) ? $arguments['line_items'] : [],
            $recommendedFee,
            $roundingIncrement
        );

        return [
            'estimated_hours' => $estimatedHours,
            'hourly_rate' => $hourlyRate,
            'hourly_rate_formatted' => Project::formatRupiah($hourlyRate),
            'complexity' => $complexity,
            'complexity_multiplier' => $multiplier,
            'raw_amount' => $rawAmount,
            'rounding_increment' => $roundingIncrement,
            'recommended_addon_fee' => $recommendedFee,
            'recommended_addon_fee_formatted' => Project::formatRupiah($recommendedFee),
            'formula_summary' => sprintf(
                '%s jam × %s × %sx = %s (dibulatkan ke %s)',
                rtrim(rtrim(number_format($estimatedHours, 2, '.', ''), '0'), '.'),
                Project::formatRupiah($hourlyRate),
                rtrim(rtrim(number_format($multiplier, 2, '.', ''), '0'), '.'),
                Project::formatRupiah($rawAmount),
                Project::formatRupiah($recommendedFee),
            ),
            'line_items' => $lineItems,
        ];
    }

    /**
     * Proportionally allocate the deterministic total fee across line items so the sum always matches.
     *
     * @param  array<int, mixed>  $rawItems
     * @return array<int, array{title: string, estimated_hours: float, fee: int, fee_formatted: string}>
     */
    private function calculateLineItems(array $rawItems, int $totalFee, int $roundingIncrement): array
    {
        $validItems = [];

        foreach ($rawItems as $item) {
            if (! is_array($item) || blank($item['title'] ?? null)) {
                continue;
            }

            $validItems[] = [
                'title' => trim((string) $item['title']),
                'estimated_hours' => max(0.5, (float) ($item['estimated_hours'] ?? 1)),
            ];
        }

        if ($validItems === []) {
            return [];
        }

        $totalItemHours = array_sum(array_column($validItems, 'estimated_hours'));
        $allocatedSum = 0;
        $result = [];
        $lastIndex = count($validItems) - 1;

        foreach ($validItems as $index => $item) {
            if ($index === $lastIndex) {
                $fee = max(0, $totalFee - $allocatedSum);
            } else {
                $proportion = $totalItemHours > 0 ? ($item['estimated_hours'] / $totalItemHours) : (1 / count($validItems));
                $rawShare = $totalFee * $proportion;
                $fee = (int) (round($rawShare / $roundingIncrement) * $roundingIncrement);
                $fee = min($fee, max(0, $totalFee - $allocatedSum));
                $allocatedSum += $fee;
            }

            $result[] = [
                'title' => $item['title'],
                'estimated_hours' => round($item['estimated_hours'], 2),
                'fee' => $fee,
                'fee_formatted' => Project::formatRupiah($fee),
            ];
        }

        return $result;
    }
}
