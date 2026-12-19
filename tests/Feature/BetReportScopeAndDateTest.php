<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class BetReportScopeAndDateTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        // Never let this regression fixture refresh a local or live MySQL database.
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Run this test against an isolated in-memory SQLite database only.');
        }
    }

    public function test_bet_sources_and_inclusive_dates_respect_agent_network(): void
    {
        $make = function ($name, $role, $parent = null, $level = null) {
            return User::create(['name'=>$name,'email'=>$name.'@scope.test','password'=>'TestPassword12345!',
                'role'=>$role,'parent_agent_id'=>$parent?->id,'agent_level'=>$level,'is_active'=>true]);
        };
        $admin=$make('owner','admin');
        $l1=$make('one','agent',null,1); $l2=$make('two','agent',$l1,2); $l3=$make('three','agent',$l2,3);
        $other=$make('other','agent',null,1);
        $direct=$make('direct','player'); $p1=$make('p1','player',$l1); $p2=$make('p2','player',$l2);
        $p3=$make('p3','player',$l3); $p4=$make('p4','player',$other);
        $round=DB::table('bingo_rounds')->insertGetId(['state'=>'betting','mode'=>'automatic','betting_ends_at'=>now()->addMinute(),'created_at'=>now(),'updated_at'=>now()]);
        foreach ([[$direct,100,'2026-05-01 00:00:00'],[$p1,200,'2026-05-01 09:00:00'],[$p2,300,'2026-05-01 12:00:00'],[$p3,400,'2026-05-01 23:59:59'],[$p4,500,'2026-05-01 13:00:00'],[$p1,600,'2026-05-02 00:00:00']] as [$player,$amount,$date]) {
            DB::table('bingo_cards')->insert(['round_id'=>$round,'user_id'=>$player->id,'numbers'=>json_encode(array_fill(0,25,1)), 'price_cents'=>$amount,'created_at'=>$date,'updated_at'=>$date]);
        }
        $report = app(ReportingService::class);
        $get = function($actor,$source=null,$all=false) use($report) {
            $params=$all?[]:['from'=>'2026-05-01','to'=>'2026-05-01'];
            if($source!==null)$params['bet_source']=$source;
            $request=Request::create('/dashboard/bet-reports','GET',$params);
            $request->setUserResolver(fn()=>$actor);
            $filters=$report->filters($request);
            return [$report->betSourceTotals($request,$filters), (int)$report->query('cards',$request,$filters)->sum('c.price_cents')];
        };
        [$split,$total]=$get($admin);
        $this->assertSame(100,$split['direct']['stakes']);
        $this->assertSame(1400,$split['downline']['stakes']);
        $this->assertSame(1500,$total);
        [$split,$total]=$get($l1);
        $this->assertSame(200,$split['direct']['stakes']);
        $this->assertSame(700,$split['downline']['stakes']);
        $this->assertSame(900,$total);
        $this->assertSame(700,$get($l1,'downline')[1]);
        $this->assertSame(300,$get($l2,'direct')[1]);
        $this->assertSame(400,$get($l3)[1]);
        $this->assertSame(2100,$get($admin,null,true)[1]);
        $this->assertSame(500,$get($other)[1]);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-05-01 12:00:00','Asia/Manila'));
        $request=Request::create('/dashboard/bet-reports','GET');
        $request->setUserResolver(fn()=>$admin);
        $summary=$report->betPeriodSummary($request,$report->filters($request));
        $this->assertSame(['total'=>2100,'today'=>1500],$summary);
        $recent = Request::create('/dashboard/wallet-reports', 'GET');
        $this->assertSame('2026-05-01', $report->filters($recent)['from']);
        $all = Request::create('/dashboard/wallet-reports?from=&to=', 'GET');
        $this->assertSame('', $report->filters($all)['from']);
        $this->travelBack();
    }
}
