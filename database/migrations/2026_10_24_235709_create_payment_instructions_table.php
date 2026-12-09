<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_instructions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ledger_entry_id')->nullable()->unique()->constrained('ledger_entries')->nullOnDelete();
            $table->string('rail', 16);
            $table->string('direction', 16);
            $table->string('status', 16);
            $table->string('bucket', 32);
            $table->decimal('amount', 20, 8);
            $table->string('counterparty_name');
            $table->string('bank_name');
            $table->string('routing_number', 9);
            $table->string('account_last4', 4);
            $table->string('account_type', 16)->nullable();
            $table->string('reference', 140)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_instructions');
    }
};
