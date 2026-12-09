<?php

namespace App;

enum EmploymentStatus: string
{
    case Employed = 'employed';
    case SelfEmployed = 'self_employed';
    case Student = 'student';
    case Retired = 'retired';
    case NotEmployed = 'not_employed';

    public function label(): string
    {
        return match ($this) {
            self::Employed => 'Employed',
            self::SelfEmployed => 'Self-employed',
            self::Student => 'Student',
            self::Retired => 'Retired',
            self::NotEmployed => 'Not currently employed',
        };
    }

    /**
     * Whether an occupation should be collected for this status.
     */
    public function hasOccupation(): bool
    {
        return in_array($this, [self::Employed, self::SelfEmployed], true);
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
