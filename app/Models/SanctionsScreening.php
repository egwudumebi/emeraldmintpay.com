<?php

namespace App\Models;

use App\ScreeningSource;
use App\ScreeningStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'normalized', 'status', 'source', 'matched', 'decided_at'])]
class SanctionsScreening extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ScreeningStatus::class,
            'source' => ScreeningSource::class,
            'matched' => 'boolean',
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
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @param  Builder<SanctionsScreening>  $query
     * @return Builder<SanctionsScreening>
     */
    #[Scope]
    protected function held(Builder $query): Builder
    {
        return $query->where('status', ScreeningStatus::Held);
    }

    public function refusal(): ?string
    {
        return match ($this->status) {
            ScreeningStatus::Clear => null,
            ScreeningStatus::Held => 'That name is held on the sanctions screening list. Staff must clear it before use.',
            ScreeningStatus::Blocked => 'Staff blocked that name on the sanctions screening list.',
        };
    }

    public function summary(): string
    {
        return match ($this->status) {
            ScreeningStatus::Clear => $this->name.' is clear on the sanctions list.',
            ScreeningStatus::Held => $this->name.' is held on the sanctions list. Staff must clear it before use.',
            ScreeningStatus::Blocked => 'Staff blocked '.$this->name.' on the sanctions list.',
        };
    }
}
