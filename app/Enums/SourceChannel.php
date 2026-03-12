<?php

declare(strict_types=1);

namespace App\Enums;

enum SourceChannel: string
{
    case Api = 'api';
    case Web = 'web';
    case Phone = 'phone';
    case Email = 'email';
    case InPerson = 'in_person';
    case Portal = 'portal';

    public function label(): string
    {
        return match ($this) {
            self::Api => 'API',
            self::Web => 'Web',
            self::Phone => 'Phone',
            self::Email => 'Email',
            self::InPerson => 'In Person',
            self::Portal => 'Tenant Portal',
        };
    }
}
