<div class="stats-strip"><div><span>Your wallet</span><strong>₱{{ number_format($ownWallet/100,4) }}</strong></div><div><span>Player loads in period</span><strong>₱{{ number_format($transferTotal/100,4) }}</strong></div><div><span>Completed transfers</span><strong>{{ $transferCount }}</strong></div></div>
<div class="portal-columns">
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">AGENT CASHIER</span><h2>Load a referred player's wallet</h2></div><span class="tiny-tag">Atomic transfer</span></div>
  <p class="panel-description">Funds come from your own agent wallet, not from an unlimited credit balance. Every transfer creates both an agent debit and player credit in one database transaction. Only your directly referred players are eligible.</p>
  <form class="form-vertical" method="post" action="/agent/player-load" data-confirm="Confirm this wallet transfer? It will immediately debit your agent wallet and credit the selected player.">@csrf
    <label>Player<select name="player_id" required><option value="">Choose your player</option>@foreach($directPlayers as $player)<option value="{{ $player->id }}" @selected(old('player_id') == $player->id)>{{ $player->name }} — {{ $player->email }}</option>@endforeach</select></label>
    <div class="form-two"><label>Amount (PHP)<input name="amount" type="number" min="1" max="100000" step="0.01" value="{{ old('amount') }}" required></label><label>Internal note (optional)<input name="note" maxlength="255" placeholder="Reason for load"></label></div>
    <input name="request_key" type="hidden" value="{{ str_replace('-', '', (string) \Illuminate\Support\Str::uuid()) }}">
    <button class="button-primary" type="submit" @disabled($directPlayers->isEmpty())>Confirm Player Load</button>
  </form>
  <p class="small-help">To fund your agent wallet, submit a manual deposit request via <a href="/wallet"><strong>My Wallet</strong></a>. Admin approval credits your agent wallet after payment verification.</p>
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">NETWORK</span><h2>Your directly referred players</h2></div><a class="button-outline" href="{{ route('portal.section','invitations') }}">Create player referral link</a></div>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Player</th><th>Registration</th></tr></thead><tbody>@forelse($directPlayers as $player)<tr><td><b>{{ $player->name }}</b><small>{{ $player->email }}</small></td><td>Direct referral</td></tr>@empty
<tr><td colspan="2" class="empty-table">No direct players yet. Send your referral link first.</td></tr>@endforelse
</tbody></table></div>
</section>
</div>
@include('portal.pages.transfer-reports',['embedded'=>true])
