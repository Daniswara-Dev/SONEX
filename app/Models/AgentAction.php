<?php

namespace App\Models;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\EmailTone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentAction extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'run_id',
        'trigger_message',
        'action_type',
        'is_out_of_scope',
        'ai_reasoning',
        'comparison_data',
        'tool_payload',
        'selected_tone',
        'final_addon_fee',
        'invoice_number',
        'invoice_pdf_path',
        'status',
        'approved_by',
        'approved_at',
        'rejected_at',
        'rejection_reason',
        'executed_at',
        'execution_error',
    ];

    protected function casts(): array
    {
        return [
            'action_type' => ActionType::class,
            'is_out_of_scope' => 'boolean',
            'comparison_data' => 'array',
            'tool_payload' => 'array',
            'selected_tone' => EmailTone::class,
            'final_addon_fee' => 'integer',
            'status' => ActionStatus::class,
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeItems(): HasMany
    {
        return $this->hasMany(ScopeItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AgentLog::class)->orderBy('step_order');
    }
}
