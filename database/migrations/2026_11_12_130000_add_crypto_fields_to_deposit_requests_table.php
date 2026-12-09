<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->string('currency', 8)->default('USD')->after('bucket');
            $table->string('network', 32)->nullable()->after('currency');
            $table->string('assigned_address', 128)->nullable()->after('network');
            $table->string('txid', 128)->nullable()->after('assigned_address');
            $table->decimal('fee_amount', 18, 8)->default(0)->after('amount');
            $table->string('admin_note', 255)->nullable()->after('card_last4');
            $table->foreignId('reviewer_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewer_id');
        });
    }

    public function down(): void
    {
        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->dropForeign(['reviewer_id']);
            $table->dropColumn([
                'currency',
                'network',
                'assigned_address',
                'txid',
                'fee_amount',
                'admin_note',
                'reviewer_id',
                'reviewed_at',
            ]);
        });
    }
};
