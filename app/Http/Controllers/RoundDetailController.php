<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\CompanyEarnings;

final class RoundDetailController {
    public function show(Request $request,int $round) {
        abort_unless($request->user()->role==='admin',403);
        $game=DB::table('bingo_rounds')->where('id',$round)->first();
        abort_unless($game,404);
        $draws=DB::table('bingo_draws')->where('round_id',$round)->orderBy('sequence')->get();
        // Preserve admin/direct-player visibility: agent-network player names aren't exposed here.
        $cards=DB::table('bingo_cards as c')->join('users as u','u.id','=','c.user_id')
            ->leftJoin('bingo_payouts as p','p.card_id','=','c.id')
            ->where('c.round_id',$round)->whereNull('u.parent_agent_id')
            ->select('c.id','u.name as player_name','c.price_cents','c.winner','c.bonus_prize_cents',
                'c.winning_pattern','p.amount_cents as payout_cents','c.created_at')
            ->orderBy('c.id')->paginate(25,['*'],'cards_page')->withQueryString();
        $sides=DB::table('bingo_side_bets as s')->join('users as u','u.id','=','s.user_id')
            ->where('s.round_id',$round)->whereNull('u.parent_agent_id')
            ->select('s.id','u.name as player_name','s.selected_number','s.stake_cents','s.payout_cents','s.created_at')
            ->orderBy('s.id')->paginate(15,['*'],'side_page')->withQueryString();
        $commissions=DB::table('agent_commissions')->where('round_id',$round)
            ->selectRaw('level, COUNT(*) as entries, COALESCE(SUM(amount_cents),0) as amount_cents')
            ->groupBy('level')->orderBy('level')->get();
        $refunds=DB::table('wallet_entries as e')->join('wallets as w','w.id','=','e.wallet_id')
            ->join('users as u','u.id','=','w.user_id')
            ->where('e.kind','bingo_round_refund')->where('e.reference','like','round-refund:'.$round.':%')
            ->whereNull('u.parent_agent_id')->select('e.id','u.name as player_name','e.delta_cents',
                'e.reference','e.created_at')->orderBy('e.id')->paginate(20,['*'],'refund_page')->withQueryString();
        $patternAwards=$game->pattern==='all' ? DB::table('bingo_pattern_winners as b')
            ->join('users as u','u.id','=','b.user_id')->whereNull('u.parent_agent_id')
            ->where('b.round_id',$round)->orderBy('b.id')
            ->get(['b.card_id','b.pattern','b.completed_at_call','b.amount_cents','u.name as player_name']) : collect();
        $patternPools=$game->pattern==='all' ? \App\Services\BingoPatternPrizes::preview($game) : [];
        $patternBonusAwards=$game->pattern==='all' ? DB::table('bingo_pattern_bonus_wins as b')
            ->join('users as u','u.id','=','b.user_id')->whereNull('u.parent_agent_id')
            ->where('b.round_id',$round)->orderBy('b.id')
            ->get(['b.card_id','b.pattern','b.amount_cents','b.wallet_reference','u.name as player_name']) : collect();
        $finance=CompanyEarnings::round($game);
        return view('portal.round-detail',compact('game','draws','cards','sides','commissions','refunds','finance','patternPools','patternAwards','patternBonusAwards'));
    }
}
