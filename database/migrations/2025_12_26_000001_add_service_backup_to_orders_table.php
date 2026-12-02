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
        Schema::table('orders', function (Blueprint $table) {
            // Add columns to backup service information
            $table->string('service_name')->nullable()->after('provider_id'); // Tên dịch vụ tại thời điểm order
            $table->integer('service_api_id')->nullable()->after('service_name'); // Service ID từ API (service_id trong services table)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['service_name', 'service_api_id']);
        });
    }
};

