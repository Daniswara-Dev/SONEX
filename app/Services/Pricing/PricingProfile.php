<?php

namespace App\Services\Pricing;

use App\Models\Project;
use App\Models\User;

final class PricingProfile
{
    /**
     * @param  array<string, array{key: string, label: string, description: string, base_fee: ?int, included_hours: float}>  $taskCategories
     * @param  array{low: float, medium: float, high: float}  $complexityMultipliers
     */
    public function __construct(
        public readonly int $minimumAddonFee,
        public readonly array $taskCategories,
        public readonly array $complexityMultipliers,
        public readonly bool $allowManualAdjustment,
        public readonly int $legacyHourlyRate,
        public readonly bool $hasCustomPricingConfig,
    ) {}

    public static function fromUser(?User $user): self
    {
        $defaultCategories = (array) config('sonex.pricing.task_categories', []);
        $defaultMultipliers = (array) config('sonex.pricing.complexity_multipliers', [
            'low' => 1.0,
            'medium' => 1.25,
            'high' => 1.5,
        ]);
        $defaultMinFee = max(0, (int) config('sonex.pricing.default_minimum_addon_fee', 250000));
        $defaultHourly = max(10000, (int) config('sonex.pricing.default_hourly_rate', 150000));

        $rawConfig = is_array($user?->pricing_config) ? $user->pricing_config : [];
        $hasCustom = $rawConfig !== [];

        $minimumAddonFee = array_key_exists('minimum_addon_fee', $rawConfig)
            ? max(0, (int) $rawConfig['minimum_addon_fee'])
            : $defaultMinFee;

        $allowManual = array_key_exists('allow_manual_adjustment', $rawConfig)
            ? (bool) $rawConfig['allow_manual_adjustment']
            : true;

        $userMultipliers = is_array($rawConfig['complexity_multipliers'] ?? null)
            ? $rawConfig['complexity_multipliers']
            : [];

        $multipliers = [
            'low' => self::clampMultiplier($userMultipliers['low'] ?? $defaultMultipliers['low'] ?? 1.0, 0.5, 3.0),
            'medium' => self::clampMultiplier($userMultipliers['medium'] ?? $defaultMultipliers['medium'] ?? 1.25, 0.5, 3.5),
            'high' => self::clampMultiplier($userMultipliers['high'] ?? $defaultMultipliers['high'] ?? 1.5, 0.5, 4.0),
        ];

        $userCategories = is_array($rawConfig['task_categories'] ?? null)
            ? $rawConfig['task_categories']
            : [];

        $categories = [];
        foreach ($defaultCategories as $key => $meta) {
            $userCat = $userCategories[$key] ?? null;

            if (is_array($userCat) && array_key_exists('base_fee', $userCat)) {
                $baseFee = $userCat['base_fee'] === null || $userCat['base_fee'] === ''
                    ? null
                    : max(0, (int) $userCat['base_fee']);
            } elseif (is_numeric($userCat)) {
                $baseFee = max(0, (int) $userCat);
            } else {
                $baseFee = isset($meta['base_fee']) ? max(0, (int) $meta['base_fee']) : null;
            }

            $categories[$key] = [
                'key' => (string) $key,
                'label' => (string) ($meta['label'] ?? $key),
                'description' => (string) ($meta['description'] ?? ''),
                'base_fee' => $baseFee,
                'included_hours' => max(1.0, (float) ($meta['included_hours'] ?? 4.0)),
            ];
        }

        $legacyHourly = (int) ($user?->hourly_rate ?: $defaultHourly);

        return new self(
            minimumAddonFee: $minimumAddonFee,
            taskCategories: $categories,
            complexityMultipliers: $multipliers,
            allowManualAdjustment: $allowManual,
            legacyHourlyRate: $legacyHourly,
            hasCustomPricingConfig: $hasCustom,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toToolSummary(): array
    {
        $categories = [];
        foreach ($this->taskCategories as $key => $cat) {
            $categories[$key] = [
                'label' => $cat['label'],
                'base_fee' => $cat['base_fee'],
                'base_fee_formatted' => $cat['base_fee'] !== null ? Project::formatRupiah($cat['base_fee']) : 'Perlu input manual',
                'included_hours' => $cat['included_hours'],
            ];
        }

        return [
            'model' => 'hybrid_task_based',
            'minimum_addon_fee' => $this->minimumAddonFee,
            'minimum_addon_fee_formatted' => Project::formatRupiah($this->minimumAddonFee),
            'complexity_multipliers' => $this->complexityMultipliers,
            'allow_manual_adjustment' => $this->allowManualAdjustment,
            'task_categories' => $categories,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSnapshot(): array
    {
        return [
            'model' => 'hybrid_task_based',
            'minimum_addon_fee' => $this->minimumAddonFee,
            'complexity_multipliers' => $this->complexityMultipliers,
            'allow_manual_adjustment' => $this->allowManualAdjustment,
            'task_categories' => array_map(
                fn (array $cat): array => [
                    'label' => $cat['label'],
                    'base_fee' => $cat['base_fee'],
                    'included_hours' => $cat['included_hours'],
                ],
                $this->taskCategories
            ),
            'legacy_hourly_rate' => $this->legacyHourlyRate,
            'captured_at' => now()->toIso8601String(),
        ];
    }

    private static function clampMultiplier(mixed $value, float $min, float $max): float
    {
        $numeric = is_numeric($value) ? (float) $value : $min;

        return round(max($min, min($max, $numeric)), 2);
    }
}
