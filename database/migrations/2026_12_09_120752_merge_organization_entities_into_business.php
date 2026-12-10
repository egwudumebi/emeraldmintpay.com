<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fold the retired treasury, family office and institutional account types into Business.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereIn('entity', ['treasury', 'family-office', 'institutional'])
            ->update(['entity' => 'business']);
    }

    /**
     * The original organization type is not recorded, so the merge cannot be undone.
     */
    public function down(): void
    {
        //
    }
};
