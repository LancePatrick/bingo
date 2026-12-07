<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('users', function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('password');$t->enum('role',['admin','agent','player'])->default('player');$t->foreignId('parent_agent_id')->nullable()->constrained('users')->nullOnDelete();$t->unsignedTinyInteger('agent_level')->nullable();$t->boolean('must_change_password')->default(false);$t->rememberToken();$t->timestamps();});
  Schema::create('password_reset_tokens',function(Blueprint $t){$t->string('email')->primary();$t->string('token');$t->timestamp('created_at')->nullable();});
  Schema::create('sessions',function(Blueprint $t){$t->string('id')->primary();$t->foreignId('user_id')->nullable()->index();$t->string('ip_address',45)->nullable();$t->text('user_agent')->nullable();$t->longText('payload');$t->integer('last_activity')->index();});
  Schema::create('agent_invites',function(Blueprint $t){$t->id();$t->foreignId('creator_id')->constrained('users');$t->string('token_hash',64)->unique();$t->enum('role',['agent','player']);$t->unsignedTinyInteger('agent_level')->nullable();$t->unsignedInteger('max_uses')->default(1);$t->unsignedInteger('uses')->default(0);$t->timestamp('expires_at');$t->timestamps();});
  Schema::create('wallets',function(Blueprint $t){$t->id();$t->foreignId('user_id')->unique()->constrained('users');$t->bigInteger('balance_cents')->default(0);$t->timestamps();});
  Schema::create('wallet_entries',function(Blueprint $t){$t->id();$t->foreignId('wallet_id')->constrained('wallets');$t->bigInteger('delta_cents');$t->bigInteger('balance_after_cents');$t->string('kind');$t->string('reference')->unique();$t->foreignId('actor_id')->nullable();$t->timestamps();});
  Schema::create('bingo_settings',function(Blueprint $t){$t->string('key')->primary();$t->text('value');$t->timestamps();});
  Schema::create('bingo_rounds',function(Blueprint $t){$t->id();$t->enum('state',['betting','drawing','settled'])->default('betting');$t->enum('mode',['automatic','manual'])->default('automatic');$t->timestamp('betting_ends_at');$t->timestamp('next_draw_at')->nullable();$t->unsignedSmallInteger('ball_count')->default(0);$t->bigInteger('stake_cents')->default(0);$t->bigInteger('payout_cents')->default(0);$t->bigInteger('commission_cents')->default(0);$t->timestamps();});
  Schema::create('bingo_cards',function(Blueprint $t){$t->id();$t->foreignId('round_id')->constrained('bingo_rounds');$t->foreignId('user_id')->constrained('users');$t->json('numbers');$t->unsignedInteger('price_cents');$t->boolean('winner')->default(false);$t->string('winning_pattern')->nullable();$t->timestamps();$t->index(['round_id','user_id']);});
  Schema::create('bingo_draws',function(Blueprint $t){$t->id();$t->foreignId('round_id')->constrained('bingo_rounds');$t->unsignedTinyInteger('number');$t->unsignedSmallInteger('sequence');$t->foreignId('admin_id')->nullable();$t->timestamps();$t->unique(['round_id','number']);$t->unique(['round_id','sequence']);});
  Schema::create('bingo_payouts',function(Blueprint $t){$t->id();$t->foreignId('round_id')->constrained('bingo_rounds');$t->foreignId('card_id')->unique()->constrained('bingo_cards');$t->foreignId('user_id')->constrained('users');$t->bigInteger('amount_cents');$t->timestamps();});
  Schema::create('agent_commissions',function(Blueprint $t){$t->id();$t->foreignId('round_id')->constrained('bingo_rounds');$t->foreignId('card_id')->constrained('bingo_cards');$t->foreignId('agent_id')->constrained('users');$t->unsignedTinyInteger('level');$t->bigInteger('amount_cents');$t->string('reference')->unique();$t->timestamps();});
  Schema::create('audit_events',function(Blueprint $t){$t->id();$t->foreignId('actor_id')->nullable();$t->string('action');$t->json('details')->nullable();$t->string('ip_address',45)->nullable();$t->timestamps();});
 }
 public function down():void {foreach(['audit_events','agent_commissions','bingo_payouts','bingo_draws','bingo_cards','bingo_rounds','bingo_settings','wallet_entries','wallets','agent_invites','sessions','password_reset_tokens','users'] as $table)Schema::dropIfExists($table);}
};
