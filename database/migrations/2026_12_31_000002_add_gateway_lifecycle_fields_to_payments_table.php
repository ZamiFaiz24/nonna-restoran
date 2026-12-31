<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_charge_token', 36)->nullable()->after('gateway_qr_url');
            $table->timestamp('gateway_charge_lease_until')->nullable()->after('gateway_charge_token');
            $table->timestamp('overpayment_detected_at')->nullable()->after('gateway_charge_lease_until');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'gateway_charge_token',
                'gateway_charge_lease_until',
                'overpayment_detected_at',
            ]);
        });
    }
};
