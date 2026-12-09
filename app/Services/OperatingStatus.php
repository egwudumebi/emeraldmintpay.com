<?php

namespace App\Services;

use App\PartnerBank;
use App\ServiceState;
use InvalidArgumentException;

class OperatingStatus
{
    public function __construct(private MarketRateGateway $rates) {}

    /**
     * @return array{checked_at: string, components: list<array{key: string, name: string, state: string, detail: string}>}
     */
    public function report(): array
    {
        return [
            'checked_at' => now()->toIso8601String(),
            'components' => [
                $this->rates(),
                $this->accounts(),
                $this->cards(),
                $this->transfers(),
            ],
        ];
    }

    /**
     * @return array{key: string, name: string, state: string, detail: string}
     */
    public function component(string $key): array
    {
        return match ($key) {
            'rates' => $this->rates(),
            'accounts' => $this->accounts(),
            'cards' => $this->cards(),
            'transfers' => $this->transfers(),
            default => throw new InvalidArgumentException('Unknown status component.'),
        };
    }

    /**
     * @return array{key: string, name: string, state: string, detail: string}
     */
    private function rates(): array
    {
        $live = ($this->rates->book()['source'] ?? '') === 'coinbase';

        return $this->line(
            'rates',
            'Rates',
            $live ? ServiceState::Live : ServiceState::Fallback,
            $live
                ? 'The public Coinbase book answered. Quotes on the conversion desk use that book.'
                : 'The public Coinbase book did not answer. Quotes are using the fallback book.',
        );
    }

    /**
     * @return array{key: string, name: string, state: string, detail: string}
     */
    private function accounts(): array
    {
        return $this->line(
            'accounts',
            'Accounts',
            ServiceState::Preview,
            'Accounts are active for USD treasury operations, deposits, and internal transfers.',
        );
    }

    /**
     * @return array{key: string, name: string, state: string, detail: string}
     */
    private function cards(): array
    {
        return $this->line(
            'cards',
            'Cards',
            ServiceState::Preview,
            'Corporate cards can be issued on USD accounts with monthly spend limits and PIN authorization.',
        );
    }

    /**
     * @return array{key: string, name: string, state: string, detail: string}
     */
    private function transfers(): array
    {
        return $this->line(
            'transfers',
            'Transfers',
            ServiceState::Preview,
            'Dollar moves stay on the book. Wires and ACH are prepared for '.PartnerBank::NAME.' and are not sent.',
        );
    }

    /**
     * @return array{key: string, name: string, state: string, detail: string}
     */
    private function line(string $key, string $name, ServiceState $state, string $detail): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'state' => $state->label(),
            'detail' => $detail,
        ];
    }
}
