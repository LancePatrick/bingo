<?php
require __DIR__.'/../app/Services/BingoPatternPrizes.php';
use App\Services\BingoPatternPrizes;
function need(bool $condition,string $msg):void {if(!$condition)throw new RuntimeException($msg);}
$prizes=BingoPatternPrizes::FIXED_PRIZES_CENTS;
need($prizes===['corners'=>5000,'line'=>5000,'x'=>7000,'checkered'=>8000,'plus'=>10000,'blackout'=>20000],'Prize schedule changed');
foreach($prizes as $prize){
    foreach([0,$prize-1,$prize,$prize+1,$prize+100000] as $balance){
        foreach([0,1,2,200] as $count){
            $r=BingoPatternPrizes::resolvePool($balance,$prize,$count);
            need($r['fixed_cents']+$r['bonus_cents']+$r['remaining_cents']===$balance,'Pool conservation');
            need($r['fixed_cents']>=0 && $r['bonus_cents']>=0 && $r['remaining_cents']>=0,'Negative payout');
            need($count===0 || $balance<$prize ? !$r['funded'] : $r['funded'],'Eligibility threshold');
            if($r['funded'])need($r['fixed_cents']===$prize && $r['remaining_cents']===0,'Bonus drop must sweep surplus');
        }
    }
}
for($i=0;$i<20000;$i++){
    $prize=array_values($prizes)[random_int(0,5)];
    $prior=random_int(0,1000000);$allocation=random_int(0,1000000);$count=random_int(0,12);
    $r=BingoPatternPrizes::resolvePool($prior+$allocation,$prize,$count);
    need($r['fixed_cents']+$r['bonus_cents']+$r['remaining_cents']===$prior+$allocation,'Random cent conservation');
    need($r['bonus_cents']===0 || $r['fixed_cents']===$prize,'Bonus without fully funded fixed prize');
}
$budgets=BingoPatternPrizes::budgets(10000,7000);
need(array_sum($budgets)===7000,'70% budget conservation');
echo "PASS: fixed six-pattern prizes, 20,000 randomized bonus/reserve cases, full cents conservation.\n";
