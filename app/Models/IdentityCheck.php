<?php

namespace App\Models;

use App\EmploymentStatus;
use App\IdentityStatus;
use App\MonthlyActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Hidden(['document_path', 'selfie_path', 'tax_id'])]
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
    'selfie_path',
    'selfie_captured_at',
    'address_line',
    'address_line_2',
    'city',
    'state',
    'postal_code',
    'occupation',
    'employment_status',
    'source_of_funds',
    'expected_monthly_activity',
    'tax_id_type',
    'tax_id',
    'tax_certified_at',
    'esign_consented_at',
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
            'employment_status' => EmploymentStatus::class,
            'source_of_funds' => 'array',
            'expected_monthly_activity' => MonthlyActivity::class,
            'tax_id' => 'encrypted',
            'tax_certified_at' => 'datetime',
            'esign_consented_at' => 'datetime',
            'liveness_verified' => 'boolean',
            'liveness_verified_at' => 'datetime',
            'selfie_captured_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The tax ID with all but the last four digits hidden, for staff screens.
     */
    public function maskedTaxId(): ?string
    {
        if (blank($this->tax_id)) {
            return null;
        }

        $tail = substr((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $this->tax_id), -4);

        return $this->tax_id_type === 'foreign' ? '••••'.$tail : '•••-••-'.$tail;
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
