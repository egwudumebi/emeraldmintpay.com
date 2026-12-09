<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupportTicketRequest;
use App\Models\SupportTicket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $tickets = $user->supportTickets()->with('messages')->latest()->get();
        $selected = null;

        if ($request->filled('ticket')) {
            $selected = $tickets->firstWhere('id', (int) $request->integer('ticket'));
        }

        return view('desk.support', [
            'tickets' => $tickets,
            'selected' => $selected,
        ]);
    }

    public function store(StoreSupportTicketRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $ticket = $user->supportTickets()->create([
            'subject' => $request->string('subject')->toString(),
            'message' => $request->string('message')->toString(),
            'status' => TicketStatus::Open,
        ]);

        return redirect()
            ->route('desk.support', ['ticket' => $ticket->id])
            ->with('status', 'Ticket opened. No email was sent.');
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        if ($ticket->status === TicketStatus::Closed) {
            return back()->withErrors(['ticket' => 'That ticket is already closed.']);
        }

        $ticket->status = TicketStatus::Closed;
        $ticket->save();

        return redirect()
            ->route('desk.support', ['ticket' => $ticket->id])
            ->with('status', 'Ticket closed.');
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        if ($ticket->status === TicketStatus::Closed) {
            return back()->withErrors(['ticket' => 'Cannot reply to a closed ticket.']);
        }

        $validated = $request->validate([
            'reply' => ['required', 'string', 'max:2000'],
        ], [
            'reply.required' => 'Enter a reply message.',
        ]);

        $ticket->messages()->create([
            'user_id' => $request->user()?->id,
            'message' => $validated['reply'],
            'is_staff' => false,
        ]);

        return redirect()
            ->route('desk.support', ['ticket' => $ticket->id])
            ->with('status', 'Reply posted.');
    }
}
