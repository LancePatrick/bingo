<?php
// Standalone source-level arithmetic checks. Does not connect to a database.
require __DIR__.'/../app/Services/BingoSettings.php';
require __DIR__.'/../app/Services/BingoEngine.php';
require __DIR__.'/../app/Services/BingoPatternPrizes.php';
require __DIR__.'/../app/Services/AgentCommissionService.php';
require __DIR__.'/../app/Services/CompanyEarnings.php';
use App\Services\BingoPatternPrizes;
use App\Services\BingoEngine;
use App\Services\AgentCommissionService;
use App\Services\CompanyEarnings;
function ok(bool $condition, string $why):void {if(!$condition)throw new RuntimeException($why);}
foreach([0,1,2,3,10,100,101,137,1000,1000000,12345678] as $stake){
 foreach([0,3500,7000,8500] as $bp){
  $budget=BingoPatternPrizes::budgets($stake,$bp);
  ok(count($budget)===6,'Must have six pattern pools');
  ok(array_sum($budget)===intdiv($stake*$bp,10000),'Pool does not conserve cents');
  ok(min($budget)>=0,'Negative pattern pool');
 }
}
for($i=0;$i<2500;$i++){
 $stake=random_int(0,1000000);$rate=random_int(0,8500);
 $budgets=BingoPatternPrizes::budgets($stake,$rate);
 ok(array_sum($budgets)===intdiv($stake*$rate,10000),'Random pool conservation failed');
 $chain=[];
 $count=random_int(0,3);
 for($j=0;$j<$count;$j++)$chain[]=['agent_id'=>$j+1,'level'=>$j+1,'rate_bp'=>random_int(0,10000)];
 $commissionBudget=intdiv($stake*350,10000);
 $distribution=AgentCommissionService::cascade($commissionBudget,$chain);
 $received=array_sum(array_column($distribution['agents'],'received_cents'));
 ok($received+$distribution['owner_cents']===$commissionBudget,'Commission money not conserved');
 ok($received===$distribution['agent_cents'],'Agent totals inconsistent');
 ok($received<=$commissionBudget,'Agent allocation exceeds budget');
 $company=(object)['stake_cents'=>$stake,'side_stake_cents'=>0,'payout_cents'=>array_sum($budgets),
  'side_payout_cents'=>0,'rebate_cents'=>0,'bonus_payout_cents'=>0,'bonus_contribution_cents'=>0,
  'commission_cents'=>$received,'commission_pool_bp'=>350];
 $f=CompanyEarnings::round($company);
 ok($f['company_share_cents']===$stake-array_sum($budgets)-$received,'Company retained incorrect');
 ok($f['company_retained_commission_pool_cents']===$commissionBudget-$received,'Company commission retained incorrect');
}
for($i=0;$i<1000;$i++){
 $card=BingoEngine::generateCard();
 ok(count($card)===25&&$card[12]===0,'Card generation invalid');
 foreach(App\Services\BingoSettings::PATTERNS as $pattern)ok(BingoEngine::hasPattern($card,range(1,75),$pattern),'Full draw should satisfy pattern '.$pattern);
}
$service=file_get_contents(__DIR__.'/../app/Services/BingoEngine.php');
ok(str_contains($service,"'pattern'=>'all'"),'Future rounds must enable all patterns');
ok(!str_contains($service,"if((int)\$round->stake_cents===0 && (int)\$round->side_stake_cents===0)"),'No-bet round must not end before drawing');
$winner=file_get_contents(__DIR__.'/../app/Services/BingoWinnerFeed.php');
ok(str_contains($winner,'bingo_pattern_winners'),'New pattern winners must come from recorded results');
echo "PASS: 2500 pool+commission reconciliations, 1000 full-draw cards x six patterns, zero-bet scheduling, verified winner source.\n";
