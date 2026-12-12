<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'project_id',
        'agent_action_id',
        'run_id',
        'step_order',
        'step_name',
        'tool_name',
        'status',
        'detail',
        'duration_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'detail' => 'array',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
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
