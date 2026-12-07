<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        if(!Schema::hasColumn('bingo_rounds','cancelled_at'))Schema::table('bingo_rounds',function(Blueprint $t){$t->timestamp('cancelled_at')->nullable()->index('round_cancelled_idx');});
        if(!Schema::hasColumn('bingo_rounds','cancel_reason'))Schema::table('bingo_rounds',function(Blueprint $t){$t->string('cancel_reason',500)->nullable();});
    }
    public function down():void {
        Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->dropColumn(['cancelled_at','cancel_reason']));
    }
};
