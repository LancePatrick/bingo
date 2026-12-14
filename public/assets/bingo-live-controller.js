/* V6: immediate wake recovery, recorded calls only. The server owns all draws. */
(()=>{
  'use strict';
  const app=document.getElementById('game-app');
  if(!app||window.BingoWakeVoiceV6)return;
  window.BingoWakeVoiceV6=true;
  const $=id=>document.getElementById(id);
  const callBase=new URL(String(app.dataset.callAudioBase||'/assets/calls').replace(/\/$/,'')+'/',location.href);
  const files={"1":"B01.mp3","2":"B02.mp3","3":"B03.mp3","4":"B04.mp3","5":"B05.mp3","6":"B06.mp3","7":"B07.mp3","8":"B08.mp3","9":"B09.mp3","10":"B10.mp3","11":"B11.mp3","12":"B12.mp3","13":"B13.mp3","14":"B14.mp3","15":"B15.mp3","16":"I16.mp3","17":"I17.mp3","18":"I18.mp3","19":"I19.mp3","20":"I20.mp3","21":"I21.mp3","22":"I22.mp3","23":"I23.mp3","24":"I24.mp3","25":"I25.mp3","26":"I26.mp3","27":"I27.mp3","28":"I28.mp3","29":"I29.mp3","30":"I30.mp3","31":"N31.mp3","32":"N32.mp3","33":"N33.mp3","34":"N34.mp3","35":"N35.mp3","36":"N36.mp3","37":"N37.mp3","38":"N38.mp3","39":"N39.mp3","40":"N40.mp3","41":"N41.mp3","42":"N42.mp3","43":"N43.mp3","44":"N44.mp3","45":"N45.mp3","46":"G46.mp3","47":"G47.mp3","48":"G48.mp3","49":"G49.mp3","50":"G50.mp3","51":"G51.mp3","52":"G52.mp3","53":"G53.mp3","54":"G54.mp3","55":"G55.mp3","56":"G56.mp3","57":"G57.mp3","58":"G58.mp3","59":"G59.mp3","60":"G60.mp3","61":"O61.mp3","62":"O62.mp3","63":"O63.mp3","64":"O64.mp3","65":"O65.mp3","66":"O66.mp3","67":"O67.mp3","68":"O68.mp3","69":"O69.mp3","70":"O70.mp3","71":"O71.mp3","72":"O72.mp3","73":"O73.mp3","74":"O74.mp3","75":"O75.mp3"};
  const rawPlay=HTMLMediaElement.prototype.play;
  const heard=new Set();
  let round=0,draws=[],latest='',lastStateAt=0,active=null,pending=null,grace=null;
  let request=null,serial=0,wakeAt=-Infinity,loop=null;
  const soundOn=()=>$('sound')?.getAttribute('aria-pressed')!=='false';
  const label=n=>Number.isInteger(n)&&n>=1&&n<=75?'BINGO'[Math.floor((n-1)/15)]+n:'';
  const set=(id,text)=>{const el=$(id);if(el&&el.textContent!==text)el.textContent=text;};
  const stamp=n=>`${round}:${label(n)}`;
  function identify(media){
    try{
      const url=new URL(media.currentSrc||media.src,location.href);
      if(url.origin!==callBase.origin||!url.pathname.startsWith(callBase.pathname))return null;
      const name=decodeURIComponent(url.pathname.slice(callBase.pathname.length));
      const entry=Object.entries(files).find(([,file])=>file===name);
      if(entry)return Number(entry[0]);
      const match=name.match(/^([BINGO])[-_ ]?0*(\d{1,2})\.mp3$/i);
      const n=match?Number(match[2]):0;
      return match&&label(n)[0]===match[1].toUpperCase()?n:null;
    }catch(_){return null;}
  }
  function cancelPending(){clearTimeout(grace);grace=null;pending=null;}
  function stopActive(){
    const previous=active;active=null;
    if(previous){clearTimeout(previous.timer);try{previous.media.pause();}catch(_){};previous.finish();if(!previous.owned)queueMicrotask(()=>previous.media.dispatchEvent(new Event('ended')));}
  }
  function attachCompletion(media,key,owned){
    const entry={media,key,owned,started:false,timer:null,finish:null};
    const finish=()=>{
      clearTimeout(entry.timer);media.removeEventListener('ended',finish);media.removeEventListener('error',finish);
      if(active===entry)active=null;
    };
    entry.finish=finish;media.addEventListener('ended',finish);media.addEventListener('error',finish);
    entry.timer=setTimeout(()=>{if(active===entry)stopActive();else finish();},6000);
    active=entry;return entry;
  }
  function playTracked(media,key,owned){
    if(active&&active.media===media&&active.key===key)return active.promise||Promise.resolve();
    if(active)stopActive();
    const entry=attachCompletion(media,key,owned);
    let result;
    try{result=rawPlay.call(media);}catch(error){entry.finish();return Promise.reject(error);}
    entry.promise=Promise.resolve(result).then(()=>{
      if(active===entry){entry.started=true;heard.add(key);}
    },error=>{entry.finish();throw error;});
    return entry.promise;
  }
  // Only recorded ball calls are intercepted; music, host video and other audio are untouched.
  // A suppressed legacy duplicate receives its own completion event, so a caller awaiting
  // the media's ended event is not left waiting forever.
  function skip(media){queueMicrotask(()=>media.dispatchEvent(new Event('ended')));return Promise.resolve();}
  HTMLMediaElement.prototype.play=function(){
    const n=identify(this);
    if(!n||!round)return rawPlay.apply(this,arguments);
    const key=stamp(n);
    if(!soundOn()||heard.has(key)||(latest&&label(n)!==latest))return skip(this);
    if(active?.key===key){if(active.media===this)return active.promise||Promise.resolve();return skip(this);}
    if(pending?.key===key)cancelPending();
    return playTracked(this,key,false);
  };
  function recoverVoice(immediate=false){
    const n=draws.at(-1),key=stamp(n);
    if(!n||!soundOn()||heard.has(key)||active?.key===key||!files[n])return;
    if(pending?.key===key&&!immediate)return;
    cancelPending();
    const item={key,n};pending=item;
    const run=()=>{
      if(pending!==item)return;pending=null;grace=null;
      if(!soundOn()||key!==stamp(draws.at(-1))||heard.has(key)||active?.key===key)return;
      const media=new Audio(new URL(files[n],callBase).href);
      media.preload='auto';
      playTracked(media,key,true).catch(()=>{});
    };
    if(immediate)run();else grace=setTimeout(run,180);
  }
  function render(){
    set('connection','LIVE');
    set('drawn',`${draws.length} balls drawn`);set('draw-count',`${draws.length} / 75`);
    set('last',latest||'\u2014');set('display-ball',latest||'\u2014');
    set('announcement',latest?`Now announcing ${latest}`:'Waiting for next draw');
    if(latest)set('extracted',String(draws.at(-1)));else set('extracted','\u2605');
  }
  function accept(state,immediate=false){
    const id=Number(state?.round?.id),next=state?.draws;
    if(!Number.isSafeInteger(id)||id<=0||!Array.isArray(next))return false;
    const numbers=next.map(Number);
    if(numbers.some(n=>!label(n))||new Set(numbers).size!==numbers.length)return false;
    if(id<round||(id===round&&(numbers.length<draws.length||draws.some((n,i)=>numbers[i]!==n))))return false;
    const freshRound=id!==round;
    if(freshRound){cancelPending();stopActive();heard.clear();round=id;draws=[];latest='';}
    const previous=latest;draws=numbers;latest=label(draws.at(-1));lastStateAt=Date.now();
    if(previous!==latest){cancelPending();if(active&&active.key!==stamp(draws.at(-1)))stopActive();}
    render();
    // Same-round wake works even with no additional draws since the last snapshot.
    if(latest&&String(state.round.state).toLowerCase()!=='settled')recoverVoice(immediate);
    return true;
  }
  window.addEventListener('bingo:state',e=>accept(e.detail));
  async function poll(force=false){
    if(request&&!force)return;
    if(request)request.abort();
    const token=++serial,controller=new AbortController();request=controller;
    const timeout=setTimeout(()=>controller.abort(),5000);
    try{
      const response=await fetch('/api/state',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},signal:controller.signal});
      if(token!==serial||!response.ok)return;
      const data=await response.json();if(token===serial)accept(data,force);
    }catch(_){}finally{clearTimeout(timeout);if(token===serial)request=null;}
  }
  function wake(){
    if(document.hidden)return;
    if(Date.now()-wakeAt<300)return;wakeAt=Date.now();
    cancelPending();
    // Discard a suspended, not-yet-started recording; do not repeat heard calls.
    if(active&&!active.started)stopActive();
    void poll(true);
  }
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)wake();});
  for(const event of ['focus','pageshow','online'])window.addEventListener(event,wake);
  $('sound')?.addEventListener('click',()=>queueMicrotask(()=>{if(soundOn()){void poll(true);}else{cancelPending();stopActive();}}));
  const connection=$('connection');
  if(connection)new MutationObserver(()=>{if(connection.textContent.trim().toUpperCase()==='CONNECTED')set('connection','LIVE');}).observe(connection,{childList:true,characterData:true,subtree:true});
  // The normal game retains board/card rendering. This helper never redispatches state.
  loop=setInterval(()=>void poll(),2200);void poll();
  window.BingoLiveController={poll:()=>poll(true),latestKey:()=>latest,roundId:()=>round,drawCount:()=>draws.length,lastStateAt:()=>lastStateAt};
})();
