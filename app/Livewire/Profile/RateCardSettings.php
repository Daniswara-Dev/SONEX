<?php

namespace App\Livewire\Profile;

use App\Enums\EmailTone;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\Pricing\HybridPricingEngine;
use App\Services\Pricing\PricingProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pricing & Privasi')]
class RateCardSettings extends Component
{
    public string $name = '';

    public string $profession = '';

    /** Backward-compatible fallback column; no longer the primary pricing input. */
    public int $hourly_rate = 150000;

    public string $pricing_preset = 'developer';

    public ?string $presetNotice = null;

    public int $minimum_addon_fee = 250000;

    /** @var array<string, int|string|null> */
    public array $category_fees = [];

    public float $complexity_low = 1.0;

    public float $complexity_medium = 1.25;

    public float $complexity_high = 1.5;

    public bool $allow_manual_adjustment = true;

    public string $default_tone = 'professional';

    public bool $auto_mask_pii = true;

    // Interactive Fixed-Price Simulation controls
    public string $sim_task_type = 'feature_module';

    public string $sim_task_scope = 'standard';

    public string $sim_complexity = 'medium';

    public string $sim_effort_band = 'm';

    public bool $sim_tight_deadline = false;

    public function mount(): void
    {
        $user = Auth::user();
        $profile = PricingProfile::fromUser($user);

        $this->name = (string) $user->name;
        $this->profession = (string) ($user->profession ?? '');
        $this->hourly_rate = $profile->legacyHourlyRate;
        $this->pricing_preset = $profile->preset;
        $this->minimum_addon_fee = $profile->minimumAddonFee;
        $this->complexity_low = $profile->complexityMultipliers['low'];
        $this->complexity_medium = $profile->complexityMultipliers['medium'];
        $this->complexity_high = $profile->complexityMultipliers['high'];
        $this->allow_manual_adjustment = $profile->allowManualAdjustment;

        foreach ($profile->taskCategories as $key => $meta) {
            $this->category_fees[$key] = $meta['base_fee'];
        }

        $this->default_tone = $user->default_tone?->value ?? EmailTone::PROFESSIONAL->value;
        $this->auto_mask_pii = (bool) $user->auto_mask_pii;
    }

    public function selectPreset(string $preset): void
    {
        $presets = PricingProfile::availablePresets();
        if (! array_key_exists($preset, $presets)) {
            return;
        }

        // Opsi A: hanya mengubah label & deskripsi kategori; nominal milik user tetap aman.
        $this->pricing_preset = $preset;
        $this->presetNotice = null;
    }

    public function applyPresetRecommendedFees(): void
    {
        $presets = PricingProfile::availablePresets();
        $resolvedPreset = PricingProfile::resolvePresetKey($this->pricing_preset);
        $presetMeta = $presets[$resolvedPreset] ?? [];
        $categories = PricingProfile::categoriesForPreset($resolvedPreset);

        if (isset($presetMeta['recommended_minimum_fee'])) {
            $this->minimum_addon_fee = max(0, (int) $presetMeta['recommended_minimum_fee']);
        }

        foreach ($categories as $key => $meta) {
            $this->category_fees[$key] = $meta['base_fee'];
        }

        $presetLabel = (string) ($presetMeta['label'] ?? $resolvedPreset);
        $this->presetNotice = "Nominal saran untuk preset {$presetLabel} diterapkan. Tekan Simpan Pengaturan untuk menyimpan perubahan.";
    }

    public function save(): void
    {
        $categoryKeys = array_keys(PricingProfile::categoriesForPreset($this->pricing_preset));
        $presetKeys = array_keys(PricingProfile::availablePresets());
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'profession' => ['nullable', 'string', 'max:120'],
            'pricing_preset' => ['required', Rule::in($presetKeys)],
            'hourly_rate' => ['required', 'integer', 'min:10000', 'max:50000000'],
            'minimum_addon_fee' => ['required', 'integer', 'min:0', 'max:50000000'],
            'complexity_low' => ['required', 'numeric', 'min:0.5', 'max:3.0'],
            'complexity_medium' => ['required', 'numeric', 'min:0.5', 'max:3.5'],
            'complexity_high' => ['required', 'numeric', 'min:0.5', 'max:4.0'],
            'allow_manual_adjustment' => ['boolean'],
            'default_tone' => ['required', Rule::in(array_column(EmailTone::cases(), 'value'))],
            'auto_mask_pii' => ['boolean'],
        ];

        foreach ($categoryKeys as $key) {
            $rules["category_fees.{$key}"] = ['nullable', 'integer', 'min:0', 'max:50000000'];
        }

        // Convert empty string inputs to null so freelancers can leave a category unconfigured for manual quoting
        foreach ($categoryKeys as $key) {
            if (($this->category_fees[$key] ?? null) === '') {
                $this->category_fees[$key] = null;
            }
        }

        $validated = $this->validate($rules);

        $normalizedCategories = [];
        foreach ($categoryKeys as $key) {
            $rawValue = $validated['category_fees'][$key] ?? null;
            $normalizedCategories[$key] = [
                'base_fee' => $rawValue === null ? null : (int) $rawValue,
            ];
        }

        $pricingConfig = [
            'preset' => $validated['pricing_preset'],
            'minimum_addon_fee' => (int) $validated['minimum_addon_fee'],
            'complexity_multipliers' => [
                'low' => round((float) $validated['complexity_low'], 2),
                'medium' => round((float) $validated['complexity_medium'], 2),
                'high' => round((float) $validated['complexity_high'], 2),
            ],
            'task_categories' => $normalizedCategories,
            'allow_manual_adjustment' => (bool) $validated['allow_manual_adjustment'],
        ];

        $user = Auth::user();
        $user->update([
            'name' => $validated['name'],
            'profession' => $validated['profession'],
            'hourly_rate' => (int) $validated['hourly_rate'],
            'pricing_config' => $pricingConfig,
            'default_tone' => $validated['default_tone'],
            'auto_mask_pii' => (bool) $validated['auto_mask_pii'],
        ]);

        $user->chatMessages()
            ->where('chat_messages.sender_role', ChatMessage::SENDER_FREELANCER)
            ->update(['chat_messages.sender_name' => $validated['name']]);

        $this->presetNotice = null;
        session()->flash('status', 'Pengaturan Pricing & Privasi berhasil disimpan.');
    }

    /**
     * Live deterministic preview using the real HybridPricingEngine (zero duplicated formula).
     *
     * @return array<string, mixed>
     */
    public function getSampleSimulationProperty(): array
    {
        $categoryKeys = array_keys(PricingProfile::categoriesForPreset($this->pricing_preset));
        $previewCategories = [];

        foreach ($categoryKeys as $key) {
            $raw = $this->category_fees[$key] ?? null;
            $previewCategories[$key] = [
                'base_fee' => ($raw === '' || $raw === null || ! is_numeric($raw)) ? null : max(0, (int) $raw),
            ];
        }

        $previewUser = new User([
            'hourly_rate' => max(10000, (int) $this->hourly_rate),
            'pricing_config' => [
                'preset' => PricingProfile::resolvePresetKey($this->pricing_preset),
                'minimum_addon_fee' => max(0, (int) $this->minimum_addon_fee),
                'complexity_multipliers' => [
                    'low' => max(0.5, (float) $this->complexity_low),
                    'medium' => max(0.5, (float) $this->complexity_medium),
                    'high' => max(0.5, (float) $this->complexity_high),
                ],
                'task_categories' => $previewCategories,
                'allow_manual_adjustment' => (bool) $this->allow_manual_adjustment,
            ],
        ]);

        $engine = app(HybridPricingEngine::class);

        return $engine->calculate([
            'task_type' => $this->sim_task_type,
            'task_scope' => $this->sim_task_scope,
            'complexity' => $this->sim_complexity,
            'effort_band' => $this->sim_effort_band,
            'project_context' => [
                'tight_deadline' => $this->sim_tight_deadline,
            ],
        ], null, $previewUser);
    }

    public function getSampleAddonEstimateProperty(): int
    {
        return (int) ($this->sampleSimulation['recommended_addon_fee'] ?? 0);
    }

    public function render(): View
    {
        $resolvedPreset = PricingProfile::resolvePresetKey($this->pricing_preset);

        return view('livewire.profile.rate-card-settings', [
            'tones' => EmailTone::cases(),
            'presetDefinitions' => PricingProfile::availablePresets(),
            'activePreset' => $resolvedPreset,
            'categoryDefinitions' => PricingProfile::categoriesForPreset($resolvedPreset),
            'simulation' => $this->sampleSimulation,
        ]);
    }
}
