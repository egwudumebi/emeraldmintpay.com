<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SupportTicketPolicy
{
    public function update(User $user, SupportTicket $ticket): Response
    {
        if ($ticket->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
