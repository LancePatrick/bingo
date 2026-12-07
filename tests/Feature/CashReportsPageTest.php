<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CashReportsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role).' Report Test',
            'email' => $email,
            'password' => 'ThisIsATestPassword123!',
            'role' => $role,
            'is_active' => true,
            'must_change_password' => false,
            'agent_level' => $role === 'agent' ? 1 : null,
        ]);
    }

    private function cashRequest(User $account, string $kind, string $status, int $amount): void
    {
        DB::table('cash_requests')->insert([
            'request_uuid' => (string) Str::uuid(),
            'user_id' => $account->id,
            'kind' => $kind,
            'status' => $status,
            'amount_cents' => $amount,
            'channel' => 'manual',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_cash_report_renders_without_requests(): void
    {
        $admin = $this->makeUser('admin', 'owner-cash@example.test');

        $this->actingAs($admin)
            ->get('/dashboard/cash-reports')
            ->assertOk()
            ->assertSee('Cash request reporting')
            ->assertSee('No cash requests match these filters.');
    }

    public function test_admin_cash_report_shows_approved_and_pending_totals(): void
    {
        $admin = $this->makeUser('admin', 'owner-totals@example.test');
        $agent = $this->makeUser('agent', 'agent-totals@example.test');
        $player = $this->makeUser('player', 'player-totals@example.test');
        $this->cashRequest($agent, 'load', 'approved', 17500);
        $this->cashRequest($agent, 'withdrawal', 'approved', 6000);
        $this->cashRequest($player, 'load', 'pending', 2500);
        $this->cashRequest($player, 'withdrawal', 'pending', 5000);

        $request = Request::create('/dashboard/cash-reports', 'GET');
        $request->setUserResolver(fn () => $admin);
        $data = app(ReportingService::class)->data('cash-reports', $request);

        $this->assertSame(17500, $data['approvedDeposits']);
        $this->assertSame(6000, $data['approvedWithdrawals']);
        $this->assertSame(2500, $data['pendingDeposits']);
        $this->assertSame(5000, $data['pendingWithdrawals']);
        $this->assertSame(7500, $data['pendingTotal']);

        $this->actingAs($admin)
            ->get('/dashboard/cash-reports')
            ->assertOk()
            ->assertSee('₱175.00')
            ->assertSee('₱60.00')
            ->assertSee('₱75.00');
    }

    public function test_agent_cash_report_does_not_show_other_accounts(): void
    {
        $agent = $this->makeUser('agent', 'agent-private@example.test');
        $other = $this->makeUser('player', 'player-private@example.test');
        $this->cashRequest($agent, 'load', 'pending', 2000);
        $this->cashRequest($other, 'load', 'pending', 9800);

        $this->actingAs($agent)
            ->get('/dashboard/cash-reports')
            ->assertOk()
            ->assertSee('₱20.00')
            ->assertDontSee('₱98.00')
            ->assertDontSee('player-private@example.test');
    }
}
