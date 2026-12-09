<?php

namespace App\Models;

use App\CardStatus;
use App\DollarAccount;
use App\PurchaseStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'label', 'bucket', 'card_tier', 'network', 'card_type', 'last4', 'spend_limit', 'status'])]
class PreviewCard extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'spend_limit' => 'decimal:8',
            'status' => CardStatus::class,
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
     * @return HasMany<CardPurchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(CardPurchase::class);
    }

    public function mask(): string
    {
        return '•••• •••• •••• '.$this->last4;
    }

    public function accountLabel(): string
    {
        return DollarAccount::tryFrom((string) $this->bucket)?->label() ?? (string) $this->bucket;
    }

    public function formattedLimit(): string
    {
        return number_format((float) $this->spend_limit, 2, '.', ',');
    }

    public function reservedAmount(): string
    {
        $total = '0';
        $purchases = $this->relationLoaded('purchases')
            ? $this->purchases
            : $this->purchases()->get();

        foreach ($purchases as $purchase) {
            if (! in_array($purchase->status, [PurchaseStatus::Posted, PurchaseStatus::Pending], true)) {
                continue;
            }

            $total = bcadd($total, (string) $purchase->amount, 8);
        }

        return $total;
    }

    public function remainingCeiling(): string
    {
        $remaining = bcsub((string) $this->spend_limit, $this->reservedAmount(), 8);

        return bccomp($remaining, '0', 8) < 0 ? '0.00000000' : $remaining;
    }

    public function formattedRemaining(): string
    {
        return number_format((float) $this->remainingCeiling(), 2, '.', ',');
    }
}
