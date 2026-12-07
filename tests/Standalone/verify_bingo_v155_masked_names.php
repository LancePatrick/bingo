<?php
require_once __DIR__ . '/../../app/Services/DemoWinnerCatalog.php';

use App\Services\DemoWinnerCatalog;

assert_options(ASSERT_ACTIVE, 1);
$tests = 0;
foreach (['Mark Gomez'=>'Mark *******','Ella Dela Cruz'=>'Ella *******','  Ana   Reyes  '=>'Ana *******',''=>'Player *******'] as $input=>$expected) {
    if (DemoWinnerCatalog::maskedDisplayName($input) !== $expected) throw new RuntimeException('Mask mismatch');
    $tests++;
}
foreach (range(1,100) as $round) {
    $rows=DemoWinnerCatalog::forAllPatterns($round);
    if (count($rows)!==6) throw new RuntimeException('Missing pattern preview');
    foreach ($rows as $r) {
        if (empty($r['demo']) || !preg_match('/^[^\s]+ \*{7}$/u', $r['player_name'])) throw new RuntimeException('Unmasked preview');
        if (($r['round_id'] ?? 0) !== $round) throw new RuntimeException('Wrong round ID');
        $tests++;
    }
}
echo "PASS: {$tests} masked preview-name assertions, no wallet/database operations.\n";
