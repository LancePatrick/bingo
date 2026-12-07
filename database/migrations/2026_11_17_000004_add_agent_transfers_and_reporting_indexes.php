<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('agent_load_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('users');
            $table->foreignId('player_id')->constrained('users');
            $table->bigInteger('amount_cents');
            $table->string('request_key', 64)->unique();
            $table->string('reference', 100);
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['agent_id', 'created_at']);
            $table->index(['player_id', 'created_at']);
        });
        Schema::table('agent_commissions', function (Blueprint $table) {
            $table->bigInteger('basis_stake_cents')->nullable();
            $table->unsignedInteger('basis_cards')->nullable();
            $table->index(['agent_id', 'created_at']);
        });
        Schema::table('bingo_cards', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });
        Schema::table('wallet_entries', function (Blueprint $table) {
            $table->index(['created_at', 'kind']);
        });
        Schema::table('audit_events', function (Blueprint $table) {
            $table->index(['created_at', 'action']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_events', fn (Blueprint $table) => $table->dropIndex(['created_at', 'action']));
        Schema::table('wallet_entries', fn (Blueprint $table) => $table->dropIndex(['created_at', 'kind']));
        Schema::table('bingo_cards', fn (Blueprint $table) => $table->dropIndex(['user_id', 'created_at']));
        Schema::table('agent_commissions', function (Blueprint $table) {
            $table->dropIndex(['agent_id', 'created_at']);
            $table->dropColumn(['basis_stake_cents', 'basis_cards']);
        });
        Schema::dropIfExists('agent_load_transfers');
    }
};
