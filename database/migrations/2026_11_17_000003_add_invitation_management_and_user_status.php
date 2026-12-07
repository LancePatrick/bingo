<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('agent_invites', function (Blueprint $table) {
            $table->text('encrypted_token')->nullable();
            $table->timestamp('revoked_at')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->index();
        });
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_active'));
        Schema::table('agent_invites', fn (Blueprint $table) => $table->dropColumn(['encrypted_token', 'revoked_at']));
    }
};
