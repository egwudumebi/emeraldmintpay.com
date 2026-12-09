<?php

namespace App\Models;

use App\DepositStatus;
use App\DollarAccount;
use App\Services\CryptoWalletPool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'bucket',
    'currency',
    'network',
    'assigned_address',
    'txid',
    'amount',
    'fee_amount',
    'method',
    'card_last4',
    'status',
    'admin_note',
    'reviewer_id',
    'reviewed_at',
])]
class DepositRequest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:8',
            'fee_amount' => 'decimal:8',
            'status' => DepositStatus::class,
            'reviewed_at' => 'datetime',
        ];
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

    public function isCrypto(): bool
    {
        return $this->method === 'crypto' || in_array($this->currency, ['BTC', 'ETH', 'USDT', 'USDC'], true);
    }

    public function accountLabel(): string
    {
        return DollarAccount::tryFrom($this->bucket)?->label() ?? $this->bucket;
    }

    public function formattedAmount(): string
    {
        if ($this->isCrypto()) {
            $decimals = in_array($this->currency, ['BTC', 'ETH'], true) ? 6 : 2;

            return number_format((float) $this->amount, $decimals, '.', ',').' '.$this->currency;
        }

        return number_format((float) $this->amount, 2, '.', ',').' USD';
    }

    public function explorerUrl(): ?string
    {
        if (! $this->txid) {
            return null;
        }

        return CryptoWalletPool::explorerUrl($this->currency, $this->network, $this->txid);
    }

    public function summary(): string
    {
        if ($this->isCrypto()) {
            $net = $this->network ? ' via '.$this->network : '';
            $tx = $this->txid ? ' (TXID: '.substr($this->txid, 0, 10).'...) ' : '';

            return $this->formattedAmount().$net.$tx.' into '.$this->accountLabel();
        }

        $mask = $this->card_last4 ? ' ending '.$this->card_last4 : '';

        return $this->formattedAmount().' into '.$this->accountLabel().' by '.$this->method.$mask;
    }
}
