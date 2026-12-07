<div class="stats-strip"><div><span>Recorded commissions</span><strong>₱{{ number_format($commissionTotal/100,4) }}</strong></div><div><span>Commission pool from Bingo card stakes</span><strong>{{ number_format($commissionPoolBp/100,4) }}%</strong></div><div><span>Your limit for direct downlines</span><strong>{{ number_format($ownCommissionCapBp/100,4) }}%</strong></div></div>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">BINGO / CASCADING SHARE</span><h2>{{ $isAdmin?'Set Level 1 agent commission':'My direct downline commission' }}</h2></div></div>
<p class="panel-description">{{ $isAdmin?'The Company sets commission only for Level 1 agents.':'You can set rates only for agents who registered directly under you.' }} Each rate is a percentage of the parent allocation, NOT the total bet. Setting an agent slider to 0% turns their allocation off for future bets, including downstream allocations. Every purchased card locks the exact L1–L3 rates at purchase time; subsequent slider changes never rewrite historical bets or settled commissions.</p>
@if(!$ownCommissionEnabled)<div class="notice error">Your commission is set to 0%; your upline must assign a share before you can configure direct downlines. Downline changes are currently unavailable.</div>@endif
<div class="table-scroll"><table class="portal-table"><thead><tr><th>Direct agent</th><th>Level</th><th>Sponsor</th><th>Current</th><th>Commission percentage sliders</th></tr></thead><tbody>
@forelse($manageableAgents as $agent)
<tr><td><strong>{{ $agent->name }}</strong><small>{{ $agent->email }}</small></td><td>L{{ $agent->agent_level }}</td><td>{{ $agent->parent_name??'Company' }}</td><td><b>{{ number_format(($agent->rate_bp??0)/100,4) }}%</b><small>{{ $agent->enabled && ($agent->rate_bp??0)>0?'Allocated':'0% / Off' }}</small></td><td>
<form method="post" action="/commission/rate" class="commission-control-form commission-slider-form"
      data-pool-bp="{{ $commissionPoolBp }}" data-parent-bp="{{ $parentAllocationBasisPoints }}">
@csrf<input type="hidden" name="agent_id" value="{{ $agent->id }}">
@php
$initialRate = (int) ($agent->enabled ? ($agent->rate_bp ?? 0) : 0);
@endphp
<div class="commission-slider-head"><strong>Agent allocation</strong><output class="commission-rate-display">{{ number_format($initialRate/100,4) }}%</output></div>
<input class="commission-range" type="range" name="rate_percent" min="0" max="{{ number_format($ownCommissionCapBp/100,2,'.','') }}" step="0.01" value="{{ number_format($initialRate/100,2,'.','') }}" @disabled(!$ownCommissionEnabled) aria-label="Commission allocation for {{ $agent->name }}">
<div class="commission-range-scale"><span>0% (off)</span><span>Allowed maximum: {{ number_format($ownCommissionCapBp/100,4) }}%</span></div>
<div class="commission-slider-head"><strong>Max they may assign to their next level</strong><output class="commission-cap-display">{{ number_format(($agent->max_child_rate_bp??10000)/100,4) }}%</output></div>
<input class="commission-cap-range" type="range" name="max_child_percent" min="0" max="{{ number_format($ownCommissionCapBp/100,2,'.','') }}" step="0.01" value="{{ number_format(min(($agent->max_child_rate_bp??10000),$ownCommissionCapBp)/100,2,'.','') }}" @disabled(!$ownCommissionEnabled) aria-label="Maximum direct downline allocation for {{ $agent->name }}">
<div class="commission-rate-facts"><div>Effective share of gross card bets (estimate) <strong class="commission-effective">—</strong></div><div>Effective share of commission pool <strong class="commission-relative">—</strong></div></div>
<small>Effective allocation before amounts passed down to other agents. The settled report shows actual received amounts after downline splits and centavo rounding.</small>
<button type="submit" class="button-primary" @disabled(!$ownCommissionEnabled)>Save commission slider</button>
</form>
</td></tr>
@empty
<tr><td colspan="5" class="empty-table">No eligible direct agents. Share the registration link first.</td></tr>
@endforelse
</tbody></table></div>
<p class="small-help">The slider is the direct agent’s percentage of the amount allocated by their upline—not a fixed percent of all bets. <strong>Actual paid percentage</strong> can vary with the player’s chain and subsequent downline distributions; use Commission Reports for settled actuals. Example: ₱100 commission pool → L1 gets 50% (₱50). If L2 is set to 40%, L2 receives ₱20 and L1 retains ₱30. L2 can assign an authorized share of its pool to L3. Maximum fields constrain future settings, not existing stakes.</p>
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">FINANCIAL LEDGER</span><h2>{{ $isAdmin?'Level 1 commission ledger (company breakdown in Reports)':'My settled commissions' }}</h2></div><a class="button-outline" href="{{ route('portal.section','commission-reports') }}">Detailed reports</a></div>
<div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>Agent</th><th>Level</th><th>Received</th><th>Actual % of bet</th><th>Date and time</th></tr></thead><tbody>
@forelse($commissionHistory as $row)<tr><td>#{{ $row->round_id }}</td><td>{{ $row->agent_name }}</td><td>L{{ $row->level }}</td><td>₱{{ number_format($row->amount_cents/100,4) }}</td><td>{{ $row->basis_stake_cents>0 ? number_format(100*$row->amount_cents/$row->basis_stake_cents,4).'%' : '—' }}</td><td>{{ $row->created_at }}</td></tr>
@empty
<tr><td colspan="6" class="empty-table">No commission entries yet.</td></tr>
@endforelse
</tbody></table></div>{{ $commissionHistory->links() }}</section>
