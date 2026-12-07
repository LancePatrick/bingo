<div class="stats-strip"><div><span>Agent commissions recorded</span><strong>₱{{ number_format($commissionTotal/100,4) }}</strong></div><div><span>Commission budget (% of valid card stakes)</span><strong>{{ number_format($commissionPoolBp/100,4) }}%</strong></div><div><span>Maximum next-level share</span><strong>{{ number_format($ownCommissionCapUnits/10000,4) }}%</strong></div></div>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">FOUR-DECIMAL COMMISSION SETTINGS</span><h2>{{ $isAdmin?'Admin → Level 1 agents only':((int)$actor->agent_level===1?'Level 1 → My Level 2 agents':((int)$actor->agent_level===2?'Level 2 → My Level 3 agents':'No downline rate controls')) }}</h2></div></div>
<p class="panel-description">These rates are percentages of the <strong>valid card stake</strong>, not percentages of the parent pool. Company maximum: {{ number_format($commissionPoolBp/100,4) }}% of gross bets. Each child rate must leave at least {{ number_format($minimumParentMarginUnits/10000,4) }} percentage point(s) to its parent. Rates are frozen per purchased card; updates affect future cards only. Actual paid percentages are shown in commission reports.</p>
@if(!$ownCommissionEnabled)<div class="notice error">Your own commission is currently 0%. Your parent must allocate a positive share before you can update direct downlines.</div>@endif
<div class="table-scroll"><table class="portal-table"><thead><tr><th>Direct agent</th><th>Level</th><th>Upline</th><th>Assigned rate</th><th>Rate controls · four decimal places</th></tr></thead><tbody>
@forelse($manageableAgents as $agent)
@php
$rateUnits = $agent->enabled ? (int)($agent->rate_units ?? ($agent->rate_bp*100)) : 0;
$savedCapUnits = (int)($agent->max_child_rate_units ?? (($agent->max_child_rate_bp ?? 0)*100));
$maxGrantUnits = max(0,min($ownCommissionCapUnits,$rateUnits-$minimumParentMarginUnits));
$capUnits = min(max(0,$savedCapUnits),$maxGrantUnits);
@endphp
<tr><td><strong>{{ $agent->name }}</strong><small>{{ $agent->email }}</small></td><td><span class="role-tag">L{{ $agent->agent_level }}</span></td><td>{{ $agent->parent_name ?? 'Company' }}</td><td><b>{{ number_format($rateUnits/10000,4) }}%</b><small>Saved · applies to future bets</small></td><td>
<form method="post" action="/commission/rate" class="commission-control-form commission-slider-form" data-pool-bp="{{ $commissionPoolBp }}" data-margin-units="{{ $minimumParentMarginUnits }}">
@csrf<input type="hidden" name="agent_id" value="{{ $agent->id }}">
<div class="commission-slider-head"><strong>Assigned % of valid player bets</strong><output class="commission-rate-display">{{ number_format($rateUnits/10000,4) }}%</output></div>
<div class="commission-number-line"><input class="commission-range" type="range" min="0" max="{{ number_format($ownCommissionCapUnits/10000,4,'.','') }}" step="0.01" value="{{ number_format($rateUnits/10000,2,'.','') }}" @disabled(!$ownCommissionEnabled) aria-label="Rate slider for {{ $agent->name }}"><input class="commission-precise" type="number" name="rate_percent" min="0" max="{{ number_format($ownCommissionCapUnits/10000,4,'.','') }}" step="0.0001" required value="{{ number_format($rateUnits/10000,4,'.','') }}" @disabled(!$ownCommissionEnabled) aria-label="Exact rate for {{ $agent->name }}"></div>
<div class="commission-range-scale"><span>0.0000%</span><span>Max: {{ number_format($ownCommissionCapUnits/10000,4) }}%</span></div>
@if((int)$agent->agent_level < 3)
<div class="commission-slider-head"><strong>Maximum gross-bet % for the next agent level</strong><output class="commission-cap-display">{{ number_format($capUnits/10000,4) }}%</output></div>
<div class="commission-number-line"><input class="commission-cap-range" type="range" min="0" max="{{ number_format($maxGrantUnits/10000,4,'.','') }}" step="0.01" value="{{ number_format($capUnits/10000,2,'.','') }}" @disabled(!$ownCommissionEnabled) aria-label="Child share cap for {{ $agent->name }}"><input class="commission-cap-precise" type="number" name="max_child_percent" min="0" max="{{ number_format($maxGrantUnits/10000,4,'.','') }}" step="0.0001" value="{{ number_format($capUnits/10000,4,'.','') }}" required @disabled(!$ownCommissionEnabled) aria-label="Exact child share cap for {{ $agent->name }}"></div>
@else<input type="hidden" name="max_child_percent" value="0.0000"><p class="small-help">Level 3 agents cannot assign commission to another level.</p>@endif
<div class="commission-rate-facts"><div>Assigned portion of agent commission budget <strong class="commission-relative">—</strong></div><div>Assigned rate on valid gross bets <strong class="commission-effective">—</strong></div></div>
<small>Assigned rates are ceilings before downline deductions, not guaranteed take-home. The actual retained commission is reported after settlement.</small>
<button type="submit" class="button-primary" @disabled(!$ownCommissionEnabled)>Save fixed rate for future bets</button>
</form></td></tr>
@empty<tr><td colspan="5" class="empty-table">No direct agents are eligible for rate settings at this level.</td></tr>@endforelse
</tbody></table></div>
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">SETTLED COMMISSIONS</span><h2>{{ $isAdmin?'Level 1 settlements · all levels in Reports':'My actual received commission' }}</h2></div><a class="button-outline" href="{{ route('portal.section','commission-reports') }}">Full L1–L3 reports</a></div>
<div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>Agent</th><th>Level</th><th>Received</th><th>Actual % of stake</th><th>Date / time</th></tr></thead><tbody>
@forelse($commissionHistory as $row)<tr><td>#{{ $row->round_id }}</td><td>{{ $row->agent_name }}</td><td>L{{ $row->level }}</td><td>₱{{ number_format($row->amount_cents/100,4) }}</td><td>{{ $row->basis_stake_cents>0 ? number_format(100*$row->amount_cents/$row->basis_stake_cents,4).'%' : '—' }}</td><td>{{ $row->created_at }}</td></tr>
@empty<tr><td colspan="6" class="empty-table">No commission entries yet.</td></tr>@endforelse
</tbody></table></div>{{ $commissionHistory->links() }}</section>
