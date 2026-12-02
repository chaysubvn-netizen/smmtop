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
        Schema::create('telegram_templates', function (Blueprint $table) {
            $table->id();
            $table->string('type')->unique(); // order_manual, order_api, deposit, action, affiliate_withdraw, ticket_new, ticket_user_reply, child_panel_request, child_panel_renew, child_panel_expired, user_login, user_order
            $table->text('template')->nullable(); // Template message với biến {variable}
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            
            $table->index('type');
            $table->index('enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_templates');
    }
};
