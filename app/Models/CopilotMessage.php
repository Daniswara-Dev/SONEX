<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CopilotMessage extends Model
{
    public const UPDATED_AT = null;

    public const ATTACHMENT_IMAGE = 'image';
    public const ATTACHMENT_VIDEO = 'video';
    public const ATTACHMENT_DOCUMENT = 'document';

    protected $fillable = [
        'user_id',
        'project_id',
        'conversation_id',
        'role',
        'content',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_kind',
        'attachment_size',
        'tool_calls',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'attachment_size' => 'integer',
            'tool_calls' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function hasAttachment(): bool
    {
        return filled($this->attachment_path) && filled($this->attachment_kind);
    }

    public function formattedAttachmentSize(): string
    {
        $bytes = (int) ($this->attachment_size ?? 0);

        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / (1024 * 1024), 1).' MB';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(CopilotConversation::class, 'conversation_id');
    }
}
