<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountDetails\AccountDetailsIssuer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AccountDetailController extends Controller
{
    /**
     * Show the customer's receiving account details, retrying a pending request.
     */
    public function show(Request $request, AccountDetailsIssuer $issuer): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $detail = $issuer->issueIfEligible($user) ?? $user->accountDetail()->first();

        return view('desk.account-details', [
            'detail' => $detail,
            'applicationStatus' => $user->accountApplication()->first()?->status,
            'identityStatus' => $user->identityCheck()->first()?->status,
        ]);
    }
}
