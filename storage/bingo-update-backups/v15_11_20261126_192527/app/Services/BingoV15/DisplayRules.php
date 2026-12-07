<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

final class DisplayRules
{
    public static function maskedWinnerName(string $firstName, string $lastName): string
    {
        $firstName = trim(preg_replace('/\s+/u', ' ', $firstName) ?? '');
        return $firstName === '' ? 'Player *******' : $firstName . ' *******';
    }

    public static function canPublishOfficialResult(string $roundState, bool $alreadyPublished): bool
    {
        return $roundState === 'settled' && !$alreadyPublished;
    }

    public static function currentRoundWinner(array $winner, int $currentRoundId): bool
    {
        return (int) ($winner['round_id'] ?? 0) === $currentRoundId
            && !empty($winner['verified']) && !empty($winner['paid'])
            && (int) ($winner['prize_cents'] ?? 0) > 0;
    }
}
