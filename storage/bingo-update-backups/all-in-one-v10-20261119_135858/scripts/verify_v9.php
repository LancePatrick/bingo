<?php
require __DIR__.'/../app/Services/CompanyEarnings.php';
use App\Services\CompanyEarnings;
function v9check(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$round=(object)['stake_cents'=>2100,'side_stake_cents'=>0,'payout_cents'=>0,'side_payout_cents'=>0,
    'rebate_cents'=>0,'bonus_payout_cents'=>200,'commission_cents'=>31,'bonus_contribution_cents'=>1470];
$report=CompanyEarnings::round($round);
v9check($report['stakes_cents']===2100,'Stakes not conserved');
v9check($report['company_share_cents']===599,'Incorrect company share');
v9check(number_format($report['actual_company_percent'],4)==='28.5238','Actual percentage mismatch');
v9check($report['company_share_cents']+$report['agent_paid_cents']+$report['player_payouts_cents']+$report['reserve_allocated_cents']===2100,'Distributions do not reconcile');
v9check(CompanyEarnings::percent(0,0)===0,'Zero-divisor reporting');
$base=dirname(__DIR__);
$routes=file_get_contents($base.'/routes/web.php');
$history=file_get_contents($base.'/app/Services/BetRoundHistory.php');
$js=file_get_contents($base.'/public/assets/bingo.js');
$reportService=file_get_contents($base.'/app/Services/ReportingService.php');
$csv=file_get_contents($base.'/app/Http/Controllers/ReportExportController.php');
v9check(str_contains($routes,'throttle:bingo-state') && str_contains($routes,'throttle:bingo-login'),'Rate limit routes missing');
v9check(str_contains($js,'pollDelay') && !str_contains($js,'setInterval(refresh,1500)'),'Polling backoff not installed');
v9check(str_contains($history,'bingo_round_refund') && !str_contains($history,"'withdrawal_refund'"),'Refund types not isolated');
v9check(str_contains($reportService, 'refunds') && str_contains($csv, 'refunds'), 'Refund export missing');
v9check(str_contains($csv,'number_format(((int) $value) / 100, 4'),'Four-decimal CSV conversion missing');
echo "PASS: company arithmetic, actual %, finance CSV, player round history and rate protection sources
";
