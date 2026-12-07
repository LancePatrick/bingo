<div class="stats-strip"><div><span>Commission paid</span><strong>₱{{ number_format($paidTotal/100,2) }}</strong></div><div><span>Matching settlements</span><strong>{{ number_format($entryCount) }}</strong></div><div><span>Distribution method</span><strong>Parent pool cascade</strong></div></div>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">AGENT EARNINGS</span><h2>Commission report and payout ledger</h2></div><a class="button-outline" href="{{ route('portal.section','commissions') }}">Edit rates</a></div>
  <p class="panel-description">Rates are snapshotted at card purchase and applied to the parent-pool cascade. Your commission report shows your own earned commissions; administrators can see all agents.</p>
  @include('portal.partials.report-filters',['search'=>true,'levelFilter'=>true,'roundFilter'=>true,'exportType'=>'commissions'])
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>Recipient agent</th><th>Level</th><th>Rate basis</th><th>Commission earned</th><th>Paid at</th></tr></thead><tbody>
  @forelse($items as $row)<tr><td>#{{ $row->round_id }}</td><td><b>{{ $row->agent_name }}</b><small>{{ $row->agent_email }}</small></td><td>L{{ $row->level }}</td><td>{{ $row->basis_stake_cents === null ? 'Legacy entry' : '₱'.number_format($row->basis_stake_cents/100,2) }}<small>{{ $row->basis_cards ? $row->basis_cards.' cards in commission group' : 'Snapshot-based' }}</small></td><td class="plus-money">₱{{ number_format($row->amount_cents/100,2) }}</td><td>{{ $row->created_at }}</td></tr>
  @empty
<tr><td colspan="6" class="empty-table">No commission entries match this period.</td></tr>@endforelse
  </tbody></table></div>{{ $items->links() }}
</section>
