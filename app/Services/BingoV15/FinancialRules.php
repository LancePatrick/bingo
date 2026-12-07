<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use InvalidArgumentException;

final class FinancialRules
{
    public static function allocation(int $stakeCents, array $rates = []): array
    {
        if ($stakeCents < 0) {
            throw new InvalidArgumentException('Stake cannot be negative.');
        }
        $rates += ['rtp_budget_bp' => 7000, 'company_bp' => 1000, 'agent_pool_bp' => 1000, 'base_pool_bp' => 1000];
        $sum = 0;
        // Allocation settings may also contain Star Bonus limits and feature flags.
        // Only the four financial basis-point fields belong in this total.
        foreach (['rtp_budget_bp', 'company_bp', 'agent_pool_bp', 'base_pool_bp'] as $name) {
            $rate = $rates[$name];
            if (!is_int($rate) || $rate < 0 || $rate > 10000) {
                throw new InvalidArgumentException('Allocation rates must be integers between 0 and 10000 bp.');
            }
            $sum += $rate;
        }
        if ($sum !== 10000) {
            throw new InvalidArgumentException('Allocation basis points must total exactly 10000.');
        }
        $totalUnits = $stakeCents * 100;
        $result = ['rtp_budget_units' => 0, 'company_units' => 0, 'agent_pool_units' => 0, 'base_pool_units' => 0];
        foreach (['company', 'agent_pool', 'base_pool'] as $name) {
            $result[$name . '_units'] = intdiv($totalUnits * $rates[$name . '_bp'], 10000);
        }
        $result['rtp_budget_units'] = $totalUnits - $result['company_units'] - $result['agent_pool_units'] - $result['base_pool_units'];
        $result['total_units'] = $totalUnits;
        return $result;
    }

    public static function starBudget(int $rtpBudgetUnits, int $starPercent = 50): array
    {
        if ($rtpBudgetUnits < 0 || $starPercent < 0 || $starPercent > 100) {
            throw new InvalidArgumentException('Invalid Star Bonus budget.');
        }
        $budget = intdiv($rtpBudgetUnits * $starPercent, 100);
        return ['star_max_units' => $budget, 'remaining_rtp_to_pool_units' => $rtpBudgetUnits - $budget];
    }

    public static function commission(int $agentPoolUnits, int $l1Bp = 1000, ?int $l2Bp = null, ?int $l3Bp = null, int $marginBp = 100, int $agentBudgetBp = 1000): array
    {
        if ($agentPoolUnits < 0 || $marginBp < 1 || $agentBudgetBp < 0 || $agentBudgetBp > 10000 || $l1Bp < 0 || $l1Bp > $agentBudgetBp) {
            throw new InvalidArgumentException('Invalid top-level commission setting.');
        }
        if ($l3Bp !== null && $l2Bp === null) {
            throw new InvalidArgumentException('L3 cannot exist without L2.');
        }
        if ($l2Bp !== null && ($l2Bp < 0 || $l2Bp > $l1Bp - $marginBp)) {
            throw new InvalidArgumentException('L2 must leave the required margin for L1.');
        }
        if ($l3Bp !== null && ($l3Bp < 0 || $l3Bp > $l2Bp - $marginBp)) {
            throw new InvalidArgumentException('L3 must leave the required margin for L2.');
        }
        if ($agentBudgetBp === 0 && $agentPoolUnits !== 0) {
            throw new InvalidArgumentException('Zero commission budget cannot have available funds.');
        }
        $actualL1Bp = $l1Bp - ($l2Bp ?? 0);
        $actualL2Bp = $l2Bp === null ? 0 : $l2Bp - ($l3Bp ?? 0);
        $actualL3Bp = $l3Bp ?? 0;
        $result = [
            'l1_actual_bp' => $actualL1Bp,
            'l2_actual_bp' => $actualL2Bp,
            'l3_actual_bp' => $actualL3Bp,
            'l1_units' => $agentBudgetBp === 0 ? 0 : intdiv($agentPoolUnits * $actualL1Bp, $agentBudgetBp),
            'l2_units' => $agentBudgetBp === 0 ? 0 : intdiv($agentPoolUnits * $actualL2Bp, $agentBudgetBp),
            'l3_units' => $agentBudgetBp === 0 ? 0 : intdiv($agentPoolUnits * $actualL3Bp, $agentBudgetBp),
        ];
        $result['unallocated_units'] = $agentPoolUnits - $result['l1_units'] - $result['l2_units'] - $result['l3_units'];
        $result['total_units'] = $agentPoolUnits;
        return $result;
    }

    public static function snapshot(array $settings, int $version, string $effectiveAt): array
    {
        if ($version < 1 || $effectiveAt === '') {
            throw new InvalidArgumentException('A version and effective timestamp are required.');
        }
        self::sortRecursively($settings);
        return [
            'version' => $version,
            'effective_at' => $effectiveAt,
            'settings' => $settings,
            'sha256' => hash('sha256', json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)),
        ];
    }

    private static function sortRecursively(array &$items): void
    {
        ksort($items);
        foreach ($items as &$value) {
            if (is_array($value)) {
                self::sortRecursively($value);
            }
        }
    }

    public static function toPesos(int $units): string
    {
        $abs = abs($units);
        return ($units < 0 ? '-' : '') . intdiv($abs, 10000) . '.' . str_pad((string) ($abs % 10000), 4, '0', STR_PAD_LEFT);
    }
}
