<?php

namespace App;

enum SourceOfFunds: string
{
    case Salary = 'salary';
    case Business = 'business';
    case Savings = 'savings';
    case Investments = 'investments';
    case Pension = 'pension';
    case Gift = 'gift';

    public function label(): string
    {
        return match ($this) {
            self::Salary => 'Salary or wages',
            self::Business => 'Business income',
            self::Savings => 'Savings',
            self::Investments => 'Investments',
            self::Pension => 'Pension or benefits',
            self::Gift => 'Gift or inheritance',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
