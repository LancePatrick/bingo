<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class CommissionSnapshotRepository
{
    /**
     * Insert once. If the same bet reference is replayed, verify the hash matches.
     * Financial posting remains the responsibility of the existing settlement ledger.
     */
    public function remember(string $betReference, int $settingsVersion, array $allocations): array
    {
        if ($betReference === '' || $settingsVersion < 1 || !Schema::hasTable('bingo_v15_commission_snapshots')) {
            throw new RuntimeException('Invalid bet reference or snapshots migration not installed.');
        }
        $canonical = FinancialRules::snapshot($allocations, $settingsVersion, now()->toIso8601String());
        return DB::transaction(function () use ($betReference, $settingsVersion, $canonical): array {
            $inserted = DB::table('bingo_v15_commission_snapshots')->insertOrIgnore([
                'bet_reference' => $betReference,
                'settings_version' => $settingsVersion,
                'payload_json' => json_encode($canonical['settings'], JSON_THROW_ON_ERROR),
                'payload_sha256' => $canonical['sha256'],
                'created_at' => now(),
            ]);
            $stored = DB::table('bingo_v15_commission_snapshots')->where('bet_reference', $betReference)->first();
            if ($stored === null || !hash_equals((string) $stored->payload_sha256, $canonical['sha256'])) {
                throw new RuntimeException('Commission snapshot conflict for immutable bet reference.');
            }
            return ['created' => $inserted === 1, 'sha256' => (string) $stored->payload_sha256];
        });
    }
}
