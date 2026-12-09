<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->foreignId('reversal_of_id')->nullable()->after('user_id')->constrained('ledger_entries')->nullOnDelete();
            $table->unique('reversal_of_id');
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropUnique(['reversal_of_id']);
            $table->dropConstrainedForeignId('reversal_of_id');
        });
    }
};
