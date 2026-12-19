@extends('layout')
@section('title', 'Play Bingo Interactive')
@section('body-class', 'game-page')
@section('content')
<main class="game-stage" id="game-app" data-local-exhibition="{{ app()->environment('local','testing') && in_array(request()->getHost(), ['127.0.0.1','localhost'], true) ? '1' : '0' }}" data-bot-mode="{{ config('bingo.bots_enabled') ? '1' : '0' }}" data-admin-preview="{{ auth()->user()?->role === 'admin' ? '1' : '0' }}" data-call-audio-base="{{ asset('assets/calls') }}">
  <div class="stage-overlay"></div>
  <div class="game-shell">
    <header class="game-header">
      <div class="header-left"><a class="nav-icon" href="/wallet" aria-label="Wallet">&#9664;</a><a class="game-logo" href="/"><span>&#10022;</span> BINGO <small>INTERACTIVE</small></a></div>
      <div class="header-right"><span class="connection"><i></i><span id="connection">CONNECTING</span></span><a class="wallet-chip" href="/wallet"><span class="coin">&#8369;</span><span id="wallet">&#8369;{{ number_format(($initialWalletCents ?? 0) / 100, 2) }}</span><b>+</b></a><button class="nav-icon" id="music" type="button" title="Turn background music on" aria-pressed="false">&#9835;</button><button class="nav-icon" id="sound" type="button" title="Toggle host voice" aria-pressed="true">&#128266;</button><a class="nav-icon" href="/notifications" title="Notifications">&#9827;</a><a class="nav-icon" href="{{ route('account.profile') }}" title="My Account" aria-label="My Account">&#9881;</a><button class="nav-icon" id="round-result-button" type="button" title="Last Round Winners" aria-label="Last Round Winners" aria-controls="result-modal" aria-haspopup="dialog" disabled><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M8.5 10.5l1.5 1.5 3-3M8.5 16h7"/></svg></button><a class="nav-icon" href="/my-bets" title="Bet history">&#9783;</a><form action="/logout" method="post">@csrf<button class="nav-icon logout" title="Sign out">&#9211;</button></form></div>
    </header>
    <div class="game-content">
      <section class="game-primary">
        <div class="board-panel glass-panel">
          <div class="board-title"><div><span class="section-eyebrow">LIVE 75-BALL BINGO</span><h1>Numbers Board</h1></div><span class="board-hint">Called numbers light up automatically</span></div>
          <div id="board" class="number-grid" aria-label="Bingo called numbers board"></div>
        </div>
        <div class="patterns-head"><span>WINNING PATTERNS</span><span id="pattern-name">ACTIVE PATTERN</span></div>
        <div class="pattern-row" id="patterns"></div>
        <section class="mycards-panel glass-panel"><div class="section-heading"><div><span class="section-eyebrow">YOUR ACTIVE ENTRIES</span><h2>My Bingo Cards <span id="cardcount">(0)</span></h2></div><span class="cards-note">Auto-daub enabled &#10003;</span></div><div id="cards" class="card-list"><div class="no-cards">Choose cards below, then press <strong>PLAY</strong> to enter the round.</div></div></section>
        <p class="game-live-error" id="live-error" role="alert" hidden></p>
        <div class="game-actions">
          <div class="action-counter"><span>CARDS TO BUY <small>&#8369;1 MIN.</small></span><div><button id="minus" aria-label="Decrease quantity">&#8722;</button><strong id="qty">1</strong><button id="plus" aria-label="Increase quantity">+</button></div></div>
          <div class="action-total"><span>TOTAL BET</span><strong id="total">&#8369;1.00</strong></div>
          <button id="play" class="play-button" disabled><span>&#10003;</span> PLAY NOW</button>
          <div class="star-bonus-pill" title="Star bonuses require a called starred number and funded bonus budget">&#9733; STAR BONUS</div>
        </div>
        <p class="game-play-status" id="play-status" role="status" hidden></p>
      </section>
      <aside class="game-secondary">
        <div class="round-panels"><div class="round-status glass-panel"><span>ROUND <span id="round">&#8212;</span></span><strong id="state">CONNECTING</strong><small id="time">Waiting for server</small><i id="modeinfo">Automatic Draw</i></div><div class="last-call glass-panel"><span>LAST CALLED</span><strong id="last">&#8212;</strong><small id="drawn">0 balls drawn</small></div></div>
        <div class="draw-stage">
          <div class="host-container"><video class="host-video" autoplay muted loop playsinline preload="auto" poster=""><source src="{{ asset('assets/host-transparent.webm') }}" type="video/webm"><source src="{{ asset('assets/host.mp4') }}" type="video/mp4"></video><span class="host-tag">BINGO HOST</span></div>
          <div class="machine-wrap" id="machine"><div class="called-tower" id="called-tower" aria-label="Recent drawn Bingo balls"></div><div class="machine-top"><div class="glass-drum"><div class="drum-reflection"></div><div class="ball-cloud" id="balls"></div><div class="machine-shaft"></div></div><div class="draw-chute"><div id="extracted" class="extracted-ball">&#9733;</div></div></div><div class="machine-neck"></div><div class="machine-foot"><div class="display-screen"><span>LAST DRAW</span><strong id="display-ball">&#8212;</strong></div></div></div>
        </div>
        <div class="announcer glass-panel"><span class="pulse-light"></span><div><small>NOW ANNOUNCING</small><strong id="announcement">Welcome to the Bingo stage</strong></div></div>
        <div class="draw-history glass-panel"><div><span>RECENT BALLS</span><small id="draw-count">0 / 75</small></div><div id="drawlist" class="recent-balls"><span class="muted">Waiting for first draw...</span></div></div>
        <div class="draw-history glass-panel real-winners-panel"><div><span>WINNERS</span><small>Current round</small></div><div id="verified-winners" class="verified-winners"><span class="muted">No confirmed wins yet.</span></div></div>
        @if(auth()->user()->role === 'admin' && app()->environment('local','testing'))
        <div class="draw-history glass-panel" id="admin-preview-panel" hidden>
          <div><span>RESULTS </span><small></small></div>
          <div id="admin-preview-results" class="admin-preview-results"></div>
        </div>
        @endif
        <div class="chat-dock" id="chat-dock">
          <button type="button" id="chat-toggle" class="chat-fab" aria-expanded="false" aria-controls="chat-panel" aria-label="Open Bingo live chat" title="Players Chat">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.6 7.6 0 0 1-8.2 7.6 9.4 9.4 0 0 1-3.2-.7L4 20l1.6-4.1a7.5 7.5 0 1 1 14.4-4.4Z"/><path d="M8.2 11.6h7.6M8.2 14.5H13"/></svg>
            <span class="chat-fab-label">Live Chat</span><span id="chat-unread" class="chat-unread" hidden>0</span>
          </button>
          <section class="game-chat glass-panel chat-flyout" id="chat-panel" aria-label="Live Bingo players chat">
          <div class="chat-heading"><div><span class="section-eyebrow">LIVE COMMUNITY</span><h2>Players Chat</h2></div><small>Real registered players only</small></div>
          <div id="chat-messages" class="chat-messages" aria-live="polite"><p>Connect to read the chat...</p></div>
          @if(auth()->user()->role === 'player')
          <form id="chat-form" class="chat-compose"><input id="chat-text" name="message" maxlength="240" placeholder="Type a message..." autocomplete="off" required><button type="submit">Send</button></form>
          @else <p class="chat-readonly">Admin preview &#183; read only</p> @endif
          </section>
        </div>
        <div class="game-info glass-panel"><span>HOW IT WORKS &#183; PRIZE POOLS</span><p>Every round begins on schedule, even with no purchases. Betting lasts 60 seconds and one numbered ball is drawn every 3 seconds until all 75 balls have been called. Each new round uses one shared prize pool. The pattern amounts are configurable; funded qualifying cards enter a 1% starting chance that increases with the pool, up to the published maximum. Checkered must complete by ball 47. Each purchased card has an independent 50% chance of containing one glowing Star Bonus square. A Star Bonus pays only if its marked number is called and the funded bonus budget can cover the award. Cash winnings are credited only after verified settlement.</p><div>Every drawn number, prize and wallet transaction is recorded.</div></div>
      </aside>
    </div>
    <div class="game-bottom"><span>ENTERTAINMENT WITH AUDITED ROUNDS &#183; BET RESPONSIBLY</span><div><a href="/wallet">Manual Load / Wallet</a><a href="/my-bets">Bet History</a></div></div>
  </div>
  <div class="result-modal hidden" id="result-modal" role="dialog" aria-modal="true" aria-labelledby="result-title">
    <div class="result-scrim" id="result-dismiss"></div>
    <div class="result-body"><button type="button" id="result-close" aria-label="Close result">&#215;</button><span class="section-eyebrow">OFFICIAL SETTLEMENT</span><h2 id="result-title">Bingo Winners</h2><div id="result-winners" class="result-winners"></div><button type="button" class="result-done" id="result-done">Close results</button></div>
  </div>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>
</main>
<audio id="bg-music" preload="none" loop playsinline aria-label="Bouncy Groove looping Bingo background music"><source src="{{ asset('assets/bouncy-groove.mp3') }}?v=10" type="audio/mpeg"></audio>
<link rel="stylesheet" href="{{ asset('assets/bingo-v15-live.css') }}?v=15_11">
<script src="{{ asset('assets/bingo-pattern-status.js') }}?v=15_11" defer></script>
<script src="{{ asset('assets/bingo.js') }}?v=15_11" defer></script>
<script src="{{ asset('assets/bingo-live-controller.js') }}?v=wake_voice_6" defer></script>
<script src="{{ asset('assets/bingo-community.js') }}?v=15_11" defer></script>
@if(auth()->user()->role === 'admin' && app()->environment('local','testing'))
<script src="{{ asset('assets/bingo-admin-sample-results.js') }}?v=15_12" defer></script>
@endif
<link rel="stylesheet" href="{{ asset('assets/bingo-current-round-winners.css') }}?v=15_15">
<script src="{{ asset('assets/bingo-current-round-winners.js') }}?v=15_16" defer></script>
<link rel="stylesheet" href="{{ asset('assets/bingo-v15-live-results.css') }}?v=15_16">
<link rel="stylesheet" href="{{ asset('assets/bingo-family-result-cards.css') }}?v=15_26_force_botfix">
<script src="{{ asset('assets/bingo-v15-live-results.js') }}?v=15_26_force_botfix&amp;round_result_button=2" defer></script>
<link rel="stylesheet" href="{{ asset('assets/bingo-v15-example-cards.css') }}?v=15_19">
<script src="{{ asset('assets/bingo-v15-example-cards.js') }}?v=15_19" defer></script>

<link rel="stylesheet" href="{{ asset('assets/bingo-mobile-compact.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('assets/bingo-round-result-header.css') }}?v=1&amp;chat_v2=1">
@endsection