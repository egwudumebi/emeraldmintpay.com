<?php

namespace App;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Prepared = 'prepared';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for a second person',
            self::Prepared => 'Prepared',
            self::Cancelled => 'Cancelled',
        };
    }
}
