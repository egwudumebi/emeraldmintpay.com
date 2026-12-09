<?php

namespace App\Models;

use App\DollarAccount;
use App\Services\PreviewLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'reversal_of_id', 'kind', 'from_currency', 'from_bucket', 'to_currency', 'to_bucket', 'from_amount', 'to_amount'])]
class LedgerEntry extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<LedgerEntry, $this>
     */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    /**
     * @return HasOne<LedgerEntry, $this>
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    /**
     * @param  Builder<LedgerEntry>  $query
     * @return Builder<LedgerEntry>
     */
    #[Scope]
    protected function matching(Builder $query, string $term): Builder
    {
        $needle = Str::lower(trim($term));

        if ($needle === '') {
            return $query;
        }

        $like = '%'.addcslashes($needle, '%_\\').'%';
        $amount = str_replace(',', '', $needle);

        return $query->where(function (Builder $inner) use ($like, $amount): void {
            $inner->whereRaw('LOWER(kind) LIKE ?', [$like])
                ->orWhereRaw('LOWER(from_currency) LIKE ?', [$like])
                ->orWhereRaw('LOWER(to_currency) LIKE ?', [$like])
                ->orWhereRaw('LOWER(from_bucket) LIKE ?', [$like])
                ->orWhereRaw('LOWER(to_bucket) LIKE ?', [$like]);

            if (is_numeric($amount)) {
                $inner->orWhereRaw('CAST(from_amount AS REAL) = ?', [(float) $amount])
                    ->orWhereRaw('CAST(to_amount AS REAL) = ?', [(float) $amount]);
            }
        });
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'transfer' => 'Transfer',
            'correction' => 'Correction',
            'payment' => 'Payment',
            'settlement' => 'Settlement',
            'yield' => 'Yield',
            'card' => 'Card',
            default => 'Conversion',
        };
    }

    public function summary(): string
    {
        $decimals = PreviewLedger::decimals();
        $fromPlaces = $decimals[$this->from_currency] ?? 2;
        $toPlaces = $decimals[$this->to_currency] ?? 2;

        if ($this->kind === 'yield') {
            return sprintf(
                '%s %s preview yield',
                number_format((float) $this->to_amount, $toPlaces, '.', ','),
                $this->to_currency,
            );
        }

        if ($this->from_currency === $this->to_currency) {
            $from = $this->bucketLabel((string) $this->from_bucket);
            $to = $this->bucketLabel((string) $this->to_bucket);

            return sprintf(
                '%s %s from %s to %s',
                number_format((float) $this->from_amount, $fromPlaces, '.', ','),
                $this->from_currency,
                $from,
                $to,
            );
        }

        return sprintf(
            '%s %s to %s %s',
            number_format((float) $this->from_amount, $fromPlaces, '.', ','),
            $this->from_currency,
            number_format((float) $this->to_amount, $toPlaces, '.', ','),
            $this->to_currency,
        );
    }

    private function bucketLabel(string $bucket): string
    {
        if ($bucket === PreviewLedger::PARTNER) {
            return 'Partner hold';
        }

        if ($bucket === PreviewLedger::CARD) {
            return 'Card spend';
        }

        return DollarAccount::tryFrom($bucket)?->label() ?? $bucket;
    }
}
