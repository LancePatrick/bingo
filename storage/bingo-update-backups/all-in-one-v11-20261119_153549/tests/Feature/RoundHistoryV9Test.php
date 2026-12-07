<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class RoundHistoryV9Test extends TestCase
{
    use RefreshDatabase;

    public function test_player_sees_own_round_pending_then_wallet_verified_refund(): void
    {
        $player = User::create(['name'=>'Alice','email'=>'alice-v9@example.test','password'=>'password123456','role'=>'player']);
        $stranger = User::create(['name'=>'Bob','email'=>'bob-v9@example.test','password'=>'password123456','role'=>'player']);
        $walletId = DB::table('wallets')->insertGetId(['user_id'=>$player->id,'balance_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('wallets')->insert(['user_id'=>$stranger->id,'balance_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
        $roundId = DB::table('bingo_rounds')->insertGetId(['state'=>'drawing','mode'=>'automatic','betting_ends_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $cardId = DB::table('bingo_cards')->insertGetId([
            'round_id'=>$roundId,'user_id'=>$player->id,'numbers'=>json_encode(array_fill(0,25,0)),
            'price_cents'=>100,'winner'=>1,'created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('bingo_cards')->insert(['round_id'=>$roundId,'user_id'=>$stranger->id,'numbers'=>json_encode(array_fill(0,25,0)),
            'price_cents'=>100,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('bingo_purchase_requests')->insert(['round_id'=>$roundId,'user_id'=>$player->id,
            'request_key'=>'history-v9-card-order','quantity'=>1,'card_ids'=>json_encode([$cardId]),'created_at'=>now(),'updated_at'=>now()]);
        DB::table('wallet_entries')->insert(['wallet_id'=>$walletId,'delta_cents'=>-100,'balance_after_cents'=>0,
            'kind'=>'bingo_bet','reference'=>'bet:'.$player->id.':history-v9-card-order','created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($player)->get('/my-bets')->assertOk()->assertSee('PENDING')->assertSee('history-v9-card-order')
            ->assertDontSee('bob-v9@example.test');
        DB::table('bingo_rounds')->where('id',$roundId)->update(['state'=>'settled','settled_at'=>now()]);
        DB::table('bingo_cards')->where('id',$cardId)->update(['winner'=>0]);
        DB::table('wallet_entries')->insert(['wallet_id'=>$walletId,'delta_cents'=>50,'balance_after_cents'=>50,
            'kind'=>'bingo_round_refund','reference'=>'bingo-refund:'.$roundId.':alice','created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($player)->get('/my-bets?round='.$roundId)->assertOk()
            ->assertSee('REFUND CREDITED')->assertSee('bingo-refund:'.$roundId.':alice')->assertSee('₱0.5000');
        $this->actingAs($stranger)->get('/my-bets')->assertOk()->assertDontSee('history-v9-card-order');
    }

    public function test_admin_can_export_four_decimal_company_pesos_without_changing_ledger_units(): void
    {
        $admin=User::create(['name'=>'Admin','email'=>'admin-v9@example.test','password'=>'password123456','role'=>'admin']);
        DB::table('bingo_rounds')->insert(['state'=>'settled','mode'=>'automatic','betting_ends_at'=>now(),'settled_at'=>now(),
            'stake_cents'=>100,'side_stake_cents'=>0,'payout_cents'=>25,'commission_cents'=>15,
            'bonus_contribution_cents'=>30,'created_at'=>now(),'updated_at'=>now()]);
        $content=$this->actingAs($admin)->get('/reports/export/company')->assertOk()->streamedContent();
        $this->assertStringContainsString('company_share_php',$content);
        $this->assertStringContainsString('0.3000',$content);
    }
}
