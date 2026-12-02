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
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('key'); // Translation key (e.g., 'welcome.title', 'menu.dashboard')
            $table->string('locale', 10); // Language ISO code (e.g., 'vi', 'en', 'zh')
            $table->text('value'); // Translated text
            $table->string('group')->nullable(); // Group name (e.g., 'common', 'menu', 'errors')
            $table->timestamps();

            // Indexes for better performance
            $table->index(['locale', 'key']);
            $table->index('group');
            $table->unique(['key', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
