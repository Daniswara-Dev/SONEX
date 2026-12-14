<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectClientOtp extends Model
{
    protected $fillable = [
        'project_id',
        'email',
        'code_hash',
        'attempts',
        'expires_at',
        'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isUsable(): bool
    {
        return $this->consumed_at === null
            && $this->attempts < 5
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }
}
