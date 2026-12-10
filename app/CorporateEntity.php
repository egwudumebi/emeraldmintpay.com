<?php

namespace App;

enum CorporateEntity: string
{
    case Personal = 'personal';
    case Business = 'business';

    public function isOrganization(): bool
    {
        return $this === self::Business;
    }

    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Personal',
            self::Business => 'Business',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Personal => 'For you as an individual',
            self::Business => 'For a company, LLC or sole proprietor',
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
