<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // VND - Vietnamese Dong (Default)
        Currency::updateOrCreate(
            ['code' => 'VND'],
            [
                'name' => 'Đồng',
                'symbol_left' => '',
                'symbol_right' => '₫',
                'rate_to_vnd' => 1,
                'decimal_places' => 0,
                'thousand_separator' => ',',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        // USD - United States Dollar
        Currency::updateOrCreate(
            ['code' => 'USD'],
            [
                'name' => 'Dollar',
                'symbol_left' => '$',
                'symbol_right' => '',
                'rate_to_vnd' => 26000,
                'decimal_places' => 2,
                'thousand_separator' => ',',
                'is_default' => false,
                'is_active' => true,
            ]
        );
    }
}
