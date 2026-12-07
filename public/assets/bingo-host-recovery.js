(()=>{
  'use strict';
  const video=document.querySelector('.host-video');
  if(!video)return;
  video.muted=true;
  video.defaultMuted=true;
  video.autoplay=true;
  video.loop=true;
  video.playsInline=true;
  video.preload='auto';
  let fallback=false,failures=0,started=false,lastTime=-1,stalledChecks=0,pending=false;
  const mp4=video.querySelector('source[type="video/mp4"]')?.src;
  const host=video.closest('.host-container');
  const button=document.createElement('button');
  button.type='button';button.textContent='Play host';button.setAttribute('aria-label','Resume Bingo host video');
  button.style.cssText='position:absolute;z-index:4;left:50%;top:50%;transform:translate(-50%,-50%);padding:9px 14px;border:1px solid #ffe39a;border-radius:9px;background:#14245c;color:#ffe39a;font:700 12px sans-serif;cursor:pointer';
  button.hidden=true;
  if(host)host.appendChild(button);
  function switchSource(){
    if(fallback||!mp4)return false;
    fallback=true;failures=0;stalledChecks=0;lastTime=-1;
    video.src=mp4;
    video.classList.add('host-fallback');
    video.load();
    return true;
  }
  async function resume(){
    if(document.hidden||pending)return;
    if(!video.paused && !video.ended && video.readyState>=2){button.hidden=true;return;}
    pending=true;
    try{
      await video.play();
      started=true;failures=0;button.hidden=true;
    }catch(_){
      failures++;
      if(failures>=2 && switchSource()){
        pending=false;
        resume();return;
      }
      button.hidden=false;
    }finally{pending=false;}
  }
  button.addEventListener('click',resume);
  video.addEventListener('playing',()=>{started=true;button.hidden=true;stalledChecks=0;});
  video.addEventListener('canplay',resume);
  video.addEventListener('error',()=>{if(switchSource())resume();else button.hidden=false;});
  video.addEventListener('stalled',()=>{if(!document.hidden)resume();});
  video.addEventListener('ended',resume);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden){lastTime=-1;stalledChecks=0;resume();}});
  window.addEventListener('pageshow',resume);
  const watcher=setInterval(()=>{
    if(document.hidden)return;
    if(video.error){if(switchSource())resume();else button.hidden=false;return;}
    if(video.paused){resume();return;}
    const time=video.currentTime;
    if(lastTime>=0 && Math.abs(time-lastTime)<0.12 && video.readyState>=2){
      stalledChecks++;
      if(stalledChecks>=3){
        if(switchSource())resume();
        else {video.pause();resume();}
        stalledChecks=0;
      }
    }else stalledChecks=0;
    lastTime=time;
  },3000);
  window.addEventListener('pagehide',()=>clearInterval(watcher),{once:true});
  resume();
})();
