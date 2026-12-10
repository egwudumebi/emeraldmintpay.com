<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->string('selfie_path')->nullable()->after('document_path');
            $table->timestamp('selfie_captured_at')->nullable()->after('selfie_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->dropColumn(['selfie_path', 'selfie_captured_at']);
        });
    }
};
