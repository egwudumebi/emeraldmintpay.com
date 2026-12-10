<?php

namespace App\Http\Controllers;

use App\ApplicationStatus;
use App\AuditAction;
use App\CardApplicationStatus;
use App\CardStatus;
use App\DepositStatus;
use App\DollarAccount;
use App\Exceptions\InsufficientHolding;
use App\Exceptions\LedgerAlreadyReversed;
use App\Http\Requests\IdentityNoteRequest;
use App\IdentityStatus;
use App\LegalPack;
use App\Mail\AccountStatusMail;
use App\Mail\CardApplicationMail;
use App\Mail\DepositStatusMail;
use App\Mail\TransactionNoticeMail;
use App\Models\AccountApplication;
use App\Models\AuditEvent;
use App\Models\CardApplication;
use App\Models\DepositRequest;
use App\Models\Holding;
use App\Models\IdentityCheck;
use App\Models\LedgerEntry;
use App\Models\PreviewCard;
use App\Models\SanctionsScreening;
use App\Models\User;
use App\ScreeningStatus;
use App\Services\AccountDetails\AccountDetailsIssuer;
use App\Services\AuditLog;
use App\Services\BookAlerts;
use App\Services\CryptoWalletPool;
use App\Services\PreviewLedger;
use App\StaffLane;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OperationsController extends Controller
{
    public function index(): View
    {
        $staff = auth()->user();

        $accounts = User::query()->with(['accountApplication', 'identityCheck', 'holdings'])->orderBy('name')->get();

        $totalUsers = User::count();
        $totalClients = User::where('staff', false)->count();
        $totalStaff = User::where('staff', true)->count();
        $totalFrozen = User::whereNotNull('frozen_at')->count();

        $totalTransactions = LedgerEntry::count();
        $totalVolumeUsd = (float) LedgerEntry::where('to_currency', 'USD')->sum('to_amount');

        $cryptoTotals = [
            'BTC' => (string) Holding::where('currency', 'BTC')->sum('amount'),
            'ETH' => (string) Holding::where('currency', 'ETH')->sum('amount'),
            'USDC' => (string) Holding::where('currency', 'USDC')->sum('amount'),
            'USD' => (string) Holding::where('currency', 'USD')->sum('amount'),
            'EUR' => (string) Holding::where('currency', 'EUR')->sum('amount'),
            'GBP' => (string) Holding::where('currency', 'GBP')->sum('amount'),
        ];

        return view('operations.index', [
            'applications' => AccountApplication::query()->pending()->with('user')->latest()->get(),
            'identityChecks' => IdentityCheck::query()->submitted()->with('user')->latest()->get(),
            'pendingDeposits' => DepositRequest::query()->where('status', DepositStatus::Pending)->with('holder')->latest()->get(),
            'pendingCardApplications' => CardApplication::query()->where('status', CardApplicationStatus::Pending)->with('holder')->latest()->get(),
            'accounts' => $accounts,
            'entries' => LedgerEntry::query()->with(['user', 'reversal'])->latest()->limit(15)->get(),
            'screenings' => SanctionsScreening::query()->held()->with('holder')->latest()->get(),
            'events' => AuditEvent::query()->with(['actor', 'subject'])->latest()->limit(10)->get(),
            'canReview' => $staff instanceof User && $staff->allows(StaffLane::Review),
            'canOperate' => $staff instanceof User && $staff->allows(StaffLane::Operate),
            'totalUsers' => $totalUsers,
            'totalClients' => $totalClients,
            'totalStaff' => $totalStaff,
            'totalFrozen' => $totalFrozen,
            'totalTransactions' => $totalTransactions,
            'totalVolumeUsd' => $totalVolumeUsd,
            'cryptoTotals' => $cryptoTotals,
        ]);
    }

    public function users(Request $request): View
    {
        $staff = auth()->user();
        $selected = $request->filled('user')
            ? User::query()->with(['accountApplication.reviewer', 'identityCheck.reviewer', 'holdings', 'accountDetail'])->find($request->integer('user'))
            : null;

        return view('operations.users', [
            'accounts' => User::query()->with(['accountApplication', 'identityCheck'])->orderBy('name')->get(),
            'selected' => $selected,
            'totalUsers' => User::count(),
            'totalClients' => User::where('staff', false)->count(),
            'totalStaff' => User::where('staff', true)->count(),
            'totalFrozen' => User::whereNotNull('frozen_at')->count(),
            'pendingApplications' => AccountApplication::where('status', ApplicationStatus::Pending)->count(),
            'pendingIdentity' => IdentityCheck::where('status', IdentityStatus::Submitted)->count(),
            'canOperate' => $staff instanceof User && $staff->allows(StaffLane::Operate),
            'canReview' => $staff instanceof User && $staff->allows(StaffLane::Review),
        ]);
    }

    public function transactions(): View
    {
        $staff = auth()->user();

        return view('operations.transactions', [
            'entries' => LedgerEntry::query()->with(['user', 'reversal'])->latest()->limit(100)->get(),
            'cardApplications' => CardApplication::query()->with('holder')->latest()->limit(50)->get(),
            'depositRequests' => DepositRequest::query()->with('holder')->latest()->limit(50)->get(),
            'pendingCardCount' => CardApplication::where('status', CardApplicationStatus::Pending)->count(),
            'pendingDepositCount' => DepositRequest::where('status', DepositStatus::Pending)->count(),
            'totalTransactions' => LedgerEntry::count(),
            'totalVolumeUsd' => (float) LedgerEntry::where('to_currency', 'USD')->sum('to_amount'),
            'canOperate' => $staff instanceof User && $staff->allows(StaffLane::Operate),
        ]);
    }

    public function cards(): View
    {
        $staff = auth()->user();

        return view('operations.cards', [
            'cardApplications' => CardApplication::query()->with(['holder', 'card', 'reviewer'])->latest()->limit(50)->get(),
            'issuedCards' => PreviewCard::query()->with('holder')->latest()->limit(50)->get(),
            'pendingCount' => CardApplication::where('status', CardApplicationStatus::Pending)->count(),
            'approvedCount' => CardApplication::where('status', CardApplicationStatus::Approved)->count(),
            'totalIssuedCount' => PreviewCard::count(),
            'canOperate' => $staff instanceof User && $staff->allows(StaffLane::Operate),
        ]);
    }

    public function audit(): View
    {
        $events = AuditEvent::query()->with(['actor', 'subject'])->latest()->limit(150)->get();

        return view('operations.audit', [
            'events' => $events,
            'totalEvents' => AuditEvent::count(),
        ]);
    }

    public function cryptos(): View
    {
        $cryptoTotals = [
            'BTC' => (string) Holding::where('currency', 'BTC')->sum('amount'),
            'ETH' => (string) Holding::where('currency', 'ETH')->sum('amount'),
            'USDC' => (string) Holding::where('currency', 'USDC')->sum('amount'),
            'USD' => (string) Holding::where('currency', 'USD')->sum('amount'),
            'EUR' => (string) Holding::where('currency', 'EUR')->sum('amount'),
            'GBP' => (string) Holding::where('currency', 'GBP')->sum('amount'),
        ];

        return view('operations.cryptos', [
            'cryptoTotals' => $cryptoTotals,
            'cryptoPools' => CryptoWalletPool::allPools(),
            'networkFees' => CryptoWalletPool::fees(),
        ]);
    }

    public function creditDesk(): View
    {
        $staff = auth()->user();

        return view('operations.credit', [
            'accounts' => User::query()->where('staff', false)->orderBy('name')->get(),
            'recentCredits' => LedgerEntry::query()->where('kind', 'credit')->with('user')->latest()->limit(20)->get(),
            'canOperate' => $staff instanceof User && $staff->allows(StaffLane::Operate),
        ]);
    }

    public function fees(): View
    {
        $staff = auth()->user();

        return view('operations.fees', [
            'feeSchedule' => LegalPack::fees(),
            'feeVersion' => LegalPack::VERSION,
            'networkFees' => CryptoWalletPool::fees(),
            'canOperate' => $staff instanceof User && $staff->allows(StaffLane::Operate),
        ]);
    }

    public function approveDeposit(Request $request, DepositRequest $deposit, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        if ($deposit->status !== DepositStatus::Pending) {
            return back()->withErrors(['deposit' => 'That deposit request has already been decided.']);
        }

        $customer = $deposit->holder;
        abort_unless($customer instanceof User, 404);

        $currency = $deposit->currency ?? 'USD';
        $requestedBucket = $deposit->bucket ?? DollarAccount::Operating->value;
        $amount = (string) $deposit->amount;

        if ($currency === 'USD' || $requestedBucket === PreviewLedger::SPOT) {
            $targetCurrency = $currency;
            $targetBucket = $currency === 'USD' ? $requestedBucket : PreviewLedger::SPOT;
            $creditAmount = $amount;
        } else {
            $targetCurrency = 'USD';
            $targetBucket = in_array($requestedBucket, [DollarAccount::Operating->value, DollarAccount::Reserve->value, DollarAccount::Payroll->value], true)
                ? $requestedBucket
                : DollarAccount::Operating->value;
            $creditAmount = CryptoWalletPool::usdEquivalent($currency, $amount);
        }

        DB::transaction(function () use ($customer, $currency, $targetCurrency, $targetBucket, $amount, $creditAmount, $deposit, $staff): void {
            $holding = $customer->holdings()->firstOrCreate(
                ['currency' => $targetCurrency, 'bucket' => $targetBucket],
                ['amount' => '0'],
            );
            $holding->amount = bcadd((string) $holding->amount, $creditAmount, 8);
            $holding->save();

            $customer->ledgerEntries()->create([
                'kind' => 'deposit',
                'from_currency' => $currency,
                'from_bucket' => 'external',
                'to_currency' => $targetCurrency,
                'to_bucket' => $targetBucket,
                'from_amount' => $amount,
                'to_amount' => $creditAmount,
            ]);

            $deposit->forceFill([
                'status' => DepositStatus::Credited,
                'reviewer_id' => $staff->id,
                'reviewed_at' => now(),
            ])->save();
        });

        $summary = "Approved and credited {$deposit->formattedAmount()} for {$customer->name} (TXID: {$deposit->txid}).";
        $audit->record(
            $staff,
            $customer,
            AuditAction::DepositCredited,
            $summary,
        );
        Mail::to($customer->email)->send(new DepositStatusMail($customer, $deposit, 'credited'));

        return redirect()
            ->route('operations')
            ->with('status', $summary);
    }

    public function declineDeposit(Request $request, DepositRequest $deposit, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        if ($deposit->status !== DepositStatus::Pending) {
            return back()->withErrors(['deposit' => 'That deposit request has already been decided.']);
        }

        $customer = $deposit->holder;
        $note = $request->string('note')->toString() ?: 'Transfer not received in Treasury wallet or invalid hash';

        $deposit->forceFill([
            'status' => DepositStatus::Declined,
            'admin_note' => $note,
            'reviewer_id' => $staff->id,
            'reviewed_at' => now(),
        ])->save();

        $summary = "Declined deposit request of {$deposit->formattedAmount()} for {$customer?->name}. Note: {$note}";
        $audit->record(
            $staff,
            $customer,
            AuditAction::DepositDeclined,
            $summary,
        );
        if ($customer instanceof User) {
            Mail::to($customer->email)->send(new DepositStatusMail($customer, $deposit, 'declined', $note));
        }

        return redirect()
            ->route('operations')
            ->with('status', $summary);
    }

    public function updateCryptoFees(Request $request, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        $fees = $request->input('fees', []);
        if (is_array($fees) && count($fees) > 0) {
            CryptoWalletPool::updateFees($fees);
        }

        $audit->record(
            $staff,
            $staff,
            AuditAction::FeeUpdated,
            'Updated customized cryptocurrency network fee schedule.',
        );

        return redirect()
            ->route('operations')
            ->with('status', 'Crypto network fees successfully updated and published to client desk.');
    }

    public function credit(Request $request, User $account, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        $validated = $request->validate([
            'currency' => ['required', 'string', 'in:USD,BTC,ETH,USDC,EUR,GBP'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'bucket' => ['nullable', 'string', 'in:operating,reserve,payroll,spot'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $currency = $validated['currency'];
        $amount = number_format((float) $validated['amount'], PreviewLedger::decimals()[$currency] ?? 2, '.', '');
        $bucket = $currency === 'USD'
            ? ($validated['bucket'] ?? DollarAccount::Operating->value)
            : PreviewLedger::SPOT;
        $note = $validated['note'] ?? 'Manual staff credit';

        DB::transaction(function () use ($account, $currency, $bucket, $amount): void {
            $holding = $account->holdings()->firstOrCreate(
                ['currency' => $currency, 'bucket' => $bucket],
                ['amount' => '0'],
            );
            $holding->amount = bcadd((string) $holding->amount, $amount, 8);
            $holding->save();

            $account->ledgerEntries()->create([
                'kind' => 'credit',
                'from_currency' => $currency,
                'from_bucket' => 'reserve',
                'to_currency' => $currency,
                'to_bucket' => $bucket,
                'from_amount' => $amount,
                'to_amount' => $amount,
            ]);
        });

        $audit->record(
            $staff,
            $account,
            AuditAction::ManualCredit,
            "Manually credited {$amount} {$currency} to {$account->name} ({$bucket}). Note: {$note}",
        );
        Mail::to($account->email)->send(new TransactionNoticeMail(
            $account,
            'Treasury Credit',
            'Account Credited: '.$amount.' '.$currency,
            'Emerald Mint Treasury has credited funds to your account.',
            [
                'Amount' => $amount.' '.$currency,
                'Bucket' => ucfirst($bucket),
                'Note' => $note,
            ],
            'View Dashboard',
            route('desk'),
        ));

        return redirect()
            ->route('operations')
            ->with('status', "Successfully credited {$amount} {$currency} to {$account->name}.");
    }

    public function approve(Request $request, AccountApplication $application, BookAlerts $alerts, AuditLog $audit, AccountDetailsIssuer $issuer): RedirectResponse
    {
        $response = $this->review($request, $application, ApplicationStatus::Approved, $alerts, $audit);

        if ($application->user instanceof User) {
            $issuer->issueIfEligible($application->user);
        }

        return $response;
    }

    public function decline(Request $request, AccountApplication $application, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        return $this->review($request, $application, ApplicationStatus::Declined, $alerts, $audit);
    }

    public function acceptIdentity(Request $request, IdentityCheck $identityCheck, BookAlerts $alerts, AuditLog $audit, AccountDetailsIssuer $issuer): RedirectResponse
    {
        $response = $this->reviewIdentity($request, $identityCheck, IdentityStatus::Accepted, null, $alerts, $audit);

        if ($identityCheck->user instanceof User) {
            $issuer->issueIfEligible($identityCheck->user);
        }

        return $response;
    }

    public function questionIdentity(IdentityNoteRequest $request, IdentityCheck $identityCheck, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        return $this->reviewIdentity(
            $request,
            $identityCheck,
            IdentityStatus::NeedsInformation,
            $request->string('note')->toString(),
            $alerts,
            $audit,
        );
    }

    public function declineIdentity(IdentityNoteRequest $request, IdentityCheck $identityCheck, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        return $this->reviewIdentity(
            $request,
            $identityCheck,
            IdentityStatus::Declined,
            $request->string('note')->toString(),
            $alerts,
            $audit,
        );
    }

    public function freeze(Request $request, User $account, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        if ($account->isFrozen()) {
            return back()->withErrors(['account' => 'That account is already frozen.']);
        }

        $account->forceFill(['frozen_at' => now()])->save();
        $alerts->bookFrozen($account, true);
        $audit->record($staff, $account, AuditAction::BookFrozen, 'Froze the account for '.$account->name.'.');

        return $this->afterReview($request, $account->id)
            ->with('status', 'Froze the account for '.$account->name.'.');
    }

    public function unfreeze(Request $request, User $account, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        if (! $account->isFrozen()) {
            return back()->withErrors(['account' => 'That account is already open.']);
        }

        $account->forceFill(['frozen_at' => null])->save();
        $alerts->bookFrozen($account, false);
        $audit->record($staff, $account, AuditAction::BookUnfrozen, 'Reopened the account for '.$account->name.'.');
        $this->openIfCleared($account, $alerts, $audit);

        return $this->afterReview($request, $account->id)
            ->with('status', 'Reopened the account for '.$account->name.'.');
    }

    public function clearScreening(SanctionsScreening $screening, Request $request, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        return $this->decideScreening($request, $screening, ScreeningStatus::Clear, $alerts, $audit);
    }

    public function blockScreening(SanctionsScreening $screening, Request $request, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        return $this->decideScreening($request, $screening, ScreeningStatus::Blocked, $alerts, $audit);
    }

    public function reverse(Request $request, LedgerEntry $entry, PreviewLedger $ledger, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        try {
            $correction = $ledger->reverse($entry);
        } catch (LedgerAlreadyReversed|InsufficientHolding $exception) {
            return back()->withErrors(['entry' => $exception->getMessage()]);
        }

        $owner = $entry->user;

        if ($owner instanceof User) {
            $alerts->corrected($owner, $correction);
        }

        $audit->record($staff, $owner, AuditAction::LedgerReversed, 'Corrected '.$correction->summary().'.');

        return redirect()
            ->route('operations')
            ->with('status', 'Corrected '.$correction->summary().'.');
    }

    private function decideScreening(Request $request, SanctionsScreening $screening, ScreeningStatus $status, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Review);

        if ($staff->is($screening->holder)) {
            return back()->withErrors(['screening' => 'Another staff member has to decide a screening on your own book.']);
        }

        if ($screening->status !== ScreeningStatus::Held) {
            return back()->withErrors(['screening' => 'That screening has already been decided.']);
        }

        $screening->forceFill([
            'status' => $status,
            'decided_by' => $staff->id,
            'decided_at' => now(),
        ])->save();

        $customer = $screening->holder;

        if ($customer instanceof User) {
            $alerts->screeningDecided($customer, $screening);
        }

        $decision = $status === ScreeningStatus::Clear ? 'Cleared' : 'Blocked';
        $summary = $decision.' '.$screening->name.' on the preview sanctions list.';
        $audit->record(
            $staff,
            $customer,
            $status === ScreeningStatus::Clear ? AuditAction::ScreeningCleared : AuditAction::ScreeningBlocked,
            $summary,
        );

        return redirect()
            ->route('operations')
            ->with('status', $summary);
    }

    private function reviewIdentity(Request $request, IdentityCheck $identityCheck, IdentityStatus $status, ?string $note, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Review);

        if ($staff->is($identityCheck->user)) {
            return back()->withErrors(['identity' => 'Another staff member has to review your identity check.']);
        }

        if ($identityCheck->status !== IdentityStatus::Submitted) {
            return back()->withErrors(['identity' => 'That identity check is not waiting for review.']);
        }

        $identityCheck->forceFill([
            'status' => $status,
            'staff_note' => $note,
            'reviewer_id' => $staff->id,
            'reviewed_at' => now(),
        ])->save();

        $customer = $identityCheck->user;

        if ($customer instanceof User) {
            $alerts->identityDecided($customer, $status, $note);
            $this->openIfCleared($customer, $alerts, $audit);
        }

        $audit->record(
            $staff,
            $customer,
            match ($status) {
                IdentityStatus::Accepted => AuditAction::IdentityAccepted,
                IdentityStatus::NeedsInformation => AuditAction::IdentityQuestioned,
                default => AuditAction::IdentityDeclined,
            },
            'Updated the identity check for '.($customer->name ?? 'that account').'.',
        );

        return $this->afterReview($request, $identityCheck->user_id)
            ->with('status', 'Updated the identity check for '.($customer->name ?? 'that account').'.');
    }

    /**
     * The second staff decision (application or identity) opens the account; the customer has nothing to press.
     */
    private function openIfCleared(User $customer, BookAlerts $alerts, AuditLog $audit): void
    {
        if ($customer->activateIfCleared()) {
            $alerts->leftSample($customer);
            $audit->record($customer, $customer, AuditAction::SampleLeft, 'Account opened for live operations after staff approval.');
        }
    }

    private function review(Request $request, AccountApplication $application, ApplicationStatus $status, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Review);

        if ($staff->is($application->user)) {
            return back()->withErrors(['application' => 'Another staff member has to review your application.']);
        }

        if ($application->status !== ApplicationStatus::Pending) {
            return back()->withErrors(['application' => 'That application has already been reviewed.']);
        }

        $application->forceFill([
            'status' => $status,
            'reviewer_id' => $staff->id,
            'reviewed_at' => now(),
        ])->save();

        $customer = $application->user;

        if ($customer instanceof User) {
            $alerts->applicationReviewed($customer, $status);
            Mail::to($customer->email)->send(new AccountStatusMail($customer, $status));
            $this->openIfCleared($customer, $alerts, $audit);
        }

        $decision = $status === ApplicationStatus::Approved ? 'Accepted' : 'Declined';
        $summary = $decision.' the application for '.($customer->name ?? 'that account').'.';
        $audit->record(
            $staff,
            $customer,
            $status === ApplicationStatus::Approved ? AuditAction::ApplicationApproved : AuditAction::ApplicationDeclined,
            $summary,
        );

        return $this->afterReview($request, $application->user_id)
            ->with('status', $summary);
    }

    public function approveCardApplication(Request $request, CardApplication $application, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        if ($application->status !== CardApplicationStatus::Pending) {
            return back()->withErrors(['application' => 'That card application has already been decided.']);
        }

        $customer = $application->holder;
        abort_unless($customer instanceof User, 404);

        $card = DB::transaction(function () use ($customer, $application, $staff): PreviewCard {
            $newCard = $customer->previewCards()->create([
                'label' => $application->label,
                'bucket' => $application->bucket,
                'card_tier' => $application->card_tier,
                'network' => $application->network,
                'card_type' => $application->card_type,
                'last4' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
                'spend_limit' => $application->spend_limit,
                'status' => CardStatus::Open,
            ]);

            $application->forceFill([
                'status' => CardApplicationStatus::Approved,
                'card_id' => $newCard->id,
                'reviewer_id' => $staff->id,
                'reviewed_at' => now(),
            ])->save();

            return $newCard;
        });

        $alerts->cardIssued($customer, $card);
        $summary = "Confirmed payment of {$application->formattedAmount()} (TXID: {$application->txid}) and issued {$card->label} ending {$card->last4} for {$customer->name}.";
        $audit->record($staff, $customer, AuditAction::CardIssued, $summary);
        Mail::to($customer->email)->send(new CardApplicationMail($customer, $application, 'approved', $card));

        return redirect()
            ->route('operations')
            ->with('status', $summary);
    }

    public function declineCardApplication(Request $request, CardApplication $application, AuditLog $audit): RedirectResponse
    {
        $staff = $this->lane($request, StaffLane::Operate);

        if ($application->status !== CardApplicationStatus::Pending) {
            return back()->withErrors(['application' => 'That card application has already been decided.']);
        }

        $customer = $application->holder;
        $note = $request->string('note')->toString() ?: 'Card issuance fee transfer not received in Treasury wallet or invalid hash';

        $application->forceFill([
            'status' => CardApplicationStatus::Declined,
            'admin_note' => $note,
            'reviewer_id' => $staff->id,
            'reviewed_at' => now(),
        ])->save();

        $summary = "Declined card application for {$customer?->name} ({$application->card_tier}). Note: {$note}";
        $audit->record($staff, $customer, AuditAction::CardDeclined, $summary);
        if ($customer instanceof User) {
            Mail::to($customer->email)->send(new CardApplicationMail($customer, $application, 'declined', null, $note));
        }

        return redirect()
            ->route('operations')
            ->with('status', $summary);
    }

    /**
     * Send the reviewer back to the user directory when the action came from it.
     */
    private function afterReview(Request $request, ?int $userId): RedirectResponse
    {
        if ($request->input('return_to') === 'users') {
            return redirect()->route('operations.users', array_filter(['user' => $userId]));
        }

        return redirect()->route('operations');
    }

    private function lane(Request $request, StaffLane $lane): User
    {
        $staff = $request->user();

        abort_unless($staff instanceof User && $staff->allows($lane), 403);

        return $staff;
    }
}
