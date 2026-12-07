<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\AgentCommissionService;
use App\Services\CommissionRateManagement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CommissionAccountParityV14Test extends TestCase
{
    use RefreshDatabase;

    private function person(string $role, string $email, ?int $parent=null, ?int $level=null): User
    {
        $u=User::create(['name'=>$email,'email'=>$email,'role'=>$role,'password'=>'StrongTemporaryPass!123',
          'agent_level'=>$level,'parent_agent_id'=>$parent,'is_active'=>true]);
        DB::table('wallets')->insert(['user_id'=>$u->id,'balance_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
        if($role==='agent') DB::table('commission_rates')->insert([
            'agent_id'=>$u->id,'rate_bp'=>0,'rate_units'=>0,
            'max_child_rate_bp'=>10000,'max_child_rate_units'=>1000000,'enabled'=>false,'created_at'=>now(),'updated_at'=>now(),
        ]);
        return $u;
    }

    public function test_company_creates_administrator_level_one_agent_and_direct_player(): void
    {
        $admin=$this->person('admin','owner@example.test');
        foreach(['admin','agent','player'] as $role) {
            $payload=['name'=>'Account '.$role,'email'=>$role.'@example.test','role'=>$role,
                'password'=>'TemporaryNewPassword!123','password_confirmation'=>'TemporaryNewPassword!123'];
            if($role==='admin') $payload['current_password']='StrongTemporaryPass!123';
            $this->actingAs($admin)->post(route('admin.accounts.create'),$payload)->assertRedirect(route('portal.section','accounts'));
            $created=User::where('email',$payload['email'])->firstOrFail();
            $this->assertTrue((bool)$created->must_change_password);
            $this->assertNull($created->parent_agent_id);
            $this->assertSame($role==='agent'?1:null,$created->agent_level);
            $this->assertDatabaseHas('wallets',['user_id'=>$created->id,'balance_cents'=>0]);
        }
        $this->assertDatabaseCount('audit_events',3);
    }

    public function test_agent_cannot_create_company_accounts_and_new_admin_requires_password(): void
    {
        $owner=$this->person('admin','owner2@example.test');
        $l1=$this->person('agent','first@example.test',null,1);
        $payload=['role'=>'admin','name'=>'Unauthorized','email'=>'new@example.test',
          'password'=>'TemporaryPassword123!','password_confirmation'=>'TemporaryPassword123!'];
        $this->actingAs($l1)->post(route('admin.accounts.create'),$payload)->assertForbidden();
        $this->actingAs($owner)->post(route('admin.accounts.create'),$payload)->assertSessionHasErrors('current_password');
    }

    public function test_exact_four_decimal_rates_and_frozen_cascading_snapshots(): void
    {
        $admin=$this->person('admin','owner3@example.test');
        $l1=$this->person('agent','l1@example.test',null,1);
        $l2=$this->person('agent','l2@example.test',$l1->id,2);
        $l3=$this->person('agent','l3@example.test',$l2->id,3);
        $player=$this->person('player','referred@example.test',$l3->id);
        $direct=$this->person('player','direct@example.test');
        $management=app(CommissionRateManagement::class);
        $management->update($admin->id,$l1->id,274444,800000);
        $management->update($l1->id,$l2->id,400125,500000);
        $management->update($l2->id,$l3->id,300001,0);
        $snapshot=app(AgentCommissionService::class)->snapshot($player->id);
        $this->assertSame([274444,400125,300001],array_column($snapshot,'rate_units'));
        $this->assertSame([],app(AgentCommissionService::class)->snapshot($direct->id));
        $before=AgentCommissionService::cascade(100000,$snapshot);
        $management->update($admin->id,$l1->id,500000,800000);
        $this->assertSame($before,AgentCommissionService::cascade(100000,$snapshot));
        $this->expectException(\DomainException::class);
        $management->update($admin->id,$l2->id,100000,400000);
    }
}
