<?php

namespace App\Models;

use App\ApprovalStatus;
use App\DollarAccount;
use Database\Factories\TransferApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'approver_id', 'from_bucket', 'to_bucket', 'amount', 'status', 'decided_at'])]
class TransferApproval extends Model
{
    /** @use HasFactory<TransferApprovalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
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
     * @param  Builder<TransferApproval>  $query
     * @return Builder<TransferApproval>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', ApprovalStatus::Pending);
    }

    public function summary(): string
    {
        $from = DollarAccount::tryFrom((string) $this->from_bucket)?->label() ?? (string) $this->from_bucket;
        $to = DollarAccount::tryFrom((string) $this->to_bucket)?->label() ?? (string) $this->to_bucket;

        return sprintf(
            '%s USD from %s to %s',
            number_format((float) $this->amount, 2, '.', ','),
            $from,
            $to,
        );
    }
}
