<?php

namespace App\Models;

use App\IdentityStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'reviewer_id',
    'status',
    'legal_name',
    'country',
    'document_type',
    'document_number',
    'issuing_country',
    'address_line',
    'city',
    'postal_code',
    'date_of_birth',
    'registration_number',
    'owners',
    'liveness_verified',
    'liveness_reference',
    'liveness_verified_at',
    'staff_note',
    'reviewed_at',
])]
class IdentityCheck extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => IdentityStatus::class,
            'date_of_birth' => 'date',
            'owners' => 'array',
            'liveness_verified' => 'boolean',
            'liveness_verified_at' => 'datetime',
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
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * @param  Builder<IdentityCheck>  $query
     * @return Builder<IdentityCheck>
     */
    #[Scope]
    protected function submitted(Builder $query): Builder
    {
        return $query->where('status', IdentityStatus::Submitted);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [
            IdentityStatus::Draft,
            IdentityStatus::NeedsInformation,
            IdentityStatus::Declined,
        ], true);
    }
}
