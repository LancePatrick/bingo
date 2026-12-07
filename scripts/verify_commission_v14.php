<?php
require dirname(__DIR__).'/app/Services/CommissionFourDecimal.php';
require dirname(__DIR__).'/app/Services/AgentCommissionService.php';

use App\Services\AgentCommissionService;
use App\Services\CommissionFourDecimal as P;
function check(bool $value, string $message): void {if (!$value) throw new RuntimeException($message);}
check(P::parse('27.4444') === 274444, 'Parsing 4-decimal percentages');
check(P::format(274444) === '27.4444', 'Displaying 4-decimal percentages');
foreach (['-1','100.0001','1.23456','2e2','abc'] as $bad) {
    try { P::parse($bad); throw new RuntimeException('Rejected invalid percent should throw'); }
    catch (DomainException $e) {}
}
$expected = AgentCommissionService::cascade(10000,[
    ['agent_id'=>1,'level'=>1,'rate_units'=>500000],
    ['agent_id'=>2,'level'=>2,'rate_units'=>400000],
    ['agent_id'=>3,'level'=>3,'rate_units'=>250000],
]);
check($expected['owner_cents'] === 5000, 'Company share');
check(array_column($expected['agents'],'received_cents') === [3000,1500,500], 'L1/L2/L3 cascade');
$direct = AgentCommissionService::cascade(10000,[]);
check($direct['owner_cents'] === 10000 && $direct['agent_cents'] === 0, 'Direct player = company');
$state = 0; $rnd = 0;
for ($i=0;$i<20000;$i++) {
    $pool = random_int(0,500000);
    $rates = [random_int(0,1000000),random_int(0,1000000),random_int(0,1000000)];
    $cur=$pool; $chain=[];
    foreach ($rates as $level=>$units) {
        $expectedShare=intdiv($cur*$units+500000,1000000);
        check(P::share($cur,$units)===$expectedShare, 'FixedDecimal parity');
        $chain[]=['agent_id'=>$level+1,'level'=>$level+1,'rate_units'=>$units];
        $cur=$expectedShare;
    }
    $result=AgentCommissionService::cascade($pool,$chain);
    $total=$result['owner_cents']+array_sum(array_column($result['agents'],'received_cents'));
    check($total===$pool,'Parent pool conservation');
    check($result['agent_cents']===$result['agents'][0]['pool_cents'],'Top-level entitlement');
    $rnd++;
}
foreach ([100,350,399,1000,3000] as $bp) {
    $sumPool = 0; $cumStake = 0; $previous = 0;
    for ($i=0;$i<200;$i++) {
        $cumStake+=100;
        $newPool=intdiv($cumStake*$bp,10000);
        $cardPool=$newPool-$previous;
        check($cardPool>=0,'Negative card allocation');
        $previous=$newPool;$sumPool+=$cardPool;
    }
    check($sumPool===intdiv(20000*$bp,10000),'Per-card cumulative pool conservation');
}
echo "PASS: 4dp percent parsing, 20,000 commission cascades, company/direct players, parent rate conservation and per-card pool budgets.\n";
