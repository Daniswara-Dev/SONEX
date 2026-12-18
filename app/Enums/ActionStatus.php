<?php

namespace App\Enums;

enum ActionStatus: string
{
    case PENDING_APPROVAL = 'PENDING_APPROVAL';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case EXECUTED = 'EXECUTED';
    case FAILED = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_APPROVAL => 'Menunggu Persetujuan',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
            self::EXECUTED => 'Tereksekusi',
            self::FAILED => 'Gagal Eksekusi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING_APPROVAL => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20',
            self::APPROVED => 'bg-sky-50 text-sky-800 ring-1 ring-inset ring-sky-600/20',
            self::REJECTED => 'bg-zinc-100 text-zinc-700 ring-1 ring-inset ring-zinc-500/20',
            self::EXECUTED => 'bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-600/20',
            self::FAILED => 'bg-rose-50 text-rose-800 ring-1 ring-inset ring-rose-600/20',
        };
    }

    public function canBeReviewed(): bool
    {
        return $this === self::PENDING_APPROVAL;
    }

    public function canBeExecuted(): bool
    {
        return in_array($this, [self::PENDING_APPROVAL, self::APPROVED, self::FAILED], true);
    }
}
