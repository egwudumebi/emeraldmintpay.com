<?php

namespace Tests\Feature;

use App\CorporateEntity;
use App\Models\User;
use App\PaymentStatus;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentInstructionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_send_moves_dollars_into_partner_hold_without_storing_the_account_number(): void
    {
        $user = $this->liveBook();

        $this->actingAs($user)->post(route('desk.payments.store'), $this->instruction())->assertRedirect(route('desk.payments'));

        $page = $this->actingAs($user)->get(route('desk.payments'));
        $page->assertOk();
        $page->assertSee('Cedar Clearing Bank');
        $page->assertSee('The dollars stay in Partner hold.');
        $page->assertSee('No bank was contacted.');
        $page->assertSee('account ending 9012');
        $page->assertDontSee('123456789012');

        $this->assertFalse(Schema::hasColumn('payment_instructions', 'account_number'));
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '14900', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'partner'), '100', 8));

        $history = $this->actingAs($user)->get(route('desk.activity', ['kind' => 'payment']));
        $history->assertOk();
        $history->assertSee('100.00 USD from Operating to Partner hold');

        $desk = $this->actingAs($user)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Partner hold');
        $desk->assertSee('14,900.00');
    }

    public function test_a_receive_does_not_credit_the_book(): void
    {
        $user = $this->liveBook();

        $response = $this->actingAs($user)->post(route('desk.payments.store'), $this->instruction([
            'rail' => 'ach',
            'direction' => 'receive',
            'amount' => '250.00',
            'account_type' => 'checking',
        ]));

        $response->assertRedirect(route('desk.payments'));
        $response->assertSessionHas('status');
        $page = $this->actingAs($user)->get(route('desk.payments'));
        $page->assertSee('The book was not credited.');
        $page->assertSee('No bank was contacted.');
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));
        $this->assertNull($user->holdings()->where('bucket', 'partner')->first());
    }

    public function test_a_large_send_waits_for_someone_else_on_the_entity(): void
    {
        $user = $this->liveBook('ada@emeraldmint.test', 'treasury');
        $colleague = User::factory()->create([
            'name' => 'Bea Treasury',
            'email' => 'bea@emeraldmint.test',
            'entity' => CorporateEntity::Treasury,
            'password' => 'preview-pass',
        ]);
        $outsider = User::factory()->create([
            'entity' => CorporateEntity::Institutional,
        ]);

        $this->actingAs($user)->post(route('desk.payments.store'), $this->instruction([
            'amount' => '5000.00',
        ]))->assertRedirect(route('desk.payments'));

        $payment = $user->paymentInstructions()->first();
        $this->assertNotNull($payment);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));

        $this->actingAs($user)->post(route('desk.payments.approve', $payment))->assertForbidden();
        $this->actingAs($outsider)->post(route('desk.payments.approve', $payment))->assertNotFound();

        $waiting = $this->actingAs($colleague)->get(route('desk'));
        $waiting->assertOk();
        $waiting->assertSee('A wire or ACH is waiting for a second person.');

        $this->actingAs($colleague)->post(route('desk.payments.approve', $payment))->assertRedirect(route('desk.payments'));

        $this->assertSame(PaymentStatus::Prepared, $payment->fresh()?->status);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '10000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'partner'), '5000', 8));
    }

    public function test_the_requester_can_cancel_a_prepared_send(): void
    {
        $user = $this->liveBook();
        $this->actingAs($user)->post(route('desk.payments.store'), $this->instruction());
        $payment = $user->paymentInstructions()->first();

        $this->actingAs($user)->post(route('desk.payments.cancel', $payment))->assertRedirect(route('desk.payments'));

        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()?->status);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'partner'), '0', 8));
    }

    public function test_payments_stay_closed_until_the_book_leaves_the_sample_preview(): void
    {
        $user = $this->register('ada@emeraldmint.test');

        $response = $this->actingAs($user)->from(route('desk.payments'))->post(route('desk.payments.store'), $this->instruction());

        $response->assertRedirect(route('desk.payments'));
        $response->assertSessionHasErrors([
            'amount' => 'Leave the sample preview before preparing a wire or ACH.',
        ]);
        $this->assertSame(0, $user->paymentInstructions()->count());
    }

    public function test_a_wire_needs_a_routing_number_and_an_ach_needs_an_account_type(): void
    {
        $user = $this->liveBook();

        $routing = $this->actingAs($user)->from(route('desk.payments'))->post(route('desk.payments.store'), $this->instruction([
            'routing_number' => '1234',
        ]));
        $routing->assertRedirect(route('desk.payments'));
        $routing->assertSessionHasErrors(['routing_number' => 'Enter a 9-digit routing number.']);

        $ach = $this->actingAs($user)->from(route('desk.payments'))->post(route('desk.payments.store'), $this->instruction([
            'rail' => 'ach',
            'account_type' => '',
        ]));
        $ach->assertRedirect(route('desk.payments'));
        $ach->assertSessionHasErrors(['account_type' => 'Choose checking or savings.']);
        $this->assertSame(0, $user->paymentInstructions()->count());
    }

    public function test_a_frozen_book_cannot_prepare_a_payment(): void
    {
        $user = $this->liveBook();
        $user->forceFill(['frozen_at' => now()])->save();

        $response = $this->actingAs($user->fresh())->from(route('desk.payments'))->post(route('desk.payments.store'), $this->instruction());

        $response->assertRedirect(route('desk.payments'));
        $response->assertSessionHasErrors(['amount' => 'This preview book is frozen.']);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('desk.payments'))->assertRedirect(route('login'));
    }

    private function register(string $email, string $entity = 'personal'): User
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'email' => $email,
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => $entity,
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', $email)->first();
        $this->assertInstanceOf(User::class, $user);
        $user->markEmailAsVerified();
        $user->acceptCurrentTerms();

        return $user;
    }

    private function liveBook(string $email = 'ada@emeraldmint.test', string $entity = 'personal'): User
    {
        $user = $this->register($email, $entity);
        $user->holdings()->delete();
        app(PreviewLedger::class)->open($user);
        $user->forceFill(['live_cleared_at' => now()])->save();

        return $user->fresh() ?? $user;
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function instruction(array $overrides = []): array
    {
        return array_merge([
            'rail' => 'wire',
            'direction' => 'send',
            'bucket' => 'operating',
            'amount' => '100.00',
            'counterparty_name' => 'Bea Vendor',
            'bank_name' => 'Example Bank',
            'routing_number' => '999999999',
            'account_number' => '123456789012',
            'reference' => 'Invoice 14',
        ], $overrides);
    }

    private function amount(User $user, string $bucket): string
    {
        return (string) ($user->holdings()->where('currency', 'USD')->where('bucket', $bucket)->value('amount') ?? '0');
    }
}
