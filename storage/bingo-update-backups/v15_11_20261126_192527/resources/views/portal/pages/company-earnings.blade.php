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
