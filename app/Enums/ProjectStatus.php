<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf',
            self::ACTIVE => 'Aktif',
            self::COMPLETED => 'Selesai',
            self::ARCHIVED => 'Arsip',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-zinc-100 text-zinc-700 ring-1 ring-inset ring-zinc-500/20',
            self::ACTIVE => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
            self::COMPLETED => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            self::ARCHIVED => 'bg-zinc-100 text-zinc-500 ring-1 ring-inset ring-zinc-400/20',
        };
    }
}
