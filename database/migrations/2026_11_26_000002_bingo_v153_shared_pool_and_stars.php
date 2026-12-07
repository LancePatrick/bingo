<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if(!Schema::hasColumn('bingo_rounds','v15_settings_json')) Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->longText('v15_settings_json')->nullable());
        if(!Schema::hasColumn('bingo_cards','star_index')) Schema::table('bingo_cards',fn(Blueprint $t)=>$t->unsignedTinyInteger('star_index')->nullable());
        if(!Schema::hasColumn('users','first_name')) Schema::table('users',fn(Blueprint $t)=>$t->string('first_name',100)->nullable());
        if(!Schema::hasColumn('users','last_name')) Schema::table('users',fn(Blueprint $t)=>$t->string('last_name',100)->nullable());
        if(!Schema::hasTable('bingo_v15_shared_pool')) Schema::create('bingo_v15_shared_pool',function(Blueprint $t){
            $t->unsignedTinyInteger('id')->primary();$t->bigInteger('balance_cents')->default(0);
            $t->bigInteger('contributed_cents')->default(0);$t->bigInteger('paid_cents')->default(0);
            $t->timestamp('legacy_imported_at')->nullable();$t->timestamps();
        });
        DB::table('bingo_v15_shared_pool')->insertOrIgnore(['id'=>1,'balance_cents'=>0,'contributed_cents'=>0,'paid_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
        if(!Schema::hasTable('bingo_v15_pool_movements')) Schema::create('bingo_v15_pool_movements',function(Blueprint $t){
            $t->id();$t->unsignedBigInteger('round_id')->unique();$t->bigInteger('before_cents');$t->bigInteger('contribution_cents');
            $t->bigInteger('pattern_paid_cents');$t->bigInteger('star_paid_cents');$t->bigInteger('after_cents');$t->timestamps();
        });
        if(!Schema::hasTable('bingo_v15_pattern_attempts')) Schema::create('bingo_v15_pattern_attempts',function(Blueprint $t){
            $t->id();$t->unsignedBigInteger('round_id');$t->string('pattern',24);
            $t->unsignedSmallInteger('called_at_sequence');$t->unsignedSmallInteger('chance_bp');
            $t->unsignedSmallInteger('rolled');$t->bigInteger('eligible_pool_cents');$t->boolean('passed');
            $t->timestamps();$t->unique(['round_id','pattern']);
        });
        if(!Schema::hasTable('bingo_v15_star_wins')) Schema::create('bingo_v15_star_wins',function(Blueprint $t){
            $t->id();$t->unsignedBigInteger('round_id');$t->unsignedBigInteger('card_id')->unique();$t->unsignedBigInteger('user_id');
            $t->unsignedTinyInteger('number');$t->unsignedSmallInteger('called_at_sequence');$t->unsignedInteger('amount_cents');$t->timestamps();
            $t->index(['round_id','user_id']);
        });
        if(!Schema::hasColumn('agent_commissions','effective_rate_units')) Schema::table('agent_commissions',fn(Blueprint $t)=>$t->unsignedInteger('effective_rate_units')->nullable());
        $defaults=config('bingo_v15');
        $initial=\App\Services\BingoV15\FinancialRules::snapshot($defaults,1,now()->toIso8601String());
        DB::table('bingo_v15_settings')->insertOrIgnore(['id'=>1,'version'=>1,'payload'=>json_encode($defaults,JSON_THROW_ON_ERROR),
            'updated_by'=>null,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('bingo_v15_settings_history')->insertOrIgnore(['version'=>1,'old_payload'=>json_encode($defaults,JSON_THROW_ON_ERROR),
            'new_payload'=>json_encode($defaults,JSON_THROW_ON_ERROR),'new_sha256'=>$initial['sha256'],
            'actor_user_id'=>0,'reason'=>'Initial v15 default configuration','created_at'=>now()]);
        foreach(['draw_seconds'=>'5','commission_pool_bp'=>'350'] as $key=>$old){
            $new=$key==='draw_seconds'?'3':'1000';
            DB::table('bingo_settings')->where('key',$key)->where('value',$old)->update(['value'=>$new,'updated_at'=>now()]);
        }
    }
    public function down(): void { /* Preserve all financial, audit and historic payout records. */ }
};
