<?php

namespace App\Enums;

enum ScopeItemStatus: string
{
    case BASELINE = 'baseline';
    case PENDING_ADDON = 'pending_addon';
    case APPROVED_ADDON = 'approved_addon';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::BASELINE => 'Kesepakatan Awal',
            self::PENDING_ADDON => 'Add-On Menunggu',
            self::APPROVED_ADDON => 'Add-On Disetujui',
            self::COMPLETED => 'Selesai',
        };
    }
}
