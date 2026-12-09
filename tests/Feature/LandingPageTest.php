<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_home_renders_the_emerald_mint_landing_page(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee([
            'The Wealth of Diamonds.',
            'The Agility of Mint.',
            'LIVE MARKETS',
            'USD Banking',
            'Open an Account',
            'Emerald Mint Bank',
            'Sovereign USD Accounts',
            'Liquid Crypto Portfolios',
            'Instant Conversion Engine',
            'Bitcoin',
            'Bank-Grade Encryption',
            'Regulated Liquidity Pools',
            'Emerald Mint Pay is a financial technology platform, not a bank.',
        ]);
    }
}
