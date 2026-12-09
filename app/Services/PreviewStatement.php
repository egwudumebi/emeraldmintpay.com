<?php

namespace App\Services;

use App\DollarAccount;
use App\Models\Holding;
use App\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PreviewStatement
{
    public function parseMonth(string $month): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m', $month);
        } catch (\Throwable) {
            return null;
        }

        if (! $parsed instanceof Carbon || $parsed->format('Y-m') !== $month) {
            return null;
        }

        return $parsed->startOfMonth();
    }

    /**
     * @return list<string>
     */
    public function months(User $user): array
    {
        $cursor = $user->created_at->copy()->startOfMonth();
        $end = now()->copy()->startOfMonth();
        $months = [];

        while ($cursor->lessThanOrEqualTo($end)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return array_reverse($months);
    }

    /**
     * @return array{
     *     label: string,
     *     period: string,
     *     lines: list<array{name: string, opening: string, received: string, sent: string, closing: string}>,
     *     entries: Collection<int, LedgerEntry>
     * }
     */
    public function build(User $user, Carbon $start): array
    {
        return $this->buildRange($user, $start->copy()->startOfDay(), $start->copy()->endOfMonth(), $start->format('F Y'));
    }

    /**
     * @return array{
     *     label: string,
     *     period: string,
     *     from_date: string,
     *     to_date: string,
     *     lines: list<array{name: string, currency: string, opening: string, received: string, sent: string, closing: string}>,
     *     entries: Collection<int, LedgerEntry>
     * }
     */
    public function buildRange(User $user, Carbon $start, Carbon $end, ?string $customLabel = null): array
    {
        $rangeStart = $start->copy()->startOfDay();
        $rangeEnd = $end->copy()->endOfDay();
        $entries = $user->ledgerEntries()
            ->whereIn('kind', ['conversion', 'transfer', 'correction', 'payment', 'settlement', 'yield', 'card'])
            ->oldest()
            ->get();
        $during = $entries->filter(
            fn (LedgerEntry $entry): bool => $entry->created_at !== null
                && $entry->created_at->greaterThanOrEqualTo($rangeStart)
                && $entry->created_at->lessThanOrEqualTo($rangeEnd),
        );
        $later = $entries->filter(
            fn (LedgerEntry $entry): bool => $entry->created_at !== null && $entry->created_at->greaterThan($rangeEnd),
        );
        $periodEnd = $rangeEnd->greaterThan(now()) ? now() : $rangeEnd;

        return [
            'label' => $customLabel ?? ($rangeStart->format('M j, Y').' – '.$periodEnd->format('M j, Y')),
            'period' => $rangeStart->format('F j, Y').' – '.$periodEnd->format('F j, Y'),
            'from_date' => $rangeStart->toDateString(),
            'to_date' => $periodEnd->toDateString(),
            'lines' => $this->lines($user, $during, $later),
            'entries' => $during->sortByDesc(fn (LedgerEntry $entry) => $entry->created_at?->getTimestamp() ?? 0)->values(),
        ];
    }

    /**
     * @param   array{
     *     label: string,
     *     period: string,
     *     from_date: string,
     *     to_date: string,
     *     lines: list<array{name: string, currency: string, opening: string, received: string, sent: string, closing: string}>,
     *     entries: Collection<int, LedgerEntry>
     * }  $statement
     */
    public function toCsv(User $user, array $statement): string
    {
        $rows = [
            ['Emerald Mint Pay Bank — Official Account Statement'],
            ['Account Holder', $user->name, 'Entity', $user->entity->label()],
            ['Statement Period', $statement['period'], 'From', $statement['from_date'], 'To', $statement['to_date']],
            [],
            ['ACCOUNT BALANCES'],
            ['Account / Asset', 'Currency', 'Opening Balance', 'Total In', 'Total Out', 'Closing Balance'],
        ];

        foreach ($statement['lines'] as $line) {
            $rows[] = [
                $line['name'],
                $line['currency'] ?? 'USD',
                $line['opening'],
                $line['received'],
                $line['sent'],
                $line['closing'],
            ];
        }

        $rows[] = [];
        $rows[] = ['SETTLED ACTIVITY IN PERIOD'];
        $rows[] = ['Date (UTC)', 'Type', 'Summary', 'Reference'];

        foreach ($statement['entries'] as $entry) {
            $rows[] = [
                $entry->created_at?->format('Y-m-d H:i:s') ?? '',
                $entry->kindLabel(),
                $entry->summary(),
                (string) ($entry->reference ?? 'BOOK-'.$entry->id),
            ];
        }

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return '';
        }

        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    /**
     * @param  Collection<int, LedgerEntry>  $during
     * @param  Collection<int, LedgerEntry>  $later
     * @return list<array{name: string, opening: string, received: string, sent: string, closing: string}>
     */
    private function lines(User $user, Collection $during, Collection $later): array
    {
        $lines = [];

        foreach ($this->orderedHoldings($user) as $holding) {
            [$sent, $received] = $this->totals($during, $holding);
            [$laterSent, $laterReceived] = $this->totals($later, $holding);
            $current = (string) $holding->amount;
            $closing = bcadd(bcsub($current, $laterReceived, 8), $laterSent, 8);
            $opening = bcadd(bcsub($closing, $received, 8), $sent, 8);

            $lines[] = [
                'name' => $holding->currency === 'USD' ? $holding->accountName() : $holding->currency,
                'currency' => $holding->currency,
                'opening' => $this->format($holding->currency, $opening),
                'received' => $this->format($holding->currency, $received),
                'sent' => $this->format($holding->currency, $sent),
                'closing' => $this->format($holding->currency, $closing),
            ];
        }

        return $lines;
    }

    /**
     * @return list<Holding>
     */
    private function orderedHoldings(User $user): array
    {
        $holdings = $user->holdings()->get();
        $ordered = [];

        foreach (DollarAccount::cases() as $account) {
            $holding = $holdings->first(
                fn (Holding $candidate): bool => $candidate->currency === 'USD' && $candidate->bucket === $account->value,
            );

            if ($holding instanceof Holding) {
                $ordered[] = $holding;
            }
        }

        $partner = $holdings->first(
            fn (Holding $candidate): bool => $candidate->currency === 'USD' && $candidate->bucket === PreviewLedger::PARTNER,
        );

        if ($partner instanceof Holding && bccomp((string) $partner->amount, '0', 8) !== 0) {
            $ordered[] = $partner;
        }

        $cardSpend = $holdings->first(
            fn (Holding $candidate): bool => $candidate->currency === 'USD' && $candidate->bucket === PreviewLedger::CARD,
        );

        if ($cardSpend instanceof Holding && bccomp((string) $cardSpend->amount, '0', 8) !== 0) {
            $ordered[] = $cardSpend;
        }

        foreach ($holdings->where('currency', '!=', 'USD')->sortBy('currency') as $holding) {
            if ($holding instanceof Holding) {
                $ordered[] = $holding;
            }
        }

        return $ordered;
    }

    /**
     * @param  Collection<int, LedgerEntry>  $entries
     * @return array{0: string, 1: string}
     */
    private function totals(Collection $entries, Holding $holding): array
    {
        $sent = '0';
        $received = '0';

        foreach ($entries as $entry) {
            if ($entry->from_currency === $holding->currency && (string) $entry->from_bucket === (string) $holding->bucket) {
                $sent = bcadd($sent, (string) $entry->from_amount, 8);
            }

            if ($entry->to_currency === $holding->currency && (string) $entry->to_bucket === (string) $holding->bucket) {
                $received = bcadd($received, (string) $entry->to_amount, 8);
            }
        }

        return [$sent, $received];
    }

    private function format(string $currency, string $amount): string
    {
        $places = PreviewLedger::decimals()[$currency] ?? 2;

        return number_format((float) $amount, $places, '.', ',');
    }
}
