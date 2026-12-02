<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UserLevel;
use Illuminate\Support\Facades\DB;

class UserLevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default levels - 4 cấp bậc chính cố định
        $levels = [
            [
                'name' => 'dong',
                'display_name' => 'Đồng',
                'order' => 1,
                'min_deposit' => 0,
                'description' => 'Cấp bậc Đồng - Cấp bậc cơ bản',
                'benefits' => null,
                'is_active' => true,
            ],
            [
                'name' => 'bac',
                'display_name' => 'Bạc',
                'order' => 2,
                'description' => 'Cấp bậc Bạc - Nạp từ 100,000 VNĐ',
                'benefits' => null,
                'is_active' => true,
            ],
            [
                'name' => 'vang',
                'display_name' => 'Vàng',
                'order' => 3,
                'description' => 'Cấp bậc Vàng - Nạp từ 500,000 VNĐ',
                'benefits' => null,
                'is_active' => true,
            ],
            [
                'name' => 'bach_kim',
                'display_name' => 'Bạch Kim',
                'order' => 4,
                'description' => 'Cấp bậc Bạch Kim - Nạp từ 2,000,000 VNĐ',
                'benefits' => null,
                'is_active' => true,
            ],
        ];

        foreach ($levels as $level) {
            UserLevel::firstOrCreate(
                ['name' => $level['name']],
                $level
            );
        }
    }
}
