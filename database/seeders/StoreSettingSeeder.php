<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['group' => 'general', 'key' => 'store_name', 'value' => 'Maison', 'type' => 'string'],
            ['group' => 'general', 'key' => 'store_email', 'value' => 'hello@example.com', 'type' => 'string'],
            ['group' => 'general', 'key' => 'store_phone', 'value' => '', 'type' => 'string'],
            ['group' => 'general', 'key' => 'store_country', 'value' => 'GH', 'type' => 'string'],
            ['group' => 'currency', 'key' => 'default_currency', 'value' => 'GHS', 'type' => 'string'],
            ['group' => 'checkout', 'key' => 'guest_checkout_enabled', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'inventory', 'key' => 'default_low_stock_threshold', 'value' => '5', 'type' => 'integer'],
            ['group' => 'shipping', 'key' => 'free_shipping_threshold', 'value' => '500.00', 'type' => 'decimal'],
        ];

        foreach ($settings as $setting) {
            StoreSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
