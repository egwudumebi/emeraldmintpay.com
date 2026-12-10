<?php

namespace App;

/**
 * The sponsor bank that holds customer accounts, and the disclosure it requires.
 */
class BankPartner
{
    public const NAME = 'Column N.A.';

    public static function disclosure(): string
    {
        return 'Emerald Mint is a financial technology company and is not an FDIC-insured bank. Banking services provided by '.self::NAME.', Member FDIC.';
    }

    /**
     * Added wherever digital assets appear: they are not deposits at the bank.
     */
    public static function digitalAssetNotice(): string
    {
        return 'Digital assets are not bank deposits and are not FDIC insured.';
    }
}
