<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('bingo_rounds', function (Blueprint $table) {
            $table->string('pattern', 24)->default('line');
            $table->unsignedInteger('card_price_cents')->default(100);
            $table->unsignedInteger('side_price_cents')->default(100);
            $table->unsignedSmallInteger('prize_pool_bp')->default(7000);
            $table->unsignedSmallInteger('commission_pool_bp')->default(350);
            $table->unsignedSmallInteger('side_pool_bp')->default(5000);
            $table->unsignedSmallInteger('betting_seconds')->default(60);
            $table->unsignedSmallInteger('draw_seconds')->default(5);
            $table->bigInteger('side_stake_cents')->default(0);
            $table->bigInteger('side_payout_cents')->default(0);
            $table->unsignedInteger('winning_cards')->default(0);
            $table->timestamp('settled_at')->nullable();
        });
        Schema::table('bingo_cards', function (Blueprint $table) {
            $table->json('commission_context')->nullable();
        });
        Schema::create('commission_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->unique()->constrained('users');
            $table->unsignedSmallInteger('rate_bp')->default(0);
            $table->foreignId('set_by')->nullable()->constrained('users');
            $table->timestamps();
        });
        Schema::create('cash_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_uuid')->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->enum('kind', ['load', 'withdrawal']);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->bigInteger('amount_cents');
            $table->string('channel', 40);
            $table->string('external_reference', 120)->nullable();
            $table->text('request_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['kind','status','created_at']);
            $table->unique(['kind','channel','external_reference']);
        });
        Schema::create('bingo_side_bets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained('bingo_rounds');
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedTinyInteger('selected_number');
            $table->bigInteger('stake_cents');
            $table->bigInteger('payout_cents')->default(0);
            $table->timestamps();
            $table->unique(['round_id','user_id']);
        });
        Schema::create('bingo_purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('round_id')->constrained('bingo_rounds');
            $table->string('request_key', 64);
            $table->unsignedSmallInteger('quantity');
            $table->json('card_ids');
            $table->timestamps();
            $table->unique(['user_id','request_key']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('bingo_purchase_requests');
        Schema::dropIfExists('bingo_side_bets');
        Schema::dropIfExists('cash_requests');
        Schema::dropIfExists('commission_rates');
        Schema::table('bingo_cards',fn(Blueprint $t)=>$t->dropColumn('commission_context'));
        Schema::table('bingo_rounds',fn(Blueprint $t)=>$t->dropColumn(['pattern','card_price_cents','side_price_cents','prize_pool_bp','commission_pool_bp','side_pool_bp','betting_seconds','draw_seconds','side_stake_cents','side_payout_cents','winning_cards','settled_at']));
    }
};
