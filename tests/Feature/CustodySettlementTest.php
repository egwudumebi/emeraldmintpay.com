<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustodySettlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_custody_quote_settles_on_the_book_at_the_locked_rate(): void
    {
        $user = $this->liveBook();

        $quoted = $this->actingAs($user)->postJson(route('desk.custody.quotes.store'), [
            'amount' => '1000',
            'from' => 'USD',
            'to' => 'BTC',
        ]);

        $quoted->assertOk();
        $quoted->assertJsonPath('to_amount', '0.01500000');
        $this->assertSame(0, bccomp($this->amount($user, 'USD', 'operating'), '15000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'BTC', 'spot'), '0.25', 8));

        Cache::forget('emerald-mint.market-rates');
        $this->fakeCoinbaseBook('0.000020');

        $settled = $this->actingAs($user)->postJson(route('desk.custody.settle', $quoted->json('id')));
        $settled->assertOk();
        $this->assertStringContainsString('No order was sent to the custodian.', (string) $settled->json('message'));
        $this->assertSame(0, bccomp($this->amount($user, 'USD', 'operating'), '14000', 8));
        $this->assertSame(0, bccomp($this->amount($user, 'BTC', 'spot'), '0.265', 8));

        $desk = $this->actingAs($user)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Northvault Custody');
        $desk->assertSee('0.26500000');

        $history = $this->actingAs($user)->get(route('desk.activity', ['kind' => 'settlement']));
        $history->assertOk();
        $history->assertSee('1,000.00 USD to 0.01500000 BTC');

        $again = $this->actingAs($user)->postJson(route('desk.custody.settle', $quoted->json('id')));
        $again->assertStatus(422);
        $again->assertJsonPath('message', 'That quote has already been settled.');
        $this->assertSame(0, bccomp($this->amount($user, 'BTC', 'spot'), '0.265', 8));
    }

    public function test_an_expired_quote_does_not_move_the_book(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-25 12:00:00'));

        try {
            $user = $this->liveBook();
            $quoted = $this->actingAs($user)->postJson(route('desk.custody.quotes.store'), [
                'amount' => '1000',
                'from' => 'USD',
                'to' => 'BTC',
            ])->assertOk();

            Carbon::setTestNow(Carbon::parse('2026-10-25 12:00:31'));

            $settled = $this->actingAs($user)->postJson(route('desk.custody.settle', $quoted->json('id')));
            $settled->assertStatus(422);
            $settled->assertJsonPath('message', 'That quote has expired. Request a new one.');
            $this->assertSame(0, bccomp($this->amount($user, 'USD', 'operating'), '15000', 8));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_custody_settlement_stays_closed_until_the_book_leaves_the_sample_preview(): void
    {
        $this->fakeCoinbaseBook();
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $quoted = $this->actingAs($user)->postJson(route('desk.custody.quotes.store'), [
            'amount' => '1000',
            'from' => 'USD',
            'to' => 'BTC',
        ]);

        $quoted->assertStatus(422);
        $quoted->assertJsonPath('message', 'Leave the sample preview before settling a custody trade.');

        $user->forceFill(['live_cleared_at' => now()])->save();

        $direct = $this->actingAs($user->fresh())->postJson(route('convert.store'), [
            'amount' => '1000',
            'from' => 'USD',
            'to' => 'BTC',
        ]);
        $direct->assertStatus(422);
        $direct->assertJsonPath('message', 'Request a custody quote before that trade can settle.');
        $this->assertSame(0, bccomp($this->amount($user, 'BTC', 'spot'), '0.25', 8));
    }

    public function test_a_quote_for_someone_else_is_hidden_and_a_guest_is_turned_away(): void
    {
        $user = $this->liveBook();
        $quoted = $this->actingAs($user)->postJson(route('desk.custody.quotes.store'), [
            'amount' => '100',
            'from' => 'USD',
            'to' => 'ETH',
        ])->assertOk();

        $other = User::factory()->create();
        $this->actingAs($other)->postJson(route('desk.custody.settle', $quoted->json('id')))->assertNotFound();
        auth()->logout();
        $this->postJson(route('desk.custody.quotes.store'), [
            'amount' => '100',
            'from' => 'USD',
            'to' => 'ETH',
        ])->assertUnauthorized();
    }

    public function test_a_fiat_pair_and_an_oversized_balance_are_refused(): void
    {
        $user = $this->liveBook();

        $fiat = $this->actingAs($user)->postJson(route('desk.custody.quotes.store'), [
            'amount' => '100',
            'from' => 'USD',
            'to' => 'EUR',
        ]);
        $fiat->assertStatus(422);
        $fiat->assertJsonPath('message', 'Choose BTC, ETH, or USDC to settle with Northvault Custody.');

        $oversized = $this->actingAs($user)->postJson(route('desk.custody.quotes.store'), [
            'amount' => '2',
            'from' => 'BTC',
            'to' => 'USD',
        ])->assertOk();

        $settled = $this->actingAs($user)->postJson(route('desk.custody.settle', $oversized->json('id')));
        $settled->assertStatus(422);
        $settled->assertJsonPath('message', 'The preview book does not have enough BTC for that conversion.');
        $this->assertSame(0, bccomp($this->amount($user, 'BTC', 'spot'), '0.25', 8));
    }

    private function liveBook(): User
    {
        $this->fakeCoinbaseBook();
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);
        $user->forceFill(['live_cleared_at' => now()])->save();

        return $user->fresh() ?? $user;
    }

    private function fakeCoinbaseBook(string $btc = '0.000015'): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.coinbase.com/v2/exchange-rates*' => Http::response([
                'data' => [
                    'currency' => 'USD',
                    'rates' => [
                        'USD' => '1',
                        'EUR' => '0.92',
                        'GBP' => '0.78',
                        'BTC' => $btc,
                        'ETH' => '0.00031',
                        'USDC' => '1',
                    ],
                ],
            ]),
        ]);
    }

    private function amount(User $user, string $currency, string $bucket): string
    {
        return (string) ($user->holdings()->where('currency', $currency)->where('bucket', $bucket)->value('amount') ?? '0');
    }
}
