<?php

namespace App\Http\Controllers;

use App\Services\ReportingService;
use App\Services\CompanyEarnings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportExportController
{
    public function download(Request $request, ReportingService $reports, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['cards','sides','commissions','wallet','cash','transfers','rounds','company','refunds'], true), 404);
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin','agent'], true), 403);
        if (in_array($type,['rounds','company'],true)) abort_unless($actor->role === 'admin', 403);
        $filters = $reports->filters($request);
        $query = $type === 'company' ? $reports->companyRounds($request, $filters) : $reports->query($type, $request, $filters);
        $columns = match ($type) {
            'cards' => ['id','round_id','player_name','player_email','price_cents','result_status','pattern','win_cents','bonus_prize_cents','rebate_cents','created_at'],
            'sides' => ['id','round_id','player_name','player_email','selected_number','stake_cents','payout_cents','result_status','created_at'],
            'commissions' => ['id','round_id','agent_name','agent_email','level','amount_cents','basis_stake_cents','applied_snapshot_percent','actual_percent_of_valid_bets','basis_cards','created_at'],
            'wallet' => ['id','account_name','account_email','account_role','kind','delta_cents','balance_after_cents','reference','created_at'],
            'cash' => ['id','account_name','account_email','kind','amount_cents','status','channel','external_reference','processed_at','created_at'],
            'refunds' => ['id','player_name','player_email','kind','delta_cents','balance_after_cents','reference','created_at'],
            'transfers' => ['id','agent_name','agent_email','recipient_name','recipient_email','recipient_role','amount_cents','reference','note','created_at'],
            'rounds' => ['id','state','cancelled_at','cancel_reason','mode','pattern','stake_cents','side_stake_cents','payout_cents','bonus_contribution_cents','bonus_payout_cents','rebate_cents','side_payout_cents','commission_cents','ball_count','winning_cards','settled_at','created_at'],
            'company' => ['id','settled_at','stake_cents','side_stake_cents','stakes_cents','pattern_paid_cents','side_paid_cents','bonus_paid_cents','rebates_cents','agent_paid_cents','reserve_allocated_cents','company_share_cents','actual_company_percent'],
        };
        $name = 'bingo_'.$type.'_'.now()->format('Ymd_His').'.csv';
        return response()->streamDownload(function () use ($query, $columns, $type) {
            $handle = fopen('php://output', 'wb');
            // CSV columns labelled *_php carry decimal pesos; *_cents never silently change units.
            $headers = array_map(static fn(string $column): string =>
                str_ends_with($column, '_cents') ? substr($column, 0, -6).'_php' : $column, $columns);
            fputcsv($handle, $headers);
            $idColumn = match ($type) {'wallet' => 'e.id', 'refunds' => 'e.id','transfers' => 't.id','rounds' => 'r.id','company' => 'r.id','cards' => 'c.id','sides' => 's.id',default => 'c.id'};
            foreach ($query->orderBy($idColumn)->cursor() as $row) {
                $cells = [];
                $statement = $type === 'company' ? CompanyEarnings::round($row) : [];
                foreach ($columns as $column) {
                    if ($type === 'company' && array_key_exists($column, $statement)) {
                        $value = (string) $statement[$column];
                    } elseif ($type === 'cards' && $column === 'result_status') {
                        $value = $row->state !== 'settled' ? 'PENDING' : ($row->cancelled_at ? 'REFUNDED' : ($row->winner ? 'WON' : (($row->bonus_prize_cents ?? 0)>0 ? 'BONUS WIN' : (($row->rebate_cents ?? 0)>0 ? 'LEGACY REBATE' : 'LOST'))));
                    } elseif ($type === 'sides' && $column === 'result_status') {
                        $value = $row->state !== 'settled' ? 'PENDING' : ($row->cancelled_at ? 'REFUNDED' : ($row->payout_cents > 0 ? 'WON' : 'LOST'));
                    } else {
                    $value = $type === 'commissions' && $column === 'applied_snapshot_percent'
                        ? ($row->effective_rate_units!==null?number_format($row->effective_rate_units/10000,4,'.',''):'')
                        : ($type === 'commissions' && $column === 'actual_percent_of_valid_bets'
                        ? ((int)($row->basis_stake_cents ?? 0) > 0 ? number_format(100 * (int)$row->amount_cents / (int)$row->basis_stake_cents, 4, '.', '') : '')
                        : (string) ($row->{$column} ?? ''));
                    }
                    if (str_ends_with($column, '_cents') && $value !== '') {
                        $value = number_format(((int) $value) / 100, 4, '.', '');
                    }
                    if ($value !== '' && preg_match('/^[\s\t\r\n]*[=+@-]/', $value) && !preg_match('/^-?\d+(\.\d+)?$/', $value)) $value = "'".$value;
                    $cells[] = $value;
                }
                fputcsv($handle, $cells);
            }
            fclose($handle);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
