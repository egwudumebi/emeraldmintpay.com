<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'label', 'account_name', 'account_last4', 'bank_name', 'currency'])]
class Beneficiary extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function summary(): string
    {
        return $this->account_name.' · ****'.$this->account_last4.' · '.$this->bank_name;
    }
}
