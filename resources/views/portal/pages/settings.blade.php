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

     <div class="form-two"><label>Legacy betting time (seconds)<input name="betting_seconds" type="number" min="30" max="300" step="1" value="{{ old('betting_seconds',$settingValues['betting_seconds']) }}" required></label><label>Legacy ball interval (seconds)<input name="draw_seconds" type="number" min="3" max="30" step="1" value="{{ old('draw_seconds',$settingValues['draw_seconds']) }}" required></label></div>
     <input type="hidden" name="next_pattern" value="all">
     <div class="hierarchy-note"><b>Six winning patterns every round</b><p>All six patterns are eligible: Corners, Line, X, Checkered, Plus and Blackout. All six share one protected reserve in v15 rounds. A round continues through all 75 fair ball calls, even if nobody bought a card. No fabricated cash winners.</p></div>
   </div>
 </section>
 <section class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">CURRENT BINGO RULES</span><h2>Versioned financial settings</h2></div></div>
   <p class="panel-description">Pattern prizes, single shared pool, Star Bonus limits, 70% RTP-related allocation, company and agent shares, and the Checkered cutoff are managed only in Game &amp; Prize Settings. Historic round settings remain frozen.</p>
   <a class="button-outline" href="{{ route('bingo.v15.settings') }}">Open Game &amp; Prize Settings</a>
   <p class="small-help">The form here updates only legacy-compatible configuration. New v15 rounds use the versioned financial settings, not the retired low-pool controls.</p>
   @foreach(['prize_pool_percent'=>number_format($settingValues['prize_pool_bp']/100,2,'.',''),'commission_pool_percent'=>number_format($settingValues['commission_pool_bp']/100,2,'.',''),'minimum_pool_stake_cents'=>$settingValues['minimum_pool_stake_cents'],'low_pool_bonus_percent'=>number_format($settingValues['low_pool_bonus_bp']/100,2,'.',''),'low_pool_bonus_prize_cents'=>$settingValues['low_pool_bonus_prize_cents']] as $field=>$value)
     <input type="hidden" name="{{ $field }}" value="{{ $value }}">
   @endforeach
   <button class="button-primary" type="submit">Save legacy-compatible timing and card price</button>
 </section>
</div>
</form>
<div class="panel-white"><div class="panel-title"><div><span class="portal-eyebrow">LIVE ROUND</span><h2>Drawing controls</h2></div><a href="{{ route('portal.section','rounds') }}" class="button-outline">Open Game Rounds →</a></div><p class="panel-description">Switch between automatic and disclosed administrator-controlled draw modes on the Game Rounds page. Only a still-open betting period allows mode changes.</p></div>

<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">PLAYER COMMUNITY</span><h2>Chat moderation</h2></div></div>
 <p class="panel-description">Only authenticated player accounts can post chat messages. Simulated virtual participants are disabled and are not counted as real players or winners.</p>
 <a href="{{ route('portal.section', 'chat-moderation') }}" class="button-outline">Manage player chat</a>
</section>
