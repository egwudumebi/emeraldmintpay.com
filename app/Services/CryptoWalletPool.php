<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class CryptoWalletPool
{
    public const CACHE_KEY_FEES = 'emeraldmint_crypto_network_fees';

    /**
     * Pool of Emerald Mint Treasury addresses.
     *
     * @var array<string, array<string, list<string>>>
     */
    private const ADDRESS_POOLS = [
        'BTC' => [
            'Bitcoin (Mainnet)' => [
                'bc1qq35n5y7q2u6mrls7ndqesnxu8paur3ud7juqp6',
                'bc1qvdelkljg49upytdvyyzhujn5hl0q8cwavag8l4',
            ],
        ],
        'ETH' => [
            'Ethereum (ERC-20)' => [
                '0x1F67265E51dcF3379c57300F894BBE3096147a16',
                '0xDC839E5E290032374000cF77733B5eA961AE1675',
                '0xD1e0e733abF66d462abA8CB97a422ba622936b06',
            ],
        ],
        'USDT' => [
            'Tron (TRC-20)' => [
                'TV9rVpU5iyQrXSdqEQgpvT4RMa5QgXcsaz',
            ],
            'Ethereum (ERC-20)' => [
                '0xD1e0e733abF66d462abA8CB97a422ba622936b06',
            ],
        ],
        'USDC' => [
            'Solana (SPL)' => [
                'FAusrJ8fcXHrTCcoZ5uBZRFaWgda9rHmnJy1U8yY35zv',
            ],
        ],
    ];

    /**
     * Default base network fees customizable by admin.
     *
     * @var array<string, array{name: string, currency: string, network: string, fee: string, unit: string, note: string}>
     */
    private const DEFAULT_FEES = [
        'BTC' => [
            'name' => 'Bitcoin',
            'currency' => 'BTC',
            'network' => 'Bitcoin (Mainnet)',
            'fee' => '0.00020',
            'unit' => 'BTC',
            'note' => 'Dynamic on-chain miner network cost',
        ],
        'ETH' => [
            'name' => 'Ethereum',
            'currency' => 'ETH',
            'network' => 'Ethereum (ERC-20)',
            'fee' => '0.00250',
            'unit' => 'ETH',
            'note' => 'Base gas fee for smart contract execution',
        ],
        'USDT_TRC20' => [
            'name' => 'Tether USDT (TRC-20)',
            'currency' => 'USDT',
            'network' => 'Tron (TRC-20)',
            'fee' => '1.00',
            'unit' => 'USDT',
            'note' => 'Tron bandwidth and energy network cost',
        ],
        'USDT_ERC20' => [
            'name' => 'Tether USDT (ERC-20)',
            'currency' => 'USDT',
            'network' => 'Ethereum (ERC-20)',
            'fee' => '3.50',
            'unit' => 'USDT',
            'note' => 'Ethereum gas execution fee',
        ],
        'USDC_ERC20' => [
            'name' => 'USD Coin (ERC-20)',
            'currency' => 'USDC',
            'network' => 'Ethereum (ERC-20)',
            'fee' => '2.50',
            'unit' => 'USDC',
            'note' => 'Ethereum ERC-20 smart contract gas',
        ],
        'USDC_SOL' => [
            'name' => 'USD Coin (Solana)',
            'currency' => 'USDC',
            'network' => 'Solana (SPL)',
            'fee' => '0.50',
            'unit' => 'USDC',
            'note' => 'High-throughput Solana cluster micro-fee',
        ],
    ];

    /**
     * @return array<string, string>
     */
    public static function supportedCurrencies(): array
    {
        return [
            'BTC' => 'Bitcoin',
            'ETH' => 'Ethereum',
            'USDT' => 'Tether USD',
            'USDC' => 'USD Coin',
        ];
    }

    /**
     * @return list<string>
     */
    public static function networksFor(string $currency): array
    {
        $pools = self::ADDRESS_POOLS[$currency] ?? [];

        return array_keys($pools);
    }

    /**
     * Get assigned address for a user from the Treasury pool.
     */
    public static function addressFor(User $user, string $currency, ?string $network = null): string
    {
        $currencyPool = self::ADDRESS_POOLS[$currency] ?? self::ADDRESS_POOLS['BTC'];

        if (! $network || ! isset($currencyPool[$network])) {
            $network = array_key_first($currencyPool);
        }

        $addresses = $currencyPool[$network] ?? reset($currencyPool);

        // Deterministic allocation using user ID modulo address count
        $index = $user->id % count($addresses);

        return $addresses[$index] ?? $addresses[0];
    }

    /**
     * Get all network fees (including admin customizations).
     *
     * @return array<string, array{name: string, currency: string, network: string, fee: string, unit: string, note: string}>
     */
    public static function fees(): array
    {
        $custom = Cache::get(self::CACHE_KEY_FEES, []);

        if (! is_array($custom)) {
            $custom = [];
        }

        return array_replace_recursive(self::DEFAULT_FEES, $custom);
    }

    /**
     * Get the fee for a specific currency & network.
     */
    public static function feeFor(string $currency, ?string $network = null): array
    {
        $all = self::fees();

        if ($currency === 'BTC') {
            return $all['BTC'];
        }

        if ($currency === 'ETH') {
            return $all['ETH'];
        }

        if ($currency === 'USDT') {
            return str_contains((string) $network, 'TRC') ? $all['USDT_TRC20'] : $all['USDT_ERC20'];
        }

        if ($currency === 'USDC') {
            return str_contains((string) $network, 'Solana') ? $all['USDC_SOL'] : $all['USDC_ERC20'];
        }

        return [
            'name' => $currency,
            'currency' => $currency,
            'network' => $network ?? 'Mainnet',
            'fee' => '0.00',
            'unit' => $currency,
            'note' => 'Standard network fee',
        ];
    }

    /**
     * Admin updates a network fee.
     *
     * @param  array<string, string>  $updatedFees  Key => fee string
     */
    public static function updateFees(array $updatedFees): void
    {
        $current = self::fees();

        foreach ($updatedFees as $key => $fee) {
            if (isset($current[$key])) {
                $current[$key]['fee'] = number_format((float) $fee, 4, '.', '');
            }
        }

        Cache::forever(self::CACHE_KEY_FEES, $current);
    }

    /**
     * Get all address pools for admin inspection.
     *
     * @return array<string, array<string, list<string>>>
     */
    public static function allPools(): array
    {
        return self::ADDRESS_POOLS;
    }

    /**
     * Build user address pool structure with fees and explorer links.
     *
     * @return array<string, array{name: string, currency: string, networks: array<string, array{network: string, address: string, fee: string, unit: string, note: string, card_fee: string, explorer_address_url: string}>}>
     */
    public static function poolForUser(User $user): array
    {
        $cryptoCurrencies = self::supportedCurrencies();
        $cryptoPool = [];

        foreach ($cryptoCurrencies as $currency => $label) {
            $networks = self::networksFor($currency);
            $cryptoPool[$currency] = [
                'name' => $label,
                'currency' => $currency,
                'networks' => [],
            ];

            foreach ($networks as $network) {
                $address = self::addressFor($user, $currency, $network);
                $feeInfo = self::feeFor($currency, $network);
                $cardFee = self::cardFee('standard', $currency);
                $cryptoPool[$currency]['networks'][$network] = [
                    'network' => $network,
                    'address' => $address,
                    'fee' => $feeInfo['fee'],
                    'unit' => $feeInfo['unit'],
                    'note' => $feeInfo['note'],
                    'card_fee' => $cardFee['amount'],
                    'explorer_address_url' => self::explorerAddressUrl($currency, $network, $address),
                ];
            }
        }

        return $cryptoPool;
    }

    /**
     * Return block explorer URL for a given transaction hash.
     */
    public static function explorerUrl(string $currency, ?string $network, string $txid): string
    {
        $tx = trim($txid);

        if ($currency === 'BTC') {
            return 'https://mempool.space/tx/'.$tx;
        }

        if ($currency === 'USDT' && str_contains((string) $network, 'TRC')) {
            return 'https://tronscan.org/#/transaction/'.$tx;
        }

        if ($currency === 'USDC' && str_contains((string) $network, 'Solana')) {
            return 'https://solscan.io/tx/'.$tx;
        }

        return 'https://etherscan.io/tx/'.$tx;
    }

    /**
     * Return block explorer URL for a given wallet address.
     */
    public static function explorerAddressUrl(string $currency, ?string $network, string $address): string
    {
        $addr = trim($address);

        if ($currency === 'BTC') {
            return 'https://mempool.space/address/'.$addr;
        }

        if ($currency === 'USDT' && str_contains((string) $network, 'TRC')) {
            return 'https://tronscan.org/#/address/'.$addr;
        }

        if ($currency === 'USDC' && str_contains((string) $network, 'Solana')) {
            return 'https://solscan.io/account/'.$addr;
        }

        return 'https://etherscan.io/address/'.$addr;
    }

    /**
     * Return card issuance fee for a given tier and currency.
     *
     * @return array{usd: float, amount: string, currency: string}
     */
    public static function cardFee(string $tier = 'standard', string $currency = 'USDT'): array
    {
        $usdAmount = str_contains(strtolower($tier), 'metal') || str_contains(strtolower($tier), 'elite') ? 65.00 : 35.00;

        $rates = [
            'USDT' => (string) number_format($usdAmount, 2, '.', ''),
            'USDC' => (string) number_format($usdAmount, 2, '.', ''),
            'BTC' => (string) number_format($usdAmount / 95000, 6, '.', ''),
            'ETH' => (string) number_format($usdAmount / 3200, 5, '.', ''),
        ];

        return [
            'usd' => $usdAmount,
            'amount' => $rates[$currency] ?? (string) $usdAmount,
            'currency' => $currency,
        ];
    }

    /**
     * Convert a crypto deposit amount to its USD equivalent.
     */
    public static function usdEquivalent(string $currency, string $amount): string
    {
        $coin = strtoupper(trim($currency));

        if (in_array($coin, ['USD', 'USDT', 'USDC'], true)) {
            return bcadd($amount, '0', 8);
        }

        $fallbackPrices = [
            'BTC' => 95000.0,
            'ETH' => 3200.0,
        ];

        $usdPerUnit = $fallbackPrices[$coin] ?? 1.0;

        try {
            $book = app(MarketRateGateway::class)->book();
            $rate = $book['rates'][$coin] ?? null;
            if (is_numeric($rate) && (float) $rate > 0) {
                $usdPerUnit = 1.0 / (float) $rate;
            }
        } catch (\Throwable) {
            // Fall back to static spot reference price.
        }

        return bcmul($amount, number_format($usdPerUnit, 8, '.', ''), 8);
    }
}
