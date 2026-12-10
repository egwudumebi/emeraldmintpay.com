<?php

namespace App\Services\AccountDetails;

use App\Models\User;

/**
 * A banking partner that opens accounts and returns their receiving details.
 */
interface AccountDetailsProvider
{
    /**
     * Short key stored on each account detail record, e.g. "lead_bank".
     */
    public function key(): string;

    /**
     * Open an account for the user and return its details, or null when the
     * provider cannot issue them yet (the request then stays pending).
     */
    public function issue(User $user): ?IssuedAccountDetails;
}
