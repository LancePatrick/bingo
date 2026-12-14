/* Bingo single live controller v4
 * One helper only:
 * - normal game bingo.js remains the primary renderer/poller
 * - this controller owns connection-label normalization and stale recovery
 * - it never re-dispatches bingo:state
 * - it never runs a second normal voice caller
 */
(()=>{
  'use strict';

  const app=document.getElementById('game-app');
  if(!app)return;

  const endpoint='/api/state';
  const $=id=>document.getElementById(id);

  let lastCoreStateAt=Date.now();
  let currentRoundId=null;
  let currentDrawCount=0;
  let lastKnownBallKey='';
  let recoveryInFlight=false;
  let recoveryTimer=null;
  let wakeTimer=null;
  let soundFallbackBusy=false;
  let lastFallbackKey='';
  let lastFallbackAt=0;

  function letterFor(n){
    n=Number(n)||0;
    if(n>=1&&n<=15)return 'B';
    if(n<=30)return 'I';
    if(n<=45)return 'N';
    if(n<=60)return 'G';
    if(n<=75)return 'O';
    return '';
  }

  function ballKey(n){
    n=Number(n)||0;
    const l=letterFor(n);
    return l?`${l}${n}`:'';
  }

  function parseBallText(value){
    const text=String(value||'').trim();
    let m=text.match(/\b([BINGO])\s*[-:]?\s*0*(\d{1,2})\b/i);
    if(!m)return null;
    const n=Number(m[2]);
    const l=letterFor(n);
    if(!l)return null;
    return {number:n,key:`${l}${n}`,spoken:`${l} ${n}`};
  }

  function setText(id,value){
    const el=$(id);
    if(el&&value!==undefined&&value!==null){
      const next=String(value);
      if(el.textContent!==next)el.textContent=next;
    }
  }

  function normalizeConnection(){
    const el=$('connection');
    if(!el)return;
    const value=String(el.textContent||'').trim().toUpperCase();
    if(value==='CONNECTED'||value==='LIVE'){
      if(el.textContent!=='LIVE')el.textContent='LIVE';
    }
  }

  function normalizeBallLabels(){
    ['last','display-ball'].forEach(id=>{
      const el=$(id);
      if(!el)return;
      const ball=parseBallText(el.textContent);
      if(ball&&el.textContent.trim()!==ball.key){
        el.textContent=ball.key;
      }
    });

    const announcement=$('announcement');
    if(announcement){
      const text=String(announcement.textContent||'');
      const fixed=text.replace(
        /\b([BINGO])\s*[-:]\s*0*(\d{1,2})\b/ig,
        (_m,_l,n)=>ballKey(Number(n))
      );
      if(fixed!==text)announcement.textContent=fixed;
    }
  }

  function resetRound(roundId,drawCount=0){
    const id=Number(roundId);
    if(!Number.isInteger(id)||id<1)return;
    if(currentRoundId!==id){
      currentRoundId=id;
      currentDrawCount=Math.max(0,Number(drawCount)||0);
      lastKnownBallKey='';
      lastFallbackKey='';
      lastFallbackAt=0;
      soundFallbackBusy=false;
      try{
        if(window.speechSynthesis)window.speechSynthesis.cancel();
      }catch(_err){}
    }
  }

  function soundEnabled(){
    const btn=$('sound');
    return !btn || btn.getAttribute('aria-pressed')!=='false';
  }

  function fallbackSpeak(number,roundId){
    const key=ballKey(number);
    if(!key||!soundEnabled()||soundFallbackBusy)return;

    const now=Date.now();
    if(key===lastFallbackKey && now-lastFallbackAt<5000)return;

    soundFallbackBusy=true;
    lastFallbackKey=key;
    lastFallbackAt=now;

    try{
      if(window.speechSynthesis && window.SpeechSynthesisUtterance){
        window.speechSynthesis.cancel();
        const u=new SpeechSynthesisUtterance(`${key[0]} ${Number(number)}`);
        u.lang='en-PH';
        u.rate=0.95;
        u.pitch=1;
        u.volume=1;
        const done=()=>{soundFallbackBusy=false;};
        u.onend=done;
        u.onerror=done;
        window.speechSynthesis.speak(u);
        setTimeout(()=>{soundFallbackBusy=false;},3500);
        return;
      }
    }catch(_err){}

    soundFallbackBusy=false;
  }

  function applyRecoveryState(state,{speakLatest=false}={}){
    const round=state?.round;
    if(!round)return;

    const draws=Array.isArray(state.draws)
      ? state.draws.map(Number).filter(n=>Number.isFinite(n)&&n>=1&&n<=75)
      : [];

    const roundId=Number(round.id);
    const priorRound=currentRoundId;
    const priorCount=currentDrawCount;

    resetRound(roundId,priorRound===roundId?priorCount:0);

    setText('connection','LIVE');
    setText('round',round.id??'');
    setText('state',String(round.state||'LIVE').toUpperCase());
    setText('drawn',`${draws.length} balls drawn`);
    setText('draw-count',`${draws.length} / 75`);

    const latest=draws.length?draws[draws.length-1]:null;
    if(latest!==null){
      const key=ballKey(latest);
      setText('last',key);
      setText('display-ball',key);
      setText('announcement',`Now announcing ${key}`);
      lastKnownBallKey=key;

      const shouldSpeak=speakLatest && (
        priorRound!==roundId ||
        draws.length>priorCount ||
        key!==lastFallbackKey
      );
      if(shouldSpeak)fallbackSpeak(latest,roundId);
    }else{
      lastKnownBallKey='';
    }

    if(Number.isFinite(Number(state.wallet_cents))){
      const wallet=$('wallet');
      if(wallet){
        const value='\u20B1'+(Number(state.wallet_cents)/100).toLocaleString(undefined,{
          minimumFractionDigits:2,
          maximumFractionDigits:2
        });
        if(wallet.textContent!==value)wallet.textContent=value;
      }
    }

    currentRoundId=roundId;
    currentDrawCount=draws.length;
    normalizeConnection();
    normalizeBallLabels();
  }

  function rememberNormalState(state){
    lastCoreStateAt=Date.now();

    const roundId=Number(state?.round?.id);
    const draws=Array.isArray(state?.draws)
      ? state.draws.map(Number).filter(n=>Number.isFinite(n)&&n>=1&&n<=75)
      : [];

    resetRound(roundId,currentRoundId===roundId?currentDrawCount:0);
    currentRoundId=roundId||currentRoundId;
    currentDrawCount=draws.length;

    if(draws.length)lastKnownBallKey=ballKey(draws[draws.length-1]);

    normalizeConnection();
    normalizeBallLabels();
  }

  async function recover({reason='stale',speakLatest=false}={}){
    if(recoveryInFlight)return;
    recoveryInFlight=true;

    try{
      const response=await fetch(endpoint,{
        method:'GET',
        credentials:'same-origin',
        cache:'no-store',
        headers:{
          'Accept':'application/json',
          'X-Requested-With':'XMLHttpRequest'
        }
      });

      if(!response.ok)return;

      const type=response.headers.get('content-type')||'';
      if(!type.includes('application/json'))return;

      const state=await response.json();
      applyRecoveryState(state,{speakLatest});
    }catch(_err){
      // Main game owns actual offline/error presentation.
    }finally{
      recoveryInFlight=false;
    }
  }

  function scheduleWake(){
    if(wakeTimer)clearTimeout(wakeTimer);
    wakeTimer=setTimeout(()=>{
      const stale=Date.now()-lastCoreStateAt>1200;
      if(stale){
        void recover({reason:'wake',speakLatest:true});
      }else{
        normalizeConnection();
        normalizeBallLabels();
      }
    },250);
  }

  window.addEventListener('bingo:state',event=>{
    try{rememberNormalState(event.detail||{});}catch(_err){}
  });

  const connection=$('connection');
  if(connection){
    new MutationObserver(()=>{
      normalizeConnection();
    }).observe(connection,{childList:true,characterData:true,subtree:true});
  }

  ['last','display-ball','announcement'].forEach(id=>{
    const el=$(id);
    if(!el)return;
    new MutationObserver(()=>{
      normalizeBallLabels();
    }).observe(el,{childList:true,characterData:true,subtree:true});
  });

  document.addEventListener('visibilitychange',()=>{
    if(!document.hidden)scheduleWake();
  });
  window.addEventListener('focus',scheduleWake);
  window.addEventListener('pageshow',scheduleWake);
  window.addEventListener('online',scheduleWake);

  // One recovery watchdog only. It does NOT dispatch bingo:state.
  // It steps in only when the normal bingo.js state events have stopped.
  recoveryTimer=setInterval(()=>{
    normalizeConnection();
    normalizeBallLabels();

    if(Date.now()-lastCoreStateAt>4500){
      void recover({
        reason:document.hidden?'hidden-stale':'visible-stale',
        speakLatest:!document.hidden
      });
    }
  },2000);

  setTimeout(()=>{
    if(Date.now()-lastCoreStateAt>1500){
      void recover({reason:'startup',speakLatest:false});
    }
  },1700);

  window.BingoLiveController={
    recover:()=>recover({reason:'manual',speakLatest:false}),
    lastCoreStateAt:()=>lastCoreStateAt,
    currentRoundId:()=>currentRoundId,
    currentDrawCount:()=>currentDrawCount
  };
})();
