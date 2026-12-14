<div class="stats-strip">
 <div><span>Agent wallet balance</span><strong>&#8369;{{ number_format($ownWallet/100,4) }}</strong></div>
 <div><span>Total loads (selected period)</span><strong>&#8369;{{ number_format($transferTotal/100,4) }}</strong></div>
 <div><span>Recorded transfers</span><strong>{{ $transferCount }}</strong></div>
</div>
<div class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">AGENT CASHIER</span><h2>Load Management</h2></div><a class="button-outline" href="{{ route('portal.section','invitations') }}">Registration links</a></div>
 <p class="panel-description">Load directly referred players and next-level agents from your available wallet. Level 1 can load Level 2, Level 2 can load Level 3; Level 3 can load players only. Each transfer debits your wallet and credits the recipient atomically, with a unique reference and audit history.</p>
</div>
<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">DIRECT DOWNLINE CASHOUT</span><h2>Direct downline withdrawal requests</h2></div><span class="tiny-tag">{{ $pendingPlayerWithdrawals ?? 0 }} pending</span></div>
 <p class="panel-description">A direct player or next-level agent withdrawal is reserved from that account wallet immediately. Send the approved amount manually using the requested payout channel (for example GCash), then record the payout reference below. Rejecting automatically returns the reserved amount to the player wallet.</p>
 <div class="table-scroll"><table class="portal-table"><thead><tr><th>Account</th><th>Amount</th><th>Payout details</th><th>Status</th><th>Action / record</th></tr></thead><tbody>
 @forelse(($playerWithdrawals ?? collect()) as $row)
  <tr><td><strong>{{ $row->player_name }}</strong><small>{{ strtoupper($row->requester_role ?? 'ACCOUNT') }} &#183; {{ $row->player_email }}</small></td><td><strong>&#8369;{{ number_format($row->amount_cents/100,4) }}</strong><small>{{ $row->created_at }}</small></td><td>{{ strtoupper($row->channel) }}<small>{{ \Illuminate\Support\Str::limit($row->request_note,120) }}</small></td><td><span class="state-tag {{ $row->status }}">{{ strtoupper($row->status) }}</span></td><td>
   @if($row->status==='pending')
    <form method="post" action="/admin/cash-request" class="cash-review-form" data-confirm="Confirm this cashout decision after sending/verifying the manual payout.">@csrf<input type="hidden" name="request_id" value="{{ $row->id }}"><input name="admin_note" minlength="6" maxlength="1000" placeholder="GCash reference or rejection reason" required><div class="review-buttons"><button name="decision" value="approved" class="approve-button">Approve</button><button name="decision" value="rejected" class="reject-button">Reject</button></div></form>
   @else
    <small>{{ $row->processor_name ? 'Processed by '.$row->processor_name : 'Processed' }}</small><small>{{ $row->admin_note }}</small><small>{{ $row->processed_at }}</small>
   @endif
  </td></tr>
 @empty<tr><td colspan="5" class="empty-table">No direct-downline withdrawal requests yet.</td></tr>@endforelse
 </tbody></table></div>
</section>
<div class="portal-columns">
 <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">PLAYER FUNDING</span><h2>Load a direct player</h2></div><span class="tiny-tag">Wallet &#8594; wallet</span></div>
  <form method="post" action="/agent/player-load" class="form-vertical" data-confirm="Confirm loading this direct player's wallet?">@csrf
   <label>Search / choose player<input class="load-target-search" type="search" placeholder="Filter player by name or email" data-select="direct-player-select" data-role="player" autocomplete="off"></label>
   <label>Player<select id="direct-player-select" name="player_id" required><option value="">Select a direct player</option>@foreach($directPlayers as $member)<option value="{{ $member->id }}" @selected(old('player_id') == $member->id)>{{ $member->name }} &#8212; {{ $member->email }}</option>@endforeach</select></label>
   <div class="form-two"><label>Amount (&#8369;)<input type="number" name="amount" min="1" max="100000" step="0.01" required value="{{ old('amount') }}"></label><label>Note (optional)<input name="note" maxlength="255" placeholder="Reference or reason"></label></div>
   <input type="hidden" name="request_key" value="{{ str_replace('-', '', (string) \Illuminate\Support\Str::uuid()) }}">
   <button type="submit" class="button-primary">Confirm Player Load</button>
  </form>
  <p class="small-help">Available direct players: {{ $directPlayers->count() }}. Player funding uses your agent wallet, not company credit.</p>
 </section>
 <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">DOWNLINE FUNDING</span><h2>Load a direct agent</h2></div><span class="tiny-tag">L1 &#8594; L2 &#8594; L3</span></div>
  <form method="post" action="/agent/downline-load" class="form-vertical" data-confirm="Confirm loading this directly sponsored agent?">@csrf
   <label>Search / choose agent<input class="load-target-search" type="search" placeholder="Filter agent by name or email" data-select="direct-agent-select" data-role="agent" autocomplete="off"></label>
   <label>Direct agent<select id="direct-agent-select" name="recipient_agent_id" required><option value="">Select a direct agent</option>@foreach($directAgents as $member)<option value="{{ $member->id }}" @selected(old('recipient_agent_id') == $member->id)>{{ $member->name }} &#183; L{{ $member->agent_level }} &#8212; {{ $member->email }}</option>@endforeach</select></label>
   <div class="form-two"><label>Amount (&#8369;)<input type="number" name="amount" min="1" max="100000" step="0.01" required value="{{ old('amount') }}"></label><label>Note (optional)<input name="note" maxlength="255" placeholder="Reference or reason"></label></div>
   <input type="hidden" name="request_key" value="{{ str_replace('-', '', (string) \Illuminate\Support\Str::uuid()) }}">
   <button type="submit" class="button-primary" @disabled((int)$actor->agent_level >= 3)>Confirm Agent Load</button>
  </form>
  <p class="small-help">Available direct agents: {{ $directAgents->count() }}. Agents cannot load their sponsor, unrelated agents, or agents outside the next level.</p>
 </section>
</div>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">DIRECT NETWORK</span><h2>Players and agents under your account</h2></div></div>
 <div class="portal-columns">
  <div><h3>My players ({{ $directPlayers->count() }})</h3><div class="table-scroll"><table class="portal-table"><thead><tr><th>Account</th><th>Account</th></tr></thead><tbody>@forelse($directPlayers as $member)<tr><td>{{ $member->name }}</td><td><small>{{ $member->email }}</small></td></tr>@empty
<tr><td colspan="2" class="empty-table">No direct players.</td></tr>@endforelse
</tbody></table></div></div>
  <div><h3>My direct agents ({{ $directAgents->count() }})</h3><div class="table-scroll"><table class="portal-table"><thead><tr><th>Agent</th><th>Level</th></tr></thead><tbody>@forelse($directAgents as $member)<tr><td>{{ $member->name }}<small>{{ $member->email }}</small></td><td>L{{ $member->agent_level }}</td></tr>@empty
<tr><td colspan="2" class="empty-table">No directly sponsored agents.</td></tr>@endforelse
</tbody></table></div></div>
 </div>
</section>
@include('portal.pages.transfer-reports',['embedded'=>true])
