<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectClientDevice extends Model
{
    protected $fillable = [
        'project_id',
        'verified_email',
        'device_label',
        'device_token_hash',
        'public_key',
        'encrypted_room_key',
        'key_wrap_iv',
        'key_wrapped_by_public_key',
        'verified_at',
        'last_active_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }
}
