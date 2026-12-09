<?php

namespace App\Models;

use App\PurchaseStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'preview_card_id', 'approver_id', 'ledger_entry_id', 'merchant', 'amount', 'status', 'decided_at'])]
class CardPurchase extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:8',
            'status' => PurchaseStatus::class,
            'decided_at' => 'datetime',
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
     * @return BelongsTo<PreviewCard, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(PreviewCard::class, 'preview_card_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    /**
     * @return BelongsTo<LedgerEntry, $this>
     */
    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(LedgerEntry::class);
    }

    /**
     * @param  Builder<CardPurchase>  $query
     * @return Builder<CardPurchase>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', PurchaseStatus::Pending);
    }

    public function summary(): string
    {
        $amount = number_format((float) $this->amount, 2, '.', ',');
        $card = $this->card;
        $label = $card instanceof PreviewCard ? $card->label : 'card';
        $last4 = $card instanceof PreviewCard ? $card->last4 : '••••';

        return $amount.' USD at '.$this->merchant.' · '.$label.' · card ending '.$last4;
    }

    public function receipt(): string
    {
        $amount = number_format((float) $this->amount, 2, '.', ',');
        $last4 = $this->card instanceof PreviewCard ? $this->card->last4 : '••••';

        if ($this->status === PurchaseStatus::Pending) {
            return 'That purchase of '.$amount.' USD at '.$this->merchant.' is waiting for a second person on this entity. The book is unchanged.';
        }

        return 'Posted a purchase of '.$amount.' USD at '.$this->merchant.' on the card ending '.$last4.'. The dollars stay in Card spend. No card network was contacted.';
    }
}
