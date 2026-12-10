<?php

namespace App\Services\AccountDetails;

use App\AccountDetailStatus;
use App\ApplicationStatus;
use App\IdentityStatus;
use App\Models\AccountDetail;
use App\Models\User;

/**
 * Requests account details once a customer is fully approved.
 */
class AccountDetailsIssuer
{
    public function __construct(private AccountDetailsProvider $provider) {}

    /**
     * A customer qualifies once staff approved the application and accepted identity.
     */
    public function isEligible(User $user): bool
    {
        return ! $user->staff
            && $user->accountApplication()->first()?->status === ApplicationStatus::Approved
            && $user->identityCheck()->first()?->status === IdentityStatus::Accepted;
    }

    /**
     * Request details for an eligible customer and store whatever the provider returns.
     */
    public function issueIfEligible(User $user): ?AccountDetail
    {
        if (! $this->isEligible($user)) {
            return null;
        }

        $detail = $user->accountDetail()->firstOrCreate([], [
            'provider' => $this->provider->key(),
            'status' => AccountDetailStatus::Pending,
            'account_holder_name' => $user->fullName(),
            'requested_at' => now(),
        ]);

        if ($detail->status !== AccountDetailStatus::Pending) {
            return $detail;
        }

        $issued = $this->provider->issue($user);

        if ($issued === null) {
            return $detail;
        }

        $detail->forceFill([
            'provider' => $this->provider->key(),
            'status' => AccountDetailStatus::Active,
            'provider_reference' => $issued->providerReference,
            'bank_name' => $issued->bankName,
            'bank_address' => $issued->bankAddress,
            'account_number' => $issued->accountNumber,
            'account_number_last4' => substr($issued->accountNumber, -4),
            'ach_routing_number' => $issued->achRoutingNumber,
            'wire_routing_number' => $issued->wireRoutingNumber,
            'swift_code' => $issued->swiftCode,
            'account_type' => $issued->accountType,
            'currency' => $issued->currency,
            'issued_at' => now(),
        ])->save();

        return $detail;
    }
}
