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
        // First, round all existing rates to integers
        DB::statement('UPDATE services SET rate = ROUND(rate)');
        
        // Change column type from decimal to bigInteger
        Schema::table('services', function (Blueprint $table) {
            $table->bigInteger('rate')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->decimal('rate', 15, 2)->change();
        });
    }
};
