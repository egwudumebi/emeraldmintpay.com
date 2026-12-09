<?php

namespace App;

enum DepositStatus: string
{
    case Pending = 'pending';
    case Credited = 'credited';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Credited => 'Credited',
            self::Declined => 'Declined',
        };
    }
}
