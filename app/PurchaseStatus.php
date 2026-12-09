<?php

namespace App;

enum PurchaseStatus: string
{
    case Pending = 'pending';
    case Posted = 'posted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for a second person',
            self::Posted => 'Posted',
            self::Cancelled => 'Returned',
        };
    }
}
