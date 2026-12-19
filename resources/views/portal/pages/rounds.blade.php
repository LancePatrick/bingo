@if($activeRound)
  <div class="stats-strip"><div><span>Current round</span><strong>#{{ str_pad($activeRound->id,4,'0',STR_PAD_LEFT) }}</strong></div><div><span>Round status</span><strong>{{ strtoupper($activeRound->state) }}</strong></div><div><span>Ball calls</span><strong>{{ $activeRound->ball_count }} / 75</strong></div><div><span>Selected pattern</span><strong>{{ $activeRound->pattern === 'all' ? 'ALL SIX' : strtoupper($activeRound->pattern) }}</strong></div></div>
  <div class="portal-columns">
    <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">LIVE GAME SETTINGS</span><h2>Round #{{ $activeRound->id }}</h2></div><span class="state-tag {{ $activeRound->state }}">{{ strtoupper($activeRound->state) }}</span></div><dl class="detail-list"><div><dt>Current mode</dt><dd>{{ strtoupper($activeRound->mode) }}</dd></div><div><dt>Betting closes</dt><dd>{{ $activeRound->betting_ends_at }}</dd></div><div><dt>Next draw</dt><dd>{{ $activeRound->next_draw_at ?? 'Not scheduled' }}</dd></div><div><dt>5-second ball interval</dt><dd>{{ $activeRound->draw_seconds }} sec</dd></div><div><dt>Total stakes</dt><dd>₱{{ number_format(($activeRound->stake_cents + $activeRound->side_stake_cents)/100,4) }}</dd></div></dl>
      <a class="button-outline" href="{{ route('game.stage') }}">{{ $isAdmin ? 'Open game stage' : 'Game lobby' }} ↗</a></section>
    <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">DRAW HISTORY</span><h2>Recently called balls</h2></div></div><div class="ball-chip-list">@forelse($lastCalls as $ball)<span class="ball-chip">{{ $ball->number <= 15 ? 'B' : ($ball->number <= 30 ? 'I' : ($ball->number <= 45 ? 'N' : ($ball->number <= 60 ? 'G' : 'O'))) }}-{{ $ball->number }}</span>@empty
<span class="empty-table">No balls called in the current round.</span>@endforelse
</div>
    @if($isAdmin)<p class="small-help">Manual drawing is administrator-controlled, recorded in the audit log, and available only for an open manual-mode draw. Manual results may affect payouts; validate operational and fairness rules before live deployment.</p>@endif</section>
  </div>
  @if($activeRound->pattern === 'all')
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">LIVE SIX-PATTERN POOL</span><h2>Available prizes for Round #{{ $activeRound->id }}</h2></div></div>
    <div class="commission-breakdown">@foreach($patternPools as $pool)
      <div><span>{{ strtoupper($pool['pattern']) }}</span><strong>₱{{ number_format($pool['pool_cents']/100,4) }}</strong><small>{{ $pool['winner_count'] }} qualifying cards</small></div>
    @endforeach</div>
  </section>
  @endif
  @if($isAdmin && $activeRound->state !== 'settled')
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">EMERGENCY RECOVERY</span><h2>Cancel & refund active round</h2></div></div>
    <p class="panel-description">Refund every card and Historical side bet stake in one locked database transaction. No winner or commission is created. Only for a canceled or interrupted round; reason is permanently audited.</p>
    <form method="post" action="/admin/rounds/{{ $activeRound->id }}/cancel" class="form-vertical" data-confirm="This permanently cancels the round and refunds all stakes. Confirm emergency cancellation?">@csrf
      <label>Cancellation reason<input name="reason" minlength="12" maxlength="500" placeholder="Describe the interruption or failure" required></label>
      <button class="reject-button" type="submit">Cancel round and refund stakes</button>
    </form>
  </section>
  @endif
  @if($isAdmin)<div class="portal-columns"><section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">ADMIN CONTROL</span><h2>Current draw mode</h2></div></div><p class="panel-description">You can switch modes only while betting is still open. Mode is visible to players.</p><form action="/admin/mode" method="post" class="form-vertical">@csrf<label>Round mode<select name="mode"><option value="automatic" @selected($activeRound->mode === 'automatic')>Automatic</option><option value="manual" @selected($activeRound->mode === 'manual')>Manual (disclosed)</option></select></label><button class="button-primary">Save draw mode</button></form></section>
  <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">ADMIN CONTROL</span><h2>Record manual ball</h2></div></div><p class="panel-description">Submit the next ball number when the round is in drawing state and mode is manual. Duplicate or out-of-range numbers are rejected by the Bingo engine.</p><form method="post" action="/admin/draw" class="form-vertical">@csrf<label>Ball number (1–75)<input type="number" name="ball" min="1" max="75" required></label><button class="button-primary">Draw this ball</button></form></section></div>@endif
@endif
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">GAME HISTORY</span><h2>All recent rounds</h2></div></div>@include('portal.partials.report-filters',['statusChoices'=>['betting'=>'Betting','drawing'=>'Drawing','settled'=>'Settled']])<div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>State</th><th>Mode</th><th>Pattern</th><th>Calls</th><th>Stake</th><th>Prize</th><th>Agent commission</th></tr></thead><tbody>
@forelse($rounds as $row)<tr><td><a href="{{ route('round.details',$row->id) }}"><strong>#{{ str_pad($row->id,4,'0',STR_PAD_LEFT) }}</strong></a></td><td><span class="state-tag {{ $row->state }}">{{ $row->cancelled_at ? 'CANCELED · REFUNDED' : strtoupper($row->state) }}</span></td><td>{{ ucfirst($row->mode) }}</td><td>{{ $row->pattern === 'all' ? 'ALL SIX' : strtoupper($row->pattern) }}</td><td>{{ $row->ball_count }} / 75</td><td>₱{{ number_format(($row->stake_cents+$row->side_stake_cents)/100,4) }}</td><td>₱{{ number_format(($row->payout_cents+$row->side_payout_cents)/100,4) }}</td><td>₱{{ number_format($row->commission_cents/100,4) }}</td></tr>
@empty
<tr><td colspan="8" class="empty-table">No rounds available.</td></tr>@endforelse
</tbody></table></div>{{ $rounds->links() }}</section>
