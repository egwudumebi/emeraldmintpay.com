<?php

namespace App\Http\Controllers\Auth;

use App\ApplicationStatus;
use App\BusinessStructure;
use App\CorporateEntity;
use App\Countries;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\IdentityStatus;
use App\Models\User;
use App\Services\IdentityDocumentVault;
use App\Services\PreviewLedger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'entities' => CorporateEntity::options(),
            'documentTypes' => RegisterRequest::DOCUMENT_TYPES,
            'businessStructures' => BusinessStructure::options(),
            'countries' => Countries::ALL,
        ]);
    }

    public function store(RegisterRequest $request, PreviewLedger $ledger, IdentityDocumentVault $vault): RedirectResponse
    {
        $validated = $request->validated();
        $document = $request->file('document_file');
        $documentPath = null;

        try {
            $user = DB::transaction(function () use ($validated, $ledger, $vault, $document, &$documentPath): User {
                $user = User::query()->create([
                    'name' => implode(' ', array_filter([$validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name']])),
                    'first_name' => $validated['first_name'],
                    'middle_name' => $validated['middle_name'] ?? null,
                    'last_name' => $validated['last_name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'password' => $validated['password'],
                    'entity' => $validated['entity'],
                    'live_cleared_at' => now(),
                ]);

                if (filled($validated['transaction_pin'] ?? null)) {
                    $user->forceFill(['transfer_pin' => $validated['transaction_pin']])->save();
                }

                $documentPath = $document instanceof UploadedFile ? $vault->store($user, $document) : null;

                $isBusiness = $validated['entity'] === CorporateEntity::Business->value;

                $user->identityCheck()->create([
                    'status' => IdentityStatus::Draft,
                    'legal_name' => $isBusiness ? $validated['business_name'] : $user->fullName(),
                    'registration_number' => $isBusiness ? $validated['ein'] : null,
                    'business_structure' => $isBusiness ? $validated['business_structure'] : null,
                    'owners' => $isBusiness ? [['name' => $user->fullName(), 'role' => $validated['business_role']]] : null,
                    'country' => $validated['country'],
                    'nationality' => $validated['nationality'],
                    'date_of_birth' => $validated['date_of_birth'],
                    'occupation' => $validated['occupation'],
                    'address_line' => $validated['address_line'],
                    'address_line_2' => $validated['address_line_2'] ?? null,
                    'city' => $validated['city'],
                    'state' => $validated['state'] ?? null,
                    'postal_code' => $validated['postal_code'] ?? null,
                    'document_type' => $validated['document_type'],
                    'document_number' => $validated['document_number'],
                    'issuing_country' => $validated['issuing_country'],
                    'document_expires_at' => $validated['document_expires_at'],
                    'document_path' => $documentPath,
                ]);

                $ledger->openEmpty($user);
                $user->accountApplication()->create([
                    'status' => ApplicationStatus::Pending,
                ]);

                return $user;
            });
        } catch (Throwable $exception) {
            if ($documentPath !== null) {
                Storage::disk('local')->delete($documentPath);
            }

            throw $exception;
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Account created! Please check your email to verify your address.');
    }
}
