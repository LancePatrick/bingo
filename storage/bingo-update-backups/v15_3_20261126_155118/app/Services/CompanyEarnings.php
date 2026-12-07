<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only settled-round reporting. All amounts are integer centavos; only percentages use decimals. */
final class CompanyEarnings
{
    public static function percent(int $partCents, int $totalCents): int|float
    {
        return $totalCents > 0 ? round($partCents * 100 / $totalCents, 4) : 0;
    }

    public static function round(object $round): array
    {
        $cardStake = (int) $round->stake_cents;
        $sideStake = (int) $round->side_stake_cents;
        $patternPaid = (int) $round->payout_cents;
        $sidePaid = (int) $round->side_payout_cents;
        $rebates = (int) $round->rebate_cents;
        $bonusPaid = (int) $round->bonus_payout_cents;
        $patternBonusPaid = (int)($round->pattern_bonus_payout_cents ?? 0);
        $agentPaid = (int) $round->commission_cents;
        $reserveAllocation = (int) $round->bonus_contribution_cents;
        $commissionBudget = isset($round->commission_budget_cents)
            ? (int)$round->commission_budget_cents
            : intdiv($cardStake * (int)($round->commission_pool_bp ?? 350), 10000);
        $ownerRetainedFromPool = max(0, $commissionBudget - $agentPaid);

        $stakes = $cardStake + $sideStake;
        $prizes = $patternPaid + $sidePaid + $rebates;
        // Old rounds lack movement records and retain their historic accounting.
        // For new six-pattern rounds, reserved allocations are expenses even when
        // carried forward; never deduct a previous reserve-funded win twice.
        $patternReserved = $patternPaid;
        if(isset($round->pattern_pool_reserved_cents)) {
            $patternReserved=(int)$round->pattern_pool_reserved_cents;
        } elseif(isset($round->id) && Schema::hasTable('bingo_pattern_pool_movements')
            && DB::table('bingo_pattern_pool_movements')->where('round_id',$round->id)->exists()) {
            $patternReserved=(int)DB::table('bingo_pattern_pool_movements')
                ->where('round_id',$round->id)->sum('allocated_cents');
        }
        $recognizedPrizeCost = $patternReserved + $sidePaid + $rebates;
        $distributed = $prizes + $agentPaid; // Actual cash payments only.
        $grossBeforeReserve = $stakes - $recognizedPrizeCost - $agentPaid;
        $companyShare = $grossBeforeReserve - $reserveAllocation;

        // Bonus wins already draw on a separately allocated reserve; DO NOT subtract them here again.
        // This result is game contribution before salaries, operating costs, payment fees, taxes and cash reconciliation.
        return [
            'card_stakes_cents' => $cardStake,
            'side_stakes_cents' => $sideStake,
            'stakes_cents' => $stakes,
            'pattern_paid_cents' => $patternPaid,
            'pattern_allocated_cents' => $patternReserved,
            'recognized_prize_cost_cents' => $recognizedPrizeCost,
            'side_paid_cents' => $sidePaid,
            'bonus_paid_cents' => $bonusPaid,
            'pattern_bonus_paid_cents' => $patternBonusPaid,
            'total_player_cash_payouts_cents' => $prizes + $bonusPaid + $patternBonusPaid,
            'rebates_cents' => $rebates,
            'player_payouts_cents' => $prizes,
            'agent_paid_cents' => $agentPaid,
            'commission_budget_cents' => $commissionBudget,
            'company_retained_commission_pool_cents' => $ownerRetainedFromPool,
            'company_non_commission_share_cents' => $companyShare - $ownerRetainedFromPool,
            'distributed_cents' => $distributed,
            'gross_before_reserve_cents' => $grossBeforeReserve,
            'reserve_allocated_cents' => $reserveAllocation,
            'company_share_cents' => $companyShare,
            'actual_company_percent' => self::percent($companyShare, $stakes),
            'player_payout_percent' => self::percent($prizes, $stakes),
            'pattern_allocation_percent' => self::percent($patternReserved, $stakes),
            'agent_commission_percent' => self::percent($agentPaid, $stakes),
            'commission_budget_percent' => self::percent($commissionBudget, $stakes),
            'company_retained_commission_percent' => self::percent($ownerRetainedFromPool, $stakes),
            'reserve_allocation_percent' => self::percent($reserveAllocation, $stakes),
            'gross_before_reserve_percent' => self::percent($grossBeforeReserve, $stakes),
            'card_stakes_percent' => self::percent($cardStake, $stakes),
            'side_stakes_percent' => self::percent($sideStake, $stakes),
        ];
    }
}
