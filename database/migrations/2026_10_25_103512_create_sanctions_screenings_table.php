<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanctions_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('normalized', 120);
            $table->string('status', 16);
            $table->string('source', 16);
            $table->boolean('matched');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'normalized']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanctions_screenings');
    }
};
