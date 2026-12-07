<?php

declare(strict_types=1);
namespace App\Services\BingoV15;

/** Read-only breakdown for a settled, immutable V15 round. All values are centavos. */
final class PoolMovementMath
{
    public static function breakdown(int $stakeCents, array $settings, int $starPaidCents, int $recordedContributionCents): array
    {
        if ($stakeCents < 0 || $starPaidCents < 0 || $recordedContributionCents < 0) {
            throw new \InvalidArgumentException('Pool amounts cannot be negative.');
        }
        if (!isset($settings['allocation']) || !is_array($settings['allocation'])) {
            throw new \InvalidArgumentException('Historical allocation snapshot missing.');
        }
        $rates=$settings['allocation'];
        $allocation=FinancialRules::allocation($stakeCents,$rates);
        // Mirror BingoV15Live::settle exactly. Never add the 70% RTP budget twice.
        $company=intdiv($allocation['company_units'],100);
        $agent=intdiv($allocation['agent_pool_units'],100);
        $base=intdiv($allocation['base_pool_units'],100);
        $rtp=$stakeCents-$company-$agent-$base;
        $starPercent=$rates['star_max_percent_of_rtp_budget']??null;
        if (!is_int($starPercent) || $starPercent<0 || $starPercent>100) {
            throw new \InvalidArgumentException('Invalid historical Star Bonus cap.');
        }
        $starBudget=intdiv($rtp*$starPercent,100);
        $rtpWithoutStarBudget=$rtp-$starBudget;
        $unspentStarBudget=$starBudget-$starPaidCents;
        $expectedContribution=$rtpWithoutStarBudget+$unspentStarBudget+$base;
        return [
            'rtp_budget_cents'=>$rtp,
            'rtp_non_star_to_pool_cents'=>$rtpWithoutStarBudget,
            'star_budget_cents'=>$starBudget,
            'unspent_star_to_pool_cents'=>$unspentStarBudget,
            'star_paid_cents'=>$starPaidCents,
            'base_pool_cents'=>$base,
            'expected_contribution_cents'=>$expectedContribution,
            'recorded_contribution_cents'=>$recordedContributionCents,
            'balanced'=>$expectedContribution===$recordedContributionCents && $unspentStarBudget>=0,
        ];
    }
}
