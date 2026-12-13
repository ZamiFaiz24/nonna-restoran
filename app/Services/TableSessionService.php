<?php

namespace App\Services;

use App\Enums\TableSessionStatus;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use RuntimeException;

class TableSessionService
{
    public function activeForTable(RestaurantTable $table): ?TableSession
    {
        return TableSession::query()
            ->where('restaurant_table_id', $table->id)
            ->whereNull('closed_at')
            ->with('bill')
            ->first();
    }

    /**
     * Buka atau ambil sesi aktif meja untuk checkout.
     *
     * Method ini harus dipanggil di dalam transaksi database.
     */
    public function openForOrdering(int $tableId): TableSession
    {
        $table = RestaurantTable::query()
            ->lockForUpdate()
            ->findOrFail($tableId);

        $session = TableSession::query()
            ->where('restaurant_table_id', $table->id)
            ->whereNull('closed_at')
            ->lockForUpdate()
            ->first();

        if ($session === null) {
            $session = TableSession::query()->create([
                'restaurant_table_id' => $table->id,
                'status' => TableSessionStatus::Open->value,
                'opened_at' => now(),
            ]);

            $table->update(['status' => 'occupied']);
        }

        if (! $session->isOpen()) {
            throw new RuntimeException('Sesi meja sudah ditutup. Silakan scan QR meja kembali.');
        }

        if ($session->bill()->whereIn('status', ['requested', 'paid'])->exists()) {
            throw new RuntimeException('Tagihan meja sudah diminta. Pesanan baru tidak dapat ditambahkan.');
        }

        return $session;
    }
}
