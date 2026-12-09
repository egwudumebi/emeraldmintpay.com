<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_applications', function (Blueprint $table): void {
            $table->string('payment_method', 20)->default('crypto')->after('spend_limit');
        });
    }

    public function down(): void
    {
        Schema::table('card_applications', function (Blueprint $table): void {
            $table->dropColumn('payment_method');
        });
    }
};
