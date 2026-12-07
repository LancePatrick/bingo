<section class="panel-white">
  <div class="panel-title"><div><span class="portal-eyebrow">CHAT MANAGEMENT</span><h2>Real-player chat</h2></div><span class="tiny-tag">{{ $chatEnabled ? 'ON' : 'PAUSED' }}</span></div>
  <p class="panel-description">Chat is available only to signed-in player accounts. Messages are moderated, never generated as fabricated player conversations, and do not affect Bingo draws or balances.</p>
  <form method="post" action="/admin/chat/settings" class="form-vertical">@csrf
    <label>Allow player messages<select name="enabled"><option value="1" @selected($chatEnabled)>Enabled</option><option value="0" @selected(!$chatEnabled)>Paused</option></select></label>
    <label>Virtual practice guests (clearly identified)<select name="virtual_max" required>@for($i=0; $i<=5; $i++)<option value="{{ $i }}" @selected($virtualMax===$i)>Up to {{ $i }} virtual guests</option>@endfor</select></label>
    <p class="small-help">Guests appear as Virtual beside the authenticated-player count and do not place bets, win prizes, or post chat messages. The displayed number varies by round.</p>
    <button class="button-primary" type="submit">Update chat status</button>
  </form>
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">RECENT ACTIVITY</span><h2>Player messages</h2></div></div>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Player</th><th>Message</th><th>Posted at</th><th>Review</th></tr></thead><tbody>
  @forelse($chatItems as $item)<tr><td><b>{{ $item->player_name }}</b><small>{{ $item->player_email }}</small></td>
    <td>{{ $item->body }}</td><td>{{ $item->created_at }}</td>
    <td>@if($item->removed)<span class="state-tag rejected">REMOVED</span>@else
      <form method="post" action="/admin/chat/{{ $item->id }}" data-confirm="Remove this player message?">@csrf @method('DELETE')
        <button class="reject-button" type="submit">Remove</button>
      </form>@endif</td></tr>
  @empty
<tr><td colspan="4" class="empty-table">No player messages yet.</td></tr>@endforelse
  </tbody></table></div>{{ $chatItems->links() }}
</section>
