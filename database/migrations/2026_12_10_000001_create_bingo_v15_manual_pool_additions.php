<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('bingo_v15_manual_pool_additions')) {
            return;
        }

        Schema::create('bingo_v15_manual_pool_additions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('request_token')->unique();
            $table->unsignedBigInteger('admin_user_id')->index();
            $table->unsignedBigInteger('after_round_movement_id')->default(0);
            $table->unsignedBigInteger('amount_cents');
            $table->bigInteger('balance_before_cents');
            $table->bigInteger('balance_after_cents');
            $table->string('reason', 250)->nullable();
            $table->timestamps();
            $table->index(['after_round_movement_id', 'id'], 'pool_manual_chronology_index');
        });
    }

    public function down(): void
    {
        // Preserve recorded financial additions, even if code is rolled back.
    }
};
