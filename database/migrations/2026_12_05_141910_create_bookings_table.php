<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // BK-YYMMDD-XXX
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->date('booking_date');
            $table->time('booking_time');
            $table->unsignedTinyInteger('guests')->default(2); // 1-20
            $table->foreignId('table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $table->string('status')->default('pending'); // pending, confirmed, cancelled, completed, no_show
            $table->text('notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['code']);
            $table->index(['booking_date', 'status']);
            $table->index(['phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
