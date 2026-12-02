<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::table('sites', function (Blueprint $t) { $t->boolean('cryptomus_enabled')->default(false); $t->string('cryptomus_merchant_id')->nullable(); $t->text('cryptomus_api_key')->nullable(); $t->unsignedBigInteger('cryptomus_usd_vnd_rate')->default(25000); $t->decimal('cryptomus_min_usd', 12, 2)->default(1); }); } public function down(): void { Schema::table('sites', fn(Blueprint $t) => $t->dropColumn(['cryptomus_enabled','cryptomus_merchant_id','cryptomus_api_key','cryptomus_usd_vnd_rate','cryptomus_min_usd'])); } };
