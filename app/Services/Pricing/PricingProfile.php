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
        public readonly string $preset = 'developer',
        public readonly string $presetLabel = 'Developer / Tech',
    ) {}

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function availablePresets(): array
    {
        $presets = (array) config('sonex.pricing.profession_presets', []);

        if ($presets !== []) {
            return $presets;
        }

        return [
            'developer' => [
                'label' => 'Developer / Tech',
                'short_description' => 'Web, aplikasi, UI, fitur dinamis & integrasi API',
                'recommended_minimum_fee' => max(0, (int) config('sonex.pricing.default_minimum_addon_fee', 250000)),
                'categories' => (array) config('sonex.pricing.task_categories', []),
            ],
        ];
    }

    public static function resolvePresetKey(?string $candidate): string
    {
        $presets = self::availablePresets();
        $defaultPreset = (string) config('sonex.pricing.default_preset', 'developer');

        if (is_string($candidate) && array_key_exists($candidate, $presets)) {
            return $candidate;
        }

        if (array_key_exists($defaultPreset, $presets)) {
            return $defaultPreset;
        }

        return (string) array_key_first($presets);
    }

    /**
     * @return array<string, array{label: string, description: string, base_fee: ?int, included_hours: float}>
     */
    public static function categoriesForPreset(string $presetKey): array
    {
        $resolvedKey = self::resolvePresetKey($presetKey);
        $presets = self::availablePresets();
        $fallbackCategories = (array) config('sonex.pricing.task_categories', []);
        $presetCategories = (array) ($presets[$resolvedKey]['categories'] ?? []);

        $merged = [];
        $keys = array_keys($fallbackCategories !== [] ? $fallbackCategories : $presetCategories);

        foreach ($keys as $key) {
            $fallback = is_array($fallbackCategories[$key] ?? null) ? $fallbackCategories[$key] : [];
            $override = is_array($presetCategories[$key] ?? null) ? $presetCategories[$key] : [];

            $baseFee = array_key_exists('base_fee', $override)
                ? ($override['base_fee'] === null ? null : max(0, (int) $override['base_fee']))
                : (isset($fallback['base_fee']) ? max(0, (int) $fallback['base_fee']) : null);

            $merged[(string) $key] = [
                'label' => (string) ($override['label'] ?? $fallback['label'] ?? $key),
                'description' => (string) ($override['description'] ?? $fallback['description'] ?? ''),
                'base_fee' => $baseFee,
                'included_hours' => max(1.0, (float) ($override['included_hours'] ?? $fallback['included_hours'] ?? 4.0)),
            ];
        }

        return $merged;
    }

    public static function fromUser(?User $user): self
    {
        $defaultMultipliers = (array) config('sonex.pricing.complexity_multipliers', [
            'low' => 1.0,
            'medium' => 1.25,
            'high' => 1.5,
        ]);
        $defaultMinFee = max(0, (int) config('sonex.pricing.default_minimum_addon_fee', 250000));
        $defaultHourly = max(10000, (int) config('sonex.pricing.default_hourly_rate', 150000));

        $rawConfig = is_array($user?->pricing_config) ? $user->pricing_config : [];
        $hasCustom = $rawConfig !== [];

        $presets = self::availablePresets();
        $presetKey = self::resolvePresetKey(is_string($rawConfig['preset'] ?? null) ? $rawConfig['preset'] : null);
        $presetLabel = (string) ($presets[$presetKey]['label'] ?? 'Developer / Tech');
        $presetCategories = self::categoriesForPreset($presetKey);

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
        foreach ($presetCategories as $key => $meta) {
            $userCat = $userCategories[$key] ?? null;

            if (is_array($userCat) && array_key_exists('base_fee', $userCat)) {
                $baseFee = $userCat['base_fee'] === null || $userCat['base_fee'] === ''
                    ? null
                    : max(0, (int) $userCat['base_fee']);
            } elseif (is_numeric($userCat)) {
                $baseFee = max(0, (int) $userCat);
            } else {
                $baseFee = $meta['base_fee'];
            }

            $categories[$key] = [
                'key' => (string) $key,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'base_fee' => $baseFee,
                'included_hours' => $meta['included_hours'],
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
            preset: $presetKey,
            presetLabel: $presetLabel,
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
                'description' => $cat['description'],
                'base_fee' => $cat['base_fee'],
                'base_fee_formatted' => $cat['base_fee'] !== null ? Project::formatRupiah($cat['base_fee']) : 'Perlu input manual',
                'included_hours' => $cat['included_hours'],
            ];
        }

        return [
            'model' => 'hybrid_task_based',
            'preset' => $this->preset,
            'preset_label' => $this->presetLabel,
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
            'preset' => $this->preset,
            'preset_label' => $this->presetLabel,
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
