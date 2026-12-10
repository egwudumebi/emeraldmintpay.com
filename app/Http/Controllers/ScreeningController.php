<?php

namespace App\Http\Controllers;

use App\AuditAction;
use App\Http\Requests\StoreScreeningRequest;
use App\Models\User;
use App\PreviewSanctions;
use App\ScreeningSource;
use App\Services\AuditLog;
use App\Services\BookAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ScreeningController extends Controller
{
    public function index(): View
    {
        $user = $this->actor();

        return view('desk.screening', [
            'screenings' => $user->sanctionsScreenings()->latest()->limit(12)->get(),
            'blocked' => $this->blockedReason($user),
            'notice' => PreviewSanctions::notice(),
        ]);
    }

    public function store(StoreScreeningRequest $request, PreviewSanctions $sanctions, BookAlerts $alerts, AuditLog $audit): RedirectResponse
    {
        $user = $this->actor();
        $blocked = $this->blockedReason($user);

        if ($blocked !== null) {
            return back()->withErrors(['name' => $blocked])->withInput();
        }

        $screening = $sanctions->screen($user, $request->string('name')->toString(), ScreeningSource::Desk);

        if ($screening->wasRecentlyCreated) {
            $alerts->screeningRecorded($user, $screening);
            $audit->record($user, $user, AuditAction::ScreeningRecorded, $screening->summary());
        }

        return redirect()->route('desk.screening')->with('status', $screening->summary());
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
            return 'You can screen counterparties once your account is open. We open it as soon as staff approve your application and verify your identity.';
        }

        return null;
    }
}
