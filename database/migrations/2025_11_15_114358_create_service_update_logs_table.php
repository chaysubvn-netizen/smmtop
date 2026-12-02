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
        Schema::create('service_update_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('cascade');
            $table->foreignId('service_id')->nullable()->constrained('services')->onDelete('cascade');
            $table->string('action'); // 'added', 'updated', 'deleted'
            $table->json('old_data')->nullable(); // {rate, min, max, name, ...}
            $table->json('new_data')->nullable(); // {rate, min, max, name, ...}
            $table->timestamps();
            
            $table->index(['provider_id', 'created_at']);
            $table->index(['category_id', 'created_at']);
            $table->index(['service_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_update_logs');
    }
};
