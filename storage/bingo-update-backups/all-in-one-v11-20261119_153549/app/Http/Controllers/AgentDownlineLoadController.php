<?php

namespace App\Http\Controllers;

use App\Services\AgentDownlineLoadService;
use App\Services\Money;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AgentDownlineLoadController
{
    public function store(Request $request, AgentDownlineLoadService $loads, WalletService $wallet)
    {
        abort_unless($request->user()->role === 'agent', 403);
        abort_unless(config('bingo.manual_load_enabled'), 403, 'Manual wallet operations are unavailable.');
        $data = $request->validate([
            'recipient_agent_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1', 'max:100000', 'regex:/^\d{1,6}(?:\.\d{1,2})?$/'],
            'request_key' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{16,64}$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $loads->transfer((int) $request->user()->id, (int) $data['recipient_agent_id'],
                Money::cents((string) $data['amount']), $data['request_key'], $data['note'] ?? null, $wallet);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }
        return redirect()->route('portal.section', 'load-management')->with('success', 'Direct agent wallet load completed and recorded in both wallets.');
    }
}
