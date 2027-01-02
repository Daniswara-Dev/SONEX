<?php

namespace App\Models;

use App\Enums\EmailTone;
use App\Mail\PasswordResetMail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

#[Fillable([
    'name',
    'email',
    'password',
    'profession',
    'hourly_rate',
    'pricing_config',
    'default_tone',
    'auto_mask_pii',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'hourly_rate' => 'integer',
            'pricing_config' => 'array',
            'default_tone' => EmailTone::class,
            'auto_mask_pii' => 'boolean',
        ];
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function agentActions(): HasManyThrough
    {
        return $this->hasManyThrough(AgentAction::class, Project::class);
    }

    public function approvedActions(): HasMany
    {
        return $this->hasMany(AgentAction::class, 'approved_by');
    }

    public function chatMessages(): HasManyThrough
    {
        return $this->hasManyThrough(ChatMessage::class, Project::class);
    }

    public function copilotMessages(): HasMany
    {
        return $this->hasMany(CopilotMessage::class);
    }

    public function formattedHourlyRate(): string
    {
        return 'Rp'.number_format((int) $this->hourly_rate, 0, ',', '.');
    }

    public function pricingProfile(): \App\Services\Pricing\PricingProfile
    {
        return \App\Services\Pricing\PricingProfile::fromUser($this);
    }

    public function formattedMinimumAddonFee(): string
    {
        $minimum = $this->pricingProfile()->minimumAddonFee;

        return 'Rp'.number_format($minimum, 0, ',', '.');
    }

    public function sendPasswordResetNotification($token): void
    {
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $this->getEmailForPasswordReset(),
        ]);

        $expires = (int) config('auth.passwords.'.config('auth.defaults.passwords', 'users').'.expire', 60);

        Mail::to($this->email)->send(new PasswordResetMail(
            userName: $this->name,
            resetUrl: $resetUrl,
            expiresInMinutes: $expires,
        ));
    }
}
