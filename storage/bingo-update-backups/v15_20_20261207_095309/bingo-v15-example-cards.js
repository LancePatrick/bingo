/* Bingo v15.19: admin-local illustrative result cards, without financial writes.
   This script follows the existing v15.18 renderer and does not alter settlement. */
(function (global) {
  'use strict';
  const patterns=['corners','line','x','checkered','plus','blackout'];
  const titles={corners:'4 CORNERS',line:'STRAIGHT LINE',x:'X PATTERN',checkered:'CHECKERED',plus:'PLUS / CROSS',blackout:'BLACKOUT'};
  const defaults={corners:5000,line:5000,x:7000,checkered:50000,plus:10000,blackout:20000};
  const firstNames=['Mark','Ella','Alden','Clarisse','Kevin','Bea','Janelle','Rafael','Angela','Miguel','Hazel','Adrian','Nicole','Ryan','Trisha','Carlo','Kath','Enzo'];
  const app=global.document?.getElementById('game-app');
  const localPreview=app?.dataset?.localExhibition==='1' && app?.dataset?.adminPreview==='1';
  const formatted=cents=>'\u20b1'+(Math.max(0,Number(cents)||0)/100).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});
  const maskName=name=>(String(name??'Player').trim().split(/\s+/u)[0]||'Player')+' *******';
  const prizeFor=(state,pattern)=>{
    const pools=Array.isArray(state?.pattern_pools)?state.pattern_pools:[];
    const row=pools.find(p=>p?.pattern===pattern);
    const actual=Number(row?.prize_cents);
    return row?.prize_cents!==null && row?.prize_cents!==undefined && Number.isSafeInteger(actual)&&actual>=0?actual:defaults[pattern];
  };
  const maxFor=(state,pattern)=>{
    const n=Number(state?.pattern_max_winners?.[pattern]??1);
    return Number.isInteger(n)&&n>=1&&n<=20?n:1;
  };
  const masksFor=(pattern,result,roundId=0)=>{
    const m=result?.pattern_masks||{};
    if(pattern==='corners')return Array.isArray(m.corners_cells)&&m.corners_cells.length===4?m.corners_cells.slice():[0,4,20,24];
    if(pattern==='line'){
      const variant=m.line||'horizontal';
      const which=((Number(roundId)||0)%5);
      if(variant==='vertical')return Array.from({length:5},(_,r)=>r*5+which);
      if(variant==='diagonal')return (Number(roundId)%2)?[0,6,12,18,24]:[4,8,12,16,20];
      return Array.from({length:5},(_,c)=>2*5+c);
    }
    if(pattern==='x')return [0,4,6,8,12,16,18,20,24];
    if(pattern==='checkered')return Array.from({length:25},(_,i)=>i).filter(i=>(Math.floor(i/5)+i%5)%2===0);
    if(pattern==='plus')return Array.from({length:25},(_,i)=>i).filter(i=>Math.floor(i/5)===2||i%5===2);
    if(pattern==='blackout')return Array.from({length:25},(_,i)=>i);
    return [];
  };
  // Visually valid 75-ball card: column ranges and no duplicate numbers per column.
  // It is an ILLUSTRATIVE card, never a captured/paid card or draw verification.
  function exampleCard(roundId, pattern, slot, draws, mask) {
    const required=new Set(mask);const card=Array(25).fill(0);
    const elig=pattern==='checkered'?(draws||[]).slice(0,47):draws||[];
    const called=new Set(elig.map(Number));
    for(let col=0;col<5;col++){
      const start=col*15+1,shift=(Number(roundId)*7+slot*11+col*3)%15;
      const domain=Array.from({length:15},(_,n)=>start+(shift+n)%15);
      const ranked=[...domain.filter(n=>called.has(n)),...domain.filter(n=>!called.has(n))];
      const used=new Set();
      for(const pass of [true,false]){
        for(let r=0;r<5;r++){
          const pos=r*5+col;if(pos===12)continue;
          if(required.has(pos)!==pass)continue;
          const next=ranked.find(n=>!used.has(n));
          if(next===undefined)throw Error('No valid Bingo number');
          used.add(next);card[pos]=next;
        }
      }
    }
    card[12]=0;
    return card;
  }
  const moneyCard=(state,pat)=>formatted(prizeFor(state,pat));
  function realForRound(state,roundId){
    const result=state?.latest_result;
    if(Number(result?.round_id)!==Number(roundId))return [];
    return (Array.isArray(result?.winners)?result.winners:[]).filter(w=>w?.type==='card'&&Number(w.prize_cents)>0);
  }
  const nameFor=(id,index,slot)=>maskName(firstNames[(Number(id)*7+index*3+slot*5)%firstNames.length]);
  function sampleSlots(state,result){
    const id=Number(result?.round_id);if(!Number.isSafeInteger(id)||id<1)return [];
    const real=realForRound(state,id);
    return patterns.flatMap((pattern,i)=>{
      const free=Math.max(0,maxFor(state,pattern)-real.filter(w=>w.pattern===pattern).length);
      return Array.from({length:free},(_,slot)=>({pattern,index:i,slot,name:nameFor(id,i,slot)}));
    });
  }
  function element(tag,klass,content){const n=document.createElement(tag);if(klass)n.className=klass;if(content!==undefined)n.textContent=String(content);return n;}
  function sampleResultCard(state,result,item){
    const prize=moneyCard(state,item.pattern);
    const card=element('article','result-winner bingo-v1519-illustrative');
    card.setAttribute('data-illustrative','true');
    const head=element('div','result-winner-header');
    head.append(element('b','',item.name),element('strong','',prize));
    const summary=element('p','','Illustrative '+titles[item.pattern]+' · Example prize, no payout');
    const grid=element('div','result-card');
    const headings=element('div','result-letters');
    for(const letter of 'BINGO')headings.append(element('b','',letter));
    const cells=element('div','result-cells');
    const mask=masksFor(item.pattern,result,result.round_id),numbers=exampleCard(result.round_id,item.pattern,item.slot,result.draws||[],mask),hits=new Set(mask);
    numbers.forEach((number,i)=>{
      const klass=(number===0?'free ':'')+(hits.has(i)&&number!==0?'winning-combo':'');
      cells.append(element('span',klass,number===0?'FREE':number));
    });
    grid.append(headings,cells);
    card.append(head,summary,grid);
    return card;
  }
  function renderModal(state){
    if(!localPreview)return;
    const result=state?.latest_result,id=Number(result?.round_id);
    if(!Number.isSafeInteger(id)||id<1)return;
    const modal=document.getElementById('result-modal'),container=document.getElementById('result-winners');
    if(!modal||!container||modal.classList.contains('hidden'))return;
    const title=document.getElementById('result-title');
    if(!title?.textContent?.includes('#'+id))return;
    title.textContent=`Round #${id} · Winners`;
    const eyebrow=modal.querySelector('.section-eyebrow');
    if(eyebrow)eyebrow.textContent='ROUND RESULTS';
    // Previous patches add plain-text samples; remove only those, never real results.
    container.querySelectorAll('.result-exhibition,.bingo-result-exhibition,.bingo-v1519-illustrative,.bingo-v1519-disclosure').forEach(node=>node.remove());
    const entries=sampleSlots(state,result);
    if(!entries.length)return;
    const disclosure=element('p','bingo-v1519-disclosure','Illustrative cards show example prizes only. They are not recorded cash winners; only verified payouts affect balances.');
    container.prepend(disclosure);
    for(const item of entries)container.append(sampleResultCard(state,result,item));
  }
  function renderLive(state){
    if(!localPreview)return;
    const tiles=document.querySelectorAll('#patterns .pattern-tile');
    const prizes=new Map(patterns.map(p=>[p,moneyCard(state,p)]));
    tiles.forEach((tile,i)=>{
      const pattern=patterns[i],section=tile.querySelector('.bingo-local-sample');if(!section||!pattern)return;
      const label=section.querySelector('span');if(label)label.textContent='ILLUSTRATIVE · NO PAYOUT';
      for(const row of section.querySelectorAll('b')){
        const clean=row.textContent.replace(/\s+—\s+\u20b1.*$/u,'');
        row.textContent=clean+' — '+prizes.get(pattern);
      }
    });
    document.querySelectorAll('#verified-winners .bingo-exhibition-entry').forEach(row=>{
      const patternLabel=row.querySelector('small:not(.bingo-live-status):not(.bingo-live-cardid)')?.textContent;
      const pattern=patterns.find(p=>titles[p]===patternLabel);
      const status=row.querySelector('.bingo-live-status');
      if(status)status.textContent='ILLUSTRATIVE · NO PAYOUT';
      const price=row.querySelector('b');if(price&&pattern)price.textContent=prizes.get(pattern)+' example';
    });
  }
  if(app){
    global.addEventListener('bingo:state',event=>{
      try{renderLive(event.detail);renderModal(event.detail);}catch(err){console.warn('Bingo illustrative cards unavailable',err);}
    });
  }
  if(typeof module==='object'&&module.exports)module.exports={masksFor,exampleCard,prizeFor,maxFor,sampleSlots};
  else global.BingoV1519={masksFor,exampleCard,prizeFor,maxFor,sampleSlots};
})(typeof window!=='undefined'?window:globalThis);
