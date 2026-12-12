(()=>{
  'use strict';
  // Presentation-only renderer. It does not create cards, winners, financial entries or API requests.
  const patterns=['corners','line','x','checkered','plus','blackout'];
  const labels={corners:'4 CORNERS',line:'STRAIGHT LINE',x:'X PATTERN',checkered:'CHECKERED',plus:'PLUS / CROSS',blackout:'BLACKOUT'};
  const milestones={corners:18,line:27,x:38,checkered:46,plus:53,blackout:70};
  const adminPanel=document.getElementById('admin-preview-panel');
  const adminPreview=Boolean(adminPanel);
  const maskedName=value=>{
    const first=String(value||'Player').trim().split(/\s+/u)[0]||'Player';
    return `${first} *******`;
  };
  const cents=value=>{
    const amount=Number(value);
    if(!Number.isFinite(amount)||amount<0)return '—';
    return '\u20b1'+(amount/100).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});
  };
  const make=(tag,cls,txt)=>{const node=document.createElement(tag);if(cls)node.className=cls;if(txt!==undefined)node.textContent=String(txt);return node;};
  const rowFor=(winner,unpaid)=>{
    const item=make('div','verified-winner-item'+(unpaid?' bingo-display-only':''));
    const name=make('strong','',maskedName(winner.player_name));
    const sub=make('small','',labels[winner.pattern]||String(winner.pattern||'BINGO').toUpperCase());
    const status=make('small','bingo-winner-status',unpaid?'SAMPLE · NO CASH PAYOUT':winner.pending?'AWAITING SETTLEMENT':'PAID WIN');
    const prize=make('b','',unpaid?'UNPAID':winner.pending?'PENDING':cents(winner.prize_cents));
    item.append(name,sub,status,prize);
    return item;
  };
  const renderSamplePattern=(tile,winner)=>{
    if(!tile||tile.classList.contains('closed')||tile.classList.contains('has-winner'))return;
    const existing=tile.querySelector('.pattern-prize-display');
    if(!existing)return; // Original renderer owns the verified-winner states.
    const display=make('div','pattern-result-details bingo-display-only');
    display.append(make('span','winner-context','SAMPLE · NO CASH PAYOUT'),make('b','',maskedName(winner.player_name)),make('small','', 'UNPAID'));
    existing.replaceWith(display);
    tile.classList.add('bingo-preview-pattern');
    const badge=tile.querySelector('.pattern-status-badge');
    if(badge)badge.textContent='SAMPLE';
  };
  window.addEventListener('bingo:state',event=>{
    const state=event.detail;
    const roundId=Number(state?.round?.id);
    const currentPattern=state?.round?.pattern;
    if(!Number.isInteger(roundId)||roundId<1)return;
    const official=(Array.isArray(state.pattern_winners)?state.pattern_winners:[])
      .filter(w=>w&&w.type==='card'&&Number(w.round_id)===roundId&&
        (w.pending===true||Number(w.prize_cents)>0));
    const latest=state.latest_result;
    if(latest&&Number(latest.round_id)===roundId&&Array.isArray(latest.winners)){
      const keys=new Set(official.map(w=>`${w.pattern}:${w.card_id}`));
      for(const w of latest.winners){
        if(!w||w.type!=='card'||!w.pattern||!(Number(w.prize_cents)>0))continue;
        const key=`${w.pattern}:${w.card_id}`;
        if(!keys.has(key)){official.push(w);keys.add(key);}
      }
    }
    const officialPatterns=new Set(official.map(w=>w.pattern));
    const called=Array.isArray(state.draws)?state.draws.length:0;
    const cutoff=Number(state.round.checkered_last_eligible_ball)||47;
    // Sample names are available only to the authenticated admin in a local/test preview.
    const samples=document.getElementById('game-app')?.dataset.cloudTestMode!=='1'&&adminPreview&&Array.isArray(state.admin_preview_winners)&&currentPattern==='all'
      ?state.admin_preview_winners.filter(w=>w&&patterns.includes(w.pattern)&&Number(w.round_id)===roundId&&
        called>=milestones[w.pattern]&&!officialPatterns.has(w.pattern)&&
        !(w.pattern==='checkered'&&called>cutoff)) : [];
    const sidebar=document.getElementById('verified-winners');
    if(sidebar){
      sidebar.replaceChildren();
      const winners=official.slice(0,12);
      const examples=samples.slice(0,Math.max(0,12-winners.length));
      if(!winners.length&&!examples.length){sidebar.append(make('span','muted','No current-round winners yet.'));}
      else{
        for(const w of winners)sidebar.append(rowFor(w,false));
        for(const w of examples)sidebar.append(rowFor(w,true));
      }
    }
    if(adminPanel)adminPanel.hidden=true;
    if(!adminPreview||!samples.length)return;
    const cards=document.getElementById('patterns');
    if(!cards)return;
    for(const sample of samples){
      const index=patterns.indexOf(sample.pattern);
      if(index>=0)renderSamplePattern(cards.children[index],sample);
    }
    // Financial records and the verified settlement renderer remain unchanged.
  });
})();
