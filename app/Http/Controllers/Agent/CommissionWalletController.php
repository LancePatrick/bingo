<?php
namespace App\Http\Controllers\Agent;

use App\Services\AgentCommissionBalanceService;
use App\Services\Money;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CommissionWalletController
{
    public function index(Request $request, AgentCommissionBalanceService $commissions, WalletService $wallet)
    {
        abort_unless($request->user()->role === 'agent', 403);
        $agentId = (int) $request->user()->id;
        $availableCents = $commissions->balance($agentId);
        $walletCents = $wallet->balance($agentId);
        $reporting = app(\App\Services\ReportingService::class);
        $filters = $reporting->filters($request);
        $commissionMovements = $reporting->dates(DB::table('agent_commission_balance_entries')
            ->where('agent_id', $agentId), 'created_at', $filters)->orderByDesc('id')->paginate(20, ['*'], 'commission_page')->withQueryString();
        $withdrawalRequests = $reporting->dates(DB::table('cash_requests')
            ->where('user_id', $agentId)->where('kind', 'withdrawal'), 'created_at', $filters)
            ->orderByDesc('id')->limit(15)->get();
        $commissionPeriodSummary = [];
        foreach (\App\Services\ReportingService::summaryPeriods($filters) as $period => $range) {
            $commissionPeriodSummary[$period] = (int) $reporting->dates(DB::table('agent_commissions')->where('agent_id', $agentId), 'created_at', $range)->sum('amount_cents');
        }
        return view('agent.commission-wallet', compact('availableCents', 'walletCents', 'commissionMovements', 'withdrawalRequests', 'commissionPeriodSummary', 'filters'));
    }

    public function convert(Request $request, AgentCommissionBalanceService $commissions, WalletService $wallet)
    {
        abort_unless($request->user()->role === 'agent', 403);
        $data = $request->validate([
            'amount' => ['required', 'regex:/^\d{1,7}(?:\.\d{1,2})?$/D'],
            'request_token' => ['required', 'uuid'],
        ]);
        try {
            $amountCents = Money::cents($data['amount']);
            $commissions->convertToWallet((int) $request->user()->id, $amountCents, $data['request_token'], $wallet);
        } catch (DomainException|\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }
        return redirect()->route('agent.commission.wallet')->with('success', 'Commission converted to your wallet successfully.');
    }
}
