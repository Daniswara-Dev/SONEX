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

    /**
     * Daftar langkah aktivitas tool AI yang ramah dibaca manusia untuk accordion ringkas ala ChatGPT.
     *
     * @return array<int, array{tool: string, label: string}>
     */
    public function activitySteps(): array
    {
        $tools = is_array($this->tool_calls) ? array_values(array_unique(array_filter($this->tool_calls, 'is_string'))) : [];

        return array_map(static fn (string $tool): array => [
            'tool' => $tool,
            'label' => match ($tool) {
                'get_workspace_summary' => 'Membaca ringkasan seluruh proyek, tenggat & risiko',
                'get_project_baseline' => 'Memeriksa baseline kesepakatan, revisi & tenggat proyek',
                'calculate_addon_price' => 'Menghitung estimasi biaya add-on (Hybrid Pricing)',
                default => 'Memeriksa data '.str_replace('_', ' ', $tool),
            },
        ], $tools);
    }

    /**
     * Ringkasan singkat 1 baris untuk pill aktivitas tertutup di atas jawaban AI.
     */
    public function activitySummary(): ?string
    {
        $steps = $this->activitySteps();
        $count = count($steps);

        if ($count === 0) {
            return null;
        }

        if ($count === 1) {
            return match ($steps[0]['tool']) {
                'get_workspace_summary' => 'Membaca data seluruh proyek',
                'get_project_baseline' => 'Memeriksa baseline proyek',
                'calculate_addon_price' => 'Menghitung estimasi biaya add-on',
                default => 'Memeriksa 1 sumber data SONEX',
            };
        }

        return "Memeriksa {$count} sumber data SONEX";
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
