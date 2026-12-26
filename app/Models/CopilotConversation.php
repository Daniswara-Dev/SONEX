<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CopilotConversation extends Model
{
    protected $fillable = [
        'user_id',
        'project_id',
        'title',
        'is_pinned',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'last_message_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CopilotMessage::class, 'conversation_id')->orderBy('id');
    }

    public static function deriveTitle(string $question, ?string $attachmentName = null): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $question));

        if ($clean === '' && filled($attachmentName)) {
            $clean = 'Lampiran: '.trim((string) $attachmentName);
        }

        if ($clean === '') {
            return 'Obrolan Baru';
        }

        return Str::limit($clean, 60, '…');
    }
}
