<?php

namespace App\Policies;

use App\ApprovalStatus;
use App\Models\TransferApproval;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TransferApprovalPolicy
{
    public function approve(User $user, TransferApproval $transferApproval): Response
    {
        if ($user->entity !== $transferApproval->requester?->entity) {
            return Response::denyAsNotFound();
        }

        if ($transferApproval->status !== ApprovalStatus::Pending) {
            return Response::deny('That move has already been decided.');
        }

        if ($user->is($transferApproval->requester)) {
            return Response::deny('A second person on this entity has to approve that move.');
        }

        return Response::allow();
    }

    public function decline(User $user, TransferApproval $transferApproval): Response
    {
        if ($user->entity !== $transferApproval->requester?->entity) {
            return Response::denyAsNotFound();
        }

        if ($transferApproval->status !== ApprovalStatus::Pending) {
            return Response::deny('That move has already been decided.');
        }

        return Response::allow();
    }
}
