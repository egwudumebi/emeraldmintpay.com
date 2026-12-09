<?php

namespace Tests\Feature;

use App\DepositStatus;
use App\Models\User;
use App\Services\CryptoWalletPool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CryptoDepositTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_assigned_crypto_addresses_and_fees(): void
    {
        $user = $this->openBook();

        $page = $this->actingAs($user)->get(route('desk.deposit'));
        $page->assertOk();
        $page->assertSee('Deposit via Cryptocurrency');
        $page->assertSee('USDT');
        $page->assertSee('BTC');
        $page->assertSee('ETH');
        $page->assertSee('USDC');
        $page->assertSee('Your Assigned Treasury Pool Address:');

        $assignedBtc = CryptoWalletPool::addressFor($user, 'BTC');
        $this->assertNotEmpty($assignedBtc);
    }

    public function test_user_can_submit_crypto_deposit_notice(): void
    {
        $user = $this->openBook();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $response = $this->actingAs($user)->post(route('desk.deposit.crypto'), [
            'currency' => 'USDT',
            'network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'amount' => '1500.00',
            'txid' => '0x819fb2a4d0e6c58129d8a176',
            'bucket' => 'operating',
        ]);

        $response->assertRedirect(route('desk.deposit'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('deposit_requests', [
            'user_id' => $user->id,
            'currency' => 'USDT',
            'network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'txid' => '0x819fb2a4d0e6c58129d8a176',
            'amount' => '1500.00000000',
            'method' => 'crypto',
            'status' => DepositStatus::Pending->value,
        ]);

        $page = $this->actingAs($user)->get(route('desk.deposit'));
        $page->assertSee('1,500.00 USDT');
        $page->assertSee('Pending');
    }

    public function test_staff_can_approve_and_credit_crypto_deposit(): void
    {
        $user = $this->openBook();
        $staff = User::factory()->staff()->create();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $deposit = $user->depositRequests()->create([
            'bucket' => 'operating',
            'currency' => 'USDT',
            'network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'txid' => '0x992384729184712983719',
            'amount' => '2500.00',
            'fee_amount' => '1.00',
            'method' => 'crypto',
            'status' => DepositStatus::Pending,
        ]);

        $operations = $this->actingAs($staff)->get(route('operations'));
        $operations->assertOk();
        $operations->assertSee('2,500.00 USDT');
        $operations->assertSee('0x992384729184712983719');

        $response = $this->actingAs($staff)->post(route('operations.deposits.approve', $deposit));
        $response->assertRedirect(route('operations'));
        $response->assertSessionHas('status');

        $this->assertSame(DepositStatus::Credited, $deposit->fresh()?->status);

        // Check user's USD Operating holding was auto-converted and credited
        $holding = $user->holdings()->where('currency', 'USD')->where('bucket', 'operating')->value('amount');
        $this->assertSame(0, bccomp((string) $holding, '2500', 2));

        // Check double-entry ledger entry was created
        $this->assertDatabaseHas('ledger_entries', [
            'user_id' => $user->id,
            'kind' => 'deposit',
            'from_currency' => 'USDT',
            'to_currency' => 'USD',
            'to_bucket' => 'operating',
            'to_amount' => '2500.00000000',
        ]);
    }

    public function test_staff_can_approve_and_credit_spot_crypto_deposit(): void
    {
        $user = $this->openBook();
        $staff = User::factory()->staff()->create();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $deposit = $user->depositRequests()->create([
            'bucket' => 'spot',
            'currency' => 'USDT',
            'network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'txid' => '0x882384729184712983719',
            'amount' => '1200.00',
            'fee_amount' => '1.00',
            'method' => 'crypto',
            'status' => DepositStatus::Pending,
        ]);

        $this->actingAs($staff)->post(route('operations.deposits.approve', $deposit))
            ->assertRedirect(route('operations'));

        $holding = $user->holdings()->where('currency', 'USDT')->where('bucket', 'spot')->value('amount');
        $this->assertSame(0, bccomp((string) $holding, '1200', 2));
    }

    public function test_staff_can_customize_network_fees(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->post(route('operations.fees.crypto'), [
            'fees' => [
                'USDT_TRC20' => '2.50',
                'BTC' => '0.00035',
            ],
        ]);

        $response->assertRedirect(route('operations'));
        $response->assertSessionHas('status');

        $fees = CryptoWalletPool::fees();
        $this->assertSame('2.5000', $fees['USDT_TRC20']['fee']);
        $this->assertSame('0.0004', $fees['BTC']['fee']);
    }

    private function openBook(): User
    {
        $user = User::factory()->create([
            'email' => 'client.crypto@emeraldmint.test',
            'password' => 'preview-pass',
        ]);
        $user->acceptCurrentTerms();

        return $user;
    }
}
