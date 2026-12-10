<?php

namespace App;

enum MonthlyActivity: string
{
    case UnderOneThousand = 'under_1k';
    case UpToFiveThousand = '1k_5k';
    case UpToTwentyFiveThousand = '5k_25k';
    case OverTwentyFiveThousand = 'over_25k';

    public function label(): string
    {
        return match ($this) {
            self::UnderOneThousand => 'Under $1,000',
            self::UpToFiveThousand => '$1,000 – $5,000',
            self::UpToTwentyFiveThousand => '$5,000 – $25,000',
            self::OverTwentyFiveThousand => 'Over $25,000',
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
