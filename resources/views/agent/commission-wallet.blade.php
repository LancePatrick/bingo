@extends('layout')
@section('title', 'Commission Wallet • Bingo Interactive')
@section('body-class', 'portal-page')
@section('content')
<main class="customer-shell commission-cashout-page">
 <header class="customer-top">
  <a class="portal-logo" href="/dashboard"><span>✦</span><b>BINGO <small>INTERACTIVE</small></b></a>
  <nav><a href="/dashboard">Agent Dashboard</a><a class="current" href="{{ route('agent.commission.wallet') }}">Commission Wallet</a><a href="/wallet">My Wallet</a><a href="/account/profile">My Account</a></nav>
  <form method="post" action="/logout">@csrf<button class="button-ghost">Log Out</button></form>
 </header>
 <div class="customer-body">
  <span class="portal-eyebrow">AGENT FINANCES</span>
  <h1>Commission & Wallet</h1>
  <p>Newly settled commissions go to your Commission Balance first. Convert them to your own wallet when you're ready. Commission earnings paid to wallets before this update stay in those wallets; they are not counted twice.</p>
  @if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
  <div class="commission-summary">
   <div class="commission-total"><span>Available Commission</span><strong>₱{{ number_format($availableCents / 100, 2) }}</strong><small>Earned after this update, not yet converted</small></div>
   <div class="commission-total"><span>Available Wallet</span><strong>₱{{ number_format($walletCents / 100, 2) }}</strong><small>Funds available for loads or withdrawal</small></div>
  </div>
  @include('portal.partials.period-summary',['summaryLabel'=>'Earned commissions','summaryAmounts'=>$commissionPeriodSummary])
  <section class="panel-white">@include('portal.partials.report-filters')</section>
  <div class="commission-grid">
   <section class="panel-white">
    <div class="panel-title"><div><span class="portal-eyebrow">COMMISSION TRANSFER</span><h2>Convert Commission to Wallet</h2></div></div>
    <p class="panel-description">Moves the entered amount between your own balances. This is a transfer, not an extra earning or bonus.</p>
    <form class="form-vertical" method="post" action="{{ route('agent.commission.convert') }}">
     @csrf
     <input type="hidden" name="request_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
     <label>Convert amount (PHP)<input name="amount" type="number" step="0.01" min="0.01" max="1000000" value="{{ old('amount') }}" required inputmode="decimal" autocomplete="off"></label>
     <button type="submit" class="button-primary" @if($availableCents < 1) disabled @endif>Convert to My Wallet</button>
    </form>
   </section>
   <section class="panel-white" id="withdrawal">
    <div class="panel-title"><div><span class="portal-eyebrow">MANUAL WITHDRAWAL</span><h2>Withdraw Wallet</h2></div><span class="tiny-tag">Admin Approval</span></div>
    <p class="panel-description">A request reserves the amount immediately. Admin manually approves or rejects it. Rejected requests return the full amount to your wallet. Approval does not automatically send money through a payment gateway.</p>
    <form class="form-vertical" method="post" action="/wallet/request">
     @csrf
     <input type="hidden" name="kind" value="withdrawal">
     <label>Wallet withdrawal amount (PHP)<input name="amount" type="number" min="1" max="1000000" step="0.01" required inputmode="decimal"></label>
     <label>Payout channel<select name="channel"><option value="gcash">GCash</option><option value="maya">Maya</option><option value="bank">Bank Transfer</option><option value="qrph">QRPH</option><option value="cash">Cash Pickup</option></select></label>
     <label>Destination / recipient details<textarea name="note" rows="3" minlength="5" maxlength="1000" required></textarea></label>
     <button type="submit" class="button-primary" @if($walletCents < 100) disabled @endif>Request Withdrawal (Admin Approval)</button>
    </form>
    <div class="gateway-withdrawal"><div><strong>Gateway Withdrawal</strong><small>Automatic bank / e-wallet payouts</small></div><button type="button" disabled aria-disabled="true">Coming Soon</button></div>
   </section>
  </div>
  <div class="commission-grid">
   <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">COMMISSION HISTORY</span><h2>Commission Movements</h2></div></div>
    <div class="table-scroll"><table class="portal-table"><thead><tr><th>Date</th><th>Activity</th><th>Amount</th><th>Balance</th></tr></thead><tbody>
    @forelse($commissionMovements as $row)
     <tr><td>{{ $row->created_at }}</td><td>{{ $row->kind === 'earned' ? 'Commission Earned' : 'Converted to Wallet' }}</td><td class="{{ $row->delta_cents >= 0 ? 'plus-money' : 'minus-money' }}">{{ $row->delta_cents >= 0 ? '+' : '−' }}₱{{ number_format(abs($row->delta_cents)/100,2) }}</td><td>₱{{ number_format($row->balance_after_cents/100,2) }}</td></tr>
    @empty<tr><td colspan="4">New commission movements will appear here after this update.</td></tr>@endforelse
    </tbody></table></div>{{ $commissionMovements->links() }}
   </section>
   <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">WITHDRAWAL STATUS</span><h2>Recent Requests</h2></div></div>
    <div class="table-scroll"><table class="portal-table"><thead><tr><th>Requested</th><th>Amount</th><th>Status</th></tr></thead><tbody>
    @forelse($withdrawalRequests as $row)
     <tr><td>{{ $row->created_at }}</td><td>₱{{ number_format($row->amount_cents/100,2) }}</td><td><span class="state-tag {{ $row->status }}">{{ strtoupper($row->status) }}</span></td></tr>
    @empty<tr><td colspan="3">No withdrawal requests yet.</td></tr>@endforelse
    </tbody></table></div>
   </section>
  </div>
 </div>
</main>
<style>
.commission-cashout-page .commission-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:16px 0}
.commission-cashout-page .commission-total{background:linear-gradient(125deg,#142c62,#244981);color:#fff;padding:20px;border-radius:17px;display:flex;flex-direction:column;gap:8px;min-width:0}
.commission-cashout-page .commission-total span{font-size:12px;color:#c6def8;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.commission-cashout-page .commission-total strong{font-size:clamp(25px,4vw,38px);font-weight:850}
.commission-cashout-page .commission-total small{font-size:12px;color:#d1e3f6}
.commission-cashout-page .commission-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:15px}
.commission-cashout-page .commission-grid>.panel-white{min-width:0}
.commission-cashout-page .form-vertical button:disabled{opacity:.5;cursor:not-allowed}
.commission-cashout-page .gateway-withdrawal{display:flex;align-items:center;justify-content:space-between;gap:12px;border:1px dashed #aec2d5;border-radius:12px;padding:13px;margin-top:14px;background:#f5f9ff}
.commission-cashout-page .gateway-withdrawal>div{display:flex;flex-direction:column;gap:4px}
.commission-cashout-page .gateway-withdrawal small{color:#74839a}
.commission-cashout-page .gateway-withdrawal button{border:0;background:#d7e3ee;color:#5a6e85;padding:10px 14px;border-radius:9px;white-space:nowrap}
@media(max-width:760px){.commission-cashout-page .commission-grid,.commission-cashout-page .commission-summary{grid-template-columns:1fr}.commission-cashout-page .customer-top nav{flex-wrap:wrap}}
</style>
@endsection
