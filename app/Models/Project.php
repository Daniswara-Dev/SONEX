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

    public function getTotalBudgetAttribute(): int
    {
        return (int) $this->base_budget + (int) $this->approved_addon_total;
    }

    public static function formatRupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}
