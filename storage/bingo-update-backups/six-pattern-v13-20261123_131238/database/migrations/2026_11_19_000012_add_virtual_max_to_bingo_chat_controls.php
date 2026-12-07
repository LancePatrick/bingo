<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('bingo_chat_controls')) {
            Schema::create('bingo_chat_controls', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->boolean('enabled')->default(true);
                $table->unsignedTinyInteger('virtual_max')->default(0);
                $table->timestamps();
            });
        } elseif (!Schema::hasColumn('bingo_chat_controls', 'virtual_max')) {
            Schema::table('bingo_chat_controls', function (Blueprint $table): void {
                $table->unsignedTinyInteger('virtual_max')->default(0);
            });
        }

        if (!DB::table('bingo_chat_controls')->where('id', 1)->exists()) {
            DB::table('bingo_chat_controls')->insert([
                'id' => 1,
                'enabled' => true,
                'virtual_max' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bingo_chat_controls') && Schema::hasColumn('bingo_chat_controls', 'virtual_max')) {
            Schema::table('bingo_chat_controls', function (Blueprint $table): void {
                $table->dropColumn('virtual_max');
            });
        }
    }
};
