<?php

declare(strict_types=1);

namespace App\Enums;

enum VendorAssignmentStatus: string
{
    case Proposed = 'proposed';
    case Dispatched = 'dispatched';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return in_array($this, [
            self::Proposed,
            self::Dispatched,
            self::Accepted,
            self::Scheduled,
            self::InProgress,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Declined,
            self::NoShow,
            self::Cancelled,
        ], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'Proposed',
            self::Dispatched => 'Dispatched',
            self::Accepted => 'Accepted',
            self::Declined => 'Declined',
            self::Scheduled => 'Scheduled',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::NoShow => 'No-Show',
            self::Cancelled => 'Cancelled',
        };
    }
}
