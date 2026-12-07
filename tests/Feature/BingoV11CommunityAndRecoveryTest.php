<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\BingoEngine;
use App\Services\BingoSettings;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class BingoV11CommunityAndRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role, string $email, ?int $parentId = null, ?int $level = null): User
    {
        return User::create([
            'name' => $email, 'email' => $email, 'password' => 'LongTestPassword123!',
            'role' => $role, 'is_active' => true, 'parent_agent_id' => $parentId,
            'agent_level' => $level,
        ]);
    }

    public function test_chat_authentication_and_moderation_require_correct_roles(): void
    {
        $player = $this->account('player', 'player-v11@test.local');
        $agent = $this->account('agent', 'agent-v11@test.local', null, 1);
        $admin = $this->account('admin', 'admin-v11@test.local');
        $this->actingAs($agent)->getJson('/api/chat')->assertForbidden();
        $this->actingAs($player)->postJson('/api/chat', ['message' => 'Hello Bingo!'])->assertCreated();
        $this->assertSame(1, DB::table('bingo_chat_messages')->count());
        $this->actingAs($player)->post('/admin/chat/settings', ['enabled'=>false])->assertForbidden();
        $this->actingAs($admin)->post('/admin/chat/settings', ['enabled'=>false])->assertRedirect();
        $this->actingAs($player)->postJson('/api/chat', ['message'=>'Still here'])->assertForbidden();
    }

    public function test_company_and_agent_load_target_autocomplete_only_shows_direct_accounts(): void
    {
        $admin = $this->account('admin', 'admin-autocomplete@test.local');
        $l1 = $this->account('agent', 'level1-autocomplete@test.local', null, 1);
        $l2 = $this->account('agent', 'level2-autocomplete@test.local', $l1->id, 2);
        $directPlayer = $this->account('player', 'direct-autocomplete@test.local');
        $downlinePlayer = $this->account('player', 'downline-autocomplete@test.local', $l1->id);

        $this->actingAs($admin)->getJson('/api/load-targets?role=agent&q=level')->assertOk()
            ->assertJsonFragment(['id'=>$l1->id])->assertDontSee('level2-autocomplete@test.local');
        $this->actingAs($admin)->getJson('/api/load-targets?role=player&q=autocom')->assertOk()
            ->assertJsonFragment(['id'=>$directPlayer->id])->assertDontSee('downline-autocomplete@test.local');
        $this->actingAs($l1)->getJson('/api/load-targets?role=agent&q=level')->assertOk()
            ->assertJsonFragment(['id'=>$l2->id])->assertDontSee('level1-autocomplete@test.local');
        $this->actingAs($l1)->getJson('/api/load-targets?role=player&q=downline')->assertOk()
            ->assertJsonFragment(['id'=>$downlinePlayer->id]);
    }

    public function test_canceling_active_round_returns_bet_without_creating_duplicate_refunds(): void
    {
        config()->set('bingo.accept_bets', true);
        $admin = $this->account('admin', 'admin-cancel@test.local');
        $player = $this->account('player', 'player-cancel@test.local');
        $wallet = app(WalletService::class);
        $wallet->adjust($player->id, 2000, 'test_funding', 'v11-round-fund-001');
        $round = app(BingoEngine::class)->current();
        $cardIds = app(BingoEngine::class)->buy($player->id, 1, 'v11-test-key-0001', $wallet, app(\App\Services\AgentCommissionService::class));
        $this->assertCount(1, $cardIds);
        $this->assertSame(1900, $wallet->balance($player->id));
        $this->actingAs($admin)->post('/admin/rounds/'.$round->id.'/cancel', ['reason'=>'Scheduler failed while accepting bets'])->assertRedirect();
        $this->assertSame(2000, $wallet->balance($player->id));
        $this->assertSame(1, DB::table('wallet_entries')->where('kind','bingo_round_refund')->count());
        $this->actingAs($admin)->post('/admin/rounds/'.$round->id.'/cancel', ['reason'=>'Repeated cancellation attempt'])->assertSessionHasErrors();
        $this->assertSame(2000, $wallet->balance($player->id));
    }

    public function test_virtual_guests_are_explicitly_identified_and_never_create_user_records(): void
    {
        $admin = $this->account('admin', 'admin-virtual@test.local');
        $player = $this->account('player', 'player-virtual@test.local');
        app(BingoSettings::class)->save(['virtual_participant_max'=>5], $admin->id);
        $round = app(BingoEngine::class)->current();
        DB::table('bingo_rounds')->where('id',$round->id)->update(['created_at'=>now()->subMinutes(2)]);
        $round = DB::table('bingo_rounds')->where('id',$round->id)->first();
        $summary = \App\Services\BingoVirtualParticipants::summary($round, 5);
        $this->assertGreaterThanOrEqual(0, $summary['count']);
        $this->assertLessThanOrEqual(5, $summary['count']);
        foreach ($summary['names'] as $name) $this->assertStringContainsString('Virtual', $name);
        $this->assertSame(2, DB::table('users')->count());
        $this->actingAs($player)->getJson('/api/state')->assertOk()->assertJsonPath('includes_virtual_participants', true);
    }
}
