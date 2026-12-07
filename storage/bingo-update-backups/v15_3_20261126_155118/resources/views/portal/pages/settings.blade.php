<div class="stats-strip settings-snapshot">
  <div><span>Card price</span><strong>₱{{ number_format($settingValues['card_price_cents']/100,4) }}</strong></div>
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
     <input type="hidden" name="next_pattern" value="all">
     <div class="hierarchy-note"><b>Six winning patterns every round</b><p>All six patterns are eligible: Corners, Line, X, Checkered, Plus and Blackout. Each has a separate share of the displayed prize pool. A round continues through all 75 fair ball calls, even if nobody bought a card. No fabricated cash winners.</p></div>
   </div>
 </section>
 <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">FINANCIAL CONFIGURATION</span><h2>Prize pools and agent pool</h2></div></div>
   <p class="panel-description">Percentages are stored to two decimal places. For new rounds, the card pool is distributed across six patterns. The remaining card stakes cover the agent commission budget and company retained share. Lucky Ball side-bet pool is calculated separately. Legacy low-pool bonus fields apply only to older one-pattern rounds.</p>
   <div class="form-vertical">
     <label>Main card prize pool (%)<input name="prize_pool_percent" type="number" min="0" max="95" step="0.01" value="{{ old('prize_pool_percent',number_format($settingValues['prize_pool_bp']/100,2,'.','')) }}" required></label>
     <label>Agent commission pool (%)<input name="commission_pool_percent" type="number" min="0" max="20" step="0.01" value="{{ old('commission_pool_percent',number_format($settingValues['commission_pool_bp']/100,2,'.','')) }}" required></label>
     <label>Lucky Ball side-bet prize pool (%)<input name="side_pool_percent" type="number" min="0" max="95" step="0.01" value="{{ old('side_pool_percent',number_format($settingValues['side_pool_bp']/100,2,'.','')) }}" required></label>
     <div class="hierarchy-note"><b>Published low-pool policy</b><p>For a round below the published pattern-prize threshold, 20 balls are drawn. A disclosed portion of paid card stakes is held in a separate rolling bonus reserve. Once the reserve can fully fund a fixed bonus, one participating card is selected uniformly to receive a real Bonus Win. A sole card wins that funded bonus automatically. A Bonus Win is NOT a Bingo pattern or blackout win; there is no selection based on player identity. Bonus allocation plus agent commission must leave at least 15% for the company; the remainder stays with the company before expenses.</p></div>
     <label>Minimum card stakes for pattern prizes (centavos)<input name="minimum_pool_stake_cents" type="number" min="0" max="100000000" step="100" value="{{ old('minimum_pool_stake_cents',$settingValues['minimum_pool_stake_cents']) }}" required><small>10000 = ₱100; 0 = all rounds eligible</small></label>
     <label>Low-pool bonus reserve allocation (%)<input name="low_pool_bonus_percent" type="number" min="0" max="95" step="0.01" value="{{ old('low_pool_bonus_percent',number_format($settingValues['low_pool_bonus_bp']/100,2,'.','')) }}" required></label>
     <label>Fixed Bonus Win prize (centavos)<input name="low_pool_bonus_prize_cents" type="number" min="100" max="10000000" step="100" value="{{ old('low_pool_bonus_prize_cents',$settingValues['low_pool_bonus_prize_cents']) }}" required><small>100 = ₱1.00. Awarded only once per eligible low-pool round when the rolling reserve is funded.</small></label>
     <div class="hierarchy-note"><b>Fair-play safeguard</b><p>Manual selection, pool settings, player bets and commissions are recorded in the audit log. Configure payout rules and verify compliance before enabling live-money use.</p></div>
     <button class="button-primary" type="submit">Save all game settings</button>
   </div>
 </section>
</div>
</form>
<div class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">LIVE ROUND</span><h2>Drawing controls</h2></div><a href="{{ route('portal.section','rounds') }}" class="button-outline">Open Game Rounds →</a></div><p class="panel-description">Switch between automatic and disclosed administrator-controlled draw modes on the Game Rounds page. Only a still-open betting period allows mode changes.</p></div>

<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">PLAYER COMMUNITY</span><h2>Chat moderation</h2></div></div>
 <p class="panel-description">Only authenticated player accounts can post chat messages. Simulated virtual participants are disabled and are not counted as real players or winners.</p>
 <a href="{{ route('portal.section', 'chat-moderation') }}" class="button-outline">Manage player chat</a>
</section>
