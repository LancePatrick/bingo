<div class="stat-grid stat-grid-report">
  <div class="stat"><span>Cards purchased</span><strong>{{ number_format($cardCount) }}</strong><small>{{ $sideCount }} Lucky Ball entries</small></div>
  <div class="stat"><span>Total stakes</span><strong>₱{{ number_format(($cardStake + $sideStake)/100,2) }}</strong><small>Cards ₱{{ number_format($cardStake/100,2) }} · Side ₱{{ number_format($sideStake/100,2) }}</small></div>
  <div class="stat"><span>Cash prizes + Bonus Wins + legacy rebates</span><strong>₱{{ number_format(($cardWon + $sideWon + $cardRebated + $cardBonusWon)/100,2) }}</strong><small>Approved round settlements</small></div>
  <div class="stat"><span>Stakes less payouts</span><strong>₱{{ number_format(($cardStake+$sideStake-$cardWon-$sideWon-$cardRebated-$cardBonusWon)/100,2) }}</strong><small>Before agent commission and other expenses</small></div>
</div>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">COMPLETE BET TRACKING</span><h2>Bet history & transaction filters</h2></div><span class="tiny-tag">Dates use Asia/Manila</span></div>
  @include('portal.partials.report-filters',['search'=>true,'agentFilter'=>true,'roundFilter'=>true,'statusChoices'=>['win'=>'Won','lose'=>'Lost','bonus'=>'Bonus Win','rebate'=>'Legacy Rebate','pending'=>'Pending'],'exportType'=>'cards'])
  <p class="small-help">CSV export downloads the card-bet table with the currently selected filters. Use the separate Lucky Ball export for side bets.</p>
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">MAIN GAME</span><h2>Bingo card bet report</h2></div><span class="tiny-tag">{{ $cardCount }} matching cards</span></div>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Card / Round</th><th>Player</th><th>Pattern</th><th>Stake</th><th>Result</th><th>Win</th><th>Bonus Win</th><th>Legacy rebate</th><th>Placed at</th></tr></thead><tbody>
    @forelse($items as $row)<tr><td><b>#{{ $row->id }}</b><small>Round #{{ $row->round_id }}</small></td><td><strong>{{ $row->player_name }}</strong><small>{{ $row->player_email }}</small></td><td>{{ strtoupper($row->pattern) }}</td><td>₱{{ number_format($row->price_cents/100,2) }}</td><td><span class="state-tag {{ $row->state !== 'settled' ? 'pending' : ($row->winner || $row->bonus_prize_cents>0 || $row->rebate_cents>0 ? 'approved' : 'rejected') }}">{{ $row->state !== 'settled' ? 'PENDING' : ($row->winner ? 'WON' : ($row->bonus_prize_cents>0 ? 'BONUS WIN' : ($row->rebate_cents>0 ? 'LEGACY REBATE' : 'LOST'))) }}</span></td><td>₱{{ number_format(($row->win_cents ?? 0)/100,2) }}</td><td>₱{{ number_format(($row->bonus_prize_cents ?? 0)/100,2) }}</td><td>₱{{ number_format(($row->rebate_cents ?? 0)/100,2) }}</td><td>{{ $row->created_at }}</td></tr>
    @empty
<tr><td colspan="9" class="empty-table">No card bets match these filters.</td></tr>@endforelse
  </tbody></table></div>{{ $items->links() }}
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">SIDE BETS</span><h2>Lucky Ball bet report</h2></div><a class="button-outline" href="{{ route('reports.export',array_merge(['type'=>'sides'],request()->only('from','to','q','round','status','agent_id'))) }}">↓ Export Lucky Ball CSV</a></div>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>Player</th><th>Ball</th><th>Stake</th><th>Win</th><th>Result</th><th>Placed at</th></tr></thead><tbody>
    @forelse($sideItems as $row)<tr><td>#{{ $row->round_id }}</td><td><b>{{ $row->player_name }}</b><small>{{ $row->player_email }}</small></td><td>{{ 'BINGO'[intdiv($row->selected_number-1,15)] }}-{{ $row->selected_number }}</td><td>₱{{ number_format($row->stake_cents/100,2) }}</td><td>₱{{ number_format($row->payout_cents/100,2) }}</td><td><span class="state-tag {{ $row->state !== 'settled' ? 'pending' : ($row->payout_cents > 0 ? 'approved' : 'rejected') }}">{{ $row->state !== 'settled' ? 'PENDING' : ($row->payout_cents > 0 ? 'WON' : 'LOST') }}</span></td><td>{{ $row->created_at }}</td></tr>
    @empty
<tr><td colspan="7" class="empty-table">No Lucky Ball bets match these filters.</td></tr>@endforelse
  </tbody></table></div>{{ $sideItems->links() }}
</section>
