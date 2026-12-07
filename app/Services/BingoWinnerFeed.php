<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;

final class BingoWinnerFeed {
    public static function displayName(?string $first,?string $last,?string $full): string {
        $parts=preg_split('/\s+/',trim((string)$full));
        $given=trim((string)$first)?:($parts[0]??'Player');
        return $given.' *******';
    }
    public function current(int $roundId,int $version): array {
        if($version!==3)return [];
        return DB::table('bingo_pattern_winners as w')
            ->join('bingo_cards as c','c.id','=','w.card_id')
            ->join('users as u','u.id','=','w.user_id')
            ->where('w.round_id',$roundId)->orderBy('w.completed_at_call')->get([
                'w.round_id','w.card_id','w.pattern','w.amount_cents','w.completed_at_call',
                'c.numbers','u.name','u.first_name','u.last_name'])
            ->map(fn($w)=>['type'=>'card','round_id'=>(int)$w->round_id,'card_id'=>(int)$w->card_id,
                'player_name'=>self::displayName($w->first_name,$w->last_name,$w->name),
                'pattern'=>$w->pattern,'prize_cents'=>(int)$w->amount_cents,
                'pending'=>(int)$w->amount_cents===0,'completed_at_call'=>(int)$w->completed_at_call,
                'numbers'=>json_decode($w->numbers,true)])->all();
    }
    public function latest(): ?array {
        $round=DB::table('bingo_rounds')->where('state','settled')->whereNull('cancelled_at')->orderByDesc('id')
            ->first(['id','pattern','settled_at','bonus_payout_cents','payout_cents','side_payout_cents','payout_rule_version','v15_settings_json']);
        if(!$round)return null;
        if ($round->pattern==='all') {
            $cards=DB::table('bingo_pattern_winners as b')->join('bingo_cards as c','c.id','=','b.card_id')
                ->join('users as u','u.id','=','b.user_id')->where('b.round_id',$round->id)
                ->where('b.amount_cents','>',0)->orderBy('b.id')->limit(15)
                ->get(['b.card_id','b.pattern','b.amount_cents','c.numbers','u.name as player_name','u.first_name','u.last_name'])
                ->map(fn($r)=>['type'=>'card','card_id'=>$r->card_id,'player_name'=>self::displayName($r->first_name??null,$r->last_name??null,$r->player_name),
                    'pattern'=>$r->pattern,'numbers'=>json_decode($r->numbers,true),
                    'prize_cents'=>(int)$r->amount_cents])->all();
        } else {
        $cards=DB::table('bingo_cards as c')->join('users as u','u.id','=','c.user_id')
            ->leftJoin('bingo_payouts as p','p.card_id','=','c.id')
            ->where('c.round_id',$round->id)->where('c.winner',true)
            ->select('c.id','c.numbers','c.winning_pattern','u.name as player_name','u.first_name','u.last_name','p.amount_cents as prize_cents')
            ->orderBy('c.id')->limit(8)->get()->map(fn($r)=>[
                'type'=>'card','card_id'=>$r->id,'player_name'=>self::displayName($r->first_name??null,$r->last_name??null,$r->player_name),
                'pattern'=>$r->winning_pattern,'numbers'=>json_decode($r->numbers,true),
                'prize_cents'=>(int)$r->prize_cents])->all();
        }
        // Player-facing results are sourced only from stored and settled winning cards.

        $bonus=DB::table('bingo_bonus_wins as b')->join('users as u','u.id','=','b.user_id')
            ->where('b.round_id',$round->id)
            ->select('b.card_id','b.amount_cents','u.name as player_name','u.first_name','u.last_name')
            ->get()->map(fn($r)=>['type'=>'bonus','card_id'=>$r->card_id,
                'player_name'=>self::displayName($r->first_name??null,$r->last_name??null,$r->player_name),'prize_cents'=>(int)$r->amount_cents])->all();
        $side=[]; // Historical Lucky Ball payouts remain in the original audit tables.
        $stars=DB::table('bingo_v15_star_wins as s')->join('users as u','u.id','=','s.user_id')
            ->where('s.round_id',$round->id)->orderBy('s.id')->limit(12)
            ->get(['s.card_id','s.amount_cents','u.name as player_name','u.first_name','u.last_name'])
            ->map(fn($r)=>['type'=>'star','card_id'=>$r->card_id,'player_name'=>self::displayName($r->first_name,$r->last_name,$r->player_name),'prize_cents'=>(int)$r->amount_cents])->all();
        return ['round_id'=>(int)$round->id,'pattern'=>$round->pattern,
            'pattern_masks'=>(int)($round->payout_rule_version??1)===3?\App\Services\BingoV15\BingoV15Live::masks((int)$round->id,$round):[],
            'draws'=>DB::table('bingo_draws')->where('round_id',$round->id)->orderBy('sequence')->pluck('number')->map(fn($n)=>(int)$n)->all(),
            'settled_at'=>$round->settled_at,'winners'=>(int)($round->payout_rule_version??1)===3?$cards:array_merge($cards,$side,$bonus,$stars)];
    }
}
