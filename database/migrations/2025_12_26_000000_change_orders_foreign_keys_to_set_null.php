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
            // Drop existing foreign key constraints
            $table->dropForeign(['service_id']);
            $table->dropForeign(['provider_id']);
            
            // Make columns nullable
            $table->unsignedBigInteger('service_id')->nullable()->change();
            $table->unsignedBigInteger('provider_id')->nullable()->change();
            
            // Recreate foreign key constraints with SET NULL on delete
            $table->foreign('service_id')
                ->references('id')
                ->on('services')
                ->onDelete('set null');
                
            $table->foreign('provider_id')
                ->references('id')
                ->on('providers')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Drop foreign key constraints
            $table->dropForeign(['service_id']);
            $table->dropForeign(['provider_id']);
            
            // Make columns not nullable again
            // Note: This may fail if there are existing null values
            $table->unsignedBigInteger('service_id')->nullable(false)->change();
            $table->unsignedBigInteger('provider_id')->nullable(false)->change();
            
            // Recreate original foreign key constraints with CASCADE on delete
            $table->foreign('service_id')
                ->references('id')
                ->on('services')
                ->onDelete('cascade');
                
            $table->foreign('provider_id')
                ->references('id')
                ->on('providers')
                ->onDelete('cascade');
        });
    }
};

