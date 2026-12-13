<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_session_id')
                ->unique()
                ->constrained('table_sessions')
                ->cascadeOnDelete();
            $table->uuid('access_token')->unique();
            $table->string('status')->default('requested'); // requested, paid, void
            $table->unsignedInteger('subtotal')->default(0);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->decimal('service_rate', 5, 4)->default(0);
            $table->unsignedInteger('tax')->default(0);
            $table->unsignedInteger('service')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'requested_at']);
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
