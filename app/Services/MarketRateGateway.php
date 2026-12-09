<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class MarketRateGateway
{
    /**
     * Units of each currency received for one US dollar.
     *
     * @var list<string>
     */
    private const CURRENCIES = ['USD', 'EUR', 'GBP', 'BTC', 'ETH', 'USDC'];

    /**
     * @return array{base: string, quoted_at: string, source: string, rates: array<string, float>}
     */
    public function book(): array
    {
        return Cache::remember('emerald-mint.market-rates', 10, function (): array {
            try {
                return $this->fromCoinbase();
            } catch (Throwable) {
                return $this->fallback();
            }
        });
    }

    /**
     * @return array{base: string, quoted_at: string, source: string, rates: array<string, float>}
     */
    private function fromCoinbase(): array
    {
        $response = Http::connectTimeout(3)
            ->timeout(5)
            ->retry(2, 200, function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && $exception->response->serverError());
            }, throw: false)
            ->acceptJson()
            ->get('https://api.coinbase.com/v2/exchange-rates', ['currency' => 'USD']);

        if (! $response->successful()) {
            return $this->fallback();
        }

        /** @var array<string, mixed> $rates */
        $rates = $response->json('data.rates', []);
        $book = [];

        foreach (self::CURRENCIES as $currency) {
            $value = $rates[$currency] ?? null;

            if (! is_numeric($value) || (float) $value <= 0) {
                return $this->fallback();
            }

            $book[$currency] = (float) $value;
        }

        $book['USD'] = 1.0;

        return [
            'base' => 'USD',
            'quoted_at' => now()->toIso8601String(),
            'source' => 'coinbase',
            'rates' => $book,
        ];
    }

    /**
     * @return array{base: string, quoted_at: string, source: string, rates: array<string, float>}
     */
    private function fallback(): array
    {
        return [
            'base' => 'USD',
            'quoted_at' => now()->toIso8601String(),
            'source' => 'fallback',
            'rates' => [
                'USD' => 1.0,
                'EUR' => 0.92,
                'GBP' => 0.78,
                'BTC' => 0.00001485,
                'ETH' => 0.00031,
                'USDC' => 1.0,
            ],
        ];
    }
}
