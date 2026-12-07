<?php

$base = dirname(__DIR__);
function requireV10(bool $condition, string $why): void
{
    if (!$condition) throw new RuntimeException($why);
}
$dir = $base.'/public/assets/calls';
$music = $base.'/public/assets/bouncy-groove.mp3';
requireV10(is_file($music) && filesize($music) > 100000, 'Bouncy Groove soundtrack missing.');
for ($n=1; $n<=75; $n++) {
    $letter='BINGO'[intdiv($n-1,15)];
    $file=$dir.'/'.$letter.str_pad((string)$n,2,'0',STR_PAD_LEFT).'.mp3';
    requireV10(is_file($file) && filesize($file)>1000, 'Missing ball announcement: '.$letter.$n);
}
requireV10(count(glob($dir.'/*.mp3'))===75, 'Expected exactly 75 uploaded announcements.');
$game=file_get_contents($base.'/public/assets/bingo.js');
requireV10(str_contains($game,'new Audio(') && str_contains($game,'fadeMusicTo(duckLevel)'), 'Audio queue or automatic music ducking missing.');
requireV10(str_contains($game,'fadeMusicTo(musicLevel)'), 'Music volume restoration missing.');
$routes=file_get_contents($base.'/routes/web.php');
requireV10(str_contains($routes,"'/agent/downline-load'"), 'Agent-to-agent funding route missing.');
$service=file_get_contents($base.'/app/Services/AgentDownlineLoadService.php');
requireV10(str_contains($service,'parent_agent_id') && str_contains($service,'agent_downline_load_debit') && str_contains($service,'agent_downline_load_credit'),'Agent direct-sponsor validation and double-entry wallet posting missing.');
requireV10(is_file($base.'/database/migrations/2026_11_19_000008_create_agent_downline_load_transfers.php'), 'Additive agent transfers migration missing.');
$comm=file_get_contents($base.'/app/Services/BingoEngine.php');
requireV10(str_contains($comm,'commission_context')&&str_contains($comm,'$commissions->snapshot($userId)'), 'Commission snapshots missing.');
echo "PASS: 75 number announcements, Bouncy Groove, audio ducking, downline loading and commission snapshots.\n";
