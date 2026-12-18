<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_table_id')
                ->constrained('restaurant_tables')
                ->cascadeOnDelete();
            $table->string('status')->default('open'); // open, closed
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['restaurant_table_id', 'status']);
            $table->index('closed_at');
        });

        // Satu meja hanya boleh memiliki satu sesi aktif.
        // Partial index ini didukung PostgreSQL dan SQLite. Untuk MySQL,
        // pengecekan tetap dilakukan di service dengan lock transaksi.
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement(
                'CREATE UNIQUE INDEX table_sessions_active_unique '
                .'ON table_sessions (restaurant_table_id) WHERE closed_at IS NULL'
            );
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS table_sessions_active_unique');
        }

        Schema::dropIfExists('table_sessions');
    }
};
