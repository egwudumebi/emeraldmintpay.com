<?php

namespace App\Http\Controllers\Auth;

use App\CorporateEntity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\BookAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', [
            'entities' => CorporateEntity::options(),
        ]);
    }

    public function store(LoginRequest $request, BookAlerts $alerts): RedirectResponse
    {
        $credentials = [
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
        ];

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'Those details do not match an account.',
            ]);
        }

        $user = $request->user();
        $entity = CorporateEntity::from($request->string('entity')->toString());

        if (! $user instanceof User || $user->entity !== $entity) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Those details do not match an account.',
            ]);
        }

        $request->session()->regenerate();
        $alerts->signedIn($user);

        if ($user->staff) {
            return redirect()->route('operations');
        }

        return redirect()->route('desk');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
