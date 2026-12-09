<?php

namespace App\Policies;

use App\Models\PaymentInstruction;
use App\Models\User;
use App\PaymentStatus;
use Illuminate\Auth\Access\Response;

class PaymentInstructionPolicy
{
    public function approve(User $user, PaymentInstruction $payment): Response
    {
        if ($user->entity !== $payment->requester?->entity) {
            return Response::denyAsNotFound();
        }

        if ($payment->status !== PaymentStatus::Pending) {
            return Response::deny('That payment has already been decided.');
        }

        if ($user->is($payment->requester)) {
            return Response::deny('A second person on this entity has to approve that payment.');
        }

        return Response::allow();
    }

    public function decline(User $user, PaymentInstruction $payment): Response
    {
        if ($user->entity !== $payment->requester?->entity) {
            return Response::denyAsNotFound();
        }

        if ($payment->status !== PaymentStatus::Pending) {
            return Response::deny('That payment has already been decided.');
        }

        return Response::allow();
    }

    public function cancel(User $user, PaymentInstruction $payment): Response
    {
        if (! $user->is($payment->requester)) {
            return Response::denyAsNotFound();
        }

        if ($payment->status !== PaymentStatus::Prepared) {
            return Response::deny('That payment has already been decided.');
        }

        return Response::allow();
    }
}
