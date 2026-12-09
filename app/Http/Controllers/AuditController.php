<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AuditController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return view('desk.audit', [
            'events' => AuditEvent::query()
                ->where(function ($query) use ($user): void {
                    $query->where('actor_id', $user->id)->orWhere('subject_id', $user->id);
                })
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }
}
