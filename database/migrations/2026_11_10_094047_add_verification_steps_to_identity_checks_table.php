<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->string('document_type', 50)->nullable()->after('country');
            $table->string('document_number', 50)->nullable()->after('document_type');
            $table->string('issuing_country', 80)->nullable()->after('document_number');
            $table->string('address_line', 160)->nullable()->after('issuing_country');
            $table->string('city', 80)->nullable()->after('address_line');
            $table->string('postal_code', 30)->nullable()->after('city');
            $table->boolean('liveness_verified')->default(false)->after('owners');
            $table->string('liveness_reference', 80)->nullable()->after('liveness_verified');
            $table->timestamp('liveness_verified_at')->nullable()->after('liveness_reference');
        });
    }

    public function down(): void
    {
        Schema::table('identity_checks', function (Blueprint $table) {
            $table->dropColumn([
                'document_type',
                'document_number',
                'issuing_country',
                'address_line',
                'city',
                'postal_code',
                'liveness_verified',
                'liveness_reference',
                'liveness_verified_at',
            ]);
        });
    }
};
