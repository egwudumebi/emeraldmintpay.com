<?php

namespace Tests\Feature;

use App\CardStatus;
use App\CorporateEntity;
use App\Models\PreviewCard;
use App\Models\User;
use App\PurchaseStatus;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PreviewCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_purchase_posts_to_the_linked_dollar_account_and_stays_in_card_spend(): void
    {
        $user = $this->liveBook();
        $card = $this->issue($user, ['bucket' => 'payroll', 'label' => 'Payroll desk', 'spend_limit' => '500.00']);

        $this->actingAs($user)->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '40.00',
        ])->assertRedirect(route('desk.cards'));

        $page = $this->actingAs($user)->get(route('desk.cards'));
        $page->assertOk();
        $page->assertSee('Payroll desk');
        $page->assertSee($card->mask());
        $page->assertSee('The dollars stay in Card spend.');
        $page->assertSee('No card network was contacted.');
        $page->assertSee('40.00 USD is in Card spend.');

        $this->assertFalse(Schema::hasColumn('preview_cards', 'pan'));
        $this->assertFalse(Schema::hasColumn('preview_cards', 'card_number'));
        $this->assertFalse(Schema::hasColumn('preview_cards', 'cvv'));
        $this->assertSame(4, strlen((string) $card->last4));
        $this->assertSame(0, bccomp($this->amount($user, 'payroll'), '1960', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'reserve'), '8000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'card'), '40', 8));
        $this->assertNull($user->holdings()->where('bucket', 'partner')->first());

        $history = $this->actingAs($user)->get(route('desk.activity', ['kind' => 'card']));
        $history->assertOk();
        $history->assertSee('40.00 USD from Payroll to Card spend');

        $desk = $this->actingAs($user)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Card spend');
        $desk->assertSee('1,960.00');
        $desk->assertSee('25,000.00');

        $statement = $this->actingAs($user)->get(route('desk.statements'));
        $statement->assertOk();
        $statement->assertSee('Card spend');

        $public = $this->actingAs($user)->get(route('cards'));
        $public->assertOk();
        $public->assertSee('Open preview cards');
        $public->assertSee(route('desk.cards'), false);
    }

    public function test_a_purchase_above_the_ceiling_does_not_move_dollars(): void
    {
        $user = $this->liveBook();
        $card = $this->issue($user, ['spend_limit' => '50.00']);

        $this->actingAs($user)->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '40.00',
        ])->assertRedirect(route('desk.cards'));

        $over = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '20.00',
        ]);

        $over->assertRedirect(route('desk.cards'));
        $over->assertSessionHasErrors(['amount' => 'That purchase is above the remaining ceiling on this card.']);
        $this->assertSame(1, $card->purchases()->count());
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '14960', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'card'), '40', 8));
    }

    public function test_a_large_purchase_waits_for_someone_else_and_counts_against_the_ceiling(): void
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
        $card = $this->issue($user, ['spend_limit' => '5000.00']);

        $this->actingAs($user)->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '5000.00',
        ])->assertRedirect(route('desk.cards'));

        $purchase = $user->cardPurchases()->first();
        $this->assertNotNull($purchase);
        $this->assertSame(PurchaseStatus::Pending, $purchase->status);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));

        $held = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '1.00',
        ]);
        $held->assertRedirect(route('desk.cards'));
        $held->assertSessionHasErrors(['amount' => 'That purchase is above the remaining ceiling on this card.']);

        $this->actingAs($user)->post(route('desk.purchases.approve', $purchase))->assertForbidden();
        $this->actingAs($outsider)->post(route('desk.purchases.approve', $purchase))->assertNotFound();

        $waiting = $this->actingAs($colleague)->get(route('desk'));
        $waiting->assertOk();
        $waiting->assertSee('A card purchase is waiting for a second person.');

        $this->actingAs($colleague)->post(route('desk.purchases.approve', $purchase))->assertRedirect(route('desk.cards'));

        $this->assertSame(PurchaseStatus::Posted, $purchase->fresh()?->status);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '10000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'card'), '5000', 8));
    }

    public function test_the_holder_can_freeze_a_card_and_return_a_purchase(): void
    {
        $user = $this->liveBook();
        $card = $this->issue($user);

        $this->actingAs($user)->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '40.00',
        ])->assertRedirect(route('desk.cards'));

        $purchase = $user->cardPurchases()->first();
        $this->assertNotNull($purchase);

        $this->actingAs($user)->post(route('desk.cards.freeze', $card))->assertRedirect(route('desk.cards'));
        $this->assertSame(CardStatus::Frozen, $card->fresh()?->status);

        $frozen = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '10.00',
        ]);
        $frozen->assertRedirect(route('desk.cards'));
        $frozen->assertSessionHasErrors(['amount' => 'That card is frozen.']);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '14960', 8));

        $this->actingAs($user)->post(route('desk.purchases.cancel', $purchase))->assertRedirect(route('desk.cards'));
        $this->assertSame(PurchaseStatus::Cancelled, $purchase->fresh()?->status);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'card'), '0', 8));

        $this->actingAs($user)->post(route('desk.cards.unfreeze', $card))->assertRedirect(route('desk.cards'));
        $this->actingAs($user)->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '40.00',
        ])->assertRedirect(route('desk.cards'));
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '14960', 8));
    }

    public function test_a_sample_book_cannot_issue_a_card(): void
    {
        $user = $this->register('ada@emeraldmint.test');

        $response = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.store'), [
            'label' => 'Travel desk',
            'bucket' => 'operating',
            'spend_limit' => '500.00',
        ]);

        $response->assertRedirect(route('desk.cards'));
        $response->assertSessionHasErrors(['label' => 'Leave the sample preview before issuing a card.']);
        $this->assertSame(0, $user->previewCards()->count());
    }

    public function test_a_frozen_book_cannot_post_a_purchase(): void
    {
        $user = $this->liveBook();
        $card = $this->issue($user);
        $user->forceFill(['frozen_at' => now()])->save();

        $response = $this->actingAs($user->fresh())->from(route('desk.cards'))->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '40.00',
        ]);

        $response->assertRedirect(route('desk.cards'));
        $response->assertSessionHasErrors(['amount' => 'This preview book is frozen.']);
        $this->assertSame(0, bccomp($this->amount($user, 'operating'), '15000', 8));
    }

    public function test_another_book_cannot_spend_on_the_card(): void
    {
        $user = $this->liveBook();
        $card = $this->issue($user);
        $other = User::factory()->create();

        $this->actingAs($other)->post(route('desk.cards.purchases.store', $card), [
            'merchant' => 'North Market',
            'amount' => '40.00',
        ])->assertNotFound();

        $this->actingAs($other)->post(route('desk.cards.freeze', $card))->assertNotFound();
        $this->assertSame(0, $user->cardPurchases()->count());
        $this->assertSame(CardStatus::Open, $card->fresh()?->status);
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('desk.cards'))->assertRedirect(route('login'));

        $page = $this->get(route('cards'));
        $page->assertOk();
        $page->assertSee('Open an Account');
        $page->assertSee('It is not a live card, and no card network is contacted.');
    }

    public function test_issuing_a_card_requires_a_name_a_dollar_account_and_a_ceiling(): void
    {
        $user = $this->liveBook();

        $empty = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.store'), []);
        $empty->assertRedirect(route('desk.cards'));
        $empty->assertSessionHasErrors([
            'label' => 'Name the card.',
            'bucket' => 'Choose a dollar account.',
            'spend_limit' => 'Enter a ceiling in dollars.',
        ]);

        $bucket = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.store'), [
            'label' => 'Travel desk',
            'bucket' => 'card',
            'spend_limit' => '500.00',
        ]);
        $bucket->assertRedirect(route('desk.cards'));
        $bucket->assertSessionHasErrors(['bucket' => 'Choose a dollar account.']);
        $this->assertSame(0, PreviewCard::query()->count());

        $card = $this->issue($user);
        $purchase = $this->actingAs($user)->from(route('desk.cards'))->post(route('desk.cards.purchases.store', $card), []);
        $purchase->assertRedirect(route('desk.cards'));
        $purchase->assertSessionHasErrors([
            'merchant' => 'Enter the merchant.',
            'amount' => 'Enter an amount in dollars.',
        ]);
        $this->assertSame(0, $card->purchases()->count());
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
     */
    private function issue(User $user, array $overrides = []): PreviewCard
    {
        $this->actingAs($user)->post(route('desk.cards.store'), array_merge([
            'label' => 'Travel desk',
            'bucket' => 'operating',
            'spend_limit' => '500.00',
        ], $overrides))->assertRedirect(route('desk.cards'));

        $card = $user->previewCards()->first();
        $this->assertInstanceOf(PreviewCard::class, $card);

        return $card;
    }

    private function amount(User $user, string $bucket): string
    {
        return (string) ($user->holdings()->where('currency', 'USD')->where('bucket', $bucket)->value('amount') ?? '0');
    }
}
