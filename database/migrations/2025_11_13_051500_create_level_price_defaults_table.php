<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('level_price_defaults', function (Blueprint $table) {
            $table->id();
            $table->string('level')->unique(); // dong, bac, vang, bach_kim, kim_cuong
            $table->decimal('price_increase_percent', 5, 2)->default(0); // % tăng giá mặc định (ví dụ: 20.00 = 20%)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tạo LevelPriceDefault cho 4 cấp bậc mặc định (nếu đã có user_levels)
        $defaultLevels = ['dong', 'bac', 'vang', 'bach_kim'];
        
        foreach ($defaultLevels as $levelName) {
            if (DB::table('user_levels')->where('name', $levelName)->exists()) {
                if (!DB::table('level_price_defaults')->where('level', $levelName)->exists()) {
                    DB::table('level_price_defaults')->insert([
                        'level' => $levelName,
                        'price_increase_percent' => 0,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('level_price_defaults');
    }
};

