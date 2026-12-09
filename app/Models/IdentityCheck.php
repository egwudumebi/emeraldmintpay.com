<?php

namespace App\Models;

use App\IdentityStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Hidden(['document_path'])]
#[Fillable([
    'user_id',
    'reviewer_id',
    'status',
    'legal_name',
    'country',
    'nationality',
    'document_type',
    'document_number',
    'issuing_country',
    'document_expires_at',
    'document_path',
    'address_line',
    'address_line_2',
    'city',
    'state',
    'postal_code',
    'occupation',
    'date_of_birth',
    'registration_number',
    'business_structure',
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
            'document_expires_at' => 'date',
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
