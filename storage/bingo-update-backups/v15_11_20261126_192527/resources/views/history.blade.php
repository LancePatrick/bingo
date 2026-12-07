@extends('layout')
@section('title','Round & Bet History • Bingo Interactive')
@section('body-class','portal-page')
@section('content')
<main class="customer-shell">
 <header class="customer-top">
  <a class="portal-logo" href="/"><span>✦</span><b>BINGO <small>INTERACTIVE</small></b></a>
  <nav><a href="/">Play Bingo</a><a class="current" href="/my-bets">My Bets</a><a href="/wallet">Wallet</a><a href="/notifications">Notifications</a></nav>
  <form method="post" action="/logout">@csrf<button class="button-ghost">Log Out</button></form>
 </header>
 <div class="customer-body">
  <span class="portal-eyebrow">COMPLETE HISTORY</span><h1>My Bets by Round</h1>
  <p>Card bets, Historical side bet, wins, bonuses and actual wallet refunds, organized by round. All amounts show four decimal places. Active rounds remain pending.</p>
  <section class="panel-white">
   <form class="report-filters" method="get" action="/my-bets">
    <label>From <input type="datetime-local" name="from" value="{{ $filters['from'] ?? '' }}"></label>
    <label>To <input type="datetime-local" name="to" value="{{ $filters['to'] ?? '' }}"></label>
    <label>Round # <input type="number" min="1" name="round" value="{{ $filters['round'] ?? '' }}" placeholder="All rounds"></label>
    <div class="report-filter-actions"><button class="button-primary" type="submit">Apply filters</button><a class="button-outline" href="/my-bets">Reset</a></div>
   </form>
  </section>
  @forelse($rounds as $round)
   <section class="panel-white round-history-card">
    <div class="panel-title"><div><span class="portal-eyebrow">ROUND #{{ str_pad($round->id,4,'0',STR_PAD_LEFT) }}</span><h2>{{ $round->pattern === 'all' ? 'ALL SIX PATTERNS' : strtoupper($round->pattern) }} · {{ ucfirst($round->state) }}</h2>
     <p class="small-help">Started: {{ $round->created_at }} · Settled: {{ $round->settled_at ?: 'Not yet settled' }}</p></div>
     <span class="state-tag {{ $round->state === 'settled' ? 'approved' : 'pending' }}">{{ $round->state !== 'settled' ? 'PENDING' : ($round->cancelled_at ? 'CANCELED · REFUNDED' : ($round->refund_cents_player > 0 ? 'SETTLED · REFUND CREDITED' : 'SETTLED')) }}</span>
    </div>
    <div class="round-financial-grid">
     <div><span>Card + side stakes</span><strong>₱{{ number_format(($round->card_stake_cents + $round->side_stake_cents_player)/100,4) }}</strong></div>
     <div><span>Pattern / side prizes</span><strong>₱{{ number_format($round->win_cents_player/100,4) }}</strong></div>
     <div><span>Bonus + legacy rebate</span><strong>₱{{ number_format(($round->bonus_cents_player+$round->rebate_cents_player)/100,4) }}</strong></div>
     <div><span>Wallet refunds</span><strong>₱{{ number_format($round->refund_cents_player/100,4) }}</strong></div>
     <div><span>Net round change</span><strong class="{{ $round->net_cents_player>=0 ? 'plus-money' : 'minus-money' }}">{{ $round->net_cents_player >= 0 ? '+' : '−' }}₱{{ number_format(abs($round->net_cents_player)/100,4) }}</strong><small>Not final until settled</small></div>
    </div>
    <details class="round-details" open><summary>Cards ({{ $round->cards->count() }})</summary><div class="table-scroll"><table class="portal-table">
     <thead><tr><th>Card</th><th>Placed</th><th>Stake</th><th>Pattern</th><th>Status</th><th>Won</th><th>Bonus</th><th>Rebate</th></tr></thead><tbody>
     @forelse($round->cards as $card)
      <tr><td>#{{ $card->id }}</td><td>{{ $card->created_at }}</td><td>₱{{ number_format($card->price_cents/100,4) }}</td><td>{{ $round->pattern === 'all' ? 'MULTI-PATTERN' : strtoupper($card->winning_pattern ?: $round->pattern) }}</td>
       <td><span class="state-tag {{ $round->state !== 'settled' ? 'pending' : ((int)$card->winner || $card->bonus_prize_cents > 0 || $card->rebate_cents > 0 ? 'approved' : 'rejected') }}">{{ $round->state !== 'settled' ? 'PENDING' : ($round->cancelled_at ? 'REFUNDED' : ($card->winner ? 'WON' : ($card->bonus_prize_cents>0 ? 'BONUS WIN' : ($card->rebate_cents>0 ? 'REBATE' : 'LOST')))) }}</span></td>
       <td>₱{{ number_format(($card->payout_cents??0)/100,4) }}</td><td>₱{{ number_format($card->bonus_prize_cents/100,4) }}</td><td>₱{{ number_format($card->rebate_cents/100,4) }}</td></tr>
     @empty <tr><td colspan="8">No cards in this round.</td></tr> @endforelse
     </tbody></table></div></details>
    @if($round->pattern === 'all')
    <details class="round-details" open><summary>Six-pattern prize results ({{ $round->patternWins->count() }})</summary>
      <div class="table-scroll"><table class="portal-table"><thead><tr><th>Card</th><th>Pattern</th><th>First qualified at call</th><th>Prize</th></tr></thead><tbody>
        @forelse($round->patternWins as $award)
          <tr><td>#{{ $award->card_id }}</td><td>{{ strtoupper($award->pattern) }}</td><td>{{ $award->completed_at_call }}</td><td>{{ $round->state === 'settled' ? '₱'.number_format($award->amount_cents/100,4) : 'PENDING' }}</td></tr>
        @empty<tr><td colspan="4">No qualified patterns yet.</td></tr>@endforelse
      </tbody></table></div>
    </details>
    @endif
    <details class="round-details"><summary>Historical side bet side bets ({{ $round->sides->count() }})</summary><div class="table-scroll"><table class="portal-table">
     <thead><tr><th>Bet ID</th><th>Chosen ball</th><th>Stake</th><th>Result</th><th>Payout</th><th>Placed</th></tr></thead><tbody>
     @forelse($round->sides as $side)<tr><td>#{{ $side->id }}</td><td>{{ 'BINGO'[intdiv($side->selected_number - 1,15)] }}-{{ $side->selected_number }}</td><td>₱{{ number_format($side->stake_cents/100,4) }}</td>
     <td>{{ $round->state !== 'settled' ? 'PENDING' : ($round->cancelled_at ? 'REFUNDED' : ($side->payout_cents > 0 ? 'WON' : 'LOST')) }}</td><td>₱{{ number_format($side->payout_cents/100,4) }}</td><td>{{ $side->created_at }}</td></tr>
     @empty <tr><td colspan="6">No Historical side bet bet in this round.</td></tr> @endforelse
     </tbody></table></div></details>
    <details class="round-details"><summary>Wallet transactions and references ({{ $round->ledger->count() }})</summary><div class="table-scroll"><table class="portal-table">
     <thead><tr><th>Transaction ID</th><th>Type</th><th>Credit / Debit</th><th>Balance after</th><th>Reference</th><th>Time</th></tr></thead><tbody>
     @forelse($round->ledger as $entry)
      <tr><td>#{{ $entry->id }}</td><td>{{ strtoupper(str_replace('_',' ',$entry->kind)) }}</td><td class="{{ $entry->delta_cents>=0 ? 'plus-money' : 'minus-money' }}">{{ $entry->delta_cents>=0 ? '+' : '−' }}₱{{ number_format(abs($entry->delta_cents)/100,4) }}</td>
       <td>₱{{ number_format($entry->balance_after_cents/100,4) }}</td><td><small>{{ $entry->reference }}</small></td><td>{{ $entry->created_at }}</td></tr>
     @empty <tr><td colspan="6">No linked wallet entries found for this round.</td></tr> @endforelse
     </tbody></table></div></details>
    <p class="small-help">REFUND appears only when a linked Bingo refund credit exists in your wallet ledger. Rejected withdrawal refunds and unpaid bets are not game refunds.</p>
   </section>
  @empty
   <section class="panel-white"><p>No Bingo or Historical side bet rounds match these filters.</p></section>
  @endforelse
  {{ $rounds->links() }}
 </div>
</main>
@endsection
