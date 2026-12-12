/* BINGO_V1532B_HISTORY - Progressive enhancement; never rewrites Blade or financial data. */
(() => {
  'use strict';
  const PAGE_SIZE = 20;
  const amount = text => {
    const cleaned = String(text || '').replace(/[\u2212\u2013]/g, '-').replace(/[^\d.\-]/g, '');
    const value = Number(cleaned);
    return Number.isFinite(value) && cleaned !== '' ? value : 0;
  };
  const peso = value => '₱' + Number(value).toLocaleString('en-PH', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
  const create = (tag, className, value) => {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (value !== undefined) el.textContent = String(value);
    return el;
  };
  const metric = (label, value, className) => {
    const item = create('div', 'bh32-metric' + (className ? ' ' + className : ''));
    item.append(create('span', '', label), create('strong', '', value));
    return item;
  };
  const summaryValue = (card, pattern, fallbackIndex) => {
    const list = [...card.querySelectorAll('.round-financial-grid > div')];
    const node = list.find(item => pattern.test(item.querySelector('span')?.textContent || '')) || list[fallbackIndex];
    return (node?.querySelector('strong')?.textContent || '₱0.0000').trim();
  };
  function enhanceCard(section) {
    if (section.dataset.bh32Enhanced) return;
    const heading = section.querySelector('.panel-title');
    const financials = section.querySelector('.round-financial-grid');
    const allDetails = [...section.querySelectorAll('details.round-details')];
    const cardDetails = allDetails.find(item => /^Cards\s*\(/i.test(item.querySelector('summary')?.textContent?.trim() || ''));
    if (!heading || !financials || !cardDetails) return;

    const rows = [...cardDetails.querySelectorAll('table tbody > tr')].filter(row => row.querySelectorAll('td').length >= 8);
    const cardTitle = cardDetails.querySelector('summary')?.textContent || '';
    const countMatch = cardTitle.match(/Cards\s*\(([\d,]+)\)/i);
    const count = countMatch ? Number(countMatch[1].replace(/,/g, '')) : rows.length;
    let bonuses = 0, rebates = 0;
    rows.forEach(row => {
      const cells = row.querySelectorAll('td');
      bonuses += amount(cells[6]?.textContent);
      rebates += amount(cells[7]?.textContent);
    });

    const identity = (heading.querySelector('.portal-eyebrow')?.textContent || 'ROUND').trim();
    const title = (heading.querySelector('h2')?.textContent || 'Bingo').trim();
    const state = (heading.querySelector('.state-tag')?.textContent || '').trim();
    const stakes = summaryValue(section, /card\s*\+\s*side\s*stakes|total\s*stakes/i, 0);
    const prizes = summaryValue(section, /pattern\s*\/\s*side\s*prizes|pattern\s*prize/i, 1);
    const refund = summaryValue(section, /wallet\s*refund/i, 3);
    const net = summaryValue(section, /net\s*round\s*change|net\s*result/i, 4);

    const shell = create('details', 'bh32-round');
    const top = create('summary', 'bh32-top');
    const headline = create('div', 'bh32-headline');
    const info = create('div', 'bh32-head-info');
    info.append(create('span', 'bh32-eyebrow', identity), create('strong', 'bh32-name', title));
    const right = create('div', 'bh32-status-area');
    right.append(create('span', 'bh32-status', state), create('span', 'bh32-expand', 'View details ▾'));
    headline.append(info, right);
    const totals = create('div', 'bh32-totals');
    totals.append(
      metric('Total cards', count.toLocaleString('en-PH')),
      metric('Total stakes', stakes),
      metric('Pattern prizes', prizes),
      metric('Bonus earned', peso(bonuses), 'bh32-green'),
      metric('Legacy rebates', peso(rebates)),
      metric('Wallet refunds', refund),
      metric('Net result', net, amount(net) < 0 ? 'bh32-negative' : 'bh32-net')
    );
    top.append(headline, totals);
    const body = create('div', 'bh32-body');
    while (section.firstChild) body.appendChild(section.firstChild);
    shell.append(top, body);
    section.appendChild(shell);
    section.classList.add('bh32-enhanced');
    section.dataset.bh32Enhanced = '1';

    // Native details still work on their own. Open a round first, then optionally its card table.
    allDetails.forEach(detail => detail.removeAttribute('open'));
    if (rows.length > PAGE_SIZE) {
      const pages = Math.ceil(rows.length / PAGE_SIZE);
      let current = 1;
      const nav = create('nav', 'bh32-pager');
      nav.setAttribute('aria-label', `Cards pagination for ${identity}`);
      const previous = create('button', 'bh32-page-button', '← Previous');
      const label = create('span', 'bh32-page-label');
      label.setAttribute('aria-live', 'polite');
      const next = create('button', 'bh32-page-button', 'Next →');
      previous.type = next.type = 'button';
      nav.append(previous, label, next);
      (cardDetails.querySelector('.table-scroll') || cardDetails).after(nav);
      const render = () => {
        const start = (current - 1) * PAGE_SIZE;
        rows.forEach((row, i) => { row.hidden = i < start || i >= start + PAGE_SIZE; });
        previous.disabled = current === 1;
        next.disabled = current === pages;
        label.textContent = `Page ${current} of ${pages} · Cards ${start + 1}–${Math.min(rows.length, start + PAGE_SIZE)} of ${rows.length}`;
      };
      previous.addEventListener('click', () => { if (current > 1) { current--; render(); } });
      next.addEventListener('click', () => { if (current < pages) { current++; render(); } });
      render();
    }
  }
  function start() {
    document.querySelectorAll('.round-history-card').forEach(enhanceCard);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true});
  else start();
})();
