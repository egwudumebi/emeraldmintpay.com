<?php

namespace App;

enum ServiceState: string
{
    case Live = 'live';
    case Fallback = 'fallback';
    case Preview = 'preview';

    public function label(): string
    {
        return match ($this) {
            self::Live => 'Live',
            self::Fallback => 'Fallback',
            self::Preview => 'Preview',
        };
    }
}
