<div class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">AGENT NETWORK</span><h2>{{ $isAdmin ? 'Level 1 agents only' : 'My direct downline agents' }}</h2></div><div class="panel-actions"><a href="{{ route('portal.section','invitations') }}" class="button-primary">Referral links</a>@if($isAdmin)<a href="{{ route('portal.section','manual-loads') }}" class="button-outline">Load agent wallet</a>@endif</div></div>
  <p class="panel-description">Only direct child agents are shown to each sponsor; Company manages Level 1 agents only. Each agent keeps one permanent referral code. Company can register unlimited Level 1 agents. Agent Level 1 can register Level 2, Level 2 can register Level 3, and Level 3 can register players only.</p>
  <form class="filter-bar" method="get">@include('portal.partials.date-range')<label class="filter-label">Search <input name="q" placeholder="Name or email" value="{{ request('q') }}"></label><label class="filter-label">Level <select name="level"><option value="">All levels</option>@foreach([1,2,3] as $level)<option value="{{ $level }}" @selected(request('level') == (string)$level)>Level {{ $level }}</option>@endforeach</select></label><button class="button-outline">Search</button><a class="subtle-link" href="{{ route('portal.section','agents') }}">Clear</a></form>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Agent</th><th>Level</th><th>Invited by</th><th>Referral code</th><th>Wallet</th><th>Rate</th><th>Status</th>@if($isAdmin)<th>Action</th>@endif</tr></thead><tbody>
  @forelse($members as $member)<tr><td><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small></td><td><span class="role-tag">LEVEL {{ $member->agent_level }}</span></td><td>{{ $member->parent_name ?? 'Administrator' }}<small>{{ $member->parent_email ?? 'Direct' }}</small></td><td>
    @if($member->referral_code)
      <input id="member-ref-{{ $member->id }}" type="text" readonly value="{{ $member->referral_code }}" class="compact-referral-code" aria-label="Referral code for {{ $member->name }}">
      <button class="button-outline" type="button" data-copy-target="member-ref-{{ $member->id }}">Copy</button>
    @else
      <span class="muted">Not assigned</span>
    @endif
  </td><td>₱{{ number_format(($member->balance_cents ?? 0)/100,4) }}</td><td>{{ number_format(($rates[$member->id] ?? 0)/10000,4) }}%</td><td><span class="state-tag {{ $member->is_active ? 'approved' : 'rejected' }}">{{ $member->is_active ? 'ACTIVE' : 'SUSPENDED' }}</span></td>
  @if($isAdmin)<td><form method="post" action="/dashboard/users/{{ $member->id }}/status" class="status-form">@csrf<input type="hidden" name="is_active" value="{{ $member->is_active ? 0 : 1 }}"><button class="{{ $member->is_active ? 'reject-button' : 'approve-button' }}" type="submit">{{ $member->is_active ? 'Suspend' : 'Activate' }}</button></form></td>@endif</tr>
  @empty
<tr><td colspan="{{ $isAdmin ? 8 : 7 }}" class="empty-table">No agents found. Share your permanent registration link to invite the first agent.</td></tr>@endforelse
  </tbody></table></div>{{ $members->links() }}
</div>
<div class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">EDITABLE RATES</span><h2>Commission management</h2></div></div><p class="panel-description">Set each agent's share of the parent commission pool on the dedicated <a href="{{ route('portal.section','commissions') }}"><b>Commissions page</b></a>. A change applies only to future card purchases.</p></div>
