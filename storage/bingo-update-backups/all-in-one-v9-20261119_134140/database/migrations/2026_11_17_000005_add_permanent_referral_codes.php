<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 19)->nullable()->unique();
        });

        DB::table('users')->whereIn('role', ['admin', 'agent'])
            ->whereNull('referral_code')->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    do {
                        $code = 'B' . strtoupper(bin2hex(random_bytes(9)));
                    } while (DB::table('users')->where('referral_code', $code)->exists());
                    DB::table('users')->where('id', $row->id)->update(['referral_code' => $code]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['referral_code']);
            $table->dropColumn('referral_code');
        });
    }
};
