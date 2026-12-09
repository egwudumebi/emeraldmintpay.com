<?php

namespace App\Models;

use App\DollarAccount;
use App\PartnerBank;
use App\Services\PreviewLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'currency', 'bucket', 'amount'])]
class Holding extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formattedAmount(): string
    {
        $places = PreviewLedger::decimals()[$this->currency] ?? 2;

        return number_format((float) $this->amount, $places, '.', ',');
    }

    public function accountName(): string
    {
        if ($this->bucket === PreviewLedger::PARTNER) {
            return 'Partner hold';
        }

        if ($this->bucket === PreviewLedger::CARD) {
            return 'Card spend';
        }

        return DollarAccount::tryFrom((string) $this->bucket)?->label() ?? $this->currency;
    }

    public function accountHint(): string
    {
        if ($this->bucket === PreviewLedger::PARTNER) {
            return 'Prepared for '.PartnerBank::NAME.'. Not transmitted.';
        }

        if ($this->bucket === PreviewLedger::CARD) {
            return 'Posted purchases. Not sent to a card network.';
        }

        return DollarAccount::tryFrom((string) $this->bucket)?->hint() ?? '';
    }
}
