<?php

namespace App\Models;

use App\AuditAction;
use App\Exceptions\AuditClosed;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['actor_id', 'subject_id', 'action', 'summary'])]
class AuditEvent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'summary' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new AuditClosed('An audit line cannot be changed.');
        });

        static::deleting(function (): void {
            throw new AuditClosed('An audit line cannot be removed.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_id');
    }
}
