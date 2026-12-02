<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('product_orders') && !Schema::hasColumn('product_orders', 'delivery_note')) {
            Schema::table('product_orders', function (Blueprint $table) {
                $table->text('delivery_note')->nullable()->after('contact_info');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('product_orders') && Schema::hasColumn('product_orders', 'delivery_note')) {
            Schema::table('product_orders', function (Blueprint $table) {
                $table->dropColumn('delivery_note');
            });
        }
    }
};

