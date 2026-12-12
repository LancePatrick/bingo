<?php

namespace App\Console\Commands;

use App\Services\BingoPatternPrizes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Read-only diagnosis; does not reset rounds, balances, or historical records. */
final class BingoDoctor extends Command
{
    protected $signature = 'bingo:doctor {--strict : Fail on missing schema and broken game-state dependencies}';
    protected $description = 'Check Bingo API dependencies, bet configuration, wallet records and round scheduler health';

    public function handle(): int
    {
        $errors = 0;
        $warn = function (string $message): void {
            $this->warn('WARNING: '.$message);
        };
        $error = function (string $message) use (&$errors): void {
            $errors++;
            $this->error('ERROR: '.$message);
        };

        $this->info('BINGO READ-ONLY DIAGNOSTICS');
        try {
            DB::connection()->getPdo();
            $this->info('Database: connected');
        } catch (Throwable $exception) {
            $error('Cannot connect to configured database: '.$exception->getMessage());
            return self::FAILURE;
        }

        $schema = [
            'users' => ['role', 'is_active'],
            'wallets' => ['user_id', 'balance_cents'],
            'wallet_entries' => ['wallet_id', 'delta_cents', 'reference'],
            'bingo_settings' => ['key', 'value'],
            'bingo_rounds' => ['state', 'mode', 'pattern', 'pattern_weights_bp', 'payout_rule_version', 'pattern_bonus_payout_cents', 'betting_ends_at', 'next_draw_at', 'card_price_cents', 'draw_seconds', 'cancelled_at'],
            'bingo_cards' => ['round_id', 'numbers', 'commission_context', 'bonus_prize_cents'],
            'bingo_draws' => ['round_id', 'sequence', 'number'],
            'bingo_pattern_winners' => ['round_id', 'card_id', 'pattern', 'amount_cents'],
            'bingo_pattern_pool_balances' => ['pattern','balance_cents','allocated_cents','paid_cents'],
            'bingo_v15_shared_pool'=>['balance_cents','legacy_imported_at'],
            'bingo_v15_pattern_attempts'=>['round_id','pattern','chance_bp','rolled'],
            'bingo_v15_star_wins'=>['round_id','card_id','amount_cents'],
            'bingo_pattern_pool_movements' => ['round_id','pattern','allocated_cents','fixed_paid_cents','bonus_paid_cents','balance_after_cents'],
            'bingo_pattern_bonus_wins' => ['round_id','card_id','pattern','amount_cents','wallet_reference'],
            'bingo_payouts' => ['round_id', 'card_id', 'amount_cents'],
            'bingo_bonus_reserves' => ['balance_cents'],
            'bingo_bonus_wins' => ['round_id', 'card_id', 'amount_cents'],
            'bingo_side_bets' => ['round_id', 'user_id', 'payout_cents'],
            'bingo_online_players' => ['user_id', 'last_seen_at'],
            'bingo_chat_controls' => ['enabled', 'virtual_max'],
        ];
        foreach ($schema as $table => $columns) {
            if (!Schema::hasTable($table)) {
                $error("Missing table {$table}. Run php artisan migrate --force.");
                continue;
            }
            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    $error("Missing {$table}.{$column}. Review pending/partial migrations.");
                }
            }
        }
        if ($errors) {
            $this->warn('Fix database schema before testing /api/state; no data was changed by this command.');
            return self::FAILURE;
        }
        $this->info('Required Bingo, wallet, and chat schema: OK');

        try {
            $wallets = (int) DB::table('wallets')->count();
            $ledger = (int) DB::table('wallet_entries')->count();
            $this->line("Existing wallets: {$wallets}; ledger entries: {$ledger} (read only)");
            $round = DB::table('bingo_rounds')->orderByDesc('id')->first();
            $this->line('Public game mode: '.(config('bingo.public_game_mode') === true ? 'ENABLED' : 'DISABLED'));
            $this->line('Betting gate: '.(config('bingo.accept_bets') === true ? 'ENABLED' : 'DISABLED'));
            $this->line('Manual wallet operations: '.(config('bingo.manual_load_enabled') === true ? 'ENABLED' : 'DISABLED'));
            $this->line('Family bot display: '.(config('bingo.demo_winners_enabled') === true ? 'ENABLED' : 'DISABLED'));
            if (config('bingo.public_game_requested') === true && config('bingo.public_game_mode') !== true) {
                $error('BINGO_PUBLIC_GAME_ENABLED is requested but the production HTTPS/database safety checks did not pass.');
            }
            if ($round === null) {
                $warn('No round found. Run php artisan bingo:tick to create the first betting round.');
            } else {
                $this->line("Current round #{$round->id}: {$round->state}, pattern={$round->pattern}, mode={$round->mode}");
                if ($round->pattern === 'all') {
                    $preview = (int)($round->payout_rule_version??1)===3
                        ? \App\Services\BingoV15\BingoV15Live::prizes($round)
                        : BingoPatternPrizes::preview($round);
                    if (count($preview) !== 6) $error('Six-pattern preview returned fewer than six patterns.');
                    else $this->info('Six-pattern prize preview: OK');
                } else {
                    $warn('This is an older single-pattern round. Its settled rules must be preserved; the next new round will have all six patterns.');
                }
                if ($round->state === 'betting' && now()->greaterThan(\Carbon\Carbon::parse($round->betting_ends_at)->addSeconds(20))) {
                    $warn('Betting expired but the draw has not started. Run exactly one php artisan schedule:work process.');
                }
                if ($round->state === 'drawing' && $round->mode === 'automatic' && $round->next_draw_at !== null && now()->greaterThan(\Carbon\Carbon::parse($round->next_draw_at)->addSeconds(20))) {
                    $warn('Automatic drawing is overdue. Scheduler may not be running; start exactly one php artisan schedule:work process.');
                }
                if ($round->state === 'drawing' && $round->mode === 'manual') {
                    $warn('Manual draw mode is active; an admin must call balls or switch modes according to the published round rules.');
                }
            }
            // Execute the read-only queries needed by the game-state endpoint.
            app(\App\Services\BingoPresence::class)->online();
            app(\App\Services\BingoWinnerFeed::class)->latest();
            $this->info('Online presence and most recent winner queries: OK');
        } catch (Throwable $exception) {
            $error('Live state check failed: '.$exception->getMessage());
        }
        if ($errors) {
            $this->error("Bingo diagnostics: {$errors} error(s)");
            return self::FAILURE;
        }
        $this->info('Bingo diagnostics: no database/API dependency errors detected.');
        return self::SUCCESS;
    }
}
