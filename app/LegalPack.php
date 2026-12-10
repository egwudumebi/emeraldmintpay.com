<?php

namespace App;

class LegalPack
{
    public const VERSION = '2026-12-10';

    /**
     * Illustrative schedule. Nothing is charged and nothing can be withdrawn.
     *
     * @return array<string, string>
     */
    public static function fees(): array
    {
        return [
            'Dollar move' => '0.00 USD',
            'Wire or ACH' => '0.00 USD',
            'Card purchase' => '0.00 USD',
            'Custody settlement' => '0.00 USD',
            'Yield accrual' => '0.00 USD',
        ];
    }

    public static function gate(): string
    {
        return 'Accept the current terms, privacy rules, and fee schedule before this book can be used.';
    }
}
