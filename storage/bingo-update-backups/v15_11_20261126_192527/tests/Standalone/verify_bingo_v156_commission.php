<?php
$root=dirname(__DIR__,2);
require_once $root.'/app/Services/CommissionFourDecimal.php';
require_once $root.'/app/Services/AgentCommissionService.php';
use App\Services\AgentCommissionService;
function checkv(bool $condition,string $message):void {if(!$condition)throw new RuntimeException($message);}
$three=[['agent_id'=>1,'level'=>1,'rate_units'=>100000],['agent_id'=>2,'level'=>2,'rate_units'=>60000],['agent_id'=>3,'level'=>3,'rate_units'=>40000]];
$net=AgentCommissionService::cascadeGross(1000,$three,100000);
checkv(array_column($net['agents'],'received_cents')===[400,200,400],'Wrong 4/2/4 commission split');
checkv($net['owner_cents']===0,'Company should not retain allocated 10% budget when L1 uses full rate');
$one=AgentCommissionService::cascadeGross(1000,[['agent_id'=>1,'level'=>1,'rate_units'=>100000]],100000);
checkv($one['agents'][0]['received_cents']===1000,'L1 direct player should receive 10%');
$two=AgentCommissionService::cascadeGross(1000,array_slice($three,0,2),100000);
checkv(array_column($two['agents'],'received_cents')===[400,600],'L1/L2 direct player split incorrect');
$low=AgentCommissionService::cascadeGross(500,[['agent_id'=>1,'level'=>1,'rate_units'=>50000]],50000);
checkv($low['agents'][0]['received_cents']===500,'Reduced 5% commission incorrect');
for($i=0;$i<3000;$i++){
    $budget=random_int(10000,100000);$l1=random_int(10000,$budget);
    $chain=[['agent_id'=>1,'level'=>1,'rate_units'=>$l1]];
    if($l1>=20000){$l2=random_int(10000,$l1-10000);$chain[]=['agent_id'=>2,'level'=>2,'rate_units'=>$l2];
      if($l2>=20000){$l3=random_int(0,$l2-10000);$chain[]=['agent_id'=>3,'level'=>3,'rate_units'=>$l3];}}
    $pool=random_int(0,1000000);$r=AgentCommissionService::cascadeGross($pool,$chain,$budget);
    checkv($r['owner_cents']+array_sum(array_column($r['agents'],'received_cents'))===$pool,'Commission does not conserve budget');
    checkv(min(array_column($r['agents'],'received_cents'))>=0,'Negative commission');
}
$view=file_get_contents($root.'/resources/views/portal/pages/commissions.blade.php');
$controller=file_get_contents($root.'/app/Http/Controllers/PortalController.php');
$admin=file_get_contents($root.'/app/Http/Controllers/AdminAccountController.php');
$js=file_get_contents($root.'/public/assets/portal.js');
checkv(!str_contains($controller,'$isAdmin ? 1000000'),'Admin slider still defaults to 100%');
checkv(str_contains($controller,"['commission']['level1_max_bp']"),'Admin limit must match L1 max');
checkv(str_contains($view,'Assigned % of valid player bets'),'Gross bet label missing');
checkv(str_contains($admin,"['commission']['level1_default_bp']"),'New admin-created L1 must inherit default');
checkv(str_contains($js,'100*percent/poolPct'),'Commission budget percentage estimate wrong');
echo "PASS: gross-bet L1-L3 splits, budget consistency, 3,000 random cases, admin slider 10% cap, and new L1 default rules.\n";
