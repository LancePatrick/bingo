<?php

declare(strict_types=1);
namespace App\Http\Controllers\Admin;

use App\Services\BingoV15\PoolAccountingReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pool report restricted to admin; no data mutations. */
final class BingoV15PoolReportController
{
    public function __invoke(Request $request, PoolAccountingReport $report): View
    {
        abort_unless($request->user() && strtolower((string)$request->user()->role)==='admin',403);
        return view('admin.bingo-v15-pool-report',['report'=>$report->data()]);
    }
}
