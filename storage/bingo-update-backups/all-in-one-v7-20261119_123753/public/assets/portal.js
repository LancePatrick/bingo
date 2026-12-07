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
