<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YieldAccrualTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_live_book_posts_one_preview_accrual_per_day(): void
    {
        $user = $this->liveBook();

        $page = $this->actingAs($user)->get(route('desk.yield'));
        $page->assertOk();
        $page->assertSee('1.50% a year');
        $page->assertSee('2.40% a year');
        $page->assertSee('4.00% a year');
        $page->assertSee('not a live yield product');

        $posted = $this->actingAs($user)->post(route('desk.yield.store'));
        $posted->assertRedirect(route('desk.yield'));
        $posted->assertSessionHas('status');

        $this->assertSame(0, bccomp($this->amount($user, 'USDC'), '5000.54794520', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'BTC'), '0.25001027', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'ETH'), '4.00026301', 8));
        $this->assertSame(3, $user->yieldAccruals()->count());

        $history = $this->actingAs($user)->get(route('desk.activity', ['kind' => 'yield']));
        $history->assertOk();
        $history->assertSee('0.55 USDC preview yield');
        $history->assertSee('0.00001027 BTC preview yield');

        $book = $this->actingAs($user)->get(route('desk.yield'));
        $book->assertSee('0.00001027 BTC');
        $book->assertSee('0.000263 ETH');
        $book->assertSee('0.55 USDC');
        $book->assertDontSee('E-');

        $again = $this->actingAs($user)->from(route('desk.yield'))->post(route('desk.yield.store'));
        $again->assertRedirect(route('desk.yield'));
        $again->assertSessionHasErrors(['yield' => 'Today\'s preview accrual is already on the book.']);
        $this->assertSame(0, bccomp($this->amount($user, 'USDC'), '5000.54794520', 8));
    }

    public function test_the_daily_command_skips_a_sample_book_and_a_second_run(): void
    {
        $live = $this->liveBook('ada@emeraldmint.test');
        $sample = User::factory()->create(['email' => 'bea@emeraldmint.test']);
        app(PreviewLedger::class)->open($sample);

        $this->artisan('yield:accrue')->assertSuccessful();
        $this->artisan('yield:accrue')->assertSuccessful();

        $this->assertSame(0, bccomp($this->amount($live, 'USDC'), '5000.54794520', 8));
        $this->assertSame(0, bccomp($this->amount($sample, 'USDC'), '5000', 8));
        $this->assertSame(0, $sample->yieldAccruals()->count());
        $this->assertSame(3, $live->yieldAccruals()->count());
    }

    public function test_preview_yield_stays_closed_until_the_book_leaves_the_sample_preview(): void
    {
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->from(route('desk.yield'))->post(route('desk.yield.store'));

        $response->assertRedirect(route('desk.yield'));
        $response->assertSessionHasErrors([
            'yield' => 'Leave the sample preview before posting preview yield.',
        ]);
        $this->assertSame(0, bccomp($this->amount($user, 'USDC'), '5000', 8));
    }

    public function test_a_frozen_book_and_a_guest_cannot_post_yield(): void
    {
        $user = $this->liveBook();
        $user->forceFill(['frozen_at' => now()])->save();

        $frozen = $this->actingAs($user->fresh())->from(route('desk.yield'))->post(route('desk.yield.store'));
        $frozen->assertRedirect(route('desk.yield'));
        $frozen->assertSessionHasErrors(['yield' => 'This preview book is frozen.']);

        auth()->logout();
        $this->get(route('desk.yield'))->assertRedirect(route('login'));
        $this->assertSame(0, bccomp($this->amount($user, 'USDC'), '5000', 8));
    }

    private function liveBook(string $email = 'ada@emeraldmint.test'): User
    {
        $user = User::factory()->create(['email' => $email]);
        app(PreviewLedger::class)->open($user);
        $user->forceFill(['live_cleared_at' => now()])->save();

        return $user->fresh() ?? $user;
    }

    private function amount(User $user, string $currency): string
    {
        return (string) ($user->holdings()->where('currency', $currency)->where('bucket', 'spot')->value('amount') ?? '0');
    }
}
