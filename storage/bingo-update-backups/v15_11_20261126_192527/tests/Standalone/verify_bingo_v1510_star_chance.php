<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Services/BingoV15/StarBonusRules.php';

use App\Services\BingoV15\StarBonusRules as Star;

function check1510(bool $ok, string $msg): void
{
    if (!$ok) {
        throw new RuntimeException($msg);
    }
}

$settings = require __DIR__ . '/../../config/bingo_v15.php';
check1510(($settings['star_bonus']['card_star_chance_percent'] ?? null) === 50, 'Expected default 50% independent Star Bonus presence chance.');
check1510(($settings['allocation']['star_max_percent_of_rtp_budget'] ?? null) === 50, 'Bonus spending budget must stay unchanged.');

$card = [1, 16, 31, 46, 61, 2, 17, 32, 47, 62, 3, 18, 0, 48, 63, 4, 19, 33, 49, 64, 5, 20, 34, 50, 65];
for ($n = 0; $n < 200; $n++) {
    check1510(Star::maybeChooseStarIndex($card, 0) === null, '0% must never award a star.');
    $idx = Star::maybeChooseStarIndex($card, 100);
    check1510(is_int($idx) && $idx >= 0 && $idx < 25 && $idx !== 12, '100% must award one valid star.');
}

$withStar = 0;
$withoutStar = 0;
for ($n = 0; $n < 10000; $n++) {
    $idx = Star::maybeChooseStarIndex($card, $settings['star_bonus']['card_star_chance_percent']);
    if ($idx === null) {
        $withoutStar++;
    } else {
        $withStar++;
        check1510($idx !== 12 && $card[$idx] >= 1 && $card[$idx] <= 75, 'Invalid star location.');
    }
}
check1510($withStar >= 4500 && $withStar <= 5500, 'Observed 50% star frequency falls outside reasonable statistical bounds.');
check1510($withoutStar > 0, 'Cards without stars must be possible.');
check1510(Star::chooseFundedBonus(0, 1, 100) === null, 'Unfunded bonus payouts must remain disabled.');

foreach ([-1, 101] as $bad) {
    try {
        Star::maybeChooseStarIndex($card, $bad);
        throw new RuntimeException('Invalid percentage accepted.');
    } catch (InvalidArgumentException $e) {
    }
}

echo "PASS: 50% independent per-card Star presence, 0% and 100% boundaries, valid indices, funded bonus unchanged.\n";
