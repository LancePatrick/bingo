<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InvitationController
{
    public function store(Request $request)
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'agent'], true), 403);
        $data = $request->validate([
            'role' => ['required', 'in:agent,player'],
            'max_uses' => ['required', 'integer', 'min:1', 'max:1000'],
            'expires_days' => ['required', 'integer', 'min:1', 'max:30'],
        ]);
        if ($data['role'] === 'agent' && $actor->role !== 'admin' && (int) $actor->agent_level >= 3) {
            throw ValidationException::withMessages(['role' => 'Level 3 agents cannot register more agents.']);
        }
        $token = bin2hex(random_bytes(32));
        $level = $data['role'] === 'agent' ? ($actor->role === 'admin' ? 1 : (int) $actor->agent_level + 1) : null;
        DB::transaction(function () use ($actor, $data, $token, $level, $request) {
            $id = DB::table('agent_invites')->insertGetId([
                'creator_id' => $actor->id,
                'token_hash' => hash('sha256', $token),
                'encrypted_token' => Crypt::encryptString($token),
                'role' => $data['role'],
                'agent_level' => $level,
                'max_uses' => $data['max_uses'],
                'uses' => 0,
                'expires_at' => now()->addDays((int) $data['expires_days']),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('audit_events')->insert([
                'actor_id' => $actor->id, 'action' => 'invitation_created',
                'details' => json_encode(['invitation_id' => $id, 'role' => $data['role'], 'level' => $level, 'max_uses' => $data['max_uses']]),
                'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
        return redirect()->route('portal.section', 'invitations')->with('invite_link', url('/register?invite=' . $token))->with('success', 'Registration link generated. Copy or share it below.');
    }

    private function owned(Request $request, int $id): object
    {
        abort_unless(in_array($request->user()->role, ['admin', 'agent'], true), 403);
        $invite = DB::table('agent_invites')->where('id', $id)->first();
        abort_unless($invite && ($request->user()->role === 'admin' || (int) $invite->creator_id === (int) $request->user()->id), 404);
        return $invite;
    }

    public function update(Request $request, int $id)
    {
        $this->owned($request, $id);
        $data = $request->validate([
            'max_uses' => ['required', 'integer', 'min:1', 'max:1000'],
            'expires_days' => ['required', 'integer', 'min:1', 'max:30'],
        ]);
        DB::transaction(function () use ($request, $id, $data) {
            $invite = DB::table('agent_invites')->where('id', $id)->lockForUpdate()->first();
            if ((int) $data['max_uses'] < (int) $invite->uses) {
                throw ValidationException::withMessages(['max_uses' => 'Maximum uses cannot be below existing registrations.']);
            }
            if ($invite->revoked_at !== null) {
                throw ValidationException::withMessages(['max_uses' => 'Revoked links cannot be edited. Create a new invitation.']);
            }
            DB::table('agent_invites')->where('id', $id)->update([
                'max_uses' => $data['max_uses'], 'expires_at' => now()->addDays((int) $data['expires_days']), 'updated_at' => now(),
            ]);
            DB::table('audit_events')->insert([
                'actor_id' => $request->user()->id, 'action' => 'invitation_updated',
                'details' => json_encode(['invitation_id' => $id, 'max_uses' => $data['max_uses'], 'expires_days' => $data['expires_days']]),
                'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
        return back()->with('success', 'Invitation updated. The existing link remains valid.');
    }

    public function revoke(Request $request, int $id)
    {
        $this->owned($request, $id);
        DB::transaction(function () use ($request, $id) {
            DB::table('agent_invites')->where('id', $id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
            DB::table('audit_events')->insert([
                'actor_id' => $request->user()->id, 'action' => 'invitation_revoked',
                'details' => json_encode(['invitation_id' => $id]), 'ip_address' => $request->ip(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
        return back()->with('success', 'Invitation revoked. New registrations using it are blocked.');
    }
}
