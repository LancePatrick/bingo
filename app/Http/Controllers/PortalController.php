<?php
namespace App\Http\Controllers;

use App\Services\BingoSettings;
use App\Services\WalletService;
use App\Services\ReportingService;
use App\Services\ReferralCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

final class PortalController
{
    private const SECTIONS = ['accounts', 'overview', 'agents', 'players', 'direct-players', 'agent-players', 'invitations', 'commissions', 'rounds', 'manual-loads', 'settings', 'audit', 'reports', 'company-earnings', 'bet-reports', 'commission-reports', 'wallet-reports', 'cash-reports', 'agent-reports', 'agent-loads', 'load-management', 'transfer-reports', 'chat-moderation'];

    public function show(Request $request, string $section = 'overview')
    {
        abort_unless(in_array($section, self::SECTIONS, true), 404);
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'agent'], true), 403);
        $isAdmin = $actor->role === 'admin';
        abort_if(!$isAdmin && in_array($section, ['accounts', 'direct-players', 'agent-players', 'manual-loads', 'settings', 'audit', 'reports', 'company-earnings', 'rounds', 'chat-moderation'], true), 403);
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

        if ($section === 'accounts') {
            abort_unless($isAdmin, 403);
            $data['accountStats'] = [
                'admins' => DB::table('users')->where('role','admin')->count(),
                'agents' => DB::table('users')->where('role','agent')->where('agent_level',1)->whereNull('parent_agent_id')->count(),
                'players' => DB::table('users')->where('role','player')->whereNull('parent_agent_id')->count(),
            ];
            $accountReport = app(ReportingService::class);
            $recentAccounts = DB::table('users as u')->leftJoin('users as p','p.id','=','u.parent_agent_id')
                ->select('u.id','u.name','u.email','u.role','u.agent_level','u.created_at','p.name as parent_name');
            $data['recentAccounts'] = $accountReport->dates($recentAccounts, 'u.created_at', $accountReport->accountDates($request))->orderByDesc('u.id')->limit(30)->get();
        }
        if ($section === 'overview') {
            $reports = app(ReportingService::class);
            $filters = $reports->filters($request);
            $data['filters'] = $filters;
            $data['betSourceTotals'] = $reports->betSourceTotals($request, $filters);
            $data['betPeriodSummary'] = $reports->betPeriodSummary($request, $filters);
            $data['commissionPeriodSummary'] = $reports->commissionPeriodSummary($request, $filters);
            $roundActivity = $reports->dates(DB::table('bingo_rounds'), 'created_at', $filters);
            $commissionActivity = $reports->dates(DB::table('agent_commissions'), 'created_at', $filters);
            if (!$isAdmin) $commissionActivity->where('agent_id', $actor->id);
            $cardActivity = $reports->query('cards', $request, $filters);
            $data['stats'] = [
                'players' => $isAdmin ? DB::table('users')->where('role','player')->whereNull('parent_agent_id')->count() : $networkQuery(DB::table('users as u')->where('u.role', 'player'))->count(),
                'agents' => $isAdmin ? DB::table('users')->where('role','agent')->where('agent_level',1)->whereNull('parent_agent_id')->count() : $networkQuery(DB::table('users as u')->where('u.role', 'agent'))->count(),
                'rounds' => (clone $roundActivity)->where('state', 'settled')->count(),
                'cards' => (clone $cardActivity)->count(),
                'pending' => $isAdmin ? DB::table('cash_requests')->where('status', 'pending')->count() : 0,
                'commission' => (int) (clone $commissionActivity)->sum('amount_cents'),
            ];
            $data['recentRounds'] = $isAdmin ? (clone $roundActivity)->orderByDesc('id')->limit(6)->get() : collect();
            $data['recentCommissions'] = (clone $commissionActivity)->orderByDesc('id')->limit(7)->get();
            $data['pendingRequests'] = $isAdmin ? DB::table('cash_requests')->where('status', 'pending')->orderByDesc('id')->limit(5)->get() : collect();
        }
        if (in_array($section, ['agents', 'players', 'direct-players', 'agent-players'], true)) {
            $role = $section === 'agents' ? 'agent' : 'player';
            $q = DB::table('users as u')->leftJoin('users as parent', 'parent.id', '=', 'u.parent_agent_id')
                ->leftJoin('users as grandparent', 'grandparent.id', '=', 'parent.parent_agent_id')
                ->leftJoin('users as ancestor', 'ancestor.id', '=', 'grandparent.parent_agent_id')
                ->leftJoin('wallets as w', 'w.user_id', '=', 'u.id')
                ->where('u.role', $role)
                ->select('u.*', 'parent.name as parent_name', 'parent.email as parent_email', 'parent.agent_level as parent_level',
                    'grandparent.name as grandparent_name', 'grandparent.email as grandparent_email', 'grandparent.agent_level as grandparent_level',
                    'ancestor.name as ancestor_name', 'ancestor.email as ancestor_email', 'ancestor.agent_level as ancestor_level',
                    'w.balance_cents');
            if ($isAdmin) {
                if ($role === 'agent') {
                    $q->where('u.agent_level', 1)->whereNull('u.parent_agent_id');
                } elseif ($role === 'player' && ($section === 'agent-players' || ($section === 'players' && $request->query('source') === 'agent'))) {
                    $q->whereNotNull('u.parent_agent_id');
                } elseif ($role === 'player' && ($section === 'direct-players' || ($section === 'players' && $request->query('source') === 'direct'))) {
                    $q->whereNull('u.parent_agent_id');
                }
                // /dashboard/players defaults to both direct and agent-referred players.
            } else {
                $q->where('u.parent_agent_id', $actor->id);
            }
            if ($isAdmin && $role === 'player' && $section !== 'direct-players' && $request->query('source') !== 'direct' && $request->filled('agent') && ctype_digit((string) $request->query('agent'))) {
                $agentId = (int) $request->query('agent');
                $q->where(function ($sub) use ($agentId) {
                    $sub->where('parent.id', $agentId)
                        ->orWhere('grandparent.id', $agentId)
                        ->orWhere('ancestor.id', $agentId);
                });
            }
            if ($query = trim((string) $request->query('q', ''))) {
                $search = '%' . str_replace(['\\','%','_'], ['\\\\','\\%','\\_'], mb_substr($query, 0, 80)) . '%';
                $q->where(function ($sub) use ($search, $role) {
                    $sub->where('u.name', 'like', $search)->orWhere('u.email', 'like', $search);
                    if ($role === 'player') {
                        $sub->orWhere('parent.name', 'like', $search)
                            ->orWhere('grandparent.name', 'like', $search)
                            ->orWhere('ancestor.name', 'like', $search);
                    }
                });
            }
            if ($role === 'agent' && in_array($request->query('level'), ['1','2','3'], true)) {
                $q->where('u.agent_level', (int) $request->query('level'));
            }
            $reporting = app(ReportingService::class);
            $reporting->dates($q, 'u.created_at', $reporting->accountDates($request));
            $data['members'] = $q->orderByDesc('u.id')->paginate(20)->withQueryString();
            $data['rates'] = $role === 'agent' ? DB::table('commission_rates')->whereIn('agent_id', $data['members']->pluck('id'))->pluck('rate_units', 'agent_id') : collect();
        }
        if ($section === 'invitations') {
            $code = app(ReferralCodeService::class)->ensure($actor);
            $data['referralCode'] = $code;
            $data['playerReferralLink'] = $isAdmin ? null : url('/register?ref=' . $code);
            $data['agentReferralLink'] = ($isAdmin || (int) $actor->agent_level < 3)
                ? URL::signedRoute('signup', ['ref' => $code, 'account' => 'agent']) : null;
            $data['agentReferralLevel'] = $isAdmin ? 1 : (int) $actor->agent_level + 1;
            $data['registrationCount'] = DB::table('users')
                ->where('parent_agent_id', $actor->id)->count();
        }
        if ($section === 'commissions') {
            $manageable = DB::table('users as u')->leftJoin('users as parent', 'parent.id', '=', 'u.parent_agent_id')
                ->leftJoin('commission_rates as cr', 'cr.agent_id', '=', 'u.id')
                ->where('u.role', 'agent')->select('u.id', 'u.name', 'u.email', 'u.agent_level', 'u.parent_agent_id', 'parent.name as parent_name', 'cr.rate_bp', 'cr.rate_units', 'cr.enabled', 'cr.max_child_rate_bp', 'cr.max_child_rate_units');
            if($isAdmin)$manageable->where('u.agent_level',1)->whereNull('u.parent_agent_id');
            else $manageable->where('u.parent_agent_id', $actor->id)
                ->where('u.agent_level', (int)$actor->agent_level + 1);
            $ownRate = $isAdmin ? null : DB::table('commission_rates')->where('agent_id',$actor->id)->first();
            $commissionConfig=app(\App\Services\BingoV15\GameSettingsRepository::class)->current()['settings'];
            $budgetUnits=(int)$commissionConfig['allocation']['agent_pool_bp']*100;
            $parentMarginUnits=(int)$commissionConfig['commission']['minimum_parent_margin_bp']*100;
            $companyCapUnits=min($budgetUnits,(int)$commissionConfig['commission']['level1_max_bp']*100);
            $ownRateUnits=$ownRate&&$ownRate->enabled?\App\Services\CommissionFourDecimal::unitsFromRate($ownRate):0;
            // Each manager may grant at most their own assigned rate minus the
            // configured parent retention. Old manually saved caps are not authoritative.
            $data['ownCommissionCapUnits']=$isAdmin?$companyCapUnits:min($budgetUnits,max(0,$ownRateUnits-$parentMarginUnits));
            $data['minimumParentMarginUnits']=$parentMarginUnits;
            $data['ownCommissionEnabled']=$isAdmin || (bool)($ownRate->enabled ?? false);
            $data['manageableAgents'] = $manageable->orderBy('u.agent_level')->orderBy('u.name')->get();
            $history = DB::table('agent_commissions as c')->join('users as u', 'u.id', '=', 'c.agent_id')
                ->select('c.*', 'u.name as agent_name', 'u.email as agent_email');
            if ($isAdmin)$history->where('u.agent_level',1)->whereNull('u.parent_agent_id'); else $history->where('c.agent_id', $actor->id);
            $reporting = app(ReportingService::class);
            $historyFilters = $reporting->filters($request);
            $historyAll = clone $history;
            if ($request->filled('round') && ctype_digit((string) $request->query('round'))) $historyAll->where('c.round_id',(int) $request->query('round'));
            $data['commissionPeriodSummary'] = [];
            foreach (ReportingService::summaryPeriods($historyFilters) as $period => $range) {
                $data['commissionPeriodSummary'][$period] = (int) $reporting->dates(clone $historyAll, 'c.created_at', $range)->sum('c.amount_cents');
            }
            $reporting->dates($history, 'c.created_at', $historyFilters);
            if ($request->filled('round') && ctype_digit((string) $request->query('round'))) $history->where('c.round_id',(int) $request->query('round'));
            $data['commissionTotal'] = (clone $history)->sum('c.amount_cents');
            $data['commissionHistory'] = $history->orderByDesc('c.id')->paginate(25)->withQueryString();
            $data['commissionPoolBp'] = (int)app(\App\Services\BingoV15\GameSettingsRepository::class)->current()['settings']['allocation']['agent_pool_bp'];
        }
        if ($section === 'rounds') {
            $roundQuery = DB::table('bingo_rounds');
            app(ReportingService::class)->dates($roundQuery, 'created_at', app(ReportingService::class)->filters($request));
            if (in_array($request->query('status'), ['betting','drawing','settled'], true)) $roundQuery->where('state', $request->query('status'));
            $data['rounds'] = $roundQuery->orderByDesc('id')->paginate(25)->withQueryString();
            $data['activeRound'] = DB::table('bingo_rounds')->orderByDesc('id')->first();
            $data['patternPools'] = $data['activeRound'] && $data['activeRound']->pattern==='all'
                ? \App\Services\BingoPatternPrizes::preview($data['activeRound']) : [];
            $data['lastCalls'] = $data['activeRound'] ? DB::table('bingo_draws')->where('round_id', $data['activeRound']->id)->orderByDesc('sequence')->limit(12)->get() : collect();
        }
        if ($section === 'manual-loads') {
            $q = DB::table('cash_requests as c')->join('users as u', 'u.id', '=', 'c.user_id')
                ->leftJoin('users as parent','parent.id','=','u.parent_agent_id')
                ->leftJoin('users as processor','processor.id','=','c.processed_by')
                ->select('c.*', 'u.email', 'u.name', 'u.role as account_role', 'u.parent_agent_id',
                    'parent.name as parent_agent_name','parent.email as parent_agent_email',
                    'processor.name as processor_name','processor.role as processor_role');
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
                    ->when($role==='agent',fn($q)=>$q->where('u.agent_level',1)->whereNull('u.parent_agent_id'))
                    ->when($role==='player',fn($q)=>$q->whereNull('u.parent_agent_id'))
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
            $controls = DB::table('bingo_chat_controls')->where('id', 1)->first();
            $data['chatEnabled'] = (bool) ($controls->enabled ?? true);
            $data['virtualMax'] = (int) ($controls->virtual_max ?? 0);
        }
        if ($section === 'chat-moderation') {
            $controls=DB::table('bingo_chat_controls')->where('id',1)->first();
            $data['chatEnabled']=(bool)($controls->enabled??true);
            $data['virtualMax']=(int)($controls->virtual_max??0);
            $data['chatItems']=DB::table('bingo_chat_messages as m')
                ->join('users as u','u.id','=','m.user_id')
                ->select('m.*','u.name as player_name','u.email as player_email')
                ->orderByDesc('m.id')->paginate(30)->withQueryString();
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
        if (in_array($section, ['company-earnings', 'bet-reports', 'commission-reports', 'wallet-reports', 'cash-reports', 'agent-reports', 'agent-loads', 'load-management', 'transfer-reports', 'reports'], true)) {
            if (in_array($section, ['agent-loads','load-management'], true)) abort_unless($actor->role === 'agent', 403);
            $data = array_merge($data, app(ReportingService::class)->data($section, $request));
            if ($section === 'load-management' && $actor->role === 'agent') {
                $data['playerWithdrawals'] = DB::table('cash_requests as c')
                    ->join('users as u','u.id','=','c.user_id')
                    ->leftJoin('users as processor','processor.id','=','c.processed_by')
                    ->whereIn('u.role',['player','agent'])->where('u.parent_agent_id',$actor->id)
                    ->where('c.kind','withdrawal')
                    ->select('c.*','u.name as player_name','u.email as player_email','u.role as requester_role',
                        'processor.name as processor_name','processor.role as processor_role')
                    ->orderByRaw("case when c.status = 'pending' then 0 else 1 end")
                    ->orderByDesc('c.id')->limit(50)->get();
                $data['pendingPlayerWithdrawals'] = $data['playerWithdrawals']->where('status','pending')->count();
            }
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
