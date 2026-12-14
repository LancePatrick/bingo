<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CashRequestService;
use App\Services\WalletService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class FamilyCashoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role,string $email,?int $parent=null,?int $level=null): User
    {
        return User::create([
            'name'=>ucfirst($role).' Cashout','email'=>$email,'password'=>'TestingPass123456!',
            'role'=>$role,'parent_agent_id'=>$parent,'agent_level'=>$level,'is_active'=>true,
            'must_change_password'=>false,
        ]);
    }

    private function requestIdFor(string $uuid): int
    {
        return (int) DB::table('cash_requests')->where('request_uuid',$uuid)->value('id');
    }

    public function test_withdrawal_reserves_immediately_and_direct_agent_can_approve(): void
    {
        $admin=$this->user('admin','admin1@example.test');
        $agent=$this->user('agent','agent1@example.test',null,1);
        $player=$this->user('player','player1@example.test',$agent->id);
        $wallet=app(WalletService::class);
        $wallet->adjust($player->id,10000,'test_credit','seed:player1',$admin->id);
        $cash=app(CashRequestService::class);
        $uuid=$cash->create($player->id,'withdrawal',4000,'gcash',null,'09171234567 / Player',$wallet);
        $this->assertSame(6000,$wallet->balance($player->id));
        $this->assertDatabaseHas('wallet_entries',['kind'=>'withdrawal_hold','delta_cents'=>-4000]);

        $cash->process($this->requestIdFor($uuid),$agent->id,'approved','GCASH-REF-12345',$wallet);
        $this->assertSame(6000,$wallet->balance($player->id));
        $this->assertDatabaseHas('cash_requests',['request_uuid'=>$uuid,'status'=>'approved','processed_by'=>$agent->id]);
        $this->assertDatabaseHas('wallet_entries',['kind'=>'withdrawal_approved','delta_cents'=>0,'actor_id'=>$agent->id]);
    }

    public function test_rejected_withdrawal_refunds_full_reserved_amount(): void
    {
        $admin=$this->user('admin','admin2@example.test');
        $agent=$this->user('agent','agent2@example.test',null,1);
        $player=$this->user('player','player2@example.test',$agent->id);
        $wallet=app(WalletService::class);
        $wallet->adjust($player->id,10000,'test_credit','seed:player2',$admin->id);
        $cash=app(CashRequestService::class);
        $uuid=$cash->create($player->id,'withdrawal',4000,'gcash',null,'09171234567 / Player',$wallet);
        $cash->process($this->requestIdFor($uuid),$agent->id,'rejected','Invalid GCash destination',$wallet);
        $this->assertSame(10000,$wallet->balance($player->id));
        $this->assertDatabaseHas('wallet_entries',['kind'=>'withdrawal_refund','delta_cents'=>4000,'actor_id'=>$agent->id]);
    }

    public function test_wrong_agent_and_admin_cannot_process_agent_linked_player_withdrawal(): void
    {
        $admin=$this->user('admin','admin3@example.test');
        $agent=$this->user('agent','agent3@example.test',null,1);
        $other=$this->user('agent','agent4@example.test',null,1);
        $player=$this->user('player','player3@example.test',$agent->id);
        $wallet=app(WalletService::class);
        $wallet->adjust($player->id,5000,'test_credit','seed:player3',$admin->id);
        $cash=app(CashRequestService::class);
        $uuid=$cash->create($player->id,'withdrawal',1000,'gcash',null,'09171234567',$wallet);
        $id=$this->requestIdFor($uuid);
        try{$cash->process($id,$other->id,'approved','WRONG-AGENT',$wallet);$this->fail('Wrong agent was allowed');}catch(DomainException $e){}
        try{$cash->process($id,$admin->id,'approved','ADMIN-TRY',$wallet);$this->fail('Admin was allowed to bypass direct agent');}catch(DomainException $e){}
        $this->assertDatabaseHas('cash_requests',['id'=>$id,'status'=>'pending']);
    }

    public function test_admin_processes_direct_player_and_agent_withdrawals(): void
    {
        $admin=$this->user('admin','admin4@example.test');
        $directPlayer=$this->user('player','direct@example.test');
        $agent=$this->user('agent','agent5@example.test',null,1);
        $wallet=app(WalletService::class);
        $cash=app(CashRequestService::class);
        foreach([$directPlayer,$agent] as $i=>$account){
            $wallet->adjust($account->id,3000,'test_credit','seed:direct'.$i,$admin->id);
            $uuid=$cash->create($account->id,'withdrawal',1000,'gcash',null,'Manual destination '.$i,$wallet);
            $cash->process($this->requestIdFor($uuid),$admin->id,'approved','GCASH-ADMIN-'.$i,$wallet);
            $this->assertDatabaseHas('cash_requests',['request_uuid'=>$uuid,'status'=>'approved','processed_by'=>$admin->id]);
        }
    }
}
