<?php
namespace Tests\Feature;

use App\Services\BingoEngine;
use App\Services\BingoPatternPrizes;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class BingoAllPatternV13Test extends TestCase {
    use RefreshDatabase;

    public function test_six_pattern_prize_budgets_reconcile_for_small_and_large_stakes():void {
        foreach([0,1,2,100,700,10101,1234567] as $stake){
            $result=BingoPatternPrizes::budgets($stake,7000);
            $this->assertCount(6,$result);
            $this->assertSame(intdiv($stake*7000,10000),array_sum($result));
        }
    }
    public function test_no_bet_round_enters_drawing_instead_of_ending():void {
        $engine=app(BingoEngine::class);
        $round=$engine->current();
        $this->assertSame('all',$round->pattern);
        DB::table('bingo_rounds')->where('id',$round->id)->update(['betting_ends_at'=>now()->subSeconds(10)]);
        $engine->tick();
        $new=DB::table('bingo_rounds')->where('id',$round->id)->first();
        $this->assertSame('drawing',$new->state);
        $this->assertSame(1,DB::table('bingo_draws')->where('round_id',$round->id)->count());
    }
    public function test_company_direct_player_generates_no_agent_commission():void {
        $user=DB::table('users')->insertGetId(['name'=>'Direct','email'=>'direct13@example.test','password'=>bcrypt('Password1234!'),'role'=>'player','created_at'=>now(),'updated_at'=>now()]);
        $this->assertSame([],app(\App\Services\AgentCommissionService::class)->snapshot($user));
        $distribution=\App\Services\AgentCommissionService::cascade(300,[]);
        $this->assertSame(300,$distribution['owner_cents']);
        $this->assertSame(0,$distribution['agent_cents']);
    }
}
