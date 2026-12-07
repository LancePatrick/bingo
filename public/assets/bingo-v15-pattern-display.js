/* Optional source module; no paid winner without a verified current-round record. */
(function (global) {
  'use strict';
  const patterns = ['corners', 'line', 'x', 'checkered', 'plus', 'blackout'];
  function chooseWinners(currentRoundId, verifiedWinners) {
    const result = new Map();
    for (const winner of Array.isArray(verifiedWinners) ? verifiedWinners : []) {
      if (Number(winner?.round_id) !== Number(currentRoundId)) continue;
      if (winner?.verified !== true || winner?.paid !== true || !(Number(winner.prize_cents) > 0)) continue;
      const pattern = String(winner.pattern || '');
      if (!patterns.includes(pattern)) continue;
      if (!result.has(pattern)) result.set(pattern, []);
      result.get(pattern).push(winner);
    }
    return result;
  }
  function render(container, currentRoundId, verifiedWinners, prizeCents) {
    if (!container) return;
    const won = chooseWinners(currentRoundId, verifiedWinners);
    const fragment = document.createDocumentFragment();
    for (const key of patterns) {
      const winners = won.get(key) || [];
      const card = document.createElement('section');
      card.className = 'bingo-v15-pattern ' + (winners.length ? 'winner-confirmed' : 'winner-active');
      const title = document.createElement('strong'); title.textContent = key.toUpperCase();
      const state = document.createElement('span'); state.textContent = winners.length ? 'HAVE A WINNER' : 'ACTIVE';
      const prize = document.createElement('span');
      const amount = prizeCents?.[key];
      prize.textContent = Number.isSafeInteger(amount) && amount >= 0
        ? new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(amount / 100)
        : 'PRIZE UNAVAILABLE';
      card.append(title, state, prize);
      for (const w of winners) {
        const name = document.createElement('small');
        name.textContent = String(w.player_name || 'Winner');
        card.append(name);
      }
      fragment.append(card);
    }
    container.replaceChildren(fragment);
  }
  global.BingoV15PatternDisplay = { chooseWinners, render };
})(typeof window !== 'undefined' ? window : globalThis);
