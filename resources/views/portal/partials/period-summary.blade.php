<div class="stat-grid stat-grid-report" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:12px">
  <div class="stat"><span>{{ $summaryLabel }} - Total / All Time</span><strong>&#8369;{{ number_format(($summaryAmounts['total'] ?? 0)/100,2) }}</strong></div>
  <div class="stat"><span>{{ $summaryLabel }} - Today</span><strong>&#8369;{{ number_format(($summaryAmounts['today'] ?? 0)/100,2) }}</strong></div>
</div>
<p class="small-help">Asia/Manila. These two figures ignore the selected date range; other report filters still apply.</p>
