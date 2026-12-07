<div class="stats-strip settings-snapshot">
  <div><span>Card price</span><strong>₱{{ number_format($settingValues['card_price_cents']/100,2) }}</strong></div>
  <div><span>Betting window</span><strong>{{ $settingValues['betting_seconds'] }}s</strong></div>
  <div><span>Ball interval</span><strong>{{ $settingValues['draw_seconds'] }}s</strong></div>
  <div><span>Current draw</span><strong>{{ $activeRound ? strtoupper($activeRound->mode) : 'AUTOMATIC' }}</strong></div>
</div>
<form method="post" action="/admin/settings" class="settings-form" data-confirm="Save these settings for future rounds? Existing rounds will keep their original settings.">
@csrf
<div class="portal-columns">
 <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">BINGO ENGINE</span><h2>Round timing and card pricing</h2></div><span class="tiny-tag">Future rounds only</span></div>
   <p class="panel-description">Changes apply to the next round. Active player bets, pool snapshots and drawn balls are not changed.</p>
   <div class="form-vertical">
     <label>Card price (centavos, minimum ₱1.00)<input name="card_price_cents" type="number" min="100" max="100000" step="1" value="{{ old('card_price_cents',$settingValues['card_price_cents']) }}" required><small>100 = ₱1.00</small></label>
     <label>Lucky Ball side-bet price (centavos)<input name="side_price_cents" type="number" min="100" max="100000" step="1" value="{{ old('side_price_cents',$settingValues['side_price_cents']) }}" required></label>
     <div class="form-two"><label>Betting time (seconds)<input name="betting_seconds" type="number" min="30" max="300" step="1" value="{{ old('betting_seconds',$settingValues['betting_seconds']) }}" required></label><label>Ball interval (seconds)<input name="draw_seconds" type="number" min="3" max="30" step="1" value="{{ old('draw_seconds',$settingValues['draw_seconds']) }}" required></label></div>
     <label>Next-round winning pattern<select name="next_pattern" required>
      @foreach(['rotate'=>'Rotate automatically','corners'=>'4 Corners','line'=>'Straight line','x'=>'X Pattern','checkered'=>'Checkered','plus'=>'Plus / Cross','blackout'=>'Blackout'] as $key=>$value)
        <option value="{{ $key }}" @selected(old('next_pattern',$settingValues['next_pattern'])===$key)>{{ $value }}</option>
      @endforeach
     </select></label>
   </div>
 </section>
 <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">FINANCIAL CONFIGURATION</span><h2>Prize pools and agent pool</h2></div></div>
   <p class="panel-description">Percentages are stored to two decimal places. The main card prize pool and commission pool must never exceed 100% combined. Lucky Ball pool applies to side-bet stakes separately.</p>
   <div class="form-vertical">
     <label>Main card prize pool (%)<input name="prize_pool_percent" type="number" min="0" max="95" step="0.01" value="{{ old('prize_pool_percent',number_format($settingValues['prize_pool_bp']/100,2,'.','')) }}" required></label>
     <label>Agent commission pool (%)<input name="commission_pool_percent" type="number" min="0" max="20" step="0.01" value="{{ old('commission_pool_percent',number_format($settingValues['commission_pool_bp']/100,2,'.','')) }}" required></label>
     <label>Lucky Ball side-bet prize pool (%)<input name="side_pool_percent" type="number" min="0" max="95" step="0.01" value="{{ old('side_pool_percent',number_format($settingValues['side_pool_bp']/100,2,'.','')) }}" required></label>
     <div class="hierarchy-note"><b>Fair-play safeguard</b><p>Manual selection, pool settings, player bets and commissions are recorded in the audit log. Configure payout rules and verify compliance before enabling live-money use.</p></div>
     <button class="button-primary" type="submit">Save all game settings</button>
   </div>
 </section>
</div>
</form>
<div class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">LIVE ROUND</span><h2>Drawing controls</h2></div><a href="{{ route('portal.section','rounds') }}" class="button-outline">Open Game Rounds →</a></div><p class="panel-description">Switch between automatic and disclosed administrator-controlled draw modes on the Game Rounds page. Only a still-open betting period allows mode changes.</p></div>
