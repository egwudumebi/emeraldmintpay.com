<?php

namespace App\Models;

use App\CustodyQuoteStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'ledger_entry_id', 'from_currency', 'to_currency', 'from_amount', 'to_amount', 'status', 'expires_at', 'settled_at'])]
class CustodyQuote extends Model
{
    public const TTL_SECONDS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CustodyQuoteStatus::class,
            'expires_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<LedgerEntry, $this>
     */
    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(LedgerEntry::class);
    }

    public function isOpen(): bool
    {
        return $this->status === CustodyQuoteStatus::Quoted && $this->expires_at?->isFuture();
    }
}
