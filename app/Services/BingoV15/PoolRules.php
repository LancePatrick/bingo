<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use InvalidArgumentException;

final class PoolRules
{
    public static function chanceBasisPoints(int $availablePoolCents, int $prizeCents, int $startBp = 100, int $stepBp = 100, int $maxBp = 7000): int
    {
        if ($prizeCents <= 0 || $availablePoolCents < 0 || $startBp < 0 || $stepBp < 0 || $maxBp > 10000 || $maxBp < $startBp) {
            throw new InvalidArgumentException('Invalid pool/probability parameters.');
        }
        if ($availablePoolCents < $prizeCents) {
            return 0;
        }
        $fundedMultiplesBeyondFirst = intdiv($availablePoolCents, $prizeCents) - 1;
        return min($maxBp, $startBp + $fundedMultiplesBeyondFirst * $stepBp);
    }

    public static function canFund(int $availablePoolCents, int $prizeCents, int $winnerCount = 1): bool
    {
        return $availablePoolCents >= 0 && $prizeCents > 0 && $winnerCount > 0
            && $availablePoolCents >= $prizeCents * $winnerCount;
    }

    public static function passesRandomChance(int $chanceBp): bool
    {
        if ($chanceBp < 0 || $chanceBp > 10000) {
            throw new InvalidArgumentException('Chance must be 0..10000 bp.');
        }
        return random_int(1, 10000) <= $chanceBp;
    }

    public static function reserveFromSharedPool(int $availablePoolCents, array $payoutsCents): array
    {
        if ($availablePoolCents < 0) {
            throw new InvalidArgumentException('Negative available balance.');
        }
        $required = 0;
        foreach ($payoutsCents as $amount) {
            if (!is_int($amount) || $amount < 0) {
                throw new InvalidArgumentException('Payout amount invalid.');
            }
            $required += $amount;
        }
        if ($required > $availablePoolCents) {
            throw new InvalidArgumentException('Insufficient prize pool; reject this payout batch.');
        }
        return ['reserved_cents' => $required, 'remaining_cents' => $availablePoolCents - $required];
    }
}
