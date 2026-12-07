<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const TABLE = 'agent_downline_load_transfers';

    public function up(): void
    {
        if (!Schema::hasTable(self::TABLE)) {
            Schema::create(self::TABLE, function (Blueprint $table): void {
                $table->id();
                $table->foreignId('agent_id')->constrained('users');
                $table->foreignId('recipient_agent_id')->constrained('users');
                $table->bigInteger('amount_cents');
                $table->string('request_key', 64)->unique();
                $table->string('reference', 100)->unique();
                $table->string('note', 255)->nullable();
                $table->timestamps();
            });
        }

        foreach (['id', 'agent_id', 'recipient_agent_id', 'amount_cents', 'request_key', 'reference', 'note', 'created_at', 'updated_at'] as $column) {
            if (!Schema::hasColumn(self::TABLE, $column)) {
                throw new RuntimeException('Incomplete agent transfer table: missing '.$column.'. Review the schema before continuing.');
            }
        }

        $this->ensureIndex(['agent_id', 'created_at'], 'adl_sender_created_idx');
        $this->ensureIndex(['recipient_agent_id', 'created_at'], 'adl_receiver_created_idx');
    }

    private function ensureIndex(array $columns, string $name): void
    {
        foreach (Schema::getIndexes(self::TABLE) as $index) {
            if (array_values($index['columns'] ?? []) === $columns) {
                return;
            }
        }

        Schema::table(self::TABLE, function (Blueprint $table) use ($columns, $name): void {
            $table->index($columns, $name);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(self::TABLE);
    }
};
