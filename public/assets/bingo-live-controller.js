/* Bingo live controller v5
 * Single helper for:
 * - stable LIVE label
 * - authoritative LAST CALLED / LAST DRAW / NOW ANNOUNCING display
 * - background/Alt-Tab recorded call audio
 * - recorded-audio duplicate suppression
 *
 * It NEVER dispatches bingo:state and NEVER uses speechSynthesis/TTS.
 * bingo.js remains the normal game/board renderer.
 */
(()=>{
  'use strict';

  const app=document.getElementById('game-app');
  if(!app)return;

  const endpoint='/api/state';
  const callBase=String(app.dataset.callAudioBase||'/assets/calls').replace(/\/$/,'');
  const POLL_MS=2200;
  const DUP_MS=1700;

  const $=id=>document.getElementById(id);

  let pollBusy=false;
  let timer=null;
  let roundId=null;
  let drawCount=0;
  let latestKey='';
  let lastPlayedKey='';
  let lastPlayedAt=0;
  let audioQueue=Promise.resolve();
  let lastStateAt=0;

  // Kill any leftover browser-TTS queue from older hotfixes.
  try{
    if(window.speechSynthesis)window.speechSynthesis.cancel();
  }catch(_err){}

  function letterFor(n){
    n=Number(n)||0;
    if(n>=1&&n<=15)return 'B';
    if(n<=30)return 'I';
    if(n<=45)return 'N';
    if(n<=60)return 'G';
    if(n<=75)return 'O';
    return '';
  }

  function keyFor(n){
    n=Number(n)||0;
    const letter=letterFor(n);
    return letter?`${letter}${n}`:'';
  }

  function parseCallSrc(src){
    const clean=decodeURIComponent(String(src||'')).split(/[?#]/)[0];
    if(!/\/assets\/calls\//i.test(clean))return null;
    const file=(clean.split('/').pop()||'').replace(/\.[a-z0-9]+$/i,'');
    const m=file.match(/^([BINGO])0?(\d{1,2})$/i);
    if(!m)return null;
    const n=Number(m[2]);
    const key=keyFor(n);
    return key?{key,number:n}:null;
  }

  function soundEnabled(){
    const button=$('sound');
    return !button || button.getAttribute('aria-pressed')!=='false';
  }

  function markPlayed(key){
    if(!key)return;
    lastPlayedKey=key;
    lastPlayedAt=Date.now();
  }

  function recentlyPlayed(key){
    return key===lastPlayedKey && (Date.now()-lastPlayedAt)<DUP_MS;
  }

  // Suppress duplicate recorded calls from any legacy/main MP3 path.
  const rawPlay=HTMLMediaElement.prototype.play;
  HTMLMediaElement.prototype.play=function(){
    let parsed=null;
    try{
      parsed=parseCallSrc(this.currentSrc||this.src);
      if(parsed){
        if(recentlyPlayed(parsed.key))return Promise.resolve();
        markPlayed(parsed.key);
      }
    }catch(_err){}

    const result=rawPlay.apply(this,arguments);
    if(parsed && result && typeof result.catch==='function'){
      result.catch(()=>{
        if(lastPlayedKey===parsed.key && Date.now()-lastPlayedAt<5000){
          lastPlayedKey='';
          lastPlayedAt=0;
        }
      });
    }
    return result;
  };

  function audioCandidates(n){
    const key=keyFor(n);
    if(!key)return [];
    const letter=key[0];
    return [
      `${callBase}/${letter}${String(n).padStart(2,'0')}.mp3`,
      `${callBase}/${letter}${n}.mp3`
    ];
  }

  function playOneCandidate(urls,index=0){
    return new Promise(resolve=>{
      if(index>=urls.length){resolve(false);return;}

      const audio=new Audio(urls[index]);
      audio.preload='auto';

      let done=false;
      const finish=value=>{
        if(done)return;
        done=true;
        resolve(value);
      };

      audio.addEventListener('ended',()=>finish(true),{once:true});
      audio.addEventListener('error',()=>{
        if(done)return;
        done=true;
        playOneCandidate(urls,index+1).then(resolve);
      },{once:true});

      // Use raw play because this controller already performs its own dedupe.
      try{
        const p=rawPlay.call(audio);
        if(p&&typeof p.catch==='function'){
          p.catch(()=>{
            if(done)return;
            done=true;
            playOneCandidate(urls,index+1).then(resolve);
          });
        }
      }catch(_err){
        if(!done){
          done=true;
          playOneCandidate(urls,index+1).then(resolve);
        }
      }

      setTimeout(()=>finish(true),4800);
    });
  }

  function queueRecordedCall(n){
    const key=keyFor(n);
    if(!key||!soundEnabled()||recentlyPlayed(key))return;

    markPlayed(key);

    audioQueue=audioQueue.then(async()=>{
      if(!soundEnabled())return;
      await playOneCandidate(audioCandidates(Number(n)));
    });
  }

  function setText(id,value){
    const el=$(id);
    if(!el)return;
    const next=String(value);
    if(el.textContent!==next)el.textContent=next;
  }

  function renderLatest(state){
    const round=state?.round;
    if(!round)return;

    const draws=Array.isArray(state.draws)
      ? state.draws.map(Number).filter(n=>Number.isFinite(n)&&n>=1&&n<=75)
      : [];

    const nextRound=Number(round.id);
    const previousRound=roundId;
    const previousCount=drawCount;

    if(Number.isInteger(nextRound)&&nextRound>0&&nextRound!==roundId){
      roundId=nextRound;
      drawCount=0;
      latestKey='';
      lastPlayedKey='';
      lastPlayedAt=0;
      audioQueue=Promise.resolve();
      try{
        if(window.speechSynthesis)window.speechSynthesis.cancel();
      }catch(_err){}
    }

    setText('connection','LIVE');
    setText('round',round.id??'');
    setText('state',String(round.state||'LIVE').toUpperCase());
    setText('drawn',`${draws.length} balls drawn`);
    setText('draw-count',`${draws.length} / 75`);

    const last=draws.length?draws[draws.length-1]:null;
    if(last!==null){
      const key=keyFor(last);

      // These three are controlled here on every state update/poll so they cannot
      // remain stuck on an older value while the board/audio advances.
      setText('last',key);
      setText('display-ball',key);
      setText('announcement',`Now announcing ${key}`);

      const extracted=$('extracted');
      if(extracted && extracted.textContent!==String(last)){
        extracted.textContent=String(last);
      }

      latestKey=key;
    }else{
      latestKey='';
    }

    // Background/Alt-Tab voice: recorded MP3 only.
    if(document.hidden && draws.length>previousCount){
      const unseen=draws.slice(Math.max(0,previousCount));

      // Normally this is one ball because polling is faster than the 3s draw.
      // If the browser throttled us for a while, do not dump a long backlog:
      // play at most the two newest calls.
      unseen.slice(-2).forEach(queueRecordedCall);
    }

    // On returning/new round, if the latest ball has not been heard recently,
    // use the same recorded call asset once.
    if(!document.hidden && previousRound!==null && previousRound!==nextRound && last!==null){
      if(!recentlyPlayed(keyFor(last)))queueRecordedCall(last);
    }

    roundId=Number.isInteger(nextRound)&&nextRound>0?nextRound:roundId;
    drawCount=draws.length;
    lastStateAt=Date.now();
  }

  function consumeNormalState(state){
    try{
      renderLatest(state||{});
    }catch(_err){}
  }

  window.addEventListener('bingo:state',event=>{
    consumeNormalState(event.detail||{});
  });

  async function poll(){
    if(pollBusy)return;
    pollBusy=true;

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
      renderLatest(state);
    }catch(_err){
      // Main bingo.js remains responsible for actual network error UI.
    }finally{
      pollBusy=false;
    }
  }

  function schedule(){
    clearTimeout(timer);
    timer=setTimeout(async()=>{
      await poll();
      schedule();
    },POLL_MS);
  }

  function wake(){
    // Fetch immediately after returning from Alt+Tab, then resume one loop.
    void poll();
  }

  document.addEventListener('visibilitychange',()=>{
    if(!document.hidden)wake();
  });
  window.addEventListener('focus',wake);
  window.addEventListener('pageshow',wake);
  window.addEventListener('online',wake);

  // Keep LIVE stable if bingo.js writes CONNECTED.
  const connection=$('connection');
  if(connection){
    new MutationObserver(()=>{
      const value=String(connection.textContent||'').trim().toUpperCase();
      if(value==='CONNECTED' && connection.textContent!=='LIVE'){
        connection.textContent='LIVE';
      }
    }).observe(connection,{childList:true,characterData:true,subtree:true});
  }

  void poll();
  schedule();

  window.BingoLiveController={
    poll,
    latestKey:()=>latestKey,
    roundId:()=>roundId,
    drawCount:()=>drawCount,
    lastStateAt:()=>lastStateAt
  };
})();
