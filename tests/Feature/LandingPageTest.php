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
            'Emerald Mint is a financial technology company and is not an FDIC-insured bank. Banking services provided by Column N.A., Member FDIC.',
        ], false);
        $response->assertSee(route('rates.currencies'), false);
    }

    public function test_currencies_show_flags_in_the_strip_table_and_converter(): void
    {
        Http::fake(['api.coinbase.com/*' => Http::response([], 503)]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('13 currencies', false);
        $response->assertSee(['ACH transfers', 'Domestic wires', 'International wires', 'Debit card', 'Identity-verified customers', 'PIN-approved transfers', 'Encrypted documents']);
        $response->assertDontSee(['Mastercard', 'Visa']);
        $response->assertSee(['aria-label="EUR flag"', 'aria-label="NGN flag"', 'aria-label="JPY flag"'], false);
        $response->assertSee('data-fx-pick="EUR:USD"', false);
        $response->assertSee('data-fx-picker-option="GBP"', false);
        $response->assertSee('<option value="EUR" selected>EUR — Euro</option>', false);
    }

    public function test_home_no_longer_reads_like_a_crypto_site(): void
    {
        Http::fake(['api.coinbase.com/*' => Http::response([], 503)]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee(['Bitcoin', 'BTC', 'ETH', 'USDT', 'USDC', 'Crypto', 'crypto', 'Emerald Mint Bank']);
    }
}
