<?php
require_once __DIR__.'/../../app/Services/CompanyChannelReport.php';
use App\Services\CompanyChannelReport;
function expectCompany(bool $ok,string $message):void {if(!$ok)throw new Exception($message);}
foreach([
 [10000,0,2000,1000,1000,2000,0],
 [0,10000,1000,1000,1000,0,1000],
 [10000,10000,3000,1000,1000,2000,1000],
 [10000,10000,3200,1000,1000,2000,1200],
 [0,0,0,1000,1000,0,0],
] as [$direct,$ref,$company,$companyBp,$agentBp,$expectedDirect,$expectedAgent]){
 $s=CompanyChannelReport::split($direct,$ref,$company,$companyBp,$agentBp);
 expectCompany($s['direct_company_cents']===$expectedDirect,'Incorrect direct owner allocation');
 expectCompany($s['referred_company_cents']===$expectedAgent,'Incorrect agent company allocation');
 expectCompany($s['reconciles'],'Reconciliation failed');
}
for($i=0;$i<3000;$i++){
 $direct=random_int(0,10000000);$ref=random_int(0,10000000);
 $base=intdiv(($direct+$ref)*1000,10000);$budget=intdiv(($direct+$ref)*1000,10000);
 $agentPaid=random_int(0,max(0,$budget-intdiv($direct*1000,10000)));
 $owner=$base+$budget-$agentPaid;
 $s=CompanyChannelReport::split($direct,$ref,$owner,1000,1000);
 expectCompany($s['direct_company_cents']+$s['referred_company_cents']===$owner,'Money lost');
 expectCompany($s['referred_company_cents']>=0,'Negative channel');
}
expectCompany(CompanyChannelReport::isDirect('[]'),'Direct classification');
expectCompany(!CompanyChannelReport::isDirect('[{"agent_id":1,"level":1,"rate_units":100000}]'),'Agent classification');
echo "PASS: 3,000 randomized v15 company allocation checks and frozen chain classification\n";
