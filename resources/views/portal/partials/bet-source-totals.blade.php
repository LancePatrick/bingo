<div class="stat-grid stat-grid-report">
  <div class="stat"><span>Total bets from direct players</span><strong>&#8369;{{ number_format($betSourceTotals['direct']['stakes']/100, 2) }}</strong><small>{{ number_format($betSourceTotals['direct']['cards']) }} cards purchased</small></div>
  <div class="stat"><span>{{ $isAdmin ? 'Total bets from agent players' : 'Total bets from downline agent players' }}</span><strong>&#8369;{{ number_format($betSourceTotals['downline']['stakes']/100, 2) }}</strong><small>{{ number_format($betSourceTotals['downline']['cards']) }} cards purchased</small></div>
  <div class="stat"><span>Total bets (both sources)</span><strong>&#8369;{{ number_format(($betSourceTotals['direct']['stakes']+$betSourceTotals['downline']['stakes'])/100, 2) }}</strong><small>Gross recorded stakes, before refunds</small></div>
</div>
<p class="small-help">Source breakdown follows the selected dates and other report filters, before the bet-source selection. Player source uses the current assigned sponsor.</p>
