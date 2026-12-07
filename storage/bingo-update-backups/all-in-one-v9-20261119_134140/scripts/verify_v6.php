<?php
require_once dirname(__DIR__).'/app/Services/LowPoolRebate.php';
require_once dirname(__DIR__).'/app/Services/AgentCommissionService.php';
use App\Services\LowPoolRebate;
use App\Services\AgentCommissionService;
for($i=0;$i<2000;$i++) {
    $price=random_int(100,100000);$rb=random_int(0,9500);$comm=random_int(0,10000-$rb);
    $rebate=LowPoolRebate::amount($price,$rb);
    $commPaid=intdiv($price*$comm,10000);
    if($rebate+$commPaid>$price)throw new RuntimeException('Unfunded rebate!');
    $a=AgentCommissionService::cascade($commPaid,[
        ['agent_id'=>1,'level'=>1,'rate_bp'=>random_int(0,10000)],
        ['agent_id'=>2,'level'=>2,'rate_bp'=>random_int(0,10000)],
        ['agent_id'=>3,'level'=>3,'rate_bp'=>random_int(0,10000)],
    ]);
    $sum=$a['owner_cents']+array_sum(array_column($a['agents'],'received_cents'));
    if($sum!==$commPaid)throw new RuntimeException('Unreconciled commission!');
}
$root=dirname(__DIR__);
foreach(['public/assets/bingo-stage-loop.ogg','public/assets/bingo-stage-loop.mp3','resources/views/payment-gateway.blade.php','database/migrations/2026_11_19_000006_add_commission_controls_and_disclosed_rebates.php'] as $f)if(!is_file($root.'/'.$f))throw new RuntimeException('Missing: '.$f);
$form=file_get_contents($root.'/resources/views/portal/pages/commissions.blade.php');
if(!str_contains($form,'type="range"') || !str_contains($form,'commission-effective') || str_contains($form,'type="checkbox"')) throw new RuntimeException('Missing percentage slider!');
echo "PASS: 2000 funded rebates, commission conservation, music, percentage sliders and page assets present.\n";
