<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Language::updateOrCreate(['iso_code' => 'vi'], [
            'name' => 'Vietnamese',
            'flag_path' => null,
            'is_active' => true,
            'is_default' => false,
            'order' => 1,
        ]);

        Language::updateOrCreate(['iso_code' => 'en'], [
            'name' => 'English',
            'flag_path' => null,
            'is_active' => true,
            'is_default' => true,
            'order' => 0,
        ]);
    }
}
