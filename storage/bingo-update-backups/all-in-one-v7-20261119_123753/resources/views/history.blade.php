@extends('layout')
@section('title','Bet History • Bingo Interactive')
@section('body-class','portal-page')
@section('content')
<main class="customer-shell"><header class="customer-top"><a class="portal-logo" href="/"><span>✦</span><b>BINGO <small>INTERACTIVE</small></b></a><nav><a href="/">Play Bingo</a><a class="current" href="/my-bets">My Bets</a><a href="/wallet">Wallet</a></nav><form method="post" action="/logout">@csrf<button class="button-ghost">Log Out</button></form></header><div class="customer-body"><span class="portal-eyebrow">ACTIVITY</span><h1>My Bingo Cards</h1><p>See every purchased card, winning pattern, round status and verified wallet payout.</p><section class="panel-white"><div class="table-scroll"><table class="portal-table"><thead><tr><th>Card</th><th>Round</th><th>Pattern</th><th>Stake</th><th>Result</th><th>Win</th><th>Date</th></tr></thead><tbody>@forelse($rounds as $card)<tr><td>#{{ $card->id }}</td><td>#{{ $card->round_id }}</td><td>{{ strtoupper($card->pattern) }}</td><td>₱{{ number_format($card->price_cents/100,2) }}</td><td><span class="state-tag {{ $card->winner?'approved':$card->state }}">{{ $card->winner?'WINNER':strtoupper($card->state) }}</span></td><td>₱{{ number_format(($card->amount_cents??0)/100,2) }}</td><td>{{ $card->created_at }}</td></tr>@empty
<tr><td colspan="7">No cards purchased yet.</td></tr>@endforelse
</tbody></table></div>{{ $rounds->links() }}</section></div></main>
@endsection
