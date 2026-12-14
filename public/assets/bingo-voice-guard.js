/* Bingo voice/audio guard v2.
 * Purpose:
 * - one ball announcement per ball
 * - normalize I-21 / I 21 / I21 to one canonical I21 display
 * - reset dedupe correctly on every new round
 * - provide a wake/recovery fallback only when the normal caller did not speak
 * This file does not create draws, rounds, winners, wallet entries or settlements.
 */
(()=>{
  'use strict';

  const app=document.getElementById('game-app');
  if(!app)return;

  const soundBtn=document.getElementById('sound');
  const callBase=String(app.dataset.callAudioBase||'/assets/calls').replace(/\/$/,'');
  const recent=new Map();
  const DUP_MS=2400;
  let roundId=null;
  let fallbackBusy=false;

  const originalMediaPlay=HTMLMediaElement.prototype.play;
  const synth=window.speechSynthesis||null;
  const originalSpeak=synth&&typeof synth.speak==='function' ? synth.speak.bind(synth) : null;

  const soundEnabled=()=>!soundBtn || soundBtn.getAttribute('aria-pressed')!=='false';

  function letterFor(n){
    n=Number(n)||0;
    if(n>=1&&n<=15)return 'B';
    if(n<=30)return 'I';
    if(n<=45)return 'N';
    if(n<=60)return 'G';
    if(n<=75)return 'O';
    return '';
  }

  function keyForNumber(n){
    n=Number(n)||0;
    const letter=letterFor(n);
    return letter?`${letter}${n}`:'';
  }

  function parseBall(value){
    const text=String(value||'')
      .replace(/\u2013|\u2014/g,'-')
      .replace(/\b([BINGO])\s*[- ]+\1\s*[- ]*(\d{1,2})\b/ig,'$1$2');

    let m=text.match(/\b([BINGO])\s*[-:]?\s*0*(\d{1,2})\b/i);
    if(!m)return null;

    const n=Number(m[2]);
    const expected=letterFor(n);
    if(!expected)return null;

    return {key:`${expected}${n}`,number:n,label:`${expected}${n}`,spoken:`${expected} ${n}`};
  }

  function parseBallFromSrc(src){
    const raw=decodeURIComponent(String(src||'')).split(/[?#]/)[0];
    const file=raw.split('/').pop()||'';
    return parseBall(file.replace(/\.[a-z0-9]+$/i,''));
  }

  function mark(key){
    if(key)recent.set(key,Date.now());
  }

  function wasRecent(key,windowMs=DUP_MS){
    const t=recent.get(key)||0;
    return Boolean(t&&Date.now()-t<windowMs);
  }

  function resetForRound(nextRoundId){
    const id=Number(nextRoundId);
    if(!Number.isInteger(id)||id<1)return;
    if(roundId!==id){
      roundId=id;
      recent.clear();
      fallbackBusy=false;
    }
  }

  // Prevent two MP3 callers from playing the same ball at the same time.
  HTMLMediaElement.prototype.play=function(){
    let ball=null;
    try{
      ball=parseBallFromSrc(this.currentSrc||this.src);
      if(ball){
        if(wasRecent(ball.key))return Promise.resolve();
        mark(ball.key);
      }
    }catch(_err){}
    const result=originalMediaPlay.apply(this,arguments);
    if(ball&&result&&typeof result.catch==='function'){
      result.catch(()=>{
        const markedAt=recent.get(ball.key)||0;
        if(markedAt&&Date.now()-markedAt<5000)recent.delete(ball.key);
      });
    }
    return result;
  };

  // Prevent duplicate speechSynthesis calls and normalize "I-21" to "I 21".
  if(synth&&originalSpeak){
    synth.speak=function(utterance){
      try{
        const ball=parseBall(utterance?.text);
        if(ball){
          if(wasRecent(ball.key))return;
          mark(ball.key);
          try{utterance.text=ball.spoken;}catch(_err){}
        }
      }catch(_err){}
      return originalSpeak(utterance);
    };
  }

  function mediaCandidates(n){
    const key=keyForNumber(n);
    if(!key)return [];
    const letter=key[0];
    const number=Number(n);
    return [
      `${callBase}/${letter}${number}.mp3`,
      `${callBase}/${letter}${String(number).padStart(2,'0')}.mp3`,
      `${callBase}/${key}.mp3`
    ];
  }

  function playRawAudio(url){
    return new Promise((resolve,reject)=>{
      const audio=new Audio(url);
      audio.preload='auto';
      let settled=false;
      const ok=()=>{if(settled)return;settled=true;resolve(true);};
      const fail=()=>{if(settled)return;settled=true;reject(new Error('audio failed'));};
      audio.addEventListener('ended',ok,{once:true});
      audio.addEventListener('error',fail,{once:true});
      const p=originalMediaPlay.call(audio);
      if(p&&typeof p.catch==='function')p.catch(fail);
      setTimeout(ok,4500);
    });
  }

  async function fallbackCall(n,nextRoundId){
    const number=Number(n);
    const key=keyForNumber(number);
    if(!key||!soundEnabled())return false;

    resetForRound(nextRoundId);

    // Give the normal caller a short chance to handle this ball first.
    await new Promise(r=>setTimeout(r,650));
    if(wasRecent(key,3000))return false;
    if(fallbackBusy)return false;

    fallbackBusy=true;
    mark(key);

    try{
      for(const url of mediaCandidates(number)){
        try{
          await playRawAudio(url);
          return true;
        }catch(_err){}
      }

      if(originalSpeak&&synth){
        const u=new SpeechSynthesisUtterance(`${key[0]} ${number}`);
        u.lang='en-PH';
        originalSpeak(u);
        return true;
      }
    }finally{
      fallbackBusy=false;
    }
    return false;
  }

  function normalizeNode(el){
    if(!el)return;
    const ball=parseBall(el.textContent);
    if(ball&&el.textContent.trim()!==ball.label){
      el.textContent=ball.label;
    }
  }

  function normalizeAnnouncement(el){
    if(!el)return;
    const text=String(el.textContent||'');
    const ball=parseBall(text);
    if(!ball)return;
    const fixed=text
      .replace(/\b([BINGO])\s*[- ]+\1\s*[- ]*(\d{1,2})\b/ig,(_,l,n)=>`${letterFor(Number(n))}${Number(n)}`)
      .replace(/\b([BINGO])\s*[-:]\s*0*(\d{1,2})\b/ig,(_,l,n)=>`${letterFor(Number(n))}${Number(n)}`);
    if(fixed!==text)el.textContent=fixed;
  }

  function normalizeVisibleLabels(){
    normalizeNode(document.getElementById('last'));
    normalizeNode(document.getElementById('display-ball'));
    normalizeAnnouncement(document.getElementById('announcement'));
  }

  const labelObserver=new MutationObserver(normalizeVisibleLabels);
  ['last','display-ball','announcement'].forEach(id=>{
    const el=document.getElementById(id);
    if(el)labelObserver.observe(el,{childList:true,characterData:true,subtree:true});
  });

  window.addEventListener('bingo:state',event=>{
    const state=event.detail||{};
    const id=Number(state?.round?.id);
    const draws=Array.isArray(state?.draws)?state.draws.map(Number).filter(Number.isFinite):[];
    if(Number.isInteger(id)&&id>0)resetForRound(id);
    normalizeVisibleLabels();

    // The normal game caller remains primary. This only supplies audio if it did not.
    if(draws.length){
      const latest=draws[draws.length-1];
      setTimeout(()=>{void fallbackCall(latest,id);},100);
    }
  });

  normalizeVisibleLabels();

  window.BingoVoiceGuard={
    parseBall,
    keyForNumber,
    resetForRound,
    wasRecent,
    fallbackCall,
    normalizeVisibleLabels
  };
})();
