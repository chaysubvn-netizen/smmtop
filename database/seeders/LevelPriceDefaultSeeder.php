<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LevelPriceDefault;
use App\Models\UserLevel;
use Illuminate\Support\Facades\DB;

class LevelPriceDefaultSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $levels = UserLevel::getActiveLevels();

        foreach ($levels as $level) {
            LevelPriceDefault::firstOrCreate(
                ['level' => $level->name],
                [
                    'price_increase_percent' => 0,
                    'is_active' => true,
                ]
            );
        }
    }
}
