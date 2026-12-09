<?php

namespace App;

enum IdentityStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case NeedsInformation = 'needs-information';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Waiting for staff',
            self::Accepted => 'Accepted',
            self::NeedsInformation => 'Needs a correction',
            self::Declined => 'Declined',
        };
    }
}
