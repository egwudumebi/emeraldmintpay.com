<?php

namespace App\Http\Controllers;

use App\AuditAction;
use App\DepositStatus;
use App\DollarAccount;
use App\Exceptions\BookFrozen;
use App\Http\Requests\StoreCryptoDepositRequest;
use App\Http\Requests\StoreDepositRequest;
use App\Mail\DepositStatusMail;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\CryptoWalletPool;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class DepositController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return view('desk.deposit', [
            'accounts' => DollarAccount::cases(),
            'bucketBalances' => $user->holdings()->where('currency', 'USD')->get()->keyBy('bucket'),
            'cryptoBalances' => $user->holdings()->whereIn('currency', ['BTC', 'ETH', 'USDT', 'USDC'])->get()->keyBy('currency'),
            'requests' => $user->depositRequests()->latest()->limit(15)->get(),
            'cryptoPool' => CryptoWalletPool::poolForUser($user),
            'networkFees' => CryptoWalletPool::fees(),
        ]);
    }

    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        try {
            $user->ensureOpen();
        } catch (BookFrozen $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()])->withInput($request->except('card_number'));
        }

        $cardNumber = preg_replace('/\D+/', '', (string) $request->input('card_number'));
        $last4 = $cardNumber !== null && $cardNumber !== ''
            ? substr($cardNumber, -4)
            : null;

        $deposit = $user->depositRequests()->create([
            'bucket' => $request->string('bucket')->toString(),
            'amount' => $request->string('amount')->toString(),
            'method' => $request->string('method')->toString(),
            'card_last4' => $last4,
            'status' => DepositStatus::Pending,
        ]);

        return redirect()
            ->route('desk.deposit')
            ->with('status', 'Deposit request saved for '.$deposit->summary().'. No card was charged, and nothing was credited.');
    }

    public function storeCrypto(StoreCryptoDepositRequest $request, AuditLog $audit): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        try {
            $user->ensureOpen();
        } catch (BookFrozen $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()])->withInput();
        }

        $currency = $request->string('currency')->toString();
        $network = $request->string('network')->toString();
        $address = $request->string('assigned_address')->toString();
        $amount = $request->string('amount')->toString();
        $txid = $request->string('txid')->toString();
        $bucket = $request->input('bucket', 'operating');

        $feeInfo = CryptoWalletPool::feeFor($currency, $network);
        $feeAmount = $feeInfo['fee'] ?? '0';

        $deposit = $user->depositRequests()->create([
            'bucket' => $bucket,
            'currency' => $currency,
            'network' => $network,
            'assigned_address' => $address,
            'txid' => $txid,
            'amount' => $amount,
            'fee_amount' => $feeAmount,
            'method' => 'crypto',
            'status' => DepositStatus::Pending,
        ]);

        $audit->record(
            $user,
            $user,
            AuditAction::DepositSubmitted,
            "Submitted {$deposit->formattedAmount()} deposit notice via {$network} (TXID: {$txid}).",
        );
        Mail::to($user->email)->send(new DepositStatusMail($user, $deposit, 'submitted'));

        return redirect()
            ->route('desk.deposit')
            ->with('status', 'Deposit notice submitted for '.$deposit->formattedAmount().' (TXID: '.substr($txid, 0, 10).'...). Treasury operations will review your on-chain transfer and credit your assets.');
    }
}
