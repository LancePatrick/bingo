@php
    $source = $section === 'direct-players' ? 'direct' : ($section === 'agent-players' ? 'agent' : request('source', 'all'));
    if (!in_array($source, ['all', 'direct', 'agent'], true)) $source = 'all';
    $pageUrl = route('portal.section', 'players');
@endphp
<style>
  .bingo-directory-filter{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
  .bingo-directory-filter a{display:inline-flex;align-items:center;justify-content:center;text-decoration:none;padding:10px 14px;border:1px solid #d8e0ef;border-radius:10px;color:#314a70;background:#fff;font-weight:600;font-size:13px}
  .bingo-directory-filter a.is-selected{background:#2464d8;color:#fff;border-color:#2464d8}
  .bingo-directory-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-start}
  .bingo-directory-actions form{margin:0}
  .bingo-reset-details{position:relative;min-width:140px}
  .bingo-reset-details summary{display:inline-flex;cursor:pointer;align-items:center;justify-content:center;list-style:none;min-height:36px;white-space:nowrap}
  .bingo-reset-details summary::-webkit-details-marker{display:none}
  .bingo-reset-form{display:flex;flex-direction:column;gap:9px;padding:13px;margin-top:8px;background:#f8fbff;border:1px solid #d9e3f3;border-radius:12px;min-width:210px;max-width:290px}
  .bingo-reset-form label{display:flex;flex-direction:column;gap:4px;font-weight:600;font-size:12px;color:#374966}
  .bingo-reset-form input{display:block;width:100%;min-width:0;box-sizing:border-box;padding:8px 10px;border:1px solid #c9d5e6;border-radius:8px;background:#fff;color:#12223d}
  .bingo-reset-form button{min-height:38px;cursor:pointer}
  .bingo-reset-note{font-size:11px;line-height:1.45;color:#64748b}
  .bingo-source-label{display:inline-block;margin-bottom:5px}
  .bingo-dir-filter-bar{display:flex;flex-wrap:wrap;align-items:end;gap:12px}
  .bingo-dir-filter-bar .filter-label{display:flex;flex-direction:column;gap:5px;min-width:190px}
  @media(max-width:640px){.bingo-dir-filter-bar .filter-label{width:100%;min-width:0}.bingo-dir-filter-bar input{width:100%;box-sizing:border-box}}
</style>
<section class="panel-white player-directory">
  <div class="panel-title">
    <div><span class="portal-eyebrow">PLAYER DIRECTORY</span><h2>All players</h2></div>
    <div class="bingo-directory-filter" aria-label="Filter players by registration source">
      <a class="{{ $source === 'all' ? 'is-selected' : '' }}" href="{{ $pageUrl }}">All players</a>
      <a class="{{ $source === 'direct' ? 'is-selected' : '' }}" href="{{ $pageUrl }}?source=direct">Direct</a>
      <a class="{{ $source === 'agent' ? 'is-selected' : '' }}" href="{{ $pageUrl }}?source=agent">Agent-referred</a>
    </div>
  </div>
  <p class="panel-description">Direct and agent-referred players appear in one directory. You can search, view the referral chain, manage access, or set a temporary password. Wallets and commissions are not modified.</p>
  <form method="get" action="{{ $pageUrl }}" class="filter-bar bingo-dir-filter-bar" role="search">@include('portal.partials.date-range')
    <input type="hidden" name="source" value="{{ $source }}">
    <label class="filter-label">Name or email <input name="q" value="{{ request('q') }}" placeholder="Search players" maxlength="80"></label>
    <label class="filter-label">Upline Agent ID (optional) <input name="agent" inputmode="numeric" pattern="[0-9]*" value="{{ request('agent') }}" placeholder="Any agent in chain"></label>
    <button class="button-primary" type="submit">Search</button>
    <a href="{{ $pageUrl }}" class="button-outline">Reset</a>
  </form>
  <div class="table-scroll"><table class="portal-table player-directory-table">
    <thead><tr><th>Player</th><th>Registration / agent chain</th><th>Wallet</th><th>Status</th><th>Manage</th></tr></thead>
    <tbody>
    @forelse($members as $member)
      <tr>
        <td><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small><small>Player #{{ $member->id }}</small></td>
        <td>
          @if($member->parent_agent_id)
            <span class="bingo-source-label state-tag">AGENT-REFERRED</span>
            @php
              $chain = collect([
                ['name' => $member->ancestor_name, 'level' => $member->ancestor_level],
                ['name' => $member->grandparent_name, 'level' => $member->grandparent_level],
                ['name' => $member->parent_name, 'level' => $member->parent_level],
              ])->filter(fn($agent) => filled($agent['name']))->values();
            @endphp
            <div class="upline-chain">
              @foreach($chain as $index => $agent)
                @if($index > 0)<span class="upline-arrow" aria-hidden="true">›</span>@endif
                <span class="upline-chip">L{{ $agent['level'] }} · {{ $agent['name'] }}</span>
              @endforeach
            </div>
            <small>Direct agent: {{ $member->parent_name ?? 'Not assigned' }} (ID {{ $member->parent_agent_id }})</small>
          @else
            <span class="state-tag approved">DIRECT</span><small>No referring agent</small>
          @endif
        </td>
        <td class="amount-cell">₱{{ number_format(((int)($member->balance_cents ?? 0)) / 100, 4) }}</td>
        <td><span class="state-tag {{ $member->is_active ? 'approved' : 'rejected' }}">{{ $member->is_active ? 'ACTIVE' : 'SUSPENDED' }}</span></td>
        <td>
          <div class="bingo-directory-actions">
            <form method="post" action="/dashboard/users/{{ $member->id }}/status" data-confirm="Update account access?">@csrf
              <input type="hidden" name="is_active" value="{{ $member->is_active ? 0 : 1 }}">
              <button type="submit" class="{{ $member->is_active ? 'reject-button' : 'approve-button' }}">{{ $member->is_active ? 'Suspend' : 'Activate' }}</button>
            </form>
            <details class="bingo-reset-details">
              <summary class="button-outline">Change password</summary>
              <form method="post" action="{{ route('admin.players.password', $member->id) }}" class="bingo-reset-form" autocomplete="off">
                @csrf
                <strong>Player #{{ $member->id }}</strong>
                <label>New temporary password
                  <input type="password" name="new_password" minlength="12" maxlength="255" autocomplete="new-password" required>
                </label>
                <label>Confirm new password
                  <input type="password" name="new_password_confirmation" minlength="12" maxlength="255" autocomplete="new-password" required>
                </label>
                <label>Your Admin password
                  <input type="password" name="admin_current_password" autocomplete="current-password" required>
                </label>
                <span class="bingo-reset-note">The player must set their own password after signing in. Share the temporary one privately.</span>
                <button type="submit" class="button-primary">Save new password</button>
              </form>
            </details>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty-table">No matching players.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $members->links() }}
</section>
