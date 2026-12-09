<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'kind' => ['nullable', Rule::in(['conversion', 'transfer', 'correction', 'payment', 'settlement', 'yield', 'card'])],
        ], [
            'q.max' => 'Keep the search under 80 characters.',
            'kind.in' => 'Choose conversions, transfers, corrections, payments, settlements, yield, or cards.',
        ]);

        $term = (string) ($validated['q'] ?? '');
        $kind = (string) ($validated['kind'] ?? '');

        $entries = $user->ledgerEntries()
            ->when($kind !== '', fn ($query) => $query->where('kind', $kind))
            ->matching($term)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('desk.activity', [
            'entries' => $entries,
            'term' => $term,
            'kind' => $kind,
        ]);
    }
}
