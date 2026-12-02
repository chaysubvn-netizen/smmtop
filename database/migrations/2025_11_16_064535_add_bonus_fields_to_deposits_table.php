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
        Schema::table('deposits', function (Blueprint $table) {
            $table->foreignId('milestone_id')->nullable()->after('amount')->constrained('deposit_milestones')->onDelete('set null');
            $table->decimal('bonus_percent', 5, 2)->nullable()->after('milestone_id')->default(0);
            $table->integer('bonus_amount')->default(0)->after('bonus_percent');
            $table->integer('received_amount')->default(0)->after('bonus_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropForeign(['milestone_id']);
            $table->dropColumn(['milestone_id', 'bonus_percent', 'bonus_amount', 'received_amount']);
        });
    }
};
