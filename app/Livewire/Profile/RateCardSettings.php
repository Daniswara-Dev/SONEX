<?php

namespace App\Livewire\Profile;

use App\Enums\EmailTone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Rate Card & Privasi')]
class RateCardSettings extends Component
{
    public string $name = '';
    public string $profession = '';
    public int $hourly_rate = 150000;
    public string $default_tone = 'professional';
    public bool $auto_mask_pii = true;

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = (string) $user->name;
        $this->profession = (string) ($user->profession ?? '');
        $this->hourly_rate = (int) ($user->hourly_rate ?: config('sonex.pricing.default_hourly_rate', 150000));
        $this->default_tone = $user->default_tone?->value ?? EmailTone::PROFESSIONAL->value;
        $this->auto_mask_pii = (bool) $user->auto_mask_pii;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'profession' => ['nullable', 'string', 'max:120'],
            'hourly_rate' => ['required', 'integer', 'min:10000', 'max:50000000'],
            'default_tone' => ['required', Rule::in(array_column(EmailTone::cases(), 'value'))],
            'auto_mask_pii' => ['boolean'],
        ]);

        Auth::user()->update($validated);

        session()->flash('status', 'Pengaturan Rate Card & preferensi privasi berhasil disimpan.');
    }

    public function getSampleAddonEstimateProperty(): int
    {
        $multiplier = (float) config('sonex.pricing.complexity_multipliers.medium', 1.25);
        $raw = (int) round($this->hourly_rate * 4 * $multiplier);
        $step = (int) config('sonex.pricing.rounding_increment', 50000);

        return (int) (ceil($raw / $step) * $step);
    }

    public function render(): View
    {
        return view('livewire.profile.rate-card-settings', [
            'tones' => EmailTone::cases(),
        ]);
    }
}
