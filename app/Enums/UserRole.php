<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Vendor = 'vendor';
    case Tenant = 'tenant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::Vendor => 'Vendor',
            self::Tenant => 'Tenant',
        };
    }
}
