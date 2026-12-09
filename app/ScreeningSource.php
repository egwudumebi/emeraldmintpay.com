<?php

namespace App;

enum ScreeningSource: string
{
    case Desk = 'desk';
    case Payment = 'payment';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Desk => 'Desk',
            self::Payment => 'Wire or ACH',
            self::Card => 'Card',
        };
    }
}
