<?php
require __DIR__.'/../app/Services/CompanyEarnings.php';
use App\Services\CompanyEarnings;
function check8(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$r=(object)['stake_cents'=>10000,'side_stake_cents'=>2000,'payout_cents'=>4200,'side_payout_cents'=>600,'rebate_cents'=>0,'bonus_payout_cents'=>200,'commission_cents'=>350,'bonus_contribution_cents'=>1300];
$a=CompanyEarnings::round($r);
check8($a['company_share_cents']===5550,'Company share formula');
check8($a['stakes_cents']===12000,'Gross stakes');
check8($a['bonus_paid_cents']===200,'Reserve payout tracked separately');
$r->bonus_payout_cents=800;
check8(CompanyEarnings::round($r)['company_share_cents']===5550,'No bonus reserve double debit');
$r->stake_cents=0;$r->side_stake_cents=0;
check8(CompanyEarnings::round($r)['actual_company_percent']===0,'Zero denominator');
echo "Reporting v8: company split and reserve accounting OK\n";
