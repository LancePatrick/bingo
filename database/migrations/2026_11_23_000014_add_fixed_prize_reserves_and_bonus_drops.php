<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('bingo_pattern_pool_balances')) {
            Schema::create('bingo_pattern_pool_balances',function (Blueprint $t) {
                $t->string('pattern',24)->primary();
                $t->bigInteger('balance_cents')->default(0);
                $t->bigInteger('allocated_cents')->default(0);
                $t->bigInteger('paid_cents')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('bingo_pattern_pool_movements')) {
            Schema::create('bingo_pattern_pool_movements',function (Blueprint $t) {
                $t->id();
                $t->foreignId('round_id')->constrained('bingo_rounds');
                $t->string('pattern',24);
                $t->bigInteger('balance_before_cents');
                $t->bigInteger('allocated_cents');
                $t->bigInteger('paid_cents');
                $t->bigInteger('fixed_paid_cents')->default(0);
                $t->bigInteger('bonus_paid_cents')->default(0);
                $t->bigInteger('balance_after_cents');
                $t->timestamps();
                $t->unique(['round_id','pattern'],'bppm_round_pattern');
                $t->index(['pattern','round_id'],'bppm_pattern_round');
            });
        }
        if (!Schema::hasTable('bingo_pattern_bonus_wins')) {
            Schema::create('bingo_pattern_bonus_wins',function (Blueprint $t) {
                $t->id();
                $t->foreignId('round_id')->constrained('bingo_rounds');
                $t->string('pattern',24);
                $t->foreignId('card_id')->constrained('bingo_cards');
                $t->foreignId('user_id')->constrained('users');
                $t->bigInteger('amount_cents');
                $t->string('wallet_reference',100)->unique();
                $t->timestamps();
                $t->unique(['round_id','pattern'],'bpbw_round_pattern');
                $t->index(['user_id','round_id'],'bpbw_user_round');
            });
        }
        if (!Schema::hasColumn('bingo_rounds','payout_rule_version')) {
            Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->unsignedTinyInteger('payout_rule_version')->default(1));
        }
        if (!Schema::hasColumn('bingo_rounds','pattern_bonus_payout_cents')) {
            Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->bigInteger('pattern_bonus_payout_cents')->default(0));
        }
        foreach(['corners','line','x','checkered','plus','blackout'] as $pattern) {
            DB::table('bingo_pattern_pool_balances')->insertOrIgnore([
                'pattern'=>$pattern,'balance_cents'=>0,'allocated_cents'=>0,'paid_cents'=>0,
                'created_at'=>now(),'updated_at'=>now()
            ]);
        }
        // Historical settled rounds have already paid their prizes. Never rebook or backfill them.
    }
    public function down(): void {
        // Intentionally do not drop financial records during an accidental rollback.
    }
};
