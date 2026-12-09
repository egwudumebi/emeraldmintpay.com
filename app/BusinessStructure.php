<?php

namespace App;

enum BusinessStructure: string
{
    case SoleProprietorship = 'sole_proprietorship';
    case Partnership = 'partnership';
    case Llc = 'llc';
    case Corporation = 'corporation';
    case Nonprofit = 'nonprofit';

    public function label(): string
    {
        return match ($this) {
            self::SoleProprietorship => 'Sole proprietorship',
            self::Partnership => 'Partnership',
            self::Llc => 'Limited liability company (LLC)',
            self::Corporation => 'Corporation',
            self::Nonprofit => 'Nonprofit',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $structure) {
            $options[$structure->value] = $structure->label();
        }

        return $options;
    }
}
