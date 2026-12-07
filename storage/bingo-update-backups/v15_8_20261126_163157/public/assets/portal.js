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

// Accurate 4-decimal commission setting controls. The numeric field is authoritative;
// the range is a quick adjustment only. Never round a saved rate on page load.
document.querySelectorAll('.commission-slider-form').forEach(form=>{
  const slider=form.querySelector('.commission-range');
  const exact=form.querySelector('.commission-precise');
  const capSlider=form.querySelector('.commission-cap-range');
  const capExact=form.querySelector('.commission-cap-precise');
  const output=form.querySelector('.commission-rate-display');
  const capOutput=form.querySelector('.commission-cap-display');
  const relative=form.querySelector('.commission-relative');
  const effective=form.querySelector('.commission-effective');
  if(!slider||!exact)return;
  const poolPct=Number(form.dataset.poolBp||0)/100;
  const marginPct=Number(form.dataset.marginUnits||10000)/10000;
  const fmt=n=>Number(n).toFixed(4)+'%';
  function update(){
    const percent=Math.max(0,Math.min(Number(exact.max||0),Number(exact.value)||0));
    output.textContent=fmt(percent);
    if(capExact){
      const nextMax=Math.max(0,Math.min(Number(exact.max||0),percent-marginPct));
      capExact.max=nextMax.toFixed(4);
      if(capSlider)capSlider.max=nextMax.toFixed(4);
      if(Number(capExact.value)>nextMax){capExact.value=nextMax.toFixed(4);if(capSlider)capSlider.value=capExact.value;}
      if(capOutput)capOutput.textContent=fmt(Number(capExact.value)||0);
    }
    if(relative)relative.textContent=poolPct>0?fmt(100*percent/poolPct):'—';
    if(effective)effective.textContent=fmt(percent);
  }
  slider.addEventListener('input',()=>{exact.value=Number(slider.value).toFixed(4);update()});
  exact.addEventListener('input',()=>{slider.value=exact.value;update()});
  capSlider?.addEventListener('input',()=>{if(capExact){capExact.value=Number(capSlider.value).toFixed(4);update()}});
  capExact?.addEventListener('input',()=>{if(capSlider){capSlider.value=capExact.value;update()}});
  update();
});

const createRole=document.getElementById('admin-account-role');
if(createRole){
  const group=document.getElementById('current-password-group');
  const field=document.getElementById('confirm-admin-password');
  function syncRole(){const extra=createRole.value==='admin';group?.classList.toggle('is-hidden',!extra);if(field)field.required=extra;}
  createRole.addEventListener('change',syncRole);syncRole();
}
