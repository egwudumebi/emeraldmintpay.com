<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeAccountMail;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('desk');
        }

        return view('auth.verify-email', [
            'email' => $user->email,
        ]);
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if (! $user->hasVerifiedEmail()) {
            $request->fulfill();
            Mail::to($user->email)->send(new WelcomeAccountMail($user));
        }

        return redirect()
            ->route('desk')
            ->with('status', 'Email verified! Your Emerald Mint account is now active.');
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('desk');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'A fresh verification link has been sent to '.$user->email.'.');
    }
}
