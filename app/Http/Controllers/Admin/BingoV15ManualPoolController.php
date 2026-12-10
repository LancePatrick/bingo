<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Admin-only credit to the existing shared pool; immutable audit row, no wallet movement. */
final class BingoV15ManualPoolController
{
    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin && strtolower((string) $admin->role) === 'admin', 403);

        $data = $request->validate([
            'amount' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/'],
            'reason' => ['nullable', 'string', 'max:250'],
            'request_token' => ['required', 'uuid'],
            'current_password' => ['required', 'string'],
        ]);

        if (!Hash::check($data['current_password'], (string) $admin->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your Admin password is incorrect.']);
        }
        if (!Schema::hasTable('bingo_v15_shared_pool') ||
            !Schema::hasTable('bingo_v15_pool_movements') ||
            !Schema::hasTable('bingo_v15_manual_pool_additions')) {
            throw ValidationException::withMessages(['amount' => 'Run php artisan migrate to enable recorded manual pool additions.']);
        }

        [$whole, $fraction] = array_pad(explode('.', $data['amount'], 2), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        if ($cents < 1 || $cents > 1_000_000_000) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount between ₱0.01 and ₱10,000,000.00.']);
        }

        // Lock the SAME pool row used by live rounds; never alter prize rules or wallets.
        // Retry logic is unnecessary: the unique UUID prevents double credit on repeat submit.
        $wasAdded = DB::transaction(function () use ($data, $admin, $cents): bool {
            $pool = DB::table('bingo_v15_shared_pool')->where('id', 1)->lockForUpdate()->first();
            if (!$pool || $pool->legacy_imported_at === null) {
                throw ValidationException::withMessages(['amount' => 'The shared pool is not initialized yet. Start a V15 round first.']);
            }
            if (DB::table('bingo_v15_manual_pool_additions')->where('request_token', $data['request_token'])->exists()) {
                return false;
            }

            $before = (int) $pool->balance_cents;
            if ($before < 0 || $before > PHP_INT_MAX - $cents || (int) $pool->contributed_cents > PHP_INT_MAX - $cents) {
                throw ValidationException::withMessages(['amount' => 'Pool balance cannot accept this amount.']);
            }
            $after = $before + $cents;
            $lastRoundMovementId = (int) (DB::table('bingo_v15_pool_movements')->max('id') ?? 0);
            $now = now();

            DB::table('bingo_v15_shared_pool')->where('id', 1)->update([
                'balance_cents' => $after,
                'contributed_cents' => (int) $pool->contributed_cents + $cents,
                'updated_at' => $now,
            ]);
            DB::table('bingo_v15_manual_pool_additions')->insert([
                'request_token' => $data['request_token'],
                'admin_user_id' => (int) $admin->id,
                'after_round_movement_id' => $lastRoundMovementId,
                'amount_cents' => $cents,
                'balance_before_cents' => $before,
                'balance_after_cents' => $after,
                'reason' => trim((string) ($data['reason'] ?? '')) ?: null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return true;
        }, 3);

        return redirect()->route('bingo.v15.pool.report')->with(
            'status',
            $wasAdded
                ? '₱' . number_format($cents / 100, 2) . ' added to the ONE shared pool and permanently recorded.'
                : 'This manual addition was already recorded. No duplicate amount was added.'
        );
    }
}
