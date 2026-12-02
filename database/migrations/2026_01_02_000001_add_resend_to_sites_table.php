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
        Schema::table('sites', function (Blueprint $table) {
            $table->boolean('resend_enabled')->default(false)->after('smtp_from_name');
            $table->string('resend_api_key')->nullable()->after('resend_enabled');
            $table->string('resend_webhook_secret')->nullable()->after('resend_api_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['resend_enabled', 'resend_api_key', 'resend_webhook_secret']);
        });
    }
};

