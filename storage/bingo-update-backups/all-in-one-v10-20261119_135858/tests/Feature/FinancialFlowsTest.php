<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AgentLoadService;
use App\Services\CompanyCreditService;
use App\Services\ReportingService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class FinancialFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role, string $email, ?int $parentId = null, ?int $level = null): User
    {
        return User::create([
            'name' => ucfirst($role).' Test', 'email' => $email, 'password' => 'TestingPass123456!',
            'role' => $role, 'parent_agent_id' => $parentId,
            'agent_level' => $level, 'is_active' => true,
        ]);
    }

    public function test_admin_funding_does_not_debit_an_admin_wallet(): void
    {
        $admin = $this->account('admin', 'owner@example.test');
        $agent = $this->account('agent', 'agent@example.test', null, 1);
        $wallet = app(WalletService::class);
        $service = app(CompanyCreditService::class);
        $id = $service->credit($admin->id, $agent->id, 25000, 'test-company-ref-001', 'Agent float', $wallet);
        $this->assertGreaterThan(0, $id);
        $this->assertSame(25000, $wallet->balance($agent->id));
        $this->assertSame(0, $wallet->balance($admin->id));
        $this->assertSame('company_manual_credit', DB::table('wallet_entries')->where('id', $id)->value('kind'));
        $this->assertSame($id, $service->credit($admin->id, $agent->id, 25000, 'test-company-ref-001', 'Agent float', $wallet));
        $this->assertSame(25000, $wallet->balance($agent->id));
    }

    public function test_company_reference_cannot_be_reused_for_another_account(): void
    {
        $admin = $this->account('admin', 'owner@example.test');
        $first = $this->account('player', 'one@example.test');
        $second = $this->account('player', 'two@example.test');
        $service = app(CompanyCreditService::class);
        $wallet = app(WalletService::class);
        $service->credit($admin->id, $first->id, 100, 'load-reference-abc', null, $wallet);
        $this->expectException(\DomainException::class);
        $service->credit($admin->id, $second->id, 100, 'load-reference-abc', null, $wallet);
    }

    public function test_agent_loading_uses_available_funds_and_only_direct_players(): void
    {
        $admin = $this->account('admin', 'owner@example.test');
        $agent = $this->account('agent', 'agent@example.test', null, 1);
        $player = $this->account('player', 'player@example.test', $agent->id);
        $wallet = app(WalletService::class);
        app(CompanyCreditService::class)->credit($admin->id, $agent->id, 5000, 'company-funding-001', null, $wallet);
        $transfer = app(AgentLoadService::class);
        $id = $transfer->transfer($agent->id, $player->id, 2000, 'abcdef12345678901234', null, $wallet);
        $this->assertGreaterThan(0, $id);
        $this->assertSame(3000, $wallet->balance($agent->id));
        $this->assertSame(2000, $wallet->balance($player->id));
        $this->assertSame($id, $transfer->transfer($agent->id, $player->id, 2000, 'abcdef12345678901234', null, $wallet));
        $this->assertSame(3000, $wallet->balance($agent->id));
        $this->assertSame(2000, $wallet->balance($player->id));
    }

    public function test_company_report_excludes_admin_balance(): void
    {
        $admin = $this->account('admin', 'owner@example.test');
        $agent = $this->account('agent', 'agent@example.test', null, 1);
        $wallet = app(WalletService::class);
        $wallet->adjust($admin->id, 999999, 'legacy_test_credit', 'legacy-admin:001');
        app(CompanyCreditService::class)->credit($admin->id, $agent->id, 3000, 'company-report-001', null, $wallet);
        $request = Request::create('/dashboard/reports', 'GET');
        $request->setUserResolver(fn () => $admin);
        $data = app(ReportingService::class)->data('reports', $request);
        $this->assertSame(3000, $data['walletLiability']);
        $this->assertSame(3000, $data['companyCredits']);
    }
}
