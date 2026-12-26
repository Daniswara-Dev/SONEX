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

    public const ATTACHMENT_IMAGE = 'image';
    public const ATTACHMENT_VIDEO = 'video';
    public const ATTACHMENT_DOCUMENT = 'document';

    public const UNDO_WINDOW_SECONDS = 12;

    protected $fillable = [
        'project_id',
        'sender_role',
        'sender_name',
        'ciphertext',
        'iv',
        'attachment_path',
        'attachment_iv',
        'attachment_kind',
        'attachment_size',
        'agent_action_id',
        'flagged_action_id',
        'reply_to_message_id',
        'read_by_freelancer_at',
        'read_by_client_at',
        'edited_at',
        'deleted_for_everyone_at',
        'hidden_for_freelancer_at',
        'hidden_for_client_at',
        'state_updated_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'attachment_size' => 'integer',
            'read_by_freelancer_at' => 'datetime',
            'read_by_client_at' => 'datetime',
            'edited_at' => 'datetime',
            'deleted_for_everyone_at' => 'datetime',
            'hidden_for_freelancer_at' => 'datetime',
            'hidden_for_client_at' => 'datetime',
            'state_updated_at' => 'datetime',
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

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_message_id');
    }

    public function hasAttachment(): bool
    {
        return ! $this->isDeletedForEveryone()
            && filled($this->attachment_path)
            && filled($this->attachment_iv);
    }

    public function isDeletedForEveryone(): bool
    {
        return $this->deleted_for_everyone_at !== null;
    }

    public function isHiddenFor(string $role): bool
    {
        return match ($role) {
            self::SENDER_FREELANCER => $this->hidden_for_freelancer_at !== null,
            self::SENDER_CLIENT => $this->hidden_for_client_at !== null,
            default => false,
        };
    }

    public function canUndoDeleteForEveryone(): bool
    {
        return $this->deleted_for_everyone_at !== null
            && filled($this->ciphertext)
            && $this->deleted_for_everyone_at->greaterThanOrEqualTo(now()->subSeconds(self::UNDO_WINDOW_SECONDS));
    }

    public function canUndoDeleteForMe(string $role): bool
    {
        $hiddenAt = match ($role) {
            self::SENDER_FREELANCER => $this->hidden_for_freelancer_at,
            self::SENDER_CLIENT => $this->hidden_for_client_at,
            default => null,
        };

        return $hiddenAt !== null
            && $hiddenAt->greaterThanOrEqualTo(now()->subSeconds(self::UNDO_WINDOW_SECONDS));
    }

    public function resolvedSenderName(?Project $project = null): string
    {
        $project ??= $this->relationLoaded('project') ? $this->project : null;

        if ($this->sender_role === self::SENDER_CLIENT && filled($project?->client_name)) {
            return (string) $project->client_name;
        }

        if ($this->sender_role === self::SENDER_FREELANCER) {
            $freelancerName = $project?->relationLoaded('user') ? $project->user?->name : null;
            if (filled($freelancerName)) {
                return (string) $freelancerName;
            }
        }

        return (string) $this->sender_name;
    }

    public static function formatInfoTimestamp(?\Carbon\CarbonInterface $at): ?string
    {
        if ($at === null) {
            return null;
        }

        if ($at->isToday()) {
            return 'Hari Ini Pukul '.$at->format('H.i');
        }

        if ($at->isYesterday()) {
            return 'Kemarin Pukul '.$at->format('H.i');
        }

        return $at->format('d M Y').' Pukul '.$at->format('H.i');
    }
}
