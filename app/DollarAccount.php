<?php

namespace App;

enum DollarAccount: string
{
    case Operating = 'operating';
    case Reserve = 'reserve';
    case Payroll = 'payroll';

    public function label(): string
    {
        return match ($this) {
            self::Operating => 'Operating',
            self::Reserve => 'Reserve',
            self::Payroll => 'Payroll',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Operating => 'Pays conversions and day-to-day moves.',
            self::Reserve => 'Held back from spending.',
            self::Payroll => 'Set aside for people.',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::Operating => 0,
            self::Reserve => 1,
            self::Payroll => 2,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
