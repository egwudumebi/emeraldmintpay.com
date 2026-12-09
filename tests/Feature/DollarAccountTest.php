<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DollarAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_move_shifts_dollars_between_named_accounts(): void
    {
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'payroll',
            'amount' => '500',
        ]);

        $response->assertRedirect(route('desk'));
        $response->assertSessionHas('status');
        $operating = $user->holdings()->where('bucket', 'operating')->first();
        $payroll = $user->holdings()->where('bucket', 'payroll')->first();
        $this->assertNotNull($operating);
        $this->assertNotNull($payroll);
        $this->assertSame(0, bccomp((string) $operating->amount, '14500', 8));
        $this->assertSame(0, bccomp((string) $payroll->amount, '2500', 8));
        $this->assertDatabaseHas('ledger_entries', [
            'user_id' => $user->id,
            'kind' => 'transfer',
            'from_bucket' => 'operating',
            'to_bucket' => 'payroll',
        ]);
    }

    public function test_a_move_rejects_more_than_the_source_account_holds(): void
    {
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->from(route('desk'))->post(route('desk.transfer'), [
            'from' => 'payroll',
            'to' => 'reserve',
            'amount' => '2001',
        ]);

        $response->assertRedirect(route('desk'));
        $response->assertSessionHasErrors([
            'amount' => 'The Payroll account does not have enough USD for that move.',
        ]);
        $payroll = $user->holdings()->where('bucket', 'payroll')->first();
        $this->assertNotNull($payroll);
        $this->assertSame(0, bccomp((string) $payroll->amount, '2000', 8));
    }

    public function test_a_move_requires_two_different_accounts(): void
    {
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->from(route('desk'))->post(route('desk.transfer'), [
            'from' => 'reserve',
            'to' => 'reserve',
            'amount' => '10',
        ]);

        $response->assertRedirect(route('desk'));
        $response->assertSessionHasErrors(['to' => 'Choose two different dollar accounts.']);
    }

    public function test_a_guest_cannot_move_dollars(): void
    {
        $response = $this->postJson(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => '10',
        ]);

        $response->assertUnauthorized();
    }

    public function test_a_conversion_cannot_spend_reserve_dollars(): void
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
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->postJson(route('convert.store'), [
            'amount' => '16000',
            'from' => 'USD',
            'to' => 'EUR',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'The operating account does not have enough USD for that conversion.');
        $reserve = $user->holdings()->where('bucket', 'reserve')->first();
        $this->assertNotNull($reserve);
        $this->assertSame(0, bccomp((string) $reserve->amount, '8000', 8));
    }

    public function test_the_desk_names_the_dollar_accounts(): void
    {
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);

        $response = $this->actingAs($user)->get(route('desk'));

        $response->assertOk();
        $response->assertSee('Dollar accounts');
        $response->assertSee('Operating');
        $response->assertSee('Reserve');
        $response->assertSee('Payroll');
        $response->assertSee('15,000.00');
        $response->assertSee('Move dollars');
    }
}
