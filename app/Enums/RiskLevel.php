<?php

declare(strict_types=1);

namespace App\Enums;

enum RiskLevel: string
{
    case Critical = 'critical';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public function requiresEscalation(): bool
    {
        return in_array($this, [self::Critical, self::High], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Critical',
            self::High => 'High',
            self::Medium => 'Medium',
            self::Low => 'Low',
        };
    }
}
