<?php

declare(strict_types=1);

namespace App\Enums;

enum TradeType: string
{
    case Hvac = 'hvac';
    case Plumbing = 'plumbing';
    case Electrical = 'electrical';
    case General = 'general';
    case Appliance = 'appliance';
    case Locksmith = 'locksmith';
    case Pest = 'pest';
    case Roofing = 'roofing';

    public function label(): string
    {
        return match ($this) {
            self::Hvac => 'HVAC',
            self::Plumbing => 'Plumbing',
            self::Electrical => 'Electrical',
            self::General => 'General Maintenance',
            self::Appliance => 'Appliance',
            self::Locksmith => 'Locksmith',
            self::Pest => 'Pest Control',
            self::Roofing => 'Roofing',
        };
    }

    public function isMvpTrade(): bool
    {
        return in_array($this, [self::Hvac, self::Plumbing, self::Electrical], true);
    }
}
