<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use DateTimeImmutable;
use InvalidArgumentException;

final class RoundRules
{
    public static function nextDrawDue(string $previousCallAt, int $drawIntervalSeconds = 3): DateTimeImmutable
    {
        if ($drawIntervalSeconds < 1 || $drawIntervalSeconds > 60) {
            throw new InvalidArgumentException('Invalid draw interval.');
        }
        return (new DateTimeImmutable($previousCallAt))->modify('+' . $drawIntervalSeconds . ' seconds');
    }

    public static function shouldContinueWithoutBets(string $state, int $purchasedCards, bool $automatic): bool
    {
        if ($purchasedCards < 0) {
            throw new InvalidArgumentException('Negative card count.');
        }
        return $automatic && in_array($state, ['betting', 'drawing', 'settled'], true);
    }

    public static function eligibleCheckered(int $finishingSequence, int $lastEligible = 47): bool
    {
        return $finishingSequence > 0 && $finishingSequence <= $lastEligible;
    }
}
