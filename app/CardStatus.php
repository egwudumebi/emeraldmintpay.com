<?php

namespace App;

enum CardStatus: string
{
    case Open = 'open';
    case Frozen = 'frozen';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Frozen => 'Frozen',
        };
    }
}
