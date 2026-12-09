<?php

namespace App;

enum ScreeningStatus: string
{
    case Clear = 'clear';
    case Held = 'held';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Clear => 'Clear',
            self::Held => 'Held',
            self::Blocked => 'Blocked',
        };
    }
}
