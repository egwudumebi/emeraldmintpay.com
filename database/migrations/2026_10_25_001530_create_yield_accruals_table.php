<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yield_accruals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ledger_entry_id')->nullable()->unique()->constrained('ledger_entries')->nullOnDelete();
            $table->string('currency', 12);
            $table->string('bucket', 32);
            $table->decimal('balance_basis', 20, 8);
            $table->decimal('annual_rate', 12, 8);
            $table->decimal('amount', 20, 8);
            $table->date('accrued_on');
            $table->timestamps();

            $table->unique(['user_id', 'currency', 'accrued_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yield_accruals');
    }
};
