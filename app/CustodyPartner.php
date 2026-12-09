<?php

namespace App;

class CustodyPartner
{
    public const NAME = 'Northvault Custody';

    /**
     * @var list<string>
     */
    public const ASSETS = ['BTC', 'ETH', 'USDC'];

    public static function holds(string $currency): bool
    {
        return in_array($currency, self::ASSETS, true);
    }

    public static function notice(): string
    {
        return self::NAME.' is the custody partner named for BTC, ETH, and USDC. Balances stay on this book. No order is sent to the custodian.';
    }
}
