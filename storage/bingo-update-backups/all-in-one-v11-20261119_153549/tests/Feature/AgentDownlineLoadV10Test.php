<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AgentDownlineLoadService;
use App\Services\WalletService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AgentDownlineLoadV10Test extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email, ?int $parent = null, ?int $level = null): User
    {
        return User::create([
            'name' => $email,
            'email' => $email,
            'password' => 'TestPassword1234!',
            'role' => $role,
            'parent_agent_id' => $parent,
            'agent_level' => $level,
            'is_active' => true,
        ]);
    }

    public function test_direct_agent_load_is_atomic_recorded_and_idempotent(): void
    {
        $first = $this->user('agent', 'first@test.local', null, 1);
        $second = $this->user('agent', 'second@test.local', $first->id, 2);
        $wallet = app(WalletService::class);
        $wallet->adjust($first->id, 10000, 'test_funding', 'testfund:agent10');
        $service = app(AgentDownlineLoadService::class);
        $ref = 'agenttest1234567890';
        $id = $service->transfer($first->id, $second->id, 4500, $ref, 'Float funding', $wallet);
        $this->assertSame($id, $service->transfer($first->id, $second->id, 4500, $ref, 'Float funding', $wallet));
        $this->assertSame(5500, $wallet->balance($first->id));
        $this->assertSame(4500, $wallet->balance($second->id));
        $this->assertSame(1, DB::table('agent_downline_load_transfers')->count());
        $this->assertSame(1, DB::table('wallet_entries')->where('kind', 'agent_downline_load_debit')->count());
        $this->assertSame(1, DB::table('wallet_entries')->where('kind', 'agent_downline_load_credit')->count());
        $this->actingAs($first)->get('/dashboard/load-management')->assertOk()->assertSee('Load a direct agent');
    }

    public function test_agent_cannot_load_unrelated_agent(): void
    {
        $first = $this->user('agent', 'first@test.local', null, 1);
        $other = $this->user('agent', 'other@test.local', null, 1);
        $target = $this->user('agent', 'otherchild@test.local', $other->id, 2);
        $wallet = app(WalletService::class);
        $wallet->adjust($first->id, 10000, 'test_funding', 'testfund:agent11');
        $this->expectException(DomainException::class);
        app(AgentDownlineLoadService::class)->transfer($first->id, $target->id, 1000, 'agenttest1234567891', null, $wallet);
    }

    public function test_level_three_cannot_fund_an_agent(): void
    {
        $agent = $this->user('agent', 'third@test.local', null, 3);
        $recipient = $this->user('agent', 'fourth@test.local', $agent->id, 3);
        $wallet = app(WalletService::class);
        $wallet->adjust($agent->id, 5000, 'test_funding', 'testfund:agent12');
        $this->expectException(DomainException::class);
        app(AgentDownlineLoadService::class)->transfer($agent->id, $recipient->id, 1000, 'agenttest1234567892', null, $wallet);
    }

    public function test_missing_funds_rollback_leaves_no_transfer_record(): void
    {
        $agent = $this->user('agent', 'first@test.local', null, 1);
        $child = $this->user('agent', 'second@test.local', $agent->id, 2);
        try {
            app(AgentDownlineLoadService::class)->transfer($agent->id, $child->id, 1000, 'agenttest1234567893', null, app(WalletService::class));
            $this->fail('Insufficient balance should reject the load.');
        } catch (DomainException $e) {
            $this->assertSame(0, DB::table('agent_downline_load_transfers')->count());
            $this->assertSame(0, DB::table('wallet_entries')->where('kind','agent_downline_load_credit')->count());
        }
    }

    public function test_commission_context_is_locked_at_card_purchase(): void
    {
        $source = file_get_contents(app_path('Services/BingoEngine.php'));
        $this->assertStringContainsString('$commissions->snapshot($userId)', $source);
        $this->assertStringContainsString("'commission_context'=>$snapshot", $source);
    }
}
