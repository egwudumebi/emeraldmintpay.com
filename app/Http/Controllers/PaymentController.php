<?php

namespace App\Http\Controllers;

use App\AuditAction;
use App\DollarAccount;
use App\Exceptions\ApprovalClosed;
use App\Exceptions\BookFrozen;
use App\Exceptions\InsufficientHolding;
use App\Http\Requests\StorePaymentRequest;
use App\Mail\TransactionNoticeMail;
use App\Models\PaymentInstruction;
use App\Models\User;
use App\PartnerBank;
use App\PaymentDirection;
use App\PaymentRail;
use App\PaymentStatus;
use App\PreviewSanctions;
use App\ScreeningSource;
use App\ScreeningStatus;
use App\Services\AuditLog;
use App\Services\BookAlerts;
use App\Services\PreviewLedger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function index(): View
    {
        $user = $this->actor();

        return view('desk.payments', [
            'instructions' => $user->paymentInstructions()->latest()->limit(12)->get(),
            'incoming' => PaymentInstruction::query()
                ->pending()
                ->where('user_id', '!=', $user->id)
                ->where('direction', PaymentDirection::Send)
                ->whereHas('requester', fn ($query) => $query->where('entity', $user->entity))
                ->with('requester')
                ->latest()
                ->get(),
            'accounts' => DollarAccount::cases(),
            'bucketBalances' => $user->holdings()->where('currency', 'USD')->get()->keyBy('bucket'),
            'beneficiaries' => $user->beneficiaries()->latest()->get(),
            'partner' => PartnerBank::NAME,
            'blocked' => $this->blockedReason($user),
            'partnerHold' => $user->holdings()->where('currency', 'USD')->where('bucket', PreviewLedger::PARTNER)->first(),
        ]);
    }

    public function store(StorePaymentRequest $request, PreviewLedger $ledger, BookAlerts $alerts, PreviewSanctions $sanctions, AuditLog $audit): RedirectResponse
    {
        $user = $this->actor();
        $blocked = $this->blockedReason($user);

        if ($blocked !== null) {
            return back()->withErrors(['amount' => $blocked])->withInput($request->except('account_number'));
        }

        $rail = PaymentRail::from($request->string('rail')->toString());
        $direction = PaymentDirection::from($request->string('direction')->toString());

        if ($direction === PaymentDirection::Send && ! $user->verifyTransferPin($request->input('transaction_pin'))) {
            return back()
                ->withErrors(['transaction_pin' => 'Enter your valid 4-digit transaction PIN to authorize this transfer.'])
                ->withInput($request->except(['account_number', 'transaction_pin']));
        }
        $attributes = [
            'rail' => $rail,
            'bucket' => $request->string('bucket')->toString(),
            'amount' => bcadd($request->string('amount')->toString(), '0', 8),
            'counterparty_name' => $request->string('counterparty_name')->toString(),
            'bank_name' => $request->string('bank_name')->toString(),
            'routing_number' => $request->string('routing_number')->toString(),
            'account_last4' => $request->accountLast4(),
            'account_type' => $rail === PaymentRail::Ach ? $request->string('account_type')->toString() : null,
            'reference' => $request->filled('reference') ? $request->string('reference')->toString() : null,
        ];

        if (PreviewSanctions::normalize($attributes['counterparty_name']) === '') {
            return back()->withErrors(['counterparty_name' => 'Enter the counterparty name.'])->withInput($request->except('account_number'));
        }

        $screening = $sanctions->screen($user, $attributes['counterparty_name'], ScreeningSource::Payment);

        if ($screening->wasRecentlyCreated && $screening->status === ScreeningStatus::Held) {
            $alerts->screeningRecorded($user, $screening);
            $audit->record($user, $user, AuditAction::ScreeningRecorded, $screening->summary());
        }

        if ($refusal = $screening->refusal()) {
            return back()->withErrors(['counterparty_name' => $refusal])->withInput($request->except('account_number'));
        }

        if ($direction === PaymentDirection::Receive) {
            $payment = $user->paymentInstructions()->create([
                ...$attributes,
                'direction' => PaymentDirection::Receive,
                'status' => PaymentStatus::Prepared,
                'decided_at' => now(),
            ]);
            $alerts->paymentNoted($user, $payment);
            $audit->record($user, $user, AuditAction::PaymentReceived, $payment->summary());

            return redirect()->route('desk.payments')->with('status', $payment->receipt());
        }

        if ($ledger->needsApproval($attributes['amount'])) {
            $payment = $user->paymentInstructions()->create([
                ...$attributes,
                'direction' => PaymentDirection::Send,
                'status' => PaymentStatus::Pending,
            ]);
            $alerts->paymentRequested($user, $payment);
            $audit->record($user, $user, AuditAction::PaymentQueued, $payment->summary());

            return redirect()->route('desk.payments')->with('status', $payment->receipt());
        }

        try {
            $payment = $ledger->prepareSend($user, $attributes);
        } catch (BookFrozen|InsufficientHolding $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()])->withInput($request->except('account_number'));
        }

        $alerts->paymentPrepared($user, $payment);
        $audit->record($user, $user, AuditAction::PaymentPrepared, $payment->summary());
        Mail::to($user->email)->send(new TransactionNoticeMail(
            $user,
            strtoupper($rail->value),
            'Transfer Instruction Submitted',
            'Your outbound '.$rail->label().' transfer instruction has been prepared.',
            [
                'Recipient' => $payment->counterparty_name,
                'Bank' => $payment->bank_name,
                'Amount' => '$'.number_format((float) $payment->amount, 2).' USD',
            ],
            'View Transfers',
            route('desk.payments'),
        ));

        return redirect()->route('desk.payments')->with('status', $payment->receipt());
    }

    public function approve(PaymentInstruction $payment, PreviewLedger $ledger, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('approve', $payment);

        try {
            $payment = $ledger->approvePayment($payment, $user);
        } catch (BookFrozen|InsufficientHolding|ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $owner = $payment->requester;

        if ($owner instanceof User) {
            $alerts->paymentPrepared($owner, $payment, $user);
        }

        $audit->record($user, $owner, AuditAction::PaymentApproved, 'Approved '.$payment->summary().'.');

        return redirect()
            ->route('desk.payments')
            ->with('status', 'Approved. '.$payment->receipt());
    }

    public function decline(PaymentInstruction $payment, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('decline', $payment);

        try {
            $ledger->declinePayment($payment, $user);
        } catch (ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $owner = $payment->requester;

        if ($owner instanceof User) {
            $alerts->paymentDeclined($owner, $user, $payment);
        }

        $message = $user->is($payment->requester)
            ? 'You cancelled that payment. The book is unchanged.'
            : 'You declined that payment. The book is unchanged.';

        return redirect()->route('desk.payments')->with('status', $message);
    }

    public function cancel(PaymentInstruction $payment, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('cancel', $payment);

        try {
            if ($payment->direction === PaymentDirection::Send) {
                $ledger->cancelPreparedSend($payment);
            } else {
                $ledger->cancelPreparedReceive($payment);
            }
        } catch (BookFrozen|InsufficientHolding|ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $alerts->paymentCancelled($user, $payment->fresh() ?? $payment);

        return redirect()
            ->route('desk.payments')
            ->with('status', 'You cancelled that payment. No bank was contacted.');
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
            return 'You can send wires and ACH once your account is open. We open it as soon as staff approve your application and verify your identity.';
        }

        return null;
    }
}
