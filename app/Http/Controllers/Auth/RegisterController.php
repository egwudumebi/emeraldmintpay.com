<?php

namespace App\Http\Controllers\Auth;

use App\ApplicationStatus;
use App\CorporateEntity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'entities' => CorporateEntity::options(),
        ]);
    }

    public function store(RegisterRequest $request, PreviewLedger $ledger): RedirectResponse
    {
        $email = $request->string('email')->toString();

        $user = DB::transaction(function () use ($request, $ledger, $email): User {
            $user = User::query()->create([
                'name' => Str::headline(Str::before($email, '@')),
                'email' => $email,
                'password' => $request->string('password')->toString(),
                'entity' => $request->string('entity')->toString(),
                'live_cleared_at' => now(),
            ]);

            if ($request->filled('transaction_pin')) {
                $user->forceFill([
                    'transfer_pin' => $request->string('transaction_pin')->toString(),
                ])->save();
            }

            $ledger->openEmpty($user);
            $user->accountApplication()->create([
                'status' => ApplicationStatus::Pending,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Account created! Please check your email to verify your address.');
    }
}
