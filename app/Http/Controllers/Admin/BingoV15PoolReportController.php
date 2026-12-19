<?php

declare(strict_types=1);
namespace App\Http\Controllers\Admin;

use App\Services\BingoV15\PoolReportWithManualFunding;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pool report restricted to admin; no data mutations. */
final class BingoV15PoolReportController
{
    public function __invoke(Request $request, PoolReportWithManualFunding $report): View
    {
        abort_unless($request->user() && strtolower((string)$request->user()->role)==='admin',403);
        $filters = app(\App\Services\ReportingService::class)->filters($request);
        if (!$request->query->has('from') && !$request->query->has('to')) {
            $filters['from'] = $filters['to'] = now('Asia/Manila')->format('Y-m-d');
        }
        return view('admin.bingo-v15-pool-report',['report'=>$report->data($filters), 'filters'=>$filters]);
    }
}
