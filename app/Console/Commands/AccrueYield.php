<?php

namespace App\Console\Commands;

use App\Exceptions\ApprovalClosed;
use App\Exceptions\BookFrozen;
use App\Exceptions\InsufficientHolding;
use App\Models\User;
use App\Services\BookAlerts;
use App\Services\PreviewLedger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('yield:accrue')]
#[Description('Post one day of preview yield for books that have left the sample preview')]
class AccrueYield extends Command
{
    public function handle(PreviewLedger $ledger, BookAlerts $alerts): int
    {
        $books = 0;

        User::query()
            ->whereNotNull('live_cleared_at')
            ->whereNull('frozen_at')
            ->orderBy('id')
            ->each(function (User $user) use ($ledger, $alerts, &$books): void {
                try {
                    $entries = $ledger->accrueYield($user, now());
                } catch (ApprovalClosed|BookFrozen|InsufficientHolding) {
                    return;
                }

                $alerts->yieldPosted($user, $entries);
                $books++;
            });

        $this->info('Posted preview yield for '.$books.' books.');

        return self::SUCCESS;
    }
}
