<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OperatingStatusTest extends TestCase
{
    public function test_the_board_reports_a_live_rate_book_and_preview_products(): void
    {
        $this->fakeCoinbaseBook();

        $page = $this->get(route('status'));
        $page->assertOk();
        $page->assertSee('Live Status');
        $page->assertSee('Rates');
        $page->assertSee('Live');
        $page->assertSee('The public Coinbase book answered.');
        $page->assertSee('Accounts');
        $page->assertSee('Balances are samples and cannot be withdrawn.');
        $page->assertSee('Cards');
        $page->assertSee('No card network is contacted.');
        $page->assertSee('Transfers');
        $page->assertSee('Cedar Clearing Bank');
        $page->assertSee('Checked');
        $page->assertDontSee('No profile is created');
        $page->assertDontSee('No balances are held');
        $page->assertDontSee('routing preview');

        $feed = $this->getJson(route('status.feed'));
        $feed->assertOk();
        $feed->assertJsonCount(4, 'components');
        $feed->assertJsonPath('components.0.key', 'rates');
        $feed->assertJsonPath('components.0.state', 'Live');
        $feed->assertJsonPath('components.1.key', 'accounts');
        $feed->assertJsonPath('components.1.state', 'Preview');
        $feed->assertJsonPath('components.2.key', 'cards');
        $feed->assertJsonPath('components.2.state', 'Preview');
        $feed->assertJsonPath('components.3.key', 'transfers');
        $feed->assertJsonPath('components.3.state', 'Preview');
        $feed->assertJsonPath('components.3.detail', 'Dollar moves stay on the book. Wires and ACH are prepared for Cedar Clearing Bank and are not sent.');

        $banking = $this->get(route('banking'));
        $banking->assertOk();
        $banking->assertSee('Accounts · Preview.');
        $banking->assertSee('Transfers · Preview.');

        $cards = $this->get(route('cards'));
        $cards->assertOk();
        $cards->assertSee('Cards · Preview.');
        $cards->assertSee('It is not a live card, and no card network is contacted.');

        $convert = $this->get(route('convert'));
        $convert->assertOk();
        $convert->assertSee('The public Coinbase book answered.');
        $convert->assertSee('Move value across fiat and');
        $convert->assertDontSee('routing preview');
    }

    public function test_the_rate_line_reports_the_fallback_book(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.coinbase.com/v2/exchange-rates*' => Http::response(['message' => 'unavailable'], 503),
        ]);

        $page = $this->get(route('status'));
        $page->assertOk();
        $page->assertSee('Fallback');
        $page->assertSee('Quotes are using the fallback book.');
        $page->assertSee('Accounts');
        $page->assertDontSee('The public Coinbase book answered.');

        $feed = $this->getJson(route('status.feed'));
        $feed->assertOk();
        $feed->assertJsonPath('components.0.state', 'Fallback');
        $feed->assertJsonPath('components.1.state', 'Preview');
        $feed->assertJsonPath('components.2.state', 'Preview');
        $feed->assertJsonPath('components.3.state', 'Preview');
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
