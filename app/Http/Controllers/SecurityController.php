<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSecurityPinsRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SecurityController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return view('desk.security', [
            'hasLoginPin' => filled($user->getRawOriginal('login_pin')),
            'hasTransferPin' => filled($user->getRawOriginal('transfer_pin')),
            'events' => $user->notifications()->latest()->limit(8)->get(),
        ]);
    }

    public function update(UpdateSecurityPinsRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $kind = $request->string('kind')->toString();
        $attribute = $kind === 'login' ? 'login_pin' : 'transfer_pin';

        $user->forceFill([
            $attribute => $request->string('pin')->toString(),
        ])->save();

        $label = $kind === 'login' ? 'login PIN' : 'transfer PIN';

        return redirect()
            ->route('desk.security')
            ->with('status', 'Updated the '.$label.'.');
    }
}
