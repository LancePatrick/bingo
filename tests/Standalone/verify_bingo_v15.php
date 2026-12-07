<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Services/BingoV15/FinancialRules.php';
require __DIR__ . '/../../app/Services/BingoV15/PoolRules.php';
require __DIR__ . '/../../app/Services/BingoV15/PatternRules.php';
require __DIR__ . '/../../app/Services/BingoV15/DisplayRules.php';
require __DIR__ . '/../../app/Services/BingoV15/SettingsRules.php';
require __DIR__ . '/../../app/Services/BingoV15/StarBonusRules.php';
require __DIR__ . '/../../app/Services/BingoV15/RoundRules.php';

use App\Services\BingoV15\FinancialRules as F;
use App\Services\BingoV15\PoolRules as P;
use App\Services\BingoV15\PatternRules as R;
use App\Services\BingoV15\DisplayRules as D;
use App\Services\BingoV15\SettingsRules as S;
use App\Services\BingoV15\StarBonusRules as SB;
use App\Services\BingoV15\RoundRules as RR;

function verify(bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } }

$settings = require __DIR__ . '/../../config/bingo_v15.php';
S::validate($settings);
verify($settings['features']['lucky_ball_enabled'] === false, 'Retired side bet must remain disabled in new config.');
verify($settings['features']['star_bonus_enabled'] === true, 'Star Bonus feature must be enabled.');
$invalidOldFeature = $settings; $invalidOldFeature['features']['lucky_ball_enabled'] = true;
try { S::validate($invalidOldFeature); throw new RuntimeException('Retired feature wrongly accepted'); } catch (InvalidArgumentException $e) {}
verify(SB::triggered([1,16,31,46,61,2,17,32,47,62,3,18,0,48,63,4,19,33,49,64,5,20,34,50,65], 1, 16), 'Star trigger missing.');
verify(SB::chooseFundedBonus(0, 1, 10) === null, 'Insufficient Star Bonus budget must not pay.');
for ($i = 0; $i < 40; $i++) { $bonus = SB::chooseFundedBonus(9, 1, 100); verify($bonus >= 1 && $bonus <= 9, 'Star Bonus exceeds funded reserve.'); }
verify(RR::shouldContinueWithoutBets('drawing', 0, true), 'Empty round must continue automatically.');
verify(!RR::eligibleCheckered(48), 'Checkered must close after draw 47.');
verify(RR::nextDrawDue('2026-11-26T12:00:00+08:00')->format('H:i:s') === '12:00:03', 'Draw interval incorrect.');
$updated = $settings; $updated['prizes_cents']['checkered'] = 90000; S::validate($updated);
$invalid = $settings; $invalid['allocation']['company_bp'] = 1100;
try { S::validate($invalid); throw new RuntimeException('Invalid 101% budget accepted'); } catch (InvalidArgumentException $e) {}
verify(array_sum(array_intersect_key($settings['allocation'], array_flip(['rtp_budget_bp','company_bp','agent_pool_bp','base_pool_bp']))) === 10000, 'Allocation settings do not reconcile.');
verify($settings['prizes_cents']['checkered'] === 50000, 'Checkered prize not 500 pesos.');
verify($settings['draw_interval_seconds'] === 3 && $settings['checkered_last_eligible_ball'] === 47, 'Draw settings are wrong.');
verify($settings['commission']['level1_default_bp'] === 1000, 'L1 default not 10%.');

for ($i = 0; $i < 3000; $i++) {
    $stake = random_int(0, 2000000);
    $a = F::allocation($stake);
    verify($a['total_units'] === $a['rtp_budget_units'] + $a['company_units'] + $a['agent_pool_units'] + $a['base_pool_units'], 'Financial allocation does not reconcile.');
    $l1 = random_int(200, 1000);
    $l2 = random_int(100, $l1 - 100);
    $l3 = random_int(0, $l2 - 100);
    $c = F::commission($a['agent_pool_units'], $l1, $l2, $l3);
    verify(array_sum([$c['l1_units'], $c['l2_units'], $c['l3_units'], $c['unallocated_units']]) === $a['agent_pool_units'], 'Agent pool does not reconcile.');
    verify($c['l1_actual_bp'] + $c['l2_actual_bp'] + $c['l3_actual_bp'] === $l1, 'Net rate does not add up.');
}

$example = F::commission(100000, 1000, 600, 400);
verify($example['l1_units'] === 40000 && $example['l2_units'] === 20000 && $example['l3_units'] === 40000, 'L1/L2/L3 example wrong.');
verify(F::toPesos(40000) === '4.0000', '4 decimal money format wrong.');
$reducedBudget = F::allocation(10000, ['rtp_budget_bp' => 7500, 'company_bp' => 1000, 'agent_pool_bp' => 500, 'base_pool_bp' => 1000]);
$halfBudget = F::commission($reducedBudget['agent_pool_units'], 500, null, null, 100, 500);
verify(F::toPesos($halfBudget['l1_units']) === '5.0000' && $halfBudget['unallocated_units'] === 0, '5% agent budget should pay 5% of stake, not 2.5%.');
$belowBudget = F::commission($reducedBudget['agent_pool_units'], 300, null, null, 100, 500);
verify(F::toPesos($belowBudget['l1_units']) === '3.0000' && F::toPesos($belowBudget['unallocated_units']) === '2.0000', 'Unallocated reserve must preserve 2% of stake.');
$childSplit = F::commission($reducedBudget['agent_pool_units'], 500, 300, 100, 100, 500);
verify(F::toPesos($childSplit['l1_units']) === '2.0000' && F::toPesos($childSplit['l2_units']) === '2.0000' && F::toPesos($childSplit['l3_units']) === '1.0000', '5% budget L1/L2/L3 split must reconcile.');
$zeroBudget = F::commission(0, 0, null, null, 100, 0);
verify(array_sum([$zeroBudget['l1_units'], $zeroBudget['l2_units'], $zeroBudget['l3_units'], $zeroBudget['unallocated_units']]) === 0, 'Zero budget failed.');
$invalidBudget = $settings;
$invalidBudget['allocation']['rtp_budget_bp'] = 7500;
$invalidBudget['allocation']['agent_pool_bp'] = 500;
try { S::validate($invalidBudget); throw new RuntimeException('L1 cap larger than agent allocation accepted'); } catch (InvalidArgumentException $e) {}

try { F::commission(10000, 1000, 1000); throw new RuntimeException('No margin rejection'); } catch (InvalidArgumentException $e) {}

verify(P::chanceBasisPoints(4999, 5000) === 0, 'Underfunded pattern must be impossible.');
verify(P::chanceBasisPoints(5000, 5000) === 100, 'Initial funded chance must be 1%.');
verify(P::chanceBasisPoints(10000, 5000) === 200, 'Two multiples should have 2% chance.');
verify(P::chanceBasisPoints(9999999, 5000) === 7000, 'Chance cap should apply.');
verify(P::reserveFromSharedPool(20000, [5000, 5000, 10000])['remaining_cents'] === 0, 'Reserve mismatch.');
try { P::reserveFromSharedPool(19999, [5000, 5000, 10000]); throw new RuntimeException('Over-reservation accepted'); } catch (InvalidArgumentException $e) {}

$card = [1,16,31,46,61,2,17,32,47,62,3,18,0,48,63,4,19,33,49,64,5,20,34,50,65];
verify(R::winningVariant('corners', $card, [1,61,5,65], 'four_corners') === 'four_corners', 'Four corners validation failed.');
verify(R::winningVariant('line', $card, [1,16,31,46,61], 'row_0') === 'row_0', 'Line validation failed.');
verify(R::winningVariant('line', $card, [1,16,31,46,61], 'row_1') === null, 'Wrong round variant accepted.');
verify(R::starTriggered($card, 1, 16) && !R::starTriggered($card, 12, 0), 'Star trigger failed.');
$checkered = R::masks('checkered')['checkered'];
$required = [];
foreach ($checkered as $index) { if ($index !== 12) { $required[] = $card[$index]; } }
$draws = array_merge(range(66, 75), $required);
verify(R::winningVariant('checkered', $card, $draws, null, 47) === 'checkered', 'Eligible checkered win rejected.');
$allNumbers = array_values(array_filter($card, fn($n) => $n > 0));
$missing = end($required);
$draws = array_values(array_filter(range(1, 75), fn($v) => $v !== $missing));
$draws = array_slice($draws, 0, 47);
$draws[] = $missing;
verify(R::winningVariant('checkered', $card, $draws, null, 47) === null, 'Checkered allowed beyond 47 balls.');
verify(D::maskedWinnerName('Berto','Cruz') === 'Berto *******', 'Masking failed.');
verify(!D::canPublishOfficialResult('drawing', false) && D::canPublishOfficialResult('settled', false), 'Result publishing guard failed.');
verify(!D::currentRoundWinner(['round_id'=>10,'verified'=>true,'paid'=>true,'prize_cents'=>5000], 11), 'Old round winner leaked.');

$old = F::snapshot(['commission'=>['l2'=>600,'l1'=>1000]], 1, '2026-11-26T00:00:00+08:00');
$new = F::snapshot(['commission'=>['l1'=>1000,'l2'=>700]], 2, '2026-11-26T12:00:00+08:00');
verify($old['sha256'] !== $new['sha256'] && $old['settings']['commission']['l2'] === 600, 'Snapshot immutability failed.');

echo "PASS: v15.2 cumulative source: features + Star Bonus + round timing; 3000 monetary allocation and commission cases; dynamic agent budget regression; pool/chance/cutoff; patterns; Star Bonus; snapshots; result guards.\n";
