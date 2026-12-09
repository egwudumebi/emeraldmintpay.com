<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return view('desk.profile', [
            'account' => $user,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $user->fill($request->only(['name', 'email']))->save();

        return redirect()
            ->route('desk.profile')
            ->with('status', 'Profile saved.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $user->password = $request->string('password')->toString();
        $user->save();

        return redirect()
            ->route('desk.profile')
            ->with('status', 'Password updated.');
    }
}
