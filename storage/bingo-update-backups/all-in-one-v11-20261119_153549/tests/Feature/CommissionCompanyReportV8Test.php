<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CommissionCompanyReportV8Test extends TestCase
{
    use RefreshDatabase;

    public function test_admin_company_and_agent_commission_totals_are_separate(): void
    {
        $admin=User::create(['name'=>'Owner','email'=>'owner-v8@example.test','password'=>'password123456','role'=>'admin','is_active'=>true]);
        $l1=User::create(['name'=>'L1','email'=>'l1-v8@example.test','password'=>'password123456','role'=>'agent','agent_level'=>1,'is_active'=>true]);
        $l2=User::create(['name'=>'L2','email'=>'l2-v8@example.test','password'=>'password123456','role'=>'agent','agent_level'=>2,'parent_agent_id'=>$l1->id,'is_active'=>true]);
        $l3=User::create(['name'=>'L3','email'=>'l3-v8@example.test','password'=>'password123456','role'=>'agent','agent_level'=>3,'parent_agent_id'=>$l2->id,'is_active'=>true]);
        $round=DB::table('bingo_rounds')->insertGetId(['state'=>'settled','mode'=>'automatic','betting_ends_at'=>now(),'settled_at'=>now(),'stake_cents'=>10000,'commission_cents'=>300,'payout_cents'=>5000,'bonus_contribution_cents'=>1000,'created_at'=>now(),'updated_at'=>now()]);
        $player=User::create(['name'=>'Player','email'=>'player-v8@example.test','password'=>'password123456','role'=>'player','parent_agent_id'=>$l3->id,'is_active'=>true]);
        $card=DB::table('bingo_cards')->insertGetId(['round_id'=>$round,'user_id'=>$player->id,'numbers'=>json_encode(array_fill(0,25,1)),'price_cents'=>100,'created_at'=>now(),'updated_at'=>now()]);
        foreach([[$l1->id,1,150],[$l2->id,2,100],[$l3->id,3,50]] as [$id,$level,$paid]){
            DB::table('agent_commissions')->insert(['agent_id'=>$id,'round_id'=>$round,'card_id'=>$card,'level'=>$level,'amount_cents'=>$paid,'reference'=>'v8:'.$id,'created_at'=>now(),'updated_at'=>now()]);
        }
        $request=Request::create('/dashboard/commission-reports','GET');$request->setUserResolver(fn()=>$admin);
        $result=app(ReportingService::class)->data('company-earnings',$request);
        $this->assertSame(300,$result['paidTotal']);
        $this->actingAs($admin)->get('/dashboard/company-earnings')->assertOk();
        $this->actingAs($l1)->get('/dashboard/company-earnings')->assertForbidden();
        $this->assertSame(300,$result['companyStatement']['agent_paid_cents']);
        $this->assertSame(3700,$result['companyStatement']['company_share_cents']);
        $this->assertSame(0,$result['reconciliationDifference']);
        $this->assertSame(150,$result['commissionLevels'][1]['paid']);
        $this->assertSame(100,$result['commissionLevels'][2]['paid']);
        $this->assertSame(50,$result['commissionLevels'][3]['paid']);
        $agentReport=app(ReportingService::class)->data('commission-reports',$request);
        $this->assertSame(300,$agentReport['paidTotal']);
        $this->assertSame('Downline agent',$agentReport['items']->first(fn($row)=>$row->level===2)->agent_name);
    }
}
