(()=>{
  'use strict';
  const $=id=>document.getElementById(id);
  const palette=['#68ccff','#ff687e','#75e9ad','#fbc65b','#cd8eff'];
  let data=null,quantity=1,connected=false,voiceOn=true,serverOffset=0,drawCursor=0,lastRound=null,lastCardsSignature='',pending=false;
  let pollDelay=2500,refreshRunning=false,knownLiveWinners=new Set();
  const music=$('bg-music');let musicOn=false;
  const musicLevel=.26, duckLevel=musicLevel*.30;let fadeFrame=0;
  if(music)music.volume=musicLevel;
  const voiceQueue=[];let cueRunning=false,activeClip=null,voiceSession=0;
  const voiceBase=$('game-app')?.dataset.callAudioBase||'/assets/calls';
  const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
  const money=n=>{const v=Number(n);return Number.isFinite(v)?'\u20B1'+(v/100).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2}):'\u2014';};
  const letter=n=>'BINGO'[Math.floor((n-1)/15)]||'?';
  const patterns=[['corners','4 CORNERS'],['line','STRAIGHT LINE'],['x','X PATTERN'],['checkered','CHECKERED'],['plus','PLUS / CROSS'],['blackout','BLACKOUT']];
  const hitPattern=(name,index)=>{const r=Math.floor(index/5),c=index%5;const variant=data?.pattern_masks?.[name];if(name==='corners'&&Array.isArray(data?.pattern_masks?.corners_cells))return data.pattern_masks.corners_cells.includes(index);if(name==='corners'&&variant==='outer_box')return r===0||r===4||c===0||c===4;if(name==='line'&&variant==='vertical')return c===2;if(name==='line'&&variant==='diagonal')return r===c;return name==='corners'&&(r===0||r===4)&&(c===0||c===4)||name==='line'&&r===2||name==='x'&&(r===c||r+c===4)||name==='checkered'&&(r+c)%2===0||name==='plus'&&(r===2||c===2)||name==='blackout'};
  let toastHandle;
  function toast(message){const node=$('toast');node.textContent=message;node.classList.add('show');clearTimeout(toastHandle);toastHandle=setTimeout(()=>node.classList.remove('show'),3800);}
  function fadeMusicTo(target){
    if(!music)return;
    if(fadeFrame)cancelAnimationFrame(fadeFrame);
    const start=music.volume,from=performance.now(),duration=260;
    const animate=time=>{const t=Math.min(1,(time-from)/duration);music.volume=Math.max(0,Math.min(1,start+(target-start)*t));if(t<1)fadeFrame=requestAnimationFrame(animate);else fadeFrame=0;};
    fadeFrame=requestAnimationFrame(animate);
  }
  function resetVoice(){
    voiceSession++;voiceQueue.length=0;
    if(activeClip){activeClip.onended=activeClip.onerror=null;activeClip.pause();activeClip=null;}
    /* Legacy global TTS cancel disabled; leave the new voice system untouched. */
    cueRunning=false;fadeMusicTo(musicLevel);
  }
  function enqueueNumber(number){
    // Restore the existing recorded B01.mp3 ... O75.mp3 voice clips.
    if(voiceOn){voiceQueue.push({number});nextVoiceCue();}
  }
  function speak(text){
    // Legacy browser TTS disabled to avoid doubling with the newer voice system.
    return;
  }
  function nextVoiceCue(){
    // Recorded MP3 number calls only. No browser-generated TTS or voice fallback.
    if(!voiceOn||cueRunning||!voiceQueue.length)return;
    const cue=voiceQueue.shift(),session=voiceSession;
    if(!Number.isInteger(cue.number)||cue.number<1||cue.number>75){nextVoiceCue();return;}
    cueRunning=true;fadeMusicTo(duckLevel);
    let completed=false;
    const finish=()=>{
      if(completed||session!==voiceSession)return;
      completed=true;activeClip=null;cueRunning=false;
      if(voiceQueue.length)nextVoiceCue();else fadeMusicTo(musicLevel);
    };
    const file=`${letter(cue.number)}${String(cue.number).padStart(2,'0')}.mp3`;
    const clip=new Audio(`${voiceBase}/${file}`);
    activeClip=clip;clip.preload='auto';clip.volume=1;
    clip.onended=finish;
    clip.onerror=finish;
    clip.play().catch(finish);
  }
  function drawBoard(called){const hits=new Set(called),newest=called.at(-1);let html='';for(let c=0;c<5;c++){html+=`<div class="num letter letter-${'bingo'[c]}">${'BINGO'[c]}</div>`;for(let n=c*15+1;n<=c*15+15;n++)html+=`<div class="num ${hits.has(n)?'called':''} ${n===newest?'recent':''}">${n}</div>`;}$('board').innerHTML=html;}
  const escapeWinner=value=>String(value??'').replace(/[&<>\"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c]));
  const maskPreviewName=value=>`${String(value??'').trim().split(/\s+/u)[0]||'Player'} *******`;
    function drawPatterns(active, poolData=[]){
    const pools=new Map((Array.isArray(poolData)?poolData:[]).map(p=>[p.pattern,p]));
    const loading=!active, all=active==='all';
    const round=data?.round;
    const roundId=Number(round?.id);
    const latest=data?.latest_result;
    const sameRound=latest&&Number(latest.round_id)===roundId;
    // The /api/state winner feed may expose confirmed winners before settlement.
    // Do not mistake the previous round's results for current-round winners.
    const liveFeeds=[data?.pattern_winners,data?.live_pattern_winners,data?.live_winners,round?.pattern_winners];
    const live=liveFeeds.flatMap(feed=>Array.isArray(feed)?feed:[]).filter(w=>Number(w.round_id)===roundId);
    const currentWinners=[...live,...(sameRound&&Array.isArray(latest.winners)?latest.winners:[])];
    const referencePrizes={corners:5000,line:5000,x:7000,checkered:50000,plus:10000,blackout:20000};
    const escapeName=value=>String(value||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const candidate=(items,key)=>items.find(w=>w&&w.type==='card'&&w.pattern===key&&String(w.player_name||'').trim()&&(w.pending===true||Number(w.prize_cents)>0));
    const ballCount=Array.isArray(data?.draws)?data.draws.length:0;
    const cutoff=Number(round?.checkered_last_eligible_ball)||47;
    $('patterns').innerHTML=patterns.map(([key,label])=>{
      const p=pools.get(key);
      const raw=p?.pool_cents??p?.prize_pool_cents??p?.current_pool_cents;
      const hasLive=raw!==undefined&&raw!==null&&raw!==''&&Number.isFinite(Number(raw))&&Number(raw)>=0;
      const amount=Number.isFinite(Number(p?.prize_cents))&&p?.prize_cents!=null?Number(p.prize_cents):hasLive?Number(raw):referencePrizes[key];
      const winner=candidate(currentWinners,key);
      const allowed=!loading&&(all||key===active);
      const state=window.BingoPatternStatus?.state({pattern:key,hasWinner:!!winner,allowed,
        roundState:round?.canceled?'canceled':round?.state,ballsDrawn:ballCount,cutoff})
        ||(winner?'winner':allowed?'active':'upcoming');
      const status={winner:'HAVE A WINNER',closed:'CLOSED',active:'ACTIVE',upcoming:'UPCOMING'}[state];
      const safeName=winner?escapeName(winner.player_name):'';
      const displayAmount=winner?(winner.pending?'PENDING SETTLEMENT':money(winner.prize_cents)):'';
      return `<div class="pattern-tile ${state==='active'?'active':''} ${state==='winner'?'claimed has-winner':''} ${state==='closed'?'closed':''}">
        <span class="pattern-status-badge">${status}</span>
        <div class="pattern-mini">${Array.from({length:25},(_,i)=>`<i class="${hitPattern(key,i)?'on':''}"></i>`).join('')}</div>
        <strong>${label}</strong>
        ${winner?`<div class="pattern-result-details"><span class="winner-context">${winner.pending?'CURRENT ROUND · AWAITING SETTLEMENT':'PAID WIN'}</span><b title="${safeName}">${safeName}</b><small>${displayAmount}</small></div>`:
        `<div class="pattern-prize-display"><span>${state==='closed'?'PRIZE CLOSED':'PRIZE POOL'}</span><b>${money(amount)}</b></div>`}
      </div>`;
    }).join('');
    $('pattern-name').textContent=loading?'VERIFYING ROUND SETTINGS':all?'ALL 6 PATTERNS LIVE':'LEGACY ROUND - '+(patterns.find(p=>p[0]===active)?.[1]||'BINGO');
  }

  

  
  function drawCards(cards,called){const signature=JSON.stringify([cards,called]);if(lastCardsSignature===signature)return;lastCardsSignature=signature;const seen=new Set(called);$('cardcount').textContent='('+cards.length+')';if(!cards.length){$('cards').innerHTML='<div class="no-cards">Choose cards below, then press <strong>PLAY</strong> to enter the round.</div>';return;}
    $('cards').innerHTML=cards.map(card=>`<article class="bingo-card ${data?.round?.state==='settled'&&card.winner?'cardwin':''}"><div class="cardhead"><span>CARD #${card.id}</span><span>${data?.round?.state!=='settled'?'IN PLAY':card.winner?'★ BINGO WIN':'COMPLETED'}</span></div><div class="cardgrid">${'BINGO'.split('').map(x=>`<span class="cardletter">${x}</span>`).join('')}${card.numbers.map((num,i)=>`<div class="cardcell ${num===0?'free':seen.has(num)?'hit':''} ${card.star_index===i?'star-cell':''}">${num===0?'FREE':num}</div>`).join('')}</div>${(card.star_index!==null&&card.star_index!==undefined||Number(card.bonus_prize_cents)>0)?`<div class="card-star-summary">STAR BONUS TOTAL <b>${money(card.bonus_prize_cents||0)}</b></div>`:''}${(card.wins||[]).filter(w=>w.amount_cents>0).length?`<div class="card-pattern-awards">${card.wins.filter(w=>w.amount_cents>0).map(w=>`<span>${w.pattern.toUpperCase()} <b>${money(w.amount_cents)}</b></span>`).join('')}</div>`:''}</article>`).join('');
  }
  function setCountdown(){if(!data)return;const r=data.round,now=Date.now()+serverOffset;const remaining=r.state==='betting'?Math.max(0,Math.ceil((Date.parse(r.betting_ends_at)-now)/1000)):0;$('time').textContent=r.state==='betting'?`BETS CLOSE IN ${remaining}s`:r.state==='drawing'?`CALL EVERY ${r.draw_seconds}s`:'ROUND COMPLETE';}
  function setBall(number){const ball=$('extracted');ball.textContent=number??'★';ball.style.background=number?`radial-gradient(circle at 30% 20%, #fff, ${palette[Math.floor((number-1)/15)]} 45%,#172a81)`:'radial-gradient(circle at 35% 20%,#fff,#fed368 45%,#d58c1e 70%,#673b03)';ball.classList.remove('popping');void ball.offsetWidth;ball.classList.add('popping');$('display-ball').textContent=number?`${letter(number)}-${number}`:'—';}
  function render(){if(!data)return;const r=data.round,draws=data.draws;
    drawBoard(draws);drawPatterns(r.pattern,data.pattern_pools);drawCards(data.cards,draws);
    $('round').textContent='#'+String(r.id).padStart(4,'0');$('state').textContent=r.canceled?'CANCELLED':r.state==='drawing'?'DRAWING':r.state==='settled'?'COMPLETE':'BETTING';$('state').classList.toggle('drawing',r.state==='drawing');
    $('last').textContent=draws.length?letter(draws.at(-1))+'-'+draws.at(-1):'—';$('drawn').textContent=draws.length+' BALLS DRAWN';$('draw-count').textContent=draws.length+' / 75';$('wallet').textContent=money(data.wallet_cents);
    $('called-tower').innerHTML=draws.slice(-5).reverse().map(n=>`<span class="tower-ball" style="--ball:${palette[Math.floor((n-1)/15)]}"><small>${letter(n)}</small>${n}</span>`).join('');
    $('qty').textContent=quantity;$('total').textContent=money(quantity*data.price_cents);
    const canPay=data.wallet_cents>=quantity*data.price_cents;
    $('play').disabled=pending||!data.betting_enabled||r.state!=='betting'||!canPay;
    const why=!data.betting_enabled?(data.betting_unavailable_reason||'Betting is disabled by server configuration.'):r.state!=='betting'?`Betting is ${r.state}. The next round will open automatically.`:!canPay?'Insufficient balance. Load your wallet to play.':'';
    $('play').title=why||'Buy Bingo cards';
    $('play-status').textContent=why;
    $('play-status').hidden=!why;
    const lowPool=r.pattern!=='all'&&r.stake_cents<r.minimum_pool_stake_cents;
    const projectedBonusReserve=data.bonus_reserve_cents+(r.state==='settled'?0:Math.floor(r.stake_cents*r.low_pool_bonus_bp/10000));
    $('modeinfo').textContent=r.pattern==='all'?'':(lowPool?'BONUS FUND '+money(projectedBonusReserve)+' / '+money(r.low_pool_bonus_prize_cents):'PATTERN PRIZE ELIGIBLE');
    $('drawlist').innerHTML=draws.length?draws.slice(-12).reverse().map(n=>`<span class="draw-chip" style="--ball:${palette[Math.floor((n-1)/15)]}">${n}</span>`).join(''):'<span class="muted">Waiting for first draw...</span>';
    if(r.state==='betting')$('announcement').textContent=r.pattern==='all'?'All six patterns are eligible · betting closes soon':r.stake_cents<r.minimum_pool_stake_cents?'Below pattern threshold · funded bonus draw available after reserve reaches '+money(r.low_pool_bonus_prize_cents):'Get ready, Bingo players!';
    if(r.canceled)$('announcement').textContent='Round canceled · full stakes refunded';
    else if(r.state==='settled')$('announcement').textContent=r.winning_cards?`${r.winning_cards} WINNING CARD${r.winning_cards>1?'S':''} · ${r.pattern==='all'?'SIX PATTERN DRAW':r.pattern.toUpperCase()}`:(Number(r.payout_rule_version)===3?'Round complete · Check your cards for results':(r.bonus_payout_cents>0?'Pool-Funded BONUS WIN paid · no pattern win':(r.pattern==='all'?'Round settled · no paid winning cards':'Round settled · bonus reserve rolling forward')));
    setCountdown();
  }
  async function refresh(){
    if(refreshRunning||document.hidden)return;
    refreshRunning=true;
    try{const response=await fetch('/api/state',{cache:'no-store',headers:{Accept:'application/json'}});
      if(response.status===401){location.href='/login';return;}
      if(response.status===429){
        const retry=parseInt(response.headers.get('Retry-After')||'10',10);
        pollDelay=Math.min(60000,Math.max(10000,(Number.isFinite(retry)?retry:10)*1000));
        $('connection').textContent='RETRYING SOON';
        $('live-error').textContent=`The server is rate-limiting live updates (HTTP 429). Retrying in ${Math.ceil(pollDelay/1000)}s.`;
        $('live-error').hidden=false;
        return;
      }
      if(!response.ok){
        const failure=await response.json().catch(()=>({}));
        throw new Error((failure.message||`Live game API failed (HTTP ${response.status})`).slice(0,200));
      }
      pollDelay=2500;
      $('live-error').hidden=true;$('live-error').textContent='';
      const incoming=await response.json();
      if(!incoming.round||!Array.isArray(incoming.draws)||!Array.isArray(incoming.cards)) throw new Error('Invalid live game response. Ask administrator to run bingo:doctor.');serverOffset=Date.parse(incoming.server_time)-Date.now();$('connection').textContent='CONNECTED';$('connection').parentElement.classList.add('online');
      if(connected&&incoming.round.id!==lastRound){toast('A new Bingo round is open!');resetVoice();drawCursor=0;setBall(null);lastCardsSignature='';knownLiveWinners.clear();}
      if(connected&&incoming.round.id===lastRound&&incoming.draws.length>drawCursor){const newCalls=incoming.draws.slice(drawCursor);const n=newCalls.at(-1);setBall(n);$('announcement').textContent=`${letter(n)} — ${n}!`;if(!document.hidden){resetVoice();enqueueNumber(n);}}
      if(!connected&&incoming.draws.length){const n=incoming.draws.at(-1);setBall(n);$('announcement').textContent=`${letter(n)} — ${n}!`; }
      if(connected&&incoming.round.id===lastRound&&incoming.round.state==='settled'&&data?.round.state!=='settled'){
        toast('Round settled · check your cards and wallet');speak('The Bingo round is complete.');
      }
      const liveWinners=Array.isArray(incoming.pattern_winners)?incoming.pattern_winners.filter(w=>w.type==='card'&&Number(w.round_id)===Number(incoming.round.id)&&(w.pending===true||Number(w.prize_cents)>0)):[];
      const winnerKeys=new Set(liveWinners.map(w=>`${w.round_id}:${w.pattern}:${w.card_id}`));
      const announced=connected&&incoming.round.id===lastRound
        ? liveWinners.filter(w=>!knownLiveWinners.has(`${w.round_id}:${w.pattern}:${w.card_id}`)) : [];
      knownLiveWinners=winnerKeys;
      connected=true;data=incoming;lastRound=incoming.round.id;drawCursor=incoming.draws.length;render();
      if(announced.length){
        const winner=announced[0];const label=patterns.find(p=>p[0]===winner.pattern)?.[1]||winner.pattern;
        $('announcement').textContent=`CURRENT ROUND WINNER · ${winner.player_name} · ${label}`;
        toast(`${winner.player_name} · ${label} · current round winner`);
        speak(`${winner.player_name}, ${label} winner. Awaiting settlement.`);
      }
      window.dispatchEvent(new CustomEvent('bingo:state',{detail:incoming}));
    }catch(e){
      pollDelay=Math.min(30000,Math.max(5000,pollDelay*2));
      $('connection').textContent='LIVE GAME OFFLINE';
      $('connection').parentElement.classList.remove('online');
      $('live-error').textContent=e.message||'Cannot load live Bingo data. Ask administrator to run php artisan bingo:doctor.';
      $('live-error').hidden=false;
      $('play-status').textContent='Betting is unavailable until the game reconnects.';
      $('play-status').hidden=false;
    }
    finally{refreshRunning=false;}
  }
  function initMachine(){
    const cloud=$('balls');let html='';
    // Each ball moves independently: no synchronized rotation of the container contents.
    for(let i=0;i<25;i++){
      const n=(i*13)%75+1,c=Math.floor((n-1)/15);
      const col=i%5,row=Math.floor(i/5);
      const x=13+col*16+((i*11)%9)-4,y=12+row*15+((i*7)%9)-4;
      const dx=(i*17)%45-22,dy=-((i*11)%37+12);
      const bx=(i*23)%41-20,by=(i*19)%30+4;
      const duration=(2.7+(i*7)%13*.23).toFixed(2);
      html+=`<div class="machine-ball" data-letter="${letter(n)}" style="left:${x}%;top:${y}%;--ball:${palette[c]};--dx:${dx}px;--dy:${dy}px;--bx:${bx}px;--by:${by}px;--duration:${duration}s;--delay:-${(i*.37).toFixed(2)}s;z-index:${10+i%5}"><span>${n}</span></div>`;
    }
    cloud.innerHTML=html;
  }
  function key(){if(crypto?.randomUUID)return crypto.randomUUID().replaceAll('-','');return 'bet'+Date.now()+Math.random().toString(36).slice(2,15);}
  async function api(path,payload){const r=await fetch(path,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(payload)});const result=await r.json().catch(()=>({}));if(!r.ok)throw new Error(Object.values(result.errors||{})[0]?.[0]||result.message||'Request failed');return result;}
  $('minus').onclick=()=>{quantity=Math.max(1,quantity-1);render()};$('plus').onclick=()=>{quantity=Math.min(40,quantity+1);render()};
  $('play').onclick=async()=>{if(!data||pending)return;pending=true;const requestKey=key();render();try{const result=await api('/api/cards',{quantity,request_key:requestKey});toast(`${result.cards.length} Bingo card${result.cards.length>1?'s':''} purchased!`);await refresh();}catch(e){toast(e.message);}finally{pending=false;render();}};
  $('sound').onclick=()=>{voiceOn=!voiceOn;$('sound').textContent=voiceOn?'\uD83D\uDD0A':'\uD83D\uDD07';$('sound').setAttribute('aria-pressed',String(voiceOn));if(!voiceOn)resetVoice();toast(voiceOn?'Host voice enabled':'Host voice muted')};
  $('music').onclick=async()=>{if(!music)return; if(musicOn){music.pause();musicOn=false;}else{try{await music.play();musicOn=true;fadeMusicTo(cueRunning?duckLevel:musicLevel);}catch(_){toast('Browser blocked music. Tap Music again to enable.');return;}}$('music').setAttribute('aria-pressed',String(musicOn));$('music').textContent=musicOn?'\u266B':'\u266A';$('music').title=musicOn?'Mute background music':'Play background music';toast(musicOn?'Background music playing':'Background music muted');};
  // BINGO_V1532B_MUSIC: auto-start on allowed browsers; retry on first interaction.
  // Retains original recorded MP3 Bingo announcements and manual mute behavior.
  let v1532bMusicWanted=true, v1532bStarting=false;
  const v1532bManualMusicClick=$('music').onclick;
  $('music').onclick=async()=>{
    v1532bMusicWanted=!musicOn;
    return v1532bManualMusicClick();
  };
  async function v1532bStartMusic(){
    if(!music||!v1532bMusicWanted||musicOn||v1532bStarting)return;
    v1532bStarting=true;
    try{
      await music.play();
      if(!v1532bMusicWanted){music.pause();musicOn=false;return;}
      musicOn=true;
      fadeMusicTo(cueRunning?duckLevel:musicLevel);
      const button=$('music');
      button.setAttribute('aria-pressed','true');
      button.textContent='\u266B';
      button.title='Mute background music';
    }catch(_){/* Autoplay blocked; try again after a user gesture. */}
    finally{v1532bStarting=false;}
  }
  function v1532bTryMusic(event){
    if(event.target?.closest?.('#music'))return;
    if(v1532bMusicWanted&&!musicOn)void v1532bStartMusic();
  }
  document.addEventListener('pointerdown',v1532bTryMusic,{passive:true});
  document.addEventListener('keydown',v1532bTryMusic);
  if(music){music.preload='auto';music.autoplay=true;void v1532bStartMusic();}
  window.addEventListener('pagehide',()=>{resetVoice();if(music)music.pause();});
  const host=document.querySelector('.host-video');if(host)host.addEventListener('loadedmetadata',()=>{if(host.currentSrc.endsWith('.mp4'))host.classList.add('host-fallback')});
  async function pollLoop(){await refresh();setTimeout(pollLoop,document.hidden?15000:pollDelay);}
  document.addEventListener('visibilitychange',()=>{resetVoice();if(!document.hidden)refresh();});
  initMachine();drawPatterns(null);drawBoard([]);pollLoop();setInterval(setCountdown,250);
})();
