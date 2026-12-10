<?php

namespace App;

class PartnerBank
{
    public const NAME = BankPartner::NAME;

    public static function notice(): string
    {
        return self::NAME.' clears wires and ACH for Emerald Mint. Emerald Mint Pay does not transmit wires or ACH, and it does not store a full account number.';
    }
}
