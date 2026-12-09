<?php

namespace App\Policies;

use App\Models\CardPurchase;
use App\Models\User;
use App\PurchaseStatus;
use Illuminate\Auth\Access\Response;

class CardPurchasePolicy
{
    public function approve(User $user, CardPurchase $purchase): Response
    {
        if ($user->entity !== $purchase->holder?->entity) {
            return Response::denyAsNotFound();
        }

        if ($purchase->status !== PurchaseStatus::Pending) {
            return Response::deny('That purchase has already been decided.');
        }

        if ($user->is($purchase->holder)) {
            return Response::deny('A second person on this entity has to approve that purchase.');
        }

        return Response::allow();
    }

    public function decline(User $user, CardPurchase $purchase): Response
    {
        if ($user->entity !== $purchase->holder?->entity) {
            return Response::denyAsNotFound();
        }

        if ($purchase->status !== PurchaseStatus::Pending) {
            return Response::deny('That purchase has already been decided.');
        }

        return Response::allow();
    }

    public function cancel(User $user, CardPurchase $purchase): Response
    {
        if (! $user->is($purchase->holder)) {
            return Response::denyAsNotFound();
        }

        if ($purchase->status !== PurchaseStatus::Posted) {
            return Response::deny('That purchase has already been decided.');
        }

        return Response::allow();
    }
}
