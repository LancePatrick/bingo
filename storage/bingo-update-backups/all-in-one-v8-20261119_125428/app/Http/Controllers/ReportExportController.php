<?php

namespace App\Http\Controllers;

use App\Services\ReportingService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportExportController
{
    public function download(Request $request, ReportingService $reports, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['cards','sides','commissions','wallet','cash','transfers','rounds'], true), 404);
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin','agent'], true), 403);
        if ($type === 'rounds') abort_unless($actor->role === 'admin', 403);
        $filters = $reports->filters($request);
        $query = $reports->query($type, $request, $filters);
        $columns = match ($type) {
            'cards' => ['id','round_id','player_name','player_email','price_cents','state','pattern','winner','win_cents','bonus_prize_cents','rebate_cents','created_at'],
            'sides' => ['id','round_id','player_name','player_email','selected_number','stake_cents','payout_cents','state','created_at'],
            'commissions' => ['id','round_id','agent_name','agent_email','level','amount_cents','basis_stake_cents','actual_percent_of_valid_bets','basis_cards','created_at'],
            'wallet' => ['id','account_name','account_email','account_role','kind','delta_cents','balance_after_cents','reference','created_at'],
            'cash' => ['id','account_name','account_email','kind','amount_cents','status','channel','external_reference','processed_at','created_at'],
            'transfers' => ['id','agent_name','agent_email','player_name','player_email','amount_cents','reference','note','created_at'],
            'rounds' => ['id','state','mode','pattern','stake_cents','side_stake_cents','payout_cents','bonus_contribution_cents','bonus_payout_cents','rebate_cents','side_payout_cents','commission_cents','ball_count','winning_cards','settled_at','created_at'],
        };
        $name = 'bingo_'.$type.'_'.now()->format('Ymd_His').'.csv';
        return response()->streamDownload(function () use ($query, $columns, $type) {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, $columns);
            $idColumn = match ($type) {'wallet' => 'e.id','transfers' => 't.id','rounds' => 'r.id','cards' => 'c.id','sides' => 's.id',default => 'c.id'};
            foreach ($query->orderBy($idColumn)->cursor() as $row) {
                $cells = [];
                foreach ($columns as $column) {
                    $value = $type === 'commissions' && $column === 'actual_percent_of_valid_bets'
                        ? ((int)($row->basis_stake_cents ?? 0) > 0 ? number_format(100 * (int)$row->amount_cents / (int)$row->basis_stake_cents, 4, '.', '') : '')
                        : (string) ($row->{$column} ?? '');
                    if ($value !== '' && preg_match('/^[\s\t\r\n]*[=+@-]/', $value) && !preg_match('/^-?\d+(\.\d+)?$/', $value)) $value = "'".$value;
                    $cells[] = $value;
                }
                fputcsv($handle, $cells);
            }
            fclose($handle);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
