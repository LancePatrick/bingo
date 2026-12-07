(()=>{
 'use strict';
 const $=id=>document.getElementById(id), csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
 const messages=$('chat-messages'); if(!messages)return;
 const chatForm=$('chat-form'),input=$('chat-text');
 const dock=$('chat-dock'),toggle=$('chat-toggle'),unreadBubble=$('chat-unread');
 let unread=0;
 const isChatOpen=()=>!!dock?.classList.contains('open') || (window.matchMedia('(hover: hover) and (pointer: fine)').matches && !!dock?.matches(':hover'));
 function clearUnread(){unread=0;if(unreadBubble){unreadBubble.textContent='0';unreadBubble.hidden=true;}}
 function renderUnread(){if(unreadBubble){unreadBubble.textContent=String(Math.min(unread,99));unreadBubble.hidden=unread===0;}}
 function setChatOpen(open){if(!dock||!toggle)return;dock.classList.toggle('open',open);toggle.setAttribute('aria-expanded',String(open));if(open)clearUnread();}
 toggle?.addEventListener('click',()=>setChatOpen(!dock.classList.contains('open')));
 dock?.addEventListener('mouseenter',()=>{if(isChatOpen())clearUnread();});
 document.addEventListener('keydown',event=>{if(event.key==='Escape')setChatOpen(false);});
 document.addEventListener('click',event=>{if(dock&&!dock.contains(event.target))setChatOpen(false);});
 
 let chatId=0,loadingChat=false,initial=true,lastResult=null,lastShown=0;
 const posted=new Set();
 const formatMoney=v=>'₱'+(Number(v||0)/100).toFixed(4);
 const esc=s=>String(s??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'",'&#39;');
 const winnerName=w=>{const name=String(w?.player_name??'').trim();const preview=!!(w?.demo===true||w?.is_demo===true||w?.preview===true||w?.simulated===true||w?.is_preview===true);return preview?`${name.split(/\s+/u)[0]||'Player'} *******`:name;};
 function append(message){
   if(posted.has(Number(message.id)))return;
   posted.add(Number(message.id));
   if(!initial && !isChatOpen()){unread++;renderUnread();}
   const el=document.createElement('div');el.className='chat-entry';
   const name=document.createElement('strong'),content=document.createElement('span'),time=document.createElement('small');
   name.textContent=message.player_name;content.textContent=message.body;
   time.textContent=new Date(message.created_at).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});
   el.append(name,content,time);messages.append(el);
   while(messages.childElementCount>70)messages.firstElementChild.remove();
   messages.scrollTop=messages.scrollHeight;
 }
 async function loadChat(){
   if(document.hidden||loadingChat)return;
   loadingChat=true;
   try{
     const res=await fetch('/api/chat?after='+chatId,{headers:{Accept:'application/json'},cache:'no-store'});
     if(!res.ok)return;
     const result=await res.json();
     if(initial){messages.textContent='';}
     for(const msg of result.messages||[]){append(msg);chatId=Math.max(chatId,Number(msg.id));}
     if(initial){initial=false;clearUnread();}
     if(chatForm){
       input.disabled=result.chat_enabled===false;
       input.placeholder=result.chat_enabled===false?'Chat is temporarily paused':'Type a message...';
       chatForm.querySelector('button').disabled=result.chat_enabled===false;
     }
   }catch(_){ /* keep existing chat available while offline */ }
   finally{loadingChat=false;}
 }
 const feedback=document.createElement('p');
 feedback.id='chat-feedback';feedback.className='chat-feedback';feedback.setAttribute('role','status');
 feedback.setAttribute('aria-live','polite');
 if(chatForm)chatForm.insertAdjacentElement('afterend',feedback);
 let sending=false, retryUntil=0, retryTimer=null;
 function showFeedback(message,isError=false){feedback.textContent=message;feedback.classList.toggle('is-error',isError);}
 function updateCooldown(){
   const seconds=Math.max(0,Math.ceil((retryUntil-Date.now())/1000));
   const send=chatForm?.querySelector('button');
   if(send)send.disabled=sending || seconds>0 || input?.disabled;
   if(seconds>0){showFeedback(`Chat limit reached. Try again in ${seconds}s. Your message is saved.`,true);}
   else if(retryTimer){clearInterval(retryTimer);retryTimer=null;showFeedback('You can send your message now.');}
 }
 if(chatForm)chatForm.addEventListener('submit',async event=>{
   event.preventDefault();
   if(sending||Date.now()<retryUntil){updateCooldown();return;}
   const message=input.value.trim();if(!message)return;
   const button=chatForm.querySelector('button');sending=true;button.disabled=true;
   showFeedback('Sending...');
   try{
     const res=await fetch('/api/chat',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,Accept:'application/json'},body:JSON.stringify({message})});
     if(res.status===429){
       const retryHeader=Number.parseInt(res.headers.get('Retry-After')||'30',10);
       retryUntil=Date.now()+Math.max(2,Math.min(60,Number.isFinite(retryHeader)?retryHeader:30))*1000;
       if(!retryTimer)retryTimer=setInterval(updateCooldown,1000);
       updateCooldown();return;
     }
     if(!res.ok){
       const result=await res.json().catch(()=>({}));
       throw new Error(result?.errors?.message?.[0]||result.message||'Could not send your message');
     }
     input.value='';showFeedback('Message sent.');await loadChat();
   }catch(err){showFeedback(err.message,true);}
   finally{sending=false;updateCooldown();input.focus();}
 });
 function patternCells(pattern){
   const configs={
     corners:[0,4,20,24],
     x:[0,4,6,8,12,16,18,20,24],
     checkered:Array.from({length:25},(_,i)=>i).filter(i=>(Math.floor(i/5)+(i%5))%2===0),
     plus:[2,7,10,11,12,13,14,17,22],
     blackout:Array.from({length:25},(_,i)=>i)
   };
   if(pattern==='line')return new Set([10,11,12,13,14]);
   return new Set(configs[pattern]||[]);
 }
 function winningCells(numbers, called, pattern, roundMasks={}){
   const hit=i=>Number(numbers[i])===0||called.includes(Number(numbers[i]));
   const full=indices=>indices.every(hit);
   const configs={
     corners:[0,4,20,24],
     x:[0,4,6,8,12,16,18,20,24],
     checkered:Array.from({length:25},(_,i)=>i).filter(i=>(Math.floor(i/5)+(i%5))%2===0),
     plus:[2,7,10,11,12,13,14,17,22],
     blackout:Array.from({length:25},(_,i)=>i)
   };
   if(pattern==='line'){
     for(let j=0;j<5;j++){
       const row=Array.from({length:5},(_,c)=>j*5+c);
       const col=Array.from({length:5},(_,r)=>r*5+j);
       if(full(row))return new Set(row);
       if(full(col))return new Set(col);
     }
     return new Set();
   }
   const cells=pattern==='corners'&&Array.isArray(roundMasks?.corners_cells)?roundMasks.corners_cells:(configs[pattern]||[]);
   return new Set(full(cells)?cells:[]);
 }
 function showResult(result){
   const modal=$('result-modal'),container=$('result-winners');if(!modal||!container)return;
   const winners=(result.winners||[]).filter(w=>w.type==='card');
   const called=(result.draws||[]);
   container.innerHTML=winners.length?winners.map(w=>{
     const main=`<div class="result-winner-header"><b>${esc(winnerName(w))}</b><strong>${formatMoney(w.prize_cents)}</strong></div>${w.demo?'<small>PREVIEW RESULT · NOT A PAID WIN</small>':''}`;
     if(w.type!=='card')return `<article class="result-winner">${main}<p>${w.type==='bonus'?'Pool-Funded Bonus Win':'Star Bonus'}</p></article>`;
     const highlights=w.demo?patternCells(w.pattern):winningCells(w.numbers||[],called,w.pattern,result.pattern_masks||{});
     const board=(w.numbers||[]).map((n,i)=>`<span class="${Number(n)===0?'free':called.includes(Number(n))?'hit':''} ${highlights.has(i)?'winning-combo':''}">${Number(n)===0?'FREE':Number(n)}</span>`).join('');
     return `<article class="result-winner">${main}<p>Card #${Number(w.card_id)} · ${esc(w.pattern)}${w.demo?' · PREVIEW':''}</p><div class="result-card"><div class="result-letters">${'BINGO'.split('').map(x=>'<b>'+x+'</b>').join('')}</div><div class="result-cells">${board}</div></div></article>`;
   }).join(''):'<p>No cash prizes awarded in this round.</p>';
   $('result-title').textContent='Round #'+result.round_id+' · Results';modal.classList.remove('hidden');
 }
 function closeResult(){$('result-modal')?.classList.add('hidden');}
 ['result-close','result-dismiss','result-done'].forEach(id=>$(id)?.addEventListener('click',closeResult));
 window.addEventListener('bingo:state',event=>{
   const state=event.detail;
   window.__lastBingoDraws=state.draws||[];
   const result=state.latest_result;
   const winnerList=$('verified-winners');
   if(winnerList){
     winnerList.replaceChildren();
     const current=Array.isArray(state.pattern_winners)?state.pattern_winners:[];
     const winners=(current.length?current:(Number(result?.round_id)===Number(state.round?.id)?(result?.winners||[]):[])).filter(w=>w.type==='card');
     if(!winners.length){const empty=document.createElement('span');empty.className='muted';empty.textContent='No current-round winners yet.';winnerList.append(empty);}
     else for(const w of winners.slice(0,12)){
       const item=document.createElement('div');item.className='verified-winner-item';
       const name=document.createElement('strong');name.textContent=winnerName(w);
       const label=document.createElement('small');label.textContent=(w.demo?'PREVIEW · ':'')+(w.type==='card'?String(w.pattern).toUpperCase():w.type==='star'?'STAR BONUS':'BONUS WIN');
       const prize=document.createElement('b');prize.textContent=w.pending?'AWAITING SETTLEMENT':formatMoney(w.prize_cents);
       item.append(name,label,prize);winnerList.append(item);
     }
   }
   if(!result)return;
   if(lastResult===null){lastResult=Number(result.round_id);return;}
   if(Number(result.round_id)<=lastResult)return;
   lastResult=Number(result.round_id);
   if((result.winners||[]).length)showResult(result);
 });
 loadChat();setInterval(loadChat,6500);
})();
