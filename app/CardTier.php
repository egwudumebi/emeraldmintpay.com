<?php

namespace App;

enum CardTier: string
{
    case VisaInfinite = 'Visa Infinite Business';
    case WorldElite = 'World Elite Mastercard';
    case CommercialVirtual = 'Visa Commercial Virtual';

    public static function resolve(?string $value): self
    {
        if ($value === 'Visa Infinite Corporate') {
            return self::VisaInfinite;
        }

        return self::tryFrom((string) $value) ?? self::VisaInfinite;
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::VisaInfinite => 'Visa Infinite',
            self::WorldElite => 'World Elite',
            self::CommercialVirtual => 'Commercial Virtual',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::VisaInfinite => 'Black Metal',
            self::WorldElite => 'Titanium',
            self::CommercialVirtual => 'Virtual',
        };
    }

    public function network(): string
    {
        return match ($this) {
            self::VisaInfinite, self::CommercialVirtual => 'visa',
            self::WorldElite => 'mastercard',
        };
    }

    public function cardType(): string
    {
        return match ($this) {
            self::VisaInfinite, self::WorldElite => 'physical_metal',
            self::CommercialVirtual => 'virtual',
        };
    }

    public function feeUsd(): float
    {
        return match ($this) {
            self::VisaInfinite, self::WorldElite => 65.00,
            self::CommercialVirtual => 35.00,
        };
    }

    public function maxLimit(): float
    {
        return match ($this) {
            self::VisaInfinite => 250000.00,
            self::WorldElite => 100000.00,
            self::CommercialVirtual => 50000.00,
        };
    }

    public function defaultLimit(): string
    {
        return match ($this) {
            self::VisaInfinite => '25000.00',
            self::WorldElite => '15000.00',
            self::CommercialVirtual => '5000.00',
        };
    }

    public function specs(): string
    {
        return match ($this) {
            self::VisaInfinite => 'Metal · $250k limit',
            self::WorldElite => 'Metal · $100k limit',
            self::CommercialVirtual => 'Virtual · $50k limit',
        };
    }
}
