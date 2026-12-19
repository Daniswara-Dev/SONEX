<?php

namespace App\Services\Pricing;

use App\Models\Project;
use App\Models\User;

/**
 * Deterministic Hybrid Task-Based Pricing Engine.
 *
 * Computes transparent fixed-price add-on offers from structured task attributes
 * (task_type, task_scope, technical complexity, effort beyond baseline, and
 * non-overlapping project context) while preserving full backward compatibility
 * for legacy hourly-only callers.
 */
class HybridPricingEngine
{
    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function calculate(array $arguments, ?Project $project = null, ?User $user = null): array
    {
        $resolvedUser = $user ?? $project?->user;
        $profile = PricingProfile::fromUser($resolvedUser);
        $roundingIncrement = max(1, (int) config('sonex.pricing.rounding_increment', 50000));

        if ($this->shouldUseHybridMode($arguments, $profile)) {
            return $this->calculateHybrid($arguments, $profile, $project, $roundingIncrement);
        }

        return $this->calculateLegacyFallback($arguments, $profile, $project, $roundingIncrement);
    }

    /**
     * Determine whether to run the Hybrid Task-Based engine or preserve legacy
     * hourly-only formula for older callers that only send estimated_hours/hourly_rate.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function shouldUseHybridMode(array $arguments, PricingProfile $profile): bool
    {
        if (
            filled($arguments['task_type'] ?? null)
            || filled($arguments['task_scope'] ?? null)
            || filled($arguments['effort_band'] ?? null)
            || is_array($arguments['project_context'] ?? null)
        ) {
            return true;
        }

        if (is_array($arguments['line_items'] ?? null)) {
            foreach ($arguments['line_items'] as $item) {
                if (is_array($item) && (filled($item['task_type'] ?? null) || filled($item['task_scope'] ?? null))) {
                    return true;
                }
            }
        }

        return $profile->hasCustomPricingConfig;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function calculateHybrid(
        array $arguments,
        PricingProfile $profile,
        ?Project $project,
        int $roundingIncrement,
    ): array {
        $taskType = $this->resolveTaskType($arguments['task_type'] ?? null, $profile);
        $category = $profile->taskCategories[$taskType];
        $taskScope = $this->resolveTaskScope($arguments['task_scope'] ?? null);
        $complexity = $this->resolveComplexity($arguments['complexity'] ?? null);

        $scopeMultipliers = (array) config('sonex.pricing.scope_multipliers', [
            'narrow' => 0.85,
            'standard' => 1.0,
            'broad' => 1.35,
        ]);
        $scopeMultiplier = (float) ($scopeMultipliers[$taskScope] ?? 1.0);
        $complexityMultiplier = (float) ($profile->complexityMultipliers[$complexity] ?? 1.25);

        [$effortBand, $estimatedHours] = $this->resolveEffort($arguments, $category['included_hours']);

        // Anti-double-counting effort factor:
        // Base fee already includes `included_hours` for this task category.
        // Only excess effort beyond baseline scales the estimate for multi-day tasks.
        $includedHours = max(1.0, (float) $category['included_hours']);
        $excessHours = max(0.0, round($estimatedHours - $includedHours, 2));
        $effortScaleFactor = $excessHours > 0
            ? round(1.0 + min(3.0, ($excessHours / $includedHours) * 0.65), 2)
            : 1.0;

        // Anti-double-counting project context adjustments:
        $contextResult = $this->resolveContextAdjustment(
            is_array($arguments['project_context'] ?? null) ? $arguments['project_context'] : [],
            $taskType,
            $complexity,
            $project
        );
        $contextMultiplier = $contextResult['multiplier'];

        $baseFee = $category['base_fee'];

        // Incomplete pricing configuration guard:
        // Never invent an arbitrary price when the freelancer intentionally left this category unconfigured.
        if ($baseFee === null) {
            return [
                'pricing_model' => 'hybrid_task_based',
                'pricing_status' => 'needs_manual_quote',
                'requires_manual_pricing' => true,
                'task_type' => $taskType,
                'task_type_label' => $category['label'],
                'task_scope' => $taskScope,
                'task_scope_label' => $this->scopeLabel($taskScope),
                'effort_band' => $effortBand,
                'estimated_hours' => $estimatedHours,
                'included_baseline_hours' => $includedHours,
                'effort_scale_factor' => $effortScaleFactor,
                'hourly_rate' => $profile->legacyHourlyRate,
                'hourly_rate_formatted' => Project::formatRupiah($profile->legacyHourlyRate),
                'base_category_fee' => null,
                'complexity' => $complexity,
                'complexity_multiplier' => $complexityMultiplier,
                'scope_multiplier' => $scopeMultiplier,
                'context_multiplier' => $contextMultiplier,
                'context_factors' => $contextResult['applied_factors'],
                'anti_double_count_notes' => $contextResult['suppressed_notes'],
                'minimum_addon_fee' => $profile->minimumAddonFee,
                'minimum_fee_applied' => false,
                'raw_amount' => 0,
                'rounding_increment' => $roundingIncrement,
                'recommended_addon_fee' => 0,
                'recommended_addon_fee_formatted' => Project::formatRupiah(0),
                'formula_summary' => sprintf(
                    'Kategori "%s" belum memiliki nilai dasar pada Pricing & Privasi — tentukan nominal fixed-price secara manual di Approval Center.',
                    $category['label']
                ),
                'pricing_breakdown' => [
                    'model' => 'hybrid_task_based',
                    'status' => 'needs_manual_quote',
                    'category_key' => $taskType,
                    'category_label' => $category['label'],
                    'base_fee' => null,
                    'scope' => $taskScope,
                    'scope_label' => $this->scopeLabel($taskScope),
                    'scope_multiplier' => $scopeMultiplier,
                    'effort_band' => $effortBand,
                    'estimated_hours' => $estimatedHours,
                    'included_baseline_hours' => $includedHours,
                    'effort_scale_factor' => $effortScaleFactor,
                    'complexity' => $complexity,
                    'complexity_multiplier' => $complexityMultiplier,
                    'context_multiplier' => $contextMultiplier,
                    'context_factors' => $contextResult['applied_factors'],
                    'anti_double_count_notes' => $contextResult['suppressed_notes'],
                    'minimum_addon_fee' => $profile->minimumAddonFee,
                    'minimum_fee_applied' => false,
                ],
                'pricing_snapshot' => $profile->toSnapshot(),
                'line_items' => $this->calculateLineItems(
                    is_array($arguments['line_items'] ?? null) ? $arguments['line_items'] : [],
                    0,
                    $roundingIncrement,
                    $profile,
                    $taskType,
                    $taskScope,
                    $complexity
                ),
            ];
        }

        $rawAmount = (int) round(
            $baseFee * $scopeMultiplier * $effortScaleFactor * $complexityMultiplier * $contextMultiplier
        );

        $roundedFee = $rawAmount > 0
            ? (int) (ceil($rawAmount / $roundingIncrement) * $roundingIncrement)
            : 0;

        $minimumFeeApplied = $profile->minimumAddonFee > 0 && $roundedFee < $profile->minimumAddonFee;
        $recommendedFee = $minimumFeeApplied ? $profile->minimumAddonFee : $roundedFee;

        $lineItems = $this->calculateLineItems(
            is_array($arguments['line_items'] ?? null) ? $arguments['line_items'] : [],
            $recommendedFee,
            $roundingIncrement,
            $profile,
            $taskType,
            $taskScope,
            $complexity
        );

        $formulaParts = [
            sprintf('Dasar %s (%s)', $category['label'], Project::formatRupiah($baseFee)),
            sprintf('Scope %s (×%s)', $this->scopeLabel($taskScope), $this->fmtNum($scopeMultiplier)),
        ];

        if ($effortScaleFactor > 1.0) {
            $formulaParts[] = sprintf(
                'Effort > baseline %s jam (×%s)',
                $this->fmtNum($includedHours),
                $this->fmtNum($effortScaleFactor)
            );
        }

        $formulaParts[] = sprintf('Kompleksitas %s (×%s)', strtoupper($complexity), $this->fmtNum($complexityMultiplier));

        if ($contextMultiplier > 1.0) {
            $formulaParts[] = sprintf('Konteks Proyek (×%s)', $this->fmtNum($contextMultiplier));
        }

        $formulaSummary = implode(' · ', $formulaParts)
            .' = '.Project::formatRupiah($rawAmount)
            .' → Fixed Offer '.Project::formatRupiah($recommendedFee)
            .($minimumFeeApplied ? ' (minimum add-on diterapkan)' : '');

        return [
            'pricing_model' => 'hybrid_task_based',
            'pricing_status' => 'calculated',
            'requires_manual_pricing' => false,
            'task_type' => $taskType,
            'task_type_label' => $category['label'],
            'task_scope' => $taskScope,
            'task_scope_label' => $this->scopeLabel($taskScope),
            'effort_band' => $effortBand,
            'estimated_hours' => $estimatedHours,
            'included_baseline_hours' => $includedHours,
            'effort_scale_factor' => $effortScaleFactor,
            'hourly_rate' => $profile->legacyHourlyRate,
            'hourly_rate_formatted' => Project::formatRupiah($profile->legacyHourlyRate),
            'base_category_fee' => $baseFee,
            'base_category_fee_formatted' => Project::formatRupiah($baseFee),
            'complexity' => $complexity,
            'complexity_multiplier' => $complexityMultiplier,
            'scope_multiplier' => $scopeMultiplier,
            'context_multiplier' => $contextMultiplier,
            'context_factors' => $contextResult['applied_factors'],
            'anti_double_count_notes' => $contextResult['suppressed_notes'],
            'minimum_addon_fee' => $profile->minimumAddonFee,
            'minimum_fee_applied' => $minimumFeeApplied,
            'raw_amount' => $rawAmount,
            'rounding_increment' => $roundingIncrement,
            'recommended_addon_fee' => $recommendedFee,
            'recommended_addon_fee_formatted' => Project::formatRupiah($recommendedFee),
            'formula_summary' => $formulaSummary,
            'pricing_breakdown' => [
                'model' => 'hybrid_task_based',
                'status' => 'calculated',
                'category_key' => $taskType,
                'category_label' => $category['label'],
                'base_fee' => $baseFee,
                'scope' => $taskScope,
                'scope_label' => $this->scopeLabel($taskScope),
                'scope_multiplier' => $scopeMultiplier,
                'effort_band' => $effortBand,
                'estimated_hours' => $estimatedHours,
                'included_baseline_hours' => $includedHours,
                'effort_scale_factor' => $effortScaleFactor,
                'complexity' => $complexity,
                'complexity_multiplier' => $complexityMultiplier,
                'context_multiplier' => $contextMultiplier,
                'context_factors' => $contextResult['applied_factors'],
                'anti_double_count_notes' => $contextResult['suppressed_notes'],
                'minimum_addon_fee' => $profile->minimumAddonFee,
                'minimum_fee_applied' => $minimumFeeApplied,
            ],
            'pricing_snapshot' => $profile->toSnapshot(),
            'line_items' => $lineItems,
        ];
    }

    /**
     * Backward-compatible deterministic calculation for legacy callers that pass
     * only estimated_hours + complexity (and optional hourly_rate) without hybrid parameters.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function calculateLegacyFallback(
        array $arguments,
        PricingProfile $profile,
        ?Project $project,
        int $roundingIncrement,
    ): array {
        $estimatedHours = round(max(0.5, min(500.0, (float) ($arguments['estimated_hours'] ?? 1))), 2);
        $userHourlyRate = (int) ($project?->user?->hourly_rate ?? 0);
        $argHourlyRate = (int) ($arguments['hourly_rate'] ?? 0);

        $hourlyRate = $userHourlyRate > 0
            ? $userHourlyRate
            : ($argHourlyRate > 0 ? $argHourlyRate : (int) config('sonex.pricing.default_hourly_rate', 150000));

        $complexity = $this->resolveComplexity($arguments['complexity'] ?? null);
        $multiplier = (float) ($profile->complexityMultipliers[$complexity] ?? 1.25);

        $rawAmount = (int) round($estimatedHours * $hourlyRate * $multiplier);
        $recommendedFee = (int) (ceil($rawAmount / $roundingIncrement) * $roundingIncrement);

        $lineItems = $this->calculateLineItems(
            is_array($arguments['line_items'] ?? null) ? $arguments['line_items'] : [],
            $recommendedFee,
            $roundingIncrement,
            $profile,
            'feature_module',
            'standard',
            $complexity
        );

        return [
            'pricing_model' => 'legacy_effort_fallback',
            'pricing_status' => 'calculated',
            'requires_manual_pricing' => false,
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
                $this->fmtNum($estimatedHours),
                Project::formatRupiah($hourlyRate),
                $this->fmtNum($multiplier),
                Project::formatRupiah($rawAmount),
                Project::formatRupiah($recommendedFee),
            ),
            'pricing_snapshot' => $profile->toSnapshot(),
            'line_items' => $lineItems,
        ];
    }

    /**
     * Compute context adjustments while preventing double counting with task_type and complexity.
     *
     * @param  array<string, mixed>  $contextArgs
     * @return array{multiplier: float, applied_factors: list<array{key: string, label: string, surcharge: float}>, suppressed_notes: list<string>}
     */
    private function resolveContextAdjustment(
        array $contextArgs,
        string $taskType,
        string $complexity,
        ?Project $project,
    ): array {
        $weights = (array) config('sonex.pricing.context_adjustments', [
            'tight_deadline' => 0.15,
            'modifies_existing_architecture' => 0.10,
            'has_external_integration' => 0.15,
            'max_total_surcharge' => 0.30,
        ]);

        $applied = [];
        $suppressed = [];
        $totalSurcharge = 0.0;

        $tightDeadline = (bool) ($contextArgs['tight_deadline'] ?? false);
        if (! $tightDeadline && $project?->deadline !== null) {
            $daysLeft = (int) now()->startOfDay()->diffInDays($project->deadline->startOfDay(), false);
            if ($daysLeft >= 0 && $daysLeft <= 2) {
                $tightDeadline = true;
            }
        }

        if ($tightDeadline) {
            $surcharge = (float) ($weights['tight_deadline'] ?? 0.15);
            $applied[] = ['key' => 'tight_deadline', 'label' => 'Tenggat Waktu Mendesak', 'surcharge' => $surcharge];
            $totalSurcharge += $surcharge;
        }

        if ((bool) ($contextArgs['has_external_integration'] ?? false)) {
            if ($taskType === 'integration_architecture') {
                // Anti-double-counting: integration value is already built into the integration_architecture base fee.
                $suppressed[] = 'Integrasi eksternal sudah tercakup pada nilai dasar kategori Integrasi Sistem/API (tidak dihitung ganda).';
            } else {
                $surcharge = (float) ($weights['has_external_integration'] ?? 0.15);
                $applied[] = ['key' => 'has_external_integration', 'label' => 'Dependensi Integrasi Eksternal', 'surcharge' => $surcharge];
                $totalSurcharge += $surcharge;
            }
        }

        if ((bool) ($contextArgs['modifies_existing_architecture'] ?? false)) {
            if ($complexity === 'high') {
                // Anti-double-counting: high technical complexity already accounts for architectural refactoring.
                $suppressed[] = 'Dampak arsitektur sudah tercermin pada kompleksitas HIGH (tidak dihitung ganda).';
            } else {
                $surcharge = (float) ($weights['modifies_existing_architecture'] ?? 0.10);
                $applied[] = ['key' => 'modifies_existing_architecture', 'label' => 'Penyesuaian Arsitektur Eksisting', 'surcharge' => $surcharge];
                $totalSurcharge += $surcharge;
            }
        }

        $maxCap = (float) ($weights['max_total_surcharge'] ?? 0.30);
        if ($totalSurcharge > $maxCap) {
            $totalSurcharge = $maxCap;
            $suppressed[] = sprintf('Total penyesuaian konteks dibatasi maksimal +%d%% agar tetap wajar.', (int) round($maxCap * 100));
        }

        return [
            'multiplier' => round(1.0 + $totalSurcharge, 2),
            'applied_factors' => $applied,
            'suppressed_notes' => $suppressed,
        ];
    }

    private function resolveTaskType(mixed $value, PricingProfile $profile): string
    {
        $normalized = strtolower(trim((string) $value));

        if ($normalized !== '' && array_key_exists($normalized, $profile->taskCategories)) {
            return $normalized;
        }

        return array_key_exists('feature_module', $profile->taskCategories)
            ? 'feature_module'
            : (string) array_key_first($profile->taskCategories);
    }

    private function resolveTaskScope(mixed $value): string
    {
        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['narrow', 'standard', 'broad'], true) ? $normalized : 'standard';
    }

    private function resolveComplexity(mixed $value): string
    {
        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['low', 'medium', 'high'], true) ? $normalized : 'medium';
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{0: string, 1: float}
     */
    private function resolveEffort(array $arguments, float $defaultHours): array
    {
        $bands = (array) config('sonex.pricing.effort_bands_hours', [
            'xs' => 1.5,
            's' => 4.0,
            'm' => 8.0,
            'l' => 16.0,
            'xl' => 32.0,
        ]);

        $band = strtolower(trim((string) ($arguments['effort_band'] ?? '')));
        $hasHours = isset($arguments['estimated_hours']) && is_numeric($arguments['estimated_hours']) && (float) $arguments['estimated_hours'] > 0;

        if ($hasHours) {
            $hours = round(max(0.5, min(500.0, (float) $arguments['estimated_hours'])), 2);
            if (! array_key_exists($band, $bands)) {
                $band = match (true) {
                    $hours <= 2.0 => 'xs',
                    $hours <= 5.0 => 's',
                    $hours <= 10.0 => 'm',
                    $hours <= 24.0 => 'l',
                    default => 'xl',
                };
            }

            return [$band, $hours];
        }

        if (array_key_exists($band, $bands)) {
            return [$band, (float) $bands[$band]];
        }

        $hours = round(max(0.5, $defaultHours), 2);
        $inferredBand = match (true) {
            $hours <= 2.0 => 'xs',
            $hours <= 5.0 => 's',
            $hours <= 10.0 => 'm',
            $hours <= 24.0 => 'l',
            default => 'xl',
        };

        return [$inferredBand, $hours];
    }

    /**
     * Proportionally allocate deterministic total fee across line items so the sum always matches.
     *
     * @param  array<int, mixed>  $rawItems
     * @return array<int, array{title: string, task_type: string, task_scope: string, complexity: string, estimated_hours: float, fee: int, fee_formatted: string}>
     */
    private function calculateLineItems(
        array $rawItems,
        int $totalFee,
        int $roundingIncrement,
        PricingProfile $profile,
        string $defaultTaskType,
        string $defaultTaskScope,
        string $defaultComplexity,
    ): array {
        $validItems = [];

        foreach ($rawItems as $item) {
            if (! is_array($item) || blank($item['title'] ?? null)) {
                continue;
            }

            $itemType = $this->resolveTaskType($item['task_type'] ?? $defaultTaskType, $profile);
            $itemScope = $this->resolveTaskScope($item['task_scope'] ?? $defaultTaskScope);
            $itemComplexity = $this->resolveComplexity($item['complexity'] ?? $defaultComplexity);
            $hours = max(0.5, (float) ($item['estimated_hours'] ?? $profile->taskCategories[$itemType]['included_hours'] ?? 1));

            // Weight blends category base value + effort so multi-category bundles allocate fairly
            $catBase = (float) ($profile->taskCategories[$itemType]['base_fee'] ?? 250000);
            $weight = isset($item['task_type'])
                ? max(1.0, $catBase) * ($hours / max(1.0, (float) $profile->taskCategories[$itemType]['included_hours']))
                : $hours;

            $validItems[] = [
                'title' => trim((string) $item['title']),
                'task_type' => $itemType,
                'task_scope' => $itemScope,
                'complexity' => $itemComplexity,
                'estimated_hours' => $hours,
                'weight' => max(0.5, $weight),
            ];
        }

        if ($validItems === []) {
            return [];
        }

        $totalWeight = array_sum(array_column($validItems, 'weight'));
        $allocatedSum = 0;
        $result = [];
        $lastIndex = count($validItems) - 1;

        foreach ($validItems as $index => $item) {
            if ($totalFee <= 0) {
                $fee = 0;
            } elseif ($index === $lastIndex) {
                $fee = max(0, $totalFee - $allocatedSum);
            } else {
                $proportion = $totalWeight > 0 ? ($item['weight'] / $totalWeight) : (1 / count($validItems));
                $rawShare = $totalFee * $proportion;
                $fee = (int) (round($rawShare / $roundingIncrement) * $roundingIncrement);
                $fee = min($fee, max(0, $totalFee - $allocatedSum));
                $allocatedSum += $fee;
            }

            $result[] = [
                'title' => $item['title'],
                'task_type' => $item['task_type'],
                'task_scope' => $item['task_scope'],
                'complexity' => $item['complexity'],
                'estimated_hours' => round($item['estimated_hours'], 2),
                'fee' => $fee,
                'fee_formatted' => Project::formatRupiah($fee),
            ];
        }

        return $result;
    }

    private function scopeLabel(string $scope): string
    {
        return match ($scope) {
            'narrow' => 'Terbatas',
            'broad' => 'Luas',
            default => 'Standar',
        };
    }

    private function fmtNum(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
