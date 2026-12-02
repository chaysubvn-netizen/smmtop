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
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 50)->unique()->nullable()->after('username');
            $table->foreignId('referred_by_id')->nullable()->after('referral_code')->constrained('users')->onDelete('set null');
            $table->integer('affiliate_balance')->default(0)->after('total_deposit');
            $table->integer('total_affiliate_earned')->default(0)->after('affiliate_balance');
            $table->integer('total_affiliate_withdrawn')->default(0)->after('total_affiliate_earned');
            $table->integer('affiliate_clicks')->default(0)->after('total_affiliate_withdrawn');
            
            $table->index('referral_code');
            $table->index('referred_by_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referred_by_id']);
            $table->dropIndex(['referral_code']);
            $table->dropIndex(['referred_by_id']);
            $table->dropColumn([
                'referral_code',
                'referred_by_id',
                'affiliate_balance',
                'total_affiliate_earned',
                'total_affiliate_withdrawn',
                'affiliate_clicks',
            ]);
        });
    }
};
