<?php
namespace App\Console\Commands;
use App\Services\CompanyEarnings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class BingoReconcile extends Command {
    protected $signature='bingo:reconcile {--strict : Return error code on mismatch}';
    protected $description='Read-only audit of wallet ledgers and settled Bingo financial allocation';
    public function handle(): int {
        $errors=[];$checked=0;
        $wallets=DB::table('wallets')->orderBy('id')->cursor();
        foreach($wallets as $wallet){
            $delta=(int)DB::table('wallet_entries')->where('wallet_id',$wallet->id)->sum('delta_cents');
            if($delta!==(int)$wallet->balance_cents)$errors[]="Wallet {$wallet->id}: balance {$wallet->balance_cents}, ledger total {$delta}";
            $last=DB::table('wallet_entries')->where('wallet_id',$wallet->id)->orderByDesc('id')->value('balance_after_cents');
            if($last!==null && (int)$last!==(int)$wallet->balance_cents)$errors[]="Wallet {$wallet->id}: last ledger balance {$last} differs";
            $checked++;
        }
        $rounds=0;
        foreach(DB::table('bingo_rounds')->where('state','settled')->orderBy('id')->cursor() as $round){
            $rounds++;
            $id=(int)$round->id;
            if($round->cancelled_at!==null){
                $refunded=(int)DB::table('wallet_entries')->where('kind','bingo_round_refund')
                    ->where('reference','like','round-refund:'.$id.':%')->sum('delta_cents');
                $expected=(int)$round->stake_cents+(int)$round->side_stake_cents;
                if($refunded!==$expected)$errors[]="Canceled round $id: refunds $refunded, stakes $expected";
                continue;
            }
            $cardWins=(int)DB::table('bingo_payouts')->where('round_id',$id)->sum('amount_cents');
            if($round->pattern==='all'){
                $patternPaid=(int)DB::table('bingo_pattern_winners')->where('round_id',$id)->sum('amount_cents');
                if($cardWins!==$patternPaid)$errors[]="Round $id: pattern awards $patternPaid, card wallet payout total $cardWins";
                if((int)($round->payout_rule_version??1)===3){
                    $movement=DB::table('bingo_v15_pool_movements')->where('round_id',$id)->first();
                    if(!$movement)$errors[]="Round $id: missing shared pool movement";
                    else {
                        if((int)$movement->before_cents+(int)$movement->contribution_cents!==(int)$movement->pattern_paid_cents+(int)$movement->after_cents)
                            $errors[]="Round $id: shared pool does not balance";
                        if((int)$movement->pattern_paid_cents!==$cardWins)$errors[]="Round $id: shared pool/card payout mismatch";
                        if((int)$movement->star_paid_cents!==(int)$round->bonus_payout_cents)$errors[]="Round $id: Star Bonus/payout mismatch";
                    }
                } else {
                $patternBudgets=\App\Services\BingoPatternPrizes::budgets((int)$round->stake_cents,(int)$round->prize_pool_bp,json_decode($round->pattern_weights_bp?:'null',true));
                $movementRows=DB::table('bingo_pattern_pool_movements')->where('round_id',$id)->get();
                $patternBonus=(int)DB::table('bingo_pattern_bonus_wins')->where('round_id',$id)->sum('amount_cents');
                if((int)$round->pattern_bonus_payout_cents!==$patternBonus)
                    $errors[]="Round $id: pattern bonus stored vs ledger mismatch";
                $bonusCredits=(int)DB::table('wallet_entries')
                    ->where('kind','bingo_pattern_bonus')
                    ->where('reference','like','pattern-bonus:'.$id.':%')
                    ->sum('delta_cents');
                if($bonusCredits!==$patternBonus)
                    $errors[]="Round $id: bonus wallet credits do not match bonus awards";
                if($movementRows->isNotEmpty()) {
                    if($movementRows->count()!==6) $errors[]="Round $id: not all six pools have movements";
                    foreach($movementRows as $m){
                        if((int)$m->balance_before_cents+(int)$m->allocated_cents
                            !==(int)$m->paid_cents+(int)$m->balance_after_cents) {
                            $errors[]="Round $id pattern {$m->pattern}: rollover mismatch";
                        }
                    }
                    if($cardWins!==(int)$movementRows->sum('fixed_paid_cents')) $errors[]="Round $id: fixed awards differ from pool movements";
                    if($patternBonus!==(int)$movementRows->sum('bonus_paid_cents')) $errors[]="Round $id: bonus payouts differ from pool movements";
                    if($cardWins+$patternBonus!==(int)$movementRows->sum('paid_cents')) $errors[]="Round $id: total payout differs from pool movements";
                    if((int)$movementRows->sum('allocated_cents')!==array_sum($patternBudgets)) $errors[]="Round $id: contribution differs from prize budget";
                } elseif($cardWins>array_sum($patternBudgets)) {
                    $errors[]="Round $id: legacy prizes exceed card pool";
                }
                } // v2 six separate pattern pools
            }
            $sideWins=(int)DB::table('bingo_side_bets')->where('round_id',$id)->sum('payout_cents');
            $commissions=(int)DB::table('agent_commissions')->where('round_id',$id)->sum('amount_cents');
            $commissionBudget=intdiv((int)$round->stake_cents*(int)$round->commission_pool_bp,10000);
            if($commissions>$commissionBudget)$errors[]="Round $id: agent commissions $commissions exceed budget $commissionBudget";
            $bonuses=(int)($round->payout_rule_version??1)===3
                ? (int)DB::table('bingo_v15_star_wins')->where('round_id',$id)->sum('amount_cents')
                : (int)DB::table('bingo_bonus_wins')->where('round_id',$id)->sum('amount_cents');
            foreach(['payout_cents'=>$cardWins,'side_payout_cents'=>$sideWins,'commission_cents'=>$commissions,'bonus_payout_cents'=>$bonuses] as $field=>$actual){
                if((int)$round->$field!==$actual)$errors[]="Round $id $field: stored {$round->$field}, ledger {$actual}";
            }
            $share=CompanyEarnings::round($round);
            if($share['company_share_cents']<0)$errors[]="Round $id: negative retained share";
        }
        $this->info("Checked $checked wallets and $rounds settled rounds.");
        if(!$errors){$this->info('Reconciliation OK for checked totals.');return self::SUCCESS;}
        foreach(array_slice($errors,0,100) as $error)$this->error($error);
        if(count($errors)>100)$this->warn((count($errors)-100).' more mismatches not shown');
        $this->warn(count($errors).' mismatches detected. No records were changed.');
        return $this->option('strict')?self::FAILURE:self::SUCCESS;
    }
}
