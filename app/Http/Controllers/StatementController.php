<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PreviewStatement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

class StatementController extends Controller
{
    public function show(Request $request, PreviewStatement $statements, ?string $month = null): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $validated = $request->validate([
                'from_date' => ['required', 'date'],
                'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            ]);

            $from = Carbon::parse($validated['from_date'])->startOfDay();
            $to = Carbon::parse($validated['to_date'])->endOfDay();
            $statement = $statements->buildRange($user, $from, $to);

            return view('desk.statement', [
                'label' => $statement['label'],
                'period' => $statement['period'],
                'fromDate' => $statement['from_date'],
                'toDate' => $statement['to_date'],
                'lines' => $statement['lines'],
                'entries' => $statement['entries'],
                'months' => $statements->months($user),
                'selected' => '',
                'accountName' => $user->name,
                'accountEmail' => $user->email,
                'entityLabel' => $user->entity->label(),
            ]);
        }

        $month ??= now()->format('Y-m');
        $start = $statements->parseMonth($month);

        abort_unless($start instanceof Carbon, 404);
        abort_if($start->greaterThan(now()->copy()->startOfMonth()), 404);
        abort_if($start->lessThan($user->created_at->copy()->startOfMonth()), 404);

        $statement = $statements->build($user, $start);

        return view('desk.statement', [
            'label' => $statement['label'],
            'period' => $statement['period'],
            'fromDate' => $statement['from_date'],
            'toDate' => $statement['to_date'],
            'lines' => $statement['lines'],
            'entries' => $statement['entries'],
            'months' => $statements->months($user),
            'selected' => $month,
            'accountName' => $user->name,
            'accountEmail' => $user->email,
            'entityLabel' => $user->entity->label(),
        ]);
    }

    public function deliver(Request $request, PreviewStatement $statements): Response|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'email' => ['nullable', 'email', 'max:160'],
            'action' => ['nullable', 'in:email,download'],
        ], [
            'from_date.required' => 'Choose a start date for the statement.',
            'to_date.required' => 'Choose an end date for the statement.',
            'to_date.after_or_equal' => 'The end date must be on or after the start date.',
            'email.email' => 'Enter a valid email address.',
        ]);

        $from = Carbon::parse($validated['from_date'])->startOfDay();
        $to = Carbon::parse($validated['to_date'])->endOfDay();
        $statement = $statements->buildRange($user, $from, $to);
        $csv = $statements->toCsv($user, $statement);
        $filename = 'emerald-mint-statement-'.$statement['from_date'].'-to-'.$statement['to_date'].'.csv';
        $action = $validated['action'] ?? 'email';

        if ($action === 'download') {
            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $recipient = filled($validated['email'] ?? null) ? (string) $validated['email'] : $user->email;

        Mail::raw(
            "Emerald Mint Pay Bank — Account Statement\n\n"
            ."Account Holder: {$user->name} ({$user->entity->label()})\n"
            ."Period: {$statement['period']}\n"
            ."Settled Entries: {$statement['entries']->count()}\n\n"
            ."Your date-ranged statement CSV ({$filename}) is attached.",
            function ($message) use ($recipient, $statement, $csv, $filename): void {
                $message->to($recipient)
                    ->subject('Emerald Mint Pay Statement — '.$statement['period'])
                    ->attachData($csv, $filename, ['mime' => 'text/csv']);
            }
        );

        return redirect()
            ->route('desk.statements', [
                'from_date' => $statement['from_date'],
                'to_date' => $statement['to_date'],
            ])
            ->with('statement_status', 'Statement for '.$statement['period'].' has been sent to '.$recipient.'.');
    }
}
