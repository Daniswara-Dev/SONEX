<?php

namespace App\Models;

use App\Enums\ScopeItemStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScopeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'agent_action_id',
        'title',
        'description',
        'is_addon',
        'estimated_hours',
        'addon_fee',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_addon' => 'boolean',
            'estimated_hours' => 'decimal:2',
            'addon_fee' => 'integer',
            'status' => ScopeItemStatus::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function agentAction(): BelongsTo
    {
        return $this->belongsTo(AgentAction::class);
    }
}
