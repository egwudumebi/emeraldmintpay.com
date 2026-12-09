<?php

namespace App\Http\Controllers;

use App\Exceptions\ApprovalClosed;
use App\Exceptions\BookFrozen;
use App\Exceptions\InsufficientHolding;
use App\Models\TransferApproval;
use App\Models\User;
use App\Services\BookAlerts;
use App\Services\PreviewLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TransferApprovalController extends Controller
{
    public function approve(TransferApproval $transferApproval, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('approve', $transferApproval);

        try {
            $entry = $ledger->approveTransfer($transferApproval, $user);
        } catch (BookFrozen|InsufficientHolding|ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $owner = $transferApproval->requester;

        if ($owner instanceof User) {
            $alerts->moved($owner, $entry, $user);
        }

        return redirect()
            ->route('desk')
            ->with('status', 'Approved. Moved '.$entry->summary().'.');
    }

    public function decline(TransferApproval $transferApproval, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $user = $this->actor();

        Gate::authorize('decline', $transferApproval);

        try {
            $ledger->declineTransfer($transferApproval, $user);
        } catch (ApprovalClosed $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        $owner = $transferApproval->requester;

        if ($owner instanceof User) {
            $alerts->declined($owner, $user, $transferApproval);
        }

        $message = $user->is($transferApproval->requester)
            ? 'You cancelled that move. The book is unchanged.'
            : 'You declined that move. The book is unchanged.';

        return redirect()->route('desk')->with('status', $message);
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
