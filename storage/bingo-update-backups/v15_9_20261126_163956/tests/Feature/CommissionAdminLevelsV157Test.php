<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\CommissionRateManagement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Legacy test filename retained to overwrite the over-permissive v15.7 test. */
final class CommissionAdminLevelsV157Test extends TestCase
{
    use RefreshDatabase;

    private function addUser(string $role, string $email, ?int $parent = null, ?int $level = null): User
    {
        $user = User::create([
            'name'=>$email,'email'=>$email,'role'=>$role,'password'=>'StrongPassword123!',
            'agent_level'=>$level,'parent_agent_id'=>$parent,'is_active'=>true,
        ]);
        if($role === 'agent') DB::table('commission_rates')->insert([
            'agent_id'=>$user->id,'rate_bp'=>0,'rate_units'=>0,
            'max_child_rate_bp'=>0,'max_child_rate_units'=>0,
            'enabled'=>false,'created_at'=>now(),'updated_at'=>now(),
        ]);
        return $user;
    }

    public function test_each_rate_is_controlled_only_by_direct_parent(): void
    {
        $admin=$this->addUser('admin','admin-v158@example.test');
        $l1=$this->addUser('agent','one-v158@example.test',null,1);
        $l2=$this->addUser('agent','two-v158@example.test',$l1->id,2);
        $l3=$this->addUser('agent','three-v158@example.test',$l2->id,3);
        $rates=app(CommissionRateManagement::class);
        $rates->update($admin->id,$l1->id,100000,90000);
        $rates->update($l1->id,$l2->id,60000,50000);
        $rates->update($l2->id,$l3->id,40000,0);
        $this->assertDatabaseHas('commission_rates',['agent_id'=>$l1->id,'rate_units'=>100000]);
        $this->assertDatabaseHas('commission_rates',['agent_id'=>$l2->id,'rate_units'=>60000]);
        $this->assertDatabaseHas('commission_rates',['agent_id'=>$l3->id,'rate_units'=>40000]);
        $this->actingAs($admin)->get(route('portal.section','commissions'))->assertOk()
            ->assertSee('one-v158@example.test')->assertDontSee('two-v158@example.test')->assertDontSee('three-v158@example.test');
        $this->actingAs($l1)->get(route('portal.section','commissions'))->assertOk()
            ->assertSee('two-v158@example.test')->assertDontSee('three-v158@example.test');
        $this->actingAs($l2)->get(route('portal.section','commissions'))->assertOk()
            ->assertSee('three-v158@example.test');
    }

    public function test_admin_cannot_change_l2_or_l3_and_sibling_cannot_change_downline(): void
    {
        $admin=$this->addUser('admin','adminb-v158@example.test');
        $l1=$this->addUser('agent','oneb-v158@example.test',null,1);
        $l2=$this->addUser('agent','twob-v158@example.test',$l1->id,2);
        $l3=$this->addUser('agent','threeb-v158@example.test',$l2->id,3);
        $rates=app(CommissionRateManagement::class);
        $rates->update($admin->id,$l1->id,100000,90000);
        foreach ([$l2,$l3] as $target) {
            try { $rates->update($admin->id,$target->id,20000,0); $this->fail('Admin bypassed direct L1 restriction.'); }
            catch (\DomainException $e) { $this->assertStringContainsString('Level 1',$e->getMessage()); }
        }
        $rates->update($l1->id,$l2->id,60000,50000);
        $other=$this->addUser('agent','otherb-v158@example.test',null,1);
        $this->expectException(\DomainException::class);
        $rates->update($other->id,$l3->id,10000,0);
    }
}
