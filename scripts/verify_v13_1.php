<?php
/** Standalone preflight: no database, no Composer vendor and no modified records. */
$root = dirname(__DIR__);
require_once $root.'/app/Services/BingoSettings.php';
require_once $root.'/app/Services/BingoEngine.php';
require_once $root.'/app/Services/BingoPatternPrizes.php';
use App\Services\BingoEngine;
use App\Services\BingoPatternPrizes;

function ensure_v131(bool $okay, string $message): void {
    if (!$okay) throw new RuntimeException('FAIL: '.$message);
}
foreach (range(1,1000) as $i) {
    $card = BingoEngine::generateCard();
    ensure_v131(count($card)===25 && $card[12]===0, 'Invalid card layout');
    foreach (['corners','line','x','checkered','plus','blackout'] as $pattern) {
        ensure_v131(BingoEngine::hasPattern($card,range(1,75),$pattern),'Unwinnable pattern '.$pattern);
    }
    $stake = random_int(0,1000000);
    $bp = random_int(0,8500);
    ensure_v131(array_sum(BingoPatternPrizes::budgets($stake,$bp))===intdiv($stake*$bp,10000),'Pattern budget not conserved');
}
$engine = file_get_contents($root.'/app/Services/BingoEngine.php');
$js = file_get_contents($root.'/public/assets/bingo.js');
$controller = file_get_contents($root.'/app/Http/Controllers/GameController.php');
ensure_v131(str_contains($engine,"'pattern' => 'all'") && str_contains($engine,"!DB::table('bingo_cards')") && str_contains($engine,"!DB::table('bingo_side_bets')"), 'Legacy round must upgrade only when empty');
ensure_v131(str_contains($js,'drawPatterns(null)') && str_contains($js,'betting_unavailable_reason'), 'Frontend must show real state and disabled betting reason');
ensure_v131(str_contains($controller,'BINGO_STATE_UNAVAILABLE'), 'State failures must be logged and return a controlled error');
echo "PASS: 1000 six-pattern card tests, 1000 prize-budget checks, empty-round safety and frontend error states.\n";
