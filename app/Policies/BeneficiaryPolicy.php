<?php

namespace App\Policies;

use App\Models\Beneficiary;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BeneficiaryPolicy
{
    public function delete(User $user, Beneficiary $beneficiary): Response
    {
        if ($beneficiary->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
