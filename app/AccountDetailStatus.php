<?php

namespace App;

enum AccountDetailStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Being issued',
            self::Active => 'Active',
            self::Closed => 'Closed',
        };
    }
}
