<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    public const UPDATED_AT = null;

    public const SENDER_FREELANCER = 'freelancer';
    public const SENDER_CLIENT = 'client';
    public const SENDER_SYSTEM_INVOICE = 'system_invoice';

    protected $fillable = [
        'project_id',
        'sender_role',
        'sender_name',
        'ciphertext',
        'iv',
        'agent_action_id',
        'flagged_action_id',
        'read_by_freelancer_at',
        'read_by_client_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'read_by_freelancer_at' => 'datetime',
            'read_by_client_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function agentAction(): BelongsTo
    {
        return $this->belongsTo(AgentAction::class, 'agent_action_id');
    }

    public function flaggedAction(): BelongsTo
    {
        return $this->belongsTo(AgentAction::class, 'flagged_action_id');
    }
}
