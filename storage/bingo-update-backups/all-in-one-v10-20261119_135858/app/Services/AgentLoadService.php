<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

final class AgentLoadService
{
    public function transfer(int $agentId, int $playerId, int $amountCents, string $requestKey, ?string $note, WalletService $wallet): int
    {
        if ($amountCents < 100 || $amountCents > 10000000) {
            throw new DomainException('Agent load must be between ₱1 and ₱100,000.');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $requestKey)) {
            throw new DomainException('Invalid transfer request key.');
        }
        return DB::transaction(function () use ($agentId, $playerId, $amountCents, $requestKey, $note, $wallet) {
            $agent = DB::table('users')->where('id', $agentId)->lockForUpdate()->first();
            $player = DB::table('users')->where('id', $playerId)->lockForUpdate()->first();
            $existing = DB::table('agent_load_transfers')->where('request_key', $requestKey)->first();
            if ($existing) {
                if ((int) $existing->agent_id !== $agentId || (int) $existing->player_id !== $playerId || (int) $existing->amount_cents !== $amountCents) {
                    throw new DomainException('Transfer reference already used with different details.');
                }
                return (int) $existing->id;
            }
            if (!$agent || $agent->role !== 'agent' || !$agent->is_active || !$player || $player->role !== 'player' || !$player->is_active) {
                throw new DomainException('Active agent and player accounts are required.');
            }
            if ((int) $player->parent_agent_id !== $agentId) {
                throw new DomainException('You may load only players directly registered under your agent account.');
            }
            $ref = 'agentload:' . $requestKey;
            $wallet->adjust($agentId, -$amountCents, 'agent_player_load_debit', $ref . ':debit', $agentId);
            $wallet->adjust($playerId, $amountCents, 'agent_player_load_credit', $ref . ':credit', $agentId);
            $id = DB::table('agent_load_transfers')->insertGetId([
                'agent_id' => $agentId, 'player_id' => $playerId, 'amount_cents' => $amountCents,
                'request_key' => $requestKey, 'reference' => $ref, 'note' => $note,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('audit_events')->insert([
                'actor_id' => $agentId, 'action' => 'agent_player_loaded',
                'details' => json_encode(['transfer_id' => $id, 'player_id' => $playerId, 'amount_cents' => $amountCents]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $id;
        }, 3);
    }
}
