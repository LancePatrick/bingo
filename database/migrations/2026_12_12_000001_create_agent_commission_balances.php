<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('agent_commission_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->unique()->constrained('users');
            $table->bigInteger('available_cents')->default(0);
            $table->timestamps();
        });
        Schema::create('agent_commission_balance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('users');
            $table->string('kind', 40);
            $table->bigInteger('delta_cents');
            $table->bigInteger('balance_after_cents');
            $table->string('reference', 130)->unique();
            $table->timestamps();
            $table->index(['agent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_commission_balance_entries');
        Schema::dropIfExists('agent_commission_balances');
    }
};
