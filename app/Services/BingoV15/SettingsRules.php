<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use InvalidArgumentException;

final class SettingsRules
{
    private const PATTERNS = ['corners', 'line', 'x', 'checkered', 'plus', 'blackout'];

    public static function validate(array $config): void
    {
        foreach (['betting_seconds', 'draw_interval_seconds', 'checkered_last_eligible_ball', 'draw_count_limit'] as $key) {
            if (!isset($config[$key]) || !is_int($config[$key]) || $config[$key] < 1) {
                throw new InvalidArgumentException('Invalid: ' . $key);
            }
        }
        if ($config['betting_seconds'] < 30 || $config['betting_seconds'] > 300 || $config['draw_interval_seconds'] > 60) {
            throw new InvalidArgumentException('Betting/draw timing is outside allowed limits.');
        }
        if ($config['checkered_last_eligible_ball'] > $config['draw_count_limit'] || $config['draw_count_limit'] > 75) {
            throw new InvalidArgumentException('The Checkered cutoff must be within the 75-ball draw.');
        }
        if (($config['single_pool'] ?? false) !== true) {
            throw new InvalidArgumentException('Bingo V15 uses one shared prize pool.');
        }
        if (($config['features']['lucky_ball_enabled'] ?? true) !== false || ($config['features']['star_bonus_enabled'] ?? false) !== true) {
            throw new InvalidArgumentException('Lucky Ball must be disabled and Star Bonus enabled.');
        }
        foreach (self::PATTERNS as $pattern) {
            $prize = $config['prizes_cents'][$pattern] ?? null;
            $winners = $config['pattern_max_winners'][$pattern] ?? null;
            if (!is_int($prize) || $prize < 100 || $prize > 1000000000 || !is_int($winners) || $winners < 1 || $winners > 20) {
                throw new InvalidArgumentException('Invalid prize/max winners for ' . $pattern);
            }
        }
        $allocation = $config['allocation'] ?? [];
        foreach (['rtp_budget_bp','company_bp','agent_pool_bp','base_pool_bp'] as $name) {
            if (!isset($allocation[$name]) || !is_int($allocation[$name]) || $allocation[$name] < 0 || $allocation[$name] > 10000) {
                throw new InvalidArgumentException('Invalid percentage allocation for ' . $name);
            }
        }
        $totalBp = $allocation['rtp_budget_bp'] + $allocation['company_bp'] + $allocation['agent_pool_bp'] + $allocation['base_pool_bp'];
        if ($totalBp !== 10000) {
            throw new InvalidArgumentException('RTP/company/agent/pool must add up to exactly 100%.');
        }
        $bonusPercent = $allocation['star_max_percent_of_rtp_budget'] ?? null;
        if (!is_int($bonusPercent) || $bonusPercent < 0 || $bonusPercent > 100) {
            throw new InvalidArgumentException('Star bonus budget percentage must be 0..100.');
        }
        $commission = $config['commission'] ?? [];
        $agentMaxBp = $allocation['agent_pool_bp'];
        if (!is_int($commission['level1_default_bp'] ?? null) || $commission['level1_default_bp'] < 0
            || $commission['level1_default_bp'] > $agentMaxBp || $commission['level1_default_bp'] > ($commission['level1_max_bp'] ?? -1)) {
            throw new InvalidArgumentException('L1 default commission exceeds the available agent pool/cap.');
        }
        if (!is_int($commission['level1_max_bp'] ?? null) || $commission['level1_max_bp'] < 0 || $commission['level1_max_bp'] > $agentMaxBp) {
            throw new InvalidArgumentException('L1 max exceeds configured agent allocation.');
        }
        if (!is_int($commission['minimum_parent_margin_bp'] ?? null) || $commission['minimum_parent_margin_bp'] < 100) {
            throw new InvalidArgumentException('Parent must retain at least 1 percentage point.');
        }
        $probability = $config['probability'] ?? [];
        foreach (['initial_bp','increase_bp_per_funded_prize_multiple','maximum_bp'] as $name) {
            if (!is_int($probability[$name] ?? null) || $probability[$name] < 0 || $probability[$name] > 10000) {
                throw new InvalidArgumentException('Invalid probability rate: ' . $name);
            }
        }
        if ($probability['initial_bp'] > $probability['maximum_bp']) {
            throw new InvalidArgumentException('Starting win probability exceeds maximum.');
        }
    }
}
