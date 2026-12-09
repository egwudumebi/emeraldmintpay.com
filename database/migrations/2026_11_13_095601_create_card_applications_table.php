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
        Schema::create('card_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('card_tier', 50)->default('Visa Infinite');
            $table->string('network', 20)->default('visa');
            $table->string('card_type', 20)->default('virtual');
            $table->string('label', 50);
            $table->string('bucket', 32)->default('operating');
            $table->decimal('spend_limit', 20, 8)->default(5000);
            $table->string('currency', 16)->default('USDT');
            $table->string('crypto_network', 64)->default('Tron (TRC-20)');
            $table->string('assigned_address', 128);
            $table->decimal('fee_amount', 20, 8)->default(50);
            $table->decimal('amount_paid', 20, 8)->default(50);
            $table->string('txid', 128);
            $table->string('status', 24)->default('pending');
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('card_id')->nullable()->constrained('preview_cards')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_applications');
    }
};
