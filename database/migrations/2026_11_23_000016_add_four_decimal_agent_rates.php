<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        $newRate = !Schema::hasColumn('commission_rates', 'rate_units');
        $newCap = !Schema::hasColumn('commission_rates', 'max_child_rate_units');
        if ($newRate || $newCap) {
            Schema::table('commission_rates', function (Blueprint $table) use ($newRate, $newCap) {
                if ($newRate) $table->unsignedInteger('rate_units')->default(0);
                if ($newCap) $table->unsignedInteger('max_child_rate_units')->default(1000000);
            });
        }
        if ($newRate) DB::table('commission_rates')->update(['rate_units' => DB::raw('rate_bp * 100')]);
        if ($newCap) DB::table('commission_rates')->update(['max_child_rate_units' => DB::raw('max_child_rate_bp * 100')]);
    }
    public function down(): void {
        // Do not silently discard 4dp financial settings on rollback.
    }
};
