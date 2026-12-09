<?php

namespace App\Services;

use App\ApprovalStatus;
use App\CardStatus;
use App\CustodyQuoteStatus;
use App\DollarAccount;
use App\Exceptions\ApprovalClosed;
use App\Exceptions\InsufficientHolding;
use App\Exceptions\LedgerAlreadyReversed;
use App\Models\CardPurchase;
use App\Models\CustodyQuote;
use App\Models\Holding;
use App\Models\LedgerEntry;
use App\Models\PaymentInstruction;
use App\Models\PreviewCard;
use App\Models\TransferApproval;
use App\Models\User;
use App\Models\YieldAccrual;
use App\PaymentDirection;
use App\PaymentRail;
use App\PaymentStatus;
use App\PurchaseStatus;
use App\YieldSleeve;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PreviewLedger
{
    public const SPOT = 'spot';

    public const PARTNER = 'partner';

    public const CARD = 'card';

    public const APPROVAL_THRESHOLD = '5000';

    /**
     * @var array<string, string>
     */
    private const OPENING = [
        'USD' => '25000',
        'EUR' => '0',
        'GBP' => '0',
        'BTC' => '0.25',
        'ETH' => '4',
        'USDC' => '5000',
        'USDT' => '0',
    ];

    /**
     * @var array<string, string>
     */
    private const OPENING_DOLLARS = [
        'operating' => '15000',
        'reserve' => '8000',
        'payroll' => '2000',
    ];

    /**
     * @return array<string, int>
     */
    public static function decimals(): array
    {
        return [
            'USD' => 2,
            'EUR' => 2,
            'GBP' => 2,
            'BTC' => 8,
            'ETH' => 6,
            'USDC' => 2,
            'USDT' => 2,
        ];
    }

    /**
     * @return list<string>
     */
    public static function currencies(): array
    {
        return array_keys(self::OPENING);
    }

    public static function bucketFor(string $currency): string
    {
        return $currency === 'USD' ? DollarAccount::Operating->value : self::SPOT;
    }

    public function needsApproval(string $amount): bool
    {
        return bccomp($amount, self::APPROVAL_THRESHOLD, 8) >= 0;
    }

    public function assertAvailable(User $user, string $from, string $amount): void
    {
        $account = DollarAccount::from($from);
        $holding = $user->holdings()->where('currency', 'USD')->where('bucket', $account->value)->first();

        if (! $holding instanceof Holding || bccomp((string) $holding->amount, $amount, 8) < 0) {
            throw new InsufficientHolding('The '.$account->label().' account does not have enough USD for that move.');
        }
    }

    public function approveTransfer(TransferApproval $approval, User $approver): LedgerEntry
    {
        return DB::transaction(function () use ($approval, $approver): LedgerEntry {
            $locked = $this->lockedApproval($approval);
            $requester = $locked->requester;

            if (! $requester instanceof User) {
                throw new ApprovalClosed('That move has already been decided.');
            }

            $entry = $this->transfer(
                $requester,
                (string) $locked->from_bucket,
                (string) $locked->to_bucket,
                (string) $locked->amount,
            );

            $locked->status = ApprovalStatus::Approved;
            $locked->approver()->associate($approver);
            $locked->decided_at = now();
            $locked->save();

            return $entry;
        });
    }

    public function declineTransfer(TransferApproval $approval, User $actor): void
    {
        DB::transaction(function () use ($approval, $actor): void {
            $locked = $this->lockedApproval($approval);
            $locked->status = ApprovalStatus::Declined;
            $locked->decided_at = now();

            if ($locked->requester instanceof User && ! $actor->is($locked->requester)) {
                $locked->approver()->associate($actor);
            }

            $locked->save();
        });
    }

    private function lockedApproval(TransferApproval $approval): TransferApproval
    {
        $locked = TransferApproval::query()->whereKey($approval->id)->lockForUpdate()->first();

        if (! $locked instanceof TransferApproval || $locked->status !== ApprovalStatus::Pending) {
            throw new ApprovalClosed('That move has already been decided.');
        }

        $locked->load('requester');

        return $locked;
    }

    public function openEmpty(User $user): void
    {
        foreach (self::OPENING as $currency => $amount) {
            if ($currency === 'USD') {
                foreach (array_keys(self::OPENING_DOLLARS) as $bucket) {
                    $user->holdings()->create([
                        'currency' => 'USD',
                        'bucket' => $bucket,
                        'amount' => '0',
                    ]);
                }

                continue;
            }

            $user->holdings()->create([
                'currency' => $currency,
                'bucket' => self::SPOT,
                'amount' => '0',
            ]);
        }
    }

    public function open(User $user): void
    {
        foreach (self::OPENING as $currency => $amount) {
            if ($currency === 'USD') {
                foreach (self::OPENING_DOLLARS as $bucket => $dollarAmount) {
                    $user->holdings()->create([
                        'currency' => 'USD',
                        'bucket' => $bucket,
                        'amount' => $dollarAmount,
                    ]);
                }

                continue;
            }

            $user->holdings()->create([
                'currency' => $currency,
                'bucket' => self::SPOT,
                'amount' => $amount,
            ]);
        }
    }

    /**
     * @param  array<string, float|int|string>  $rates
     */
    public function convert(User $user, string $from, string $to, string $amount, array $rates): LedgerEntry
    {
        $user->ensureOpen();
        $received = $this->quotedReceive($from, $to, $amount, $rates);

        return DB::transaction(
            fn (): LedgerEntry => $this->moveQuoted($user, $from, $to, $amount, $received, 'conversion'),
        );
    }

    /**
     * @param  array<string, float|int|string>  $rates
     */
    public function quotedReceive(string $from, string $to, string $amount, array $rates): string
    {
        $fromRate = $rates[$from] ?? null;
        $toRate = $rates[$to] ?? null;

        if (! is_numeric($fromRate) || ! is_numeric($toRate) || (float) $fromRate <= 0 || (float) $toRate <= 0) {
            throw new InsufficientHolding('The rate book cannot price that pair.');
        }

        return bcmul(bcdiv($amount, $this->rate($fromRate), 12), $this->rate($toRate), 8);
    }

    public function settleQuote(CustodyQuote $quote): LedgerEntry
    {
        return DB::transaction(function () use ($quote): LedgerEntry {
            $locked = CustodyQuote::query()->whereKey($quote->id)->lockForUpdate()->first();

            if (! $locked instanceof CustodyQuote || $locked->status !== CustodyQuoteStatus::Quoted) {
                throw new ApprovalClosed('That quote has already been settled.');
            }

            if ($locked->expires_at === null || $locked->expires_at->lte(now())) {
                throw new ApprovalClosed('That quote has expired. Request a new one.');
            }

            $user = $locked->user;

            if (! $user instanceof User) {
                throw new ApprovalClosed('That quote has already been settled.');
            }

            $user->ensureOpen();
            $entry = $this->moveQuoted($user, (string) $locked->from_currency, (string) $locked->to_currency, (string) $locked->from_amount, (string) $locked->to_amount, 'settlement');
            $locked->status = CustodyQuoteStatus::Settled;
            $locked->ledgerEntry()->associate($entry);
            $locked->settled_at = now();
            $locked->save();

            return $entry;
        });
    }

    public function transfer(User $user, string $from, string $to, string $amount): LedgerEntry
    {
        $user->ensureOpen();

        $fromAccount = DollarAccount::from($from);
        $toAccount = DollarAccount::from($to);

        return DB::transaction(function () use ($user, $fromAccount, $toAccount, $amount): LedgerEntry {
            $holdings = $this->lockedHoldings($user, [
                ['USD', $fromAccount->value],
                ['USD', $toAccount->value],
            ]);

            $source = $this->findHolding($holdings, 'USD', $fromAccount->value);
            $destination = $this->findHolding($holdings, 'USD', $toAccount->value);

            if (bccomp((string) $source->amount, $amount, 8) < 0) {
                throw new InsufficientHolding('The '.$fromAccount->label().' account does not have enough USD for that move.');
            }

            $source->amount = bcsub((string) $source->amount, $amount, 8);
            $destination->amount = bcadd((string) $destination->amount, $amount, 8);
            $source->save();
            $destination->save();

            return $user->ledgerEntries()->create([
                'kind' => 'transfer',
                'from_currency' => 'USD',
                'from_bucket' => $fromAccount->value,
                'to_currency' => 'USD',
                'to_bucket' => $toAccount->value,
                'from_amount' => $amount,
                'to_amount' => $amount,
            ]);
        });
    }

    /**
     * @param  array{rail: PaymentRail, bucket: string, amount: string, counterparty_name: string, bank_name: string, routing_number: string, account_last4: string, account_type: ?string, reference: ?string}  $attributes
     */
    public function prepareSend(User $user, array $attributes): PaymentInstruction
    {
        $user->ensureOpen();

        return DB::transaction(function () use ($user, $attributes): PaymentInstruction {
            $entry = $this->postDollarMove($user, $attributes['bucket'], self::PARTNER, $attributes['amount']);

            return $user->paymentInstructions()->create([
                ...$attributes,
                'direction' => PaymentDirection::Send,
                'status' => PaymentStatus::Prepared,
                'ledger_entry_id' => $entry->id,
                'decided_at' => now(),
            ]);
        });
    }

    public function approvePayment(PaymentInstruction $payment, User $approver): PaymentInstruction
    {
        return DB::transaction(function () use ($payment, $approver): PaymentInstruction {
            $locked = $this->lockedPayment($payment);
            $requester = $locked->requester;

            if (! $requester instanceof User) {
                throw new ApprovalClosed('That payment has already been decided.');
            }

            $requester->ensureOpen();
            $entry = $this->postDollarMove($requester, (string) $locked->bucket, self::PARTNER, (string) $locked->amount);
            $locked->status = PaymentStatus::Prepared;
            $locked->approver()->associate($approver);
            $locked->ledgerEntry()->associate($entry);
            $locked->decided_at = now();
            $locked->save();

            return $locked;
        });
    }

    public function declinePayment(PaymentInstruction $payment, User $actor): void
    {
        DB::transaction(function () use ($payment, $actor): void {
            $locked = $this->lockedPayment($payment);
            $locked->status = PaymentStatus::Cancelled;
            $locked->decided_at = now();

            if ($locked->requester instanceof User && ! $actor->is($locked->requester)) {
                $locked->approver()->associate($actor);
            }

            $locked->save();
        });
    }

    public function cancelPreparedSend(PaymentInstruction $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $locked = $this->lockedPreparedSend($payment);
            $requester = $locked->requester;

            if (! $requester instanceof User) {
                throw new ApprovalClosed('That payment has already been decided.');
            }

            $requester->ensureOpen();
            $this->postDollarMove($requester, self::PARTNER, (string) $locked->bucket, (string) $locked->amount);
            $locked->status = PaymentStatus::Cancelled;
            $locked->decided_at = now();
            $locked->save();
        });
    }

    public function cancelPreparedReceive(PaymentInstruction $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $locked = PaymentInstruction::query()->whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked instanceof PaymentInstruction || $locked->status !== PaymentStatus::Prepared || $locked->direction !== PaymentDirection::Receive) {
                throw new ApprovalClosed('That payment has already been decided.');
            }

            $locked->status = PaymentStatus::Cancelled;
            $locked->decided_at = now();
            $locked->save();
        });
    }

    public function reverse(LedgerEntry $entry): LedgerEntry
    {
        return DB::transaction(function () use ($entry): LedgerEntry {
            $original = LedgerEntry::query()->whereKey($entry->id)->lockForUpdate()->first();

            if (! $original instanceof LedgerEntry || $original->reversal()->lockForUpdate()->exists()) {
                throw new LedgerAlreadyReversed('That ledger line has already been corrected.');
            }

            $owner = $original->user;

            if (! $owner instanceof User) {
                throw new InsufficientHolding('That ledger line cannot be corrected.');
            }

            $fromCurrency = (string) $original->to_currency;
            $fromBucket = (string) $original->to_bucket;
            $fromAmount = (string) $original->to_amount;
            $toCurrency = (string) $original->from_currency;
            $toBucket = (string) $original->from_bucket;
            $toAmount = (string) $original->from_amount;
            $holdings = $this->lockedHoldings($owner, [
                [$fromCurrency, $fromBucket],
                [$toCurrency, $toBucket],
            ]);
            $source = $this->findHolding($holdings, $fromCurrency, $fromBucket);
            $destination = $this->findHolding($holdings, $toCurrency, $toBucket);

            if (bccomp((string) $source->amount, $fromAmount, 8) < 0) {
                throw new InsufficientHolding('Your account does not have enough '.$fromCurrency.' to correct that line.');
            }

            $source->amount = bcsub((string) $source->amount, $fromAmount, 8);
            $destination->amount = bcadd((string) $destination->amount, $toAmount, 8);
            $source->save();
            $destination->save();

            $correction = $owner->ledgerEntries()->create([
                'reversal_of_id' => $original->id,
                'kind' => 'correction',
                'from_currency' => $fromCurrency,
                'from_bucket' => $fromBucket,
                'to_currency' => $toCurrency,
                'to_bucket' => $toBucket,
                'from_amount' => $fromAmount,
                'to_amount' => $toAmount,
            ]);

            PaymentInstruction::query()
                ->where('ledger_entry_id', $original->id)
                ->where('status', PaymentStatus::Prepared)
                ->update([
                    'status' => PaymentStatus::Cancelled->value,
                    'decided_at' => now(),
                ]);

            CardPurchase::query()
                ->where('ledger_entry_id', $original->id)
                ->where('status', PurchaseStatus::Posted)
                ->update([
                    'status' => PurchaseStatus::Cancelled->value,
                    'decided_at' => now(),
                ]);

            return $correction;
        });
    }

    public function postPurchase(PreviewCard $card, string $merchant, string $amount): CardPurchase
    {
        $holder = $this->openCard($card);

        return DB::transaction(function () use ($card, $holder, $merchant, $amount): CardPurchase {
            $locked = $this->lockedOpenCard($card);
            $this->assertWithinCeiling($locked, $amount);
            $entry = $this->moveDollars($holder, (string) $locked->bucket, self::CARD, $amount, 'card');

            return $locked->purchases()->create([
                'user_id' => $holder->id,
                'merchant' => $merchant,
                'amount' => $amount,
                'status' => PurchaseStatus::Posted,
                'ledger_entry_id' => $entry->id,
                'decided_at' => now(),
            ]);
        });
    }

    public function queuePurchase(PreviewCard $card, string $merchant, string $amount): CardPurchase
    {
        $holder = $this->openCard($card);

        return DB::transaction(function () use ($card, $holder, $merchant, $amount): CardPurchase {
            $locked = $this->lockedOpenCard($card);
            $this->assertWithinCeiling($locked, $amount);

            return $locked->purchases()->create([
                'user_id' => $holder->id,
                'merchant' => $merchant,
                'amount' => $amount,
                'status' => PurchaseStatus::Pending,
            ]);
        });
    }

    public function approvePurchase(CardPurchase $purchase, User $approver): CardPurchase
    {
        return DB::transaction(function () use ($purchase, $approver): CardPurchase {
            $locked = CardPurchase::query()->whereKey($purchase->id)->lockForUpdate()->first();

            if (! $locked instanceof CardPurchase || $locked->status !== PurchaseStatus::Pending) {
                throw new ApprovalClosed('That purchase has already been decided.');
            }

            $locked->load(['holder', 'card']);
            $holder = $locked->holder;
            $card = $locked->card;

            if (! $holder instanceof User || ! $card instanceof PreviewCard) {
                throw new ApprovalClosed('That purchase has already been decided.');
            }

            $holder->ensureOpen();
            $card = $this->lockedOpenCard($card);
            $this->assertWithinCeiling($card, '0');
            $entry = $this->moveDollars($holder, (string) $card->bucket, self::CARD, (string) $locked->amount, 'card');
            $locked->status = PurchaseStatus::Posted;
            $locked->approver()->associate($approver);
            $locked->ledgerEntry()->associate($entry);
            $locked->decided_at = now();
            $locked->save();

            return $locked;
        });
    }

    public function declinePurchase(CardPurchase $purchase, User $actor): void
    {
        DB::transaction(function () use ($purchase, $actor): void {
            $locked = CardPurchase::query()->whereKey($purchase->id)->lockForUpdate()->first();

            if (! $locked instanceof CardPurchase || $locked->status !== PurchaseStatus::Pending) {
                throw new ApprovalClosed('That purchase has already been decided.');
            }

            $locked->load('holder');
            $locked->status = PurchaseStatus::Cancelled;
            $locked->decided_at = now();

            if ($locked->holder instanceof User && ! $actor->is($locked->holder)) {
                $locked->approver()->associate($actor);
            }

            $locked->save();
        });
    }

    private function postDollarMove(User $user, string $fromBucket, string $toBucket, string $amount): LedgerEntry
    {
        return $this->moveDollars($user, $fromBucket, $toBucket, $amount, 'payment');
    }

    private function moveDollars(User $user, string $fromBucket, string $toBucket, string $amount, string $kind): LedgerEntry
    {
        foreach ([$fromBucket, $toBucket] as $bucket) {
            if (! in_array($bucket, [self::PARTNER, self::CARD], true)) {
                continue;
            }

            $user->holdings()->firstOrCreate(
                ['currency' => 'USD', 'bucket' => $bucket],
                ['amount' => '0'],
            );
        }

        $holdings = $this->lockedHoldings($user, [
            ['USD', $fromBucket],
            ['USD', $toBucket],
        ]);
        $source = $this->findHolding($holdings, 'USD', $fromBucket);
        $destination = $this->findHolding($holdings, 'USD', $toBucket);

        if (bccomp((string) $source->amount, $amount, 8) < 0) {
            $name = match ($fromBucket) {
                self::PARTNER => 'Partner hold',
                self::CARD => 'Card spend',
                default => DollarAccount::from($fromBucket)->label().' account',
            };
            $purpose = $kind === 'card' ? 'purchase' : 'payment';

            throw new InsufficientHolding('The '.$name.' does not have enough USD for that '.$purpose.'.');
        }

        $source->amount = bcsub((string) $source->amount, $amount, 8);
        $destination->amount = bcadd((string) $destination->amount, $amount, 8);
        $source->save();
        $destination->save();

        return $user->ledgerEntries()->create([
            'kind' => $kind,
            'from_currency' => 'USD',
            'from_bucket' => $fromBucket,
            'to_currency' => 'USD',
            'to_bucket' => $toBucket,
            'from_amount' => $amount,
            'to_amount' => $amount,
        ]);
    }

    private function openCard(PreviewCard $card): User
    {
        $holder = $card->holder;

        if (! $holder instanceof User) {
            throw new ApprovalClosed('That card is frozen.');
        }

        $holder->ensureOpen();

        if ($card->status !== CardStatus::Open) {
            throw new ApprovalClosed('That card is frozen.');
        }

        return $holder;
    }

    private function lockedOpenCard(PreviewCard $card): PreviewCard
    {
        $locked = PreviewCard::query()->whereKey($card->id)->lockForUpdate()->first();

        if (! $locked instanceof PreviewCard || $locked->status !== CardStatus::Open) {
            throw new ApprovalClosed('That card is frozen.');
        }

        return $locked;
    }

    private function assertWithinCeiling(PreviewCard $card, string $amount): void
    {
        $reserved = '0';
        $amounts = CardPurchase::query()
            ->where('preview_card_id', $card->id)
            ->whereIn('status', [PurchaseStatus::Posted, PurchaseStatus::Pending])
            ->lockForUpdate()
            ->pluck('amount');

        foreach ($amounts as $reservedAmount) {
            $reserved = bcadd($reserved, (string) $reservedAmount, 8);
        }

        if (bccomp(bcadd($reserved, $amount, 8), (string) $card->spend_limit, 8) === 1) {
            throw new InsufficientHolding('That purchase is above the remaining ceiling on this card.');
        }
    }

    private function lockedPayment(PaymentInstruction $payment): PaymentInstruction
    {
        $locked = PaymentInstruction::query()->whereKey($payment->id)->lockForUpdate()->first();

        if (! $locked instanceof PaymentInstruction || $locked->status !== PaymentStatus::Pending) {
            throw new ApprovalClosed('That payment has already been decided.');
        }

        $locked->load('requester');

        return $locked;
    }

    private function lockedPreparedSend(PaymentInstruction $payment): PaymentInstruction
    {
        $locked = PaymentInstruction::query()->whereKey($payment->id)->lockForUpdate()->first();

        if (! $locked instanceof PaymentInstruction || $locked->status !== PaymentStatus::Prepared || $locked->direction !== PaymentDirection::Send) {
            throw new ApprovalClosed('That payment has already been decided.');
        }

        $locked->load('requester');

        return $locked;
    }

    private function moveQuoted(User $user, string $from, string $to, string $amount, string $received, string $kind): LedgerEntry
    {
        $sourceBucket = self::bucketFor($from);
        $destinationBucket = self::bucketFor($to);
        $holdings = $this->lockedHoldings($user, [
            [$from, $sourceBucket],
            [$to, $destinationBucket],
        ]);
        $source = $this->findHolding($holdings, $from, $sourceBucket);
        $destination = $this->findHolding($holdings, $to, $destinationBucket);

        if (bccomp((string) $source->amount, $amount, 8) < 0) {
            $account = $from === 'USD' ? 'operating account' : 'account ledger';

            throw new InsufficientHolding('The '.$account.' does not have enough '.$from.' for that conversion.');
        }

        $source->amount = bcsub((string) $source->amount, $amount, 8);
        $destination->amount = bcadd((string) $destination->amount, $received, 8);
        $source->save();
        $destination->save();

        return $user->ledgerEntries()->create([
            'kind' => $kind,
            'from_currency' => $from,
            'from_bucket' => $sourceBucket,
            'to_currency' => $to,
            'to_bucket' => $destinationBucket,
            'from_amount' => $amount,
            'to_amount' => $received,
        ]);
    }

    /**
     * @return list<LedgerEntry>
     */
    public function accrueYield(User $user, Carbon $day): array
    {
        $user->ensureOpen();
        $date = $day->toDateString();

        return DB::transaction(function () use ($user, $date): array {
            $entries = [];
            $alreadyPosted = 0;

            foreach (YieldSleeve::ASSETS as $currency => $rate) {
                $existing = YieldAccrual::query()
                    ->where('user_id', $user->id)
                    ->where('currency', $currency)
                    ->whereDate('accrued_on', $date)
                    ->lockForUpdate()
                    ->first();

                if ($existing instanceof YieldAccrual) {
                    $alreadyPosted++;

                    continue;
                }

                $holdings = $this->lockedHoldings($user, [[$currency, self::SPOT]]);
                $holding = $this->findHolding($holdings, $currency, self::SPOT);
                $balance = (string) $holding->amount;

                if (bccomp($balance, '0', 8) !== 1) {
                    continue;
                }

                $amount = YieldSleeve::dailyAmount($balance, $rate);

                if (bccomp($amount, '0', 8) !== 1) {
                    continue;
                }

                $holding->amount = bcadd($balance, $amount, 8);
                $holding->save();

                $entry = $user->ledgerEntries()->create([
                    'kind' => 'yield',
                    'from_currency' => $currency,
                    'from_bucket' => self::SPOT,
                    'to_currency' => $currency,
                    'to_bucket' => self::SPOT,
                    'from_amount' => '0',
                    'to_amount' => $amount,
                ]);

                $user->yieldAccruals()->create([
                    'ledger_entry_id' => $entry->id,
                    'currency' => $currency,
                    'bucket' => self::SPOT,
                    'balance_basis' => $balance,
                    'annual_rate' => $rate,
                    'amount' => $amount,
                    'accrued_on' => $date,
                ]);

                $entries[] = $entry;
            }

            if ($entries === [] && $alreadyPosted > 0) {
                throw new ApprovalClosed('Today\'s preview accrual is already on the book.');
            }

            if ($entries === []) {
                throw new InsufficientHolding('There is no eligible balance to accrue.');
            }

            return $entries;
        });
    }

    private function rate(float|int|string $rate): string
    {
        return number_format((float) $rate, 12, '.', '');
    }

    /**
     * @param  list<array{0: string, 1: string}>  $pairs
     * @return list<Holding>
     */
    private function lockedHoldings(User $user, array $pairs): array
    {
        $holdings = Holding::query()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($pairs): void {
                foreach ($pairs as [$currency, $bucket]) {
                    $query->orWhere(function ($pair) use ($currency, $bucket): void {
                        $pair->where('currency', $currency)->where('bucket', $bucket);
                    });
                }
            })
            ->orderBy('currency')
            ->orderBy('bucket')
            ->lockForUpdate()
            ->get()
            ->all();

        return $holdings;
    }

    /**
     * @param  list<Holding>  $holdings
     */
    private function findHolding(array $holdings, string $currency, string $bucket): Holding
    {
        foreach ($holdings as $holding) {
            if ($holding->currency === $currency && $holding->bucket === $bucket) {
                return $holding;
            }
        }

        throw new InsufficientHolding('That currency is not held on this account.');
    }
}
