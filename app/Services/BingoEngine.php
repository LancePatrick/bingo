<?php
namespace App\Services;
use DomainException;
use Illuminate\Support\Facades\DB;
final class BingoEngine {
    public static function letter(int $n):string {if($n<1||$n>75)throw new DomainException('Ball must be 1 to 75');return 'BINGO'[intdiv($n-1,15)];}
    public static function generateCard():array {
        $cols=[];
        for($c=0;$c<5;$c++){
            $nums=range($c*15+1,$c*15+15);
            for($i=count($nums)-1;$i>0;$i--){$j=random_int(0,$i);[$nums[$i],$nums[$j]]=[$nums[$j],$nums[$i]];}
            $cols[$c]=array_slice($nums,0,5);
        }
        $numbers=[];
        for($r=0;$r<5;$r++)for($c=0;$c<5;$c++)$numbers[]=$r===2&&$c===2?0:$cols[$c][$r];
        return $numbers;
    }
    public static function hasPattern(array $numbers,array $called,string $pattern):bool {
        if(count($numbers)!==25||!in_array($pattern,BingoSettings::PATTERNS,true))return false;
        $seen=array_fill_keys($called,true);
        $hit=static fn(int $index)=>$numbers[$index]===0||isset($seen[$numbers[$index]]);
        $full=static fn(array $positions)=>array_reduce($positions,static fn(bool $ok,int $p)=>$ok&&$hit($p),true);
        return match($pattern){
            'corners'=>$full([0,4,20,24]),
            'line'=>(function()use($full){for($i=0;$i<5;$i++){if($full(array_map(static fn($c)=>5*$i+$c,range(0,4)))||$full(array_map(static fn($r)=>5*$r+$i,range(0,4))))return true;}return false;})(),
            'x'=>$full([0,4,6,8,12,16,18,20,24]),
            'checkered'=>$full(array_values(array_filter(range(0,24),static fn($i)=>(intdiv($i,5)+($i%5))%2===0))),
            'plus'=>$full([2,7,10,11,12,13,14,17,22]),
            'blackout'=>$full(range(0,24)),
            default=>false,
        };
    }
    private function newRound(BingoSettings $settings):object {
        $nextId=(int)(DB::table('bingo_rounds')->max('id')??0)+1;
        $s=$settings->all();$now=now();
        $v15=\App\Services\BingoV15\BingoV15Live::snapshot();
        // New rounds only: preserve historical v15.3 outer-border rules for already-open rounds.
        $v15['corner_layout_version']=2;
        \App\Services\BingoV15\BingoV15Live::initializeSharedPool();
        // v3 uses its independently validated versioned allocation (RTP/Company/Agent/Pool).
        // Old legacy-side/reserve percentages must not prevent fresh v3 rounds from starting.
        $id=DB::table('bingo_rounds')->insertGetId([
            'state'=>'betting','mode'=>'automatic','pattern'=>'all','pattern_weights_bp'=>json_encode(BingoPatternPrizes::WEIGHTS_BP,JSON_THROW_ON_ERROR),'payout_rule_version'=>3,'v15_settings_json'=>json_encode($v15,JSON_THROW_ON_ERROR),'card_price_cents'=>$s['card_price_cents'],'side_price_cents'=>$s['side_price_cents'],
            'prize_pool_bp'=>$v15['allocation']['rtp_budget_bp'],'commission_pool_bp'=>$v15['allocation']['agent_pool_bp'],'side_pool_bp'=>$s['side_pool_bp'],
            'betting_seconds'=>$v15['betting_seconds'],'draw_seconds'=>$v15['draw_interval_seconds'],
            'minimum_pool_stake_cents'=>$s['minimum_pool_stake_cents'],'low_pool_rebate_bp'=>$s['low_pool_rebate_bp'],
            'low_pool_bonus_bp'=>$s['low_pool_bonus_bp'],'low_pool_bonus_prize_cents'=>$s['low_pool_bonus_prize_cents'],
            'betting_ends_at'=>$now->copy()->addSeconds($v15['betting_seconds']),'created_at'=>$now,'updated_at'=>$now,
        ]);
        return DB::table('bingo_rounds')->where('id',$id)->first();
    }
    public function current():object {
        return DB::transaction(function(){
            $round=DB::table('bingo_rounds')->orderByDesc('id')->lockForUpdate()->first();
            if (!$round) return $this->newRound(app(BingoSettings::class));
            // v13 compatibility: safely enable all patterns on a legacy round ONLY when
            // betting is still open and no player has placed ANY card or side stake.
            // Existing purchased cards, drawing rounds and past settlement are immutable.
            if ($round->pattern !== 'all' && $round->state === 'betting'
                && (int)$round->stake_cents === 0 && (int)$round->side_stake_cents === 0
                && !DB::table('bingo_cards')->where('round_id', $round->id)->exists()
                && !DB::table('bingo_side_bets')->where('round_id', $round->id)->exists()) {
                $weights = json_encode(BingoPatternPrizes::WEIGHTS_BP, JSON_THROW_ON_ERROR);
                DB::table('bingo_rounds')->where('id', $round->id)->update([
                    'pattern' => 'all', 'pattern_weights_bp' => $weights, 'updated_at' => now(),
                ]);
                $round->pattern = 'all';
                $round->pattern_weights_bp = $weights;
            }
            if ($round->state==='betting' && (int)($round->payout_rule_version??1)===1
                && (int)$round->stake_cents===0 && (int)$round->side_stake_cents===0
                && !DB::table('bingo_cards')->where('round_id',$round->id)->exists()
                && !DB::table('bingo_side_bets')->where('round_id',$round->id)->exists()) {
                DB::table('bingo_rounds')->where('id',$round->id)->update(['payout_rule_version'=>2,'updated_at'=>now()]);
                $round->payout_rule_version=2;
            }
            return $round;
        },3);
    }
    public function buy(int $userId,int $quantity,string $requestKey,WalletService $wallet,AgentCommissionService $commissions):array {
        if(!config('bingo.accept_bets'))throw new DomainException('Bingo purchases are disabled in this environment');
        if($quantity<1||$quantity>40)throw new DomainException('Choose 1–40 Bingo cards');
        if(!preg_match('/^[A-Za-z0-9_-]{12,64}$/',$requestKey))throw new DomainException('Invalid purchase request key');
        return DB::transaction(function()use($userId,$quantity,$requestKey,$wallet,$commissions){
            $prior=DB::table('bingo_purchase_requests')->where('user_id',$userId)->where('request_key',$requestKey)->first();
            if($prior){if((int)$prior->quantity!==$quantity)throw new DomainException('Purchase key reused with a different quantity');return json_decode($prior->card_ids,true);}
            $round=DB::table('bingo_rounds')->orderByDesc('id')->lockForUpdate()->first();
            if(!$round||$round->state!=='betting'||now()->greaterThanOrEqualTo($round->betting_ends_at))throw new DomainException('Betting is closed');
            $count=DB::table('bingo_cards')->where('round_id',$round->id)->where('user_id',$userId)->count();
            if($count+$quantity>100)throw new DomainException('Maximum 100 cards per round');
            $price=(int)$round->card_price_cents;$total=$price*$quantity;
            $wallet->adjust($userId,-$total,'bingo_bet','bet:'.$userId.':'.$requestKey,$userId);
            $snapshot=json_encode($commissions->snapshot($userId),JSON_THROW_ON_ERROR);
            $ids=[];
            for($i=0;$i<$quantity;$i++){
                $numbers=self::generateCard();
                $ids[]=DB::table('bingo_cards')->insertGetId(['round_id'=>$round->id,'user_id'=>$userId,'numbers'=>json_encode($numbers),'price_cents'=>$price,'commission_context'=>$snapshot,'star_index'=>(int)($round->payout_rule_version??1)===3?\App\Services\BingoV15\StarBonusRules::maybeChooseStarIndex($numbers, (int) config('bingo_v15.star_bonus.card_star_chance_percent', 50)):null,'created_at'=>now(),'updated_at'=>now()]);
                if((int)($round->payout_rule_version??1)===3) {
                    $settingsRecord=app(\App\Services\BingoV15\GameSettingsRepository::class)->current();
                    app(\App\Services\BingoV15\CommissionSnapshotRepository::class)->remember(
                        'bingo-card:'.$ids[array_key_last($ids)],max(1,(int)$settingsRecord['version']),
                        ['chain'=>json_decode($snapshot,true),'budget_bp'=>(int)$round->commission_pool_bp,'round_id'=>$round->id]);
                }
            }
            DB::table('bingo_purchase_requests')->insert(['user_id'=>$userId,'round_id'=>$round->id,'request_key'=>$requestKey,'quantity'=>$quantity,'card_ids'=>json_encode($ids),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('bingo_rounds')->where('id',$round->id)->increment('stake_cents',$total);
            return $ids;
        },3);
    }
    public function sideBet(int $userId,int $selected,WalletService $wallet):void {
        throw new DomainException('Lucky Ball has been retired.');
    }
    public function tick(?int $manualBall=null,?int $adminId=null):?int {
        return DB::transaction(function()use($manualBall,$adminId){
            $round=DB::table('bingo_rounds')->orderByDesc('id')->lockForUpdate()->first();
            if(!$round)$round=$this->newRound(app(BingoSettings::class));
            if($round->state==='settled'){
                if($manualBall!==null)throw new DomainException('This round is already settled');
                $this->newRound(app(BingoSettings::class));return null;
            }
            if($round->state==='betting'){
                if($manualBall!==null)throw new DomainException('Betting is still open');
                if(now()->lessThan($round->betting_ends_at))return null;
                DB::table('bingo_rounds')->where('id',$round->id)->update(['state'=>'drawing','next_draw_at'=>now(),'updated_at'=>now()]);
                $round->state='drawing';$round->next_draw_at=now();
            }
            if ((int)($round->payout_rule_version??1)!==3 && $round->pattern==='all' && !DB::table('bingo_cards')->where('round_id',$round->id)->exists()
                && !DB::table('bingo_side_bets')->where('round_id',$round->id)->exists()) {
                // Advance empty rounds after their 60-second betting window, without 75 useless calls.
                $this->settle($round,[]);
                return null;
            }
            if($manualBall!==null&&($round->mode!=='manual'||!$adminId))throw new DomainException('Manual ball selection is not enabled');
            if($round->mode==='manual'&&$manualBall===null)return null;
            if($manualBall!==null && now()->lessThan($round->next_draw_at))throw new DomainException('Wait for the next ball interval');
            if($manualBall===null&&now()->lessThan($round->next_draw_at))return null;
            $called=DB::table('bingo_draws')->where('round_id',$round->id)->orderBy('sequence')->pluck('number')->map(fn($n)=>(int)$n)->all();
            $remaining=array_values(array_diff(range(1,75),$called));
            if(!$remaining || ($round->pattern!=='all' && (int)$round->stake_cents<(int)$round->minimum_pool_stake_cents && count($called)>=20)){$this->settle($round,$called);return null;}
            if($manualBall!==null&&!in_array($manualBall,$remaining,true))throw new DomainException('Ball invalid or already called');
            $number=$manualBall??$remaining[random_int(0,count($remaining)-1)];$called[]=$number;
            $sequence=count($called);
            DB::table('bingo_draws')->insert(['round_id'=>$round->id,'number'=>$number,'sequence'=>$sequence,'admin_id'=>$adminId,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('bingo_rounds')->where('id',$round->id)->update(['ball_count'=>$sequence,'next_draw_at'=>now()->addSeconds((int)$round->draw_seconds),'updated_at'=>now()]);
            if($adminId)DB::table('audit_events')->insert(['actor_id'=>$adminId,'action'=>'manual_ball_released','details'=>json_encode(['round'=>$round->id,'ball'=>$number,'sequence'=>$sequence]),'created_at'=>now(),'updated_at'=>now()]);
            if($round->pattern==='all') {
                $patternService=app(BingoPatternPrizes::class);
                if ((int)($round->payout_rule_version??1)===3)
                    \App\Services\BingoV15\BingoV15Live::capture((int)$round->id,$called,$sequence,$round);
                else $patternService->capture((int)$round->id,$called,$sequence);
                $hasCards=DB::table('bingo_cards')->where('round_id',$round->id)->exists();
                // Six categories can be resolved early; 75 remains the maximum if blackout takes longer.
                if($sequence===75 || ((int)($round->payout_rule_version??1)!==3 && !$hasCards && $sequence>=1)
                    || ($hasCards && $patternService->hasAllPatternWinners((int)$round->id))) {
                    $this->settle($round,$called);
                }
                return $number;
            }
            $won=false;
            foreach(DB::table('bingo_cards')->where('round_id',$round->id)->where('winner',false)->get() as $card){
                if((int)$round->stake_cents<(int)$round->minimum_pool_stake_cents)continue;
                if(!self::hasPattern(json_decode($card->numbers,true),$called,$round->pattern))continue;
                $won=true;
                DB::table('bingo_cards')->where('id',$card->id)->update(['winner'=>true,'winning_pattern'=>$round->pattern,'updated_at'=>now()]);
            }
            $lowPool=(int)$round->stake_cents<(int)$round->minimum_pool_stake_cents;
            if(($lowPool&&$sequence===20)||(!$lowPool&&($won||$sequence===75)))$this->settle($round,$called);
            return $number;
        },3);
    }
    private function settle(object $round,array $called):void {
        if(DB::table('bingo_rounds')->where('id',$round->id)->value('state')==='settled')return;
        $lowPool=$round->pattern!=='all' && (int)$round->stake_cents<(int)$round->minimum_pool_stake_cents;
        $wallet=app(WalletService::class);
        $winningCardCount=0;
        if ($round->pattern==='all') {
            if ((int)($round->payout_rule_version??1)===3)
                $result=\App\Services\BingoV15\BingoV15Live::settle($round,$wallet,$called);
            else $result=app(BingoPatternPrizes::class)->settle($round,$wallet);
            $paid=$result['paid_cents'];$winningCardCount=$result['winning_cards'];
            $patternBonusPaid=(int)($round->payout_rule_version??1)===3?0:$result['bonus_paid_cents'];
        } else {
            $patternBonusPaid=0;
            $winners=DB::table('bingo_cards')->where('round_id',$round->id)->where('winner',true)->orderBy('id')->get();
            $pool=intdiv((int)$round->stake_cents*(int)$round->prize_pool_bp,10000);
            $base=$winners->count()?intdiv($pool,$winners->count()):0;
            $rem=$winners->count()?$pool%$winners->count():0;$paid=0;
            foreach($winners as $index=>$card){
                $amount=$base+($index<$rem?1:0);
                if($amount>0)$wallet->adjust((int)$card->user_id,$amount,'bingo_win','payout:'.$card->id);
                DB::table('bingo_payouts')->insert(['round_id'=>$round->id,'card_id'=>$card->id,'user_id'=>$card->user_id,'amount_cents'=>$amount,'created_at'=>now(),'updated_at'=>now()]);
                $paid+=$amount;
            }
            $winningCardCount=$winners->count();
        }
        $rebatesPaid=0; // Prior rebate records are preserved; new rounds issue funded cash prizes instead.
        $bonusContribution=(int)($result['contribution_cents']??0);
        $bonusPaid=(int)(((int)($round->payout_rule_version??1)===3)?$result['bonus_paid_cents']:0);
        $bonusWinnerCard=null;
        $reserveBefore=0;
        $reserveAfter=0;
        if ($lowPool) {
            // Allocate a disclosed portion of card stakes to a persistent, ring-fenced prize reserve.
            // The reserve, NOT admin-controlled ball outcomes, decides when a bonus can be paid.
            $bonusContribution=PoolFundedBonus::contribution((int)$round->stake_cents,(int)$round->low_pool_bonus_bp);
            $commissionBudget=intdiv((int)$round->stake_cents*(int)$round->commission_pool_bp,10000);
            $retained=PoolFundedBonus::retainedBeforeOperatingCosts((int)$round->stake_cents,$commissionBudget,$bonusContribution);
            if ($retained < intdiv((int)$round->stake_cents*1500,10000)) throw new DomainException('Low-pool reserve would violate the published minimum company share');
            $reserve=DB::table('bingo_bonus_reserves')->where('id',1)->lockForUpdate()->first();
            if (!$reserve) throw new DomainException('Funded bonus reserve is not initialized');
            $reserveBefore=(int)$reserve->balance_cents;
            $available=$reserveBefore+$bonusContribution;
            $cards=DB::table('bingo_cards')->where('round_id',$round->id)->orderBy('id')->get(['id','user_id']);
            $bonusPaid=PoolFundedBonus::fundedPrize($available,(int)$round->low_pool_bonus_prize_cents,$cards->count());
            if ($bonusPaid > 0) {
                // All paid Bingo cards in this round get one equal chance. One paid card => certain
                // award if funded. Clearly labeled BONUS WIN, never a fabricated Bingo pattern result.
                $selected=$cards[random_int(0,$cards->count()-1)];
                $bonusWinnerCard=(int)$selected->id;
                $wallet->adjust((int)$selected->user_id,$bonusPaid,'pool_bonus_win','bonus:'.$round->id.':'.$selected->id);
                DB::table('bingo_cards')->where('id',$selected->id)->update(['bonus_prize_cents'=>$bonusPaid,'updated_at'=>now()]);
                DB::table('bingo_bonus_wins')->insert([
                    'round_id'=>$round->id,'card_id'=>$selected->id,'user_id'=>$selected->user_id,
                    'amount_cents'=>$bonusPaid,'reserve_before_cents'=>$available,
                    'reserve_after_cents'=>$available-$bonusPaid,'created_at'=>now(),'updated_at'=>now()
                ]);
            }
            $reserveAfter=$available-$bonusPaid;
            DB::table('bingo_bonus_reserves')->where('id',1)->update([
                'balance_cents'=>$reserveAfter,
                'contributed_cents'=>(int)$reserve->contributed_cents+$bonusContribution,
                'awarded_cents'=>(int)$reserve->awarded_cents+$bonusPaid,
                'updated_at'=>now()
            ]);
        }
        $sideWinners=DB::table('bingo_side_bets')->where('round_id',$round->id)->where('selected_number',$called[0]??0)->orderBy('id')->get();
        $sidePool=intdiv((int)$round->side_stake_cents*(int)$round->side_pool_bp,10000);
        $sideBase=$sideWinners->count()?intdiv($sidePool,$sideWinners->count()):0;
        $sideRem=$sideWinners->count()?$sidePool%$sideWinners->count():0;$sidePaid=0;
        foreach($sideWinners as $index=>$bet){
            $amount=$sideBase+($index<$sideRem?1:0);
            if($amount>0)$wallet->adjust((int)$bet->user_id,$amount,'lucky_ball_win','sidewin:'.$bet->id);
            DB::table('bingo_side_bets')->where('id',$bet->id)->update(['payout_cents'=>$amount,'updated_at'=>now()]);$sidePaid+=$amount;
        }
        $commission=app(AgentCommissionService::class)->distributeRound((int)$round->id,(int)$round->commission_pool_bp,$wallet,(int)($round->payout_rule_version??1));
        DB::table('bingo_rounds')->where('id',$round->id)->update(['state'=>'settled','payout_cents'=>$paid,'rebate_cents'=>$rebatesPaid,'bonus_contribution_cents'=>$bonusContribution,'bonus_payout_cents'=>$bonusPaid,'pattern_bonus_payout_cents'=>$patternBonusPaid,'side_payout_cents'=>$sidePaid,'commission_cents'=>$commission,'winning_cards'=>$winningCardCount,'settled_at'=>now(),'updated_at'=>now()]);
        if((int)($round->payout_rule_version??1)===3) {
            app(\App\Services\BingoV15\ResultPublicationRepository::class)->markAfterSettlement(
                (int)$round->id,'settled',['round_id'=>(int)$round->id,'payout_cents'=>$paid,'star_paid_cents'=>$bonusPaid]);
        }
        DB::table('audit_events')->insert(['action'=>'round_settled','details'=>json_encode(['round_id'=>$round->id,'pattern'=>$round->pattern,'stake_cents'=>$round->stake_cents,'payout_cents'=>$paid,'rebate_cents'=>$rebatesPaid,'bonus_contribution_cents'=>$bonusContribution,'bonus_payout_cents'=>$bonusPaid,'pattern_bonus_payout_cents'=>$patternBonusPaid,'bonus_winner_card_id'=>$bonusWinnerCard,'bonus_reserve_before_cents'=>$reserveBefore,'bonus_reserve_after_cents'=>$reserveAfter,'low_pool'=>$lowPool,'side_paid_cents'=>$sidePaid,'agent_cents'=>$commission,'winners'=>$winningCardCount,'draws'=>count($called)]),'created_at'=>now(),'updated_at'=>now()]);
    }
}
