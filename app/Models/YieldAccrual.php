<?php

namespace App\Models;

use App\Services\PreviewLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'ledger_entry_id', 'currency', 'bucket', 'balance_basis', 'annual_rate', 'amount', 'accrued_on'])]
class YieldAccrual extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accrued_on' => 'date',
            'amount' => 'decimal:8',
            'balance_basis' => 'decimal:8',
            'annual_rate' => 'decimal:8',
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

    public function formattedAmount(): string
    {
        $places = PreviewLedger::decimals()[$this->currency] ?? 8;

        return number_format((float) $this->amount, $places, '.', ',');
    }
}
