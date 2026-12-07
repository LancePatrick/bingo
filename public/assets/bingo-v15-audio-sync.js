/* Optional source module. Bind to the existing verified server draw event stream. */
(function (global) {
  'use strict';
  function createAudioSync(options = {}) {
    let currentRound = null;
    let lastSpokenSequence = 0;
    let pageHidden = typeof document !== 'undefined' ? document.hidden : false;
    let pausedAtSequence = 0;
    const speak = typeof options.speak === 'function' ? options.speak : () => {};
    const cancel = typeof options.cancel === 'function' ? options.cancel : () => {};

    const onVisibility = () => {
      const hidden = !!document.hidden;
      if (hidden) {
        pageHidden = true;
        cancel();
        pausedAtSequence = lastSpokenSequence;
      } else {
        pageHidden = false;
        cancel();
        // When tab returns, outdated queued calls are dropped.
      }
    };
    if (typeof document !== 'undefined') document.addEventListener('visibilitychange', onVisibility);
    return {
      push(event) {
        if (!event || !Number.isInteger(event.roundId) || !Number.isInteger(event.sequence)) return;
        if (!Number.isInteger(event.ball) || event.ball < 1 || event.ball > 75) return;
        if (event.roundId !== currentRound) {
          cancel();
          currentRound = event.roundId;
          lastSpokenSequence = 0;
          pausedAtSequence = 0;
        }
        if (event.sequence <= lastSpokenSequence) return;
        const missed = event.sequence > lastSpokenSequence + 1;
        lastSpokenSequence = event.sequence;
        if (pageHidden || missed) {
          cancel();
          return;
        }
        speak(event.ball, event.sequence);
      },
      destroy() {
        cancel();
        if (typeof document !== 'undefined') document.removeEventListener('visibilitychange', onVisibility);
      },
      getState() { return { currentRound, lastSpokenSequence, pageHidden, pausedAtSequence }; },
    };
  }
  global.BingoV15AudioSync = { createAudioSync };
})(typeof window !== 'undefined' ? window : globalThis);
