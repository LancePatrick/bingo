@include('portal.partials.period-summary',['summaryLabel'=>'Recorded commissions','summaryAmounts'=>$commissionPeriodSummary])
@if($isCompanyReport)
<div class="commission-breakdown">
 @foreach($commissionLevels as $level => $amount)
 <div><span>Level {{ $level }} commissions</span><strong>₱{{ number_format($amount['paid']/100,4) }}</strong><small>{{ number_format($amount['entries']) }} settled allocations</small></div>
 @endforeach
</div>
@endif
@if($isCompanyReport)
<div class="stats-strip">
 <div><span>Agent payout entries (matching search)</span><strong>₱{{ number_format($paidTotal/100,4) }}</strong></div>
 <div><span>Matching agent settlements</span><strong>{{ number_format($entryCount) }}</strong></div>
 <div><span>Calculation</span><strong>Gross-bet commission split</strong></div>
</div>
@else
<div class="stats-strip commission-source-stats">
 <div><span>From direct players</span><strong>₱{{ number_format(($commissionSourceTotals['direct'] ?? 0)/100,4) }}</strong></div>
 <div><span>From downline agents' players</span><strong>₱{{ number_format(($commissionSourceTotals['downline'] ?? 0)/100,4) }}</strong></div>
 <div><span>Total commission</span><strong>₱{{ number_format($paidTotal/100,4) }}</strong></div>
 <div><span>Settlements</span><strong>{{ number_format($entryCount) }}</strong></div>
</div>
@if(($commissionSourceTotals['legacy'] ?? 0) !== 0)
<p class="commission-source-note">Legacy/unattributed commissions: <strong>₱{{ number_format($commissionSourceTotals['legacy']/100,4) }}</strong>. Included in Total, not guessed from today's agent hierarchy.</p>
@endif
@endif
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">AGENT COMMISSIONS</span><h2>{{ $isCompanyReport ? 'Level 1–3 commission payout ledger' : 'My earned commission and actual percentage' }}</h2></div><a class="button-outline" href="{{ route('portal.section','commissions') }}">Commission sliders</a></div>
 <p class="panel-description">Agent commission amounts are paid and recorded at settlement. Actual percentage = received commission ÷ valid card stakes covered by that allocation. Already purchased cards use their original commission-rate snapshot.</p>
 @include('portal.partials.report-filters',['search'=>true,'levelFilter'=>true,'roundFilter'=>true,'sourceFilter'=>!$isCompanyReport,'exportType'=>'commissions'])
 <p class="commission-source-note">Direct = your own referred player's bet. Downline = your earned override from a player referred by an agent below you. These are classifications of the <strong>same credited commissions</strong>, not additional credits.</p>
 <div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>Recipient</th>@unless($isCompanyReport)<th>Source</th><th>Player</th><th>Origin agent</th>@endunless<th>Level</th><th>Valid card stakes</th><th>Received</th><th>Applied % (snapshot)</th><th>Paid % (rounded)</th><th>Settlement time</th></tr></thead><tbody>
 @forelse($items as $row)
 <tr><td>#{{ $row->round_id }}</td><td><b>{{ $row->agent_name }}</b><small>{{ $row->agent_email }}</small></td>
 @unless($isCompanyReport)
 <td><span class="commission-source-tag">{{ match($row->commission_source ?? 'legacy') { 'direct' => 'Direct player', 'downline' => 'Downline agent', default => 'Legacy / unknown' } }}</span></td>
 <td><b>{{ $row->source_player_name ?: 'Not recorded' }}</b><small>{{ $row->source_player_email ?: '' }}</small></td>
 <td>{{ ($row->commission_source ?? '') === 'downline' ? ($row->originating_agent_name ?? 'Downline agent') : '—' }}</td>
 @endunless
 <td>L{{ $row->level }}</td><td>{{ $row->basis_stake_cents === null ? 'Legacy entry' : '₱'.number_format($row->basis_stake_cents/100,4) }}<small>{{ $row->basis_cards ? $row->basis_cards.' cards' : '' }}</small></td><td class="plus-money">₱{{ number_format($row->amount_cents/100,4) }}</td><td><b>{{ $row->effective_rate_units !== null ? number_format($row->effective_rate_units/10000,4).'%' : 'Legacy' }}</b></td><td><b>{{ $row->basis_stake_cents > 0 ? number_format(100*$row->amount_cents/$row->basis_stake_cents,4).'%' : '—' }}</b></td><td>{{ $row->created_at }}</td></tr>
 @empty
<tr><td colspan="{{ $isCompanyReport ? 8 : 11 }}" class="empty-table">No commission payouts match these filters. Direct bets without a sponsoring agent will not generate agent commissions.</td></tr>@endforelse
 </tbody></table></div>{{ $items->links() }}
</section>
