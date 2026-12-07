(()=>{
  'use strict';
  const sidebar=document.getElementById('portal-sidebar');
  const toggle=document.getElementById('portal-menu-toggle');
  const backdrop=document.getElementById('portal-backdrop');
  function openMenu(value){
    if(!sidebar||!toggle)return;
    const open=Boolean(value);
    sidebar.classList.toggle('open',open);
    document.body.classList.toggle('menu-open',open);
    toggle.setAttribute('aria-expanded',String(open));
    if(backdrop)backdrop.hidden=!open;
  }
  if(toggle)toggle.addEventListener('click',()=>openMenu(!sidebar.classList.contains('open')));
  if(backdrop)backdrop.addEventListener('click',()=>openMenu(false));
  if(sidebar)sidebar.querySelectorAll('nav a').forEach(link=>link.addEventListener('click',()=>openMenu(false)));
  window.addEventListener('keydown',event=>{if(event.key==='Escape')openMenu(false)});
  document.querySelectorAll('[data-confirm]').forEach(form=>{
    form.addEventListener('submit',event=>{
      if(!window.confirm(form.getAttribute('data-confirm')||'Confirm this action?'))event.preventDefault();
    });
  });
  async function copyFrom(input){
    if(!input)return;
    let worked=false;
    try{
      if(navigator.clipboard&&window.isSecureContext){await navigator.clipboard.writeText(input.value);worked=true;}
    }catch(_){worked=false;}
    if(!worked){
      input.focus();input.select();
      try{worked=document.execCommand('copy');}catch(_){worked=false;}
      input.setSelectionRange(0,0);
    }
    return worked;
  }
  document.querySelectorAll('button[data-copy-target]').forEach(button=>{
    button.addEventListener('click',async()=>{
      const input=document.getElementById(button.dataset.copyTarget);
      const ok=await copyFrom(input);
      const old=button.textContent;
      button.textContent=ok?'Copied ✓':'Select and copy';
      if(!ok&&input){input.focus();input.select();}
      window.setTimeout(()=>{button.textContent=old},1800);
    });
  });
})();

// L1 / L2 / L3 direct-agent commission allocation previews.
document.querySelectorAll('.commission-slider-form').forEach(form=>{
 const rate=form.querySelector('.commission-range'), cap=form.querySelector('.commission-cap-range');
 const output=form.querySelector('.commission-rate-display'),capOutput=form.querySelector('.commission-cap-display');
 const effective=form.querySelector('.commission-effective'),relative=form.querySelector('.commission-relative');
 if(!rate||!cap)return;
 const pool=Number(form.dataset.poolBp||0), parent=Number(form.dataset.parentBp||0);
 const fmt=n=>(n/100).toFixed(2)+'%';
 const preview=()=>{
  const bp=Math.round(Number(rate.value)*100);
  output.textContent=fmt(bp);capOutput.textContent=fmt(Math.round(Number(cap.value)*100));
  const relativeBp=Math.floor(parent*bp/10000);
  const grossBp=Math.floor(pool*relativeBp/10000);
  relative.textContent=fmt(relativeBp);effective.textContent='~'+fmt(grossBp);
 };
 rate.addEventListener('input',preview);cap.addEventListener('input',preview);preview();
});

// Server-scoped autocomplete: never trust a browser-provided recipient ID.
(function(){
 const inputs=document.querySelectorAll('.load-target-search[data-select]');
 inputs.forEach(input=>{
   const select=document.getElementById(input.dataset.select);if(!select)return;
   const role=input.dataset.role||'player';let controller=null,timer=null;
   function setResults(items){
     const current=select.value;select.replaceChildren(new Option('Select '+role,'',true,false));
     items.forEach(row=>{
       const label=row.name+' — '+row.email+(row.agent_level?' · L'+row.agent_level:'');
       select.add(new Option(label,String(row.id),false,String(row.id)===current));
     });
   }
   input.addEventListener('input',()=>{
     clearTimeout(timer);if(controller)controller.abort();
     const q=input.value.trim();
     timer=setTimeout(async()=>{
       controller=new AbortController();
       try{
         const response=await fetch('/api/load-targets?role='+encodeURIComponent(role)+'&q='+encodeURIComponent(q),{headers:{Accept:'application/json'},signal:controller.signal,cache:'no-store'});
         if(!response.ok)return;
         const result=await response.json();setResults(result.results||[]);
       }catch(error){if(error.name!=='AbortError')setResults([]);}
     },240);
   });
 });
})();
