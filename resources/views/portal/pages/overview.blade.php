@include('portal.partials.period-summary',['summaryLabel'=>'Recorded bets','summaryAmounts'=>$betPeriodSummary])
@include('portal.partials.period-summary',['summaryLabel'=>'Recorded commissions','summaryAmounts'=>$commissionPeriodSummary])
<section class="panel-white">@include('portal.partials.report-filters')<p class="small-help">Dates use Asia/Manila. Current balances, active accounts and pending approval queues are live, not historical balances.</p></section>
@include('portal.partials.bet-source-totals')
<div class="stat-grid">
  <div class="stat"><span>Active players in network</span><strong>{{ number_format($stats['players']) }}</strong><small>Registered player accounts</small></div>
  <div class="stat"><span>Agent accounts</span><strong>{{ number_format($stats['agents']) }}</strong><small>Maximum 3 levels</small></div>
  @if($isAdmin)
  <div class="stat"><span>Settled rounds</span><strong>{{ number_format($stats['rounds']) }}</strong><small>{{ number_format($stats['cards']) }} cards sold</small></div>
  @else
  <div class="stat"><span>Agent wallet</span><strong>₱{{ number_format($ownWallet/100,4) }}</strong><small>Available for direct player loads</small></div>
  @endif
  <div class="stat"><span>{{ $isAdmin ? 'Commission distributed' : 'My earned commission' }}</span><strong>₱{{ number_format($stats['commission']/100,4) }}</strong><small>Recorded settlements</small></div>
</div>
@if($isAdmin)
@php($sharedPool=app(\App\Services\BingoV15\PoolDashboardService::class)->balance())
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">ADMIN ONLY · SINGLE SHARED POOL</span><h2>Current available prize pool</h2></div><a class="button-outline" href="{{ route('bingo.v15.settings') }}">Edit prizes &amp; settings</a> <a class="button-outline" href="{{ route('bingo.v15.pool.report') }}">Pool report</a></div>
<strong style="font-size:28px">{{ $sharedPool['connected'] ? '₱'.number_format($sharedPool['available_cents']/100,2) : 'Not yet initialized' }}</strong>
<p class="panel-description">{{ $sharedPool['connected'] ? 'Verified balance from the locked shared-pool ledger. Not visible to players or agents.' : 'The balance becomes available after migrations and the next new round. Legacy per-pattern reserves remain preserved for audit.' }}</p></section>
@endif
<div class="portal-columns">
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">QUICK ACTIONS</span><h2>Account registration links</h2></div><span class="tiny-tag">Permanent code</span></div>
    <p class="panel-description">{{ $isAdmin ? 'Use your permanent Level 1 agent registration link for any number of new agents.' : 'Share your permanent referral code with players. Eligible levels can also register the next agent level with the same code.' }}</p>
    <a class="button-primary" href="{{ route('portal.section','invitations') }}">View my referral link →</a>
    <div class="quick-links"><a href="{{ route('portal.section','agents') }}">Manage agents</a><a href="{{ route('portal.section','players') }}">View players</a><a href="{{ route('portal.section','commissions') }}">Commission rates</a></div>
  </section>
  @if($isAdmin)
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">OPERATIONS</span><h2>Recent Bingo rounds</h2></div><a href="{{ route('portal.section','rounds') }}" class="button-outline">View all</a></div>
    <div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>State</th><th>Pattern</th><th>Cards stake</th></tr></thead><tbody>
    @forelse($recentRounds as $round)<tr><td><strong>#{{ str_pad($round->id,4,'0',STR_PAD_LEFT) }}</strong></td><td><span class="state-tag {{ $round->state }}">{{ strtoupper($round->state) }}</span></td><td>{{ strtoupper($round->pattern) }}</td><td>₱{{ number_format($round->stake_cents/100,4) }}</td></tr>
    @empty
<tr><td colspan="4" class="empty-table">No Bingo rounds yet. The scheduler creates new rounds.</td></tr>@endforelse
    </tbody></table></div>
  </section>
  @else
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">AGENT NETWORK</span><h2>Referral & load operations</h2></div></div>
  <p class="panel-description">Manage directly referred players, review commission reports, and transfer funds to your players using your agent wallet.</p>
  <div class="quick-links"><a href="{{ route('portal.section','invitations') }}">My permanent referral code</a><a href="{{ route('portal.section','load-management') }}">Load Management</a><a href="{{ route('portal.section','agent-reports') }}">Agent reports</a></div>
  </section>
  @endif
</div>
<div class="portal-columns">
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">EARNINGS</span><h2>Latest commissions</h2></div><a href="{{ route('portal.section','commissions') }}" class="button-outline">Open commissions</a></div>
    <div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>Agent ID</th><th>Amount</th></tr></thead><tbody>@forelse($recentCommissions as $entry)<tr><td>#{{ $entry->round_id }}</td><td>{{ $entry->agent_id }}</td><td class="plus-money">₱{{ number_format($entry->amount_cents/100,4) }}</td></tr>@empty
<tr><td colspan="3" class="empty-table">No settled commissions yet.</td></tr>@endforelse
</tbody></table></div>
  </section>
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">ACCOUNT</span><h2>Wallet & cash requests</h2></div>@if($isAdmin)<a href="{{ route('portal.section','reports') }}" class="button-outline">Company financials</a>@else<a href="/wallet" class="button-outline">Open wallet</a>@endif</div>
    @if($isAdmin)<div class="balance-surface"><small>Company administrator</small><strong>Unlimited authorized loads</strong><small>Every issue of funds appears in the ledger and audit log, not as a debit from a wallet.</small></div>@else<div class="balance-surface"><small>Current wallet balance</small><strong>₱{{ number_format($ownWallet/100,4) }}</strong></div>@endif
    @if($isAdmin)<p class="panel-description"><b>{{ $stats['pending'] }}</b> pending cash-in or withdrawal requests.</p><a href="{{ route('portal.section','manual-loads') }}" class="button-primary">Review manual loads →</a>@else<p class="panel-description">Review your wallet transactions and request a manual cash-in or withdrawal.</p>@endif
  </section>
</div>
