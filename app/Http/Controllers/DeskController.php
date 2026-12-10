<?php

namespace App\Http\Controllers;

use App\ApprovalStatus;
use App\AuditAction;
use App\CustodyPartner;
use App\DollarAccount;
use App\Exceptions\BookFrozen;
use App\Exceptions\InsufficientHolding;
use App\Http\Requests\ConvertRequest;
use App\Http\Requests\TransferRequest;
use App\Mail\TransactionNoticeMail;
use App\Models\CardPurchase;
use App\Models\Holding;
use App\Models\PaymentInstruction;
use App\Models\TransferApproval;
use App\Models\User;
use App\PaymentDirection;
use App\Services\AuditLog;
use App\Services\BookAlerts;
use App\Services\CurrencyRateBoard;
use App\Services\MarketRateGateway;
use App\Services\PreviewLedger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class DeskController extends Controller
{
    public function index(MarketRateGateway $rates, CurrencyRateBoard $exchangeRates): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $dollarAccounts = $user->holdings()
            ->where('currency', 'USD')
            ->get()
            ->filter(function (Holding $holding): bool {
                if (in_array($holding->bucket, [PreviewLedger::PARTNER, PreviewLedger::CARD], true)) {
                    return bccomp((string) $holding->amount, '0', 8) === 1;
                }

                return DollarAccount::tryFrom((string) $holding->bucket) instanceof DollarAccount;
            })
            ->sortBy(fn (Holding $holding): int => match ($holding->bucket) {
                PreviewLedger::PARTNER => 3,
                PreviewLedger::CARD => 4,
                default => DollarAccount::tryFrom((string) $holding->bucket)?->order() ?? 99,
            })
            ->values();

        $dollarTotal = $dollarAccounts->reduce(
            fn (string $total, Holding $holding): string => bcadd($total, (string) $holding->amount, 8),
            '0',
        );

        $operating = $dollarAccounts->firstWhere('bucket', DollarAccount::Operating->value);
        $book = $rates->book();

        return view('desk.index', [
            'dollarAccounts' => $dollarAccounts,
            'dollarTotal' => number_format((float) $dollarTotal, 2, '.', ','),
            'operatingBalance' => $operating?->formattedAmount() ?? '0.00',
            'accounts' => DollarAccount::cases(),
            'approvalThreshold' => number_format((float) PreviewLedger::APPROVAL_THRESHOLD, 2, '.', ','),
            'outgoingApprovals' => TransferApproval::query()->pending()->whereBelongsTo($user, 'requester')->latest()->get(),
            'incomingApprovals' => TransferApproval::query()
                ->pending()
                ->where('user_id', '!=', $user->id)
                ->whereHas('requester', fn ($query) => $query->where('entity', $user->entity))
                ->with('requester')
                ->latest()
                ->get(),
            'custody' => $user->holdings()->whereIn('currency', CustodyPartner::ASSETS)->orderBy('currency')->get(),
            'balances' => $this->currencyBalances($user, $book['rates'] ?? []),
            'entries' => $user->ledgerEntries()->latest()->limit(8)->get(),
            'previewCard' => $user->previewCards()->latest()->first(),
            'exchangeRates' => $exchangeRates->board(),
            'markets' => collect($book['rates'] ?? [])
                ->only(CustodyPartner::ASSETS)
                ->filter(fn ($rate): bool => (float) $rate > 0)
                ->map(fn ($rate, $currency): array => [
                    'currency' => $currency,
                    'price' => 1 / (float) $rate,
                ])
                ->values(),
            'marketSource' => $book['source'] ?? 'fallback',
            'marketQuotedAt' => $book['quoted_at'] ?? null,
            'unreadAlerts' => $user->unreadNotifications()->count(),
            'frozen' => $user->isFrozen(),
            'applicationStatus' => $user->accountApplication?->status,
            'identityStatus' => $user->identityCheck?->status,
            'entityLabel' => $user->entity->label(),
            'liveCleared' => $user->hasLeftSampleBook(),
            'sampleGate' => $user->sampleGate(),
            'incomingPayments' => PaymentInstruction::query()
                ->pending()
                ->where('direction', PaymentDirection::Send)
                ->where('user_id', '!=', $user->id)
                ->whereHas('requester', fn ($query) => $query->where('entity', $user->entity))
                ->count(),
            'incomingPurchases' => CardPurchase::query()
                ->pending()
                ->where('user_id', '!=', $user->id)
                ->whereHas('holder', fn ($query) => $query->where('entity', $user->entity))
                ->count(),
            'heldScreenings' => $user->sanctionsScreenings()->held()->count(),
        ]);
    }

    public function leaveSample(Request $request, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $gate = $user->sampleGate();

        if ($user->hasLeftSampleBook()) {
            return back()->withErrors(['live' => 'This account is already active for live operations.']);
        }

        if ($gate !== null) {
            return back()->withErrors(['live' => $gate]);
        }

        $user->forceFill(['live_cleared_at' => now()])->save();
        $alerts->leftSample($user);
        $audit->record($user, $user, AuditAction::SampleLeft, 'Activated live operations on this account.');

        return redirect()
            ->route('desk')
            ->with('status', 'Your account is now active for live operations.');
    }

    public function transfer(TransferRequest $request, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $amount = $request->string('amount')->toString();

        if (! $user->verifyTransferPin($request->input('transaction_pin'))) {
            return back()->withErrors(['transaction_pin' => 'Enter your valid 4-digit transaction PIN to authorize this transfer.'])->withInput();
        }

        try {
            $user->ensureOpen();
            $ledger->assertAvailable($user, $from, $amount);
        } catch (BookFrozen|InsufficientHolding $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()])->withInput();
        }

        if ($ledger->needsApproval($amount)) {
            $approval = $user->transferApprovals()->create([
                'from_bucket' => $from,
                'to_bucket' => $to,
                'amount' => $amount,
                'status' => ApprovalStatus::Pending,
            ]);
            $alerts->approvalRequested($user, $approval);

            return redirect()
                ->route('desk')
                ->with('status', 'That move is waiting for a second person on this entity. The book is unchanged.');
        }

        try {
            $entry = $ledger->transfer($user, $from, $to, $amount);
        } catch (BookFrozen|InsufficientHolding $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()])->withInput();
        }

        $alerts->moved($user, $entry);
        Mail::to($user->email)->send(new TransactionNoticeMail(
            $user,
            'Internal Transfer',
            'Book Transfer Completed',
            'Your internal USD transfer has been processed.',
            ['Movement' => $entry->summary()],
            'View Ledger',
            route('desk.activity'),
        ));

        return redirect()
            ->route('desk')
            ->with('status', 'Moved '.$entry->summary().'.');
    }

    /**
     * Every non-dollar balance with its approximate value in US dollars.
     *
     * @param  array<string, float>  $perDollar  Units of each currency per one US dollar.
     * @return array{fiat: list<array{currency: string, amount: float, formatted: string, usd: float|null}>, digital: list<array{currency: string, amount: float, formatted: string, usd: float|null}>, total: float}
     */
    private function currencyBalances(User $user, array $perDollar): array
    {
        $balances = ['fiat' => [], 'digital' => [], 'total' => 0.0];

        $user->holdings()
            ->where('currency', '!=', 'USD')
            ->get()
            ->groupBy('currency')
            ->sortKeys()
            ->each(function ($holdings, string $currency) use (&$balances, $perDollar): void {
                $amount = (float) $holdings->sum(fn (Holding $holding): float => (float) $holding->amount);
                $rate = (float) ($perDollar[$currency] ?? 0);
                $usd = $rate > 0 ? $amount / $rate : null;
                $places = PreviewLedger::decimals()[$currency] ?? 2;

                $balances[array_key_exists($currency, CurrencyRateBoard::NAMES) ? 'fiat' : 'digital'][] = [
                    'currency' => $currency,
                    'amount' => $amount,
                    'formatted' => number_format($amount, $places, '.', ','),
                    'usd' => $usd,
                ];
                $balances['total'] += $usd ?? 0.0;
            });

        return $balances;
    }

    public function convert(ConvertRequest $request, PreviewLedger $ledger, MarketRateGateway $rates, BookAlerts $alerts): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        try {
            $user->ensureOpen();
            $from = $request->string('from')->toString();
            $to = $request->string('to')->toString();

            if ($user->hasLeftSampleBook() && (CustodyPartner::holds($from) || CustodyPartner::holds($to))) {
                return response()->json([
                    'message' => 'Request a custody quote before that trade can settle.',
                ], 422);
            }

            $entry = $ledger->convert(
                $user,
                $from,
                $to,
                $request->string('amount')->toString(),
                $rates->book()['rates'],
            );
        } catch (BookFrozen|InsufficientHolding $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $alerts->converted($user, $entry);

        return response()->json([
            'message' => 'Preview book updated. Conversion of '.$entry->summary().' is recorded. Nothing was withdrawn.',
        ]);
    }
}
