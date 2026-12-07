<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;

final class BingoWinnerFeed {
    public function latest(): ?array {
        $round=DB::table('bingo_rounds')->where('state','settled')->whereNull('cancelled_at')->orderByDesc('id')
            ->first(['id','pattern','settled_at','bonus_payout_cents','payout_cents','side_payout_cents']);
        if(!$round)return null;
        if ($round->pattern==='all') {
            $cards=DB::table('bingo_pattern_winners as b')->join('bingo_cards as c','c.id','=','b.card_id')
                ->join('users as u','u.id','=','b.user_id')->where('b.round_id',$round->id)
                ->where('b.amount_cents','>',0)->orderBy('b.id')->limit(15)
                ->get(['b.card_id','b.pattern','b.amount_cents','c.numbers','u.name as player_name'])
                ->map(fn($r)=>['type'=>'card','card_id'=>$r->card_id,'player_name'=>$r->player_name,
                    'pattern'=>$r->pattern,'numbers'=>json_decode($r->numbers,true),
                    'prize_cents'=>(int)$r->amount_cents])->all();
        } else {
        $cards=DB::table('bingo_cards as c')->join('users as u','u.id','=','c.user_id')
            ->leftJoin('bingo_payouts as p','p.card_id','=','c.id')
            ->where('c.round_id',$round->id)->where('c.winner',true)
            ->select('c.id','c.numbers','c.winning_pattern','u.name as player_name','p.amount_cents as prize_cents')
            ->orderBy('c.id')->limit(8)->get()->map(fn($r)=>[
                'type'=>'card','card_id'=>$r->id,'player_name'=>$r->player_name,
                'pattern'=>$r->winning_pattern,'numbers'=>json_decode($r->numbers,true),
                'prize_cents'=>(int)$r->prize_cents])->all();
        }
        // In local/testing demo mode only, keep the winner panel populated when a
        // settled round has no paid card winner. This is display-only: no wallet,
        // pool, commission, bet, payout, or report rows are written here.
        if (!$cards && config('bingo.demo_winners_enabled') === true) {
            $cards = $round->pattern === 'all'
                ? DemoWinnerCatalog::forAllPatterns((int)$round->id)
                : [DemoWinnerCatalog::forRound((int)$round->id, (string)$round->pattern)];
        }

        $bonus=DB::table('bingo_bonus_wins as b')->join('users as u','u.id','=','b.user_id')
            ->where('b.round_id',$round->id)
            ->select('b.card_id','b.amount_cents','u.name as player_name')
            ->get()->map(fn($r)=>['type'=>'bonus','card_id'=>$r->card_id,
                'player_name'=>$r->player_name,'prize_cents'=>(int)$r->amount_cents])->all();
        $side=DB::table('bingo_side_bets as s')->join('users as u','u.id','=','s.user_id')
            ->where('s.round_id',$round->id)->where('s.payout_cents','>',0)
            ->select('s.selected_number','s.payout_cents','u.name as player_name')->limit(8)->get()
            ->map(fn($r)=>['type'=>'lucky_ball','number'=>$r->selected_number,
                'player_name'=>$r->player_name,'prize_cents'=>(int)$r->payout_cents])->all();
        return ['round_id'=>(int)$round->id,'pattern'=>$round->pattern,
            'draws'=>DB::table('bingo_draws')->where('round_id',$round->id)->orderBy('sequence')->pluck('number')->map(fn($n)=>(int)$n)->all(),
            'settled_at'=>$round->settled_at,'winners'=>array_merge($cards,$side,$bonus)];
    }
}
