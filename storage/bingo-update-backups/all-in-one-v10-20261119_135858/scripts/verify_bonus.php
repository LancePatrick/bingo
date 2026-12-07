<?php
require_once dirname(__DIR__).'/app/Services/PoolFundedBonus.php';
use App\Services\PoolFundedBonus;
for($i=0;$i<10000;$i++) {
    $stakes=random_int(100,1000000);
    $commissionBp=random_int(0,1000);
    $bonusBp=random_int(0,10000-$commissionBp);
    $allocation=PoolFundedBonus::contribution($stakes,$bonusBp);
    $commission=intdiv($stakes*$commissionBp,10000);
    $margin=PoolFundedBonus::retainedBeforeOperatingCosts($stakes,$commission,$allocation);
    if($margin+$allocation+$commission!==$stakes)throw new RuntimeException('Unreconciled pool');
    $starting=random_int(0,100000);$pot=$starting+$allocation;
    $prize=random_int(100,10000);
    $count=random_int(0,30);
    $paid=PoolFundedBonus::fundedPrize($pot,$prize,$count);
    if($paid>$pot||$paid<0||($count===0&&$paid!==0)) throw new RuntimeException('Unfunded award');
    if($pot<$prize&&$paid!==0) throw new RuntimeException('Unfunded threshold');
}
// Two ₱1 low-pool bets: company reserve contribution 70c each, 3.50c nominal agent pool,
// one eligible player gets ₱1 bonus on the second settled round once the reserve reaches ₱1.
$balance=0;
for($round=1;$round<=2;$round++) {
 $balance+=PoolFundedBonus::contribution(100,7000);
 $paid=PoolFundedBonus::fundedPrize($balance,100,1);
 if(($round===1&&$paid!==0)||($round===2&&$paid!==100))throw new RuntimeException('Solo prize eligibility regression');
 $balance-=$paid;
}
if($balance!==40)throw new RuntimeException('Reserve rollover regression');
echo "PASS: 10,000 reserve funding cases, 2-round solo prize, integer conservation and no unfunded bonus.\n";
