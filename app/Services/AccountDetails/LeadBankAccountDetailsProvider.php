<?php

namespace App\Services\AccountDetails;

use App\Models\User;

/**
 * Lead Bank account issuing.
 *
 * Not connected yet: until the partnership agreement and API credentials are
 * in place this returns null, so requests stay pending and customers see
 * "being issued" instead of numbers. Implement issue() against Lead Bank's
 * account-opening API and map its response onto IssuedAccountDetails; the
 * rest of the application needs no changes.
 */
class LeadBankAccountDetailsProvider implements AccountDetailsProvider
{
    public function __construct(
        public readonly ?string $apiKey,
        public readonly ?string $baseUrl,
    ) {}

    public function key(): string
    {
        return 'lead_bank';
    }

    public function issue(User $user): ?IssuedAccountDetails
    {
        return null;
    }
}
