<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bingo Pool Report — Admin</title>
<style> .report-filter-actions{display:flex;gap:8px;flex-wrap:wrap}.report-filter-actions a{padding:8px 12px;border:1px solid #bdcfdb;border-radius:8px;text-decoration:none}.report-filter-actions .button-primary{background:#1677a6;color:white} 
:root{font-family:Inter,ui-sans-serif,system-ui,Arial;color:#17314c;background:#f4f8fb}*{box-sizing:border-box}body{margin:0}.wrap{max-width:1200px;margin:auto;padding:28px 18px 60px}a{color:#1767a8;text-decoration:none}h1{margin:8px 0 12px;font-size:26px}.muted{color:#647a8d;font-size:13px;line-height:1.5}.panel{background:white;border:1px solid #dae6ee;border-radius:15px;padding:20px;margin:14px 0}.hero{background:linear-gradient(125deg,#eaf8ff,#edf9f2);border-color:#bbdcd2}.amount{font-size:36px;font-weight:850;margin:8px 0}.stack{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}.line{display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid #e9edf1;padding:11px 0}.line b{white-space:nowrap}.warn{padding:12px;background:#fff1dd;border:1px solid #efca7b;border-radius:10px}.good{color:#1a704c}.bad{color:#a34131}.scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:13px}th,td{padding:10px;border-bottom:1px solid #e5eaf0;text-align:right;white-space:nowrap}th:first-child,td:first-child{text-align:left}th{color:#5e7588}
.notice{padding:12px;background:#eef9f3;border:1px solid #b9dfc7;border-radius:10px;margin:10px 0}.manual-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));align-items:end;gap:12px;margin-top:16px}.manual-form label{font-size:13px;color:#36536a;font-weight:650}.manual-form input{display:block;width:100%;padding:11px;border:1px solid #bdcfdb;border-radius:9px;margin-top:6px;font:inherit}.manual-form button{background:#1677a6;color:white;border:0;border-radius:9px;padding:12px 15px;font-weight:750;cursor:pointer}
</style></head><body><div class="wrap">
<div><a href="{{ route('bingo.v15.settings') }}">Game &amp; Prize Settings</a> · <a href="{{ url('/dashboard') }}">Dashboard</a></div>
<h1>Pool Accounting Report</h1><p class="muted">Admin only · Single shared pool · Settled-round ledger and separately recorded Admin funding</p>
@if(!$report['connected'])
 <section class="panel warn">Shared pool is not yet initialized. This report will become available after the V15 migration and initialization. No changes were made to the database.</section>
@else
 <section class="panel"><h2>Pool activity by date</h2><form method="get" class="manual-form">@include('portal.partials.date-range')<button type="submit">Apply filters</button></form>
 <div class="line"><span>Selected period: pool contributions</span><b>&#8369;{{ number_format(($report['period_added_cents'] ?? 0)/100,2) }}</b></div>
 <div class="line"><span>Selected period: manual additions</span><b>&#8369;{{ number_format(($report['period_manual_added_cents'] ?? 0)/100,2) }}</b></div>
 <div class="line"><span>Selected period: Star Bonus paid directly from RTP (not deducted again)</span><b>&#8369;{{ number_format(($report['period_star_paid_cents'] ?? 0)/100,2) }}</b></div>
 <div class="line"><span>Selected period: pattern payouts</span><b>&#8369;{{ number_format(($report['period_pattern_paid_cents'] ?? 0)/100,2) }}</b></div>
 <div class="line"><span>Selected period: total added</span><b>&#8369;{{ number_format((($report['period_added_cents'] ?? 0)+($report['period_manual_added_cents'] ?? 0))/100,2) }}</b></div>
 <div class="line"><span>Selected period: net pool change</span><b>&#8369;{{ number_format((($report['period_added_cents'] ?? 0)+($report['period_manual_added_cents'] ?? 0)-($report['period_pattern_paid_cents'] ?? 0))/100,2) }}</b></div>
 <p class="muted">History tables follow the selected dates (up to 100 records each). Current balance and full ledger reconciliation below remain lifetime values.</p></section>
 <section class="panel hero"><div class="muted">TOTAL POOL · CURRENT AVAILABLE BALANCE</div><div class="amount">₱{{ number_format($report['balance_cents']/100,2) }}</div>
 <div class="muted">This is the ONE spendable pool balance, including imported historic reserves. Figures below explain its sources and deductions; they are not additional pools.</div></section>
 <section class="panel"><h2>Manual Add to Pool</h2>
 <p class="muted">Admin only. Funds are added to the existing single Total Pool immediately. Each addition records who added it, when, the amount, and optional reason. It is not a bet, wallet top-up, or automatic RTP contribution.</p>
 @if(session('status'))<p class="notice good">{{ session('status') }}</p>@endif
 @if($errors->any())<div class="warn bad"><strong>Could not add funds:</strong> @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
 @if($report['manual_ready'])
 <form method="post" action="{{ route('bingo.v15.pool.manual.add') }}" class="manual-form">@csrf
 <input type="hidden" name="request_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
 <label>Amount to add (PHP) <input name="amount" type="text" inputmode="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" placeholder="e.g. 500.00" value="{{ old('amount') }}" required maxlength="11" autocomplete="off"></label>
 <label>Reason / reference (optional) <input name="reason" type="text" value="{{ old('reason') }}" maxlength="250" placeholder="e.g. Initial funding for family games"></label>
 <label>Confirm Admin password <input name="current_password" type="password" required autocomplete="current-password"></label>
 <button type="submit">Add to Total Pool</button>
 </form>
 @else
 <div class="warn">Manual funding audit table not installed. Run <code>php artisan migrate</code> from the project directory first.</div>
 @endif
 </section>
 <section class="panel"><h2>Where the pool balance came from</h2>
 <div class="line"><span>Historic balances carried forward on first V15 round</span><b>₱{{ number_format($report['imported_cents']/100,2) }}</b></div>
 <div class="line"><span>RTP portion transferred into pool (outside reserved Star Bonus budget)</span><b>+ ₱{{ number_format($report['rtp_non_star_to_pool_cents']/100,2) }}</b></div>
 <div class="line"><span>Unused Star Bonus budget transferred into the same pool</span><b>+ ₱{{ number_format($report['unspent_star_to_pool_cents']/100,2) }}</b></div>
 <div class="line"><span>Base pool contribution (configured default 10% of bets)</span><b>+ ₱{{ number_format($report['base_pool_cents']/100,2) }}</b></div>
 <div class="line"><span>Manual additions by Admin (separate audit records)</span><b>+ ₱{{ number_format($report['manual_added_cents']/100,2) }}</b></div>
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
 <section class="panel"><h2>Manual Pool Additions — Audit History</h2>
 <p class="muted">Total manually added: <b>₱{{ number_format($report['manual_added_cents']/100,2) }}</b> · {{ number_format($report['manual_count']) }} recorded additions. No edit or delete actions.</p>
 <div class="scroll"><table><thead><tr><th>Recorded</th><th>Admin</th><th>Reason</th><th>Added</th><th>Before</th><th>After</th></tr></thead><tbody>
 @forelse($report['manual_rows'] as $item)
 <tr><td>{{ $item->created_at }}</td><td>{{ $item->admin_name ?: 'User #'.$item->admin_user_id }}</td><td>{{ $item->reason ?: '—' }}</td><td>+ ₱{{ number_format($item->amount_cents/100,2) }}</td><td>₱{{ number_format($item->balance_before_cents/100,2) }}</td><td>₱{{ number_format($item->balance_after_cents/100,2) }}</td></tr>
 @empty <tr><td colspan="6">No manual pool additions yet.</td></tr>
 @endforelse
 </tbody></table></div></section>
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
