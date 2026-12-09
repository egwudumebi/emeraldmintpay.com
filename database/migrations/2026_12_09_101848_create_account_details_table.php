<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 40);
            $table->string('status', 20)->default('pending');
            $table->string('provider_reference', 120)->nullable();
            $table->string('account_holder_name', 160);
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_address', 255)->nullable();
            $table->text('account_number')->nullable();
            $table->string('account_number_last4', 4)->nullable();
            $table->string('ach_routing_number', 9)->nullable();
            $table->string('wire_routing_number', 9)->nullable();
            $table->string('swift_code', 11)->nullable();
            $table->string('account_type', 20)->default('checking');
            $table->string('currency', 3)->default('USD');
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_details');
    }
};
