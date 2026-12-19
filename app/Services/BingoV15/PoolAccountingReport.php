<?php

declare(strict_types=1);
namespace App\Services\BingoV15;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Admin-only, READ-ONLY financial report. Does not alter pool or ledger. */
final class PoolAccountingReport
{
    public function data(array $filters = []): array
    {
        $ready=Schema::hasTable('bingo_v15_shared_pool')
            && Schema::hasTable('bingo_v15_pool_movements')
            && Schema::hasTable('bingo_rounds')
            && Schema::hasColumn('bingo_rounds','v15_settings_json');
        $empty=[
            'ready'=>false,'connected'=>false,'balance_cents'=>null,'imported_cents'=>0,
            'rtp_budget_cents'=>0,'rtp_non_star_to_pool_cents'=>0,
            'unspent_star_to_pool_cents'=>0,'base_pool_cents'=>0,
            'star_paid_cents'=>0,'added_cents'=>0,'pattern_paid_cents'=>0,
            'rounds'=>0,'unverified_rounds'=>0,'integrity_ok'=>false,
            'rows'=>collect(),
        ];
        if (!$ready) return $empty;
        $pool=DB::table('bingo_v15_shared_pool')->where('id',1)->first();
        if ($pool===null || $pool->legacy_imported_at===null) return $empty;
        $out=$empty;
        $out['ready']=$out['connected']=true;
        $out['balance_cents']=(int)$pool->balance_cents;
        $lastId=0;
        $priorAfter=null;
        $rowConsistent=true;
        // Chunked reads; immutable settings from the round, never today's configuration.
        while (true) {
            $batch=DB::table('bingo_v15_pool_movements as m')
                ->leftJoin('bingo_rounds as r','r.id','=','m.round_id')
                ->where('m.id','>',$lastId)->orderBy('m.id')->limit(300)
                ->get(['m.id','m.round_id','m.before_cents','m.contribution_cents',
                    'm.pattern_paid_cents','m.star_paid_cents','m.after_cents',
                    'r.stake_cents','r.v15_settings_json']);
            if ($batch->isEmpty()) break;
            foreach ($batch as $row) {
                $lastId=(int)$row->id;
                $out['rounds']++;
                $out['added_cents']+=(int)$row->contribution_cents;
                $out['pattern_paid_cents']+=(int)$row->pattern_paid_cents;
                $out['star_paid_cents']+=(int)$row->star_paid_cents;
                if ($priorAfter!==null && $priorAfter!==(int)$row->before_cents) $rowConsistent=false;
                if ((int)$row->before_cents+(int)$row->contribution_cents-(int)$row->pattern_paid_cents!==(int)$row->after_cents) $rowConsistent=false;
                $priorAfter=(int)$row->after_cents;
                try {
                    if ($row->v15_settings_json===null || $row->stake_cents===null) throw new \RuntimeException('Missing historical snapshot');
                    $settings=json_decode((string)$row->v15_settings_json,true,512,JSON_THROW_ON_ERROR);
                    $part=PoolMovementMath::breakdown((int)$row->stake_cents,$settings,
                        (int)$row->star_paid_cents,(int)$row->contribution_cents);
                    if (!$part['balanced']) { $out['unverified_rounds']++;continue; }
                    foreach (['rtp_budget_cents','rtp_non_star_to_pool_cents','unspent_star_to_pool_cents','base_pool_cents'] as $key) {
                        $out[$key]+=$part[$key];
                    }
                } catch (\Throwable $e) {
                    $out['unverified_rounds']++;
                }
            }
        }
        $out['imported_cents']=(int)$pool->balance_cents-$out['added_cents']+$out['pattern_paid_cents'];
        $out['integrity_ok']=$rowConsistent && (int)$pool->balance_cents>=0 && $out['imported_cents']>=0 && ($priorAfter===null || $priorAfter===(int)$pool->balance_cents)
            && $out['unverified_rounds']===0
            && $out['rtp_non_star_to_pool_cents']+$out['unspent_star_to_pool_cents']+$out['base_pool_cents']===$out['added_cents'];
        $periodQuery=app(\App\Services\ReportingService::class)->dates(DB::table('bingo_v15_pool_movements as m'), 'm.created_at', $filters);
        $out['period_added_cents']=(int)(clone $periodQuery)->sum('m.contribution_cents');
        $out['period_pattern_paid_cents']=(int)(clone $periodQuery)->sum('m.pattern_paid_cents');
        $out['period_rounds']=(int)(clone $periodQuery)->count();
        $out['period_star_paid_cents']=(int)(clone $periodQuery)->sum('m.star_paid_cents');
        $out['rows']=$periodQuery
            ->leftJoin('bingo_rounds as r','r.id','=','m.round_id')
            ->orderByDesc('m.id')->limit(100)
            ->get(['m.round_id','m.contribution_cents','m.pattern_paid_cents','m.star_paid_cents',
                'm.before_cents','m.after_cents','m.created_at','r.stake_cents','r.v15_settings_json'])
            ->map(function ($row) {
                try {
                    $snap=json_decode((string)$row->v15_settings_json,true,512,JSON_THROW_ON_ERROR);
                    $row->breakdown=PoolMovementMath::breakdown((int)$row->stake_cents,$snap,
                        (int)$row->star_paid_cents,(int)$row->contribution_cents);
                } catch (\Throwable $e) { $row->breakdown=null; }
                return $row;
            });
        return $out;
    }
}
