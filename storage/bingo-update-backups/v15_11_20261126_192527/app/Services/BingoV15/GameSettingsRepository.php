<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

final class GameSettingsRepository
{
    public function current(): array
    {
        $defaults = config('bingo_v15');
        if (!Schema::hasTable('bingo_v15_settings')) {
            return ['version' => 0, 'settings' => $defaults, 'persisted' => false];
        }
        $row = DB::table('bingo_v15_settings')->where('id', 1)->first();
        if ($row === null) {
            return ['version' => 0, 'settings' => $defaults, 'persisted' => false];
        }
        $settings = json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR);
        SettingsRules::validate($settings);
        return ['version' => (int) $row->version, 'settings' => $settings, 'persisted' => true];
    }

    public function update(array $settings, int $adminId, string $reason = ''): array
    {
        if ($adminId <= 0) {
            throw new InvalidArgumentException('A valid admin identifier is required.');
        }
        if (!Schema::hasTable('bingo_v15_settings') || !Schema::hasTable('bingo_v15_settings_history')) {
            throw new RuntimeException('Install the new settings migration before editing settings.');
        }
        // A removed side-bet must not be restored through a stored configuration.
        $settings['features']['lucky_ball_enabled'] = false;
        $settings['features']['star_bonus_enabled'] = true;
        SettingsRules::validate($settings);

        return DB::transaction(function () use ($settings, $adminId, $reason): array {
            DB::table('bingo_v15_settings')->insertOrIgnore([
                'id' => 1,
                'version' => 0,
                'payload' => json_encode(config('bingo_v15'), JSON_THROW_ON_ERROR),
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $before = DB::table('bingo_v15_settings')->where('id', 1)->lockForUpdate()->first();
            $old = json_decode((string) $before->payload, true, 512, JSON_THROW_ON_ERROR);
            SettingsRules::validate($old);
            $next = (int) $before->version + 1;
            $snapshot = FinancialRules::snapshot($settings, $next, now()->toIso8601String());
            DB::table('bingo_v15_settings_history')->insert([
                'version' => $next,
                'old_payload' => json_encode($old, JSON_THROW_ON_ERROR),
                'new_payload' => json_encode($settings, JSON_THROW_ON_ERROR),
                'new_sha256' => $snapshot['sha256'],
                'actor_user_id' => $adminId,
                'reason' => mb_substr($reason, 0, 500),
                'created_at' => now(),
            ]);
            DB::table('bingo_v15_settings')->where('id', 1)->update([
                'version' => $next,
                'payload' => json_encode($settings, JSON_THROW_ON_ERROR),
                'updated_by' => $adminId,
                'updated_at' => now(),
            ]);
            return $snapshot;
        });
    }
}
