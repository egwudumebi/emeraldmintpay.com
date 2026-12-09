<?php

namespace App\Models;

use App\CardApplicationStatus;
use App\DollarAccount;
use App\Services\CryptoWalletPool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'card_tier',
    'network',
    'card_type',
    'label',
    'bucket',
    'spend_limit',
    'payment_method',
    'currency',
    'crypto_network',
    'assigned_address',
    'fee_amount',
    'amount_paid',
    'txid',
    'status',
    'admin_note',
    'reviewer_id',
    'reviewed_at',
    'card_id',
])]
class CardApplication extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CardApplicationStatus::class,
            'spend_limit' => 'decimal:8',
            'fee_amount' => 'decimal:8',
            'amount_paid' => 'decimal:8',
            'reviewed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * @return BelongsTo<PreviewCard, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(PreviewCard::class, 'card_id');
    }

    public function accountLabel(): string
    {
        return DollarAccount::tryFrom((string) $this->bucket)?->label() ?? ucfirst((string) $this->bucket);
    }

    public function formattedFee(): string
    {
        return number_format((float) $this->fee_amount, 2, '.', ',').' '.$this->currency;
    }

    public function formattedAmount(): string
    {
        return number_format((float) $this->amount_paid, 4, '.', ',').' '.$this->currency;
    }

    public function explorerUrl(): ?string
    {
        return CryptoWalletPool::explorerUrl($this->currency, $this->crypto_network, $this->txid);
    }

    public function summary(): string
    {
        return "{$this->card_tier} ({$this->network}) for {$this->label} — {$this->formattedAmount()} via {$this->crypto_network}";
    }
}
