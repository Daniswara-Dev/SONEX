<?php

namespace App\Enums;

enum EmailTone: string
{
    case FRIENDLY = 'friendly';
    case PROFESSIONAL = 'professional';
    case FIRM = 'firm';

    public function label(): string
    {
        return match ($this) {
            self::FRIENDLY => 'Ramah-Santai',
            self::PROFESSIONAL => 'Profesional',
            self::FIRM => 'Tegas',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FRIENDLY => 'Hangat, kolaboratif, cocok untuk klien akrab atau UMKM.',
            self::PROFESSIONAL => 'Seimbang, sopan, terstruktur dengan referensi kesepakatan awal.',
            self::FIRM => 'Ringkas, tegas pada batasan kontrak, cocok untuk permintaan mendesak.',
        };
    }
}
