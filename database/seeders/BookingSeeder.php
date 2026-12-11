<?php

namespace Database\Seeders;

use App\Models\Booking;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        // Booking pending
        Booking::factory()->pending()->create([
            'code' => 'BK-261210-001',
            'name' => 'Dinda',
            'phone' => '081234567890',
            'booking_date' => '2026-12-15',
            'booking_time' => '19:00',
            'guests' => 4,
            'notes' => 'Untuk ulang tahun',
        ]);

        // Booking confirmed
        Booking::factory()->confirmed()->create([
            'code' => 'BK-261210-002',
            'name' => 'Raka',
            'phone' => '081298765432',
            'booking_date' => '2026-12-16',
            'booking_time' => '12:00',
            'guests' => 2,
            'table_id' => 1,
            'notes' => 'Makan siang keluarga',
        ]);

        // Booking cancelled
        Booking::factory()->cancelled()->create([
            'code' => 'BK-261210-003',
            'name' => 'Sari',
            'phone' => '081211223344',
            'booking_date' => '2026-12-17',
            'booking_time' => '19:30',
            'guests' => 6,
            'cancel_reason' => 'Dirubah tanggal',
        ]);

        // Booking acak tambahan
        Booking::factory()->count(5)->create();
    }
}
