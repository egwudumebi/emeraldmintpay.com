<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\ApplicationStatus;
use App\CorporateEntity;
use App\Exceptions\BookFrozen;
use App\IdentityStatus;
use App\LegalPack;
use App\Mail\VerifyEmailMail;
use App\StaffLane;
use App\StaffRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

#[Fillable(['name', 'first_name', 'middle_name', 'last_name', 'email', 'phone', 'password', 'entity'])]
#[Hidden(['password', 'remember_token', 'login_pin', 'transfer_pin'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'login_pin' => 'hashed',
            'transfer_pin' => 'hashed',
            'entity' => CorporateEntity::class,
            'staff' => 'boolean',
            'staff_role' => StaffRole::class,
            'frozen_at' => 'datetime',
            'live_cleared_at' => 'datetime',
        ];
    }

    /**
     * Legal name built from the registered name parts, falling back to the display name.
     */
    public function fullName(): string
    {
        $parts = array_filter([$this->first_name, $this->middle_name, $this->last_name], 'filled');

        return $parts === [] ? (string) $this->name : implode(' ', $parts);
    }

    public function isFrozen(): bool
    {
        return $this->frozen_at !== null;
    }

    public function hasTransferPin(): bool
    {
        return filled($this->getRawOriginal('transfer_pin'));
    }

    public function verifyTransferPin(?string $pin): bool
    {
        if (! $this->hasTransferPin()) {
            return true;
        }

        if ($pin === null || $pin === '') {
            return false;
        }

        return Hash::check($pin, (string) $this->getRawOriginal('transfer_pin'));
    }

    public function sendEmailVerificationNotification(): void
    {
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $this->getKey(),
                'hash' => sha1($this->getEmailForVerification()),
            ],
        );

        Mail::to($this->email)->send(new VerifyEmailMail($this, $verificationUrl));
    }

    public function allows(StaffLane $lane): bool
    {
        if (! $this->staff) {
            return false;
        }

        return match ($this->staff_role) {
            StaffRole::Admin => true,
            StaffRole::Reviewer => $lane === StaffLane::Review,
            StaffRole::Operator => $lane === StaffLane::Operate,
            default => false,
        };
    }

    public function ensureOpen(): void
    {
        if ($this->isFrozen()) {
            throw new BookFrozen('This account is frozen.');
        }
    }

    public function hasLeftSampleBook(): bool
    {
        return $this->live_cleared_at !== null;
    }

    /**
     * Opens the account for live operations as soon as staff have approved the
     * application and accepted the identity check. Returns true when this call opened it.
     */
    public function activateIfCleared(): bool
    {
        if ($this->hasLeftSampleBook() || $this->sampleGate() !== null) {
            return false;
        }

        $this->forceFill(['live_cleared_at' => now()])->save();

        return true;
    }

    public function hasAcceptedCurrentTerms(): bool
    {
        return $this->termsAcceptances()->where('version', LegalPack::VERSION)->exists();
    }

    public function acceptCurrentTerms(): TermsAcceptance
    {
        return $this->termsAcceptances()->firstOrCreate(
            ['version' => LegalPack::VERSION],
            ['accepted_at' => now()],
        );
    }

    public function sampleGate(): ?string
    {
        if ($this->hasLeftSampleBook()) {
            return null;
        }

        if ($this->isFrozen()) {
            return 'This account is frozen.';
        }

        if ($this->accountApplication()->first()?->status !== ApplicationStatus::Approved) {
            return 'Your account opens once staff approve your account application.';
        }

        if ($this->identityCheck()->first()?->status !== IdentityStatus::Accepted) {
            return 'Your account opens once staff verify your identity.';
        }

        return null;
    }

    /**
     * @return HasMany<Holding, $this>
     */
    public function holdings(): HasMany
    {
        return $this->hasMany(Holding::class);
    }

    /**
     * @return HasMany<LedgerEntry, $this>
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /**
     * @return HasMany<TransferApproval, $this>
     */
    public function transferApprovals(): HasMany
    {
        return $this->hasMany(TransferApproval::class);
    }

    /**
     * @return HasOne<AccountApplication, $this>
     */
    public function accountApplication(): HasOne
    {
        return $this->hasOne(AccountApplication::class);
    }

    /**
     * @return HasOne<AccountDetail, $this>
     */
    public function accountDetail(): HasOne
    {
        return $this->hasOne(AccountDetail::class);
    }

    /**
     * @return HasOne<IdentityCheck, $this>
     */
    public function identityCheck(): HasOne
    {
        return $this->hasOne(IdentityCheck::class);
    }

    /**
     * @return HasMany<PaymentInstruction, $this>
     */
    public function paymentInstructions(): HasMany
    {
        return $this->hasMany(PaymentInstruction::class);
    }

    /**
     * @return HasMany<CustodyQuote, $this>
     */
    public function custodyQuotes(): HasMany
    {
        return $this->hasMany(CustodyQuote::class);
    }

    /**
     * @return HasMany<YieldAccrual, $this>
     */
    public function yieldAccruals(): HasMany
    {
        return $this->hasMany(YieldAccrual::class);
    }

    /**
     * @return HasMany<PreviewCard, $this>
     */
    public function previewCards(): HasMany
    {
        return $this->hasMany(PreviewCard::class);
    }

    /**
     * @return HasMany<CardApplication, $this>
     */
    public function cardApplications(): HasMany
    {
        return $this->hasMany(CardApplication::class);
    }

    /**
     * @return HasMany<CardPurchase, $this>
     */
    public function cardPurchases(): HasMany
    {
        return $this->hasMany(CardPurchase::class);
    }

    /**
     * @return HasMany<SanctionsScreening, $this>
     */
    public function sanctionsScreenings(): HasMany
    {
        return $this->hasMany(SanctionsScreening::class);
    }

    /**
     * @return HasMany<TermsAcceptance, $this>
     */
    public function termsAcceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    /**
     * @return HasMany<DepositRequest, $this>
     */
    public function depositRequests(): HasMany
    {
        return $this->hasMany(DepositRequest::class);
    }

    /**
     * @return HasMany<Beneficiary, $this>
     */
    public function beneficiaries(): HasMany
    {
        return $this->hasMany(Beneficiary::class);
    }

    /**
     * @return HasMany<SupportTicket, $this>
     */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }
}
