<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Disclosed display-only guests: never bets, wallets, or payout recipients. */
final class BingoVirtualParticipants
{
    public function summary(object $round): array
    {
        if (!Schema::hasTable('bingo_chat_controls') || !Schema::hasColumn('bingo_chat_controls', 'virtual_max')) {
            return ['count' => 0, 'names' => []];
        }
        $maximum = max(0, min(5, (int)(DB::table('bingo_chat_controls')->where('id', 1)->value('virtual_max') ?? 0)));
        if ($maximum === 0) return ['count' => 0, 'names' => []];
        $roundId = (int)$round->id;
        $key = (string)config('app.key');
        $count = self::sample($roundId, 'count', $maximum + 1, $key);
        $age = max(0, now()->timestamp - Carbon::parse($round->created_at)->timestamp);
        $names = ['Nova', 'Orbit', 'Echo', 'Lumi', 'Pixel', 'Mika', 'Sol', 'Ivy', 'Cosmo', 'Ari', 'Juno', 'Sky'];
        $active = [];
        for ($i=0; $i<$count; $i++) {
            $arrival = 3 + self::sample($roundId, 'arrival-'.$i, 48, $key);
            if ($age >= $arrival) {
                $name = $names[self::sample($roundId, 'name-'.$i, count($names), $key)];
                $active[] = $name.' · Virtual';
            }
        }
        return ['count' => count($active), 'names' => $active];
    }

    private static function sample(int $roundId, string $salt, int $range, string $key): int
    {
        return (int)(hexdec(substr(hash_hmac('sha256', $roundId.':'.$salt, $key), 0, 8)) % $range);
    }
}
