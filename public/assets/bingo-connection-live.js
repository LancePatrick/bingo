(()=>{
  'use strict';

  function normalizeConnectionLabel(){
    const el=document.getElementById('connection');
    if(!el)return;

    const value=String(el.textContent||'').trim().toUpperCase();

    // Main bingo.js historically writes CONNECTED while the idle-resync helper
    // writes LIVE. Both mean the same healthy state, so expose one stable label.
    if(value==='CONNECTED'||value==='LIVE'){
      if(el.textContent!=='LIVE')el.textContent='LIVE';
    }
  }

  function attach(){
    const el=document.getElementById('connection');
    if(!el)return;

    normalizeConnectionLabel();

    const observer=new MutationObserver(()=>{
      normalizeConnectionLabel();
    });
    observer.observe(el,{childList:true,characterData:true,subtree:true});

    window.addEventListener('bingo:state',normalizeConnectionLabel);
    window.addEventListener('focus',normalizeConnectionLabel);
    document.addEventListener('visibilitychange',()=>{
      if(!document.hidden)normalizeConnectionLabel();
    });
    window.addEventListener('pageshow',normalizeConnectionLabel);
  }

  if(document.readyState==='loading'){
    document.addEventListener('DOMContentLoaded',attach,{once:true});
  }else{
    attach();
  }
})();
