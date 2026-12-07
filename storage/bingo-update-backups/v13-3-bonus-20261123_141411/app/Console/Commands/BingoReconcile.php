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
                $patternBudgets=\App\Services\BingoPatternPrizes::budgets((int)$round->stake_cents,(int)$round->prize_pool_bp,json_decode($round->pattern_weights_bp?:'null',true));
                if($cardWins>array_sum($patternBudgets))$errors[]="Round $id: prizes exceed card pool";
            }
            $sideWins=(int)DB::table('bingo_side_bets')->where('round_id',$id)->sum('payout_cents');
            $commissions=(int)DB::table('agent_commissions')->where('round_id',$id)->sum('amount_cents');
            $commissionBudget=intdiv((int)$round->stake_cents*(int)$round->commission_pool_bp,10000);
            if($commissions>$commissionBudget)$errors[]="Round $id: agent commissions $commissions exceed budget $commissionBudget";
            $bonuses=(int)DB::table('bingo_bonus_wins')->where('round_id',$id)->sum('amount_cents');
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
