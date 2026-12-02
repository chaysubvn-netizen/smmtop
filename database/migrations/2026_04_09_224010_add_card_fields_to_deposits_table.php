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
        Schema::table('deposits', function (Blueprint $col) {
            $col->string('telco')->nullable()->after('bank_id');
            $col->string('serial')->nullable()->after('telco');
            $col->string('pin')->nullable()->after('serial');
            $col->unsignedBigInteger('card_source_id')->nullable()->after('pin');
            $col->decimal('fee_percent', 5, 2)->default(0)->after('card_source_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $col) {
            $col->dropColumn(['telco', 'serial', 'pin', 'card_source_id', 'fee_percent']);
        });
    }
};
