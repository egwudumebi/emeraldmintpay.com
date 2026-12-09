<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditEvent;
use App\Models\User;

class AuditLog
{
    public function record(User $actor, ?User $subject, AuditAction $action, string $summary): AuditEvent
    {
        return AuditEvent::query()->create([
            'actor_id' => $actor->id,
            'subject_id' => $subject?->id,
            'action' => $action,
            'summary' => $summary,
        ]);
    }
}
