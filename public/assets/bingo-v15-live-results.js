/* v15.26-force-botfix: presentation-only live results. Source of truth is /api/state. */
(()=>{
  'use strict';
  const app=document.getElementById('game-app');
  if(!app)return;
  const $=id=>document.getElementById(id);
  const botMode=app.dataset.botMode==='1';
  const localSamples=app.dataset.localExhibition==='1' && ['127.0.0.1','localhost'].includes(window.location.hostname);
  const patterns=['corners','line','x','checkered','plus','blackout'];
  const names={corners:'4 CORNERS',line:'STRAIGHT LINE',x:'X PATTERN',checkered:'CHECKERED',plus:'PLUS / CROSS',blackout:'BLACKOUT'};
  const milestones={corners:18,line:27,x:38,checkered:46,plus:53,blackout:70};
  const sampleFirstNames=['Mark', 'Ella', 'Alden', 'Clarisse', 'Kevin', 'Bea', 'Janelle', 'Rafael', 'Angela', 'Miguel', 'Hazel', 'Adrian', 'Nicole', 'Ryan', 'Trisha', 'Carlo', 'Kath', 'Enzo', 'Liam', 'Sophia', 'Ethan', 'Chloe', 'Nathan', 'Mia', 'Noah', 'Isabelle', 'Lucas', 'Maxine', 'Joshua', 'Bianca', 'Gabriel', 'Alyssa', 'Daniel', 'Andrea', 'Vincent', 'Camille', 'Patrick', 'Samantha', 'Christian', 'Alyana', 'James', 'Louise', 'Matthew', 'Denise', 'Elijah', 'Francesca', 'Oliver', 'Yna', 'Mateo', 'Regina', 'Jacob', 'Anne', 'Sebastian', 'Julia', 'Alexander', 'Kyla', 'Isaiah', 'Alexa', 'Dominic', 'Mikael', 'Adrianne', 'Jasmine', 'Janine', 'Nathaniel', 'Abby', 'Jerome', 'Francine', 'Jake', 'Ellaine', 'Kyle', 'Patricia', 'Andreae', 'Harvey', 'Celine', 'John', 'Mae', 'Marco', 'Louisea', 'Daryl', 'Kendra', 'Reign', 'Samanthae', 'Jomar', 'Liza', 'Paulo', 'Lenie', 'Francis', 'Ivy', 'Lester', 'Mica', 'Andre', 'Diana', 'Calvin', 'Rosalie', 'Jericho', 'Angeline', 'Jayson', 'Shaina', 'Cedrick', 'Marga', 'Miko', 'Ashley', 'Kent', 'Erica', 'Kenneth', 'Rhian', 'Brian', 'Sheena', 'Paolo', 'Ysabel', 'Alvin', 'Charm', 'Vince', 'Krisha', 'Allan', 'Michelle', 'Sean', 'Daniella', 'Jaymee', 'Arvin', 'Mika', 'Tina', 'Warren', 'Jasmin', 'Joven', 'Renzo', 'Rachelle', 'Edmar', 'Christine', 'Benjie', 'Lea', 'Kenji', 'April', 'Lyndon', 'Aubrey', 'Althea', 'Gerard', 'Roshan', 'Josiah', 'Kaye', 'Vincee', 'Mikay', 'Sarah', 'Jael', 'Nico', 'Thea', 'Jelo', 'Kylaine', 'Dianne', 'Nicolette', 'Elisha', 'Angelica', 'Darren', 'Justine', 'Bryan', 'Jessa', 'Cedie', 'Precious', 'Ralph', 'Rina', 'Jhonrei', 'Elmer', 'Gemma', 'Chester', 'Jewel', 'Francisca', 'Kenna', 'Aljon', 'Abbygael', 'Vincey', 'Arielle', 'Jules', 'Lexi', 'Theo', 'Nica', 'Daniell'];
  const defaultPrizes={corners:5000,line:5000,x:7000,checkered:50000,plus:10000,blackout:20000};
  const prizeFor=(state,pattern)=>{const p=(Array.isArray(state?.pattern_pools)?state.pattern_pools:[]).find(p=>p?.pattern===pattern);const n=Number(p?.prize_cents);return p?.prize_cents!=null&&Number.isSafeInteger(n)&&n>=0?n:defaultPrizes[pattern];};
  const make=(tag,className,text)=>{const el=document.createElement(tag);if(className)el.className=className;if(text!==undefined)el.textContent=String(text);return el;};
  const money=cents=>{const n=Number(cents);return Number.isFinite(n)&&n>=0?'\u20b1'+(n/100).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2}):'\u2014';};
  const masked=name=>{const first=String(name??'Player').trim().split(/\s+/u)[0]||'Player';return first+' *******';};
  const roundIsValid=state=>Number.isSafeInteger(Number(state?.round?.id))&&Number(state.round.id)>0;
  const maxFor=(state,pattern)=>{const n=Number(state?.pattern_max_winners?.[pattern]??1);return Number.isInteger(n)&&n>=1&&n<=20?n:1;};
  const latestMaxFor=(state,pattern)=>{const n=Number(state?.latest_pattern_max_winners?.[pattern]??state?.pattern_max_winners?.[pattern]??1);return Number.isInteger(n)&&n>=1&&n<=20?n:1;};
  const resultPatternCells=(pattern,masks={})=>{
    if(pattern==='corners')return Array.isArray(masks?.corners_cells)?masks.corners_cells:[0,4,20,24];
    if(pattern==='line'){
      if(masks?.line==='vertical')return [2,7,12,17,22];
      if(masks?.line==='diagonal')return [0,6,12,18,24];
      return [10,11,12,13,14];
    }
    if(pattern==='x')return [0,4,6,8,12,16,18,20,24];
    if(pattern==='checkered')return [0,2,4,6,8,10,12,14,16,18,20,22,24];
    if(pattern==='plus')return [2,7,10,11,12,13,14,17,22];
    if(pattern==='blackout')return Array.from({length:25},(_,i)=>i);
    return [];
  };
  const miniResultCard=(entry,masks={})=>{
    const numbers=Array.isArray(entry?.numbers)&&entry.numbers.length===25?entry.numbers:null;
    if(!numbers)return null;
    const marked=new Set(resultPatternCells(entry.pattern,masks));
    const card=make('div','bingo-result-mini-card');
    const head=make('div','bingo-result-mini-head');
    for(const letter of ['B','I','N','G','O'])head.append(make('span','',letter));
    const grid=make('div','bingo-result-mini-grid');
    numbers.forEach((value,index)=>{
      const cell=make('span',marked.has(index)?'is-pattern':'',index===12&&Number(value)===0?'FREE':String(value));
      grid.append(cell);
    });
    card.append(head,grid);
    return card;
  };
  const verifiedForRound=state=>{
    if(!roundIsValid(state))return [];
    const roundId=Number(state.round.id),all=[];
    const feeds=[state.pattern_winners,state.live_pattern_winners,state.live_winners,state.round?.pattern_winners];
    const latest=state.latest_result;
    if(latest&&Number(latest.round_id)===roundId)feeds.push(latest.winners);
    const seen=new Set();
    for(const feed of feeds){
      if(!Array.isArray(feed))continue;
      for(const entry of feed){
        if(!entry||entry.type!=='card'||!patterns.includes(entry.pattern)||
          (entry.round_id!==undefined&&Number(entry.round_id)!==roundId)||
          !(entry.pending===true||Number(entry.prize_cents)>0))continue;
        const key=entry.pattern+':'+String(entry.card_id);
        if(seen.has(key))continue;
        seen.add(key);all.push(entry);
      }
    }
    return all;
  };
  const samplesForRound=(state,official)=>{
    if(!(localSamples||botMode)||!roundIsValid(state)||state.round.pattern!=='all')return [];
    const roundId=Number(state.round.id),draws=Array.isArray(state.draws)?state.draws.length:0;
    const cutoff=Number(state.round.checkered_last_eligible_ball)||47;
    const provided=botMode
      ?(Array.isArray(state.bot_winners)?state.bot_winners:[])
      :(Array.isArray(state.admin_preview_winners)?state.admin_preview_winners:[]);
    return patterns.flatMap((pattern,index)=>{
      // Verified cash winners occupy the display slots first. Samples can never
      // prevent a legitimate real card from being paid or published.
      const realCount=official.filter(w=>w.pattern===pattern).length;
      const vacancies=Math.max(0,maxFor(state,pattern)-realCount);
      // Checkered eligibility ends at the 47th ball, but a winner already
      // displayed by ball 46 must remain visible for the rest of this round.
      // The draw cutoff is enforced by the backend; this is display only.
      if(!vacancies||draws<milestones[pattern]||
        (pattern==='checkered'&&milestones[pattern]>cutoff))return [];
      const given=provided.filter(w=>w&&w.pattern===pattern&&Number(w.round_id)===roundId);
      // A successful backend pool-chance result fills every remaining Max Winner
      // display slot for that pattern. Real winners already occupy their slots first.
      const elapsed=Math.max(0,draws-milestones[pattern]);
      const eligibleCount=botMode?given.length:vacancies;
      const shown=botMode?Math.min(vacancies,eligibleCount):Math.min(vacancies,eligibleCount,1+Math.floor(elapsed/15));
      return Array.from({length:shown},(_,slot)=>{
        const chosen=sampleFirstNames[Math.abs((roundId*131+index*41+slot*67)%sampleFirstNames.length)];
        const sample=given[slot]||{player_name:chosen};
        return {round_id:roundId,pattern,player_name:masked(sample.player_name),numbers:Array.isArray(sample.numbers)?sample.numbers:null,display_only:true,prize_cents:Number(sample.prize_cents??prizeFor(state,pattern)),slot,bot:botMode===true};
      });
    });
  };
  // WINNER_UI_EXACT_V4
  function sidebarPrize(entry,state){
    const actual=Number(entry.prize_cents);
    if(entry.prize_cents!=null&&Number.isSafeInteger(actual)&&actual>0)return actual;
    // A v3 captured winner reserves the immutable per-card round prize.
    // Do not use default prizes, a different round, or an unverified amount.
    if(entry.type!=='card'||entry.pending!==true||Number(state?.round?.payout_rule_version)!==3||state.round.canceled||state.round.state==='settled'||Number(entry.round_id)!==Number(state.round.id))return null;
    const configured=(Array.isArray(state.pattern_pools)?state.pattern_pools:[]).find(p=>p?.pattern===entry.pattern);
    const cents=Number(configured?.prize_cents);
    return configured?.prize_cents!=null&&Number.isSafeInteger(cents)&&cents>0?cents:null;
  }
  function addWinnerRow(sidebar,entry,sample,state){
    const row=make('div','verified-winner-item bingo-live-entry'+(sample?' bingo-exhibition-entry':'')+' bingo-winner-exact-v4');
    row.append(make('strong','',masked(entry.player_name)),make('small','',names[entry.pattern]));
    // Keep the existing disclosure for sample previews; do not alter bot labels elsewhere.
    if(sample&&!botMode)row.append(make('small','bingo-live-status','SAMPLE'));
    const amount=sample?entry.prize_cents:sidebarPrize(entry,state);
    const prize=make('b','',amount===null?'PENDING':money(amount));
    // No extra visible line: retain the existing settlement status as accessible metadata.
    if(!sample&&entry.pending){prize.title='AWAITING SETTLEMENT';prize.setAttribute('aria-label',prize.textContent+' - AWAITING SETTLEMENT');}
    row.append(prize);
    sidebar.append(row);
  }
  function renderSidebar(official,samples,state){
    const sidebar=$('verified-winners');if(!sidebar)return;
    sidebar.replaceChildren();
    if(!official.length&&!samples.length){sidebar.append(make('span','muted','No current-round winners yet.'));return;}
    if(localSamples&&samples.length&&!botMode)sidebar.append(make('small','bingo-family-disclosure','.'));
    for(const w of official.slice(0,12))addWinnerRow(sidebar,w,false,state);
    for(const w of samples.slice(0,Math.max(0,12-official.length)))addWinnerRow(sidebar,w,true,state);
  }
  function renderPatternSamples(samples,official){
    const list=$('patterns');if(!list)return;
    for(let i=0;i<patterns.length;i++){
      const pattern=patterns[i],tile=list.children[i];if(!tile)continue;
      tile.querySelector('.bingo-local-sample')?.remove();
      tile.classList.remove('bingo-family-virtual','bingo-closed-winner');
      const isClosed=tile.classList.contains('closed');
      // Preserve the already displayed Checkered winner even when the pattern
      // changes to gray/CLOSED. Other closed patterns remain unaffected.
      if(tile.classList.contains('bingo-preview-pattern')||(isClosed&&pattern!=='checkered'))continue;
      const display=samples.filter(s=>s.pattern===pattern);if(!display.length)continue;
      // One combined presentation: real + non-cash sample count cannot exceed
      // the same per-pattern slot cap. This does not change accounting.
      const info=make('div','bingo-local-sample');
      info.append(make('span','','CURRENT ROUND WINNER'));
      for(const sample of display)info.append(make('b','',sample.player_name+' — '+money(sample.prize_cents)));
      if(isClosed){
        // Keep the gray pattern and its CLOSED badge; display the name below.
        tile.classList.add('bingo-closed-winner');
      }else{
        tile.classList.add('bingo-family-virtual');
        const badge=tile.querySelector('.pattern-status-badge');
        if(badge)badge.textContent='HAVE A WINNER';
      }
      tile.append(info);
    }
  }
  function decorateOwnCards(state,official){
    const cardNodes=document.querySelectorAll('#cards article.bingo-card');
    const cards=Array.isArray(state.cards)?state.cards:[];
    const called=new Set(Array.isArray(state.draws)?state.draws.map(Number):[]);
    const isSettled=state.round?.state==='settled';
    for(let i=0;i<cardNodes.length;i++){
      const el=cardNodes[i],card=cards[i];if(!card)continue;
      const live=official.filter(w=>Number(w.card_id)===Number(card.id));
      el.classList.toggle('bingo-live-confirmed',live.length>0);
      const title=el.querySelector('.cardhead span:last-child');
      if(title&&live.length){title.textContent=isSettled?'WINNING CARD':'BINGO · PENDING';}
      el.querySelectorAll('.bingo-inline-result').forEach(node=>node.remove());
      if(live.length){
        const result=make('div','bingo-inline-result');
        const unique=[...new Set(live.map(w=>names[w.pattern]||w.pattern))];
        const paid=live.filter(w=>!w.pending).reduce((n,w)=>n+Number(w.prize_cents||0),0);
        const pending=live.some(w=>w.pending);
        result.append(make('b','',unique.join(' + ')),make('span','',pending?'WINNER · AWAITING SETTLEMENT':`PAID WIN ${money(paid)}`));
        el.append(result);
      }
      const amount=Number(card.bonus_prize_cents||0),index=card.star_index;
      const star=index!==null&&index!==undefined&&Number.isInteger(Number(index))&&Number(index)>=0;
      const starNumber=star?Number(card.numbers?.[Number(index)]):0;
      const hit=star&&starNumber>0&&called.has(starNumber);
      const summary=el.querySelector('.card-star-summary');
      if(summary){
        summary.classList.toggle('bingo-star-earned',amount>0);
        summary.classList.toggle('bingo-star-pending',hit&&!isSettled&&amount<=0);
        const label=summary.querySelector('b');
        if(amount>0){summary.firstChild.textContent='STAR BONUS EARNED ';if(label)label.textContent=money(amount);}
        else if(hit&&!isSettled){summary.firstChild.textContent='STAR CALLED · BONUS PENDING ';if(label)label.textContent='PENDING';}
        else if(hit&&isSettled){summary.firstChild.textContent='STAR BONUS TOTAL ';if(label)label.textContent=money(0);}
      }
    }
  }
  let previousRound=0,previousOwnWinningKeys=new Set(),lastResultId=0;
  function addSettlementSamples(state){
    if(!(localSamples||botMode))return;
    const result=state.latest_result;
    const roundId=Number(result?.round_id)||0;
    if(!roundId)return;
    const modal=$('result-modal'),container=$('result-winners');
    if(!modal||!container)return;

    const realPaid=(Array.isArray(result.winners)?result.winners:[])
      .filter(w=>w&&w.type==='card'&&Number(w.prize_cents)>0);
    const providedBots=botMode&&Array.isArray(state.latest_bot_winners)
      ?state.latest_bot_winners.filter(w=>w&&Number(w.round_id)===roundId):[];

    const freshResult=roundId!==lastResultId;
    lastResultId=roundId;
    if(freshResult&&(realPaid.length||providedBots.length)&&modal.classList.contains('hidden')){
      $('result-title').textContent=`Round #${roundId} · Winners`;
      modal.classList.remove('hidden');
    }
    if(modal.classList.contains('hidden'))return;
    if($('result-title'))$('result-title').textContent=`Round #${roundId} · Winners`;

    // Build one unified result list. Real winners are counted first; bot display
    // rows fill only remaining visual Max Winner vacancies for each pattern.
    const merged=[];
    for(const pattern of patterns){
      const cap=latestMaxFor(state,pattern);
      const real=realPaid.filter(w=>w.pattern===pattern).slice(0,cap);
      const room=Math.max(0,cap-real.length);
      const bots=providedBots.filter(w=>w.pattern===pattern).slice(0,room);
      for(const w of real)merged.push({...w,_familyBot:false});
      for(const w of bots)merged.push({...w,_familyBot:true});
    }
    if(!merged.length)return;

    const hasBots=merged.some(w=>w._familyBot===true);
    const eyebrow=modal.querySelector('.section-eyebrow');
    if(eyebrow)eyebrow.textContent=hasBots?'ROUND RESULTS':'ROUND RESULTS';
    $('result-title').textContent=`Round #${roundId} · Winners`;

    // Replace mixed/legacy result renderers so real players and bots use the
    // same visual card treatment in this final-results modal.
    container.replaceChildren();
    const grid=make('div','bingo-family-unified-results');
    const masks=result?.pattern_masks||state?.latest_pattern_masks||{};
    for(const entry of merged){
      const item=make('article','bingo-family-unified-result');
      const top=make('div','bingo-family-unified-result-main');
      const text=make('div','bingo-family-unified-result-text');
      text.append(
        make('b','',masked(entry.player_name)),
        make('span','',names[entry.pattern]||String(entry.pattern||'BINGO').toUpperCase()),
        make('small','',money(Number(entry.prize_cents||0)))
      );
      top.append(text);
      item.append(top);
      const card=miniResultCard(entry,masks);if(card)item.append(card);
      grid.append(item);
    }
    container.append(grid);
  }
  function onState(state){
    if(!roundIsValid(state))return;
    const id=Number(state.round.id),official=verifiedForRound(state);
    if(id!==previousRound){previousRound=id;previousOwnWinningKeys.clear();}
    const samples=samplesForRound(state,official);
    renderSidebar(official,samples,state);
    renderPatternSamples(samples,official);
    decorateOwnCards(state,official);
    addSettlementSamples(state);
    const cards=new Set((Array.isArray(state.cards)?state.cards:[]).map(c=>Number(c.id)));
    const own=official.filter(w=>cards.has(Number(w.card_id)));
    const newWin=own.find(w=>!previousOwnWinningKeys.has(w.pattern+':'+w.card_id));
    for(const w of own)previousOwnWinningKeys.add(w.pattern+':'+w.card_id);
    if(newWin){
      let status=$('bingo-player-live-win');
      if(!status){status=make('div','bingo-player-live-win');status.id='bingo-player-live-win';status.setAttribute('role','status');status.setAttribute('aria-live','polite');$('cards')?.parentNode?.insertBefore(status,$('cards'));}
      status.textContent=`YOUR CARD #${newWin.card_id} · ${names[newWin.pattern]} · ${newWin.pending?'WINNER PENDING SETTLEMENT':'PAID WIN '+money(newWin.prize_cents)}`;
    } else if(!own.length){$('bingo-player-live-win')?.remove();}
  }
  window.addEventListener('bingo:state',event=>{try{onState(event.detail);}catch(err){console.warn('Bingo live result presentation unavailable',err);}});
  // Pure helpers exposed solely for standalone regression tests.
  window.BingoLiveResultsV1516={verifiedForRound,samplesForRound,maxFor,masked,money};
  // BEGIN ROUND_RESULT_BUTTON_V2: retain only the latest completed server result.
  (()=>{
    const button=$('round-result-button'),modal=$('result-modal'),title=$('result-title'),content=$('result-winners');
    if(!button||!modal||!title||!content)return;
    let completed=null;
    const roundOf=state=>{const n=Number(state?.latest_result?.round_id);return Number.isSafeInteger(n)&&n>0?n:0;};
    const refresh=()=>{button.disabled=!completed;};
    const copy=value=>JSON.parse(JSON.stringify(value));
    window.addEventListener('bingo:state',event=>{
      const state=event.detail,id=roundOf(state);
      // A current round reset, partial recovery event or old response is not a new result.
      if(!id||id<roundOf(completed)||!Array.isArray(state.latest_result.winners))return;
      const same=id===roundOf(completed),next={latest_result:state.latest_result};
      for(const key of ['latest_bot_winners','latest_pattern_max_winners','latest_pattern_masks','pattern_max_winners']){
        if(state[key]!=null)next[key]=state[key];
        else if(same&&completed[key]!=null)next[key]=completed[key];
      }
      completed=copy(next);refresh();
    });
    // Only used when the existing modal renderer does not support a verified-only
    // or empty result. No generated entries, guessed amounts or current-round data.
    function verifiedOnly(state,eyebrow){
      const result=state.latest_result;
      const grid=make('div','bingo-family-unified-results');
      for(const entry of result.winners){
        if(!entry||!Number.isFinite(Number(entry.prize_cents))||Number(entry.prize_cents)<=0)continue;
        const item=make('article','bingo-family-unified-result');
        const top=make('div','bingo-family-unified-result-main');
        const text=make('div','bingo-family-unified-result-text');
        text.append(make('b','',masked(entry.player_name)),make('span','',names[entry.pattern]||String(entry.type||'BINGO').toUpperCase()),make('small','',money(entry.prize_cents)));
        top.append(text);item.append(top);
        if(entry.type==='card'&&patterns.includes(entry.pattern)){
          const card=miniResultCard(entry,result.pattern_masks||state.latest_pattern_masks||{});if(card)item.append(card);
        }
        grid.append(item);
      }
      if(eyebrow)eyebrow.textContent='ROUND RESULTS';
      content.replaceChildren(grid);
    }
    button.addEventListener('click',()=>{
      if(!completed)return;
      const state=completed,id=roundOf(state);
      const oldTitle=title.textContent,oldNodes=Array.from(content.childNodes);
      const eyebrow=modal.querySelector('.section-eyebrow'),oldEyebrow=eyebrow?.textContent;
      const oldHidden=modal.classList.contains('hidden'),autoId=lastResultId;
      try{
        content.replaceChildren();
        title.textContent=`Round #${id} \u00b7 Winners`;
        modal.classList.remove('hidden');
        addSettlementSamples(state);
        if(!content.children.length&&!content.textContent.trim())verifiedOnly(state,eyebrow);
        // The existing automatic renderer's title must refer to this result.
        const match=title.textContent.match(/#\s*0*(\d+)\b/);
        if(!match||Number(match[1])!==id)throw new Error('Result round mismatch');
      }catch(err){
        title.textContent=oldTitle;content.replaceChildren(...oldNodes);
        if(eyebrow)eyebrow.textContent=oldEyebrow;
        modal.classList.toggle('hidden',oldHidden);
        console.warn('Unable to open last round result',err);
      }finally{lastResultId=autoId;refresh();}
    });
    refresh();
  })();
  // END ROUND_RESULT_BUTTON_V2
})();
