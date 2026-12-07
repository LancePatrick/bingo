<?php
namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

/** Six independently winnable patterns per round; only server-recorded purchased cards. */
final class BingoPatternPrizes {
    public const WEIGHTS_BP = [
        'corners' => 800,
        'line' => 1200,
        'x' => 1600,
        'checkered' => 1600,
        'plus' => 1800,
        'blackout' => 3000,
    ];

    /** Partition the main card prize budget with exact centavo conservation. */
    public static function budgets(int $stakesCents, int $prizePoolBp, ?array $weights = null): array {
        if ($stakesCents < 0 || $prizePoolBp < 0 || $prizePoolBp > 10000) throw new DomainException('Invalid pool');
        $weights ??= self::WEIGHTS_BP;
        // MySQL JSON columns may return object keys in a different order from PHP's
        // insertion order. Validate the *set* of six keys, then restore the official
        // pattern order for deterministic remainder allocation and display.
        $required = array_keys(self::WEIGHTS_BP);
        if (count($weights) !== count($required)
            || count(array_diff($required, array_keys($weights))) !== 0
            || count(array_diff(array_keys($weights), $required)) !== 0) {
            throw new DomainException('Pattern weights must contain the six known patterns');
        }
        $ordered = [];
        foreach ($required as $name) {
            $bp = $weights[$name];
            if (!is_int($bp) || $bp < 0 || $bp > 10000) {
                throw new DomainException('Invalid pattern weight: '.$name);
            }
            $ordered[$name] = $bp;
        }
        if (array_sum($ordered) !== 10000) {
            throw new DomainException('Pattern weights must total 100%');
        }
        $weights = $ordered;
        $total = intdiv($stakesCents * $prizePoolBp, 10000);
        $out = []; $remaining = $total;
        foreach ($weights as $name => $bp) {
            if (!is_int($bp) || $bp < 0 || $bp > 10000) throw new DomainException('Invalid pattern weight');
            $out[$name] = intdiv($total * $bp, 10000);
            $remaining -= $out[$name];
        }
        // Deterministic remainder: allocate remaining centavos according to fractional remainders.
        $order = array_keys($weights);
        usort($order, static fn($a, $b) => (($total * $weights[$b]) % 10000) <=> (($total * $weights[$a]) % 10000));
        for ($i=0; $i<$remaining; $i++) $out[$order[$i % count($order)]]++;
        return $out;
    }

    public const FIXED_PRIZES_CENTS = [
        'corners'=>5000,'line'=>5000,'x'=>7000,
        'checkered'=>8000,'plus'=>10000,'blackout'=>20000,
    ];

    public static function prizeSchedule(): array {
        return array_map(static fn($pattern,$prize)=>['pattern'=>$pattern,'prize_cents'=>$prize],
            array_keys(self::FIXED_PRIZES_CENTS),array_values(self::FIXED_PRIZES_CENTS));
    }

    /** Pure cents-based rule for fixed prize, optional excess Bonus Drop, and unspent reserve. */
    public static function resolvePool(int $availableCents,int $fixedCents,int $qualifiedCards): array {
        if ($availableCents<0 || $fixedCents<=0 || $qualifiedCards<0) throw new DomainException('Invalid reserve');
        // Do not pay an unfunded published prize or award an unqualified Bingo card.
        if ($qualifiedCards===0 || $availableCents<$fixedCents) {
            return ['fixed_cents'=>0,'bonus_cents'=>0,'remaining_cents'=>$availableCents,'funded'=>false];
        }
        // The entire excess above the fixed prize becomes a transparently labeled bonus.
        return ['fixed_cents'=>$fixedCents,'bonus_cents'=>$availableCents-$fixedCents,
            'remaining_cents'=>0,'funded'=>true];
    }

    /** Admin-only reserve preview. Never expose these balances to normal players. */
    public static function preview(object $round): array {
        if($round->pattern!=='all')return [];
        $weights=json_decode($round->pattern_weights_bp?:'null',true);
        $budgets=self::budgets((int)$round->stake_cents,(int)$round->prize_pool_bp,$weights);
        $balances=DB::table('bingo_pattern_pool_balances')->get()->keyBy('pattern');
        $movements=DB::table('bingo_pattern_pool_movements')->where('round_id',$round->id)->get()->keyBy('pattern');
        $counts=DB::table('bingo_pattern_winners')->where('round_id',$round->id)
            ->selectRaw('pattern, COUNT(*) as winner_count, COALESCE(SUM(amount_cents),0) as paid_cents')
            ->groupBy('pattern')->get()->keyBy('pattern');
        $out=[];
        foreach($budgets as $pattern=>$contribution){
            $movement=$movements->get($pattern);
            $carry=$movement?(int)$movement->balance_before_cents:(int)($balances->get($pattern)?->balance_cents??0);
            $available=$carry+$contribution;
            $out[]=['pattern'=>$pattern,'prize_cents'=>self::FIXED_PRIZES_CENTS[$pattern],
                'pool_cents'=>$available,'rollover_cents'=>$carry,
                'new_contribution_cents'=>$contribution,
                'remaining_cents'=>$movement?(int)$movement->balance_after_cents:$available,
                'fixed_paid_cents'=>$movement?(int)$movement->fixed_paid_cents:0,
                'bonus_paid_cents'=>$movement?(int)$movement->bonus_paid_cents:0,
                'winner_count'=>(int)($counts->get($pattern)?->winner_count??0),
                'paid_cents'=>$movement?(int)$movement->paid_cents:0];
        }
        return $out;
    }

    public function hasAllPatternWinners(int $roundId): bool {
        return DB::table('bingo_pattern_winners')->where('round_id',$roundId)
            ->distinct()->count('pattern')===count(self::WEIGHTS_BP);
    }

    /** Called by BingoEngine inside the locked round transaction. */
    public function capture(int $roundId,array $called,int $sequence): void {
        $awarded=DB::table('bingo_pattern_winners')->where('round_id',$roundId)->pluck('pattern')->flip()->all();
        $pending=array_diff(array_keys(self::WEIGHTS_BP),array_keys($awarded));
        if(!$pending)return;
        $cards=DB::table('bingo_cards')->where('round_id',$roundId)->orderBy('id')->get(['id','user_id','numbers']);
        foreach($pending as $pattern){
            foreach($cards as $card){
                if(!BingoEngine::hasPattern(json_decode($card->numbers,true),$called,$pattern))continue;
                DB::table('bingo_pattern_winners')->insert([
                    'round_id'=>$roundId,'card_id'=>$card->id,'user_id'=>$card->user_id,
                    'pattern'=>$pattern,'completed_at_call'=>$sequence,'amount_cents'=>0,
                    'created_at'=>now(),'updated_at'=>now()
                ]);
            }
        }
    }

    /** Must run inside BingoEngine's transactional settlement. */
    public function settle(object $round,WalletService $wallet): array {
        if ((int)($round->payout_rule_version??1)!==2) {
            return $this->settleLegacy($round,$wallet);
        }
        $weights=json_decode($round->pattern_weights_bp?:'null',true);
        $budgets=self::budgets((int)$round->stake_cents,(int)$round->prize_pool_bp,$weights);
        if(DB::table('bingo_pattern_pool_movements')->where('round_id',$round->id)->exists()) {
            throw new DomainException('This round has already consumed its pattern pools');
        }
        $rows=DB::table('bingo_pattern_winners')->where('round_id',$round->id)->orderBy('id')->get();
        $byPattern=$rows->groupBy('pattern');
        $allCards=DB::table('bingo_cards')->where('round_id',$round->id)->orderBy('id')->get(['id','user_id']);
        $cardTotals=[];$cardPatterns=[];$fixedPaid=0;$bonusPaid=0;
        // Fixed lock order prevents simultaneous settlements consuming the same reserves.
        $balances=DB::table('bingo_pattern_pool_balances')->orderBy('pattern')->lockForUpdate()->get()->keyBy('pattern');
        foreach($budgets as $pattern=>$contribution){
            $reserve=$balances->get($pattern);
            if(!$reserve)throw new DomainException('Prize reserve missing. Run migrations.');
            $before=(int)$reserve->balance_cents;
            $available=$before+$contribution;
            $winners=$byPattern->get($pattern,collect());
            $resolution=self::resolvePool($available,self::FIXED_PRIZES_CENTS[$pattern],$winners->count());
            $patternFixed=$resolution['fixed_cents'];
            $patternBonus=$resolution['bonus_cents'];
            if($patternFixed>0){
                $base=intdiv($patternFixed,$winners->count());
                $remainder=$patternFixed%$winners->count();
                foreach($winners as $i=>$winner){
                    $amount=$base+($i<$remainder?1:0);
                    DB::table('bingo_pattern_winners')->where('id',$winner->id)
                        ->update(['amount_cents'=>$amount,'updated_at'=>now()]);
                    if($amount>0){
                        $cardTotals[$winner->card_id]=($cardTotals[$winner->card_id]??0)+$amount;
                        $cardPatterns[$winner->card_id]??=$pattern;
                    }
                }
            }
            if($patternBonus>0){
                // Uniform CSPRNG among genuine paid cards, one eligible bonus card per pattern.
                // Pool bonus is NOT another Bingo pattern win and cannot be paid to a bot.
                $selected=$allCards[random_int(0,$allCards->count()-1)];
                $reference='pattern-bonus:'.$round->id.':'.$pattern.':'.$selected->id;
                $wallet->adjust((int)$selected->user_id,$patternBonus,'bingo_pattern_bonus',$reference);
                DB::table('bingo_pattern_bonus_wins')->insert([
                    'round_id'=>$round->id,'pattern'=>$pattern,'card_id'=>$selected->id,
                    'user_id'=>$selected->user_id,'amount_cents'=>$patternBonus,
                    'wallet_reference'=>$reference,'created_at'=>now(),'updated_at'=>now()
                ]);
                DB::table('bingo_cards')->where('id',$selected->id)
                    ->increment('bonus_prize_cents',$patternBonus,['updated_at'=>now()]);
            }
            $after=$resolution['remaining_cents'];
            DB::table('bingo_pattern_pool_balances')->where('pattern',$pattern)->update([
                'balance_cents'=>$after,'allocated_cents'=>(int)$reserve->allocated_cents+$contribution,
                'paid_cents'=>(int)$reserve->paid_cents+$patternFixed+$patternBonus,'updated_at'=>now()
            ]);
            DB::table('bingo_pattern_pool_movements')->insert([
                'round_id'=>$round->id,'pattern'=>$pattern,'balance_before_cents'=>$before,
                'allocated_cents'=>$contribution,'paid_cents'=>$patternFixed+$patternBonus,
                'fixed_paid_cents'=>$patternFixed,'bonus_paid_cents'=>$patternBonus,
                'balance_after_cents'=>$after,'created_at'=>now(),'updated_at'=>now()
            ]);
            $fixedPaid+=$patternFixed;$bonusPaid+=$patternBonus;
        }
        foreach($cardTotals as $cardId=>$amount){
            $card=$allCards->firstWhere('id',$cardId);
            if(!$card)throw new DomainException('Paid card no longer exists');
            $wallet->adjust((int)$card->user_id,$amount,'bingo_win','payout:'.$cardId);
            DB::table('bingo_payouts')->insert([
                'round_id'=>$round->id,'card_id'=>$cardId,'user_id'=>$card->user_id,
                'amount_cents'=>$amount,'created_at'=>now(),'updated_at'=>now()
            ]);
            DB::table('bingo_cards')->where('id',$cardId)->update([
                'winner'=>true,'winning_pattern'=>$cardPatterns[$cardId],'updated_at'=>now()
            ]);
        }
        return ['paid_cents'=>$fixedPaid,'bonus_paid_cents'=>$bonusPaid,
            'winning_cards'=>count($cardTotals)];
    }
    /** A paid round opened before the update must settle under its original rules. */
    private function settleLegacy(object $round,WalletService $wallet):array {
        $weights=json_decode($round->pattern_weights_bp?:'null',true);
        $budgets=self::budgets((int)$round->stake_cents,(int)$round->prize_pool_bp,$weights);
        $rows=DB::table('bingo_pattern_winners')->where('round_id',$round->id)->orderBy('id')->get();
        $byPattern=$rows->groupBy('pattern');$cardTotals=[];$firstPattern=[];$paid=0;
        foreach($budgets as $pattern=>$budget){
            $winners=$byPattern->get($pattern,collect());
            if($winners->isEmpty())continue;
            $base=intdiv($budget,$winners->count());$remainder=$budget%$winners->count();
            foreach($winners as $index=>$win){
                $amount=$base+($index<$remainder?1:0);
                DB::table('bingo_pattern_winners')->where('id',$win->id)
                    ->update(['amount_cents'=>$amount,'updated_at'=>now()]);
                if($amount<=0)continue;
                $cardTotals[$win->card_id]=($cardTotals[$win->card_id]??0)+$amount;
                $firstPattern[$win->card_id]??=$pattern;
                $paid+=$amount;
            }
        }
        foreach($cardTotals as $cardId=>$amount){
            $card=DB::table('bingo_cards')->where('id',$cardId)->first(['user_id']);
            if(!$card)throw new DomainException('Historic card missing');
            $wallet->adjust((int)$card->user_id,$amount,'bingo_win','payout:'.$cardId);
            DB::table('bingo_payouts')->insert([
                'round_id'=>$round->id,'card_id'=>$cardId,'user_id'=>$card->user_id,
                'amount_cents'=>$amount,'created_at'=>now(),'updated_at'=>now()
            ]);
            DB::table('bingo_cards')->where('id',$cardId)->update([
                'winner'=>true,'winning_pattern'=>$firstPattern[$cardId],'updated_at'=>now()
            ]);
        }
        return ['paid_cents'=>$paid,'bonus_paid_cents'=>0,'winning_cards'=>count($cardTotals)];
    }

}
