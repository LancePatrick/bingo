<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">AGENT PERFORMANCE</span><h2>Network, volume, loads and commissions</h2></div><a class="button-outline" href="{{ route('portal.section','agents') }}">Manage accounts</a></div>
  <p class="panel-description">Direct-player card stakes, agent wallet loads and earned commissions are displayed separately. Company sees Level 1 summary only; each agent sees its own level and descendants. Team report totals include downlines without exposing another sponsor’s management controls.</p>
  @include('portal.partials.report-filters',['search'=>true])
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Agent</th><th>Level</th><th>Direct players</th><th>Team players</th><th>Direct card stakes</th><th>Team card stakes</th><th>Agent earnings</th><th>Player loads</th><th>Status</th></tr></thead><tbody>
  @forelse($agentRows as $row)<tr><td><b>{{ $row->name }}</b><small>{{ $row->email }}</small></td><td>L{{ $row->agent_level }}</td><td>{{ $row->direct_players }}</td><td>{{ $row->team_players }}</td><td>₱{{ number_format($row->direct_stake_cents/100,4) }}</td><td>₱{{ number_format($row->team_stake_cents/100,4) }}</td><td class="plus-money">₱{{ number_format($row->earned_cents/100,4) }}</td><td>₱{{ number_format($row->loaded_cents/100,4) }}</td><td><span class="state-tag {{ $row->is_active ? 'approved' : 'rejected' }}">{{ $row->is_active ? 'ACTIVE' : 'SUSPENDED' }}</span></td></tr>
  @empty
<tr><td colspan="9" class="empty-table">No agents match the search.</td></tr>@endforelse
  </tbody></table></div>{{ $agentRows->links() }}
</section>
