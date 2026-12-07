<?php
$root=dirname(__DIR__,2);
require_once $root.'/app/Services/CommissionFourDecimal.php';
require_once $root.'/app/Services/AgentCommissionService.php';
use App\Services\AgentCommissionService;
function verifyV158(bool $ok,string $msg): void { if(!$ok) throw new RuntimeException($msg); }
$service=file_get_contents($root.'/app/Services/CommissionRateManagement.php');
$controller=file_get_contents($root.'/app/Http/Controllers/PortalController.php');
$view=file_get_contents($root.'/resources/views/portal/pages/commissions.blade.php');
$js=file_get_contents($root.'/public/assets/portal.js');
verifyV158(str_contains($service,"\$target->agent_level !== 1 || \$target->parent_agent_id !== null"),'Admin must set direct L1 only.');
verifyV158(str_contains($service,"in_array((int)\$actor->agent_level, [1, 2], true)"),'Only L1/L2 can set child rates.');
verifyV158(str_contains($service,'$parentMarginUnits'),'Parent retention missing.');
verifyV158(str_contains($controller,"->where('u.agent_level',1)->whereNull('u.parent_agent_id')"),'Admin UI must show direct L1 only.');
verifyV158(str_contains($controller,"->where('u.parent_agent_id', \$actor->id)"),'Agent scope must be direct children only.');
verifyV158(!str_contains($controller,"whereIn('u.agent_level', [1, 2, 3])"),'Unauthorized all-level admin controls.');
verifyV158(str_contains($view,'Admin → Level 1 agents only'),'Incorrect commission page role label.');
verifyV158(!str_contains($view,'commission-level-filter'),'Admin all-level selector must be removed.');
verifyV158(!str_contains($js,"commission-level-filter"),'Old admin all-level JS handler must be removed.');
$split=AgentCommissionService::cascadeGross(1000,[
 ['agent_id'=>1,'level'=>1,'rate_units'=>100000],
 ['agent_id'=>2,'level'=>2,'rate_units'=>60000],
 ['agent_id'=>3,'level'=>3,'rate_units'=>40000],
],100000);
verifyV158(array_column($split['agents'],'received_cents') === [400,200,400],'10/6/4 gross-bet split regression.');
for($i=0;$i<3000;$i++) {
 $budget=random_int(10000,100000); $one=random_int(10000,$budget);
 $rates=[['agent_id'=>1,'level'=>1,'rate_units'=>$one]];
 if($one>=20000){$two=random_int(10000,$one-10000);$rates[]=['agent_id'=>2,'level'=>2,'rate_units'=>$two];
 if($two>=20000)$rates[]=['agent_id'=>3,'level'=>3,'rate_units'=>random_int(0,$two-10000)];}
 $total=random_int(0,1000000);
 $result=AgentCommissionService::cascadeGross($total,$rates,$budget);
 verifyV158($result['owner_cents']+array_sum(array_column($result['agents'],'received_cents'))===$total,'Commission sum mismatch.');
}
echo "PASS: Admin direct-L1 only, L1→L2, L2→L3 permissions and 3,000 commission checks.\n";
