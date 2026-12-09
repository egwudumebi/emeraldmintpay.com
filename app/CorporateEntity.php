<?php

namespace App;

enum CorporateEntity: string
{
    case Personal = 'personal';
    case Treasury = 'treasury';
    case FamilyOffice = 'family-office';
    case Institutional = 'institutional';

    public function isOrganization(): bool
    {
        return $this !== self::Personal;
    }

    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Personal client',
            self::Treasury => 'Corporate treasury',
            self::FamilyOffice => 'Family office',
            self::Institutional => 'Institutional',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $entity) {
            $options[$entity->value] = $entity->label();
        }

        return $options;
    }
}
