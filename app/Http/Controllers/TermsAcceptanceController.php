<?php

namespace App\Http\Controllers;

use App\AuditAction;
use App\Http\Requests\StoreTermsAcceptanceRequest;
use App\LegalPack;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TermsAcceptanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return view('desk.agreements', [
            'version' => LegalPack::VERSION,
            'acceptance' => $user->termsAcceptances()->where('version', LegalPack::VERSION)->first(),
        ]);
    }

    public function store(StoreTermsAcceptanceRequest $request, AuditLog $audit): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $acceptance = $user->acceptCurrentTerms();

        if (! $acceptance->wasRecentlyCreated) {
            return redirect()
                ->route('desk')
                ->with('status', 'You have already accepted the current terms, privacy rules, and fee schedule.');
        }

        $audit->record(
            $user,
            $user,
            AuditAction::TermsAccepted,
            'Accepted the terms, privacy rules, and fee schedule for '.LegalPack::VERSION.'.',
        );

        return redirect()
            ->route('desk')
            ->with('status', 'You accepted the current terms, privacy rules, and fee schedule.');
    }
}
