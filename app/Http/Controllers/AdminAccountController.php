<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReferralCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AdminAccountController
{
    public function store(Request $request, ReferralCodeService $referrals)
    {
        abort_unless($request->user()->role === 'admin' && $request->user()->is_active, 403);
        $data = $request->validate([
            'name' => ['required','string','max:100'],
            'email' => ['required','email','max:255','unique:users,email'],
            'role' => ['required','in:admin,agent,player'],
            'password' => ['required','string','min:12','confirmed'],
            'current_password' => ['nullable','string'],
        ]);
        if ($data['role'] === 'admin' &&
            (!isset($data['current_password']) || !Hash::check($data['current_password'], $request->user()->password))) {
            throw ValidationException::withMessages(['current_password' => 'Confirm your current administrator password to create another admin.']);
        }
        DB::transaction(function () use ($request, $referrals, $data) {
            // Company can create admins, direct L1 agents or direct players; downlines use referral registration.
            $role = $data['role'];
            $user = User::create([
                'name' => trim($data['name']), 'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'], 'role' => $role, 'parent_agent_id' => null,
                'agent_level' => $role === 'agent' ? 1 : null,
                'must_change_password' => true, 'is_active' => true,
            ]);
            DB::table('wallets')->insert(['user_id'=>$user->id,'balance_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
            if ($role === 'agent') {
                $commissionSettings=app(\App\Services\BingoV15\GameSettingsRepository::class)->current()['settings'];
                $defaultUnits=min(
                    (int)$commissionSettings['commission']['level1_default_bp'],
                    (int)$commissionSettings['commission']['level1_max_bp'],
                    (int)$commissionSettings['allocation']['agent_pool_bp']
                )*100;
                $childCapUnits=max(0,$defaultUnits-(int)$commissionSettings['commission']['minimum_parent_margin_bp']*100);
                DB::table('commission_rates')->insert([
                    'agent_id'=>$user->id,'rate_bp'=>intdiv($defaultUnits+50,100),'rate_units'=>$defaultUnits,
                    'max_child_rate_bp'=>intdiv($childCapUnits+50,100),'max_child_rate_units'=>$childCapUnits,
                    'enabled'=>$defaultUnits>0,'set_by'=>$request->user()->id,
                    'created_at'=>now(),'updated_at'=>now(),
                ]);
                $referrals->ensure($user);
            }
            DB::table('audit_events')->insert([
                'actor_id'=>$request->user()->id,'action'=>'admin_created_account',
                'details'=>json_encode(['created_user_id'=>$user->id,'role'=>$role,'agent_level'=>$user->agent_level,'parent_agent_id'=>null],JSON_THROW_ON_ERROR),
                'ip_address'=>$request->ip(),'created_at'=>now(),'updated_at'=>now(),
            ]);
        }, 3);
        return redirect()->route('portal.section','accounts')->with('success',ucfirst($data['role']).' account created. Give the temporary password privately; the account must change it at first login.');
    }
}
