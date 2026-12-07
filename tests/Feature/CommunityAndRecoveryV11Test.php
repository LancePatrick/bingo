<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BingoEngine;
use App\Services\WalletService;
use App\Services\AgentCommissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CommunityAndRecoveryV11Test extends TestCase
{
    use RefreshDatabase;

    private function account(string $name, string $email, string $role, ?User $parent = null, ?int $level = null): User
    {
        return User::create([
            'name' => $name, 'email' => $email, 'role' => $role,
            'password' => 'TestPassword!123456', 'is_active' => true,
            'must_change_password' => false,
            'parent_agent_id' => $parent?->id, 'agent_level' => $level,
        ]);
    }

    public function test_only_real_players_can_post_to_community_chat(): void
    {
        $player = $this->account('Real Player', 'chat-player@example.test', 'player');
        $agent = $this->account('Agent', 'chat-agent@example.test', 'agent', null, 1);
        $this->actingAs($player)->postJson('/api/chat', ['message' => 'Good luck, everyone!'])->assertCreated();
        $this->actingAs($agent)->postJson('/api/chat', ['message' => 'Bot message'])->assertForbidden();
        $this->assertSame(1, DB::table('bingo_chat_messages')->count());
    }

    public function test_virtual_guests_are_disclosed_and_never_created_as_betting_users(): void
    {
        $player = $this->account('Online Player', 'presence@example.test', 'player');
        $before = DB::table('users')->count();
        $this->actingAs($player)->getJson('/api/state')->assertOk()
            ->assertJsonPath('includes_virtual_participants', true)
            ->assertJsonStructure(['real_online_players', 'virtual_participants', 'virtual_names']);
        $this->assertSame($before, DB::table('users')->count());
    }

    public function test_load_target_search_is_scoped_to_direct_relationships(): void
    {
        $admin = $this->account('Company', 'company@example.test', 'admin');
        $l1 = $this->account('North Agent', 'north@example.test', 'agent', null, 1);
        $l2 = $this->account('South Agent', 'south@example.test', 'agent', $l1, 2);
        $direct = $this->account('Mariel', 'mariel@example.test', 'player');
        $linked = $this->account('Mario', 'mario@example.test', 'player', $l1);
        $this->actingAs($admin)->getJson('/api/load-targets?role=player&q=Mar')
            ->assertOk()->assertJsonFragment(['name' => 'Mariel'])->assertDontSee('Mario');
        $this->actingAs($l1)->getJson('/api/load-targets?role=player&q=Mar')
            ->assertOk()->assertJsonFragment(['name' => 'Mario'])->assertDontSee('Mariel');
        $this->actingAs($l1)->getJson('/api/load-targets?role=agent&q=Sou')
            ->assertOk()->assertJsonFragment(['name' => 'South Agent']);
    }

    public function test_canceled_round_stakes_are_refunded_once(): void
    {
        $admin = $this->account('Company', 'refund-company@example.test', 'admin');
        $player = $this->account('Refund Player', 'refund-player@example.test', 'player');
        $wallet = app(WalletService::class);
        $wallet->adjust($player->id, 1000, 'test_funding', 'v11:test:funding');
        $engine = app(BingoEngine::class);
        $round = $engine->current();
        $engine->buy($player->id, 1, 'v11buykey123456789', $wallet, app(AgentCommissionService::class));
        $this->assertSame(900, $wallet->balance($player->id));
        $this->actingAs($admin)->post('/admin/rounds/'.$round->id.'/cancel', [
            'reason' => 'Operational interruption: cancel and refund.',
        ])->assertRedirect();
        $this->assertSame(1000, $wallet->balance($player->id));
        $this->assertSame(1, DB::table('wallet_entries')->where('kind', 'bingo_round_refund')->count());
    }
}
