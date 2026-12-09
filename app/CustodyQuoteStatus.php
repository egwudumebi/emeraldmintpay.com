<?php

namespace App;

enum CustodyQuoteStatus: string
{
    case Quoted = 'quoted';
    case Settled = 'settled';

    public function label(): string
    {
        return match ($this) {
            self::Quoted => 'Quoted',
            self::Settled => 'Settled',
        };
    }
}
