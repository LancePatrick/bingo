<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Bingo Settings — Admin</title>
  <style>
    :root{font-family:Inter,ui-sans-serif,system-ui,Arial;color:#17314c;background:#f4f8fb}
    *{box-sizing:border-box} body{margin:0}.wrap{max-width:1160px;margin:auto;padding:32px 20px 60px}
    .top{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
    h1{font-size:28px;letter-spacing:-.04em;margin:6px 0} h2{font-size:17px;margin:0 0 14px}
    .muted{color:#657c94;font-size:13px;line-height:1.5}a{color:#236bbb;text-decoration:none}
    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px;margin:20px 0}
    .panel{background:white;border:1px solid #dae6ee;border-radius:16px;padding:20px;box-shadow:0 3px 11px #15334a09}
    .summary{background:linear-gradient(120deg,#f0faff,#e4f7ef);border-color:#bfdfd9}
    .value{font-weight:800;font-size:28px;letter-spacing:-.04em;margin:5px 0}
    .badge{display:inline-block;font-size:11px;font-weight:700;letter-spacing:.05em;color:#166341;background:#d8f4e6;padding:6px 9px;border-radius:7px}
    label{display:block;font-size:12px;font-weight:650;color:#587089;margin:12px 0 5px}
    input{font:inherit;width:100%;border:1px solid #cbdce7;border-radius:9px;padding:11px 12px;background:#fff;color:#15314f}
    input:focus{outline:2px solid #a9d9f2;outline-offset:1px}
    .mini{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 12px}
    .save{border:0;background:#165f9f;color:#fff;border-radius:10px;padding:13px 22px;font-weight:700;cursor:pointer}
    .error{border-radius:10px;padding:12px;background:#fff0f0;color:#9e3535}.notice{border-radius:10px;padding:12px;background:#eaf5ff;color:#1c588a}
    table{border-collapse:collapse;width:100%;font-size:13px} th,td{border-bottom:1px solid #e8eef3;text-align:left;padding:10px 4px} th{color:#6b8196}
    @media(max-width:480px){.mini{grid-template-columns:1fr}.wrap{padding:22px 12px}}
  </style>
</head>
<body>
<div class="wrap">
  <div class="top"><div><div class="muted">ADMIN CONSOLE / BINGO INTERACTIVE</div><h1>Game &amp; Prize Settings</h1></div><a href="{{ url('/dashboard') }}">Back to dashboard</a></div>
  <div class="grid">
    <section class="panel summary"><div class="muted">Shared prize pool (verified live balance)</div>      <p class="muted"><a href="{{ route('bingo.v15.pool.report') }}">View detailed pool accounting report</a> Â· ONE total pool, RTP/Star sources, and pattern payouts</p>
      @if($balance['connected'])
        <div class="value">₱{{ number_format($balance['available_cents']/100, 2) }}</div><span class="badge">CONNECTED</span>
      @else
        <div class="value" style="font-size:23px">Not connected</div><div class="muted">Balance will appear after the actual shared-pool storage is mapped. Prize targets are not the funded balance.</div>
      @endif
    </section>
    <section class="panel"><div class="muted">Saved rules version</div><div class="value">{{ $record['version'] }}</div><div class="muted">{{ $record['persisted'] ? 'Versioned settings saved' : 'Showing default values (not yet saved)' }}</div></section>
    <section class="panel"><div class="muted">Bonus feature</div><div class="value" style="font-size:23px">Star Bonus</div><span class="badge">ENABLED FOR NEW ROUNDS</span><p class="muted">The former side bet is excluded from this module. Historical audit rows are preserved.</p></section>
  </div>
  @if(!$ready)<p class="error">Settings migration has not been run yet. Editing is disabled until the tables exist.</p>@endif
  @if(session('status'))<p class="notice">{{ session('status') }}</p>@endif
  @if(session('pool_allocation_warning'))<p class="notice">{{ session('pool_allocation_warning') }}</p>@endif
  @if($errors->any())<div class="error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
  <form action="{{ route('bingo.v15.settings.update') }}" method="post">@csrf
    <div class="grid">
      <section class="panel"><h2>Editable pattern prizes</h2><p class="muted">Pesos per winning pattern. Default Checkered: ₱500, cutoff at ball #47.</p>
        @foreach(['corners'=>'4 Corners','line'=>'Straight Line','x'=>'X Pattern','checkered'=>'Checkered','plus'=>'Plus / Cross','blackout'=>'Blackout'] as $key=>$name)
          <div class="mini"><div><label for="prize-{{ $key }}">{{ $name }} (₱)</label><input id="prize-{{ $key }}" name="prizes[{{ $key }}]" inputmode="decimal" value="{{ old('prizes.'.$key, number_format($rules['prizes_cents'][$key]/100, 2, '.', '')) }}" required></div><div><label for="winners-{{ $key }}">Max winners</label><input id="winners-{{ $key }}" name="pattern_max_winners[{{ $key }}]" type="number" min="1" max="20" value="{{ old('pattern_max_winners.'.$key, $rules['pattern_max_winners'][$key]) }}" required></div></div>
        @endforeach
      </section>
      <section class="panel"><h2>Allocation percentages</h2><p class="muted">All four allocations must add up to exactly 100%.</p>
        @foreach(['rtp_budget_bp'=>'RTP-related budget','company_bp'=>'Company','agent_pool_bp'=>'Agent','base_pool_bp'=>'Base pool contribution'] as $key=>$name)
          <label for="alloc-{{ $key }}">{{ $name }} (%)</label><input id="alloc-{{ $key }}" name="allocation[{{ $key }}]" inputmode="decimal" value="{{ old('allocation.'.$key, number_format($rules['allocation'][$key]/100, 2, '.', '')) }}" required>
        @endforeach
      </section>
      <section class="panel"><h2>Star Bonus</h2><p class="muted">Only eligible called Star numbers receive funded rewards. Unspent RTP goes into the shared pool.</p>
        <label for="star-max">Maximum Star Bonus allocation (% of RTP budget)</label><input id="star-max" name="star_max_percent" type="number" min="0" max="100" value="{{ old('star_max_percent', $rules['allocation']['star_max_percent_of_rtp_budget']) }}" required>
      </section>
      <section class="panel"><h2>Cascading agent commission</h2><p class="muted">Default L1: 10%. Parent retention must be at least one percentage point.</p>
        @foreach(['level1_default_bp'=>'L1 default','level1_max_bp'=>'L1 maximum','minimum_parent_margin_bp'=>'Parent minimum retention'] as $key=>$name)
          <label for="comm-{{ $key }}">{{ $name }} (%)</label><input id="comm-{{ $key }}" name="commission[{{ $key }}]" inputmode="decimal" value="{{ old('commission.'.$key, number_format($rules['commission'][$key]/100, 2, '.', '')) }}" required>
        @endforeach
      </section>
      <section class="panel"><h2>Win chance &amp; draw timing</h2><p class="muted">Eligibility depends on a funded prize and a valid drawn card; no unfunded payout.</p>
        @foreach(['initial_bp'=>'Initial chance','increase_bp_per_funded_prize_multiple'=>'Increase per funded prize multiple','maximum_bp'=>'Maximum chance'] as $key=>$name)
          <label for="prob-{{ $key }}">{{ $name }} (%)</label><input id="prob-{{ $key }}" name="probability[{{ $key }}]" inputmode="decimal" value="{{ old('probability.'.$key, number_format($rules['probability'][$key]/100, 2, '.', '')) }}" required>
        @endforeach
        <div class="mini"><div><label for="betting-time">Betting window (seconds)</label><input id="betting-time" name="betting_seconds" type="number" min="30" max="300" value="{{ old('betting_seconds', $rules['betting_seconds']) }}" required></div><div><label for="draw-interval">Seconds per ball</label><input id="draw-interval" name="draw_interval_seconds" type="number" min="1" max="60" value="{{ old('draw_interval_seconds', $rules['draw_interval_seconds']) }}" required></div><div><label for="cutoff">Checkered ball cutoff</label><input id="cutoff" name="checkered_last_eligible_ball" type="number" min="1" max="75" value="{{ old('checkered_last_eligible_ball', $rules['checkered_last_eligible_ball']) }}" required></div></div>
      </section>
    </div>
    <div class="panel"><label for="reason">Reason for settings change (audit history)</label><input id="reason" name="reason" maxlength="500" placeholder="Example: Update pattern prizes for next event"><p class="muted">Versioned rules apply only to newly created rounds. Existing rounds retain their original prize and commission snapshots.</p><button class="save" type="submit" @disabled(!$ready)>Save versioned settings</button></div>
  </form>
  <section class="panel" style="margin-top:18px"><h2>Settings change history</h2>
    <table><thead><tr><th>Version</th><th>Changed by user #</th><th>Recorded</th><th>Reason</th></tr></thead><tbody>
      @forelse($history as $row)<tr><td>{{ $row->version }}</td><td>{{ $row->actor_user_id }}</td><td>{{ $row->created_at }}</td><td>{{ $row->reason }}</td></tr>
      @empty<tr><td colspan="4" class="muted">No settings changes recorded yet.</td></tr>@endforelse
    </tbody></table>
  </section>
</div>
</body>
</html>
