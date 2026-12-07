<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReferralCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class AuthController
{
    public function form(Request $request, ReferralCodeService $referrals)
    {
        $inviteInfo = null;
        $referralInfo = null;
        if ($request->filled('ref')) {
            $account = (string) $request->query('account', 'player');
            $referralInfo = $account === 'agent' && !$request->hasValidSignature()
                ? false : ($referrals->resolve((string) $request->query('ref'), $account) ?: false);
        } elseif ($request->filled('invite')) {
            $invite = DB::table('agent_invites as i')->join('users as u', 'u.id', '=', 'i.creator_id')
                ->where('i.token_hash', hash('sha256', (string) $request->query('invite')))
                ->select('i.*', 'u.name as creator_name', 'u.is_active as creator_active')->first();
            $inviteInfo = $invite && $invite->revoked_at === null && $invite->creator_active
                && now()->lessThan($invite->expires_at) && $invite->uses < $invite->max_uses ? $invite : false;
        }
        return view('auth', compact('inviteInfo', 'referralInfo'));
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:' . sha1(strtolower($data['email']) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['email' => 'Too many failed login attempts. Try again in ' . $seconds . ' seconds.']);
        }
        if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'is_active' => true])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Invalid login details.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        return redirect()->route('home');
    }

    public function register(Request $request, ReferralCodeService $referrals)
    {
        $data = $request->validate([
            'first_name'=>['required','string','max:100'],
            'last_name'=>['required','string','max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'invite' => ['nullable', 'string', 'max:128'],
            'ref' => ['nullable', 'string', 'max:64'],
            'account' => ['nullable', 'in:player,agent'],
        ]);
        if (!empty($data['ref']) && !empty($data['invite'])) {
            throw ValidationException::withMessages(['ref' => 'Choose one registration source.']);
        }
        if (empty($data['ref']) && ($data['account'] ?? 'player') === 'agent') {
            throw ValidationException::withMessages(['ref' => 'An authorized referral is required to register an agent.']);
        }
        if (!empty($data['ref']) && ($data['account'] ?? 'player') === 'agent') {
            if ((string) $request->query('ref') !== (string) $data['ref']
                || (string) $request->query('account') !== 'agent'
                || !$request->hasValidSignature()) {
                throw ValidationException::withMessages(['ref' => 'An authorized agent registration link is required.']);
            }
        }

        $user = DB::transaction(function () use ($data, $referrals, $request) {
            $role = 'player';
            $parent = null;
            $level = null;

            if (!empty($data['ref'])) {
                $referral = $referrals->resolve((string) $data['ref'], (string) ($data['account'] ?? 'player'), true);
                if (!$referral) {
                    throw ValidationException::withMessages(['ref' => 'Invalid referral code or unavailable account level.']);
                }
                $role = $referral->role;
                $parent = $referral->parent_agent_id;
                $level = $referral->agent_level;
            } elseif (!empty($data['invite'])) {
                $invite = DB::table('agent_invites')->where('token_hash', hash('sha256', $data['invite']))
                    ->lockForUpdate()->first();
                if (!$invite || $invite->revoked_at !== null || now()->greaterThanOrEqualTo($invite->expires_at)
                    || $invite->uses >= $invite->max_uses) {
                    throw ValidationException::withMessages(['invite' => 'Invalid or expired invitation.']);
                }
                $creator = User::findOrFail($invite->creator_id);
                if (!$creator->is_active || !in_array($creator->role, ['admin', 'agent'], true)) {
                    throw ValidationException::withMessages(['invite' => 'Invalid invitation owner.']);
                }
                $role = $invite->role;
                $level = $invite->agent_level;
                $parent = $creator->role === 'agent' ? $creator->id : null;
                if ($role === 'agent' && ($level < 1 || $level > 3
                    || ($creator->role === 'agent' && $level !== $creator->agent_level + 1)
                    || ($creator->role === 'admin' && $level !== 1))) {
                    throw ValidationException::withMessages(['invite' => 'Invalid agent hierarchy.']);
                }
                DB::table('agent_invites')->where('id', $invite->id)->increment('uses');
            }

            $user = User::create([
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'first_name'=>$data['first_name'],'last_name'=>$data['last_name'], 'email' => $data['email'], 'password' => $data['password'],
                'role' => $role, 'parent_agent_id' => $parent,
                'agent_level' => $role === 'agent' ? $level : null,
            ]);
            DB::table('wallets')->insert([
                'user_id' => $user->id, 'balance_cents' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($role === 'agent') {
                $commConfig=app(\App\Services\BingoV15\GameSettingsRepository::class)->current()['settings']['commission'];
                $defaultL1=$level===1?(int)$commConfig['level1_default_bp']*100:0;
                $defaultCap=$level===1?max(0,$defaultL1-(int)$commConfig['minimum_parent_margin_bp']*100):0;
                DB::table('commission_rates')->insert([
                    'agent_id' => $user->id, 'rate_bp' => $level===1?intdiv($defaultL1+50,100):0,
                    'rate_units'=>$defaultL1,
                    'max_child_rate_units'=>$defaultCap,
                    'max_child_rate_bp'=>intdiv($defaultCap+50,100),
                    'enabled'=>$defaultL1>0,'set_by' => null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $referrals->ensure($user);
            }
            DB::table('audit_events')->insert([
                'actor_id' => $user->id, 'action' => 'account_registered',
                'details' => json_encode([
                    'role' => $role, 'parent_agent_id' => $parent, 'level' => $level,
                    'registration_source' => !empty($data['ref']) ? 'permanent_referral' : (!empty($data['invite']) ? 'legacy_invite' : 'direct'),
                ]),
                'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $user;
        }, 3);

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate(['password' => 'required|string|min:12|confirmed']);
        $user = $request->user();
        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->save();
        return redirect('/');
    }
}
