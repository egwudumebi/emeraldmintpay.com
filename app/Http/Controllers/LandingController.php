<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    /**
     * Display the Emerald Mint landing page.
     */
    public function index(): View
    {
        return view('landing', [
            'markets' => $this->markets(),
            'ticker' => $this->ticker(),
        ]);
    }

    /**
     * Illustrative spot quotes for the conversion matrix.
     *
     * @return list<array{symbol: string, name: string, pair: string, price: string, change: string, positive: bool}>
     */
    private function markets(): array
    {
        return [
            [
                'symbol' => 'BTC',
                'name' => 'Bitcoin',
                'pair' => 'BTC/USD',
                'price' => $this->usd(67240.18),
                'change' => '+4.20%',
                'positive' => true,
            ],
            [
                'symbol' => 'ETH',
                'name' => 'Ethereum',
                'pair' => 'ETH/USD',
                'price' => $this->usd(3486.55),
                'change' => '+2.80%',
                'positive' => true,
            ],
            [
                'symbol' => 'USDC',
                'name' => 'USD Coin',
                'pair' => 'USDC/USD',
                'price' => $this->usd(1),
                'change' => '+0.01%',
                'positive' => true,
            ],
        ];
    }

    /**
     * Illustrative quotes for the hero market strip.
     *
     * @return list<array{symbol: string, price: string, change: string}>
     */
    private function ticker(): array
    {
        return [
            ['symbol' => 'BTC', 'price' => $this->usd(67240.18), 'change' => '+4.2%'],
            ['symbol' => 'ETH', 'price' => $this->usd(3245.67), 'change' => '+3.8%'],
            ['symbol' => 'USDT', 'price' => $this->usd(1), 'change' => '+0.0%'],
            ['symbol' => 'SOL', 'price' => $this->usd(158.32), 'change' => '+5.1%'],
            ['symbol' => 'BNB', 'price' => $this->usd(598.21), 'change' => '+2.9%'],
        ];
    }

    private function usd(float|int $amount): string
    {
        return '$'.number_format((float) $amount, 2, '.', ',');
    }
}
