<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('commission_rates', function(Blueprint $t) {
            $t->boolean('enabled')->default(true);
            $t->unsignedSmallInteger('max_child_rate_bp')->default(10000);
        });
        Schema::table('bingo_rounds', function(Blueprint $t) {
            $t->unsignedBigInteger('minimum_pool_stake_cents')->default(10000);
            $t->unsignedSmallInteger('low_pool_rebate_bp')->default(7000);
            $t->unsignedBigInteger('rebate_cents')->default(0);
        });
        Schema::table('bingo_cards', function(Blueprint $t) {
            $t->unsignedInteger('rebate_cents')->default(0);
        });
    }
    public function down(): void {
        Schema::table('bingo_cards', fn(Blueprint $t)=>$t->dropColumn('rebate_cents'));
        Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->dropColumn(['minimum_pool_stake_cents','low_pool_rebate_bp','rebate_cents']));
        Schema::table('commission_rates',fn(Blueprint $t)=>$t->dropColumn(['enabled','max_child_rate_bp']));
    }
};
