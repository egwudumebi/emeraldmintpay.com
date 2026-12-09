<?php

namespace App\Policies;

use App\Models\CustodyQuote;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CustodyQuotePolicy
{
    public function settle(User $user, CustodyQuote $quote): Response
    {
        if (! $user->is($quote->user)) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
