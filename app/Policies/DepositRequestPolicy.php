<?php

namespace App\Policies;

use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DepositRequestPolicy
{
    public function view(User $user, DepositRequest $depositRequest): Response
    {
        if ($depositRequest->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
