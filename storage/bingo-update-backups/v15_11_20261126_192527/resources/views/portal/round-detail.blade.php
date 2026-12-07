@extends('layout')
@section('title','Round #'.$game->id.' Details • Bingo Interactive')
@section('body-class','portal-page')
@section('content')
<main class="customer-shell"><header class="customer-top"><a class="portal-logo" href="/dashboard"><span>✦</span><b>BINGO <small>INTERACTIVE</small></b></a><nav><a href="{{ route('portal.section','rounds') }}">← All rounds</a><a href="{{ route('portal.section','company-earnings') }}">Company Earnings</a></nav><form action="/logout" method="post">@csrf<button class="button-ghost">Log out</button></form></header>
<div class="customer-body"><span class="portal-eyebrow">AUDITABLE ROUND DETAIL</span><h1>Round #{{ $game->id }}</h1><p>Round status: <strong>{{ $game->cancelled_at ? 'CANCELED · REFUNDED' : strtoupper($game->state) }}</strong> · {{ $game->created_at }} · Draw mode: {{ $game->mode }} · Pattern: {{ strtoupper($game->pattern) }}</p>
@if($game->cancelled_at)<div class="notice error"><strong>Round canceled:</strong> {{ $game->cancel_reason }} · {{ $game->cancelled_at }}</div>@endif
<div class="stat-grid stat-grid-report">
 <div class="stat"><span>Card stake</span><strong>₱{{ number_format($game->stake_cents/100,4) }}</strong></div>
 <div class="stat"><span>Historical side bet stake</span><strong>₱{{ number_format($game->side_stake_cents/100,4) }}</strong></div>
 <div class="stat"><span>Prize payouts</span><strong>₱{{ number_format(($game->payout_cents+$game->side_payout_cents+$game->bonus_payout_cents)/100,4) }}</strong></div>
 <div class="stat"><span>Agent commission</span><strong>₱{{ number_format($game->commission_cents/100,4) }}</strong></div>
 <div class="stat"><span>Company retained share</span><strong>{{ $game->cancelled_at ? 'N/A · REFUNDED' : '₱'.number_format($finance['company_share_cents']/100,4) }}</strong><small>{{ $game->cancelled_at ? 'No revenue from canceled round' : number_format($finance['actual_company_percent'],4).'%' }}</small></div>
</div>
@if($game->pattern === 'all')
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">SIX WINNING PATTERNS</span><h2>Prize pools, verified entries and payouts</h2></div></div>
<div class="table-scroll"><table class="portal-table"><thead><tr><th>Pattern</th><th>Available reserve</th><th>Fixed prize</th><th>Qualified cards</th><th>Fixed paid</th><th>Bonus Drop</th><th>Rollover</th></tr></thead><tbody>
@foreach($patternPools as $pool)<tr><td>{{ strtoupper($pool['pattern']) }}</td><td>₱{{ number_format($pool['pool_cents']/100,4) }}</td><td>₱{{ number_format($pool['prize_cents']/100,4) }}</td><td>{{ $pool['winner_count'] }}</td><td>{{ $game->state === 'settled' ? '₱'.number_format($pool['fixed_paid_cents']/100,4) : 'PENDING' }}</td><td>{{ $game->state === 'settled' ? '₱'.number_format($pool['bonus_paid_cents']/100,4) : 'PENDING' }}</td><td>₱{{ number_format($pool['remaining_cents']/100,4) }}</td></tr>@endforeach
</tbody></table></div>
<h3>Direct-player pattern winnings</h3><div class="table-scroll"><table class="portal-table"><thead><tr><th>Card</th><th>Player</th><th>Pattern</th><th>Completed on call</th><th>Paid</th></tr></thead><tbody>
@forelse($patternAwards as $prize)<tr><td>#{{ $prize->card_id }}</td><td>{{ $prize->player_name }}</td><td>{{ strtoupper($prize->pattern) }}</td><td>{{ $prize->completed_at_call }}</td><td>₱{{ number_format($prize->amount_cents/100,4) }}</td></tr>
@empty<tr><td colspan="5">No direct-player pattern prizes yet.</td></tr>@endforelse</tbody></table></div>
<h3>Bonus Drop winners (verified wallet credits)</h3><div class="table-scroll"><table class="portal-table"><thead><tr><th>Card</th><th>Player</th><th>Funded pattern</th><th>Bonus</th><th>Wallet reference</th></tr></thead><tbody>
@forelse($patternBonusAwards as $award)<tr><td>#{{ $award->card_id }}</td><td>{{ $award->player_name }}</td><td>{{ strtoupper($award->pattern) }}</td><td>₱{{ number_format($award->amount_cents/100,4) }}</td><td><small>{{ $award->wallet_reference }}</small></td></tr>
@empty<tr><td colspan="5">No Bonus Drop paid in this round.</td></tr>@endforelse
</tbody></table></div>
</section>
@endif
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">SERVER-RECORDED</span><h2>Ball calls ({{ $draws->count() }})</h2></div></div><div class="ball-chip-list">@forelse($draws as $ball)<span class="ball-chip">{{ 'BINGO'[intdiv($ball->number-1,15)] }}-{{ $ball->number }}</span>@empty
<span class="empty-table">No calls recorded.</span>@endforelse</div></section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">DIRECT PLAYERS</span><h2>Card bets</h2></div></div><p class="small-help">Admin account shows direct players only. Network players remain scoped to their respective agents.</p><div class="table-scroll"><table class="portal-table"><thead><tr><th>Card</th><th>Player</th><th>Stake</th><th>Result</th><th>Prize</th><th>Created</th></tr></thead><tbody>
@forelse($cards as $card)<tr><td>#{{ $card->id }}</td><td>{{ $card->player_name }}</td><td>₱{{ number_format($card->price_cents/100,4) }}</td><td>{{ $game->cancelled_at ? 'REFUNDED' : ($game->state!=='settled'?'PENDING':($card->winner?'WON':($card->bonus_prize_cents>0?'BONUS WIN':'LOST'))) }}</td><td>₱{{ number_format((($card->payout_cents??0)+$card->bonus_prize_cents)/100,4) }}</td><td>{{ $card->created_at }}</td></tr>
@empty
<tr><td colspan="6">No direct-player cards.</td></tr>@endforelse</tbody></table></div>{{ $cards->links() }}</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">DIRECT PLAYERS</span><h2>Historical side bet bets</h2></div></div><div class="table-scroll"><table class="portal-table"><thead><tr><th>Bet</th><th>Player</th><th>Chosen ball</th><th>Stake</th><th>Payout</th></tr></thead><tbody>
@forelse($sides as $side)<tr><td>#{{ $side->id }}</td><td>{{ $side->player_name }}</td><td>{{ 'BINGO'[intdiv($side->selected_number-1,15)] }}-{{ $side->selected_number }}</td><td>₱{{ number_format($side->stake_cents/100,4) }}</td><td>{{ $game->cancelled_at ? 'REFUNDED' : '₱'.number_format($side->payout_cents/100,4) }}</td></tr>
@empty
<tr><td colspan="5">No direct-player Historical side bet bets.</td></tr>@endforelse</tbody></table></div>{{ $sides->links() }}</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">FINANCIAL LEDGER</span><h2>Commission by level</h2></div></div><div class="table-scroll"><table class="portal-table"><thead><tr><th>Agent level</th><th>Entries</th><th>Paid</th></tr></thead><tbody>
@forelse($commissions as $row)<tr><td>L{{ $row->level }}</td><td>{{ $row->entries }}</td><td>₱{{ number_format($row->amount_cents/100,4) }}</td></tr>
@empty
<tr><td colspan="3">No commission records in this round.</td></tr>@endforelse</tbody></table></div></section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">REFUND TRANSACTIONS</span><h2>Direct-player refunds</h2></div></div><div class="table-scroll"><table class="portal-table"><thead><tr><th>Entry</th><th>Player</th><th>Refund</th><th>Reference</th><th>Time</th></tr></thead><tbody>
@forelse($refunds as $row)<tr><td>#{{ $row->id }}</td><td>{{ $row->player_name }}</td><td>₱{{ number_format($row->delta_cents/100,4) }}</td><td>{{ $row->reference }}</td><td>{{ $row->created_at }}</td></tr>
@empty
<tr><td colspan="5">No direct-player refund entries.</td></tr>@endforelse</tbody></table></div>{{ $refunds->links() }}</section>
</div></main>
@endsection
