<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->string('nationality', 80)->nullable()->after('country');
            $table->date('document_expires_at')->nullable()->after('issuing_country');
            $table->string('document_path')->nullable()->after('document_expires_at');
            $table->string('address_line_2', 160)->nullable()->after('address_line');
            $table->string('state', 80)->nullable()->after('city');
            $table->string('occupation', 120)->nullable()->after('postal_code');
        });
    }

    public function down(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->dropColumn([
                'nationality',
                'document_expires_at',
                'document_path',
                'address_line_2',
                'state',
                'occupation',
            ]);
        });
    }
};
