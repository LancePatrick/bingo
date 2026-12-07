<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('agent_downline_load_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('users');
            $table->foreignId('recipient_agent_id')->constrained('users');
            $table->bigInteger('amount_cents');
            $table->string('request_key', 64)->unique();
            $table->string('reference', 100)->unique();
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['agent_id', 'created_at']);
            $table->index(['recipient_agent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_downline_load_transfers');
    }
};
