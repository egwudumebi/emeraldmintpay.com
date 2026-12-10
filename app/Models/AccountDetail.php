<?php

namespace App\Models;

use App\AccountDetailStatus;
use Database\Factories\AccountDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'provider',
    'status',
    'provider_reference',
    'account_holder_name',
    'bank_name',
    'bank_address',
    'account_number',
    'account_number_last4',
    'ach_routing_number',
    'wire_routing_number',
    'swift_code',
    'account_type',
    'currency',
    'requested_at',
    'issued_at',
])]
#[Hidden(['account_number'])]
class AccountDetail extends Model
{
    /** @use HasFactory<AccountDetailFactory> */
    use HasFactory;

    public const SANDBOX = 'sandbox';

    public const IN_HOUSE = 'in_house';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AccountDetailStatus::class,
            'account_number' => 'encrypted',
            'requested_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === AccountDetailStatus::Active;
    }

    /**
     * Sandbox details are generated for development only and cannot receive money.
     */
    public function isSandbox(): bool
    {
        return $this->provider === self::SANDBOX;
    }

    public function maskedAccountNumber(): string
    {
        return $this->account_number_last4 ? '•••• '.$this->account_number_last4 : '—';
    }
}
