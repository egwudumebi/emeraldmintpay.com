<?php

namespace Tests\Feature;

use App\DepositStatus;
use App\Models\User;
use App\Policies\DepositRequestPolicy;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DepositRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_deposit_request_stays_pending_without_storing_the_card_number_or_crediting_the_book(): void
    {
        $user = $this->openBook();
        $other = $this->openBook('bea@emeraldmint.test');

        $response = $this->actingAs($user)->post(route('desk.deposit.store'), [
            'bucket' => 'operating',
            'amount' => '250.00',
            'method' => 'card',
            'card_number' => '4242 4242 4242 9876',
        ]);

        $response->assertRedirect(route('desk.deposit'));
        $response->assertSessionHas('status', 'Deposit request saved for 250.00 USD into Operating by card ending 9876. No card was charged, and nothing was credited.');

        $this->assertFalse(Schema::hasColumn('deposit_requests', 'card_number'));
        $this->assertDatabaseHas('deposit_requests', [
            'user_id' => $user->id,
            'bucket' => 'operating',
            'method' => 'card',
            'card_last4' => '9876',
            'status' => DepositStatus::Pending->value,
        ]);

        $operating = $user->holdings()->where('currency', 'USD')->where('bucket', 'operating')->value('amount');
        $this->assertSame(0, bccomp((string) $operating, '15000', 8));

        $page = $this->actingAs($user)->get(route('desk.deposit'));
        $page->assertOk();
        $page->assertSee('250.00 USD into Operating by card ending 9876');
        $page->assertSee('Pending');
        $page->assertDontSee('4242424242429876');

        $hidden = $this->actingAs($other)->get(route('desk.deposit'));
        $hidden->assertOk();
        $hidden->assertDontSee('250.00 USD into Operating by card ending 9876');

        $deposit = $user->depositRequests()->firstOrFail();
        $policy = new DepositRequestPolicy;
        $this->assertTrue($policy->view($user, $deposit)->allowed());
        $this->assertSame(404, $policy->view($other, $deposit)->status());
    }

    public function test_a_frozen_book_cannot_submit_a_deposit_request(): void
    {
        $user = $this->openBook();
        $user->forceFill(['frozen_at' => now()])->save();

        $response = $this->actingAs($user->fresh())->from(route('desk.deposit'))->post(route('desk.deposit.store'), [
            'bucket' => 'reserve',
            'amount' => '100.00',
            'method' => 'wire',
            'card_number' => '4242424242421111',
        ]);

        $response->assertRedirect(route('desk.deposit'));
        $response->assertSessionHasErrors(['amount' => 'This preview book is frozen.']);
        $response->assertSessionMissing('_old_input.card_number');
        $this->assertSame(0, $user->depositRequests()->count());
    }

    public function test_a_deposit_request_validates_the_account_amount_method_and_card_digits(): void
    {
        $user = $this->openBook();

        $empty = $this->actingAs($user)->from(route('desk.deposit'))->post(route('desk.deposit.store'), []);
        $empty->assertRedirect(route('desk.deposit'));
        $empty->assertSessionHasErrors([
            'bucket' => 'Choose a dollar account.',
            'amount' => 'Enter an amount in dollars.',
            'method' => 'Choose a deposit method.',
        ]);

        $invalid = $this->actingAs($user)->from(route('desk.deposit'))->post(route('desk.deposit.store'), [
            'bucket' => 'spot',
            'amount' => '0.00',
            'method' => 'crypto',
            'card_number' => '12',
        ]);
        $invalid->assertRedirect(route('desk.deposit'));
        $invalid->assertSessionHasErrors([
            'bucket' => 'Choose a dollar account.',
            'amount' => 'Enter an amount in dollars.',
            'method' => 'Choose a deposit method.',
            'card_number' => 'Enter a card number with 4 to 19 digits.',
        ]);
        $invalid->assertSessionMissing('_old_input.card_number');
        $this->assertSame(0, $user->depositRequests()->count());
    }

    public function test_a_guest_is_sent_to_sign_in_for_deposits(): void
    {
        $this->get(route('desk.deposit'))->assertRedirect(route('login'));
        $this->post(route('desk.deposit.store'), [
            'bucket' => 'operating',
            'amount' => '100.00',
            'method' => 'ach',
        ])->assertRedirect(route('login'));
    }

    private function openBook(string $email = 'ada@emeraldmint.test'): User
    {
        $user = User::factory()->create(['email' => $email]);
        app(PreviewLedger::class)->open($user);
        $user->acceptCurrentTerms();

        return $user;
    }
}
