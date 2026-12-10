<?php

namespace App\Http\Controllers;

use App\Exceptions\ApprovalClosed;
use App\Exceptions\BookFrozen;
use App\Exceptions\InsufficientHolding;
use App\Models\Holding;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Models\YieldAccrual;
use App\Services\BookAlerts;
use App\Services\PreviewLedger;
use App\YieldSleeve;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;

class YieldController extends Controller
{
    public function index(): View
    {
        $user = $this->actor();
        $today = now()->toDateString();
        $posted = $user->yieldAccruals()->whereDate('accrued_on', $today)->get()->keyBy('currency');
        $holdings = $user->holdings()->whereIn('currency', array_keys(YieldSleeve::ASSETS))->get()->keyBy('currency');

        return view('desk.yield', [
            'sleeves' => $this->sleeves($holdings, $posted),
            'accruals' => $user->yieldAccruals()->latest('accrued_on')->limit(9)->get(),
            'blocked' => $this->blockedReason($user),
        ]);
    }

    public function store(PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();
        $blocked = $this->blockedReason($user);

        if ($blocked !== null) {
            return back()->withErrors(['yield' => $blocked]);
        }

        try {
            $entries = $ledger->accrueYield($user, now());
        } catch (BookFrozen|InsufficientHolding|ApprovalClosed $exception) {
            return back()->withErrors(['yield' => $exception->getMessage()]);
        }

        $alerts->yieldPosted($user, $entries);

        return redirect()
            ->route('desk.yield')
            ->with('status', 'Posted preview yield. '.collect($entries)->map(fn (LedgerEntry $entry): string => $entry->summary())->join(' '));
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
            return 'Yield starts once your account is open. We open it as soon as staff approve your application and verify your identity.';
        }

        return null;
    }

    /**
     * @param  Collection<string, Holding>  $holdings
     * @param  Collection<string, YieldAccrual>  $posted
     * @return list<array{currency: string, rate: string, balance: string, today: string, posted: bool}>
     */
    private function sleeves(Collection $holdings, Collection $posted): array
    {
        $decimals = PreviewLedger::decimals();
        $sleeves = [];

        foreach (YieldSleeve::ASSETS as $currency => $rate) {
            $balance = (string) ($holdings->get($currency)->amount ?? '0');
            $places = $decimals[$currency] ?? 2;
            $sleeves[] = [
                'currency' => $currency,
                'rate' => YieldSleeve::percent($rate),
                'balance' => number_format((float) $balance, $places, '.', ','),
                'today' => number_format((float) YieldSleeve::dailyAmount($balance, $rate), $places, '.', ','),
                'posted' => $posted->has($currency),
            ];
        }

        return $sleeves;
    }
}
