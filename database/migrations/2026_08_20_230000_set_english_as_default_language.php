<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('languages')) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('languages')->update(['is_default' => false]);
            DB::table('languages')->updateOrInsert(
                ['iso_code' => 'en'],
                [
                    'name' => 'English',
                    'flag_path' => null,
                    'is_active' => true,
                    'is_default' => true,
                    'order' => 0,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('languages')) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('languages')->update(['is_default' => false]);
            DB::table('languages')->where('iso_code', 'vi')->update([
                'is_active' => true,
                'is_default' => true,
                'updated_at' => now(),
            ]);
        });
    }
};
