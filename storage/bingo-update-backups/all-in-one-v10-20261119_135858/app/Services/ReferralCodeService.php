<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReferralCodeService
{
    public function ensure(User $owner): string
    {
        abort_unless(in_array($owner->role, ['admin', 'agent'], true), 403);
        if ($owner->referral_code) {
            return $owner->referral_code;
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = 'B' . strtoupper(bin2hex(random_bytes(9)));
            if (DB::table('users')->where('referral_code', $code)->exists()) {
                continue;
            }
            try {
                DB::table('users')->where('id', $owner->id)->whereNull('referral_code')
                    ->update(['referral_code' => $code]);
                $persisted = DB::table('users')->where('id', $owner->id)->value('referral_code');
                if ($persisted) {
                    return (string) $persisted;
                }
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                continue;
            }
        }

        throw ValidationException::withMessages(['ref' => 'Could not initialize the permanent referral code. Please retry.']);
    }

    public function resolve(string $code, string $account = 'player', bool $lock = false): ?object
    {
        if (!preg_match('/^B[A-F0-9]{18}$/', $code)) {
            return null;
        }
        $query = DB::table('users')->where('referral_code', $code)
            ->where('is_active', true)->whereIn('role', ['admin', 'agent']);
        $owner = $lock ? $query->lockForUpdate()->first() : $query->first();
        if (!$owner) {
            return null;
        }

        if ($owner->role === 'admin') {
            if ($account !== 'agent') {
                return null;
            }
            $role = 'agent';
            $level = 1;
        } else {
            if (!in_array($account, ['player', 'agent'], true)) {
                return null;
            }
            $role = $account;
            $level = $role === 'agent' ? (int) $owner->agent_level + 1 : null;
            if ($role === 'agent' && ($level < 2 || $level > 3)) {
                return null;
            }
        }

        return (object) [
            'owner' => $owner,
            'creator_name' => $owner->name,
            'role' => $role,
            'agent_level' => $level,
            'parent_agent_id' => $owner->role === 'agent' ? (int) $owner->id : null,
        ];
    }
}
