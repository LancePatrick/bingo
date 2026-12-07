<?php

namespace App\Services;

/** Settlement reporting uses integer centavos. Bonus wins are paid from a previously allocated reserve. */
final class CompanyEarnings
{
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
        $stakes = $cardStake + $sideStake;
        // Reserve-funded bonus awards are reported as payouts and MUST NOT be deducted a second time.
        $companyShare = $stakes - $patternPaid - $sidePaid - $rebates - $agentPaid - $reserveAllocation;
        return [
            'stakes_cents' => $stakes,
            'pattern_paid_cents' => $patternPaid,
            'side_paid_cents' => $sidePaid,
            'bonus_paid_cents' => $bonusPaid,
            'rebates_cents' => $rebates,
            'agent_paid_cents' => $agentPaid,
            'reserve_allocated_cents' => $reserveAllocation,
            'company_share_cents' => $companyShare,
            'actual_company_percent' => $stakes > 0 ? round($companyShare / $stakes * 100, 4) : 0,
        ];
    }
}
