<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Live fiat exchange rates for the public site.
 *
 * Rates come from Coinbase's public exchange-rate feed (fiat codes only) and are
 * cached briefly. The first quote seen each UTC day is kept as the day's open so
 * the board can show a "today" move without a paid historical feed.
 */
class CurrencyRateBoard
{
    /**
     * Pairs shown on the board, as [base, quote].
     *
     * @var list<array{0: string, 1: string}>
     */
    public const PAIRS = [
        ['EUR', 'USD'],
        ['GBP', 'USD'],
        ['USD', 'JPY'],
        ['USD', 'CAD'],
        ['USD', 'CHF'],
        ['AUD', 'USD'],
        ['USD', 'CNY'],
        ['USD', 'NGN'],
        ['USD', 'ZAR'],
        ['USD', 'AED'],
        ['USD', 'INR'],
        ['USD', 'MXN'],
    ];

    /**
     * Display names for each currency on the board.
     *
     * @var array<string, string>
     */
    public const NAMES = [
        'USD' => 'US Dollar',
        'EUR' => 'Euro',
        'GBP' => 'British Pound',
        'JPY' => 'Japanese Yen',
        'CAD' => 'Canadian Dollar',
        'CHF' => 'Swiss Franc',
        'AUD' => 'Australian Dollar',
        'CNY' => 'Chinese Yuan',
        'NGN' => 'Nigerian Naira',
        'ZAR' => 'South African Rand',
        'AED' => 'UAE Dirham',
        'INR' => 'Indian Rupee',
        'MXN' => 'Mexican Peso',
    ];

    /**
     * Units of each currency per one US dollar, used when the feed is unreachable.
     *
     * @var array<string, float>
     */
    private const FALLBACK = [
        'USD' => 1.0,
        'EUR' => 0.92,
        'GBP' => 0.79,
        'JPY' => 151.4,
        'CAD' => 1.37,
        'CHF' => 0.88,
        'AUD' => 1.52,
        'CNY' => 7.24,
        'NGN' => 1540.0,
        'ZAR' => 18.2,
        'AED' => 3.6725,
        'INR' => 83.4,
        'MXN' => 17.1,
    ];

    /**
     * @return array{quoted_at: string, source: string, pairs: list<array{pair: string, base: string, quote: string, name: string, rate: float, display: string, change: float, positive: bool}>}
     */
    public function board(): array
    {
        $snapshot = Cache::remember('emerald-mint.fx-rates', 30, fn (): array => $this->snapshot());
        $open = Cache::remember('emerald-mint.fx-open.'.now()->utc()->toDateString(), now()->addDay(), fn (): array => $snapshot['rates']);

        $pairs = [];

        foreach (self::PAIRS as [$base, $quote]) {
            $rate = $this->cross($snapshot['rates'], $base, $quote);
            $opening = $this->cross($open, $base, $quote);
            $change = $opening > 0 ? (($rate - $opening) / $opening) * 100 : 0.0;

            $pairs[] = [
                'pair' => $base.'/'.$quote,
                'base' => $base,
                'quote' => $quote,
                'name' => self::NAMES[$base === 'USD' ? $quote : $base],
                'rate' => $rate,
                'display' => $this->format($rate),
                'change' => round($change, 2),
                'positive' => $change >= 0,
            ];
        }

        return [
            'quoted_at' => $snapshot['quoted_at'],
            'source' => $snapshot['source'],
            'pairs' => $pairs,
        ];
    }

    /**
     * @return array{quoted_at: string, source: string, rates: array<string, float>}
     */
    private function snapshot(): array
    {
        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->retry(2, 200, function (Throwable $exception): bool {
                    return $exception instanceof ConnectionException
                        || ($exception instanceof RequestException && $exception->response->serverError());
                }, throw: false)
                ->acceptJson()
                ->get('https://api.coinbase.com/v2/exchange-rates', ['currency' => 'USD']);
        } catch (Throwable) {
            return $this->fallback();
        }

        if (! $response->successful()) {
            return $this->fallback();
        }

        /** @var array<string, mixed> $feed */
        $feed = $response->json('data.rates', []);
        $rates = ['USD' => 1.0];

        foreach (array_keys(self::NAMES) as $currency) {
            if ($currency === 'USD') {
                continue;
            }

            $value = $feed[$currency] ?? null;

            if (! is_numeric($value) || (float) $value <= 0) {
                return $this->fallback();
            }

            $rates[$currency] = (float) $value;
        }

        return [
            'quoted_at' => now()->toIso8601String(),
            'source' => 'live',
            'rates' => $rates,
        ];
    }

    /**
     * @return array{quoted_at: string, source: string, rates: array<string, float>}
     */
    private function fallback(): array
    {
        return [
            'quoted_at' => now()->toIso8601String(),
            'source' => 'indicative',
            'rates' => self::FALLBACK,
        ];
    }

    /**
     * Price of one unit of $base expressed in $quote.
     *
     * @param  array<string, float>  $perDollar
     */
    private function cross(array $perDollar, string $base, string $quote): float
    {
        $baseUnits = $perDollar[$base] ?? self::FALLBACK[$base];
        $quoteUnits = $perDollar[$quote] ?? self::FALLBACK[$quote];

        return $quoteUnits / $baseUnits;
    }

    private function format(float $rate): string
    {
        $decimals = match (true) {
            $rate >= 100 => 2,
            $rate >= 10 => 3,
            default => 4,
        };

        return number_format($rate, $decimals, '.', ',');
    }
}
