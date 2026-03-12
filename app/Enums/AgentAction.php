<?php

declare(strict_types=1);

namespace App\Enums;

enum AgentAction: string
{
    case AskTenantQuestion = 'ask_tenant_question';
    case DispatchVendor = 'dispatch_vendor';
    case WaitForTenant = 'wait_for_tenant';
    case WaitForVendor = 'wait_for_vendor';
    case Escalate = 'escalate';
    case Close = 'close';

    public function label(): string
    {
        return match ($this) {
            self::AskTenantQuestion => 'Ask Tenant Question',
            self::DispatchVendor => 'Dispatch Vendor',
            self::WaitForTenant => 'Wait for Tenant',
            self::WaitForVendor => 'Wait for Vendor',
            self::Escalate => 'Escalate',
            self::Close => 'Close',
        };
    }
}
