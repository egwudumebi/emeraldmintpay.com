<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->string('employment_status')->nullable()->after('occupation');
            $table->json('source_of_funds')->nullable()->after('employment_status');
            $table->string('expected_monthly_activity')->nullable()->after('source_of_funds');
            $table->string('tax_id_type')->nullable()->after('expected_monthly_activity');
            $table->text('tax_id')->nullable()->after('tax_id_type');
            $table->timestamp('tax_certified_at')->nullable()->after('tax_id');
            $table->timestamp('esign_consented_at')->nullable()->after('tax_certified_at');
        });
    }

    public function down(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->dropColumn(['employment_status', 'source_of_funds', 'expected_monthly_activity', 'tax_id_type', 'tax_id', 'tax_certified_at', 'esign_consented_at']);
        });
    }
};
