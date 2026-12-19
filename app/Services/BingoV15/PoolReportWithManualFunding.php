<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** V15.25: decorate the existing report; include separately audited Admin credits. */
final class PoolReportWithManualFunding
{
    public function __construct(private readonly PoolAccountingReport $original) {}

    public function data(array $filters = []): array
    {
        $report = $this->original->data($filters);
        $report['manual_ready'] = Schema::hasTable('bingo_v15_manual_pool_additions');
        $report['manual_added_cents'] = 0;
        $report['manual_count'] = 0;
        $report['manual_rows'] = collect();
        if (!$report['connected'] || !$report['manual_ready']) return $report;

        $manualRows = DB::table('bingo_v15_manual_pool_additions')->orderBy('id')->get([
            'id', 'amount_cents', 'after_round_movement_id', 'balance_before_cents', 'balance_after_cents',
        ]);
        $report['manual_count'] = $manualRows->count();
        $manualPeriod = app(\App\Services\ReportingService::class)->dates(DB::table('bingo_v15_manual_pool_additions as a'), 'a.created_at', $filters);
        $report['period_manual_added_cents'] = (int) (clone $manualPeriod)->sum('a.amount_cents');
        $report['manual_rows'] = $manualPeriod
            ->leftJoin('users as u', 'u.id', '=', 'a.admin_user_id')
            ->select(['a.id', 'a.amount_cents', 'a.balance_before_cents', 'a.balance_after_cents',
                'a.reason', 'a.created_at', 'a.admin_user_id', 'u.name as admin_name'])
            ->orderByDesc('a.id')->limit(100)->get();

        if ($manualRows->isEmpty()) return $report;
        $roundRows = DB::table('bingo_v15_pool_movements')->orderBy('id')->get([
            'id', 'before_cents', 'contribution_cents', 'pattern_paid_cents', 'after_cents',
        ]);
        $check = PoolManualLedgerMath::verify((int) $report['balance_cents'], $roundRows, $manualRows);
        $report['manual_added_cents'] = $check['manual_added_cents'];
        $report['imported_cents'] = $check['initial_cents'];
        $report['integrity_ok'] = $check['balanced'] && $report['unverified_rounds'] === 0
            && $report['rtp_non_star_to_pool_cents'] + $report['unspent_star_to_pool_cents']
               + $report['base_pool_cents'] === $report['added_cents'];
        return $report;
    }
}
