<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CashRequestService;
use App\Services\WalletService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AgentUplineCashoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role,string $email,?int $parent=null,?int $level=null): User
    {
        return User::create([
            'name'=>$email,'email'=>$email,'password'=>'TestingPass123456!',
            'role'=>$role,'parent_agent_id'=>$parent,'agent_level'=>$level,
            'is_active'=>true,'must_change_password'=>false,
        ]);
    }

    private function requestId(string $uuid): int
    {
        return (int) DB::table('cash_requests')->where('request_uuid',$uuid)->value('id');
    }

    public function test_three_level_agent_withdrawal_routes_only_to_direct_upline(): void
    {
        $admin=$this->account('admin','admin-upline@example.test');
        $l1=$this->account('agent','l1@example.test',null,1);
        $l2=$this->account('agent','l2@example.test',$l1->id,2);
        $l3=$this->account('agent','l3@example.test',$l2->id,3);
        $wallet=app(WalletService::class);
        $cash=app(CashRequestService::class);

        $wallet->adjust($l3->id,10000,'test_credit','seed:l3',$admin->id);
        $uuid=$cash->create($l3->id,'withdrawal',2500,'gcash',null,'09171234567 / L3',$wallet);
        $id=$this->requestId($uuid);
        $this->assertSame(7500,$wallet->balance($l3->id));

        try{$cash->process($id,$l1->id,'approved','WRONG-UPLINE',$wallet);$this->fail('L1 bypassed L2');}catch(DomainException $e){}
        try{$cash->process($id,$admin->id,'approved','ADMIN-BYPASS',$wallet);$this->fail('Admin bypassed L2');}catch(DomainException $e){}
        $cash->process($id,$l2->id,'approved','GCASH-L2-REF',$wallet);
        $this->assertDatabaseHas('cash_requests',['id'=>$id,'status'=>'approved','processed_by'=>$l2->id]);

        $wallet->adjust($l2->id,5000,'test_credit','seed:l2',$admin->id);
        $uuid2=$cash->create($l2->id,'withdrawal',1000,'gcash',null,'09179876543 / L2',$wallet);
        $cash->process($this->requestId($uuid2),$l1->id,'rejected','Rejected by direct upline',$wallet);
        $this->assertDatabaseHas('wallet_entries',['kind'=>'withdrawal_refund','delta_cents'=>1000,'actor_id'=>$l1->id]);

        $wallet->adjust($l1->id,5000,'test_credit','seed:l1',$admin->id);
        $uuid3=$cash->create($l1->id,'withdrawal',1000,'gcash',null,'09170000000 / L1',$wallet);
        $cash->process($this->requestId($uuid3),$admin->id,'approved','GCASH-ADMIN-REF',$wallet);
        $this->assertDatabaseHas('cash_requests',['request_uuid'=>$uuid3,'status'=>'approved','processed_by'=>$admin->id]);
    }

    public function test_level_four_agent_withdrawal_is_rejected_before_wallet_hold(): void
    {
        $admin=$this->account('admin','admin-l4@example.test');
        $l1=$this->account('agent','l1-l4@example.test',null,1);
        $l2=$this->account('agent','l2-l4@example.test',$l1->id,2);
        $l3=$this->account('agent','l3-l4@example.test',$l2->id,3);
        $l4=$this->account('agent','l4@example.test',$l3->id,4);
        $wallet=app(WalletService::class);
        $cash=app(CashRequestService::class);

        $wallet->adjust($l4->id,5000,'test_credit','seed:l4',$admin->id);
        try {
            $cash->create($l4->id,'withdrawal',1000,'gcash',null,'unsupported level',$wallet);
            $this->fail('Level 4 withdrawal was accepted');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Level 1 to Level 3',$e->getMessage());
        }
        $this->assertSame(5000,$wallet->balance($l4->id));
    }
}
