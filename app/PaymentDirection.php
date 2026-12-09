<?php

namespace App;

enum PaymentDirection: string
{
    case Send = 'send';
    case Receive = 'receive';

    public function label(): string
    {
        return match ($this) {
            self::Send => 'send',
            self::Receive => 'receive',
        };
    }
}
