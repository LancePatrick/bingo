@include('portal.partials.period-summary',['summaryLabel'=>'Recorded bets','summaryAmounts'=>$betPeriodSummary])
@include('portal.partials.bet-source-totals')
<div class="stat-grid stat-grid-report">
  <div class="stat"><span>Cards purchased</span><strong>{{ number_format($cardCount) }}</strong><small>{{ $sideCount }} Archived side-bet entries</small></div>
  <div class="stat"><span>Filtered total stakes</span><strong>₱{{ number_format(($cardStake + $sideStake)/100,4) }}</strong><small>Cards ₱{{ number_format($cardStake/100,4) }} · Side ₱{{ number_format($sideStake/100,4) }}</small></div>
  <div class="stat"><span>Cash prizes + Bonus Wins + legacy rebates</span><strong>₱{{ number_format(($cardWon + $sideWon + $cardRebated + $cardBonusWon)/100,4) }}</strong><small>Approved round settlements</small></div>
  <div class="stat"><span>Game refunds recorded</span><strong>₱{{ number_format($refundPaid/100,4) }}</strong><small>Only linked wallet refund credits</small></div>
  <div class="stat"><span>Stakes less payouts</span><strong>₱{{ number_format(($cardStake+$sideStake-$cardWon-$sideWon-$cardRebated-$cardBonusWon-$refundPaid)/100,4) }}</strong><small>Before agent commission and other expenses</small></div>
</div>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">COMPLETE BET TRACKING</span><h2>Bet history & transaction filters</h2></div><span class="tiny-tag">Dates use Asia/Manila</span></div>
  @include('portal.partials.report-filters',['search'=>true,'betSourceFilter'=>true,'agentFilter'=>true,'roundFilter'=>true,'statusChoices'=>['win'=>'Won','lose'=>'Lost','bonus'=>'Bonus Win','rebate'=>'Legacy Rebate','pending'=>'Pending','refund'=>'Refunded'],'exportType'=>'cards'])
  <p class="small-help">CSV export downloads the card-bet table with the currently selected filters. Use the separate Historical side bet export for side bets.</p>
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">MAIN GAME</span><h2>Bingo card bet report</h2></div><span class="tiny-tag">{{ $cardCount }} matching cards</span></div>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Card / Round</th><th>Player</th><th>Pattern</th><th>Stake</th><th>Result</th><th>Win</th><th>Bonus Win</th><th>Legacy rebate</th><th>Placed at</th></tr></thead><tbody>
    @forelse($items as $row)<tr><td><b>#{{ $row->id }}</b><small>Round #{{ $row->round_id }}</small></td><td><strong>{{ $row->player_name }}</strong><small>{{ $row->player_email }}</small></td><td>{{ strtoupper($row->pattern) }}</td><td>₱{{ number_format($row->price_cents/100,4) }}</td><td><span class="state-tag {{ $row->state !== 'settled' ? 'pending' : ($row->winner || $row->bonus_prize_cents>0 || $row->rebate_cents>0 ? 'approved' : 'rejected') }}">{{ $row->state !== 'settled' ? 'PENDING' : ($row->cancelled_at ? 'REFUNDED' : ($row->winner ? 'WON' : ($row->bonus_prize_cents>0 ? 'BONUS WIN' : ($row->rebate_cents>0 ? 'LEGACY REBATE' : 'LOST')))) }}</span></td><td>₱{{ number_format(($row->win_cents ?? 0)/100,4) }}</td><td>₱{{ number_format(($row->bonus_prize_cents ?? 0)/100,4) }}</td><td>₱{{ number_format(($row->rebate_cents ?? 0)/100,4) }}</td><td>{{ $row->created_at }}</td></tr>
    @empty
<tr><td colspan="9" class="empty-table">No card bets match these filters.</td></tr>@endforelse
  </tbody></table></div>{{ $items->links() }}
</section>
<section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">SIDE BETS</span><h2>Archived side bet report</h2></div><a class="button-outline" href="{{ route('reports.export',array_merge(['type'=>'sides'],request()->only('from','to','q','round','status','agent_id','bet_source'))) }}">↓ Export archived side-bet CSV</a></div>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Round</th><th>Player</th><th>Ball</th><th>Stake</th><th>Win</th><th>Result</th><th>Placed at</th></tr></thead><tbody>
    @forelse($sideItems as $row)<tr><td>#{{ $row->round_id }}</td><td><b>{{ $row->player_name }}</b><small>{{ $row->player_email }}</small></td><td>{{ 'BINGO'[intdiv($row->selected_number-1,15)] }}-{{ $row->selected_number }}</td><td>₱{{ number_format($row->stake_cents/100,4) }}</td><td>₱{{ number_format($row->payout_cents/100,4) }}</td><td><span class="state-tag {{ $row->state !== 'settled' ? 'pending' : ($row->payout_cents > 0 ? 'approved' : 'rejected') }}">{{ $row->state !== 'settled' ? 'PENDING' : ($row->cancelled_at ? 'REFUNDED' : ($row->payout_cents > 0 ? 'WON' : 'LOST')) }}</span></td><td>{{ $row->created_at }}</td></tr>
    @empty
<tr><td colspan="7" class="empty-table">No Archived side bets match these filters.</td></tr>@endforelse
  </tbody></table></div>{{ $sideItems->links() }}
</section>

<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">VERIFIED REFUNDS</span><h2>Bingo round refund transactions</h2></div><a class="button-outline" href="{{ route('reports.export',array_merge(['type'=>'refunds'],request()->only('from','to','q','round','agent_id','bet_source'))) }}">Export Refund CSV</a></div>
 <p class="small-help">Only positive game-refund credits in the wallet ledger appear below. A LOST bet or rejected withdrawal is not a Bingo refund. References must identify the original round.</p>
 <div class="table-scroll"><table class="portal-table"><thead><tr><th>Transaction</th><th>Player</th><th>Type</th><th>Credited</th><th>Wallet reference</th><th>Credited at</th></tr></thead><tbody>
 @forelse($refundItems as $refund)
 <tr><td>#{{ $refund->id }}</td><td>{{ $refund->player_name }}<small>{{ $refund->player_email }}</small></td><td>{{ strtoupper(str_replace('_',' ',$refund->kind)) }}</td><td class="plus-money">₱{{ number_format($refund->delta_cents/100,4) }}</td><td><small>{{ $refund->reference }}</small></td><td>{{ $refund->created_at }}</td></tr>
 @empty <tr><td colspan="6" class="empty-table">No recorded Bingo refunds for these filters.</td></tr> @endforelse
 </tbody></table></div>{{ $refundItems->links() }}
</section>
