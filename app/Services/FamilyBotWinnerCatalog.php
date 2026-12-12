<?php

namespace App\Services;

use App\Services\BingoV15\BingoV15Live;
use App\Services\BingoV15\FinancialRules;
use App\Services\BingoV15\PoolRules;
use Illuminate\Support\Facades\DB;

/**
 * Presentation-only family bot winners.
 *
 * Bot appearance follows the same configured pool-funded probability curve used
 * by the v15 game (initial chance -> increase per funded prize multiple -> max),
 * but bot entries NEVER write to settlement, wallets, commissions, pool ledgers,
 * bets, payouts, or cashout records. Real qualifying player winners always have
 * priority in the configured per-pattern Max Winners slots.
 */
final class FamilyBotWinnerCatalog
{
    private const PATTERNS = ['corners', 'line', 'x', 'checkered', 'plus', 'blackout'];

    public function forRound(object $round): array
    {
        if ((string) ($round->pattern ?? '') !== 'all' || (int) ($round->payout_rule_version ?? 1) !== 3) {
            return [];
        }

        $roundId = (int) $round->id;
        if ($roundId < 1) {
            return [];
        }

        $settings = BingoV15Live::snapshot($round);
        $prizes = (array) ($settings['prizes_cents'] ?? []);
        $caps = (array) ($settings['pattern_max_winners'] ?? []);
        $probability = (array) ($settings['probability'] ?? []);

        $winnerPatterns = DB::table('bingo_pattern_winners')
            ->where('round_id', $roundId)
            ->pluck('pattern')
            ->map(static fn ($pattern) => (string) $pattern)
            ->all();

        $realCounts = [];
        foreach ($winnerPatterns as $pattern) {
            $realCounts[$pattern] = ($realCounts[$pattern] ?? 0) + 1;
        }

        // For a settled historical round, use its recorded pre-settlement pool.
        // For the active round, use the current authoritative shared-pool balance.
        $movementBefore = DB::table('bingo_v15_pool_movements')
            ->where('round_id', $roundId)
            ->value('before_cents');
        $basePool = $movementBefore !== null
            ? (int) $movementBefore
            : (int) (DB::table('bingo_v15_shared_pool')->where('id', 1)->value('balance_cents') ?? 0);

        $allocation = FinancialRules::allocation((int) ($round->stake_cents ?? 0), (array) ($settings['allocation'] ?? []));
        $companyCents = intdiv((int) $allocation['company_units'], 100);
        $agentCents = intdiv((int) $allocation['agent_pool_units'], 100);
        $baseCents = intdiv((int) $allocation['base_pool_units'], 100);
        $rtpCents = (int) ($round->stake_cents ?? 0) - $companyCents - $agentCents - $baseCents;
        $starMaxPercent = (int) ($settings['allocation']['star_max_percent_of_rtp_budget'] ?? 50);
        $maxStarCents = intdiv(max(0, $rtpCents) * $starMaxPercent, 100);
        $guaranteedContribution = max(0, $rtpCents - $maxStarCents + $baseCents);
        $reservedForRealWinners = BingoV15Live::committedPrizeCents($winnerPatterns, $prizes);
        $available = max(0, $basePool + $guaranteedContribution - $reservedForRealWinners);

        $startBp = (int) ($probability['initial_bp'] ?? 100);
        $stepBp = (int) ($probability['increase_bp_per_funded_prize_multiple'] ?? 100);
        $maxBp = (int) ($probability['maximum_bp'] ?? 7000);

        $results = [];
        foreach (self::PATTERNS as $patternIndex => $pattern) {
            if (!isset($prizes[$pattern])) {
                continue;
            }

            $prize = (int) $prizes[$pattern];
            if ($prize <= 0) {
                continue;
            }

            $cap = max(1, min(20, (int) ($caps[$pattern] ?? 1)));
            $realCount = (int) ($realCounts[$pattern] ?? 0);
            $vacancies = max(0, $cap - $realCount);
            if ($vacancies === 0) {
                continue;
            }

            // Family-game DISPLAY probability only. The real-player pool chance
            // remains authoritative for settlement. Bot display chance is the
            // complement of that chance: when player chance is 70%, bot display
            // chance is 30%; when player chance is 0%, bot display chance is 100%.
            // Real winners are counted first, so real + bot display rows never
            // exceed the configured Max Winners for the pattern.
            $playerChanceBp = $available >= $prize
                ? PoolRules::chanceBasisPoints($available, $prize, $startBp, $stepBp, $maxBp)
                : 0;
            $playerChanceBp = max(0, min(10000, $playerChanceBp));

            // Family display rule: bot chance is the complement of the configured
            // player pool chance. Once a round is settled, if a pattern has no
            // real qualified winner at all, fill its vacant display slots with bots
            // so the final result is never empty for that pattern. This does not
            // create a financial winner or settlement row.
            $settledWithoutRealWinner = (string) ($round->state ?? '') === 'settled' && $realCount === 0;
            $chanceBp = $settledWithoutRealWinner ? 10000 : (10000 - $playerChanceBp);
            if ($chanceBp <= 0) {
                continue;
            }

            $roll = self::stableRoll($roundId, $pattern, 0);
            if ($roll > $chanceBp) {
                continue;
            }

            for ($slot = 0; $slot < $vacancies; $slot++) {
                $seed = $roundId + (($patternIndex + 1) * 101) + ($slot * 1009);
                $winner = DemoWinnerCatalog::forRound($seed, $pattern);
                $winner['round_id'] = $roundId;
                $winner['card_id'] = 990000000 + ($roundId * 100) + ($patternIndex * 10) + $slot;
                $winner['prize_cents'] = $prize;
                $winner['display_only'] = true;
                $winner['bot'] = true;
                $winner['slot'] = $slot;
                $results[] = $winner;
            }
        }

        return $results;
    }

    /** Stable per-round roll so bot rows do not flicker between /api/state polls. */
    private static function stableRoll(int $roundId, string $pattern, int $slot): int
    {
        $hex = substr(hash('sha256', "family-bot|{$roundId}|{$pattern}|{$slot}"), 0, 8);
        return ((int) hexdec($hex) % 10000) + 1;
    }
}
