<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preview_cards', function (Blueprint $table): void {
            $table->string('card_tier', 50)->default('Visa Commercial Virtual')->after('bucket');
            $table->string('network', 20)->default('visa')->after('card_tier');
            $table->string('card_type', 20)->default('virtual')->after('network');
        });
    }

    public function down(): void
    {
        Schema::table('preview_cards', function (Blueprint $table): void {
            $table->dropColumn(['card_tier', 'network', 'card_type']);
        });
    }
};
