<?php

namespace App\Http\Controllers;

use App\Countries;
use App\Http\Requests\StoreIdentityRequest;
use App\IdentityStatus;
use App\Models\User;
use App\Services\BookAlerts;
use App\Services\IdentityDocumentVault;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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
            'documentTypes' => StoreIdentityRequest::DOCUMENT_TYPES,
            'countries' => Countries::names(),
        ]);
    }

    public function update(StoreIdentityRequest $request, BookAlerts $alerts, IdentityDocumentVault $vault): RedirectResponse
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
        $documentPath = $existing?->document_path;
        $upload = $request->file('document_file');

        if ($upload instanceof UploadedFile) {
            $documentPath = $vault->store($user, $upload);

            if ($existing?->document_path !== null) {
                Storage::disk('local')->delete($existing->document_path);
            }
        }

        $user->identityCheck()->updateOrCreate([], [
            'status' => IdentityStatus::Submitted,
            'legal_name' => $validated['legal_name'],
            'country' => $validated['country'],
            'address_line' => $validated['address_line'],
            'address_line_2' => $validated['address_line_2'] ?? null,
            'city' => $validated['city'],
            'state' => $validated['state'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'date_of_birth' => $validated['date_of_birth'],
            'nationality' => $validated['nationality'],
            'occupation' => $validated['occupation'],
            'document_type' => $validated['document_type'],
            'document_number' => $validated['document_number'],
            'issuing_country' => $validated['issuing_country'],
            'document_expires_at' => $validated['document_expires_at'],
            'document_path' => $documentPath,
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
            ->with('status', 'Thanks. Your verification is with our team, and we will email you once it has been reviewed.');
    }
}
