@include('portal.partials.period-summary',['summaryLabel'=>'Company retained share','summaryAmounts'=>$companyPeriodSummary])
<div class="stats-strip">
  <div><span>Company retained share (before expenses)</span><strong>₱{{ number_format($companyStatement['company_share_cents']/100,4) }}</strong><small>Before operational expenses and taxes</small></div>
  <div><span>All agent commissions paid</span><strong>₱{{ number_format($companyStatement['agent_paid_cents']/100,4) }}</strong><small>Level 1 + Level 2 + Level 3</small></div>
  <div><span>Settled game rounds</span><strong>{{ number_format($companySettledRounds) }}</strong><small>Active rounds are excluded</small></div>
</div>
<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">COMPANY / ADMIN EARNINGS</span><h2>Company share — separate from agent commissions</h2></div><a class="button-outline" href="{{ route('portal.section','reports') }}">Full financial summary</a></div>
 <p class="panel-description">The administrator represents the Company: no admin wallet debit. Company game share is calculated from settled stakes, less main-pattern prize allocations (including carryovers), side payouts, agent commissions, rebates and funded bonus-reserve allocations. Bonus awards paid from the reserve are shown separately, not deducted twice. This is not net profit.</p>
 @include('portal.partials.report-filters',['roundFilter'=>true,'exportType'=>'company'])
 <div class="report-metrics">
  <div><span>Settled bets (cards + side)</span><strong>₱{{ number_format($companyStatement['stakes_cents']/100,4) }}</strong></div>
  <div><span>Pattern & side prizes paid</span><strong>₱{{ number_format(($companyStatement['pattern_paid_cents']+$companyStatement['side_paid_cents'])/100,4) }}</strong></div>
  <div><span>Pattern prize pool allocated</span><strong>₱{{ number_format($companyStatement['pattern_allocated_cents']/100,4) }}</strong><small>Includes prize reserve carried into future rounds; never booked as profit</small></div>
  <div><span>Bonus reserve allocated</span><strong>₱{{ number_format($companyStatement['reserve_allocated_cents']/100,4) }}</strong></div>
  <div><span>Reserve-funded bonus prizes paid</span><strong>₱{{ number_format($companyStatement['bonus_paid_cents']/100,4) }}</strong></div>
  <div><span>Pattern Bonus Drops paid</span><strong>₱{{ number_format($companyStatement['pattern_bonus_paid_cents']/100,4) }}</strong><small>Paid from previously allocated pattern reserves; not deducted twice</small></div>
  <div><span>Actual player cash payouts</span><strong>₱{{ number_format($companyStatement['total_player_cash_payouts_cents']/100,4) }}</strong><small>Fixed pattern prizes, side prizes, both bonus types and legacy rebates</small></div>
  <div><span>Legacy rebates</span><strong>₱{{ number_format($companyStatement['rebates_cents']/100,4) }}</strong></div>
  <div><span>Actual company share / settled stakes</span><strong>{{ number_format($companyStatement['actual_company_percent'],4) }}%</strong></div>
  <div><span>Company share before bonus reserve</span><strong>₱{{ number_format($companyStatement['gross_before_reserve_cents']/100,4) }}</strong><small>{{ number_format($companyStatement['gross_before_reserve_percent'],4) }}% of settled bets</small></div>
  <div><span>Card commission budget (configured)</span><strong>₱{{ number_format($companyStatement['commission_budget_cents']/100,4) }}</strong><small>{{ number_format($companyStatement['commission_budget_percent'],4) }}% of settled stakes</small></div>
  <div><span>Company-retained commission portion</span><strong>₱{{ number_format($companyStatement['company_retained_commission_pool_cents']/100,4) }}</strong><small>Includes direct players: no agent commission is paid</small></div>
  <div><span>Company share outside commission budget</span><strong>₱{{ number_format($companyStatement['company_non_commission_share_cents']/100,4) }}</strong><small>No double counting; combined equals company retained share</small></div>
  <div><span>Agent share of settled bets</span><strong>{{ number_format($companyStatement['agent_commission_percent'],4) }}%</strong><small>Actual paid, all levels</small></div>
  <div><span>Prize payout share</span><strong>{{ number_format($companyStatement['player_payout_percent'],4) }}%</strong><small>Pattern, side and legacy rebates</small></div>
  <div><span>Bonus reserve allocation share</span><strong>{{ number_format($companyStatement['reserve_allocation_percent'],4) }}%</strong></div>
  <div><span>Direct-player stakes (cards + side)</span><strong>₱{{ number_format($directPlayerStakes/100,4) }}</strong><small>No referring agent</small></div>
 </div>
 @if(!$companyStatement['company_reconciles'])
 <div class="notice error">Company allocation does not reconcile: stakes must equal prizes, agent commissions, bonus reserve and retained share. Investigate transaction records.</div>
 @else
 <div class="notice success">Allocation reconciles across recorded settled rounds; this is game contribution before operating expenses and taxes.</div>
 @endif
</section>
<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">V15 COMMISSION CHANNELS</span><h2>Admin direct vs agent-referred earnings</h2></div><span class="tiny-tag">Settled cards · Frozen referral snapshot</span></div>
 <p class="panel-description">Only v15 settled card bets are included here. Classification uses the referral/commission snapshot frozen at purchase—not today's player assignment. Direct Admin cards allocate 70% RTP, 20% company and 10% shared pool. Agent-referred cards allocate 70% RTP, 10% company, up to 10% agent commissions and 10% shared pool. Unassigned agent budget stays with the company and appears separately; these are allocations, not net operating profit.</p>
 <div class="report-metrics">
  <div><span>Admin direct player stakes</span><strong>₱{{ number_format($v15ChannelReport['direct_stakes_cents']/100,4) }}</strong><small>20% company allocation</small></div>
  <div><span>Company earnings from direct players</span><strong>₱{{ number_format($v15ChannelReport['direct_company_cents']/100,4) }}</strong></div>
  <div><span>Agent-referred player stakes</span><strong>₱{{ number_format($v15ChannelReport['referred_stakes_cents']/100,4) }}</strong><small>10% base company allocation</small></div>
  <div><span>Company earnings from agent players</span><strong>₱{{ number_format($v15ChannelReport['referred_company_cents']/100,4) }}</strong><small>Includes any undistributed agent budget / centavo adjustments</small></div>
  <div><span>Agent base company allocation</span><strong>₱{{ number_format($v15ChannelReport['referred_base_company_cents']/100,4) }}</strong></div>
  <div><span>Unused agent budget / rounding</span><strong>₱{{ number_format($v15ChannelReport['referred_unused_agent_budget_cents']/100,4) }}</strong></div>
  <div><span>Total company earnings — v15</span><strong>₱{{ number_format($v15ChannelReport['company_total_cents']/100,4) }}</strong><small>Direct + referred</small></div>
  <div><span>All agent commissions paid — v15</span><strong>₱{{ number_format($v15ChannelReport['agent_paid_cents']/100,4) }}</strong><small>Separate from company earnings</small></div>
 </div>
 @if(!$v15ChannelReport['reconciles'])
 <div class="notice error">V15 classification does not reconcile with recorded round stakes. Investigate historical purchase snapshots; figures have NOT been rewritten.</div>
 @else
 <div class="notice success">V15 direct + referred company earnings reconcile with recorded settled company allocation ({{ number_format($v15ChannelReport['v15_round_count']) }} rounds).</div>
 @endif
</section>
<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">COMMISSION DISTRIBUTION</span><h2>Agent commission breakdown by level</h2></div><span class="tiny-tag">L1 / L2 / L3</span></div>
 <div class="commission-breakdown">
 @foreach($commissionLevels as $level => $amount)
 <div><span>Level {{ $level }} paid</span><strong>₱{{ number_format($amount['paid']/100,4) }}</strong><small>{{ number_format($amount['entries']) }} allocations</small></div>
 @endforeach
 </div>
 <p class="small-help">Company share changes with actual settled stakes, prize payouts, commission and bonus-reserve allocations. Actual company % = retained company share / settled bets × 100. It is not a fixed rate, guaranteed profit or distributable cash.</p>
 <p class="small-help">Admin manages Level 1 agents. Deeper downline names are managed by their direct sponsors; their payout amounts are still included for company reconciliation. Agent commission is generated only from valid referred bets, so direct-player bets generate company turnover but no agent commission.</p>
 @if($reconciliationDifference !== 0)<div class="notice error">Commission ledger / round settlement difference: ₱{{ number_format($reconciliationDifference/100,4) }}. Investigate the source records before distributing further funds.</div>@else<div class="notice success">Commission payouts reconcile against settled round commission expense for the selected round/date period.</div>@endif
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">COMPANY SETTLEMENT LEDGER</span><h2>Settled round earnings</h2></div><a class="button-outline" href="{{ route('reports.export',array_merge(['type'=>'company'],request()->only('from','to','round'))) }}">Export company CSV</a></div>
 <div class="table-scroll"><table class="portal-table"><thead><tr><th>Round / Settlement time</th><th>Stakes</th><th>Pattern + side prizes</th><th>Agent commission</th><th>Bonus reserve</th><th>Company share</th><th>Effective share</th></tr></thead><tbody>
 @forelse($companyRoundRows as $round)
 @php
$fin = \App\Services\CompanyEarnings::round($round);
@endphp
 <tr><td><b>#{{ $round->id }}</b><small>{{ $round->settled_at }}</small></td><td>₱{{ number_format($fin['stakes_cents']/100,4) }}</td><td>₱{{ number_format(($fin['pattern_paid_cents']+$fin['side_paid_cents'])/100,4) }}</td><td>₱{{ number_format($fin['agent_paid_cents']/100,4) }}</td><td>₱{{ number_format($fin['reserve_allocated_cents']/100,4) }}</td><td class="plus-money">₱{{ number_format($fin['company_share_cents']/100,4) }}</td><td>{{ number_format($fin['actual_company_percent'],4) }}%</td></tr>
 @empty
<tr><td colspan="7" class="empty-table">No settled rounds in this date range.</td></tr>@endforelse
 </tbody></table></div>{{ $companyRoundRows->links() }}
</section>
