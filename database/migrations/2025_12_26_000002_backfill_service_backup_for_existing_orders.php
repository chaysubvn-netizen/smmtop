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
        // Backfill service_name and service_api_id for existing orders
        // Only update orders where service_name is null and service still exists
        // This will backup info for orders that were created before the backup feature
        DB::statement("
            UPDATE orders 
            INNER JOIN services ON orders.service_id = services.id 
            SET orders.service_name = services.name,
                orders.service_api_id = services.service_id
            WHERE (orders.service_name IS NULL OR orders.service_api_id IS NULL)
            AND orders.service_id IS NOT NULL
        ");
        
        // Note: Orders with deleted services (service_id exists but service doesn't exist)
        // will be handled by the Order model's boot() method when they are loaded
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Clear backup data (optional - you may want to keep it)
        DB::statement("
            UPDATE orders 
            SET service_name = NULL,
                service_api_id = NULL
        ");
    }
};

