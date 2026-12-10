<?php

namespace App\Services\AccountDetails;

/**
 * Account details returned by a provider once it has opened an account.
 */
final readonly class IssuedAccountDetails
{
    public function __construct(
        public string $providerReference,
        public string $bankName,
        public ?string $bankAddress,
        public string $accountNumber,
        public string $achRoutingNumber,
        public ?string $wireRoutingNumber,
        public ?string $swiftCode,
        public string $accountType = 'checking',
        public string $currency = 'USD',
    ) {}
}
