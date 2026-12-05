<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // contoh: "01", "05"
            $table->string('name')->nullable(); // contoh: "Teras 1"
            $table->unsignedTinyInteger('capacity')->default(4);
            $table->uuid('qr_token')->unique();
            $table->string('status')->default('available'); // available, occupied, reserved
            $table->timestamps();

            $table->index(['number']);
            $table->index(['qr_token']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
