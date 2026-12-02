<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('service_update_logs', function (Blueprint $table) {
            $table->string('log_type')->default('service')->after('site_id')->index();
            $table->unsignedBigInteger('provider_id')->nullable()->change();
            $table->unsignedBigInteger('product_category_id')->nullable()->after('service_id')->index();
            $table->unsignedBigInteger('product_id')->nullable()->after('product_category_id')->index();

            // Add foreign keys if needed, but since they are cross-site synced, maybe just indexes are enough.
            // But let's add them for data integrity on the current site.
            $table->foreign('product_category_id')->references('id')->on('product_categories')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_update_logs', function (Blueprint $table) {
            $table->dropForeign(['product_category_id']);
            $table->dropForeign(['product_id']);
            $table->dropColumn(['log_type', 'product_category_id', 'product_id']);
            $table->unsignedBigInteger('provider_id')->nullable(false)->change();
        });
    }
};
