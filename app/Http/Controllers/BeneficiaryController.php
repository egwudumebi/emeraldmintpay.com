<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBeneficiaryRequest;
use App\Models\Beneficiary;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BeneficiaryController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return view('desk.beneficiaries', [
            'beneficiaries' => $user->beneficiaries()->latest()->get(),
        ]);
    }

    public function store(StoreBeneficiaryRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $number = $request->string('account_number')->toString();

        $user->beneficiaries()->create([
            'label' => $request->string('label')->toString(),
            'account_name' => $request->string('account_name')->toString(),
            'account_last4' => substr($number, -4),
            'bank_name' => $request->string('bank_name')->toString(),
            'currency' => $request->string('currency')->toString(),
        ]);

        return redirect()
            ->route('desk.beneficiaries')
            ->with('status', 'Beneficiary saved. The full account number was not stored.');
    }

    public function destroy(Request $request, Beneficiary $beneficiary): RedirectResponse
    {
        Gate::authorize('delete', $beneficiary);

        $beneficiary->delete();

        return redirect()
            ->route('desk.beneficiaries')
            ->with('status', 'Beneficiary removed.');
    }
}
