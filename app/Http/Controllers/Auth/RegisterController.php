<?php

namespace App\Http\Controllers\Auth;

use App\ApplicationStatus;
use App\BusinessStructure;
use App\CorporateEntity;
use App\Countries;
use App\EmploymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\IdentityStatus;
use App\Models\User;
use App\MonthlyActivity;
use App\Services\BookAlerts;
use App\Services\PreviewLedger;
use App\SourceOfFunds;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'entities' => CorporateEntity::options(),
            'businessStructures' => BusinessStructure::options(),
            'countries' => Countries::ALL,
            'employmentStatuses' => EmploymentStatus::options(),
            'fundSources' => SourceOfFunds::options(),
            'monthlyActivity' => MonthlyActivity::options(),
        ]);
    }

    /**
     * Open the account from the completed application and send its identity
     * details for review. No ID document or transaction PIN is asked for here:
     * staff request a document only when the details cannot be confirmed.
     */
    public function store(RegisterRequest $request, PreviewLedger $ledger, BookAlerts $alerts): RedirectResponse
    {
        $validated = $request->validated();
        $taxIdType = $request->taxIdType();
        $unitedStates = $request->livesInUnitedStates();

        $user = DB::transaction(function () use ($validated, $ledger, $taxIdType, $unitedStates): User {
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

            $isBusiness = $validated['entity'] === CorporateEntity::Business->value;

            $user->identityCheck()->create([
                'status' => IdentityStatus::Submitted,
                'legal_name' => $isBusiness ? $validated['business_name'] : $user->fullName(),
                'registration_number' => $isBusiness ? $validated['ein'] : null,
                'business_structure' => $isBusiness ? $validated['business_structure'] : null,
                'owners' => $isBusiness ? [['name' => $user->fullName(), 'role' => $validated['business_role']]] : null,
                'country' => $validated['country'],
                'address_line' => $validated['address_line'],
                'address_line_2' => $validated['address_line_2'] ?? null,
                'city' => $validated['city'],
                'state' => $validated['state'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'date_of_birth' => $validated['date_of_birth'],
                'nationality' => $validated['citizenship'],
                'tax_id_type' => $taxIdType,
                'tax_id' => $validated['tax_id'] ?? null,
                'tax_certified_at' => $unitedStates ? now() : null,
                'esign_consented_at' => now(),
                'employment_status' => $validated['employment_status'],
                'occupation' => $validated['occupation'] ?? null,
                'source_of_funds' => array_values(array_unique($validated['source_of_funds'])),
                'expected_monthly_activity' => $validated['expected_monthly_activity'],
            ]);

            $user->acceptCurrentTerms();

            $ledger->openEmpty($user);
            $user->accountApplication()->create([
                'status' => ApplicationStatus::Pending,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $user->sendEmailVerificationNotification();
        $alerts->identitySubmitted($user);

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Application received. Confirm your email address while we review your details.');
    }
}
