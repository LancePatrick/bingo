<?php
// Standalone rules test; no Laravel boot or DB changes.
declare(strict_types=1);
$root=dirname(__DIR__,2);
require $root.'/app/Services/BingoV15/BingoV15Live.php';
use App\Services\BingoV15\BingoV15Live as Live;
function check(bool $condition,string $reason):void {if(!$condition)throw new RuntimeException($reason);}
$variants=Live::fourCornerLayouts();
check(count($variants)>=4,'Expected multiple corner positions.');
$signatures=[];
foreach($variants as $i=>$cells){
    check(count($cells)===4 && count(array_unique($cells))===4,'Exactly four distinct corners required.');
    foreach($cells as $cell)check($cell>=0 && $cell<25 && $cell!==12,'Corner must be a real square on the card.');
    $rows=array_map(static fn($x)=>intdiv($x,5),$cells);
    $cols=array_map(static fn($x)=>$x%5,$cells);
    check(count(array_unique($rows))===2 && count(array_unique($cols))===2,'Each layout must be a rectangle.');
    $signatures[]=implode(',',$cells);
}
check(count(array_unique($signatures))===count($variants),'Corner layouts must vary.');
$card=[1,16,31,46,61,2,17,32,47,62,3,18,0,48,63,4,19,33,49,64,5,20,34,50,65];
for($id=1;$id<=32;$id++){
    $round=(object)['v15_settings_json'=>json_encode(['corner_layout_version'=>2])];
    $mask=Live::masks($id,$round);
    check(count($mask['corners_cells'])===4,'New round must expose exactly four cells.');
    $hits=array_map(static fn($n)=>$card[$n],$mask['corners_cells']);
    check(Live::matches($card,$hits,'corners',$id,$mask),'Four called corners must win.');
    check(!Live::matches($card,array_slice($hits,0,3),'corners',$id,$mask),'Three corners must not win.');
    if($id>1)check($mask['corners_cells']!==$last,'Consecutive rounds must show a different layout.');
    $last=$mask['corners_cells'];
}
check(Live::masks(2)['corners']==='outer_box','Legacy even round must remain unchanged.');
check(Live::masks(1)['corners']==='classic','Legacy odd round must remain unchanged.');
$game=file_get_contents($root.'/public/assets/bingo.js');
$controller=file_get_contents($root.'/app/Http/Controllers/GameController.php');
check(str_contains($game,'corners_cells.includes(index)'),'Frontend must use authoritative backend cells.');
check(str_contains($controller,'masks((int)$round->id,$round)'),'State must use actual round snapshot.');
check(str_contains($game,'knownLiveWinners'),'Live winner announcements must dedupe.');
echo "PASS: 4-cell offset corners, 32 rounds, verified winner display, legacy compatibility.\n";
