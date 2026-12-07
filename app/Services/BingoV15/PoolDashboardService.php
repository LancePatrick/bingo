<?php
namespace App\Services\BingoV15;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
final class PoolDashboardService {
    public function balance(): array {
        if(!Schema::hasTable('bingo_v15_shared_pool'))return ['connected'=>false,'available_cents'=>null,'source'=>null];
        $pool=DB::table('bingo_v15_shared_pool')->where('id',1)->first();
        return $pool&&$pool->legacy_imported_at!==null
            ? ['connected'=>true,'available_cents'=>(int)$pool->balance_cents,'source'=>'bingo_v15_shared_pool']
            : ['connected'=>false,'available_cents'=>null,'source'=>null];
    }
}
