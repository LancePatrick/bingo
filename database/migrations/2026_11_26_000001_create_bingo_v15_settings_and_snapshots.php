<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('bingo_v15_settings')) {
            Schema::create('bingo_v15_settings', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->unsignedInteger('version')->default(0);
                $table->longText('payload');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('bingo_v15_settings_history')) {
            Schema::create('bingo_v15_settings_history', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('version')->unique();
                $table->longText('old_payload');
                $table->longText('new_payload');
                $table->char('new_sha256', 64);
                $table->unsignedBigInteger('actor_user_id');
                $table->string('reason', 500)->default('');
                $table->timestamp('created_at')->useCurrent();
            });
        }
        if (!Schema::hasTable('bingo_v15_commission_snapshots')) {
            Schema::create('bingo_v15_commission_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->string('bet_reference', 128)->unique();
                $table->unsignedInteger('settings_version');
                $table->longText('payload_json');
                $table->char('payload_sha256', 64);
                $table->timestamp('created_at')->useCurrent();
            });
        }
        if (!Schema::hasTable('bingo_v15_result_publications')) {
            Schema::create('bingo_v15_result_publications', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('round_id')->unique();
                $table->char('result_hash', 64);
                $table->timestamp('published_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Preserve financial and audit history. No destructive rollback.
    }
};
