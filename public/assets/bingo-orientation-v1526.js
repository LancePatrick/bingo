/* Bingo Interactive v15.26: presentation-only mobile rotation guidance.
 * Browser security prevents guaranteed programmatic rotation, especially on iOS.
 * No timers, game API calls, wallet handling, or wager logic are touched. */
(() => {
  'use strict';
  if (!document.body || !document.body.classList.contains('game-page')) return;
  if (document.getElementById('bingo-rotate-gate')) return;

  const gate = document.createElement('section');
  gate.id = 'bingo-rotate-gate';
  gate.className = 'bingo-rotate-gate';
  gate.setAttribute('role', 'region');
  gate.setAttribute('aria-label', 'Rotate device to play Bingo');
  gate.innerHTML = [
    '<div class="bingo-rotate-icon" aria-hidden="true"></div>',
    '<h2>Rotate to Landscape</h2>',
    '<p>Bingo game is designed for a widescreen view on mobile. Turn your phone sideways to continue playing.</p>',
    '<div class="bingo-rotate-actions">',
    '  <button type="button" id="bingo-try-landscape">Try Landscape Mode</button>',
    '  <a href="/wallet">Back to Wallet</a>',
    '  <span id="bingo-rotate-note" role="status" aria-live="polite"></span>',
    '</div>'
  ].join('');
  document.body.appendChild(gate);

  const trigger = document.getElementById('bingo-try-landscape');
  const note = document.getElementById('bingo-rotate-note');
  trigger.addEventListener('click', async () => {
    try {
      if (!screen.orientation || typeof screen.orientation.lock !== 'function') {
        note.textContent = 'Auto-rotate is not supported by this browser. Turn your phone sideways and enable Auto-Rotate in device settings.';
        return;
      }
      if (!document.fullscreenElement && typeof document.documentElement.requestFullscreen === 'function') {
        await document.documentElement.requestFullscreen();
      }
      await screen.orientation.lock('landscape');
      note.textContent = '';
    } catch (_) {
      note.textContent = 'Automatic rotation is unavailable here. Rotate your phone manually or enable Auto-Rotate in device settings.';
    }
  });
})();
