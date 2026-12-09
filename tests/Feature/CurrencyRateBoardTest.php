<?php

namespace Tests\Feature;

use App\Services\CurrencyRateBoard;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyRateBoardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_live_rates_are_turned_into_currency_pairs(): void
    {
        $this->fakeFeed(['EUR' => '0.8', 'GBP' => '0.5', 'JPY' => '150']);

        $board = app(CurrencyRateBoard::class)->board();
        $pairs = collect($board['pairs'])->keyBy('pair');

        $this->assertSame('live', $board['source']);
        $this->assertEqualsWithDelta(1.25, $pairs['EUR/USD']['rate'], 0.00001);
        $this->assertEqualsWithDelta(2.0, $pairs['GBP/USD']['rate'], 0.00001);
        $this->assertEqualsWithDelta(150.0, $pairs['USD/JPY']['rate'], 0.00001);
        $this->assertSame('150.00', $pairs['USD/JPY']['display']);
        $this->assertSame('1.2500', $pairs['EUR/USD']['display']);
        $this->assertSame('Euro', $pairs['EUR/USD']['name']);
        $this->assertSame(0.0, $pairs['EUR/USD']['change']);
    }

    public function test_today_change_is_measured_against_the_first_quote_of_the_day(): void
    {
        $this->fakeFeed(['EUR' => '0.8']);
        app(CurrencyRateBoard::class)->board();

        Cache::forget('emerald-mint.fx-rates');
        Http::swap(new Factory);
        $this->fakeFeed(['EUR' => '0.78']);

        $pair = collect(app(CurrencyRateBoard::class)->board()['pairs'])->firstWhere('pair', 'EUR/USD');

        $this->assertTrue($pair['positive']);
        $this->assertEqualsWithDelta(2.56, $pair['change'], 0.01);
    }

    public function test_an_unreachable_feed_falls_back_to_indicative_rates(): void
    {
        Http::fake(['api.coinbase.com/*' => Http::response([], 503)]);

        $board = app(CurrencyRateBoard::class)->board();

        $this->assertSame('indicative', $board['source']);
        $this->assertCount(count(CurrencyRateBoard::PAIRS), $board['pairs']);
    }

    public function test_a_feed_missing_a_currency_falls_back_instead_of_showing_a_partial_board(): void
    {
        Http::fake(['api.coinbase.com/*' => Http::response(['data' => ['rates' => ['EUR' => '0.9']]])]);

        $this->assertSame('indicative', app(CurrencyRateBoard::class)->board()['source']);
    }

    public function test_the_rates_endpoint_returns_the_board_as_json(): void
    {
        $this->fakeFeed([]);

        $response = $this->getJson(route('rates.currencies'));

        $response->assertOk();
        $response->assertJsonPath('source', 'live');
        $response->assertJsonCount(count(CurrencyRateBoard::PAIRS), 'pairs');
        $response->assertJsonStructure(['quoted_at', 'source', 'pairs' => [['pair', 'base', 'quote', 'name', 'rate', 'display', 'change', 'positive']]]);
        $response->assertJsonMissing(['pair' => 'BTC/USD']);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function fakeFeed(array $overrides): void
    {
        $rates = array_merge([
            'EUR' => '0.92', 'GBP' => '0.79', 'JPY' => '151.4', 'CAD' => '1.37', 'CHF' => '0.88',
            'AUD' => '1.52', 'CNY' => '7.24', 'NGN' => '1540', 'ZAR' => '18.2', 'AED' => '3.6725',
            'INR' => '83.4', 'MXN' => '17.1', 'BTC' => '0.0000148',
        ], $overrides);

        Http::fake(['api.coinbase.com/*' => Http::response(['data' => ['currency' => 'USD', 'rates' => $rates]])]);
    }
}
