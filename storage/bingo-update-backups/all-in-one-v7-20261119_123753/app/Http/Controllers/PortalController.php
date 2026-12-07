<?php
namespace App\Http\Controllers;

use App\Services\BingoSettings;
use App\Services\WalletService;
use App\Services\ReportingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class PortalController
{
    private const SECTIONS = ['overview', 'agents', 'players', 'invitations', 'commissions', 'rounds', 'manual-loads', 'settings', 'audit', 'reports', 'bet-reports', 'commission-reports', 'wallet-reports', 'cash-reports', 'agent-reports', 'agent-loads', 'transfer-reports'];

    public function show(Request $request, string $section = 'overview')
    {
        abort_unless(in_array($section, self::SECTIONS, true), 404);
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'agent'], true), 403);
        $isAdmin = $actor->role === 'admin';
        abort_if(!$isAdmin && in_array($section, ['manual-loads', 'settings', 'audit', 'reports'], true), 403);
        $wallet = app(WalletService::class);
        $settings = app(BingoSettings::class);
        $ids = $isAdmin ? [] : ReportingService::networkIds((int) $actor->id);
        $networkQuery = function ($query) use ($isAdmin, $ids) {
            return $isAdmin ? $query : $query->whereIn('u.id', $ids ?: [-1]);
        };
        $data = [
            'actor' => $actor, 'isAdmin' => $isAdmin, 'section' => $section,
            'ownWallet' => $isAdmin ? null : $wallet->balance($actor->id),
        ];

        if ($section === 'overview') {
            $data['stats'] = [
                'players' => $networkQuery(DB::table('users as u')->where('u.role', 'player'))->count(),
                'agents' => $networkQuery(DB::table('users as u')->where('u.role', 'agent'))->count(),
                'rounds' => DB::table('bingo_rounds')->where('state', 'settled')->count(),
                'cards' => $isAdmin ? DB::table('bingo_cards')->count() : DB::table('bingo_cards as c')->join('users as u', 'u.id', '=', 'c.user_id')->whereIn('u.id', $ids ?: [-1])->count(),
                'pending' => $isAdmin ? DB::table('cash_requests')->where('status', 'pending')->count() : 0,
                'commission' => $isAdmin ? (int) DB::table('agent_commissions')->sum('amount_cents') : (int) DB::table('agent_commissions')->where('agent_id', $actor->id)->sum('amount_cents'),
            ];
            $data['recentRounds'] = DB::table('bingo_rounds')->orderByDesc('id')->limit(6)->get();
            $data['recentCommissions'] = $isAdmin
                ? DB::table('agent_commissions')->orderByDesc('id')->limit(7)->get()
                : DB::table('agent_commissions')->where('agent_id', $actor->id)->orderByDesc('id')->limit(7)->get();
            $data['pendingRequests'] = $isAdmin ? DB::table('cash_requests')->where('status', 'pending')->orderByDesc('id')->limit(5)->get() : collect();
        }
        if (in_array($section, ['agents', 'players'], true)) {
            $role = $section === 'agents' ? 'agent' : 'player';
            $q = DB::table('users as u')->leftJoin('users as parent', 'parent.id', '=', 'u.parent_agent_id')
                ->leftJoin('wallets as w', 'w.user_id', '=', 'u.id')
                ->where('u.role', $role)
                ->select('u.*', 'parent.name as parent_name', 'parent.email as parent_email', 'w.balance_cents');
            $networkQuery($q);
            if ($query = trim((string) $request->query('q', ''))) {
                $q->where(fn ($sub) => $sub->where('u.name', 'like', '%' . $query . '%')->orWhere('u.email', 'like', '%' . $query . '%'));
            }
            if ($role === 'agent' && in_array($request->query('level'), ['1','2','3'], true)) {
                $q->where('u.agent_level', (int) $request->query('level'));
            }
            $data['members'] = $q->orderByDesc('u.id')->paginate(20)->withQueryString();
            $data['rates'] = $role === 'agent' ? DB::table('commission_rates')->whereIn('agent_id', $data['members']->pluck('id'))->pluck('rate_bp', 'agent_id') : collect();
        }
        if ($section === 'invitations') {
            $q = DB::table('agent_invites as i')->join('users as u', 'u.id', '=', 'i.creator_id')
                ->select('i.*', 'u.name as creator_name', 'u.email as creator_email');
            if (!$isAdmin) $q->where('i.creator_id', $actor->id);
            if (in_array($request->query('role'), ['agent','player'], true)) $q->where('i.role', $request->query('role'));
            $data['invitations'] = $q->orderByDesc('i.id')->paginate(15)->withQueryString();
            $data['invitationLinks'] = [];
            foreach ($data['invitations'] as $invite) {
                if (!$invite->encrypted_token || $invite->revoked_at || now()->greaterThanOrEqualTo($invite->expires_at) || $invite->uses >= $invite->max_uses) continue;
                try { $data['invitationLinks'][$invite->id] = url('/register?invite=' . Crypt::decryptString($invite->encrypted_token)); }
                catch (\Illuminate\Contracts\Encryption\DecryptException $e) { /* Legacy invitations cannot be recovered. */ }
            }
        }
        if ($section === 'commissions') {
            $manageable = DB::table('users as u')->leftJoin('users as parent', 'parent.id', '=', 'u.parent_agent_id')
                ->leftJoin('commission_rates as cr', 'cr.agent_id', '=', 'u.id')
                ->where('u.role', 'agent')->select('u.id', 'u.name', 'u.email', 'u.agent_level', 'u.parent_agent_id', 'parent.name as parent_name', 'cr.rate_bp');
            if (!$isAdmin) $manageable->where('u.parent_agent_id', $actor->id);
            $data['manageableAgents'] = $manageable->orderBy('u.agent_level')->orderBy('u.name')->get();
            $history = DB::table('agent_commissions as c')->join('users as u', 'u.id', '=', 'c.agent_id')
                ->select('c.*', 'u.name as agent_name', 'u.email as agent_email');
            if (!$isAdmin) $history->where('c.agent_id', $actor->id);
            app(ReportingService::class)->dates($history, 'c.created_at', app(ReportingService::class)->filters($request));
            if ($request->filled('round') && ctype_digit((string) $request->query('round'))) $history->where('c.round_id',(int) $request->query('round'));
            $data['commissionHistory'] = $history->orderByDesc('c.id')->paginate(25)->withQueryString();
            $data['commissionTotal'] = $isAdmin ? DB::table('agent_commissions')->sum('amount_cents') : DB::table('agent_commissions')->where('agent_id', $actor->id)->sum('amount_cents');
            $data['commissionPoolBp'] = $settings->get('commission_pool_bp');
        }
        if ($section === 'rounds') {
            $roundQuery = DB::table('bingo_rounds');
            app(ReportingService::class)->dates($roundQuery, 'created_at', app(ReportingService::class)->filters($request));
            if (in_array($request->query('status'), ['betting','drawing','settled'], true)) $roundQuery->where('state', $request->query('status'));
            $data['rounds'] = $roundQuery->orderByDesc('id')->paginate(25)->withQueryString();
            $data['activeRound'] = DB::table('bingo_rounds')->orderByDesc('id')->first();
            $data['lastCalls'] = $data['activeRound'] ? DB::table('bingo_draws')->where('round_id', $data['activeRound']->id)->orderByDesc('sequence')->limit(12)->get() : collect();
        }
        if ($section === 'manual-loads') {
            $q = DB::table('cash_requests as c')->join('users as u', 'u.id', '=', 'c.user_id')
                ->select('c.*', 'u.email', 'u.name', 'u.role as account_role');
            $manualFilters = app(ReportingService::class)->filters($request);
            app(ReportingService::class)->dates($q, 'c.created_at', $manualFilters);
            if ($manualFilters['q']) $q->where(fn ($sub) => $sub->where('u.name', 'like', '%'.$manualFilters['q'].'%')->orWhere('u.email', 'like', '%'.$manualFilters['q'].'%'));
            if (in_array($request->query('role'), ['agent', 'player'], true)) $q->where('u.role', $request->query('role'));
            if (in_array($request->query('status'), ['pending','approved','rejected'], true)) $q->where('c.status', $request->query('status'));
            if (in_array($request->query('kind'), ['load','withdrawal'], true)) $q->where('c.kind', $request->query('kind'));
            $data['requests'] = $q->orderByRaw("case when c.status = 'pending' then 0 else 1 end")->orderByDesc('c.id')->paginate(20)->withQueryString();
            $data['pendingCount'] = DB::table('cash_requests')->where('status', 'pending')->count();
            $data['creditTargets'] = [];
            foreach (['agent', 'player'] as $role) {
                $search = trim((string) $request->query($role.'_q', ''));
                $targets = DB::table('users as u')->leftJoin('wallets as w', 'w.user_id', '=', 'u.id')
                    ->where('u.role', $role)->where('u.is_active', true)
                    ->select('u.id','u.name','u.email','w.balance_cents');
                if ($search !== '') $targets->where(fn ($sub) => $sub->where('u.name', 'like', '%'.substr($search, 0, 120).'%')->orWhere('u.email', 'like', '%'.substr($search, 0, 120).'%'));
                $data['creditTargets'][$role] = $targets->orderBy('u.name')->limit(50)->get();
            }
            $data['recentCompanyCredits'] = DB::table('wallet_entries as e')->join('wallets as w','w.id','=','e.wallet_id')
                ->join('users as u','u.id','=','w.user_id')
                ->where('e.kind','company_manual_credit')
                ->select('e.*','u.name as account_name','u.email as account_email','u.role as account_role')
                ->orderByDesc('e.id')->limit(12)->get();
        }
        if ($section === 'settings') {
            $data['settingValues'] = $settings->all();
            $data['activeRound'] = DB::table('bingo_rounds')->orderByDesc('id')->first();
        }
        if ($section === 'audit') {
            $q = DB::table('audit_events as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_id')
                ->select('a.*', 'u.name as actor_name');
            if ($filter = trim((string) $request->query('action', ''))) {
                $q->where('a.action', 'like', '%' . substr($filter, 0, 80) . '%');
            }
            app(ReportingService::class)->dates($q, 'a.created_at', app(ReportingService::class)->filters($request));
            $data['events'] = $q->orderByDesc('a.id')->paginate(30)->withQueryString();
        }
        if (in_array($section, ['bet-reports', 'commission-reports', 'wallet-reports', 'cash-reports', 'agent-reports', 'agent-loads', 'transfer-reports', 'reports'], true)) {
            if ($section === 'agent-loads') abort_unless($actor->role === 'agent', 403);
            $data = array_merge($data, app(ReportingService::class)->data($section, $request));
        }
        return view('portal.shell', $data);
    }

    private function networkIds(int $agentId): array
    {
        $seen = [$agentId => true]; $next = [$agentId]; $ids = [];
        for ($depth = 0; $depth < 3 && $next; $depth++) {
            $children = DB::table('users')->whereIn('parent_agent_id', $next)->get(['id','role']);
            $next = [];
            foreach ($children as $child) {
                if (isset($seen[$child->id])) continue;
                $seen[$child->id] = true;
                $ids[] = (int) $child->id;
                if ($child->role === 'agent') $next[] = (int) $child->id;
            }
        }
        return $ids;
    }
}
