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

    public static function preview(object $round): array {
        if ($round->pattern !== 'all') return [];
        $weights = json_decode($round->pattern_weights_bp ?: 'null', true);
        $budgets = self::budgets((int)$round->stake_cents, (int)$round->prize_pool_bp, $weights);
        $counts = DB::table('bingo_pattern_winners')->where('round_id', $round->id)
            ->selectRaw('pattern, COUNT(*) as winner_count, COALESCE(SUM(amount_cents),0) as paid_cents')
            ->groupBy('pattern')->get()->keyBy('pattern');
        $out=[];
        foreach ($budgets as $name=>$value) $out[]=[
            'pattern'=>$name,'pool_cents'=>$value,
            'winner_count'=>(int)($counts->get($name)?->winner_count ?? 0),
            'paid_cents'=>(int)($counts->get($name)?->paid_cents ?? 0),
        ];
        return $out;
    }

    /** Called only inside the locked round transaction, once per draw. */
    public function capture(int $roundId, array $called, int $sequence): void {
        $awarded = DB::table('bingo_pattern_winners')->where('round_id', $roundId)->pluck('pattern')->flip()->all();
        $pending = array_diff(array_keys(self::WEIGHTS_BP), array_keys($awarded));
        if (!$pending) return;
        $cards = DB::table('bingo_cards')->where('round_id', $roundId)->orderBy('id')->get(['id','user_id','numbers']);
        foreach ($pending as $pattern) {
            foreach ($cards as $card) {
                if (!BingoEngine::hasPattern(json_decode($card->numbers,true),$called,$pattern)) continue;
                DB::table('bingo_pattern_winners')->insert([
                    'round_id'=>$roundId,'card_id'=>$card->id,'user_id'=>$card->user_id,
                    'pattern'=>$pattern,'completed_at_call'=>$sequence,'amount_cents'=>0,
                    'created_at'=>now(),'updated_at'=>now(),
                ]);
            }
        }
    }

    /** All outputs are real wallet payments; stores detailed wins plus one aggregated payout per card. */
    public function settle(object $round, WalletService $wallet): array {
        $weights = json_decode($round->pattern_weights_bp ?: 'null',true);
        $budgets = self::budgets((int)$round->stake_cents,(int)$round->prize_pool_bp,$weights);
        $rows = DB::table('bingo_pattern_winners')->where('round_id',$round->id)->orderBy('id')->get();
        $byPattern=$rows->groupBy('pattern'); $cardTotals=[]; $firstPattern=[]; $paid=0;
        foreach ($budgets as $pattern=>$pool) {
            $winners=$byPattern->get($pattern,collect());
            if ($winners->isEmpty()) continue;
            $base=intdiv($pool,$winners->count());$remainder=$pool%$winners->count();
            foreach ($winners as $index=>$win) {
                $amount=$base+($index<$remainder?1:0);
                DB::table('bingo_pattern_winners')->where('id',$win->id)->update(['amount_cents'=>$amount,'updated_at'=>now()]);
                $cardTotals[$win->card_id]=($cardTotals[$win->card_id]??0)+$amount;
                $firstPattern[$win->card_id]??=$pattern;
                $paid+=$amount;
            }
        }
        foreach($cardTotals as $cardId=>$amount) {
            $card=DB::table('bingo_cards')->where('id',$cardId)->first(['user_id']);
            if ($amount>0) $wallet->adjust((int)$card->user_id,$amount,'bingo_win','payout:'.$cardId);
            DB::table('bingo_payouts')->insert([
                'round_id'=>$round->id,'card_id'=>$cardId,'user_id'=>$card->user_id,
                'amount_cents'=>$amount,'created_at'=>now(),'updated_at'=>now(),
            ]);
            DB::table('bingo_cards')->where('id',$cardId)->update([
                'winner'=>true,'winning_pattern'=>$firstPattern[$cardId],'updated_at'=>now(),
            ]);
        }
        return ['paid_cents'=>$paid,'winning_cards'=>count($cardTotals)];
    }
}
