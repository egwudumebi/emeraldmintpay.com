<?php

namespace Tests\Feature;

use App\Models\PreviewCard;
use App\Models\User;
use App\ScreeningStatus;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanctionsScreeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_listed_name_is_held_and_a_clean_name_is_cleared(): void
    {
        $user = $this->liveBook();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('desk.screening.store'), [
            'name' => 'North Market',
        ])->assertRedirect(route('desk.screening'));

        $clear = $this->actingAs($user)->get(route('desk.screening'));
        $clear->assertOk();
        $clear->assertSee('North Market is clear on the preview list.');
        $clear->assertSee('Not on the preview list');

        $this->actingAs($user)->post(route('desk.screening.store'), [
            'name' => 'held   sample trading.',
        ])->assertRedirect(route('desk.screening'));

        $this->actingAs($user)->post(route('desk.screening.store'), [
            'name' => 'Held Sample Trading',
        ])->assertRedirect(route('desk.screening'));

        $this->assertSame(2, $user->sanctionsScreenings()->count());
        $this->assertSame(ScreeningStatus::Clear, $user->sanctionsScreenings()->where('normalized', 'north market')->first()?->status);
        $this->assertSame(ScreeningStatus::Held, $user->sanctionsScreenings()->where('normalized', 'held sample trading')->first()?->status);

        $page = $this->actingAs($user)->get(route('desk.screening'));
        $page->assertOk();
        $page->assertSee('held   sample trading. is held on the preview list.');
        $page->assertSee('On the preview list');
        $page->assertSee('not a government list');
        $page->assertSee('No screening service was contacted.');

        $desk = $this->actingAs($user)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('A name is held on the preview sanctions list.');

        $hidden = $this->actingAs($other)->get(route('desk.screening'));
        $hidden->assertOk();
        $hidden->assertDontSee('Held Sample Trading');
    }

    public function test_a_held_counterparty_does_not_move_dollars_until_staff_clear_it(): void
    {
        $user = $this->liveBook();
        $staff = User::factory()->staff()->create(['name' => 'Mina Staff']);

        $held = $this->followingRedirects()
            ->actingAs($user)
            ->from(route('desk.payments'))
            ->post(route('desk.payments.store'), $this->instruction([
                'counterparty_name' => 'Held Sample Trading',
            ]));
        $held->assertOk();
        $held->assertSee('That name is held on the preview sanctions list. Staff have to clear it before this book can use it. No screening service was contacted.');
        $held->assertDontSee('123456789012');
        $this->followRedirects = false;
        $this->assertSame(0, $user->paymentInstructions()->count());
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));

        $screening = $user->sanctionsScreenings()->first();
        $this->assertNotNull($screening);

        $this->actingAs($user)->post(route('operations.screenings.clear', $screening))->assertForbidden();

        $operations = $this->actingAs($staff)->get(route('operations'));
        $operations->assertOk();
        $operations->assertSee('Held Sample Trading');

        $this->actingAs($staff)->post(route('operations.screenings.clear', $screening))->assertRedirect(route('operations'));
        $this->assertSame(ScreeningStatus::Clear, $screening->fresh()?->status);

        $again = $this->actingAs($staff)->from(route('operations'))->post(route('operations.screenings.clear', $screening));
        $again->assertRedirect(route('operations'));
        $again->assertSessionHasErrors(['screening' => 'That screening has already been decided.']);

        $this->actingAs($user)->post(route('desk.payments.store'), $this->instruction([
            'counterparty_name' => 'Held Sample Trading',
        ]))->assertRedirect(route('desk.payments'));

        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '14900', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'partner'), '100', 8));
    }

    public function test_staff_can_block_a_held_merchant_and_the_purchase_stays_off_the_book(): void
    {
        $user = $this->liveBook();
        $staff = User::factory()->staff()->create(['name' => 'Mina Staff']);
        $card = $this->issue($user);

        $held = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'Blocked Preview Office',
            'amount' => '40.00',
        ]);
        $held->assertRedirect(route('desk.cards'));
        $held->assertSessionHasErrors(['merchant' => 'That name is held on the preview sanctions list. Staff have to clear it before this book can use it. No screening service was contacted.']);
        $this->assertSame(0, $card->purchases()->count());
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));

        $screening = $user->sanctionsScreenings()->first();
        $this->assertNotNull($screening);
        $this->actingAs($staff)->post(route('operations.screenings.block', $screening))->assertRedirect(route('operations'));

        $blocked = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'Blocked Preview Office',
            'amount' => '40.00',
        ]);
        $blocked->assertRedirect(route('desk.cards'));
        $blocked->assertSessionHasErrors(['merchant' => 'Staff blocked that name on the preview sanctions list. No screening service was contacted.']);
        $this->assertSame(0, $card->purchases()->count());
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));
    }

    public function test_staff_cannot_decide_a_screening_on_their_own_book(): void
    {
        $staff = User::factory()->staff()->create([
            'name' => 'Mina Staff',
            'email' => 'mina@emeraldmint.test',
        ]);
        app(PreviewLedger::class)->open($staff);
        $staff->forceFill(['live_cleared_at' => now()])->save();
        $staff = $staff->fresh() ?? $staff;

        $this->actingAs($staff)->post(route('desk.screening.store'), [
            'name' => 'Held Sample Trading',
        ])->assertRedirect(route('desk.screening'));

        $screening = $staff->sanctionsScreenings()->first();
        $this->assertNotNull($screening);

        $response = $this->actingAs($staff)->from(route('operations'))->post(route('operations.screenings.clear', $screening));
        $response->assertRedirect(route('operations'));
        $response->assertSessionHasErrors(['screening' => 'Another staff member has to decide a screening on your own book.']);
        $this->assertSame(ScreeningStatus::Held, $screening->fresh()?->status);
    }

    public function test_a_sample_book_and_a_frozen_book_cannot_screen_a_name(): void
    {
        $sample = $this->register('ada@emeraldmint.test');
        $sampleResponse = $this->actingAs($sample)->from(route('desk.screening'))->post(route('desk.screening.store'), [
            'name' => 'North Market',
        ]);
        $sampleResponse->assertRedirect(route('desk.screening'));
        $sampleResponse->assertSessionHasErrors(['name' => 'Leave the sample preview before screening a name.']);
        $this->assertSame(0, $sample->sanctionsScreenings()->count());

        $frozen = $this->liveBook('bea@emeraldmint.test');
        $frozen->forceFill(['frozen_at' => now()])->save();
        $frozenResponse = $this->actingAs($frozen->fresh())->from(route('desk.screening'))->post(route('desk.screening.store'), [
            'name' => 'North Market',
        ]);
        $frozenResponse->assertRedirect(route('desk.screening'));
        $frozenResponse->assertSessionHasErrors(['name' => 'This preview book is frozen.']);
        $this->assertSame(0, $frozen->sanctionsScreenings()->count());
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('desk.screening'))->assertRedirect(route('login'));

        $page = $this->get(route('security'));
        $page->assertOk();
        $page->assertSee('Bank-Grade Encryption');
        $page->assertSee('The list is not a government list, and no screening service is contacted.');
    }

    public function test_screening_requires_a_name(): void
    {
        $user = $this->liveBook();

        $empty = $this->actingAs($user)->from(route('desk.screening'))->post(route('desk.screening.store'), []);
        $empty->assertRedirect(route('desk.screening'));
        $empty->assertSessionHasErrors(['name' => 'Enter the name to screen.']);

        $marks = $this->actingAs($user)->from(route('desk.screening'))->post(route('desk.screening.store'), [
            'name' => '...',
        ]);
        $marks->assertRedirect(route('desk.screening'));
        $marks->assertSessionHasErrors(['name' => 'Enter the name to screen.']);
        $this->assertSame(0, $user->sanctionsScreenings()->count());
    }

    private function register(string $email): User
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'email' => $email,
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'personal',
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', $email)->first();
        $this->assertInstanceOf(User::class, $user);
        $user->markEmailAsVerified();
        $user->acceptCurrentTerms();

        return $user;
    }

    private function liveBook(string $email = 'ada@emeraldmint.test'): User
    {
        $user = $this->register($email);
        $user->holdings()->delete();
        app(PreviewLedger::class)->open($user);
        $user->forceFill(['live_cleared_at' => now()])->save();

        return $user->fresh() ?? $user;
    }

    private function issue(User $user): PreviewCard
    {
        $this->actingAs($user)->post(route('desk.cards.store'), [
            'label' => 'Travel desk',
            'bucket' => 'operating',
            'spend_limit' => '500.00',
        ])->assertRedirect(route('desk.cards'));

        $card = $user->previewCards()->first();
        $this->assertInstanceOf(PreviewCard::class, $card);

        return $card;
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
