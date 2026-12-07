<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        if(!Schema::hasColumn('cash_requests','receipt_path')) {
            Schema::table('cash_requests',fn(Blueprint $t)=>$t->string('receipt_path',130)->nullable());
        }
    }
    public function down():void {
        if(Schema::hasColumn('cash_requests','receipt_path')) {
            Schema::table('cash_requests',fn(Blueprint $t)=>$t->dropColumn('receipt_path'));
        }
    }
};
