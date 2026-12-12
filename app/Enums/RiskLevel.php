<?php

namespace App\Enums;

enum RiskLevel: string
{
    case SAFE = 'safe';
    case WARNING = 'warning';
    case HIGH_RISK = 'high_risk';

    public static function fromScore(int $score): self
    {
        return match (true) {
            $score >= 65 => self::HIGH_RISK,
            $score >= 35 => self::WARNING,
            default => self::SAFE,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SAFE => 'Aman',
            self::WARNING => 'Waspada',
            self::HIGH_RISK => 'Berisiko Tinggi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SAFE => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            self::WARNING => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20',
            self::HIGH_RISK => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
        };
    }
}
