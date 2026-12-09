<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConversionHubTest extends TestCase
{
    public function test_conversion_desk_renders_the_exchange_and_chart_panes(): void
    {
        $this->fakeCoinbaseBook();

        $response = $this->get(route('convert'));

        $response->assertOk();
        $response->assertSee([
            'Move value across fiat and',
            'crypto.',
            'Execute Conversion',
            'Initiate Transfer',
            'Seven-day path',
            'chart.js',
        ]);
        Http::assertSentCount(1);
    }

    public function test_rate_book_is_served_from_the_public_coinbase_quote(): void
    {
        $this->fakeCoinbaseBook();

        $this->get(route('convert'));

        $response = $this->getJson(route('convert.rates'));

        $response->assertOk();
        $response->assertJsonPath('source', 'coinbase');
        $response->assertJsonPath('rates.EUR', 0.92);
        $response->assertJsonPath('rates.BTC', 0.000015);
        $response->assertJsonPath('rates.USDC', 1);
        Http::assertSentCount(1);
    }

    public function test_rate_book_falls_back_when_the_public_quote_fails(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.coinbase.com/v2/exchange-rates*' => Http::response(['message' => 'unavailable'], 503),
        ]);

        $response = $this->getJson(route('convert.rates'));

        $response->assertOk();
        $response->assertJsonPath('source', 'fallback');
        $response->assertJsonPath('rates.GBP', 0.78);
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
