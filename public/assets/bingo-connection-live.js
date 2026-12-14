(()=>{
  'use strict';

  function normalize(){
    const el=document.getElementById('connection');
    if(!el)return;
    const value=String(el.textContent||'').trim().toUpperCase();
    if(value==='CONNECTED'||value==='LIVE'){
      if(el.textContent!=='LIVE')el.textContent='LIVE';
    }
  }

  function attach(){
    const el=document.getElementById('connection');
    if(!el)return;
    normalize();

    const observer=new MutationObserver(normalize);
    observer.observe(el,{childList:true,characterData:true,subtree:true});

    window.addEventListener('bingo:state',normalize);
    window.addEventListener('focus',normalize);
    window.addEventListener('pageshow',normalize);
    document.addEventListener('visibilitychange',()=>{
      if(!document.hidden)normalize();
    });
  }

  if(document.readyState==='loading'){
    document.addEventListener('DOMContentLoaded',attach,{once:true});
  }else{
    attach();
  }
})();
