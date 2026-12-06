<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['group' => 'general', 'key' => 'restaurant.name', 'value' => 'Restoran'],
            ['group' => 'general', 'key' => 'restaurant.address', 'value' => 'Jakarta'],
            ['group' => 'general', 'key' => 'restaurant.phone', 'value' => '021-XXXX-XXXX'],
            ['group' => 'tax', 'key' => 'tax.rate', 'value' => '10'],
            ['group' => 'tax', 'key' => 'service.rate', 'value' => '5'],
            ['group' => 'hours', 'key' => 'hours.open', 'value' => '09:00'],
            ['group' => 'hours', 'key' => 'hours.close', 'value' => '21:00'],
        ];

        foreach ($settings as $data) {
            Setting::create($data);
        }
    }
}
