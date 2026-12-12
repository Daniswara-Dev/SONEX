<?php

namespace App\Enums;

enum ActionType: string
{
    case SCOPE_CREEP_ADDON = 'SCOPE_CREEP_ADDON';
    case BRIEF_AUDIT = 'BRIEF_AUDIT';
    case FOLLOW_UP = 'FOLLOW_UP';

    public function label(): string
    {
        return match ($this) {
            self::SCOPE_CREEP_ADDON => 'Add-On Scope Creep',
            self::BRIEF_AUDIT => 'Audit Brief & Kontrak',
            self::FOLLOW_UP => 'Follow-Up Pembayaran',
        };
    }
}
