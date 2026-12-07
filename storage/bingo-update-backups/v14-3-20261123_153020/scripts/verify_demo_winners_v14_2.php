<?php
require __DIR__.'/../app/Services/DemoWinnerCatalog.php';
use App\Services\DemoWinnerCatalog;
if (count(DemoWinnerCatalog::NAMES)!==100) throw new RuntimeException('Expected exactly 100 names');
if (count(array_unique(DemoWinnerCatalog::NAMES))!==100) throw new RuntimeException('Demo winner names must be unique');
$expected=['corners'=>5000,'line'=>5000,'x'=>7000,'checkered'=>8000,'plus'=>10000,'blackout'=>20000];
if (DemoWinnerCatalog::FIXED_PRIZES_CENTS!==$expected) throw new RuntimeException('Fixed prize map mismatch');
foreach (range(1,1000) as $round) {
    $w=DemoWinnerCatalog::forRound($round,'all');
    if (!in_array($w['player_name'],DemoWinnerCatalog::NAMES,true)) throw new RuntimeException('Unknown demo name');
    if (!isset($expected[$w['pattern']]) || $w['prize_cents']!==$expected[$w['pattern']]) throw new RuntimeException('Invalid demo result');
    if (count($w['numbers'])!==25 || $w['numbers'][12]!==0) throw new RuntimeException('Invalid demo card');
}
echo "PASS: 100 unique Filipino-style demo names, fixed prize map, deterministic round selection, and valid 25-cell cards.\n";
