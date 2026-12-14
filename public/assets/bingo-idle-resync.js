/* Bingo idle/Alt+Tab resilience hotfix.
 * Additive only: server remains the source of truth; this file does not create rounds,
 * draws, winners, bets, payouts, commissions, or wallet entries.
 */
(()=>{
  'use strict';
  const app=document.getElementById('game-app');
  if(!app)return;
  const endpoint='/api/state';
  const bg=document.getElementById('bg-music');
  const musicBtn=document.getElementById('music');
  const soundBtn=document.getElementById('sound');
  const callBase=String(app.dataset.callAudioBase||'/assets/calls').replace(/\/$/,'');
  let inflight=false;
  let lastRoundId=null;
  let knownDraws=[];
  let backgroundBaselineReady=false;
  let audioQueue=Promise.resolve();
  let lastGoodFetch=0;

  const $=id=>document.getElementById(id);
  const ballLabel=n=>{
    const v=Number(n)||0;
    const letter=v<=15?'B':v<=30?'I':v<=45?'N':v<=60?'G':'O';
    return `${letter}${v}`;
  };
  const soundEnabled=()=>!soundBtn || soundBtn.getAttribute('aria-pressed')!=='false';
  const musicEnabled=()=>Boolean(bg) && ((!musicBtn && !bg.paused) || musicBtn?.getAttribute('aria-pressed')==='true');

  function keepMusicAlive(){
    if(!bg || !musicEnabled())return;
    if(bg.paused){
      const p=bg.play();
      if(p&&typeof p.catch==='function')p.catch(()=>{});
    }
  }

  function callCandidates(n){
    const v=Number(n)||0;
    const label=ballLabel(v);
    const letter=label[0];
    return [
      `${callBase}/${letter}${String(v).padStart(2,'0')}.mp3`,
      `${callBase}/${letter}${v}.mp3`,
      `${callBase}/${label}.mp3`,
    ];
  }

  function playCandidate(urls,index=0){
    return new Promise(resolve=>{
      if(index>=urls.length){resolve();return;}
      const audio=new Audio(urls[index]);
      audio.preload='auto';
      let finished=false;
      const done=()=>{if(finished)return;finished=true;resolve();};
      audio.addEventListener('ended',done,{once:true});
      audio.addEventListener('error',()=>{if(finished)return;finished=true;playCandidate(urls,index+1).then(resolve);},{once:true});
      const p=audio.play();
      if(p&&typeof p.catch==='function')p.catch(()=>{if(!finished){finished=true;playCandidate(urls,index+1).then(resolve);}});
      setTimeout(done,5000);
    });
  }

  function queueHiddenCall(n){
    if(!document.hidden || !soundEnabled())return;
    audioQueue=audioQueue.then(async()=>{
      if(!document.hidden || !soundEnabled())return;
      const previousVolume=bg?bg.volume:1;
      const shouldDuck=bg && !bg.paused;
      if(shouldDuck)bg.volume=Math.min(previousVolume,0.30);
      try{await playCandidate(callCandidates(n));}
      finally{
        if(bg){bg.volume=previousVolume;keepMusicAlive();}
      }
    });
  }

  function updateCore(state){
    const round=state?.round;
    if(!round)return;
    const draws=Array.isArray(state.draws)?state.draws.map(Number).filter(Number.isFinite):[];
    const last=draws.length?draws[draws.length-1]:null;
    const set=(id,value)=>{const el=$(id);if(el&&value!==undefined&&value!==null)el.textContent=String(value);};
    set('connection','LIVE');
    set('round',round.id??'—');
    set('state',String(round.state||'LIVE').toUpperCase());
    set('drawn',`${draws.length} balls drawn`);
    set('draw-count',`${draws.length} / 75`);
    if(last!==null){
      const label=ballLabel(last);
      set('last',label);
      set('display-ball',label);
      set('announcement',`Now announcing ${label}`);
    }
    if(Number.isFinite(Number(state.wallet_cents))){
      const wallet=$('wallet');
      if(wallet)wallet.textContent='\u20B1'+(Number(state.wallet_cents)/100).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
    }
    // Presentation extensions already listen for this event.
    window.dispatchEvent(new CustomEvent('bingo:state',{detail:state}));
  }

  function consumeState(state,source){
    const roundId=Number(state?.round?.id);
    const draws=Array.isArray(state?.draws)?state.draws.map(Number).filter(Number.isFinite):[];
    if(!Number.isInteger(roundId)||roundId<1)return;

    if(lastRoundId!==roundId){
      lastRoundId=roundId;
      knownDraws=draws.slice();
      backgroundBaselineReady=true;
    }else{
      if(document.hidden && backgroundBaselineReady && draws.length>knownDraws.length){
        const unseen=draws.slice(knownDraws.length);
        // Queue every missed call in order when the browser still permits background execution.
        unseen.forEach(queueHiddenCall);
      }
      knownDraws=draws.slice();
      backgroundBaselineReady=true;
    }
    updateCore(state);
    lastGoodFetch=Date.now();
    if(document.hidden)keepMusicAlive();
  }

  async function sync(source='timer'){
    if(inflight)return;
    inflight=true;
    try{
      const r=await fetch(endpoint,{method:'GET',credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
      if(!r.ok)return;
      const type=r.headers.get('content-type')||'';
      if(!type.includes('application/json'))return;
      const state=await r.json();
      consumeState(state,source);
    }catch(_err){
      // Existing connection UI remains responsible for user-facing network errors.
    }finally{inflight=false;}
  }

  // Keep our baseline aligned with the normal game poller so hidden-tab audio never replays old calls.
  window.addEventListener('bingo:state',event=>{
    const state=event.detail;
    const roundId=Number(state?.round?.id);
    const draws=Array.isArray(state?.draws)?state.draws.map(Number).filter(Number.isFinite):[];
    if(Number.isInteger(roundId)&&roundId>0){
      if(lastRoundId!==roundId){lastRoundId=roundId;knownDraws=draws.slice();}
      else if(!document.hidden){knownDraws=draws.slice();}
      backgroundBaselineReady=true;
    }
  });

  const wake=()=>{keepMusicAlive();void sync('wake');};
  document.addEventListener('visibilitychange',wake);
  window.addEventListener('focus',wake);
  window.addEventListener('pageshow',wake);
  window.addEventListener('online',wake);

  // An independent lightweight poll prevents the presentation from depending on clicks/mouse activity.
  // Browsers may throttle fully hidden tabs; when that happens the next allowed poll catches up from server state.
  setInterval(()=>{void sync(document.hidden?'hidden':'idle');if(document.hidden)keepMusicAlive();},3000);
  setTimeout(()=>void sync('startup'),250);

  window.BingoIdleResync={sync:()=>sync('manual'),lastGoodFetch:()=>lastGoodFetch};
})();
