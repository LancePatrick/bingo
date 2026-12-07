(function (global) {
  'use strict';
  function state({pattern, hasWinner, allowed, roundState, ballsDrawn, cutoff}) {
    if (hasWinner) return 'winner';
    if (roundState === 'settled' || roundState === 'canceled') return 'closed';
    const limit = Number.isInteger(Number(cutoff)) && Number(cutoff) > 0 ? Number(cutoff) : 47;
    if (pattern === 'checkered' && roundState === 'drawing' && Number(ballsDrawn) >= limit) return 'closed';
    return allowed ? 'active' : 'upcoming';
  }
  global.BingoPatternStatus = { state };
  if (typeof module !== 'undefined' && module.exports) module.exports = { state };
})(typeof window !== 'undefined' ? window : globalThis);
