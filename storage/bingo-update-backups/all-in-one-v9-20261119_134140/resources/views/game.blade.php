@extends('layout')
@section('title', 'Play Bingo Interactive')
@section('body-class', 'game-page')
@section('content')
<main class="game-stage" id="game-app">
  <div class="stage-overlay"></div>
  <div class="game-shell">
    <header class="game-header">
      <div class="header-left"><a class="nav-icon" href="/wallet" aria-label="Wallet">◀</a><a class="game-logo" href="/"><span>✦</span> BINGO <small>INTERACTIVE</small></a></div>
      <div class="header-right"><span class="connection"><i></i><span id="connection">CONNECTING</span></span><a class="wallet-chip" href="/wallet"><span class="coin">●</span><span id="wallet">₱0.00</span><b>+</b></a><button class="nav-icon" id="music" type="button" title="Turn background music on" aria-pressed="false">♫</button><button class="nav-icon" id="sound" type="button" title="Toggle host voice" aria-pressed="true">🔊</button><a class="nav-icon" href="/my-bets" title="Bet history">☷</a><form action="/logout" method="post">@csrf<button class="nav-icon logout" title="Sign out">⏻</button></form></div>
    </header>
    <div class="game-content">
      <section class="game-primary">
        <div class="board-panel glass-panel">
          <div class="board-title"><div><span class="section-eyebrow">LIVE 75-BALL BINGO</span><h1>Numbers Board</h1></div><span class="board-hint">Called numbers light up automatically</span></div>
          <div id="board" class="number-grid" aria-label="Bingo called numbers board"></div>
        </div>
        <div class="patterns-head"><span>WINNING PATTERNS</span><span id="pattern-name">ACTIVE PATTERN</span></div>
        <div class="pattern-row" id="patterns"></div>
        <section class="mycards-panel glass-panel"><div class="section-heading"><div><span class="section-eyebrow">YOUR ACTIVE ENTRIES</span><h2>My Bingo Cards <span id="cardcount">(0)</span></h2></div><span class="cards-note">Auto-daub enabled ✓</span></div><div id="cards" class="card-list"><div class="no-cards">Choose cards below, then press <strong>PLAY</strong> to enter the round.</div></div></section>
        <div class="game-actions">
          <div class="action-counter"><span>CARDS TO BUY <small>₱1 MIN.</small></span><div><button id="minus" aria-label="Decrease quantity">−</button><strong id="qty">1</strong><button id="plus" aria-label="Increase quantity">+</button></div></div>
          <div class="action-total"><span>TOTAL BET</span><strong id="total">₱1.00</strong></div>
          <button id="play" class="play-button" disabled><span>✓</span> PLAY NOW</button>
          <button id="sideopen" class="side-button">✦ LUCKY BALL</button>
        </div>
      </section>
      <aside class="game-secondary">
        <div class="round-panels"><div class="round-status glass-panel"><span>ROUND <span id="round">#000</span></span><strong id="state">LOADING</strong><small id="time">Connecting...</small><i id="modeinfo">Automatic Draw</i></div><div class="last-call glass-panel"><span>LAST CALLED</span><strong id="last">—</strong><small id="drawn">0 balls drawn</small></div></div>
        <div class="draw-stage">
          <div class="host-container"><video class="host-video" autoplay muted loop playsinline preload="metadata" poster=""><source src="{{ asset('assets/host-transparent.webm') }}" type="video/webm"><source src="{{ asset('assets/host.mp4') }}" type="video/mp4"></video><span class="host-tag">BINGO HOST</span></div>
          <div class="machine-wrap" id="machine"><div class="called-tower" id="called-tower" aria-label="Recent drawn Bingo balls"></div><div class="machine-top"><div class="glass-drum"><div class="drum-reflection"></div><div class="ball-cloud" id="balls"></div><div class="machine-shaft"></div></div><div class="draw-chute"><div id="extracted" class="extracted-ball">★</div></div></div><div class="machine-neck"></div><div class="machine-foot"><div class="display-screen"><span>LAST DRAW</span><strong id="display-ball">—</strong></div></div></div>
        </div>
        <div class="announcer glass-panel"><span class="pulse-light"></span><div><small>NOW ANNOUNCING</small><strong id="announcement">Welcome to the Bingo stage</strong></div></div>
        <div class="draw-history glass-panel"><div><span>RECENT BALLS</span><small id="draw-count">0 / 75</small></div><div id="drawlist" class="recent-balls"><span class="muted">Waiting for first draw...</span></div></div>
        <div class="game-info glass-panel"><span>HOW IT WORKS · POOL POLICY</span><p>Betting opens for 60 seconds. A server-authorized numbered ball is called every 5 seconds. Pattern prizes require the published minimum card-stakes pool. Below that threshold, 20 random balls are called and standard pattern prizes are unavailable. A published share of card stakes enters a rolling bonus reserve. When the reserve fully funds the fixed cash Bonus Win, one purchased card is selected uniformly to receive it. If only one card is playing, that card receives the funded bonus. This is a separate bonus prize, not a Bingo pattern win. Eligible rounds award a share of the prize pool to winning cards.</p><div>Draw mode and every call are logged.</div></div>
      </aside>
    </div>
    <div class="game-bottom"><span>ENTERTAINMENT WITH AUDITED ROUNDS · BET RESPONSIBLY</span><div><a href="/wallet">Manual Load / Wallet</a><a href="/my-bets">Bet History</a></div></div>
  </div>
  <div class="side-modal hidden" id="side-modal" role="dialog" aria-modal="true" aria-labelledby="side-heading"><div class="modal-backdrop" id="sideclose"></div><div class="modal-body"><div class="modal-head"><h2 id="side-heading">Lucky Ball Side Bet</h2><button id="side-x">×</button></div><p>Predict the <strong>first ball</strong> drawn. If correct, you share the side-bet prize pool. One selection per round.</p><label>Choose a number (1–75)<input type="number" id="side-number" min="1" max="75" value="7"></label><div class="modal-cost">Entry <span id="side-price">₱1.00</span></div><button id="side-submit" class="main-button">Place Lucky Ball Bet</button><small id="side-placed"></small></div></div>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>
</main>
<audio id="bg-music" preload="none" loop playsinline aria-label="Original Bingo ambient stage music"><source src="{{ asset('assets/bingo-stage-loop.ogg') }}?v=8" type="audio/ogg"><source src="{{ asset('assets/bingo-stage-loop.mp3') }}?v=8" type="audio/mpeg"></audio>
<script src="{{ asset('assets/bingo.js') }}?v=8" defer></script>
@endsection
