<div class="portal-columns">
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">SECURE INVITATIONS</span><h2>Create registration link</h2></div><span class="tiny-tag">Expires automatically</span></div>
    <p class="panel-description">@if($isAdmin)<strong>Admin → Agent Level 1:</strong> Select Agent Account below, generate a URL, then send it to your new agent. The link opens the agent registration form with the role fixed to Agent Level 1.@else<strong>Agent referral links:</strong> Select Player Account for referred players. @if((int)$actor->agent_level < 3)You can also invite a Level {{ (int)$actor->agent_level + 1 }} downline agent.@elseAs a Level 3 agent, you may invite players only.@endif@endif</p>
    <form method="post" action="/dashboard/invitations" class="form-vertical">@csrf
      <label>Account type<select name="role" required>
          @if($isAdmin || (int)$actor->agent_level < 3)<option value="agent" @selected(old('role','agent') === 'agent')>Agent Account — Level {{ $isAdmin ? 1 : (int)$actor->agent_level+1 }}</option>@endif
          <option value="player" @selected(old('role') === 'player')>Player Account — Referral Registration</option>
      </select></label>
      <div class="form-two"><label>Maximum registrations<input name="max_uses" type="number" min="1" max="1000" value="{{ old('max_uses',1) }}" required></label><label>Valid for days<input name="expires_days" type="number" min="1" max="30" value="{{ old('expires_days',7) }}" required></label></div>
      <button class="button-primary" type="submit">Generate Secure Link →</button>
    </form>
    <p class="small-help">The role and sponsor are encoded server-side. A player cannot use an agent link after it expires, reaches its use limit, or is revoked.</p>
  </section>
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">HOW IT WORKS</span><h2>Invitations & referral hierarchy</h2></div></div>
    <div class="invite-steps"><div><span>01</span><strong>{{ $isAdmin ? 'Admin creates Agent L1 link' : 'Agent creates player or downline link' }}</strong><small>Choose account type, number of registrations and expiry</small></div><div><span>02</span><strong>Send to the recipient</strong><small>Copy the full URL and send it privately</small></div><div><span>03</span><strong>Recipient registers</strong><small>Name, email and password; no ability to change assigned role</small></div><div><span>04</span><strong>Manage or revoke</strong><small>Review use count, edit limits or disable the invitation</small></div></div>
    <div class="hierarchy-note"><b>Network rule</b><p>Admin → Level 1 Agent → Level 2 Agent → Level 3 Agent → Players. Every agent can invite players; Level 3 cannot create another agent level.</p></div>
  </section>
</div>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">LINK HISTORY</span><h2>Existing invitations</h2></div><span class="tiny-tag">{{ $invitations->total() }} links</span></div>
  <form class="filter-bar" method="get"><label class="filter-label">Type<select name="role"><option value="">All account types</option><option value="agent" @selected(request('role') === 'agent')>Agent</option><option value="player" @selected(request('role') === 'player')>Player</option></select></label><button class="button-outline">Filter</button></form>
  <div class="table-scroll"><table class="portal-table invite-table"><thead><tr><th>Registration type</th><th>Created by</th><th>Uses</th><th>Expiration</th><th>Link / Status</th><th>Manage</th></tr></thead><tbody>
    @forelse($invitations as $invite)
      @php $expired = now()->greaterThanOrEqualTo($invite->expires_at); $exhausted = $invite->uses >= $invite->max_uses; $active = !$invite->revoked_at && !$expired && !$exhausted; @endphp
      <tr><td><strong>{{ $invite->role === 'agent' ? 'Agent • Level '.$invite->agent_level : 'Player • Referral' }}</strong><small>Created {{ \Illuminate\Support\Carbon::parse($invite->created_at)->format('M j, Y') }}</small></td><td>{{ $invite->creator_name }}<small>{{ $invite->creator_email }}</small></td><td><b>{{ $invite->uses }} / {{ $invite->max_uses }}</b></td><td>{{ \Illuminate\Support\Carbon::parse($invite->expires_at)->format('M j, Y g:i A') }}</td><td>
        @if($active && isset($invitationLinks[$invite->id]))<div class="invite-copy"><input type="text" readonly id="invite-{{ $invite->id }}" value="{{ $invitationLinks[$invite->id] }}" aria-label="Registration link {{ $invite->id }}"><button type="button" class="button-outline" data-copy-target="invite-{{ $invite->id }}">Copy</button></div><span class="state-tag approved">ACTIVE</span>
        @else <span class="state-tag {{ $invite->revoked_at ? 'rejected' : 'pending' }}">{{ $invite->revoked_at ? 'REVOKED' : ($expired ? 'EXPIRED' : ($exhausted ? 'LIMIT REACHED' : 'UNAVAILABLE')) }}</span>@endif
      </td><td>
        @if(!$invite->revoked_at)
          <details class="invite-edit"><summary>Edit link</summary><form method="post" action="/dashboard/invitations/{{ $invite->id }}/update" class="mini-form">@csrf<label>Max uses<input type="number" name="max_uses" min="{{ max(1,$invite->uses) }}" max="1000" value="{{ $invite->max_uses }}" required></label><label>Extend expiry (days)<input type="number" name="expires_days" min="1" max="30" value="7" required></label><button class="button-primary">Save</button></form></details>
          <form method="post" action="/dashboard/invitations/{{ $invite->id }}/revoke" class="compact-form" data-confirm="Revoke this registration link? It will stop all new registrations.">@csrf<button class="reject-button">Revoke</button></form>
        @else <span class="muted">Locked</span> @endif
      </td></tr>
    @empty<tr><td colspan="6" class="empty-table">No invitations yet. Use the form above to generate the first registration link.</td></tr>@endforelse
  </tbody></table></div>{{ $invitations->links() }}
</section>
