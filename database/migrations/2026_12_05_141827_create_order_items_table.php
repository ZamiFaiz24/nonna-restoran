<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->string('menu_name'); // snapshot
            $table->unsignedInteger('unit_price'); // snapshot
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('subtotal'); // unit_price * quantity
            $table->string('notes')->nullable();
            $table->string('status')->default('pending'); // pending, ready
            $table->timestamps();

            $table->index(['order_id']);
            $table->index(['menu_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
