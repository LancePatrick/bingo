<?php
namespace App\Services\BingoV15;

use App\Services\BingoEngine;
use App\Services\WalletService;
use DomainException;
use Illuminate\Support\Facades\DB;

/** v3 engine: immutable round settings and one authoritative, locked pool. */
final class BingoV15Live {
    public static function snapshot(?object $round=null): array {
        if($round && !empty($round->v15_settings_json)) {
            $saved=json_decode($round->v15_settings_json,true,512,JSON_THROW_ON_ERROR);
            SettingsRules::validate($saved);
            return $saved;
        }
        return app(GameSettingsRepository::class)->current()['settings'];
    }
    public static function prizes(object $round): array {return self::snapshot($round)['prizes_cents'];}
    /** Four cells at the corners of a rectangle, offset around the 5×5 card each new round. */
    public static function fourCornerLayouts(): array {
        return [
            [0,4,20,24], [1,3,16,18], [5,9,20,24], [6,8,16,18],
            [0,3,20,23], [1,4,21,24], [5,8,15,18], [6,9,16,19],
        ];
    }
    public static function masks(int $roundId, ?object $round=null): array {
        $line=['horizontal','vertical','diagonal'][$roundId%3];
        $payload=($round!==null && !empty($round->v15_settings_json))
            ? json_decode((string)$round->v15_settings_json,true) : null;
        if((int)($payload['corner_layout_version']??1) >= 2) {
            $variants=self::fourCornerLayouts();
            $index=($roundId-1)%count($variants);
            return ['corners'=>'four_offset_'.($index+1),
                'corners_cells'=>$variants[$index], 'line'=>$line];
        }
        // Existing active/settled rounds retain their original immutable rule.
        return ['corners'=>$roundId%2?'classic':'outer_box','line'=>$line];
    }
    public static function matches(array $card,array $called,string $pattern,int $roundId,?array $roundMasks=null): bool {
        if(count($card)!==25)return false;
        $seen=array_fill_keys($called,true);
        $complete=static function(array $indices)use($card,$seen):bool {
            foreach($indices as $i)if((int)$card[$i]!==0&&!isset($seen[(int)$card[$i]]))return false;
            return true;
        };
        $masks=$roundMasks??self::masks($roundId);
        if($pattern==='corners')return $complete($masks['corners_cells']??($masks['corners']==='classic'?[0,4,20,24]:[0,1,2,3,4,5,9,10,14,15,19,20,21,22,23,24]));
        if($pattern==='line') {
            $variant=$masks['line'];
            if($variant==='diagonal')return $complete([0,6,12,18,24])||$complete([4,8,12,16,20]);
            for($i=0;$i<5;$i++)if($complete($variant==='horizontal'?array_map(fn($c)=>5*$i+$c,range(0,4)):array_map(fn($r)=>5*$r+$i,range(0,4))))return true;
            return false;
        }
        return BingoEngine::hasPattern($card,$called,$pattern);
    }
    /** Count each captured winner's full fixed prize, including multiple winners in one pattern. */
    public static function committedPrizeCents(array $winnerPatterns, array $prizes): int {
        $total=0;
        foreach($winnerPatterns as $pattern){
            if(!array_key_exists($pattern,$prizes) || !is_int($prizes[$pattern]) || $prizes[$pattern]<0)
                throw new DomainException('Invalid committed prize pattern');
            $total+=$prizes[$pattern];
        }
        return $total;
    }
    public static function initializeSharedPool(): void {
        $pool=DB::table('bingo_v15_shared_pool')->where('id',1)->lockForUpdate()->first();
        if(!$pool)throw new DomainException('Shared pool migration is not installed');
        if($pool->legacy_imported_at!==null)return;
        // Executed only at NEW ROUND creation, after the previous legacy round is settled.
        $legacy=(int)DB::table('bingo_pattern_pool_balances')->sum('balance_cents');
        $bonus=(int)(DB::table('bingo_bonus_reserves')->where('id',1)->value('balance_cents')??0);
        $carry=$legacy+$bonus;
        DB::table('bingo_v15_shared_pool')->where('id',1)->update(['balance_cents'=>$carry,'legacy_imported_at'=>now(),'updated_at'=>now()]);
        DB::table('audit_events')->insert(['action'=>'v15_pool_legacy_balance_imported','details'=>json_encode(['pattern_reserves_cents'=>$legacy,'bonus_reserve_cents'=>$bonus,'shared_cents'=>$carry]),'created_at'=>now(),'updated_at'=>now()]);
        // Legacy balances are frozen for historical audit only; version 3 uses this shared pool exclusively.
    }
    public static function capture(int $roundId,array $called,int $sequence,object $round): void {
        if($sequence>75)return;
        $settings=self::snapshot($round);$prizes=$settings['prizes_cents'];
        $already=DB::table('bingo_pattern_winners')->where('round_id',$roundId)->pluck('pattern')->all();
        $attempted=DB::table('bingo_v15_pattern_attempts')->where('round_id',$roundId)->pluck('pattern')->all();
        $pending=array_diff(array_keys($prizes),$already,$attempted);
        if(!$pending)return;
        $pool=DB::table('bingo_v15_shared_pool')->where('id',1)->lockForUpdate()->first();
        $allocation=FinancialRules::allocation((int)$round->stake_cents,$settings['allocation']);
        // 50% of RTP budget is the maximum star spend. Remaining RTP plus 10% base is guaranteed pool funding.
        $companyCents=intdiv($allocation['company_units'],100);
        $agentCents=intdiv($allocation['agent_pool_units'],100);
        $baseCents=intdiv($allocation['base_pool_units'],100);
        $rtpCents=(int)$round->stake_cents-$companyCents-$agentCents-$baseCents;
        $maxStar=intdiv($rtpCents*(int)$settings['allocation']['star_max_percent_of_rtp_budget'],100);
        $guaranteed=$rtpCents-$maxStar+$baseCents;
        $reserved=self::committedPrizeCents($already,$prizes);
        $available=max(0,(int)$pool->balance_cents+$guaranteed-$reserved);
        $cards=DB::table('bingo_cards')->where('round_id',$roundId)->orderBy('id')->get(['id','user_id','numbers']);
        $roundMasks=self::masks($roundId,$round);
        foreach($pending as $pattern) {
            if($pattern==='checkered'&&$sequence>(int)$settings['checkered_last_eligible_ball'])continue;
            $prize=(int)$prizes[$pattern];if($available<$prize)continue;
            $eligible=[];
            foreach($cards as $card)if(self::matches(json_decode($card->numbers,true),$called,$pattern,$roundId,$roundMasks))$eligible[]=$card;
            if(!$eligible)continue;
            $chance=PoolRules::chanceBasisPoints($available,$prize,(int)$settings['probability']['initial_bp'],
                (int)$settings['probability']['increase_bp_per_funded_prize_multiple'],(int)$settings['probability']['maximum_bp']);
            $roll=random_int(1,10000);
            $passed=$roll<=$chance;
            DB::table('bingo_v15_pattern_attempts')->insert(['round_id'=>$roundId,'pattern'=>$pattern,
                'called_at_sequence'=>$sequence,'chance_bp'=>$chance,'rolled'=>$roll,
                'eligible_pool_cents'=>$available,'passed'=>$passed,'created_at'=>now(),'updated_at'=>now()]);
            if(!$passed)continue;
            $maxWinners=min((int)($settings['pattern_max_winners'][$pattern]??1),count($eligible),intdiv($available,$prize));
            // Select distinct real qualifying cards uniformly without purchase-order bias.
            for($i=count($eligible)-1;$i>0;$i--){
                $j=random_int(0,$i);
                [$eligible[$i],$eligible[$j]]=[$eligible[$j],$eligible[$i]];
            }
            for($i=0;$i<$maxWinners;$i++){
                $winner=$eligible[$i];
                DB::table('bingo_pattern_winners')->insert(['round_id'=>$roundId,'card_id'=>$winner->id,'user_id'=>$winner->user_id,
                    'pattern'=>$pattern,'completed_at_call'=>$sequence,'amount_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
                $available-=$prize;
            }
        }
    }
    public static function settle(object $round,WalletService $wallet,array $called): array {
        if(DB::table('bingo_v15_pool_movements')->where('round_id',$round->id)->exists())throw new DomainException('Round already settled in shared pool');
        $settings=self::snapshot($round);$allocation=FinancialRules::allocation((int)$round->stake_cents,$settings['allocation']);
        $baseCents=intdiv($allocation['base_pool_units'],100);
        $companyCents=intdiv($allocation['company_units'],100);
        $agentCents=intdiv($allocation['agent_pool_units'],100);
        $rtpCents=(int)$round->stake_cents-$companyCents-$agentCents-$baseCents;
        $starBudget=intdiv($rtpCents*(int)$settings['allocation']['star_max_percent_of_rtp_budget'],100);
        $pool=DB::table('bingo_v15_shared_pool')->where('id',1)->lockForUpdate()->first();
        if(!$pool||$pool->legacy_imported_at===null)throw new DomainException('Shared pool not initialized');
        $cards=DB::table('bingo_cards')->where('round_id',$round->id)->orderBy('id')->get(['id','user_id','numbers','star_index']);
        $calledSet=array_flip($called);$starPaid=0;
        // All triggered stars get a fair randomized draw order rather than granting
        // the earliest purchased cards priority when the budget is exhausted.
        $eligibleStars=[];
        foreach($cards as $card) {
            if($card->star_index===null)continue;
            $numbers=json_decode($card->numbers,true);
            $number=(int)($numbers[(int)$card->star_index]??0);
            if($number>0&&isset($calledSet[$number]))$eligibleStars[]=['card'=>$card,'number'=>$number];
        }
        for($i=count($eligibleStars)-1;$i>0;$i--){
            $j=random_int(0,$i);
            [$eligibleStars[$i],$eligibleStars[$j]]=[$eligibleStars[$j],$eligibleStars[$i]];
        }
        foreach($eligibleStars as $eligible) {
            if($starPaid>=$starBudget)break;
            $card=$eligible['card'];$number=$eligible['number'];
            $remaining=$starBudget-$starPaid;
            $amount=random_int(1,min(100,$remaining));
            $sequence=array_search($number,$called,true);
            DB::table('bingo_v15_star_wins')->insert(['round_id'=>$round->id,'card_id'=>$card->id,'user_id'=>$card->user_id,
                'number'=>$number,'called_at_sequence'=>$sequence+1,'amount_cents'=>$amount,'created_at'=>now(),'updated_at'=>now()]);
            $wallet->adjust((int)$card->user_id,$amount,'star_bonus','star:'.$round->id.':'.$card->id);
            DB::table('bingo_cards')->where('id',$card->id)->increment('bonus_prize_cents',$amount,['updated_at'=>now()]);
            $starPaid+=$amount;
        }
        $contribution=$rtpCents+$baseCents-$starPaid;
        $available=(int)$pool->balance_cents+$contribution;
        $winnerRows=DB::table('bingo_pattern_winners')->where('round_id',$round->id)->orderBy('id')->get();
        $totals=[];$firstPattern=[];$prizePaid=0;
        foreach($winnerRows as $winner) {
            $amount=(int)($settings['prizes_cents'][$winner->pattern]??0);
            if($amount<=0||$available<$amount)throw new DomainException('Shared pool cannot fund captured winning combination');
            $available-=$amount;$prizePaid+=$amount;
            $totals[$winner->card_id]=($totals[$winner->card_id]??0)+$amount;
            $firstPattern[$winner->card_id]??=$winner->pattern;
            DB::table('bingo_pattern_winners')->where('id',$winner->id)->update(['amount_cents'=>$amount,'updated_at'=>now()]);
        }
        foreach($totals as $cardId=>$amount){
            $card=$cards->firstWhere('id',$cardId);
            if(!$card)throw new DomainException('Missing winner card');
            $wallet->adjust((int)$card->user_id,$amount,'bingo_win','payout:'.$cardId);
            DB::table('bingo_payouts')->insert(['round_id'=>$round->id,'card_id'=>$cardId,'user_id'=>$card->user_id,
                'amount_cents'=>$amount,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('bingo_cards')->where('id',$cardId)->update(['winner'=>true,'winning_pattern'=>$firstPattern[$cardId],'updated_at'=>now()]);
        }
        DB::table('bingo_v15_shared_pool')->where('id',1)->update([
            'balance_cents'=>$available,'contributed_cents'=>(int)$pool->contributed_cents+$contribution,
            'paid_cents'=>(int)$pool->paid_cents+$prizePaid,'updated_at'=>now()]);
        DB::table('bingo_v15_pool_movements')->insert(['round_id'=>$round->id,'before_cents'=>$pool->balance_cents,
            'contribution_cents'=>$contribution,'pattern_paid_cents'=>$prizePaid,'star_paid_cents'=>$starPaid,
            'after_cents'=>$available,'created_at'=>now(),'updated_at'=>now()]);
        return ['paid_cents'=>$prizePaid,'bonus_paid_cents'=>$starPaid,'winning_cards'=>count($totals),'contribution_cents'=>$contribution];
    }
}
