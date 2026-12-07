<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class ResultPublicationRepository
{
    /**
     * Idempotent publication marker only. A caller must verify settlement first.
     */
    public function markAfterSettlement(int $roundId, string $state, array $result): bool
    {
        if ($roundId < 1 || !DisplayRules::canPublishOfficialResult($state, false)) {
            return false;
        }
        if (!Schema::hasTable('bingo_v15_result_publications')) {
            throw new RuntimeException('Result publication migration is not installed.');
        }
        $fingerprint = hash('sha256', json_encode($result, JSON_THROW_ON_ERROR));
        return DB::table('bingo_v15_result_publications')->insertOrIgnore([
            'round_id' => $roundId,
            'result_hash' => $fingerprint,
            'published_at' => now(),
        ]) === 1;
    }
}
