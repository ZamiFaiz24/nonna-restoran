<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Pembayaran level meja tidak terikat ke satu order.
            $table->foreignId('order_id')->nullable()->change();

            $table->foreignId('bill_id')
                ->nullable()
                ->after('order_id')
                ->constrained('bills')
                ->nullOnDelete();

            $table->unsignedInteger('tendered_amount')->nullable()->after('amount');
            $table->unsignedInteger('change_amount')->nullable()->after('tendered_amount');

            $table->index('bill_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['bill_id']);
            $table->dropIndex(['bill_id']);
            $table->dropColumn(['bill_id', 'tendered_amount', 'change_amount']);
        });
    }
};
