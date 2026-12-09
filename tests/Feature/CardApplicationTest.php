<?php

namespace Tests\Feature;

use App\CardApplicationStatus;
use App\CardStatus;
use App\Models\User;
use App\Services\CryptoWalletPool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_card_application_station_and_crypto_fees(): void
    {
        $user = $this->openBook();

        $page = $this->actingAs($user)->get(route('desk.cards'));
        $page->assertOk();
        $page->assertDontSee('8840');
        $page->assertDontSee('3091');
        $page->assertSee('No cards issued yet');
        $page->assertSee('id="card-apply-modal"', false);
        $page->assertSee('class="hidden fixed inset-0', false);
        $page->assertSee('Apply for Corporate Card');
        $page->assertSee('Pay issuance fee via crypto transfer to Treasury');
        $page->assertSee('Visa Infinite');
        $page->assertSee('World Elite');
        $page->assertSee('Commercial');
        $page->assertSee('USDT');
        $page->assertSee('BTC');
        $page->assertSee('ETH');
        $page->assertSee('USDC');
    }

    public function test_user_can_submit_card_application_with_crypto_payment(): void
    {
        $user = $this->openBook();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $response = $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Infinite Business',
            'card_type' => 'physical_metal',
            'label' => 'Global Acquisitions',
            'bucket' => 'operating',
            'spend_limit' => '25000.00',
            'currency' => 'USDT',
            'crypto_network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'amount_paid' => '65.00',
            'txid' => '0xfe91a84c20e184b23891048b',
        ]);

        $response->assertRedirect(route('desk.cards'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('card_applications', [
            'user_id' => $user->id,
            'card_tier' => 'Visa Infinite Business',
            'card_type' => 'physical_metal',
            'label' => 'Global Acquisitions',
            'currency' => 'USDT',
            'crypto_network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'amount_paid' => '65.00000000',
            'txid' => '0xfe91a84c20e184b23891048b',
            'status' => CardApplicationStatus::Pending->value,
        ]);

        $page = $this->actingAs($user)->get(route('desk.cards'));
        $page->assertSee('Global Acquisitions');
        $page->assertSee('Visa Infinite Business');
        $page->assertSee('Pending');
        $page->assertSee('Awaiting Treasury confirmation');
    }

    public function test_staff_can_view_and_approve_card_application_which_issues_card(): void
    {
        $user = $this->openBook();
        $staff = User::factory()->staff()->create();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $application = $user->cardApplications()->create([
            'card_tier' => 'Visa Infinite Corporate',
            'network' => 'visa',
            'card_type' => 'physical_metal',
            'label' => 'Executive Travel Desk',
            'bucket' => 'operating',
            'spend_limit' => '15000.00',
            'currency' => 'USDT',
            'crypto_network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'fee_amount' => '65.00',
            'amount_paid' => '65.00',
            'txid' => '0xca77109283719284712984',
            'status' => CardApplicationStatus::Pending,
        ]);

        $operations = $this->actingAs($staff)->get(route('operations'));
        $operations->assertOk();
        $operations->assertSee('Pending Card Applications (Crypto Fee Paid)');
        $operations->assertSee('Executive Travel Desk');
        $operations->assertSee('0xca77109283719284712984');

        $response = $this->actingAs($staff)->post(route('operations.cards.approve', $application));
        $response->assertRedirect(route('operations'));
        $response->assertSessionHas('status');

        $application->refresh();
        $this->assertSame(CardApplicationStatus::Approved, $application->status);
        $this->assertNotNull($application->card_id);

        // Check card was created
        $card = $application->card;
        $this->assertNotNull($card);
        $this->assertSame('Executive Travel Desk', $card->label);
        $this->assertSame('operating', $card->bucket);
        $this->assertSame(CardStatus::Open, $card->status);
        $this->assertSame(0, bccomp((string) $card->spend_limit, '15000', 2));

        // Check customer can view issued card on desk
        $desk = $this->actingAs($user)->get(route('desk.cards'));
        $desk->assertOk();
        $desk->assertSee('Executive Travel Desk');
        $desk->assertSee('Fee payment confirmed. Card issued and available below!');
    }

    public function test_staff_can_decline_card_application_with_reason(): void
    {
        $user = $this->openBook();
        $staff = User::factory()->staff()->create();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $application = $user->cardApplications()->create([
            'card_tier' => 'Visa Commercial Virtual',
            'network' => 'visa',
            'card_type' => 'virtual',
            'label' => 'Subcontractor Card',
            'bucket' => 'operating',
            'spend_limit' => '2000.00',
            'currency' => 'USDT',
            'crypto_network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'fee_amount' => '35.00',
            'amount_paid' => '35.00',
            'txid' => '0xinvalidhash99999999999',
            'status' => CardApplicationStatus::Pending,
        ]);

        $response = $this->actingAs($staff)->post(route('operations.cards.decline', $application), [
            'note' => 'TXID not found on Tron blockchain explorer',
        ]);

        $response->assertRedirect(route('operations'));

        $application->refresh();
        $this->assertSame(CardApplicationStatus::Declined, $application->status);
        $this->assertSame('TXID not found on Tron blockchain explorer', $application->admin_note);
        $this->assertNull($application->card_id);

        $desk = $this->actingAs($user)->get(route('desk.cards'));
        $desk->assertSee('Declined: TXID not found on Tron blockchain explorer');
    }

    public function test_card_tier_enforces_maximum_spend_limit(): void
    {
        $user = $this->openBook();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $response = $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Commercial Virtual',
            'card_type' => 'virtual',
            'label' => 'Over Limit Card',
            'bucket' => 'operating',
            'spend_limit' => '100000.00',
            'currency' => 'USDT',
            'crypto_network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'amount_paid' => '35.00',
            'txid' => '0x111111111111111111111111',
        ]);

        $response->assertSessionHasErrors('spend_limit');
    }

    public function test_newly_registered_user_can_submit_card_application(): void
    {
        $user = User::factory()->create([
            'email' => 'fresh.user@emeraldmint.test',
            'password' => 'preview-pass',
        ]);
        $user->acceptCurrentTerms();

        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $response = $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Infinite Business',
            'label' => 'Egwu Chukwudumebi',
            'currency' => 'USDT',
            'crypto_network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'amount_paid' => '65.00',
            'txid' => '4e3b9a7f2c1d8a5f9e6b0c7a2f1d4e8b9c6a0f3e2d1c7b8a9f5e4d3c2b1a',
        ]);

        $response->assertRedirect(route('desk.cards'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('card_applications', [
            'user_id' => $user->id,
            'label' => 'Egwu Chukwudumebi',
            'status' => CardApplicationStatus::Pending->value,
        ]);

        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('operations.transactions'))
            ->assertOk()
            ->assertSee('Card Application Fee Payments')
            ->assertSee('Egwu Chukwudumebi');

        $this->actingAs($staff)->get(route('operations.cards'))
            ->assertOk()
            ->assertSee('Card Operations')
            ->assertSee('Egwu Chukwudumebi');

        $this->actingAs($staff)->get(route('operations.audit'))
            ->assertOk()
            ->assertSee('Global Audit Stream')
            ->assertSee('Card applied')
            ->assertSee('Egwu Chukwudumebi');
    }

    public function test_user_can_pay_card_application_from_account_balance_and_receive_card_immediately(): void
    {
        $user = $this->openBook('balance.card@emeraldmint.test');
        $user->holdings()->create([
            'currency' => 'USD',
            'bucket' => 'operating',
            'amount' => '200.00000000',
        ]);

        $response = $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Commercial Virtual',
            'label' => 'SaaS Subscriptions',
            'payment_method' => 'balance',
        ]);

        $response->assertRedirect(route('desk.cards'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('card_applications', [
            'user_id' => $user->id,
            'label' => 'SaaS Subscriptions',
            'payment_method' => 'balance',
            'currency' => 'USD',
            'status' => CardApplicationStatus::Approved->value,
        ]);

        $this->assertDatabaseHas('preview_cards', [
            'user_id' => $user->id,
            'label' => 'SaaS Subscriptions',
            'card_tier' => 'Visa Commercial Virtual',
            'status' => CardStatus::Open->value,
        ]);

        $remaining = $user->holdings()->where('currency', 'USD')->where('bucket', 'operating')->value('amount');
        $this->assertSame(0, bccomp((string) $remaining, '165.00', 2));
    }

    public function test_user_cannot_pay_card_application_from_insufficient_account_balance(): void
    {
        $user = $this->openBook('low.balance@emeraldmint.test');
        $user->holdings()->create([
            'currency' => 'USD',
            'bucket' => 'operating',
            'amount' => '10.00000000',
        ]);

        $response = $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Infinite Business',
            'label' => 'Executive Card',
            'payment_method' => 'balance',
        ]);

        $response->assertSessionHasErrors('payment_method');
        $this->assertSame(0, $user->previewCards()->count());
    }

    private function openBook(string $email = 'client.cards@emeraldmint.test'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'password' => 'preview-pass',
            'live_cleared_at' => now(),
        ]);
        $user->acceptCurrentTerms();

        return $user;
    }
}
