<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

final class AgentDownlineLoadService
{
    public function transfer(int $senderId, int $recipientId, int $amountCents, string $requestKey, ?string $note, WalletService $wallet): int
    {
        if ($amountCents < 100 || $amountCents > 10000000) {
            throw new DomainException('Load amount must be between ₱1 and ₱100,000.');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/D', $requestKey)) {
            throw new DomainException('Invalid transfer request key.');
        }
        if ($senderId === $recipientId) {
            throw new DomainException('Cannot transfer to your own account.');
        }

        return DB::transaction(function () use ($senderId, $recipientId, $amountCents, $requestKey, $note, $wallet) {
            $prior = DB::table('agent_downline_load_transfers')->where('request_key', $requestKey)->first();
            if ($prior) {
                if ((int) $prior->agent_id !== $senderId || (int) $prior->recipient_agent_id !== $recipientId || (int) $prior->amount_cents !== $amountCents) {
                    throw new DomainException('This transfer reference was used for another transfer.');
                }
                return (int) $prior->id;
            }

            $sender = DB::table('users')->where('id', $senderId)->lockForUpdate()->first();
            $recipient = DB::table('users')->where('id', $recipientId)->lockForUpdate()->first();
            if (!$sender || !$recipient || $sender->role !== 'agent' || $recipient->role !== 'agent'
                || !$sender->is_active || !$recipient->is_active
                || (int) $sender->agent_level >= 3
                || (int) $recipient->parent_agent_id !== $senderId
                || (int) $recipient->agent_level !== (int) $sender->agent_level + 1) {
                throw new DomainException('Only an active directly sponsored next-level agent can receive a load.');
            }

            $ref = 'agentdownline:' . $requestKey;
            $wallet->adjust($senderId, -$amountCents, 'agent_downline_load_debit', $ref . ':debit', $senderId);
            $wallet->adjust($recipientId, $amountCents, 'agent_downline_load_credit', $ref . ':credit', $senderId);
            $id = DB::table('agent_downline_load_transfers')->insertGetId([
                'agent_id' => $senderId,
                'recipient_agent_id' => $recipientId,
                'amount_cents' => $amountCents,
                'request_key' => $requestKey,
                'reference' => $ref,
                'note' => $note,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('audit_events')->insert([
                'actor_id' => $senderId,
                'action' => 'agent_downline_loaded',
                'details' => json_encode(['transfer_id' => $id, 'recipient_agent_id' => $recipientId, 'amount_cents' => $amountCents], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return $id;
        }, 3);
    }
}
