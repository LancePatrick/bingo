<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);
require $root.'/app/Services/CommissionFourDecimal.php';
require $root.'/app/Services/AgentCommissionService.php';
require $root.'/app/Services/BingoSettings.php';
require $root.'/app/Services/BingoEngine.php';
require $root.'/app/Services/BingoV15/BingoV15Live.php';
require $root.'/app/Services/BingoWinnerFeed.php';
require $root.'/app/Services/BingoV15/FinancialRules.php';
require $root.'/app/Services/BingoV15/PoolRules.php';
use App\Services\AgentCommissionService as Agent;
use App\Services\BingoV15\BingoV15Live as Live;
use App\Services\BingoWinnerFeed as Feed;
use App\Services\BingoV15\FinancialRules as Financial;
use App\Services\BingoV15\PoolRules as Pool;
function ok(bool $v,string $message):void {if(!$v)throw new RuntimeException($message);}
$full=[['agent_id'=>1,'level'=>1,'rate_units'=>100000],['agent_id'=>2,'level'=>2,'rate_units'=>60000],['agent_id'=>3,'level'=>3,'rate_units'=>40000]];
$net=Agent::cascadeGross(1000,$full,100000);
ok($net['agents'][0]['received_cents']===400&&$net['agents'][1]['received_cents']===200&&$net['agents'][2]['received_cents']===400,'L1/L2/L3 gross bet split incorrect for PHP 100.');
ok($net['owner_cents']===0 && $net['agent_cents']===1000,'Commission pool not preserved.');
$mid=[['agent_id'=>1,'level'=>1,'rate_units'=>50000]];
ok(Agent::cascadeGross(500,$mid,50000)['agents'][0]['received_cents']===500,'Reduced commission 5% budget incorrect.');
for($i=0;$i<5000;$i++) {
 $pool=random_int(0,100000);$budget=random_int(10000,100000);
 $l1=random_int(10000,$budget);
 $l2=$l1>=20000?random_int(0,$l1-10000):0;
 $chain=[['agent_id'=>1,'level'=>1,'rate_units'=>$l1]];
 if($l2>0)$chain[]=['agent_id'=>2,'level'=>2,'rate_units'=>$l2];
 if($l2>=20000){$l3=random_int(0,$l2-10000);if($l3>0)$chain[]=['agent_id'=>3,'level'=>3,'rate_units'=>$l3];}
 $result=Agent::cascadeGross($pool,$chain,$budget);
 ok($result['owner_cents']+array_sum(array_column($result['agents'],'received_cents'))===$pool,'No exact commission pool preservation');
 foreach($result['agents'] as $row)ok($row['received_cents']>=0,'Negative commission share.');
 $s=random_int(0,1000000);$allocation=Financial::allocation($s);
 $company=intdiv($allocation['company_units'],100);
 $agent=intdiv($allocation['agent_pool_units'],100);
 $base=intdiv($allocation['base_pool_units'],100);
 $rtp=$s-$company-$agent-$base;
 ok($rtp>=0&&$rtp+$company+$agent+$base===$s,'Whole centavo allocation mismatch');
}
$completeRates=['rtp_budget_bp'=>7000,'company_bp'=>1000,'agent_pool_bp'=>1000,'base_pool_bp'=>1000,
    'star_max_percent_of_rtp_budget'=>50,'unspent_rtp_budget_to_pool'=>true,
    'long_run_rtp_requires_financial_review'=>true];
$fullAllocation=Financial::allocation(10000,$completeRates);
ok($fullAllocation['company_units']===100000 && $fullAllocation['total_units']===1000000,
    'Full v15 settings with Star Bonus flags must not invalidate allocation.');
$card=[1,16,31,46,61,2,17,32,47,62,3,18,0,48,63,4,19,33,49,64,5,20,34,50,65];
ok(Live::matches($card,[1,61,5,65],'corners',1),'Classic corners absent');
ok(!Live::matches($card,[1,61,5,65],'corners',2),'Outer border should require more balls');
ok(Live::matches($card,array_values(array_filter($card,fn($n)=>$n>0)),'blackout',1),'Blackout validation failed');
ok(Feed::displayName('Berto','Cruz','Berto Cruz')==='Berto *******','Surname masking failed');
ok(Pool::chanceBasisPoints(50000,50000)===100,'Pool eligibility should start at 1%');
$routes=file_get_contents($root.'/routes/web.php');
ok(!str_contains($routes,"Route::post('/api/side-bet'"),'Retired side bet still publicly routed');
ok(str_contains($routes,"require __DIR__.'/bingo_v15.php'"),'Admin settings route missing.');
$game=file_get_contents($root.'/resources/views/game.blade.php');
$js=file_get_contents($root.'/public/assets/bingo.js');
ok(!str_contains($game,'LUCKY BALL')&&!str_contains($game,'side-modal'),'Retired Lucky Ball UI not removed');
ok(!str_contains($js,"$('sideopen')")&&!str_contains($js,"$('side-submit')"),'Retired side bet JS remains');
ok(str_contains($game,'STAR BONUS')&&str_contains($js,'star-cell'),'Star Bonus frontend missing');
echo "PASS: v15.3 — 5,000 randomized gross-bet commission & allocations; 4/2/4; 5% reduced budget; card masks; masked names; win chance; retired side bet; Star Bonus.\n";
