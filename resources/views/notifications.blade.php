@extends('layout')
@section('title','Notifications • Bingo Interactive')
@section('body-class','portal-page')
@section('content')
<main class="customer-shell">
<header class="customer-top"><a class="portal-logo" href="/"><span>✦</span><b>BINGO <small>INTERACTIVE</small></b></a><nav><a href="/">{{ auth()->user()->role === 'agent' ? 'Dashboard' : 'Play Bingo' }}</a><a href="/wallet">My Wallet</a><a href="/my-bets">My Bets</a><a class="current" href="/notifications">Notifications</a></nav><form method="post" action="/logout">@csrf<button class="button-ghost">Log Out</button></form></header>
<div class="customer-body"><span class="portal-eyebrow">ACCOUNT ACTIVITY</span><h1>Notifications and Wallet Activity</h1>
<p>Verified wallet credits, debits, manual load/withdrawal requests, bonuses, winnings and refunds. These records are private to your account.</p>
<section class="panel-white"><div class="panel-title"><h2>Recent events</h2><span class="tiny-tag">Latest 50</span></div>
<div class="table-scroll"><table class="portal-table"><thead><tr><th>Event</th><th>Amount</th><th>Reference</th><th>Date & time</th></tr></thead><tbody>
@forelse($events as $event)<tr><td><b>{{ ucwords(str_replace('_',' ',$event['kind'])) }}</b></td><td class="{{ $event['amount'] >= 0 ? 'plus-money' : 'minus-money' }}">{{ $event['amount'] >= 0 ? '+' : '−' }}₱{{ number_format(abs($event['amount'])/100,4) }}</td><td><small>{{ $event['detail'] }}</small></td><td>{{ $event['when'] }}</td></tr>
@empty
<tr><td colspan="4">No recorded activity yet.</td></tr>@endforelse
</tbody></table></div></section>
<p class="small-help">Activity is based on recorded transactions; no unverified winner announcements are posted here.</p></div></main>
@endsection
