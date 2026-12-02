<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->boolean('paypal_enabled')->default(false);
            $table->string('paypal_client_id')->nullable();
            $table->text('paypal_client_secret')->nullable();
            $table->string('paypal_mode', 10)->default('sandbox');
            $table->unsignedInteger('paypal_usd_vnd_rate')->default(25000);
            $table->decimal('paypal_min_usd', 12, 2)->default(50);
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn([
                'paypal_enabled',
                'paypal_client_id',
                'paypal_client_secret',
                'paypal_mode',
                'paypal_usd_vnd_rate',
                'paypal_min_usd',
            ]);
        });
    }
};
