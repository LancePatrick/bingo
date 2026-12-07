<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReferralCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

final class AgentReferralAccessTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role, string $email, ?int $parent = null, ?int $level = null): User
    {
        return User::create([
            'name' => $email, 'email' => $email, 'password' => 'StrongPass123456!',
            'role' => $role, 'parent_agent_id' => $parent, 'agent_level' => $level,
            'is_active' => true,
        ]);
    }

    private function registration(string $email, string $ref, string $account = 'player'): array
    {
        return [
            'name' => 'Test Registration', 'email' => $email,
            'password' => 'StrongPass123456!', 'password_confirmation' => 'StrongPass123456!',
            'ref' => $ref, 'account' => $account,
        ];
    }

    public function test_agent_has_no_game_access_or_game_management_navigation(): void
    {
        $agent = $this->account('agent', 'agent@test.local', null, 1);
        $this->actingAs($agent)->get('/stage')->assertForbidden();
        $this->get('/api/state')->assertForbidden();
        $this->get('/dashboard/rounds')->assertForbidden();
        $this->post('/api/cards', ['quantity' => 1])->assertForbidden();
        $this->post('/api/side-bet', ['number' => 7])->assertForbidden();
        $this->get('/my-bets')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('Game Rounds')->assertDontSee('View Game');
        $this->get('/dashboard/invitations')->assertOk()->assertSee('My unique referral code');
    }

    public function test_admin_code_allows_multiple_level_one_agent_registrations(): void
    {
        $admin = $this->account('admin', 'admin@test.local');
        $code = app(ReferralCodeService::class)->ensure($admin);
        $this->assertSame($code, app(ReferralCodeService::class)->ensure($admin->fresh()));
        $link = URL::signedRoute('signup', ['ref' => $code, 'account' => 'agent']);
        $this->get($link)->assertOk()->assertSee('Agent Level 1');
        foreach (['agent-one@test.local', 'agent-two@test.local'] as $email) {
            $this->post($link, $this->registration($email, $code, 'agent'))->assertRedirect('/');
            $this->post('/logout');
        }
        $this->assertSame(2, DB::table('users')->where('role', 'agent')->where('agent_level', 1)->count());
        $this->assertSame(2, DB::table('users')->where('role', 'agent')->whereNull('parent_agent_id')->count());
    }

    public function test_agent_code_supports_players_and_next_agent_level_without_changing_code(): void
    {
        $agent = $this->account('agent', 'first@test.local', null, 1);
        $code = app(ReferralCodeService::class)->ensure($agent);
        $this->post('/register', $this->registration('player@test.local', $code))->assertRedirect('/');
        $this->post('/logout');
        $downlineLink = URL::signedRoute('signup', ['ref' => $code, 'account' => 'agent']);
        $this->post($downlineLink, $this->registration('second@test.local', $code, 'agent'))->assertRedirect('/');
        $this->post('/logout');
        $this->assertSame((int) $agent->id, (int) DB::table('users')->where('email', 'player@test.local')->value('parent_agent_id'));
        $this->assertSame(2, (int) DB::table('users')->where('email', 'second@test.local')->value('agent_level'));
        $this->assertSame($code, $agent->fresh()->referral_code);
        $this->assertNotSame($code, DB::table('users')->where('email', 'second@test.local')->value('referral_code'));
    }

    public function test_level_three_cannot_create_level_four_agent(): void
    {
        $agent = $this->account('agent', 'third@test.local', null, 3);
        $code = app(ReferralCodeService::class)->ensure($agent);
        $this->get('/register?ref='.$code.'&account=agent')->assertOk()->assertSee('invalid');
        $badAgentLink = URL::signedRoute('signup', ['ref' => $code, 'account' => 'agent']);
        $this->post($badAgentLink, $this->registration('fourth@test.local', $code, 'agent'))
            ->assertSessionHasErrors('ref');
        $this->assertDatabaseMissing('users', ['email' => 'fourth@test.local']);
    }

    public function test_public_registration_cannot_create_an_agent_without_valid_referral(): void
    {
        $data = $this->registration('direct-agent@test.local', 'NOTVALID', 'agent');
        $this->post('/register?ref=NOTVALID&account=agent', $data)->assertSessionHasErrors('ref');
        $this->assertDatabaseMissing('users', ['email' => 'direct-agent@test.local']);
    }

    public function test_player_referral_link_cannot_be_changed_into_an_agent_invitation(): void
    {
        $owner = $this->account('agent', 'no-escalation@test.local', null, 1);
        $code = app(ReferralCodeService::class)->ensure($owner);
        $this->post('/register?ref='.$code.'&account=agent', $this->registration('not-allowed@test.local', $code, 'agent'))
            ->assertSessionHasErrors('ref');
        $this->assertDatabaseMissing('users', ['email' => 'not-allowed@test.local']);
    }
}
