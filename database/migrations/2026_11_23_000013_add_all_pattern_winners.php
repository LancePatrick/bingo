<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up():void {
        if (!Schema::hasColumn('bingo_rounds','pattern_weights_bp')) {
            Schema::table('bingo_rounds',fn(Blueprint $t) => $t->json('pattern_weights_bp')->nullable());
        }
        if (!Schema::hasTable('bingo_pattern_winners')) {
            Schema::create('bingo_pattern_winners',function(Blueprint $t){
                $t->id();
                $t->foreignId('round_id')->constrained('bingo_rounds');
                $t->foreignId('card_id')->constrained('bingo_cards');
                $t->foreignId('user_id')->constrained('users');
                $t->string('pattern',24);
                $t->unsignedSmallInteger('completed_at_call');
                $t->bigInteger('amount_cents')->default(0);
                $t->timestamps();
                $t->unique(['round_id','pattern','card_id'],'bpw_round_pattern_card');
                $t->index(['round_id','pattern'],'bpw_round_pattern');
                $t->index(['user_id','round_id'],'bpw_user_round');
            });
        }
    }
    public function down():void {
        Schema::dropIfExists('bingo_pattern_winners');
        if(Schema::hasColumn('bingo_rounds','pattern_weights_bp')) Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->dropColumn('pattern_weights_bp'));
    }
};
