<?php

namespace App\Models;

use App\DollarAccount;
use App\PartnerBank;
use App\PaymentDirection;
use App\PaymentRail;
use App\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'approver_id', 'ledger_entry_id', 'rail', 'direction', 'status', 'bucket', 'amount', 'counterparty_name', 'bank_name', 'routing_number', 'account_last4', 'account_type', 'reference', 'decided_at'])]
class PaymentInstruction extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rail' => PaymentRail::class,
            'direction' => PaymentDirection::class,
            'status' => PaymentStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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
     * @param  Builder<PaymentInstruction>  $query
     * @return Builder<PaymentInstruction>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Pending);
    }

    public function summary(): string
    {
        $account = DollarAccount::tryFrom((string) $this->bucket)?->label() ?? (string) $this->bucket;
        $amount = number_format((float) $this->amount, 2, '.', ',');

        return ucfirst($this->rail->label()).' '.$this->direction->label().' of '.$amount.' USD '.$this->directionPhrase($account).' · '.$this->counterparty_name.' · account ending '.$this->account_last4;
    }

    public function receipt(): string
    {
        $rail = $this->rail->article().' '.$this->rail->label();
        $amount = number_format((float) $this->amount, 2, '.', ',');
        $account = DollarAccount::tryFrom((string) $this->bucket)?->label() ?? (string) $this->bucket;

        if ($this->direction === PaymentDirection::Receive) {
            return 'Noted '.$rail.' receive of '.$amount.' USD for '.$account.' at '.PartnerBank::NAME.'. The book was not credited. No bank was contacted.';
        }

        if ($this->status === PaymentStatus::Pending) {
            return 'That '.$this->rail->label().' is waiting for a second person on this entity. The book is unchanged.';
        }

        return 'Prepared '.$rail.' of '.$amount.' USD from '.$account.' for '.PartnerBank::NAME.'. The dollars stay in Partner hold. No bank was contacted.';
    }

    private function directionPhrase(string $account): string
    {
        return $this->direction === PaymentDirection::Receive
            ? 'toward '.$account
            : 'from '.$account;
    }
}
