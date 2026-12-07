<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AccountAdminController
{
    public function status(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_if($user->id === $request->user()->id || $user->role === 'admin', 403, 'Administrator accounts cannot be deactivated here.');
        abort_unless(($user->role==='agent' && (int)$user->agent_level===1 && $user->parent_agent_id===null)
          || ($user->role==='player' && $user->parent_agent_id===null),403);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $user, $data) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->is_active = (bool) $data['is_active'];
            $locked->save();
            DB::table('audit_events')->insert([
                'actor_id' => $request->user()->id, 'action' => $locked->is_active ? 'account_activated' : 'account_suspended',
                'details' => json_encode(['user_id' => $locked->id, 'role' => $locked->role]),
                'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
        return back()->with('success', $user->name . ' account status updated.');
    }
}
