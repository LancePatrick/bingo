<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Administrator-initiated password replacement, for player accounts only. */
final class AdminPlayerPasswordController
{
    public function update(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor && $actor->role === 'admin' && $actor->is_active, 403);
        abort_unless($user->role === 'player', 403);

        $input = $request->validate([
            'admin_current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if (!Hash::check($input['admin_current_password'], $actor->password)) {
            throw ValidationException::withMessages([
                'admin_current_password' => 'Your administrator password is incorrect.',
            ]);
        }

        DB::transaction(function () use ($request, $user, $input, $actor) {
            $player = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($player->role === 'player', 403);

            // The User model hashes this attribute automatically; no password is logged.
            $player->password = $input['new_password'];
            $player->must_change_password = true;
            $player->save();

            // Revoke previous browser sessions when the Laravel database session driver is in use.
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $player->id)->delete();
            }

            DB::table('audit_events')->insert([
                'actor_id' => $actor->id,
                'action' => 'admin_reset_player_password',
                'details' => json_encode([
                    'player_id' => $player->id,
                    'role' => 'player',
                    'must_change_password' => true,
                ], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);

        return back()->with('success', 'Player password changed. Share the temporary password privately; the player must set a new one on their next sign-in.');
    }
}
