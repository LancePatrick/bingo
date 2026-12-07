<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

final class CompanyCreditService
{
    public function credit(int $adminId, int $recipientId, int $amountCents, string $reference, ?string $note, WalletService $wallet): int
    {
        if ($amountCents < 100 || $amountCents > 100000000) {
            throw new DomainException('Company load must be between ₱1 and ₱1,000,000.');
        }
        $reference = trim($reference);
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{5,99}$/', $reference)) {
            throw new DomainException('Use a unique reference of 6–100 letters, numbers, dots, underscores or dashes.');
        }
        return DB::transaction(function () use ($adminId, $recipientId, $amountCents, $reference, $note, $wallet) {
            $admin = DB::table('users')->where('id', $adminId)->first();
            if (!$admin || $admin->role !== 'admin' || !$admin->is_active) {
                throw new DomainException('Administrator authorization required.');
            }
            $recipient = DB::table('users')->where('id', $recipientId)->first();
            if (!$recipient || !in_array($recipient->role, ['player', 'agent'], true) || !$recipient->is_active
                || ($recipient->role==='agent' && ((int)$recipient->agent_level!==1 || $recipient->parent_agent_id!==null))
                || ($recipient->role==='player' && $recipient->parent_agent_id!==null)) {
                throw new DomainException('Company can directly load only active Level 1 agents and direct (no-agent) players. Agents fund their own players.');
            }
            $key = 'companyload:'.hash('sha256', $reference);
            $existing = DB::table('wallet_entries')->where('reference', $key)->first();
            if ($existing) {
                $ownedId = DB::table('wallets')->where('id', $existing->wallet_id)->value('user_id');
                if ((int) $ownedId !== $recipientId || (int) $existing->delta_cents !== $amountCents || $existing->kind !== 'company_manual_credit') {
                    throw new DomainException('This company reference has already been used for a different load.');
                }
                return (int) $existing->id;
            }
            $wallet->adjust($recipientId, $amountCents, 'company_manual_credit', $key, $adminId);
            $entryId = (int) DB::table('wallet_entries')->where('reference', $key)->value('id');
            DB::table('audit_events')->insert([
                'actor_id' => $adminId, 'action' => 'company_manual_credit',
                'details' => json_encode([
                    'recipient_id' => $recipientId, 'recipient_role' => $recipient->role,
                    'amount_cents' => $amountCents, 'ledger_entry_id' => $entryId,
                    'reference' => $reference, 'note' => $note,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $entryId;
        }, 3);
    }
}
