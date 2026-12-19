<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">{{ !empty($embedded) ? 'RECENT AGENT LOADS' : 'ALL AGENT TRANSFERS' }}</span><h2>Agent-to-agent and agent-to-player transfer history</h2></div><a class="button-outline" href="{{ route('reports.export',array_merge(['type'=>'transfers'],array_merge(request()->only('from','to','q','kind'), ['from'=>$filters['from'] ?? request('from',''), 'to'=>$filters['to'] ?? request('to','')]))) }}">↓ Export CSV</a></div>
  @include('portal.partials.report-filters',['search'=>true,'kindChoices'=>['player'=>'Player load','agent'=>'Agent load']])
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Agent</th><th>Recipient / type</th><th>Amount loaded</th><th>Reference</th><th>Note</th><th>Date / Time</th></tr></thead><tbody>
  @forelse($items as $row)<tr><td><b>{{ $row->agent_name }}</b><small>{{ $row->agent_email }}</small></td><td><span class="role-tag">{{ strtoupper($row->recipient_role) }}</span> <b>{{ $row->player_name }}</b><small>{{ $row->player_email }}</small></td><td class="plus-money">₱{{ number_format($row->amount_cents/100,4) }}</td><td><small>{{ $row->reference }}</small></td><td>{{ $row->note ?: '—' }}</td><td>{{ $row->created_at }}</td></tr>
  @empty
<tr><td colspan="6" class="empty-table">No transfers for the selected period.</td></tr>@endforelse
  </tbody></table></div>{{ $items->links() }}
</section>
