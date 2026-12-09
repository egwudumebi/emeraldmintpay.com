<?php

namespace App;

enum CardApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Confirmation',
            self::Approved => 'Approved & Issued',
            self::Declined => 'Declined',
        };
    }
}
