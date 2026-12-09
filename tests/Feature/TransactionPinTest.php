<?php

namespace Tests\Feature;

use App\Mail\TransactionNoticeMail;
use App\Mail\WelcomeAccountMail;
use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TransactionPinTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_user_must_verify_email_before_accessing_desk(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create([
            'email' => 'verify.me@emeraldmint.test',
        ]);

        $this->actingAs($user)->get(route('desk'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email address')
            ->assertSee('verify.me@emeraldmint.test');

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)
            ->assertRedirect(route('desk'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Mail::assertSent(WelcomeAccountMail::class);
    }

    public function test_card_balance_payment_requires_valid_transaction_pin(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'pin.card@emeraldmint.test',
            'transfer_pin' => '4829',
            'live_cleared_at' => now(),
        ]);
        app(PreviewLedger::class)->open($user);

        $bad = $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Commercial Virtual',
            'label' => 'PIN Test Card',
            'payment_method' => 'balance',
            'transaction_pin' => '0000',
        ]);
        $bad->assertSessionHasErrors('transaction_pin');
        $this->assertSame(0, $user->previewCards()->count());

        $good = $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Commercial Virtual',
            'label' => 'PIN Test Card',
            'payment_method' => 'balance',
            'transaction_pin' => '4829',
        ]);
        $good->assertRedirect(route('desk.cards'));
        $good->assertSessionHasNoErrors();
        $this->assertSame(1, $user->previewCards()->count());
    }

    public function test_internal_transfer_requires_valid_transaction_pin_and_sends_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'pin.move@emeraldmint.test',
            'transfer_pin' => '1357',
            'live_cleared_at' => now(),
        ]);
        app(PreviewLedger::class)->open($user);

        $bad = $this->actingAs($user)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => '100.00',
            'transaction_pin' => '9999',
        ]);
        $bad->assertSessionHasErrors('transaction_pin');

        $good = $this->actingAs($user)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => '100.00',
            'transaction_pin' => '1357',
        ]);
        $good->assertRedirect(route('desk'));
        $good->assertSessionHasNoErrors();

        Mail::assertSent(TransactionNoticeMail::class, fn (TransactionNoticeMail $mail): bool => $mail->hasTo('pin.move@emeraldmint.test'));
    }

    public function test_outbound_wire_requires_valid_transaction_pin_and_sends_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'pin.wire@emeraldmint.test',
            'transfer_pin' => '2468',
            'live_cleared_at' => now(),
        ]);
        app(PreviewLedger::class)->open($user);

        $payload = [
            'rail' => 'wire',
            'direction' => 'send',
            'bucket' => 'operating',
            'amount' => '250.00',
            'counterparty_name' => 'Acme Logistics LLC',
            'bank_name' => 'JPMorgan Chase Bank',
            'routing_number' => '021000021',
            'account_number' => '1234567890',
        ];

        $this->actingAs($user)->post(route('desk.payments.store'), [
            ...$payload,
            'transaction_pin' => '1111',
        ])->assertSessionHasErrors('transaction_pin');

        $this->actingAs($user)->post(route('desk.payments.store'), [
            ...$payload,
            'transaction_pin' => '2468',
        ])->assertRedirect(route('desk.payments'))->assertSessionHasNoErrors();

        Mail::assertSent(TransactionNoticeMail::class, fn (TransactionNoticeMail $mail): bool => $mail->hasTo('pin.wire@emeraldmint.test'));
    }
}
