<?php

namespace App\Policies;

use App\Models\PreviewCard;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PreviewCardPolicy
{
    public function manage(User $user, PreviewCard $card): Response
    {
        if (! $user->is($card->holder)) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
