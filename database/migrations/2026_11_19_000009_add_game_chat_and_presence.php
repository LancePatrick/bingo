<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('bingo_chat_messages')) {
            Schema::create('bingo_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users');
                $table->string('body', 240);
                $table->boolean('removed')->default(false);
                $table->timestamps();
                $table->index(['created_at', 'id'], 'chat_time_id_idx');
            });
        }
        if (!Schema::hasTable('bingo_chat_controls')) {
            Schema::create('bingo_chat_controls', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->boolean('enabled')->default(true);
                $table->timestamps();
            });
            \Illuminate\Support\Facades\DB::table('bingo_chat_controls')->insert([
                'id'=>1,'enabled'=>true,'created_at'=>now(),'updated_at'=>now()
            ]);
        }
        if (!Schema::hasTable('bingo_online_players')) {
            Schema::create('bingo_online_players', function (Blueprint $table) {
                $table->foreignId('user_id')->primary()->constrained('users');
                $table->timestamp('last_seen_at')->index('online_last_seen_idx');
                $table->timestamps();
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('bingo_chat_controls');
        Schema::dropIfExists('bingo_chat_messages');
        Schema::dropIfExists('bingo_online_players');
    }
};
