<?php

namespace Tests\Feature;

use App\ApplicationStatus;
use App\CorporateEntity;
use App\Models\User;
use App\Services\PreviewLedger;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeskAccountPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_pins_are_hashed_and_require_distinct_values_and_the_current_pin(): void
    {
        $user = $this->openBook();

        $page = $this->actingAs($user)->get(route('desk.security'));
        $page->assertOk();
        $page->assertSee('No login PIN is set yet.');
        $page->assertSee('No transfer PIN is set yet.');

        $this->actingAs($user)->post(route('desk.security.update'), [
            'kind' => 'login',
            'pin' => '1357',
            'pin_confirmation' => '1357',
        ])->assertRedirect(route('desk.security'))
            ->assertSessionHas('status', 'Updated the login PIN. These PINs stay on this preview book.');

        $storedLoginPin = DB::table('users')->where('id', $user->id)->value('login_pin');
        $this->assertIsString($storedLoginPin);
        $this->assertNotSame('1357', $storedLoginPin);
        $this->assertTrue(password_verify('1357', $storedLoginPin));

        $duplicate = $this->actingAs($user->fresh())->from(route('desk.security'))->post(route('desk.security.update'), [
            'kind' => 'transfer',
            'pin' => '1357',
            'pin_confirmation' => '1357',
        ]);
        $duplicate->assertRedirect(route('desk.security'));
        $duplicate->assertSessionHasErrors(['pin' => 'Use a different PIN for login and transfer.']);

        $this->actingAs($user->fresh())->post(route('desk.security.update'), [
            'kind' => 'transfer',
            'pin' => '2468',
            'pin_confirmation' => '2468',
        ])->assertRedirect(route('desk.security'))
            ->assertSessionHas('status', 'Updated the transfer PIN. These PINs stay on this preview book.');

        $wrongCurrent = $this->actingAs($user->fresh())->from(route('desk.security'))->post(route('desk.security.update'), [
            'kind' => 'login',
            'current_pin' => '0000',
            'pin' => '9753',
            'pin_confirmation' => '9753',
        ]);
        $wrongCurrent->assertRedirect(route('desk.security'));
        $wrongCurrent->assertSessionHasErrors(['current_pin' => 'That current PIN does not match.']);

        $this->actingAs($user->fresh())->post(route('desk.security.update'), [
            'kind' => 'login',
            'current_pin' => '1357',
            'pin' => '9753',
            'pin_confirmation' => '9753',
        ])->assertRedirect(route('desk.security'));

        $updatedLoginPin = DB::table('users')->where('id', $user->id)->value('login_pin');
        $this->assertTrue(password_verify('9753', (string) $updatedLoginPin));
    }

    public function test_support_tickets_can_be_opened_viewed_and_closed_only_by_their_holder(): void
    {
        $user = $this->openBook();
        $other = $this->openBook('bea@emeraldmint.test');

        $response = $this->actingAs($user)->post(route('desk.support.store'), [
            'subject' => 'Wire cutoff question',
            'message' => 'When do preview wires roll over?',
        ]);

        $ticket = $user->supportTickets()->firstOrFail();
        $response->assertRedirect(route('desk.support', ['ticket' => $ticket->id]));
        $response->assertSessionHas('status', 'Ticket opened. No email was sent.');
        $this->assertSame(TicketStatus::Open, $ticket->status);

        $page = $this->actingAs($user)->get(route('desk.support', ['ticket' => $ticket->id]));
        $page->assertOk();
        $page->assertSee('Wire cutoff question');
        $page->assertSee('When do preview wires roll over?');
        $page->assertSee('Close ticket');

        $otherPage = $this->actingAs($other)->get(route('desk.support', ['ticket' => $ticket->id]));
        $otherPage->assertOk();
        $otherPage->assertDontSee('Wire cutoff question');
        $otherPage->assertDontSee('When do preview wires roll over?');

        $this->actingAs($other)->post(route('desk.support.update', $ticket))->assertNotFound();
        $this->assertSame(TicketStatus::Open, $ticket->fresh()?->status);

        $this->actingAs($user)
            ->post(route('desk.support.update', $ticket))
            ->assertRedirect(route('desk.support', ['ticket' => $ticket->id]))
            ->assertSessionHas('status', 'Ticket closed.');
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()?->status);

        $again = $this->actingAs($user)->from(route('desk.support', ['ticket' => $ticket->id]))->post(route('desk.support.update', $ticket));
        $again->assertRedirect(route('desk.support', ['ticket' => $ticket->id]));
        $again->assertSessionHasErrors(['ticket' => 'That ticket is already closed.']);
    }

    public function test_profile_and_password_can_be_updated_with_validation(): void
    {
        $user = $this->openBook('ada@emeraldmint.test');
        $other = $this->openBook('bea@emeraldmint.test');

        $duplicate = $this->actingAs($user)->from(route('desk.profile'))->post(route('desk.profile.update'), [
            'name' => 'Ada Updated',
            'email' => $other->email,
        ]);
        $duplicate->assertRedirect(route('desk.profile'));
        $duplicate->assertSessionHasErrors(['email' => 'That email is already on an account.']);

        $this->actingAs($user)->post(route('desk.profile.update'), [
            'name' => 'Ada Updated',
            'email' => 'ada.updated@emeraldmint.test',
        ])->assertRedirect(route('desk.profile'))
            ->assertSessionHas('status', 'Profile saved.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Ada Updated',
            'email' => 'ada.updated@emeraldmint.test',
        ]);

        $wrongPassword = $this->actingAs($user->fresh())->from(route('desk.profile'))->post(route('desk.profile.password'), [
            'current_password' => 'wrong-pass',
            'password' => 'new-preview-pass',
            'password_confirmation' => 'new-preview-pass',
        ]);
        $wrongPassword->assertRedirect(route('desk.profile'));
        $wrongPassword->assertSessionHasErrors(['current_password' => 'That current password does not match.']);

        $this->actingAs($user->fresh())->post(route('desk.profile.password'), [
            'current_password' => 'preview-pass',
            'password' => 'new-preview-pass',
            'password_confirmation' => 'new-preview-pass',
        ])->assertRedirect(route('desk.profile'))
            ->assertSessionHas('status', 'Password updated.');

        auth()->logout();

        $this->post(route('login.store'), [
            'email' => 'ada.updated@emeraldmint.test',
            'password' => 'new-preview-pass',
            'entity' => $user->entity->value,
        ])->assertRedirect(route('desk'));
    }

    public function test_all_services_lists_the_desk_destinations(): void
    {
        $user = $this->openBook();

        $response = $this->actingAs($user)->get(route('desk.services'));

        $response->assertOk();
        $response->assertSee('All services');
        $response->assertSee('Wire Transfer');
        $response->assertSee('Buy Crypto');
        $response->assertSee('Add Money');
        $response->assertSee('Beneficiaries');
        $response->assertSee('Sanctions');
        $response->assertSee('Agreements');
        $response->assertSee('Audit');
    }

    public function test_the_application_leaves_the_transaction_pin_for_the_dashboard_checklist(): void
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'email' => 'pinholder@emeraldmint.test',
            'transaction_pin' => '4826',
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'pinholder@emeraldmint.test')->firstOrFail();
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('transfer_pin'));

        $user->markEmailAsVerified();
        $user->acceptCurrentTerms();

        $desk = $this->actingAs($user)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Finish setting up your account');
        $desk->assertSee('Identity review');
        $desk->assertSee('In review');
        $desk->assertSee('Set your transaction PIN');
        $desk->assertSee(route('desk.identity'), false);
        $desk->assertSee('Pending approval');
        $desk->assertDontSee('Live Account');

        $user->accountApplication->update(['status' => ApplicationStatus::Approved]);

        $approved = $this->actingAs($user->fresh())->get(route('desk'));
        $approved->assertSee('Live Account');
        $approved->assertDontSee('Pending approval');
    }

    public function test_the_dashboard_prices_assets_in_dollars_and_values_each_balance(): void
    {
        Http::fake([
            'api.coinbase.com/*' => Http::response(['data' => ['currency' => 'USD', 'rates' => [
                'USD' => '1', 'EUR' => '0.8', 'GBP' => '0.75', 'JPY' => '150', 'CAD' => '1.4', 'CHF' => '0.9',
                'AUD' => '1.5', 'CNY' => '7.2', 'NGN' => '1500', 'ZAR' => '18', 'AED' => '3.6725', 'INR' => '83',
                'MXN' => '17', 'BTC' => '0.00001', 'ETH' => '0.0005', 'USDC' => '1',
            ]]]),
        ]);
        $user = $this->openBook();

        $desk = $this->actingAs($user)->get(route('desk'));

        $desk->assertOk();
        $desk->assertSee('Exchange rates');
        $desk->assertSee('Live mid-market rates');
        $desk->assertSeeInOrder(['EUR/USD', '1.2500']);
        $desk->assertSeeInOrder(['USD/JPY', '150.00']);
        $desk->assertSeeInOrder(['Bitcoin', '$100,000.00']);
        $desk->assertSeeInOrder(['Ethereum', '$2,000.00']);
        $desk->assertDontSee('$0.00001');
        $desk->assertSee('Currency balances');
        $desk->assertSeeInOrder(['0.25000000', '≈ $25,000.00']);
        $desk->assertSeeInOrder(['4.000000', '≈ $8,000.00']);
        $desk->assertSee('$38,000.00');
        $desk->assertSee('Northvault Custody');
    }

    private function openBook(string $email = 'ada@emeraldmint.test'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'password' => 'preview-pass',
            'entity' => CorporateEntity::Business,
        ]);
        app(PreviewLedger::class)->open($user);
        $user->acceptCurrentTerms();

        return $user;
    }
}
