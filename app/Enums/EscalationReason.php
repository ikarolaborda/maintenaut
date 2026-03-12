<?php

declare(strict_types=1);

namespace App\Enums;

enum EscalationReason: string
{
    case SafetyConcern = 'safety_concern';
    case LegalHabitability = 'legal_habitability';
    case BudgetExceeded = 'budget_exceeded';
    case SlaBreach = 'sla_breach';
    case VendorNoShow = 'vendor_no_show';
    case TenantUnresponsive = 'tenant_unresponsive';
    case RecurringIssue = 'recurring_issue';
    case HumanRequested = 'human_requested';
    case PolicyViolation = 'policy_violation';
    case UnknownIssue = 'unknown_issue';

    public function label(): string
    {
        return match ($this) {
            self::SafetyConcern => 'Safety Concern',
            self::LegalHabitability => 'Legal / Habitability',
            self::BudgetExceeded => 'Budget Exceeded',
            self::SlaBreach => 'SLA Breach',
            self::VendorNoShow => 'Vendor No-Show',
            self::TenantUnresponsive => 'Tenant Unresponsive',
            self::RecurringIssue => 'Recurring Issue',
            self::HumanRequested => 'Human Requested',
            self::PolicyViolation => 'Policy Violation',
            self::UnknownIssue => 'Unknown Issue Type',
        };
    }

    public function isAutoEscalation(): bool
    {
        return in_array($this, [
            self::SafetyConcern,
            self::LegalHabitability,
            self::SlaBreach,
            self::VendorNoShow,
        ], true);
    }
}
