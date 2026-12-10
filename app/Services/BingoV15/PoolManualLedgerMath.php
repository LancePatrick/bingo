<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

/** Pure integer-cents reconciliation of interleaved settled rounds and manual pool credits. */
final class PoolManualLedgerMath
{
    /**
     * @param iterable<object> $roundRows Sorted by ascending bingo_v15_pool_movements.id
     * @param iterable<object> $manualRows Sorted by ascending bingo_v15_manual_pool_additions.id
     * @return array{initial_cents:int,manual_added_cents:int,balanced:bool}
     */
    public static function verify(int $currentCents, iterable $roundRows, iterable $manualRows): array
    {
        $rounds = [];
        $manualByRound = [];
        $knownIds = [0 => true];
        $netRounds = 0;
        $manualAdded = 0;
        $lastRoundId = 0;
        $lastManualId = 0;
        $valid = true;

        foreach ($roundRows as $row) {
            $id = (int) $row->id;
            if ($id <= $lastRoundId) $valid = false;
            $lastRoundId = $id;
            $knownIds[$id] = true;
            $netRounds += (int) $row->contribution_cents - (int) $row->pattern_paid_cents;
            $rounds[] = $row;
        }
        foreach ($manualRows as $row) {
            $id = (int) $row->id;
            if ($id <= $lastManualId) $valid = false;
            $lastManualId = $id;
            $manualAdded += (int) $row->amount_cents;
            $manualByRound[(int) $row->after_round_movement_id][] = $row;
        }
        $initial = $currentCents - $netRounds - $manualAdded;
        $balance = $initial;
        if ($initial < 0 || $currentCents < 0) $valid = false;

        $applyManual = static function (int $afterId) use (&$manualByRound, &$balance, &$valid): void {
            foreach ($manualByRound[$afterId] ?? [] as $row) {
                $amount = (int) $row->amount_cents;
                if ($amount <= 0 || (int) $row->balance_before_cents !== $balance ||
                    (int) $row->balance_after_cents !== $balance + $amount) {
                    $valid = false;
                }
                $balance += $amount;
            }
        };
        $applyManual(0);
        foreach ($rounds as $row) {
            $before = (int) $row->before_cents;
            $after = $before + (int) $row->contribution_cents - (int) $row->pattern_paid_cents;
            if ($before !== $balance || $after !== (int) $row->after_cents || $after < 0) $valid = false;
            $balance = $after;
            $applyManual((int) $row->id);
        }
        foreach (array_keys($manualByRound) as $id) {
            if (!isset($knownIds[(int) $id])) $valid = false;
        }
        if ($balance !== $currentCents) $valid = false;

        return ['initial_cents' => $initial, 'manual_added_cents' => $manualAdded, 'balanced' => $valid];
    }
}
