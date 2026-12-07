<?php
namespace App\Services;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class BingoPresence {
    public function ping(int $playerId): void {
        // Max one database heartbeat every 20 seconds per player across tabs.
        if (Cache::add('bingo:presence:'.$playerId, 1, 20)) {
            DB::table('bingo_online_players')->upsert(
                [['user_id'=>$playerId,'last_seen_at'=>now(),'created_at'=>now(),'updated_at'=>now()]],
                ['user_id'], ['last_seen_at','updated_at']
            );
        }
    }
    public function online(): int {
        return DB::table('bingo_online_players as p')
            ->join('users as u','u.id','=','p.user_id')
            ->where('u.role','player')->where('u.is_active',true)
            ->where('p.last_seen_at','>=',now()->subSeconds(70))->count();
    }
}
