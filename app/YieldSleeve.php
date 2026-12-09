<?php

namespace App;

class YieldSleeve
{
    /**
     * Illustrative annual rates. They are a preview schedule, not a quote.
     *
     * @var array<string, string>
     */
    public const ASSETS = [
        'BTC' => '0.015',
        'ETH' => '0.024',
        'USDC' => '0.040',
    ];

    public static function dailyAmount(string $balance, string $annualRate): string
    {
        return bcdiv(bcmul($balance, $annualRate, 12), '365', 8);
    }

    public static function percent(string $annualRate): string
    {
        return number_format((float) bcmul($annualRate, '100', 4), 2).'% a year';
    }
}
