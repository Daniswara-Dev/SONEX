<?php

namespace App\Models;

use App\Enums\ActionStatus;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Project $project): void {
            if (blank($project->chat_room_token)) {
                $project->chat_room_token = bin2hex(random_bytes(24));
            }

            if ($project->client_portal_invitation_expires_at === null) {
                $project->client_portal_invitation_expires_at = now()->addDays(self::portalInvitationTtlDays());
            }
        });
    }

    protected $fillable = [
        'user_id',
        'title',
        'client_name',
        'client_email',
        'raw_brief',
        'brief_file_path',
        'base_budget',
        'approved_addon_total',
        'max_revisions',
        'used_revisions',
        'deadline',
        'risk_score',
        'risk_level',
        'red_flags',
        'audit_summary',
        'status',
        'chat_room_token',
        'chat_enabled',
        'client_portal_invitation_expires_at',
        'freelancer_chat_public_key',
        'freelancer_encrypted_room_key',
        'freelancer_key_wrap_iv',
        'freelancer_key_wrapped_by_public_key',
    ];

    protected function casts(): array
    {
        return [
            'base_budget' => 'integer',
            'approved_addon_total' => 'integer',
            'max_revisions' => 'integer',
            'used_revisions' => 'integer',
            'deadline' => 'date',
            'risk_score' => 'integer',
            'risk_level' => RiskLevel::class,
            'red_flags' => 'array',
            'status' => ProjectStatus::class,
            'chat_enabled' => 'boolean',
            'client_portal_invitation_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeItems(): HasMany
    {
        return $this->hasMany(ScopeItem::class)->orderBy('is_addon')->orderBy('id');
    }

    public function baselineScopeItems(): HasMany
    {
        return $this->hasMany(ScopeItem::class)->where('is_addon', false)->orderBy('id');
    }

    public function addonScopeItems(): HasMany
    {
        return $this->hasMany(ScopeItem::class)->where('is_addon', true)->orderBy('id');
    }

    public function agentActions(): HasMany
    {
        return $this->hasMany(AgentAction::class)->latest();
    }

    public function pendingActions(): HasMany
    {
        return $this->hasMany(AgentAction::class)
            ->where('status', ActionStatus::PENDING_APPROVAL)
            ->latest();
    }

    public function agentLogs(): HasMany
    {
        return $this->hasMany(AgentLog::class)->orderBy('created_at')->orderBy('step_order');
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }

    public function clientDevices(): HasMany
    {
        return $this->hasMany(ProjectClientDevice::class)->latest('verified_at');
    }

    public function activeClientDevices(): HasMany
    {
        return $this->hasMany(ProjectClientDevice::class)
            ->whereNull('revoked_at')
            ->latest('verified_at');
    }

    public function clientOtps(): HasMany
    {
        return $this->hasMany(ProjectClientOtp::class)->latest();
    }

    public function copilotMessages(): HasMany
    {
        return $this->hasMany(CopilotMessage::class)->orderBy('id');
    }

    public function ensureChatRoomToken(): string
    {
        if (filled($this->chat_room_token)) {
            // Backfill masa berlaku untuk link lama yang belum pernah diberi expiry.
            if ($this->client_portal_invitation_expires_at === null) {
                $this->forceFill([
                    'client_portal_invitation_expires_at' => now()->addDays(self::portalInvitationTtlDays()),
                ])->save();
            }

            return (string) $this->chat_room_token;
        }

        return $this->rotateChatRoomToken(revokeDevices: false);
    }

    public function rotateChatRoomToken(bool $revokeDevices = true): string
    {
        do {
            $token = bin2hex(random_bytes(24));
        } while (self::query()->where('chat_room_token', $token)->exists());

        $this->forceFill([
            'chat_room_token' => $token,
            'chat_enabled' => true,
            'client_portal_invitation_expires_at' => now()->addDays(self::portalInvitationTtlDays()),
        ])->save();

        if ($revokeDevices) {
            $this->activeClientDevices()->update(['revoked_at' => now()]);
        }

        return $token;
    }

    public static function portalInvitationTtlDays(): int
    {
        return max(1, (int) config('sonex.client_portal.invitation_ttl_days', 14));
    }

    public function getTotalBudgetAttribute(): int
    {
        return (int) $this->base_budget + (int) $this->approved_addon_total;
    }

    public static function formatRupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}
