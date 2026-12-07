<div class="portal-columns">
  <section class="panel-white">
    <div class="panel-title"><div><span class="portal-eyebrow">SECURE REGISTRATION</span><h2>Generate a registration link</h2></div><span class="tiny-tag">Expiring & revocable</span></div>
    @if($isAdmin)
      <p class="panel-description"><strong>Admin → Agent Level 1:</strong> Generate an Agent Account link to create an L1 agent. You can also invite players directly.</p>
    @else
      <p class="panel-description"><strong>Agent referrals:</strong> Generate a Player Account link for players under your account.
        @if((int) $actor->agent_level < 3)
          You can also invite your Level {{ (int) $actor->agent_level + 1 }} downline agents.
        @else
          Level 3 agents cannot invite another agent level.
        @endif
      </p>
    @endif
    <form class="form-vertical" method="post" action="/dashboard/invitations">
      @csrf
      <label>Account type
        <select name="role" required>
          @if($isAdmin || (int) $actor->agent_level < 3)
            <option value="agent" @selected(old('role', 'agent') === 'agent')>Agent Account — Level {{ $isAdmin ? 1 : (int) $actor->agent_level + 1 }}</option>
          @endif
          <option value="player" @selected(old('role') === 'player')>Player Account — Referral Registration</option>
        </select>
      </label>
      <div class="form-two">
        <label>Maximum registrations<input name="max_uses" type="number" min="1" max="1000" value="{{ old('max_uses', 1) }}" required></label>
        <label>Valid for days<input name="expires_days" type="number" min="1" max="30" value="{{ old('expires_days', 7) }}" required></label>
      </div>
      <button type="submit" class="button-primary">Generate Secure Link →</button>
    </form>
    <p class="small-help">The server fixes the account role and sponsor. Each link has a strict use limit, expiry and revoke control.</p>
  </section>
  <section class="panel-white">
    <div class="panel-title"><div><span class="portal-eyebrow">LEVEL 1–3 HIERARCHY</span><h2>Account invitation flow</h2></div></div>
    <div class="invite-steps">
      <div><span>01</span><strong>Admin generates Agent L1 invitation</strong><small>Only the administrator creates Level 1 agent registration links</small></div>
      <div><span>02</span><strong>Agent registers using that link</strong><small>Login automatically identifies the agent role</small></div>
      <div><span>03</span><strong>Agent invites players or permitted downlines</strong><small>L1 → L2 → L3, no Level 4</small></div>
      <div><span>04</span><strong>Manage all invitation links</strong><small>Copy, edit registration limit/expiry, or revoke</small></div>
    </div>
  </section>
</div>
<section class="panel-white">
  <div class="panel-title"><div><span class="portal-eyebrow">LINK MANAGEMENT</span><h2>Invitation history</h2></div><span class="tiny-tag">{{ $invitations->total() }} links</span></div>
  <form method="get" class="filter-bar">
    <label class="filter-label">Account type
      <select name="role"><option value="">All</option><option value="agent" @selected(request('role') === 'agent')>Agent</option><option value="player" @selected(request('role') === 'player')>Player</option></select>
    </label>
    <button class="button-outline">Filter</button>
  </form>
  <div class="table-scroll"><table class="portal-table invite-table">
    <thead><tr><th>Account type</th><th>Created by</th><th>Usage</th><th>Expires</th><th>Registration URL</th><th>Manage</th></tr></thead>
    <tbody>
      @forelse($invitations as $invite)
        @php
          $expired = now()->greaterThanOrEqualTo($invite->expires_at);
          $exhausted = $invite->uses >= $invite->max_uses;
          $active = !$invite->revoked_at && !$expired && !$exhausted;
        @endphp
        <tr>
          <td><strong>{{ $invite->role === 'agent' ? 'Agent / L'.$invite->agent_level : 'Player / Referral' }}</strong><small>Created {{ \Illuminate\Support\Carbon::parse($invite->created_at)->format('M j, Y') }}</small></td>
          <td>{{ $invite->creator_name }}<small>{{ $invite->creator_email }}</small></td>
          <td><b>{{ $invite->uses }} / {{ $invite->max_uses }}</b></td>
          <td>{{ \Illuminate\Support\Carbon::parse($invite->expires_at)->format('M j, Y g:i A') }}</td>
          <td>
            @if($active && isset($invitationLinks[$invite->id]))
              <div class="invite-copy"><input type="text" id="invite-{{ $invite->id }}" readonly value="{{ $invitationLinks[$invite->id] }}"><button type="button" class="button-outline" data-copy-target="invite-{{ $invite->id }}">Copy</button></div>
              <span class="state-tag approved">ACTIVE</span>
            @else
              <span class="state-tag {{ $invite->revoked_at ? 'rejected' : 'pending' }}">{{ $invite->revoked_at ? 'REVOKED' : ($expired ? 'EXPIRED' : ($exhausted ? 'LIMIT REACHED' : 'UNAVAILABLE')) }}</span>
            @endif
          </td>
          <td>
            @if(!$invite->revoked_at)
              <details class="invite-edit"><summary>Edit limit / expiry</summary>
                <form method="post" action="/dashboard/invitations/{{ $invite->id }}/update" class="mini-form">
                  @csrf
                  <label>Maximum uses<input type="number" name="max_uses" min="{{ max(1, $invite->uses) }}" max="1000" value="{{ $invite->max_uses }}" required></label>
                  <label>Expiry extension (days)<input type="number" name="expires_days" min="1" max="30" value="7" required></label>
                  <button type="submit" class="button-primary">Save</button>
                </form>
              </details>
              <form class="compact-form" method="post" action="/dashboard/invitations/{{ $invite->id }}/revoke" data-confirm="Revoke this invitation?">
                @csrf
                <button class="reject-button" type="submit">Revoke</button>
              </form>
            @else
              <span class="muted">Revoked</span>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty-table">No invitation links yet.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  {{ $invitations->links() }}
</section>
