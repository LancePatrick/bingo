/* Bingo v15.31: read-only generic load activity notifications for logged-in users. */
(() => {
  'use strict';
  const script = document.currentScript;
  const role = script?.dataset.role || '';
  const host = document.querySelector('.portal-topbar .topbar-actions')
    || document.querySelector('.customer-top nav')
    || document.querySelector('.game-header .header-right');
  if (!host || !['admin', 'agent', 'player'].includes(role)) return;

  const storeKey = 'bingo.v1531.loadActivity.cursor';
  let cursor = null;
  try {
    const saved = sessionStorage.getItem(storeKey);
    if (saved !== null && /^\d+$/.test(saved)) cursor = Number(saved);
  } catch (_) { /* private-browsing storage may be blocked */ }
  let inflight = false;
  let unread = 0;
  const seen = [];

  const trigger = document.createElement('button');
  trigger.type = 'button';
  trigger.className = 'bingo-load-notice-trigger';
  trigger.setAttribute('aria-label', 'Load activity notifications');
  trigger.setAttribute('aria-expanded', 'false');
  trigger.title = 'Load activity';
  trigger.textContent = '🔔';
  const count = document.createElement('span');
  count.className = 'bingo-load-notice-count';
  count.hidden = true;
  trigger.append(count);
  host.insertBefore(trigger, host.firstChild);

  const panel = document.createElement('section');
  panel.className = 'bingo-load-notice-panel';
  panel.hidden = true;
  panel.setAttribute('aria-label', 'Recent load activity');
  const title = document.createElement('div');
  title.className = 'bingo-load-notice-heading';
  title.textContent = 'Load activity';
  const list = document.createElement('div');
  list.className = 'bingo-load-notice-list';
  panel.append(title, list);
  document.body.append(panel);

  const toast = document.createElement('div');
  toast.className = 'bingo-load-notice-toast';
  toast.hidden = true;
  toast.setAttribute('role', 'status');
  toast.setAttribute('aria-live', 'polite');
  document.body.append(toast);
  let toastTimeout;

  function showToast(message) {
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => { toast.hidden = true; }, 6500);
  }
  function repaint() {
    count.hidden = unread === 0;
    count.textContent = unread > 9 ? '9+' : String(unread);
    list.replaceChildren();
    if (!seen.length) {
      const empty = document.createElement('p');
      empty.className = 'bingo-load-notice-empty';
      empty.textContent = 'New load activity will appear here.';
      list.append(empty);
      return;
    }
    seen.forEach(item => {
      const row = document.createElement('div');
      row.className = 'bingo-load-notice-item';
      const strong = document.createElement('strong');
      strong.textContent = String(item.message || 'New load activity');
      const time = document.createElement('small');
      time.textContent = String(item.when || '');
      row.append(strong, time);
      list.append(row);
    });
    if (role === 'admin') {
      const link = document.createElement('a');
      link.href = '/dashboard/manual-loads';
      link.className = 'bingo-load-notice-action';
      link.textContent = 'Open load management';
      list.append(link);
    }
  }
  trigger.addEventListener('click', () => {
    const next = !panel.hidden;
    panel.hidden = next;
    trigger.setAttribute('aria-expanded', String(!next));
    if (!next) { unread = 0; repaint(); }
  });
  document.addEventListener('click', event => {
    if (!panel.hidden && !panel.contains(event.target) && !trigger.contains(event.target)) {
      panel.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !panel.hidden) {
      panel.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
      trigger.focus();
    }
  });
  repaint();

  async function poll() {
    if (inflight || document.hidden) return;
    inflight = true;
    try {
      const url = '/api/load-activity' + (cursor === null ? '' : '?since=' + encodeURIComponent(cursor));
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        cache: 'no-store', credentials: 'same-origin',
      });
      if (!response.ok) return;
      const data = await response.json();
      if (typeof data.cursor !== 'number' || !Number.isSafeInteger(data.cursor)) return;
      const oldCursor = cursor;
      cursor = Math.max(cursor ?? 0, data.cursor);
      try { sessionStorage.setItem(storeKey, String(cursor)); } catch (_) { /* no storage */ }
      // The first call is only a baseline, never a historic-toast flood.
      if (oldCursor === null) return;
      const events = Array.isArray(data.events) ? data.events : [];
      if (!events.length) return;
      events.forEach(item => {
        if (!item || typeof item.id !== 'number' || item.id <= oldCursor) return;
        seen.unshift({ id: item.id, message: item.message, when: item.when });
        unread += panel.hidden ? 1 : 0;
      });
      seen.splice(12);
      repaint();
      const last = seen[0];
      if (last) showToast(last.message + (events.length > 1 ? ' · +' + (events.length - 1) + ' more' : ''));
    } catch (_) { /* connection errors must not interrupt the game */ }
    finally { inflight = false; }
  }
  poll();
  setInterval(poll, 15000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
})();
