<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\AgentCommissionService;
use App\Services\BingoEngine;
use App\Services\CommissionRateManagement;
use App\Services\LowPoolRebate;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CommissionAndLowPoolV6Test extends TestCase {
    use RefreshDatabase;
    private function user(string $role, string $email, ?int $parent = null, ?int $level = null): User {
        $u = User::create(['name'=>$email,'email'=>$email,'role'=>$role,'password'=>'MyTestingPassword123!',
            'parent_agent_id'=>$parent,'agent_level'=>$level,'is_active'=>true]);
        if ($role !== 'admin') DB::table('wallets')->insert(['user_id'=>$u->id,'balance_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
        if ($role === 'agent') DB::table('commission_rates')->insert(['agent_id'=>$u->id,'rate_bp'=>0,'enabled'=>false,'max_child_rate_bp'=>10000,'created_at'=>now(),'updated_at'=>now()]);
        return $u;
    }
    public function test_l1_l2_l3_manage_only_direct_children_with_enabled_toggle_and_caps(): void {
        $admin=$this->user('admin','admin@demo.local');
        $l1=$this->user('agent','l1@demo.local',null,1);
        $l2=$this->user('agent','l2@demo.local',$l1->id,2);
        $l3=$this->user('agent','l3@demo.local',$l2->id,3);
        $player=$this->user('player','player@demo.local',$l3->id);
        $management=app(CommissionRateManagement::class);
        $management->update($admin->id,$l1->id,6000,true,5000);
        $management->update($l1->id,$l2->id,4000,true,3000);
        $management->update($l2->id,$l3->id,2000,true,2000);
        $snapshot=app(AgentCommissionService::class)->snapshot($player->id);
        $this->assertSame([6000,4000,2000],array_column($snapshot,'rate_bp'));
        $this->expectException(\DomainException::class);
        $management->update($admin->id,$l2->id,4000,true,3000);
    }
    public function test_disabled_parent_stops_new_downline_commissions(): void {
        $admin=$this->user('admin','admin2@demo.local');
        $l1=$this->user('agent','l1a@demo.local',null,1);
        $l2=$this->user('agent','l2a@demo.local',$l1->id,2);
        $player=$this->user('player','playa@demo.local',$l2->id);
        $policy=app(CommissionRateManagement::class);
        $policy->update($admin->id,$l1->id,7500,true,8000);
        $policy->update($l1->id,$l2->id,4000,true,4000);
        $policy->update($admin->id,$l1->id,7500,false,8000);
        $snap=app(AgentCommissionService::class)->snapshot($player->id);
        $distribution=AgentCommissionService::cascade(350,$snap);
        $this->assertSame(0,$distribution['agent_cents']);
        $this->assertSame(350,$distribution['owner_cents']);
    }
    public function test_admin_sees_only_l1_agents_and_unaffiliated_players(): void {
        $admin=$this->user('admin','admin3@demo.local');
        $l1=$this->user('agent','l1c@demo.local',null,1);
        $this->user('agent','l2c@demo.local',$l1->id,2);
        $this->user('player','direct@demo.local');
        $this->user('player','viaagent@demo.local',$l1->id);
        $this->actingAs($admin)->get('/dashboard/agents')->assertOk()->assertSee('l1c@demo.local')->assertDontSee('l2c@demo.local');
        $this->actingAs($admin)->get('/dashboard/players')->assertOk()->assertSee('direct@demo.local')->assertDontSee('viaagent@demo.local');
    }
    public function test_solo_player_gets_disclosed_cash_bonus_only_after_funding_threshold(): void {
        $player=$this->user('player','solo@demo.local');
        config()->set('bingo.accept_bets',true);
        $wallet=app(WalletService::class);
        $wallet->adjust($player->id,200,'test_funding','test-funds-solo-1');
        $engine=app(BingoEngine::class);
        for($roundNumber=1;$roundNumber<=2;$roundNumber++) {
            $round=$engine->current();
            $cardIds=$engine->buy($player->id,1,'solo_purchase_key_'.str_pad((string)$roundNumber,20,'0',STR_PAD_LEFT),$wallet,app(AgentCommissionService::class));
            $this->assertCount(1,$cardIds);
            DB::table('bingo_rounds')->where('id',$round->id)->update(['betting_ends_at'=>now()->subSeconds(2)]);
            for($i=0;$i<20;$i++) {
                DB::table('bingo_rounds')->where('id',$round->id)->update(['next_draw_at'=>now()->subSeconds(2)]);
                $engine->tick();
            }
            $settled=DB::table('bingo_rounds')->where('id',$round->id)->first();
            $this->assertSame('settled',$settled->state);
            $this->assertSame(70,(int)$settled->bonus_contribution_cents);
            $this->assertSame(0,(int)$settled->payout_cents);
            $this->assertSame(0,(int)$settled->winning_cards);
            $this->assertSame($roundNumber===1?0:100,(int)$settled->bonus_payout_cents);
            $this->assertSame($roundNumber===1?0:100,(int)DB::table('bingo_cards')->where('id',$cardIds[0])->value('bonus_prize_cents'));
            if($roundNumber===1) $engine->tick(); // open next round without changing outcomes
        }
        $this->assertSame(100,$wallet->balance($player->id));
        $reserve=DB::table('bingo_bonus_reserves')->where('id',1)->first();
        $this->assertSame(40,(int)$reserve->balance_cents);
        $this->assertSame(140,(int)$reserve->contributed_cents);
        $this->assertSame(100,(int)$reserve->awarded_cents);
        $this->assertSame(1,DB::table('bingo_bonus_wins')->count());
        $this->assertSame(70,LowPoolRebate::amount(100,7000)); // legacy financial compatibility
    }
}
