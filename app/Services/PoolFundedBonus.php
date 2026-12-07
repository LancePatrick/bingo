<?php
namespace App\Services;
use DomainException;

/** Explicitly disclosed prize reserve for low-stake rounds, not a Bingo pattern win. */
final class PoolFundedBonus {
    public static function contribution(int $cardStakesCents, int $basisPoints): int {
        if ($cardStakesCents < 0 || $basisPoints < 0 || $basisPoints > 10000) {
            throw new DomainException('Invalid bonus pool allocation');
        }
        return intdiv($cardStakesCents * $basisPoints, 10000);
    }
    public static function fundedPrize(int $reserveCents, int $fixedPrizeCents, int $cards): int {
        if ($reserveCents < 0 || $fixedPrizeCents < 100 || $cards < 0) {
            throw new DomainException('Invalid funded bonus state');
        }
        return $cards > 0 && $reserveCents >= $fixedPrizeCents ? $fixedPrizeCents : 0;
    }
    public static function retainedBeforeOperatingCosts(int $stakesCents,int $commissionBudgetCents,int $bonusContributionCents): int {
        if($stakesCents < 0 || $commissionBudgetCents < 0 || $bonusContributionCents < 0 || $commissionBudgetCents + $bonusContributionCents > $stakesCents) {
            throw new DomainException('Funded bonus consumes unavailable stake');
        }
        return $stakesCents-$commissionBudgetCents-$bonusContributionCents;
    }
}
