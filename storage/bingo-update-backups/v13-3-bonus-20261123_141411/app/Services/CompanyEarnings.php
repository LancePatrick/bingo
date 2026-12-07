<?php

namespace App\Services;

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
        $agentPaid = (int) $round->commission_cents;
        $reserveAllocation = (int) $round->bonus_contribution_cents;
        $commissionBudget = isset($round->commission_budget_cents)
            ? (int)$round->commission_budget_cents
            : intdiv($cardStake * (int)($round->commission_pool_bp ?? 350), 10000);
        $ownerRetainedFromPool = max(0, $commissionBudget - $agentPaid);

        $stakes = $cardStake + $sideStake;
        $prizes = $patternPaid + $sidePaid + $rebates;
        $distributed = $prizes + $agentPaid;
        $grossBeforeReserve = $stakes - $distributed;
        $companyShare = $grossBeforeReserve - $reserveAllocation;

        // Bonus wins already draw on a separately allocated reserve; DO NOT subtract them here again.
        // This result is game contribution before salaries, operating costs, payment fees, taxes and cash reconciliation.
        return [
            'card_stakes_cents' => $cardStake,
            'side_stakes_cents' => $sideStake,
            'stakes_cents' => $stakes,
            'pattern_paid_cents' => $patternPaid,
            'side_paid_cents' => $sidePaid,
            'bonus_paid_cents' => $bonusPaid,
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
