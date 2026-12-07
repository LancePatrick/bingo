<?php
$root=dirname(__DIR__,2);
require_once $root.'/app/Services/CommissionFourDecimal.php';
require_once $root.'/app/Services/AgentCommissionService.php';
use App\Services\AgentCommissionService;
function checkV159(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$service=file_get_contents($root.'/app/Services/CommissionRateManagement.php');
$controller=file_get_contents($root.'/app/Http/Controllers/OperationsController.php');
$page=file_get_contents($root.'/resources/views/portal/pages/commissions.blade.php');
$portal=file_get_contents($root.'/app/Http/Controllers/PortalController.php');
$js=file_get_contents($root.'/public/assets/portal.js');
$snap=file_get_contents($root.'/app/Services/AgentCommissionService.php');
checkV159(!str_contains($page,'name="max_child_percent"'),'Manual cap control remains in form.');
checkV159(!str_contains($page,'Maximum gross-bet % for the next agent level'),'Manual cap slider remains.');
checkV159(!str_contains($page,'Assigned portion of agent commission budget'),'Confusing relative 100% line remains.');
checkV159(!str_contains($controller,"'max_child_percent'=>"),'Backend still requires manual cap.');
checkV159(!str_contains($controller,"$"."data['max_child_percent']"),'Backend reads manual cap.');
checkV159(!str_contains($js,'commission-cap-range'),'Manual cap JavaScript remains.');
checkV159(!str_contains($portal,'$savedChildCapUnits'),'Portal still uses old saved manual cap.');
checkV159(!str_contains($service,'$parent->max_child_rate_units'),'Service still uses manually saved parent cap.');
checkV159(!str_contains($snap,'$parent->max_child_rate_units'),'Purchase snapshot still uses saved cap.');
checkV159(str_contains($service,'$rateUnits-$parentMarginUnits'),'Derived cap missing.');
checkV159(str_contains($service,'Admin can set commission rates only for direct Level 1 agents.'),'Admin must only manage L1.');
checkV159(str_contains($service,'Reduce direct downline rates first'),'Existing downline protection missing.');
checkV159(str_contains($portal,"->where('u.agent_level',1)->whereNull('u.parent_agent_id')"),'UI admin L1 filter missing.');
$split=AgentCommissionService::cascadeGross(1000,[['agent_id'=>1,'level'=>1,'rate_units'=>100000],['agent_id'=>2,'level'=>2,'rate_units'=>60000],['agent_id'=>3,'level'=>3,'rate_units'=>40000]],100000);
checkV159(array_column($split['agents'],'received_cents')===[400,200,400],'10/6/4 payout regression.');
for($i=0;$i<3000;$i++){
  $budget=random_int(10000,100000); $l1=random_int(10000,$budget); $chain=[['agent_id'=>1,'level'=>1,'rate_units'=>$l1]];
  if($l1>=20000){$l2=random_int(10000,$l1-10000);$chain[]=['agent_id'=>2,'level'=>2,'rate_units'=>$l2];if($l2>=20000)$chain[]=['agent_id'=>3,'level'=>3,'rate_units'=>random_int(0,$l2-10000)];}
  $stake=random_int(0,1000000); $result=AgentCommissionService::cascadeGross($stake,$chain,$budget);
  checkV159($result['owner_cents']+array_sum(array_column($result['agents'],'received_cents'))===$stake,'Commission sum mismatch.');
}
echo "PASS: v15.9 auto-derived caps, direct-parent rights and 3,000 payout tests.\n";
