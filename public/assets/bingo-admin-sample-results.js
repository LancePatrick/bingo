(()=>{
  'use strict';
  const panel=document.getElementById('admin-preview-panel');
  const output=document.getElementById('admin-preview-results');
  if(!panel||!output)return;
  const labels={corners:'4 CORNERS',line:'STRAIGHT LINE',x:'X PATTERN',checkered:'CHECKERED',plus:'PLUS / CROSS',blackout:'BLACKOUT'};
  const milestones={corners:18,line:27,x:38,checkered:46,plus:53,blackout:70};
  window.addEventListener('bingo:state',event=>{
    const state=event.detail;
    const samples=Array.isArray(state.admin_preview_winners)?state.admin_preview_winners:[];
    panel.hidden=!samples.length;
    if(!samples.length)return;
    const draws=Array.isArray(state.draws)?state.draws.length:0;
    const official=new Set((Array.isArray(state.pattern_winners)?state.pattern_winners:[]).map(w=>w.pattern));
    const shown=samples.filter(w=>draws>=(milestones[w.pattern]||75)&&!official.has(w.pattern));
    output.replaceChildren();
    if(!shown.length){const p=document.createElement('p');p.textContent='Sample names will appear as the exhibition draw progresses.';p.className='muted';output.appendChild(p);return;}
    for(const sample of shown){
      const row=document.createElement('div');
      row.style.cssText='display:flex;justify-content:space-between;gap:12px;padding:7px 1px;border-bottom:1px solid #ffffff27';
      const name=document.createElement('b');name.textContent=String(sample.player_name||'Player *******');
      const pattern=document.createElement('small');pattern.textContent=labels[sample.pattern]||'BINGO';
      row.append(name,pattern);output.appendChild(row);
    }
  });
})();
