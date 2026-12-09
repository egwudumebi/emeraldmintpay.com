<?php

namespace App;

enum PaymentRail: string
{
    case Wire = 'wire';
    case Ach = 'ach';

    public function label(): string
    {
        return match ($this) {
            self::Wire => 'wire',
            self::Ach => 'ACH',
        };
    }

    public function article(): string
    {
        return $this === self::Ach ? 'an' : 'a';
    }
}
