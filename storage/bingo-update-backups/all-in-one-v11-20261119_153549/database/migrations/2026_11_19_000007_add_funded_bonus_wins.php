<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('bingo_bonus_reserves', function(Blueprint $t) {
            $t->unsignedBigInteger('id')->primary();
            $t->unsignedBigInteger('balance_cents')->default(0);
            $t->unsignedBigInteger('contributed_cents')->default(0);
            $t->unsignedBigInteger('awarded_cents')->default(0);
            $t->timestamps();
        });
        DB::table('bingo_bonus_reserves')->insert([
            'id'=>1,'balance_cents'=>0,'contributed_cents'=>0,'awarded_cents'=>0,
            'created_at'=>now(),'updated_at'=>now()
        ]);
        Schema::table('bingo_rounds', function(Blueprint $t) {
            $t->unsignedSmallInteger('low_pool_bonus_bp')->default(7000);
            $t->unsignedInteger('low_pool_bonus_prize_cents')->default(100);
            $t->unsignedBigInteger('bonus_contribution_cents')->default(0);
            $t->unsignedBigInteger('bonus_payout_cents')->default(0);
        });
        Schema::table('bingo_cards', function(Blueprint $t) {
            $t->unsignedBigInteger('bonus_prize_cents')->default(0);
        });
        Schema::create('bingo_bonus_wins',function(Blueprint $t) {
            $t->id();
            $t->foreignId('round_id')->unique()->constrained('bingo_rounds');
            $t->foreignId('card_id')->unique()->constrained('bingo_cards');
            $t->foreignId('user_id')->constrained('users');
            $t->unsignedBigInteger('amount_cents');
            $t->unsignedBigInteger('reserve_before_cents');
            $t->unsignedBigInteger('reserve_after_cents');
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('bingo_bonus_wins');
        Schema::table('bingo_cards',fn(Blueprint $t)=>$t->dropColumn('bonus_prize_cents'));
        Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->dropColumn(['low_pool_bonus_bp','low_pool_bonus_prize_cents','bonus_contribution_cents','bonus_payout_cents']));
        Schema::dropIfExists('bingo_bonus_reserves');
    }
};
