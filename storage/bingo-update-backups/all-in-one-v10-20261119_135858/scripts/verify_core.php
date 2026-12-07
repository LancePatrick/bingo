<?php
require __DIR__.'/../app/Services/BingoSettings.php';
require __DIR__.'/../app/Services/BingoEngine.php';
require __DIR__.'/../app/Services/AgentCommissionService.php';
use App\Services\BingoEngine as Bingo;
use App\Services\AgentCommissionService as Commission;
for($iteration=0;$iteration<1000;$iteration++){
    $card=Bingo::generateCard();
    if(count(array_unique($card))!==25 || $card[12]!==0)throw new RuntimeException('Card uniqueness/free position');
    foreach($card as $i=>$num){if($i===12)continue;$column=$i%5;if($num<15*$column+1||$num>15*$column+15)throw new RuntimeException('Card column');}
    $corners=[$card[0],$card[4],$card[20],$card[24]];
    if(!Bingo::hasPattern($card,$corners,'corners'))throw new RuntimeException('Corners pattern');
    $line=[$card[0],$card[1],$card[2],$card[3],$card[4]];
    if(!Bingo::hasPattern($card,$line,'line'))throw new RuntimeException('Line pattern');
    $xIndices=[0,4,6,8,12,16,18,20,24];
    if(!Bingo::hasPattern($card,array_values(array_filter(array_map(fn($i)=>$card[$i],$xIndices))),'x'))throw new RuntimeException('X pattern');
    $checkIndices=array_values(array_filter(range(0,24),fn($i)=>(intdiv($i,5)+($i%5))%2===0));
    if(!Bingo::hasPattern($card,array_values(array_filter(array_map(fn($i)=>$card[$i],$checkIndices))),'checkered'))throw new RuntimeException('Checkered pattern');
    $plusIndices=[2,7,10,11,12,13,14,17,22];
    if(!Bingo::hasPattern($card,array_values(array_filter(array_map(fn($i)=>$card[$i],$plusIndices))),'plus'))throw new RuntimeException('Plus pattern');
    if(!Bingo::hasPattern($card,array_values(array_filter($card)),'blackout'))throw new RuntimeException('Blackout pattern');
    $pool=random_int(0,1000000);$chain=[];foreach(range(1,3) as $i)$chain[]=['level'=>$i,'agent_id'=>$i,'rate_bp'=>random_int(0,10000)];
    $out=Commission::cascade($pool,$chain);
    if($pool!==$out['owner_cents']+array_sum(array_column($out['agents'],'received_cents')))throw new RuntimeException('Commission reconciliation');
}
echo "PASS: 1000 randomized cards + 6 winning patterns + 1000 three-level commission reconciliations\n";
