<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_home_renders_the_money_first_landing_page(): void
    {
        Http::fake(['api.coinbase.com/*' => Http::response([], 503)]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee([
            'The new',
            'Emerald Mint',
            'Open an account',
            'Take a look',
            'Live exchange rates',
            'EUR/USD',
            'GBP/USD',
            'USD/JPY',
            'Currency converter',
            'Everything your money needs.',
            'Your own account details',
            'Local &amp; international transfers',
            'Emerald Mint Pay is a financial technology platform, not a bank.',
        ], false);
        $response->assertSee(route('rates.currencies'), false);
    }

    public function test_home_no_longer_reads_like_a_crypto_site(): void
    {
        Http::fake(['api.coinbase.com/*' => Http::response([], 503)]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee(['Bitcoin', 'BTC', 'ETH', 'USDT', 'USDC', 'Crypto', 'crypto', 'Emerald Mint Bank']);
    }
}
