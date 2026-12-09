<?php

namespace App;

enum StaffRole: string
{
    case Reviewer = 'reviewer';
    case Operator = 'operator';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Reviewer => 'Reviewer',
            self::Operator => 'Operator',
            self::Admin => 'Administrator',
        };
    }
}
