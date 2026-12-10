<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Accounts that staff had fully approved used to wait for the customer to press
     * "Activate live account". Approval now opens the account, so open those too.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('live_cleared_at')
            ->whereNull('frozen_at')
            ->whereExists(fn ($query) => $query->from('account_applications')
                ->whereColumn('account_applications.user_id', 'users.id')
                ->where('account_applications.status', 'approved'))
            ->whereExists(fn ($query) => $query->from('identity_checks')
                ->whereColumn('identity_checks.user_id', 'users.id')
                ->where('identity_checks.status', 'accepted'))
            ->update(['live_cleared_at' => now()]);
    }

    public function down(): void
    {
        //
    }
};
