<?php

declare(strict_types=1);

namespace App\Enums;

enum Urgency: string
{
    case Emergency = 'emergency';
    case Urgent = 'urgent';
    case Standard = 'standard';
    case Low = 'low';

    public function slaHours(): int
    {
        return match ($this) {
            self::Emergency => 4,
            self::Urgent => 24,
            self::Standard => 72,
            self::Low => 168,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Emergency => 'Emergency',
            self::Urgent => 'Urgent',
            self::Standard => 'Standard',
            self::Low => 'Low Priority',
        };
    }
}
