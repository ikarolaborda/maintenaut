<?php

declare(strict_types=1);

namespace App\Enums;

enum WorkOrderStatus: string
{
    case New = 'new';
    case Triaged = 'triaged';
    case AwaitingTenant = 'awaiting_tenant';
    case Dispatching = 'dispatching';
    case AwaitingVendor = 'awaiting_vendor';
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Escalated = 'escalated';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /**
     * @return array<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Triaged, self::AwaitingTenant, self::Escalated, self::Cancelled],
            self::Triaged => [self::Dispatching, self::AwaitingTenant, self::Escalated, self::Cancelled],
            self::AwaitingTenant => [self::Triaged, self::Dispatching, self::Escalated, self::Cancelled],
            self::Dispatching => [self::AwaitingVendor, self::Escalated, self::Cancelled],
            self::AwaitingVendor => [self::Scheduled, self::Dispatching, self::Escalated, self::Cancelled],
            self::Scheduled => [self::InProgress, self::Dispatching, self::Escalated, self::Cancelled],
            self::InProgress => [self::Completed, self::Escalated],
            self::Completed => [self::Closed, self::Escalated],
            self::Escalated => [self::Dispatching, self::Closed, self::Cancelled],
            self::Closed => [],
            self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Cancelled], true);
    }

    public function isActive(): bool
    {
        return ! $this->isTerminal();
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Triaged => 'Triaged',
            self::AwaitingTenant => 'Awaiting Tenant',
            self::Dispatching => 'Dispatching',
            self::AwaitingVendor => 'Awaiting Vendor',
            self::Scheduled => 'Scheduled',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Escalated => 'Escalated',
            self::Closed => 'Closed',
            self::Cancelled => 'Cancelled',
        };
    }
}
