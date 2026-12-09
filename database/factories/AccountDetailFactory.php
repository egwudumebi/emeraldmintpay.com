<?php

namespace Database\Factories;

use App\AccountDetailStatus;
use App\Models\AccountDetail;
use App\Models\User;
use App\Services\AccountDetails\SandboxAccountDetailsProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountDetail>
 */
class AccountDetailFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $accountNumber = 'TEST'.fake()->numerify('########');

        return [
            'user_id' => User::factory(),
            'provider' => AccountDetail::SANDBOX,
            'status' => AccountDetailStatus::Active,
            'provider_reference' => 'sandbox_'.fake()->lexify('????????????????'),
            'account_holder_name' => fake()->name(),
            'bank_name' => SandboxAccountDetailsProvider::BANK_NAME,
            'account_number' => $accountNumber,
            'account_number_last4' => substr($accountNumber, -4),
            'ach_routing_number' => SandboxAccountDetailsProvider::ROUTING_NUMBER,
            'wire_routing_number' => SandboxAccountDetailsProvider::ROUTING_NUMBER,
            'swift_code' => SandboxAccountDetailsProvider::SWIFT_CODE,
            'requested_at' => now(),
            'issued_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccountDetailStatus::Pending,
            'provider' => 'lead_bank',
            'provider_reference' => null,
            'bank_name' => null,
            'account_number' => null,
            'account_number_last4' => null,
            'ach_routing_number' => null,
            'wire_routing_number' => null,
            'swift_code' => null,
            'issued_at' => null,
        ]);
    }
}
