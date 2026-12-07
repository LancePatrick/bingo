<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bingo Pool Report — Admin</title>
<style>
:root{font-family:Inter,ui-sans-serif,system-ui,Arial;color:#17314c;background:#f4f8fb}*{box-sizing:border-box}body{margin:0}.wrap{max-width:1200px;margin:auto;padding:28px 18px 60px}a{color:#1767a8;text-decoration:none}h1{margin:8px 0 12px;font-size:26px}.muted{color:#647a8d;font-size:13px;line-height:1.5}.panel{background:white;border:1px solid #dae6ee;border-radius:15px;padding:20px;margin:14px 0}.hero{background:linear-gradient(125deg,#eaf8ff,#edf9f2);border-color:#bbdcd2}.amount{font-size:36px;font-weight:850;margin:8px 0}.stack{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}.line{display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid #e9edf1;padding:11px 0}.line b{white-space:nowrap}.warn{padding:12px;background:#fff1dd;border:1px solid #efca7b;border-radius:10px}.good{color:#1a704c}.bad{color:#a34131}.scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:13px}th,td{padding:10px;border-bottom:1px solid #e5eaf0;text-align:right;white-space:nowrap}th:first-child,td:first-child{text-align:left}th{color:#5e7588}
</style></head><body><div class="wrap">
<div><a href="{{ route('bingo.v15.settings') }}">Game &amp; Prize Settings</a> · <a href="{{ url('/dashboard') }}">Dashboard</a></div>
<h1>Pool Accounting Report</h1><p class="muted">Admin only · Single shared pool · Historical settled-round ledger (read-only)</p>
@if(!$report['connected'])
 <section class="panel warn">Shared pool is not yet initialized. This report will become available after the V15 migration and initialization. No changes were made to the database.</section>
@else
 <section class="panel hero"><div class="muted">TOTAL POOL · CURRENT AVAILABLE BALANCE</div><div class="amount">₱{{ number_format($report['balance_cents']/100,2) }}</div>
 <div class="muted">This is the ONE spendable pool balance, including imported historic reserves. Figures below explain its sources and deductions; they are not additional pools.</div></section>
 <section class="panel"><h2>Where the pool balance came from</h2>
 <div class="line"><span>Historic balances carried forward on first V15 round</span><b>₱{{ number_format($report['imported_cents']/100,2) }}</b></div>
 <div class="line"><span>RTP portion transferred into pool (outside reserved Star Bonus budget)</span><b>+ ₱{{ number_format($report['rtp_non_star_to_pool_cents']/100,2) }}</b></div>
 <div class="line"><span>Unused Star Bonus budget transferred into the same pool</span><b>+ ₱{{ number_format($report['unspent_star_to_pool_cents']/100,2) }}</b></div>
 <div class="line"><span>Base pool contribution (configured default 10% of bets)</span><b>+ ₱{{ number_format($report['base_pool_cents']/100,2) }}</b></div>
 <div class="line"><span>Pattern prizes actually deducted from pool</span><b>− ₱{{ number_format($report['pattern_paid_cents']/100,2) }}</b></div>
 <div class="line"><strong>Ledger total pool</strong><b>₱{{ number_format($report['balance_cents']/100,2) }}</b></div>
 </section>
 <section class="panel"><h2>RTP and Star Bonus explanation</h2>
 <div class="line"><span>Gross RTP allocation from bets (default 70%, includes the Star Bonus budget)</span><b>₱{{ number_format($report['rtp_budget_cents']/100,2) }}</b></div>
 <div class="line"><span>Star Bonus actually paid directly to cards from RTP</span><b>₱{{ number_format($report['star_paid_cents']/100,2) }}</b></div>
 <div class="line"><span>Total NET additions to shared pool (RTP remainder + base contribution)</span><b>₱{{ number_format($report['added_cents']/100,2) }}</b></div>
 <p class="muted">Star Bonus payouts are deducted from the RTP budget before pool funding. They are not deducted a second time from the existing pool. The unused Star Bonus budget is already part of the 70% RTP allocation; it must not be added twice.</p>
 <p class="muted">{{ number_format($report['rounds']) }} settled V15 pool movements · Ledger check:
 @if($report['integrity_ok'])<strong class="good">MATCHED</strong>@else<strong class="bad">REVIEW REQUIRED</strong>@endif
 @if($report['unverified_rounds']>0) · {{ number_format($report['unverified_rounds']) }} rows missing/mismatching round accounting snapshots @endif</p></section>
 <section class="panel"><h2>Last 100 pool ledger movements</h2><p class="muted">Amounts are from recorded settled rounds. No virtual/placeholder names are included in this financial report.</p>
 <div class="scroll"><table><thead><tr><th>Round</th><th>RTP → pool</th><th>Unused Star → pool</th><th>Base → pool</th><th>Total added</th><th>Star paid from RTP</th><th>Pattern payouts</th><th>Balance after</th></tr></thead><tbody>
 @forelse($report['rows'] as $row)<tr><td>#{{ $row->round_id }}<div class="muted">{{ $row->created_at }}</div></td>
 <td>{{ $row->breakdown ? '₱'.number_format($row->breakdown['rtp_non_star_to_pool_cents']/100,2) : '—' }}</td>
 <td>{{ $row->breakdown ? '₱'.number_format($row->breakdown['unspent_star_to_pool_cents']/100,2) : '—' }}</td>
 <td>{{ $row->breakdown ? '₱'.number_format($row->breakdown['base_pool_cents']/100,2) : '—' }}</td>
 <td>₱{{ number_format($row->contribution_cents/100,2) }}</td><td>₱{{ number_format($row->star_paid_cents/100,2) }}</td>
 <td>₱{{ number_format($row->pattern_paid_cents/100,2) }}</td><td>₱{{ number_format($row->after_cents/100,2) }}</td></tr>
 @empty<tr><td colspan="8">No V15 pool movements yet.</td></tr>@endforelse
 </tbody></table></div></section>
@endif
</div></body></html>
