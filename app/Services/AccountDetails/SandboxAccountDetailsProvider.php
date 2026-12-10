<?php

namespace App\Services\AccountDetails;

use App\Models\AccountDetail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Development-only provider that returns obviously fake details.
 *
 * The routing numbers are all zeros, which no bank uses, and the account
 * number carries a TEST prefix. It never issues anything in production.
 */
class SandboxAccountDetailsProvider implements AccountDetailsProvider
{
    public const ROUTING_NUMBER = '000000000';

    public const SWIFT_CODE = 'TESTUS00';

    public const BANK_NAME = 'Sandbox Test Bank — not valid for payments';

    public function __construct(private bool $isProduction) {}

    public function key(): string
    {
        return AccountDetail::SANDBOX;
    }

    public function issue(User $user): ?IssuedAccountDetails
    {
        if ($this->isProduction) {
            Log::warning('Sandbox account details were requested in production; nothing was issued.', [
                'user_id' => $user->id,
            ]);

            return null;
        }

        return new IssuedAccountDetails(
            providerReference: 'sandbox_'.Str::lower(Str::random(16)),
            bankName: self::BANK_NAME,
            bankAddress: null,
            accountNumber: 'TEST'.str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT),
            achRoutingNumber: self::ROUTING_NUMBER,
            wireRoutingNumber: self::ROUTING_NUMBER,
            swiftCode: self::SWIFT_CODE,
        );
    }
}
