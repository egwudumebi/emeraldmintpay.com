<?php

namespace App\Console\Commands;

use App\AccountDetailStatus;
use App\Models\AccountDetail;
use App\Services\AccountDetails\AccountDetailsIssuer;
use App\Services\AccountDetails\AccountDetailsProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('account-details:reissue-sandbox')]
#[Description('Replace sandbox account details with details from the configured provider')]
class ReissueAccountDetails extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AccountDetailsProvider $provider, AccountDetailsIssuer $issuer): int
    {
        if ($provider->key() === AccountDetail::SANDBOX) {
            $this->error('ACCOUNT_DETAILS_DRIVER is still "sandbox". Set it to your provider first.');

            return self::FAILURE;
        }

        $details = AccountDetail::query()->where('provider', AccountDetail::SANDBOX)->with('user')->get();
        $issued = 0;

        foreach ($details as $detail) {
            $detail->forceFill([
                'provider' => $provider->key(),
                'status' => AccountDetailStatus::Pending,
                'provider_reference' => null,
                'bank_name' => null,
                'bank_address' => null,
                'account_number' => null,
                'account_number_last4' => null,
                'ach_routing_number' => null,
                'wire_routing_number' => null,
                'swift_code' => null,
                'issued_at' => null,
                'requested_at' => now(),
            ])->save();

            if ($detail->user !== null && $issuer->issueIfEligible($detail->user)?->isActive()) {
                $issued++;
            }
        }

        $pending = $details->count() - $issued;
        $this->info("Replaced {$details->count()} sandbox record(s): {$issued} issued, {$pending} pending.");

        if ($pending > 0) {
            $this->warn('Pending records are issued automatically once the provider is configured and the customer opens Account Details.');
        }

        return self::SUCCESS;
    }
}
