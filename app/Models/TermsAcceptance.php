<?php

namespace App\Models;

use App\Exceptions\AgreementClosed;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['version', 'accepted_at'])]
class TermsAcceptance extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new AgreementClosed('An acceptance cannot be changed.');
        });

        static::deleting(function (): void {
            throw new AgreementClosed('An acceptance cannot be removed.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
