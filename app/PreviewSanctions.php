<?php

namespace App;

use App\Models\SanctionsScreening;
use App\Models\User;

class PreviewSanctions
{
    /**
     * Fictional names on this desk. This is not a government list.
     *
     * @var list<string>
     */
    public const NAMES = [
        'Held Sample Trading',
        'Blocked Preview Office',
    ];

    public static function normalize(string $name): string
    {
        $folded = mb_strtolower(trim($name));
        $folded = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $folded) ?? $folded;
        $folded = preg_replace('/\s+/u', ' ', $folded) ?? $folded;

        return trim($folded);
    }

    public static function matches(string $name): bool
    {
        $normalized = self::normalize($name);

        foreach (self::NAMES as $listed) {
            if (self::normalize($listed) === $normalized) {
                return true;
            }
        }

        return false;
    }

    public static function notice(): string
    {
        return 'Names are checked against a preview list on this desk. A match is held for staff. The list is not a government list, and no screening service is contacted.';
    }

    public function screen(User $user, string $name, ScreeningSource $source): SanctionsScreening
    {
        $normalized = self::normalize($name);
        $matched = self::matches($normalized);

        return $user->sanctionsScreenings()->firstOrCreate(
            ['normalized' => $normalized],
            [
                'name' => trim($name),
                'status' => $matched ? ScreeningStatus::Held : ScreeningStatus::Clear,
                'source' => $source,
                'matched' => $matched,
                'decided_at' => $matched ? null : now(),
            ],
        );
    }
}
