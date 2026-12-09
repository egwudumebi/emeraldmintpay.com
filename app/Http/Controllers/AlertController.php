<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class AlertController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->actor($request);

        return view('desk.alerts', [
            'alerts' => $user->notifications()->latest()->paginate(15),
            'unreadAlerts' => $user->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request): RedirectResponse
    {
        $user = $this->actor($request);
        $user->unreadNotifications->markAsRead();

        return redirect()->route('desk.alerts');
    }

    public function update(Request $request, string $notification): RedirectResponse
    {
        $user = $this->actor($request);
        $alert = $user->notifications()->whereKey($notification)->first();

        abort_unless($alert instanceof DatabaseNotification, 404);

        $alert->markAsRead();

        return redirect()->route('desk.alerts');
    }

    private function actor(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
