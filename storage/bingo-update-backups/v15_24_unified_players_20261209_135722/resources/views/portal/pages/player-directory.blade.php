@php
    $agentPlayers = $section === 'agent-players';
    $currentPage = route('portal.section', $section);
@endphp
<section class="panel-white player-directory">
  <div class="panel-title"><div><span class="portal-eyebrow">PLAYER DIRECTORY</span>
      <h2>{{ $agentPlayers ? 'Players registered through agents' : 'Direct players · no agent' }}</h2></div>
    <div class="panel-actions"><a href="{{ route('portal.section', 'direct-players') }}" class="button-outline">Direct Players</a>
      <a href="{{ route('portal.section', 'agent-players') }}" class="button-outline">Agent Players</a></div>
  </div>
  <p class="panel-description">{{ $agentPlayers ? 'Each player shows their immediate agent and complete available upline (L1–L3). The displayed hierarchy is read-only.' : 'Only accounts without a referring agent appear here. Company credits must be recorded through the manual loading workflow.' }}</p>
  <form method="get" action="{{ $currentPage }}" class="filter-bar" role="search">
    <label class="filter-label">Name or email <input name="q" value="{{ request('q') }}" placeholder="Type any part of a name or email" maxlength="80"></label>
    @if($agentPlayers)
      <label class="filter-label">Upline Agent ID <input name="agent" inputmode="numeric" pattern="[0-9]*" value="{{ request('agent') }}" placeholder="Any agent in chain"></label>
    @endif
    <button class="button-primary" type="submit">Search players</button><a href="{{ $currentPage }}" class="button-outline">Reset</a>
  </form>
  <div class="table-scroll"><table class="portal-table player-directory-table">
    <thead><tr><th>Player</th><th>Referring agent / upline</th><th>Wallet</th><th>Status</th><th>Manage</th></tr></thead><tbody>
    @forelse($members as $member)
      <tr>
        <td><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small><small>Player #{{ $member->id }}</small></td>
        <td>
          @if($agentPlayers)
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
        <td class="amount-cell">₱{{ number_format(((int)($member->balance_cents ?? 0))/100, 4) }}</td>
        <td><span class="state-tag {{ $member->is_active ? 'approved':'rejected' }}">{{ $member->is_active ? 'ACTIVE':'SUSPENDED' }}</span></td>
        <td><form method="post" action="/dashboard/users/{{ $member->id }}/status" data-confirm="Update account access?">@csrf
           <input type="hidden" name="is_active" value="{{ $member->is_active ? 0 : 1 }}">
           <button type="submit" class="{{ $member->is_active ? 'reject-button':'approve-button' }}">{{ $member->is_active ? 'Suspend':'Activate' }}</button>
           </form></td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty-table">No matching {{ $agentPlayers ? 'agent players':'direct players' }}.</td></tr>
    @endforelse
    </tbody></table></div>
  {{ $members->links() }}
</section>
