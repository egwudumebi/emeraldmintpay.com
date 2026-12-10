<?php

namespace App\Http\Controllers;

use App\AuditAction;
use App\CardApplicationStatus;
use App\CardStatus;
use App\CardTier;
use App\DollarAccount;
use App\Exceptions\ApprovalClosed;
use App\Exceptions\BookFrozen;
use App\Exceptions\InsufficientHolding;
use App\Exceptions\LedgerAlreadyReversed;
use App\Http\Requests\StoreCardApplicationRequest;
use App\Http\Requests\StoreCardPurchaseRequest;
use App\Http\Requests\StorePreviewCardRequest;
use App\Mail\CardApplicationMail;
use App\Models\CardPurchase;
use App\Models\PreviewCard;
use App\Models\User;
use App\PreviewSanctions;
use App\ScreeningSource;
use App\ScreeningStatus;
use App\Services\AuditLog;
use App\Services\BookAlerts;
use App\Services\CryptoWalletPool;
use App\Services\PreviewLedger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CardController extends Controller
{
    public function index(): View
    {
        $user = $this->actor();

        return view('desk.cards', [
            'cards' => $user->previewCards()->with('purchases')->latest()->get(),
            'applications' => $user->cardApplications()->latest()->get(),
            'incoming' => CardPurchase::query()
                ->pending()
                ->where('user_id', '!=', $user->id)
                ->whereHas('holder', fn ($query) => $query->where('entity', $user->entity))
                ->with(['holder', 'card'])
                ->latest()
                ->get(),
            'accounts' => DollarAccount::cases(),
            'bucketBalances' => $user->holdings()->where('currency', 'USD')->get()->keyBy('bucket'),
            'blocked' => $this->blockedReason($user),
            'cardSpend' => $user->holdings()->where('currency', 'USD')->where('bucket', PreviewLedger::CARD)->first(),
            'cryptoPool' => CryptoWalletPool::poolForUser($user),
            'networkFees' => CryptoWalletPool::fees(),
            'cardTiers' => CardTier::cases(),
        ]);
    }

    public function apply(StoreCardApplicationRequest $request, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $user = $this->actor();

        if ($user->isFrozen()) {
            return back()->withErrors(['label' => 'This account is frozen.'])->withInput();
        }

        $tierEnum = CardTier::resolve($request->string('card_tier')->toString());
        $paymentMethod = $request->string('payment_method')->toString() ?: 'crypto';
        $bucket = $request->string('bucket')->toString() ?: DollarAccount::Operating->value;
        $spendLimit = bcadd($request->string('spend_limit')->toString() ?: (string) $tierEnum->maxLimit(), '0', 8);

        if ($paymentMethod === 'balance') {
            if (! $user->verifyTransferPin($request->input('transaction_pin'))) {
                return back()
                    ->withErrors(['transaction_pin' => 'Enter your valid 4-digit transaction PIN to authorize this payment.'])
                    ->withInput();
            }

            $feeUsd = number_format($tierEnum->feeUsd(), 8, '.', '');
            $holding = $user->holdings()->where('currency', 'USD')->where('bucket', DollarAccount::Operating->value)->first();
            $available = (string) ($holding?->amount ?? '0');

            if (bccomp($available, $feeUsd, 8) < 0) {
                return back()
                    ->withErrors(['payment_method' => 'Insufficient Operating USD balance ($'.number_format((float) $available, 2).' available; $'.number_format($tierEnum->feeUsd(), 2).' required).'])
                    ->withInput();
            }

            $result = DB::transaction(function () use ($user, $tierEnum, $request, $bucket, $spendLimit, $feeUsd): array {
                $lockedHolding = $user->holdings()
                    ->where('currency', 'USD')
                    ->where('bucket', DollarAccount::Operating->value)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedHolding->amount = bcsub((string) $lockedHolding->amount, $feeUsd, 8);
                $lockedHolding->save();

                $user->ledgerEntries()->create([
                    'kind' => 'card_fee',
                    'from_currency' => 'USD',
                    'from_bucket' => DollarAccount::Operating->value,
                    'to_currency' => 'USD',
                    'to_bucket' => 'treasury',
                    'from_amount' => $feeUsd,
                    'to_amount' => $feeUsd,
                ]);

                $card = $user->previewCards()->create([
                    'label' => $request->string('label')->toString(),
                    'bucket' => $bucket,
                    'card_tier' => $tierEnum->value,
                    'network' => $tierEnum->network(),
                    'card_type' => $tierEnum->cardType(),
                    'last4' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
                    'spend_limit' => $spendLimit,
                    'status' => CardStatus::Open,
                ]);

                $application = $user->cardApplications()->create([
                    'card_tier' => $tierEnum->value,
                    'network' => $tierEnum->network(),
                    'card_type' => $tierEnum->cardType(),
                    'label' => $request->string('label')->toString(),
                    'bucket' => $bucket,
                    'spend_limit' => $spendLimit,
                    'payment_method' => 'balance',
                    'currency' => 'USD',
                    'crypto_network' => 'Account Balance',
                    'assigned_address' => 'Operating USD',
                    'fee_amount' => $feeUsd,
                    'amount_paid' => $feeUsd,
                    'txid' => 'BAL-'.strtoupper(Str::random(10)),
                    'status' => CardApplicationStatus::Approved,
                    'reviewed_at' => now(),
                    'card_id' => $card->id,
                ]);

                return [$application, $card];
            });

            [$application, $card] = $result;

            $alerts->cardIssued($user, $card);
            $audit->record($user, $user, AuditAction::CardIssued, "Paid \${$tierEnum->feeUsd()} USD from Operating balance and issued {$tierEnum->value} ({$card->label}, •••• {$card->last4}).");
            Mail::to($user->email)->send(new CardApplicationMail($user, $application, 'approved', $card));

            return redirect()
                ->route('desk.cards')
                ->with('status', 'Paid $'.number_format($tierEnum->feeUsd(), 2)." USD from your Operating balance. {$card->label} (•••• {$card->last4}) is now active!");
        }

        $currency = $request->string('currency')->toString();
        $cryptoNetwork = $request->string('crypto_network')->toString();
        $assignedAddress = $request->string('assigned_address')->toString();
        $feeInfo = CryptoWalletPool::cardFee($tierEnum->value, $currency);

        $application = $user->cardApplications()->create([
            'card_tier' => $tierEnum->value,
            'network' => $tierEnum->network(),
            'card_type' => $tierEnum->cardType(),
            'label' => $request->string('label')->toString(),
            'bucket' => $bucket,
            'spend_limit' => $spendLimit,
            'payment_method' => 'crypto',
            'currency' => $currency,
            'crypto_network' => $cryptoNetwork,
            'assigned_address' => $assignedAddress,
            'fee_amount' => $feeInfo['amount'],
            'amount_paid' => bcadd($request->string('amount_paid')->toString() ?: $feeInfo['amount'], '0', 8),
            'txid' => $request->string('txid')->toString(),
            'status' => CardApplicationStatus::Pending,
        ]);

        $audit->record($user, $user, AuditAction::CardApplied, "Applied for {$application->card_tier} ({$application->label}) with {$application->amount_paid} {$application->currency} payment (TXID: {$application->txid}).");
        Mail::to($user->email)->send(new CardApplicationMail($user, $application, 'submitted'));

        return redirect()
            ->route('desk.cards')
            ->with('status', "Card application for '{$application->label}' submitted! Once the payment of {$application->amount_paid} {$application->currency} is confirmed on the blockchain by the administrator, your card will be issued immediately.");
    }

    public function store(StorePreviewCardRequest $request, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $user = $this->actor();
        $blocked = $this->blockedReason($user);

        if ($blocked !== null) {
            return back()->withErrors(['label' => $blocked])->withInput();
        }

        $card = $user->previewCards()->create([
            'label' => $request->string('label')->toString(),
            'bucket' => $request->string('bucket')->toString(),
            'last4' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
            'spend_limit' => bcadd($request->string('spend_limit')->toString(), '0', 8),
            'status' => CardStatus::Open,
        ]);

        $alerts->cardIssued($user, $card);
        $audit->record($user, $user, AuditAction::CardIssued, 'Issued '.$card->label.' ending '.$card->last4.' on '.$card->accountLabel().'.');

        return redirect()
            ->route('desk.cards')
            ->with('status', 'Issued '.$card->label.' ending '.$card->last4.' on '.$card->accountLabel().'. No card network was contacted.');
    }

    public function purchase(StoreCardPurchaseRequest $request, PreviewCard $card, PreviewLedger $ledger, BookAlerts $alerts, PreviewSanctions $sanctions, AuditLog $audit): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('manage', $card);

        $blocked = $this->blockedReason($user);

        if ($blocked !== null) {
            return back()->withErrors(['amount' => $blocked])->withInput();
        }

        $merchant = $request->string('merchant')->toString();
        $amount = bcadd($request->string('amount')->toString(), '0', 8);

        if (PreviewSanctions::normalize($merchant) === '') {
            return back()->withErrors(['merchant' => 'Enter the merchant.'])->withInput();
        }

        $screening = $sanctions->screen($user, $merchant, ScreeningSource::Card);

        if ($screening->wasRecentlyCreated && $screening->status === ScreeningStatus::Held) {
            $alerts->screeningRecorded($user, $screening);
            $audit->record($user, $user, AuditAction::ScreeningRecorded, $screening->summary());
        }

        if ($refusal = $screening->refusal()) {
            return back()->withErrors(['merchant' => $refusal])->withInput();
        }

        try {
            if ($ledger->needsApproval($amount)) {
                $purchase = $ledger->queuePurchase($card, $merchant, $amount);
                $alerts->purchaseRequested($user, $purchase);
                $audit->record($user, $user, AuditAction::PurchaseQueued, $purchase->summary());

                return redirect()->route('desk.cards')->with('status', $purchase->receipt());
            }

            $purchase = $ledger->postPurchase($card, $merchant, $amount);
        } catch (BookFrozen|InsufficientHolding|ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()])->withInput();
        }

        $alerts->purchasePosted($user, $purchase);
        $audit->record($user, $user, AuditAction::PurchasePosted, $purchase->summary());

        return redirect()->route('desk.cards')->with('status', $purchase->receipt());
    }

    public function approve(CardPurchase $purchase, PreviewLedger $ledger, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('approve', $purchase);

        try {
            $purchase = $ledger->approvePurchase($purchase, $user);
        } catch (BookFrozen|InsufficientHolding|ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $holder = $purchase->holder;

        if ($holder instanceof User) {
            $alerts->purchasePosted($holder, $purchase, $user);
        }

        $audit->record($user, $holder, AuditAction::PurchaseApproved, 'Approved '.$purchase->summary().'.');

        return redirect()
            ->route('desk.cards')
            ->with('status', 'Approved '.$purchase->summary().'. The dollars stay in Card spend. No card network was contacted.');
    }

    public function decline(CardPurchase $purchase, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('decline', $purchase);

        $holder = $purchase->holder;

        try {
            $ledger->declinePurchase($purchase, $user);
        } catch (ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        if ($holder instanceof User) {
            $alerts->purchaseDeclined($holder, $user, $purchase);
        }

        return redirect()
            ->route('desk.cards')
            ->with('status', 'Declined that purchase. The book is unchanged.');
    }

    public function cancel(CardPurchase $purchase, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('cancel', $purchase);

        if ($user->isFrozen()) {
            return back()->withErrors(['amount' => 'This account is frozen.']);
        }

        $entry = $purchase->ledgerEntry;

        if ($entry === null) {
            return back()->withErrors(['amount' => 'That purchase has already been decided.']);
        }

        try {
            $ledger->reverse($entry);
        } catch (LedgerAlreadyReversed|InsufficientHolding $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $alerts->purchaseReturned($user, $purchase->fresh() ?? $purchase);

        return redirect()
            ->route('desk.cards')
            ->with('status', 'Returned that purchase to the dollar account. No card network was contacted.');
    }

    public function freeze(PreviewCard $card, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('manage', $card);

        if ($card->status === CardStatus::Frozen) {
            return back()->withErrors(['label' => 'That card is already frozen.']);
        }

        $card->status = CardStatus::Frozen;
        $card->save();
        $alerts->cardFrozen($user, $card, true);

        return redirect()
            ->route('desk.cards')
            ->with('status', 'Froze the card ending '.$card->last4.'. New purchases stop. No card network was contacted.');
    }

    public function unfreeze(PreviewCard $card, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('manage', $card);

        if ($card->status === CardStatus::Open) {
            return back()->withErrors(['label' => 'That card is already open.']);
        }

        $card->status = CardStatus::Open;
        $card->save();
        $alerts->cardFrozen($user, $card, false);

        return redirect()
            ->route('desk.cards')
            ->with('status', 'Opened the card ending '.$card->last4.'. Purchases can post again. No card network was contacted.');
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function blockedReason(User $user): ?string
    {
        if ($user->isFrozen()) {
            return 'This account is frozen.';
        }

        if (! $user->hasLeftSampleBook()) {
            return 'You can request cards once your account is open. We open it as soon as staff approve your application and verify your identity.';
        }

        return null;
    }
}
