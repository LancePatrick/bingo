/* Bingo idle/Alt+Tab recovery v2.
 * IMPORTANT: recovery-only.
 * The main bingo.js remains the normal state/audio authority.
 * Unlike the previous hotfix, this file NEVER redispatches bingo:state and NEVER
 * creates a second normal audio caller, preventing duplicate letters/ball calls.
 */
(()=>{
  'use strict';

  const app=document.getElementById('game-app');
  if(!app)return;

  const endpoint='/api/state';
  const bg=document.getElementById('bg-music');
  const musicBtn=document.getElementById('music');

  let inflight=false;
  let lastCoreStateAt=Date.now();
  let lastRoundId=null;
  let lastDrawCount=0;
  let lastRecoveredKey='';
  let lastRecoveredAt=0;

  const $=id=>document.getElementById(id);

  function letterFor(n){
    n=Number(n)||0;
    if(n>=1&&n<=15)return 'B';
    if(n<=30)return 'I';
    if(n<=45)return 'N';
    if(n<=60)return 'G';
    if(n<=75)return 'O';
    return '';
  }

  function labelFor(n){
    n=Number(n)||0;
    const letter=letterFor(n);
    return letter?`${letter}${n}`:'';
  }

  function musicEnabled(){
    return Boolean(bg) && ((!musicBtn&&!bg.paused)||musicBtn?.getAttribute('aria-pressed')==='true');
  }

  function keepMusicAlive(){
    if(!bg||!musicEnabled())return;
    if(bg.paused){
      const p=bg.play();
      if(p&&typeof p.catch==='function')p.catch(()=>{});
    }
  }

  function setText(id,value){
    const el=$(id);
    if(el&&value!==undefined&&value!==null)el.textContent=String(value);
  }

  function applyRecoveryView(state){
    const round=state?.round;
    if(!round)return;

    const draws=Array.isArray(state.draws)?state.draws.map(Number).filter(Number.isFinite):[];
    const last=draws.length?draws[draws.length-1]:null;

    setText('connection','LIVE');
    setText('round',round.id??'');
    setText('state',String(round.state||'LIVE').toUpperCase());
    setText('drawn',`${draws.length} balls drawn`);
    setText('draw-count',`${draws.length} / 75`);

    if(last!==null){
      const label=labelFor(last);
      setText('last',label);
      setText('display-ball',label);
      setText('announcement',`Now announcing ${label}`);
    }

    if(Number.isFinite(Number(state.wallet_cents))){
      const wallet=$('wallet');
      if(wallet){
        wallet.textContent='\u20B1'+(Number(state.wallet_cents)/100).toLocaleString(undefined,{
          minimumFractionDigits:2,
          maximumFractionDigits:2
        });
      }
    }

    window.BingoVoiceGuard?.normalizeVisibleLabels?.();
  }

  function rememberCoreState(state){
    lastCoreStateAt=Date.now();
    const id=Number(state?.round?.id);
    const draws=Array.isArray(state?.draws)?state.draws.map(Number).filter(Number.isFinite):[];

    if(Number.isInteger(id)&&id>0){
      if(lastRoundId!==id){
        lastRoundId=id;
        lastDrawCount=draws.length;
        lastRecoveredKey='';
        window.BingoVoiceGuard?.resetForRound?.(id);
      }else{
        lastDrawCount=draws.length;
      }
    }
  }

  window.addEventListener('bingo:state',event=>{
    rememberCoreState(event.detail||{});
    window.BingoVoiceGuard?.normalizeVisibleLabels?.();
  });

  async function recover(reason='watchdog'){
    if(inflight)return;
    inflight=true;

    try{
      const r=await fetch(endpoint,{
        method:'GET',
        credentials:'same-origin',
        cache:'no-store',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
      });
      if(!r.ok)return;

      const type=r.headers.get('content-type')||'';
      if(!type.includes('application/json'))return;

      const state=await r.json();
      const id=Number(state?.round?.id);
      const draws=Array.isArray(state?.draws)?state.draws.map(Number).filter(Number.isFinite):[];

      if(!Number.isInteger(id)||id<1)return;

      if(lastRoundId!==id){
        lastRoundId=id;
        lastDrawCount=0;
        lastRecoveredKey='';
        window.BingoVoiceGuard?.resetForRound?.(id);
      }

      applyRecoveryView(state);

      // Recovery audio only. Never queue old missed balls; call only the latest
      // current ball so returning from Alt+Tab does not produce a speech flood.
      if(draws.length){
        const latest=draws[draws.length-1];
        const key=labelFor(latest);
        const isNew=draws.length>lastDrawCount || key!==lastRecoveredKey;
        if(isNew){
          lastRecoveredKey=key;
          lastRecoveredAt=Date.now();
          void window.BingoVoiceGuard?.fallbackCall?.(latest,id);
        }
      }

      lastDrawCount=draws.length;
      keepMusicAlive();
    }catch(_err){
      // Main game connection UI remains responsible for actual offline/error states.
    }finally{
      inflight=false;
    }
  }

  function wake(){
    keepMusicAlive();
    // Give the normal game loop first chance. If it stays stale, recover directly.
    setTimeout(()=>{
      if(Date.now()-lastCoreStateAt>1200)void recover('wake');
    },1250);
  }

  document.addEventListener('visibilitychange',()=>{
    if(!document.hidden)wake();
    else keepMusicAlive();
  });
  window.addEventListener('focus',wake);
  window.addEventListener('pageshow',wake);
  window.addEventListener('online',wake);

  // Only step in when the main game poller appears stale.
  // This removes the old competing 3-second state/event loop.
  setInterval(()=>{
    keepMusicAlive();
    const staleFor=Date.now()-lastCoreStateAt;
    if(staleFor>4500)void recover(document.hidden?'hidden-stale':'visible-stale');
  },2500);

  setTimeout(()=>{
    if(Date.now()-lastCoreStateAt>1200)void recover('startup');
  },1400);

  window.BingoIdleResync={
    recover:()=>recover('manual'),
    lastCoreStateAt:()=>lastCoreStateAt,
    lastRecoveredAt:()=>lastRecoveredAt
  };
})();
