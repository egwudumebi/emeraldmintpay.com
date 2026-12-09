<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIdentityRequest;
use App\IdentityStatus;
use App\Models\User;
use App\Services\BookAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class IdentityController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $check = $user->identityCheck()->first();

        return view('desk.identity', [
            'check' => $check,
            'organization' => $user->entity->isOrganization(),
            'editable' => $check === null || $check->isEditable(),
        ]);
    }

    public function update(StoreIdentityRequest $request, BookAlerts $alerts): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $existing = $user->identityCheck()->first();

        if ($existing !== null && ! $existing->isEditable()) {
            return back()->withErrors([
                'legal_name' => 'That identity check is already with staff.',
            ]);
        }

        $organization = $user->entity->isOrganization();
        $validated = $request->validated();
        $livenessVerified = (bool) ($validated['liveness_verified'] ?? $existing?->liveness_verified ?? false);

        $user->identityCheck()->updateOrCreate([], [
            'status' => IdentityStatus::Submitted,
            'legal_name' => $validated['legal_name'],
            'country' => $validated['country'],
            'document_type' => $validated['document_type'] ?? $existing?->document_type ?? ($organization ? 'incorporation_certificate' : 'passport'),
            'document_number' => $validated['document_number'] ?? $existing?->document_number,
            'issuing_country' => $validated['issuing_country'] ?? $validated['country'],
            'address_line' => $validated['address_line'] ?? $existing?->address_line,
            'city' => $validated['city'] ?? $existing?->city,
            'postal_code' => $validated['postal_code'] ?? $existing?->postal_code,
            'date_of_birth' => $organization ? null : $validated['date_of_birth'],
            'registration_number' => $organization ? $validated['registration_number'] : null,
            'owners' => $organization ? $validated['owners'] : null,
            'liveness_verified' => $livenessVerified,
            'liveness_reference' => $validated['liveness_reference'] ?? $existing?->liveness_reference ?? ($livenessVerified ? 'LIVENESS-EM-'.strtoupper(substr(md5((string) $user->id.now()->timestamp), 0, 8)) : null),
            'liveness_verified_at' => $livenessVerified ? ($existing?->liveness_verified_at ?? now()) : null,
            'staff_note' => null,
            'reviewer_id' => null,
            'reviewed_at' => null,
        ]);

        $alerts->identitySubmitted($user);

        return redirect()
            ->route('desk.identity')
            ->with('status', 'Your identity check is waiting for staff. No identity document was collected.');
    }
}
