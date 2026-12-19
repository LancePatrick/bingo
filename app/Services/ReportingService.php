<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReportingService
{
    public static function networkIds(int $agentId): array
    {
        $seen = [$agentId => true];
        $queue = [$agentId];
        $ids = [];
        for ($depth = 0; $depth < 3 && $queue; $depth++) {
            $children = DB::table('users')->whereIn('parent_agent_id', $queue)->get(['id', 'role']);
            $queue = [];
            foreach ($children as $child) {
                if (isset($seen[$child->id])) continue;
                $seen[$child->id] = true;
                $ids[] = (int) $child->id;
                if ($child->role === 'agent') $queue[] = (int) $child->id;
            }
        }
        return $ids;
    }

    /**
     * Classify each recipient's commission using the chain frozen on the paid card.
     * Direct = recipient is the final agent in the purchased card's snapshot.
     * Downline = recipient is an ancestor of that final agent.
     * Historical cards with no usable snapshot stay in the legacy bucket.
     */
    private static function commissionSourceCase(): string
    {
        return "CASE WHEN src_card.commission_context IS NULL
            OR JSON_LENGTH(src_card.commission_context) IS NULL
            OR JSON_LENGTH(src_card.commission_context) < 1
            OR c.level < 1
            OR c.level > JSON_LENGTH(src_card.commission_context) THEN 'legacy'
            WHEN c.level = JSON_LENGTH(src_card.commission_context) THEN 'direct'
            ELSE 'downline' END";
    }

    public function filters(Request $request): array
    {
        $input = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d,Y-m-d\TH:i'],
            'to' => ['nullable', 'date_format:Y-m-d,Y-m-d\TH:i'],
            'q' => ['nullable', 'string', 'max:120'],
            'round' => ['nullable', 'integer', 'min:1'],
            'kind' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', 'max:32'],
            'role' => ['nullable', 'in:agent,player'],
            'level' => ['nullable', 'integer', 'between:1,3'],
            'source' => ['nullable', 'in:direct,downline,legacy'],
            'agent_id' => ['nullable', 'integer', 'min:1'],
            'bet_source' => ['nullable', 'in:direct,downline'],
        ]);
        $input['from'] = $input['from'] ?? '';
        $input['to'] = $input['to'] ?? '';
        $input['q'] = trim($input['q'] ?? '');
        if (!$request->query->has('from') && !$request->query->has('to') && self::defaultsToToday($request)) {
            $input['from'] = $input['to'] = now('Asia/Manila')->format('Y-m-d');
        }
        if ($input['from'] && $input['to'] && self::dateBoundary($input['from'], false)->greaterThanOrEqualTo(self::dateBoundary($input['to'], true))) {
            throw ValidationException::withMessages(['to' => 'End date and time must not be before the start.']);
        }
        return $input;
    }

    public static function defaultsToToday(Request $request): bool
    {
        return $request->is('my-bets', 'wallet', 'dashboard/rounds', 'dashboard/audit',
            'dashboard/wallet-reports', 'dashboard/cash-reports', 'dashboard/transfer-reports',
            'dashboard/agent-loads', 'dashboard/load-management');
    }

    public function accountDates(Request $request): array
    {
        $dates = Request::create('/', 'GET', $request->only('from','to'));
        return $this->filters($dates);
    }

    public function dates($query, string $column, array $filters)
    {
        if (!empty($filters['from'])) $query->where($column, '>=', self::dateBoundary($filters['from'], false)->toDateTimeString());
        if (!empty($filters['to'])) $query->where($column, '<', self::dateBoundary($filters['to'], true)->toDateTimeString());
        return $query;
    }

    // The application stores local Manila wall-clock timestamps. Date-only end
    // dates include the whole day; old datetime-local URLs retain minute precision.
    private static function dateBoundary(string $value, bool $end): Carbon
    {
        $dayOnly = strlen($value) === 10;
        $time = Carbon::createFromFormat($dayOnly ? '!Y-m-d' : '!Y-m-d\TH:i', $value, 'Asia/Manila');
        return $end ? ($dayOnly ? $time->addDay() : $time->addMinute()) : $time;
    }

    private function betScope($query, $actor, array $network, array $filters): void
    {
        $query->where('u.role', 'player');
        // Keep agent network authorization separate from source filtering.
        if ($actor->role !== 'admin') $query->whereIn('u.id', $network ?: [-1]);
        $source = $filters['bet_source'] ?? '';
        if ($actor->role === 'admin') {
            if ($source === 'direct') $query->whereNull('u.parent_agent_id');
            if ($source === 'downline') $query->whereNotNull('u.parent_agent_id');
        } else {
            if ($source === 'direct') $query->where('u.parent_agent_id', $actor->id);
            if ($source === 'downline') $query->where('u.parent_agent_id', '<>', $actor->id);
        }
    }

    public function betSourceTotals(Request $request, array $filters): array
    {
        $out = [];
        foreach (['direct', 'downline'] as $source) {
            $scoped = array_merge($filters, ['bet_source' => $source]);
            $cards = $this->query('cards', $request, $scoped);
            $sides = $this->query('sides', $request, $scoped);
            $out[$source] = [
                'cards' => (int) (clone $cards)->count(),
                'stakes' => (int) $cards->sum('c.price_cents') + (int) $sides->sum('s.stake_cents'),
            ];
        }
        return $out;
    }

    public static function summaryPeriods(array $filters): array
    {
        $today = now('Asia/Manila')->format('Y-m-d');
        return [
            'total' => array_replace($filters, ['from'=>'', 'to'=>'']),
            'today' => array_replace($filters, ['from'=>$today, 'to'=>$today]),
        ];
    }

    public function betPeriodSummary(Request $request, array $filters): array
    {
        $result = [];
        foreach (self::summaryPeriods($filters) as $period => $range) {
            $result[$period] = (int) $this->query('cards', $request, $range)->sum('c.price_cents')
                + (int) $this->query('sides', $request, $range)->sum('s.stake_cents');
        }
        return $result;
    }

    public function commissionPeriodSummary(Request $request, array $filters): array
    {
        $result = [];
        foreach (self::summaryPeriods($filters) as $period => $range) {
            $result[$period] = (int) $this->query('commissions', $request, $range)->sum('c.amount_cents');
        }
        return $result;
    }

    private function usersSearch($query, string $alias, string $text)
    {
        if ($text !== '') {
            $query->where(fn ($inner) => $inner->where($alias.'.name', 'like', '%'.$text.'%')->orWhere($alias.'.email', 'like', '%'.$text.'%'));
        }
        return $query;
    }

    public function query(string $type, Request $request, array $filters)
    {
        $actor = $request->user();
        $isAdmin = $actor->role === 'admin';
        abort_unless($isAdmin || $actor->role === 'agent', 403);
        $network = $isAdmin ? [] : self::networkIds((int) $actor->id);
        $q = null;

        if ($type === 'cards') {
            $q = DB::table('bingo_cards as c')->join('users as u', 'u.id', '=', 'c.user_id')
                ->join('bingo_rounds as r', 'r.id', '=', 'c.round_id')
                ->leftJoin('bingo_payouts as p', 'p.card_id', '=', 'c.id')
                ->select('c.id','c.round_id','c.price_cents','c.winner','c.created_at','r.state','r.cancelled_at','r.pattern',
                    'u.name as player_name','u.email as player_email','u.parent_agent_id','p.amount_cents as win_cents','c.rebate_cents','c.bonus_prize_cents');
            $this->betScope($q, $actor, $network, $filters);
            $this->usersSearch($q, 'u', $filters['q']);
            if (!empty($filters['agent_id'])) $q->where('u.parent_agent_id', (int) $filters['agent_id']);
            if (!empty($filters['round'])) $q->where('c.round_id', (int) $filters['round']);
            if (in_array($filters['status'] ?? '', ['win','lose','bonus','rebate','pending','refund'], true)) {
                if ($filters['status'] === 'pending') $q->where('r.state', '!=', 'settled');
                elseif ($filters['status']==='refund') $q->whereNotNull('r.cancelled_at');
                elseif ($filters['status']==='bonus') $q->whereNull('r.cancelled_at')->where('r.state','settled')->where('c.bonus_prize_cents','>',0);
                elseif ($filters['status']==='rebate') $q->whereNull('r.cancelled_at')->where('r.state','settled')->where('c.rebate_cents','>',0);
                else { $q->whereNull('r.cancelled_at')->where('r.state','settled')->where('c.winner',$filters['status']==='win');
                    if($filters['status']==='lose')$q->where('c.rebate_cents',0)->where('c.bonus_prize_cents',0); }
            }
            return $this->dates($q, 'c.created_at', $filters);
        }
        if ($type === 'sides') {
            $q = DB::table('bingo_side_bets as s')->join('users as u', 'u.id', '=', 's.user_id')
                ->join('bingo_rounds as r', 'r.id', '=', 's.round_id')
                ->select('s.*','u.name as player_name','u.email as player_email','r.state','r.cancelled_at');
            $this->betScope($q, $actor, $network, $filters);
            $this->usersSearch($q, 'u', $filters['q']);
            if (!empty($filters['agent_id'])) $q->where('u.parent_agent_id', (int) $filters['agent_id']);
            if (!empty($filters['round'])) $q->where('s.round_id', (int) $filters['round']);
            if (in_array($filters['status'] ?? '', ['win','lose','pending','refund'], true)) {
                if ($filters['status'] === 'pending') $q->where('r.state', '!=', 'settled');
                elseif ($filters['status']==='refund') $q->whereNotNull('r.cancelled_at');
                elseif ($filters['status'] === 'win') $q->whereNull('r.cancelled_at')->where('r.state', 'settled')->where('s.payout_cents', '>', 0);
                else $q->whereNull('r.cancelled_at')->where('r.state', 'settled')->where('s.payout_cents', 0);
            }
            return $this->dates($q, 's.created_at', $filters);
        }
        if ($type === 'refunds') {
            $q = DB::table('wallet_entries as e')->join('wallets as w', 'w.id', '=', 'e.wallet_id')
                ->join('users as u', 'u.id', '=', 'w.user_id')
                ->where('e.delta_cents', '>', 0)
                ->whereIn('e.kind', ['bingo_bet_refund', 'bingo_side_refund', 'bingo_round_refund'])
                ->select('e.*', 'u.name as player_name', 'u.email as player_email');
            $this->betScope($q, $actor, $network, $filters);
            if (!empty($filters['agent_id'])) $q->where('u.parent_agent_id', (int) $filters['agent_id']);
            $this->usersSearch($q, 'u', $filters['q']);
            if (!empty($filters['round'])) {
                $round = (int) $filters['round'];
                $q->where(fn ($inner) => $inner
                    ->where('e.reference', 'like', 'bingo-refund:'.$round.':%')
                    ->orWhere('e.reference', 'like', 'round-refund:'.$round.':%'));
            }
            // Only references explicitly tagged to a round represent Bingo refunds.
            $q->where(fn ($inner) => $inner
                ->where('e.reference', 'like', 'bingo-refund:%')
                ->orWhere('e.reference', 'like', 'round-refund:%'));
            return $this->dates($q, 'e.created_at', $filters);
        }
        if ($type === 'commissions') {
            $q = DB::table('agent_commissions as c')->join('users as u', 'u.id', '=', 'c.agent_id');
            if ($isAdmin) {
                // All three levels must reconcile to the company's booked commission expense.
                // Account-management visibility remains L1-only; downstream names are not exposed.
                $q->select('c.*', DB::raw("CASE WHEN c.level = 1 THEN u.name ELSE 'Downline agent' END as agent_name"),
                    DB::raw("CASE WHEN c.level = 1 THEN u.email ELSE '' END as agent_email"));
            } else {
                $q->leftJoin('bingo_cards as src_card', 'src_card.id', '=', 'c.card_id')
                    ->leftJoin('users as src_player', 'src_player.id', '=', 'src_card.user_id')
                    ->select('c.*', 'u.name as agent_name', 'u.email as agent_email',
                        'src_player.name as source_player_name', 'src_player.email as source_player_email',
                        'src_card.commission_context as source_commission_context')
                    ->selectRaw(self::commissionSourceCase().' AS commission_source')
                    ->where('c.agent_id', $actor->id);
                if (!empty($filters['source'])) {
                    $q->whereRaw('('.self::commissionSourceCase().') = ?', [$filters['source']]);
                }
            }
            if (!empty($filters['level'])) $q->where('c.level', (int) $filters['level']);
            if (!$isAdmin && $filters['q'] !== '') {
                $q->where(function ($search) use ($filters) {
                    $needle = '%'.$filters['q'].'%';
                    $search->where('u.name', 'like', $needle)->orWhere('u.email', 'like', $needle)
                        ->orWhere('src_player.name', 'like', $needle)
                        ->orWhere('src_player.email', 'like', $needle);
                });
            } else {
                $this->usersSearch($q, 'u', $filters['q']);
            }
            if (!empty($filters['round'])) $q->where('c.round_id', (int) $filters['round']);
            return $this->dates($q, 'c.created_at', $filters);
        }
        if ($type === 'wallet') {
            $q = DB::table('wallet_entries as e')->join('wallets as w', 'w.id', '=', 'e.wallet_id')
                ->join('users as u', 'u.id', '=', 'w.user_id')
                ->select('e.*','u.name as account_name','u.email as account_email','u.role as account_role');
            if (!$isAdmin) $q->where('w.user_id', $actor->id);
            $this->usersSearch($q, 'u', $filters['q']);
            if (!empty($filters['kind'])) $q->where('e.kind', $filters['kind']);
            return $this->dates($q, 'e.created_at', $filters);
        }
        if ($type === 'cash') {
            $q = DB::table('cash_requests as c')->join('users as u', 'u.id', '=', 'c.user_id')
                ->select('c.*','u.name as account_name','u.email as account_email','u.role as account_role','u.parent_agent_id');
            if (!$isAdmin) $q->where(function($scope) use ($actor) {
                $scope->where('c.user_id', $actor->id)
                    ->orWhere(function($direct) use ($actor) {
                        $direct->where('c.kind','withdrawal')
                            ->where('u.role','player')
                            ->where('u.parent_agent_id',$actor->id);
                    });
            });
            if ($isAdmin && !empty($filters['role'])) $q->where('u.role',$filters['role']);
            $this->usersSearch($q, 'u', $filters['q']);
            if (in_array($filters['kind'] ?? '', ['load','withdrawal'], true)) $q->where('c.kind', $filters['kind']);
            if (in_array($filters['status'] ?? '', ['pending','approved','rejected'], true)) $q->where('c.status', $filters['status']);
            return $this->dates($q, 'c.created_at', $filters);
        }
        if ($type === 'transfers') {
            $playerTransfers = DB::table('agent_load_transfers')
                ->select('id', 'agent_id', 'player_id', 'amount_cents', 'reference', 'note', 'created_at', 'updated_at')
                ->selectRaw("'player' as recipient_role");
            $agentTransfers = DB::table('agent_downline_load_transfers')
                ->select('id', 'agent_id', 'recipient_agent_id as player_id', 'amount_cents', 'reference', 'note', 'created_at', 'updated_at')
                ->selectRaw("'agent' as recipient_role");
            $q = DB::query()->fromSub($playerTransfers->unionAll($agentTransfers), 't')
                ->join('users as a', 'a.id', '=', 't.agent_id')
                ->join('users as p', 'p.id', '=', 't.player_id')
                ->select('t.*', 'a.name as agent_name', 'a.email as agent_email',
                    'p.name as player_name', 'p.email as player_email', 'p.name as recipient_name', 'p.email as recipient_email');
            if (!$isAdmin) $q->where('t.agent_id', $actor->id);
            if (in_array($filters['kind'] ?? '', ['agent','player'], true)) $q->where('t.recipient_role', $filters['kind']);
            if ($filters['q']) {
                $q->where(fn ($inner) => $inner->where('p.name', 'like', '%'.$filters['q'].'%')
                    ->orWhere('p.email', 'like', '%'.$filters['q'].'%')
                    ->orWhere('a.name', 'like', '%'.$filters['q'].'%'));
            }
            return $this->dates($q, 't.created_at', $filters);
        }
        if ($type === 'rounds') {
            abort_unless($isAdmin, 403);
            $q = DB::table('bingo_rounds as r')->select('r.*');
            if (!empty($filters['round'])) $q->where('r.id', (int) $filters['round']);
            if (in_array($filters['status'] ?? '', ['betting','drawing','settled'], true)) $q->where('r.state', $filters['status']);
            return $this->dates($q, 'r.created_at', $filters);
        }
        abort(404);
    }

    private function companyStatementFor($rounds): array
    {
        $totals = (clone $rounds)->selectRaw('COUNT(*) as rounds, COALESCE(SUM(r.stake_cents),0) as card_stakes, COALESCE(SUM(r.side_stake_cents),0) as side_stakes, COALESCE(SUM(r.payout_cents),0) as pattern_paid, COALESCE(SUM(r.side_payout_cents),0) as side_paid, COALESCE(SUM(r.bonus_payout_cents),0) as bonus_paid, COALESCE(SUM(r.pattern_bonus_payout_cents),0) as pattern_bonus_paid, COALESCE(SUM(r.bonus_contribution_cents),0) as reserve_allocated, COALESCE(SUM(r.rebate_cents),0) as rebates, COALESCE(SUM(r.commission_cents),0) as agent_paid, COALESCE(SUM(FLOOR(r.stake_cents * r.commission_pool_bp / 10000)),0) as commission_budget')->first();
        // New rounds reserve the entire 70% allocation whether paid now or rolled over;
        // historical rounds keep their previous actual-payout accounting basis.
        $movementRounds=DB::table('bingo_pattern_pool_movements')->select('round_id')->distinct();
        $newAllocation=(int) DB::table('bingo_pattern_pool_movements')
            ->whereIn('round_id',(clone $rounds)->select('r.id'))->sum('allocated_cents');
        $v3RoundIds=DB::table('bingo_v15_pool_movements')->select('round_id')->distinct();
        $v3Contributions=(int) DB::table('bingo_v15_pool_movements')->whereIn('round_id',(clone $rounds)->select('r.id'))->sum('contribution_cents');
        $historicalPaid=(int) (clone $rounds)->whereNotIn('r.id',$movementRounds)->whereNotIn('r.id',$v3RoundIds)
            ->sum('r.payout_cents');
        $synthetic = (object) [
            'pattern_pool_reserved_cents'=>$newAllocation+$historicalPaid+$v3Contributions+$totals->bonus_paid,
            'stake_cents'=>$totals->card_stakes,'side_stake_cents'=>$totals->side_stakes,
            'payout_cents'=>$totals->pattern_paid,'side_payout_cents'=>$totals->side_paid,
            'bonus_payout_cents'=>$totals->bonus_paid,
            'pattern_bonus_payout_cents'=>$totals->pattern_bonus_paid, 'bonus_contribution_cents'=>$totals->reserve_allocated-$v3Contributions,
            'rebate_cents'=>$totals->rebates,'commission_cents'=>$totals->agent_paid,
            'commission_budget_cents'=>$totals->commission_budget,
        ];
        $statement = CompanyEarnings::round($synthetic);
        $statement['company_reconciles'] =
            $statement['stakes_cents'] ===
            $statement['recognized_prize_cost_cents'] +
            $statement['agent_paid_cents'] +
            $statement['reserve_allocated_cents'] +
            $statement['company_share_cents'];
        return ['statement'=>$statement, 'rounds'=>(int) $totals->rounds];
    }

    public function companyRounds(Request $request, array $filters)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $rounds = DB::table('bingo_rounds as r')->where('r.state', 'settled')->whereNull('r.cancelled_at');
        if (!empty($filters['round'])) $rounds->where('r.id', (int) $filters['round']);
        return $this->dates($rounds, 'r.settled_at', $filters);
    }

    public function data(string $section, Request $request): array
    {
        $filters = $this->filters($request);
        if ($section === 'company-earnings') abort_unless($request->user()->role === 'admin', 403);
        $out = ['filters' => $filters];
        $type = match ($section) {
            'bet-reports' => 'cards',
            'commission-reports' => 'commissions',
            'company-earnings' => null,
            'wallet-reports' => 'wallet',
            'cash-reports' => 'cash',
            'agent-loads', 'load-management', 'transfer-reports' => 'transfers',
            'reports' => 'rounds',
            default => null,
        };
        if ($type) {
            $query = $this->query($type, $request, $filters);
            $out['items'] = (clone $query)->orderByDesc($type === 'rounds' ? 'r.id' : ($type === 'wallet' ? 'e.id' : ($type === 'transfers' ? 't.id' : 'c.id')))->paginate(25)->withQueryString();
        }
        if ($section === 'bet-reports') {
            $cards = $this->query('cards', $request, $filters);
            $sides = $this->query('sides', $request, $filters);
            $out['betSourceTotals'] = $this->betSourceTotals($request, $filters);
            $out['betPeriodSummary'] = $this->betPeriodSummary($request, $filters);
            $out['cardCount'] = (clone $cards)->count();
            $out['cardStake'] = (int) (clone $cards)->sum('c.price_cents');
            $out['cardWon'] = (int) (clone $cards)->sum('p.amount_cents');
            $out['cardRebated'] = (int) (clone $cards)->sum('c.rebate_cents');
            $out['cardBonusWon'] = (int) (clone $cards)->sum('c.bonus_prize_cents');
            $out['sideCount'] = (clone $sides)->count();
            $out['sideStake'] = (int) (clone $sides)->sum('s.stake_cents');
            $out['sideWon'] = (int) (clone $sides)->sum('s.payout_cents');
            $out['sideItems'] = (clone $sides)->orderByDesc('s.id')->paginate(15, ['*'], 'side_page')->withQueryString();
            $refunds = $this->query('refunds', $request, $filters);
            $out['refundPaid'] = (int) (clone $refunds)->sum('e.delta_cents');
            $out['refundItems'] = (clone $refunds)->orderByDesc('e.id')->paginate(15, ['*'], 'refund_page')->withQueryString();
        }
        if (in_array($section, ['commission-reports','company-earnings'], true)) {
            $query = $this->query('commissions', $request, $filters);
            $out['paidTotal'] = (int) (clone $query)->sum('c.amount_cents');
            $out['commissionPeriodSummary'] = $this->commissionPeriodSummary($request, $filters);
            $out['entryCount'] = (clone $query)->count();
            $out['isCompanyReport'] = $request->user()->role === 'admin';
            if (!$out['isCompanyReport'] && $section === 'commission-reports') {
                // Group all matching settlements, not merely this paginator's 25 rows.
                $grouped = DB::query()->fromSub(
                    (clone $query)->select('c.amount_cents')->selectRaw(self::commissionSourceCase().' AS source_type'),
                    'classified'
                )->select('source_type')->selectRaw('SUM(amount_cents) AS total_cents')
                    ->groupBy('source_type')->pluck('total_cents', 'source_type');
                $out['commissionSourceTotals'] = [
                    'direct' => (int) ($grouped['direct'] ?? 0),
                    'downline' => (int) ($grouped['downline'] ?? 0),
                    'legacy' => (int) ($grouped['legacy'] ?? 0),
                ];

                // Show the originating (last in frozen chain) agent on the page.
                $originIds = [];
                foreach ($out['items'] as $item) {
                    $item->originating_agent_id = null;
                    if (($item->commission_source ?? '') !== 'downline') continue;
                    $chain = json_decode((string) ($item->source_commission_context ?? ''), true);
                    $last = is_array($chain) && count($chain) ? end($chain) : null;
                    $originId = is_array($last) ? (int) ($last['agent_id'] ?? 0) : 0;
                    if ($originId > 0) {
                        $item->originating_agent_id = $originId;
                        $originIds[$originId] = true;
                    }
                }
                $originNames = $originIds ? DB::table('users')
                    ->whereIn('id', array_keys($originIds))->pluck('name', 'id') : collect();
                foreach ($out['items'] as $item) {
                    $item->originating_agent_name = $item->originating_agent_id
                        ? ($originNames[$item->originating_agent_id] ?? 'Former/downline agent') : null;
                }
            }
            if ($out['isCompanyReport']) {
                $rounds = $this->companyRounds($request, $filters);
                $selected = $this->companyStatementFor($rounds);
                $out['companyStatement'] = $selected['statement'];
                $out['companySettledRounds'] = $selected['rounds'];
                $out['companyPeriodSummary'] = [];
                foreach (self::summaryPeriods($filters) as $period => $range) {
                    $summary = $this->companyStatementFor($this->companyRounds($request, $range));
                    $out['companyPeriodSummary'][$period] = $summary['statement']['company_share_cents'];
                }
                $out['companyRoundRows'] = (clone $rounds)->orderByDesc('r.id')->paginate(12, ['r.*'], 'company_page')->withQueryString();
                $byLevel = DB::table('agent_commissions as c')
                    ->whereIn('c.round_id', (clone $rounds)->select('r.id'))
                    ->selectRaw('c.level, COUNT(*) as entries, COALESCE(SUM(c.amount_cents),0) as paid')
                    ->groupBy('c.level')->get()->keyBy('level');
                $out['commissionLevels'] = [];
                for ($level=1; $level<=3; $level++) {
                    $out['commissionLevels'][$level] = [
                        'paid' => (int) ($byLevel->get($level)->paid ?? 0),
                        'entries' => (int) ($byLevel->get($level)->entries ?? 0),
                    ];
                }
                $out['reconciliationDifference'] = $out['companyStatement']['agent_paid_cents']
                    - array_sum(array_column($out['commissionLevels'], 'paid'));
                foreach ($out['commissionLevels'] as $level => $details) {
                    $out['commissionLevels'][$level]['actual_stake_percent'] = CompanyEarnings::percent(
                        $details['paid'], $out['companyStatement']['stakes_cents']
                    );
                }
                $directCards = DB::table('bingo_cards as c')->join('users as u','u.id','=','c.user_id')
                    ->whereNull('u.parent_agent_id')->whereIn('c.round_id',(clone $rounds)->select('r.id'));
                $out['directCardStakes'] = (int) $directCards->sum('c.price_cents');
                $directSides = DB::table('bingo_side_bets as s')->join('users as u','u.id','=','s.user_id')
                    ->whereNull('u.parent_agent_id')->whereIn('s.round_id',(clone $rounds)->select('r.id'));
                $out['directSideStakes'] = (int) $directSides->sum('s.stake_cents');
                $out['directPlayerStakes'] = $out['directCardStakes'] + $out['directSideStakes'];
                $out['v15ChannelReport'] = app(CompanyChannelReport::class)->totals($rounds);
            }
        }
        if ($section === 'wallet-reports') {
            $query = $this->query('wallet', $request, $filters);
            $out['creditTotal'] = (int) (clone $query)->where('e.delta_cents', '>', 0)->sum('e.delta_cents');
            $out['debitTotal'] = (int) (clone $query)->where('e.delta_cents', '<', 0)->sum('e.delta_cents');
            $out['entryCount'] = (clone $query)->count();
        }
        if ($section === 'cash-reports') {
            $query = $this->query('cash', $request, $filters);
            $out['approvedDeposits'] = (int) (clone $query)->where('c.status','approved')->where('c.kind','load')->sum('c.amount_cents');
            $out['approvedWithdrawals'] = (int) (clone $query)->where('c.status','approved')->where('c.kind','withdrawal')->sum('c.amount_cents');
            $out['pendingDeposits'] = (int) (clone $query)->where('c.status','pending')->where('c.kind','load')->sum('c.amount_cents');
            $out['pendingWithdrawals'] = (int) (clone $query)->where('c.status','pending')->where('c.kind','withdrawal')->sum('c.amount_cents');
            $out['pendingTotal'] = $out['pendingDeposits'] + $out['pendingWithdrawals'];
        }
        if (in_array($section, ['agent-loads','load-management','transfer-reports'], true)) {
            $query = $this->query('transfers', $request, $filters);
            $out['transferTotal'] = (int) (clone $query)->sum('t.amount_cents');
            $out['transferCount'] = (clone $query)->count();
            if (in_array($section, ['agent-loads','load-management'], true)) {
                $out['directPlayers'] = DB::table('users')->where('parent_agent_id', $request->user()->id)
                    ->where('role','player')->where('is_active',true)->orderBy('name')->get(['id','name','email']);
                $out['directAgents'] = DB::table('users')->where('parent_agent_id', $request->user()->id)
                    ->where('role','agent')->where('is_active',true)->orderBy('name')->get(['id','name','email','agent_level']);
            }
        }
        if ($section === 'reports') {
            $rounds = $this->query('rounds', $request, $filters);
            $aggregate = 'COALESCE(SUM(r.stake_cents),0) as stakes, COALESCE(SUM(r.side_stake_cents),0) as side_stakes, COALESCE(SUM(r.payout_cents),0) as prizes, COALESCE(SUM(r.rebate_cents),0) as rebates, COALESCE(SUM(r.bonus_contribution_cents),0) as bonus_contributions, COALESCE(SUM(r.bonus_payout_cents),0) as bonus_prizes, COALESCE(SUM(r.side_payout_cents),0) as side_prizes, COALESCE(SUM(r.commission_cents),0) as commissions';
            $out['roundTotals'] = (clone $rounds)->select(DB::raw($aggregate))->first();
            $out['settledTotals'] = (clone $rounds)->where('r.state','settled')->whereNull('r.cancelled_at')->select(DB::raw($aggregate))->first();
            $out['walletLiability'] = (int) DB::table('wallets as w')->join('users as u','u.id','=','w.user_id')
                ->whereIn('u.role',['agent','player'])->sum('w.balance_cents');
            $credits = DB::table('wallet_entries as e')->where('e.kind', 'company_manual_credit');
            $this->dates($credits, 'e.created_at', $filters);
            $out['companyCredits'] = (int) $credits->sum('e.delta_cents');
            $out['bonusReserve'] = (int) (DB::table('bingo_bonus_reserves')->where('id',1)->value('balance_cents') ?? 0);
            $out['cashOutReserved'] = (int) DB::table('cash_requests')->where('kind','withdrawal')->where('status','pending')->sum('amount_cents');
        }
        if ($section === 'agent-reports') {
            $out['betSourceTotals'] = $this->betSourceTotals($request, $filters);
            $out['betPeriodSummary'] = $this->betPeriodSummary($request, $filters);
            $isAdmin = $request->user()->role === 'admin';
            $network = $isAdmin ? [] : self::networkIds($request->user()->id);
            $agents = DB::table('users')->where('role', 'agent');
            if($isAdmin)$agents->where('agent_level',1)->whereNull('parent_agent_id'); else $agents->whereIn('id', array_merge([$request->user()->id], $network));
            if ($filters['q']) $this->usersSearch($agents, 'users', $filters['q']);
            $out['commissionPeriodSummary'] = $this->commissionPeriodSummary($request, $filters);
            $out['agentRows'] = $agents->orderBy('agent_level')->orderBy('name')->paginate(20)->withQueryString();
            foreach ($out['agentRows'] as $agent) {
                $players = DB::table('users')->where('role','player')->where('parent_agent_id', $agent->id);
                $agent->direct_players = (clone $players)->count();
                $agentNetwork = self::networkIds((int) $agent->id);
                $agent->team_players = DB::table('users')->where('role','player')->whereIn('id', $agentNetwork ?: [-1])->count();
                $teamBets = DB::table('bingo_cards as c')->whereIn('c.user_id',$agentNetwork ?: [-1]);
                $this->dates($teamBets, 'c.created_at', $filters);
                $agent->team_stake_cents = (int) $teamBets->sum('c.price_cents');
                $cardQuery = DB::table('bingo_cards as c')->join('users as p','p.id','=','c.user_id')->where('p.parent_agent_id', $agent->id);
                $this->dates($cardQuery, 'c.created_at', $filters);
                $agent->direct_stake_cents = (int) $cardQuery->sum('c.price_cents');
                $teamSides = DB::table('bingo_side_bets as s')->whereIn('s.user_id', $agentNetwork ?: [-1]);
                $this->dates($teamSides, 's.created_at', $filters);
                $agent->team_stake_cents += (int) $teamSides->sum('s.stake_cents');
                $directSides = DB::table('bingo_side_bets as s')->join('users as p','p.id','=','s.user_id')->where('p.parent_agent_id', $agent->id);
                $this->dates($directSides, 's.created_at', $filters);
                $agent->direct_stake_cents += (int) $directSides->sum('s.stake_cents');
                $agent->downline_stake_cents = $agent->team_stake_cents - $agent->direct_stake_cents;
                $comm = DB::table('agent_commissions')->where('agent_id', $agent->id);
                $this->dates($comm, 'created_at', $filters);
                $agent->earned_cents = (int) $comm->sum('amount_cents');
                $loads = DB::table('agent_load_transfers')->where('agent_id', $agent->id);
                $this->dates($loads, 'created_at', $filters);
                $agent->loaded_cents = (int) $loads->sum('amount_cents');
                $downlineLoads = DB::table('agent_downline_load_transfers')->where('agent_id', $agent->id);
                $this->dates($downlineLoads, 'created_at', $filters);
                $agent->loaded_cents += (int) $downlineLoads->sum('amount_cents');
            }
        }
        return $out;
    }
}
