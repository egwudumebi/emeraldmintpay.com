<?php

namespace App\Http\Controllers;

use App\CustodyPartner;
use App\CustodyQuoteStatus;
use App\Exceptions\ApprovalClosed;
use App\Exceptions\BookFrozen;
use App\Exceptions\InsufficientHolding;
use App\Http\Requests\ConvertRequest;
use App\Models\CustodyQuote;
use App\Models\User;
use App\Services\BookAlerts;
use App\Services\MarketRateGateway;
use App\Services\PreviewLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CustodyQuoteController extends Controller
{
    public function store(ConvertRequest $request, PreviewLedger $ledger, MarketRateGateway $rates): JsonResponse
    {
        $user = $this->actor();
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $amount = bcadd($request->string('amount')->toString(), '0', 8);

        if ($blocked = $this->blocked($user, $from, $to)) {
            return response()->json(['message' => $blocked], 422);
        }

        try {
            $user->ensureOpen();
            $received = $ledger->quotedReceive($from, $to, $amount, $rates->book()['rates']);
        } catch (BookFrozen|InsufficientHolding $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $quote = $user->custodyQuotes()->create([
            'from_currency' => $from,
            'to_currency' => $to,
            'from_amount' => $amount,
            'to_amount' => $received,
            'status' => CustodyQuoteStatus::Quoted,
            'expires_at' => now()->addSeconds(CustodyQuote::TTL_SECONDS),
        ]);

        return response()->json([
            'id' => $quote->id,
            'from' => $from,
            'to' => $to,
            'from_amount' => $amount,
            'to_amount' => $received,
            'expires_at' => $quote->expires_at?->toIso8601String(),
            'message' => 'Quote locked for '.CustodyPartner::NAME.'. It settles on this book and expires in '.CustodyQuote::TTL_SECONDS.' seconds.',
        ]);
    }

    public function settle(CustodyQuote $quote, PreviewLedger $ledger, BookAlerts $alerts): JsonResponse
    {
        $user = $this->actor();

        Gate::authorize('settle', $quote);

        try {
            $entry = $ledger->settleQuote($quote);
        } catch (BookFrozen|InsufficientHolding|ApprovalClosed $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $alerts->settled($user, $entry);

        return response()->json([
            'message' => 'Settled '.$entry->summary().' for '.CustodyPartner::NAME.'. The trade is on this book. No order was sent to the custodian.',
        ]);
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function blocked(User $user, string $from, string $to): ?string
    {
        if (! $user->hasLeftSampleBook()) {
            return 'You can trade once your account is open. We open it as soon as staff approve your application and verify your identity.';
        }

        if (! CustodyPartner::holds($from) && ! CustodyPartner::holds($to)) {
            return 'Choose BTC, ETH, or USDC to settle with '.CustodyPartner::NAME.'.';
        }

        return null;
    }
}
