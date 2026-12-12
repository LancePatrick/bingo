<?php
namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Commission earnings earned AFTER this feature's migration are held here until
 * the agent chooses to convert them to wallet funds. Earlier settled commissions
 * were already paid to wallets and are NEVER imported/credited again.
 */
final class AgentCommissionBalanceService
{
    public function balance(int $agentId): int
    {
        return (int) (DB::table('agent_commission_balances')
            ->where('agent_id', $agentId)->value('available_cents') ?? 0);
    }

    public function accrue(int $agentId, int $amountCents, string $reference): int
    {
        if ($agentId <= 0 || $amountCents <= 0 || $amountCents > 100000000000) {
            throw new DomainException('Invalid agent commission credit.');
        }
        if (strlen($reference) > 130) {
            throw new DomainException('Commission reference is too long.');
        }
        return DB::transaction(function () use ($agentId, $amountCents, $reference): int {
            $prior = DB::table('agent_commission_balance_entries')->where('reference', $reference)->first();
            if ($prior) {
                if ((int) $prior->agent_id !== $agentId || (int) $prior->delta_cents !== $amountCents || $prior->kind !== 'earned') {
                    throw new DomainException('Commission reference conflict.');
                }
                return (int) $prior->balance_after_cents;
            }
            DB::table('agent_commission_balances')->insertOrIgnore([
                'agent_id' => $agentId, 'available_cents' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $account = DB::table('agent_commission_balances')->where('agent_id', $agentId)->lockForUpdate()->first();
            if (!$account) throw new DomainException('Agent commission balance missing.');
            $next = (int) $account->available_cents + $amountCents;
            if ($next < 0) throw new DomainException('Commission balance overflow.');
            DB::table('agent_commission_balances')->where('id', $account->id)
                ->update(['available_cents' => $next, 'updated_at' => now()]);
            DB::table('agent_commission_balance_entries')->insert([
                'agent_id' => $agentId, 'kind' => 'earned', 'delta_cents' => $amountCents,
                'balance_after_cents' => $next, 'reference' => $reference,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $next;
        }, 3);
    }

    /** Idempotent commission-to-own-wallet transfer, atomic across BOTH ledgers. */
    public function convertToWallet(int $agentId, int $amountCents, string $requestToken, WalletService $wallet): void
    {
        if ($agentId <= 0 || $amountCents < 1 || $amountCents > 100000000) {
            throw new DomainException('Conversion amount must be from ₱0.01 to ₱1,000,000.');
        }
        if (!preg_match('/^[a-f0-9-]{36}$/i', $requestToken)) {
            throw new DomainException('Invalid conversion request.');
        }
        $ref = 'commission-convert:' . strtolower($requestToken);
        DB::transaction(function () use ($agentId, $amountCents, $ref, $wallet): void {
            $previous = DB::table('agent_commission_balance_entries')->where('reference', $ref)->first();
            if ($previous) {
                if ((int) $previous->agent_id !== $agentId || (int) $previous->delta_cents !== -$amountCents || $previous->kind !== 'converted') {
                    throw new DomainException('Conversion token has already been used.');
                }
                // The wallet credit and commission debit committed in a single transaction.
                return;
            }
            $account = DB::table('agent_commission_balances')->where('agent_id', $agentId)
                ->lockForUpdate()->first();
            if (!$account || (int) $account->available_cents < $amountCents) {
                throw new DomainException('Insufficient unconverted commission balance.');
            }
            $next = (int) $account->available_cents - $amountCents;
            DB::table('agent_commission_balances')->where('id', $account->id)
                ->update(['available_cents' => $next, 'updated_at' => now()]);
            DB::table('agent_commission_balance_entries')->insert([
                'agent_id' => $agentId, 'kind' => 'converted', 'delta_cents' => -$amountCents,
                'balance_after_cents' => $next, 'reference' => $ref,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $wallet->adjust($agentId, $amountCents, 'commission_conversion', 'wallet:' . $ref, $agentId);
            DB::table('audit_events')->insert([
                'actor_id' => $agentId, 'action' => 'commission_converted_to_wallet',
                'details' => json_encode(['amount_cents' => $amountCents, 'reference' => $ref]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }
}
