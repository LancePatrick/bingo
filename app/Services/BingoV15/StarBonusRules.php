<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use InvalidArgumentException;

final class StarBonusRules
{
    public static function eligibleIndices(array $card): array
    {
        if (count($card) !== 25) {
            throw new InvalidArgumentException('Expected a 25-cell card.');
        }
        $indices = [];
        foreach ($card as $index => $value) {
            if ($index !== 12 && is_int($value) && $value >= 1 && $value <= 75) {
                $indices[] = $index;
            }
        }
        return $indices;
    }

    public static function chooseStarIndex(array $card): int
    {
        $indices = self::eligibleIndices($card);
        if ($indices === []) {
            throw new InvalidArgumentException('Card has no eligible star numbers.');
        }
        return $indices[random_int(0, count($indices) - 1)];
    }

    public static function maybeChooseStarIndex(array $card, int $chancePercent = 50): ?int
    {
        if ($chancePercent < 0 || $chancePercent > 100) {
            throw new InvalidArgumentException('Star chance must be between 0 and 100 percent.');
        }
        if (random_int(1, 100) > $chancePercent) {
            return null;
        }
        return self::chooseStarIndex($card);
    }

    public static function triggered(array $card, int $starIndex, int $calledBall): bool
    {
        return PatternRules::starTriggered($card, $starIndex, $calledBall);
    }

    public static function chooseFundedBonus(int $remainingBudgetCents, int $minimumCents, int $maximumCents): ?int
    {
        if ($remainingBudgetCents < 0 || $minimumCents < 1 || $maximumCents < $minimumCents) {
            throw new InvalidArgumentException('Invalid funded Star Bonus budget.');
        }
        if ($remainingBudgetCents < $minimumCents) {
            return null;
        }
        return random_int($minimumCents, min($maximumCents, $remainingBudgetCents));
    }
}
