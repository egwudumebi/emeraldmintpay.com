<?php

namespace App;

class PartnerBank
{
    public const NAME = 'Cedar Clearing Bank';

    public static function notice(): string
    {
        return self::NAME.' is the licensed partner named on this preview. Emerald Mint Pay does not transmit wires or ACH, and it does not store a full account number.';
    }
}
