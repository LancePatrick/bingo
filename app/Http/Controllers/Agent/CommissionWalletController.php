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
        $commissionMovements = DB::table('agent_commission_balance_entries')
            ->where('agent_id', $agentId)->orderByDesc('id')->paginate(20, ['*'], 'commission_page');
        $withdrawalRequests = DB::table('cash_requests')
            ->where('user_id', $agentId)->where('kind', 'withdrawal')
            ->orderByDesc('id')->limit(15)->get();
        return view('agent.commission-wallet', compact('availableCents', 'walletCents', 'commissionMovements', 'withdrawalRequests'));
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
