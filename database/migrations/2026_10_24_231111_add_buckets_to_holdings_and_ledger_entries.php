<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('holdings', function (Blueprint $table) {
            $table->string('bucket', 32)->default('spot')->after('currency');
            $table->unique(['user_id', 'currency', 'bucket']);
        });

        Schema::table('holdings', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'currency']);
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->string('from_bucket', 32)->nullable()->after('from_currency');
            $table->string('to_bucket', 32)->nullable()->after('to_currency');
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropColumn(['from_bucket', 'to_bucket']);
        });

        Schema::table('holdings', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'currency', 'bucket']);
            $table->dropColumn('bucket');
        });

        Schema::table('holdings', function (Blueprint $table) {
            $table->unique(['user_id', 'currency']);
        });
    }
};
