<?php

namespace Tests\Feature;

use App\CorporateEntity;
use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PreviewBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_signed_in_conversion_moves_the_preview_book(): void
    {
        $this->fakeCoinbaseBook();
        $user = User::factory()->create([
            'entity' => CorporateEntity::Treasury,
        ]);
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->postJson(route('convert.store'), [
            'amount' => '1000',
            'from' => 'USD',
            'to' => 'EUR',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('Preview book updated', (string) $response->json('message'));
        $operating = $user->holdings()->where('currency', 'USD')->where('bucket', 'operating')->first();
        $reserve = $user->holdings()->where('currency', 'USD')->where('bucket', 'reserve')->first();
        $this->assertNotNull($operating);
        $this->assertNotNull($reserve);
        $this->assertSame(0, bccomp((string) $operating->amount, '14000', 8));
        $this->assertSame(0, bccomp((string) $reserve->amount, '8000', 8));
        $this->assertDatabaseHas('ledger_entries', [
            'user_id' => $user->id,
            'from_currency' => 'USD',
            'to_currency' => 'EUR',
        ]);
    }

    public function test_a_conversion_rejects_more_than_the_book_holds(): void
    {
        $this->fakeCoinbaseBook();
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->postJson(route('convert.store'), [
            'amount' => '2',
            'from' => 'BTC',
            'to' => 'USD',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'The preview book does not have enough BTC for that conversion.');
    }

    public function test_a_guest_cannot_move_a_book(): void
    {
        $response = $this->postJson(route('convert.store'), [
            'amount' => '10',
            'from' => 'USD',
            'to' => 'EUR',
        ]);

        $response->assertUnauthorized();
    }

    public function test_the_desk_lists_the_opening_book(): void
    {
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->get(route('desk'));

        $response->assertOk();
        $response->assertSee('Your book');
        $response->assertSee('25,000.00');
        $response->assertSee('No activity yet.');
    }

    private function fakeCoinbaseBook(): void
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
                        'BTC' => '0.000015',
                        'ETH' => '0.00031',
                        'USDC' => '1',
                    ],
                ],
            ]),
        ]);
    }
}
