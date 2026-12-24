(function(){
  /* Der Fluss: eine durchgehende Kurve durch alle Punkte. In jedem Punkt läuft sie senkrecht, darum gibt es keine Knicke. */
  function flow(box,sel){
    if(!box)return;
    var top=box.getBoundingClientRect().top,d='',c='',px,py,old=box.querySelector(':scope>.flow');
    if(old)old.remove();
    box.querySelectorAll(sel).forEach(function(el,i){
      var r=el.getBoundingClientRect(),x=i%2?51:13,y=Math.round(r.top-top+r.height/2),k=(y-py)*.52;
      d+=i?'C'+px+' '+(py+k)+' '+x+' '+(y-k)+' '+x+' '+y:'M'+x+' '+y;
      c+='<circle cx="'+x+'" cy="'+y+'" r="9"/>';px=x;py=y;
    });
    if(d)box.insertAdjacentHTML('afterbegin','<svg class="flow" width="64" height="'+box.offsetHeight+'" aria-hidden="true"><path d="'+d+'"/>'+c+'</svg>');
  }
  function flowWatch(box,sel){if(!box)return;flow(box,sel);if(window.ResizeObserver)new ResizeObserver(function(){flow(box,sel)}).observe(box)}
  flowWatch(document.querySelector('.evpage .facts'),':scope>div');
  if(!document.getElementById('list'))return;
  var CATS=['Wein','Kulinarik','Musik','Markt','Kultur','Familie','Sport'];
  var TOWNS=['Krems','Stein','Dürnstein','Spitz','Weißenkirchen','Furth bei Göttweig','Langenlois','Gobelsburg','Traismauer','Herzogenburg'];
  var PROMO=true;
  var PACKS=[
    {id:'free',name:'Gratis',price:0,live:1,desc:'Startaktion: inklusive Ticket-Link und mehrtägigen Events.',from:'Höhepunkte',items:['Eintrag in der Liste','Eigene Event-Seite','Foto und Flyer/Plakat hochladen','Teilen, Kalender und Karte','Bearbeiten im Kundenkonto']},
    {id:'plus',name:'Plus',price:19,from:'Alles aus Gratis',items:['Ticket-Button zu deinem Ticket- oder Anmelde-Link','Mehrtägige Events']},
    {id:'top',name:'Top',price:49,hot:1,from:'Alles aus Plus',items:['Hervorgehoben in der Liste','Top-Platzierung Startseite']},
    {id:'premium',name:'Premium',price:89,from:'Alles aus Top',items:['Newsletter-Erwähnung','Social-Post von ewent.','Wir melden uns persönlich und besprechen die Inhalte mit dir']}
  ];



  function pad(n){return (n<10?'0':'')+n}
  function dd(s){var p=s.split('-');return new Date(+p[0],p[1]-1,+p[2])}
  var DOW=['So','Mo','Di','Mi','Do','Fr','Sa'],MON=['Jän','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'];
  var DOWL=['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'];
  var base=new Date();base.setHours(0,0,0,0);
  var RAW=(window.EWENT&&window.EWENT.events)||[];
  var EV=RAW.map(function(r){var p=r.date.split('-'),d=new Date(+p[0],+p[1]-1,+p[2]);return {id:r.id,url:r.url,ds:r.date,t:r.time||'',title:r.title,place:r.place||'',town:r.town||'',cat:r.cat||'',price:r.price||'Gratis',tier:r.tier||'free',org:r.org||'',credit:r.credit||'',desc:r.excerpt||'',link:r.link||'',tend:r.tend||'',image:r.image||'',thumb:r.thumb||r.image||'',manual:r.manual?1:0,multi:!!r.multi,dates:r.dates||[[r.date,r.time]],last:r.last,date:d,d:Math.round((d-base)/864e5)}}).filter(function(r){return r.d>=0}).sort(function(a,b){return a.d-b.d||a.t.localeCompare(b.t)});
  EV.forEach(function(e,i){e.i=i;e.long=e.multi&&(function(){var u={};e.dates.forEach(function(x){u[x[0]]=1});return Object.keys(u).length>=3})();e.hay=(e.title+' '+e.place+' '+e.town+' '+e.org+' '+e.cat+' '+e.desc).toLowerCase()});

  var F={q:'',time:'all',date:'',cats:[],towns:[],reg:'',free:false},LASTKEY='';
  var $=function(s){return document.querySelector(s)};
  var T0=Date.now(),TS='',MORE=false,C=(window.EWENT&&window.EWENT.config)||{},S={banner:!!C.btxt};
  function thumb(e){return e.image?'<img src="'+esc(e.thumb||e.image)+'" alt="'+esc(e.title)+'" loading="lazy" decoding="async">':art(e)}
  function post(route,data){return fetch(((window.EWENT&&window.EWENT.rest)||'/wp-json/ewent/v1/')+route,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}).then(function(r){return r.json().catch(function(){return {}}).then(function(j){if(!r.ok)throw new Error(j&&j.message||'Das hat leider nicht geklappt. Bitte versuch es nochmal.');return j})})}
  function esc(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
  function days(e){return Math.round((e.date-base)/864e5)}
  function lbl(d){var n=Math.round((d-base)/864e5);var s=DOWL[d.getDay()]+', '+d.getDate()+'. '+MON[d.getMonth()];if(n===0)return 'Heute, '+d.getDate()+'. '+MON[d.getMonth()];if(n===1)return 'Morgen, '+d.getDate()+'. '+MON[d.getMonth()];return s}
  function short(d){return DOW[d.getDay()]+' '+d.getDate()+'. '+MON[d.getMonth()]}
  function dmy(s){var p=s.split('-');return +p[2]+'. '+MON[+p[1]-1]}
  function pad2(n){return (n<10?'0':'')+n}
  function iso(d){return d.getFullYear()+'-'+pad2(d.getMonth()+1)+'-'+pad2(d.getDate())}

  /* Linien-Zeichnungen: kleine Symbole und große Motive pro Kategorie. Die Linie läuft links und rechts weiter, Grundlinie y=150, Mitte x=173. */
  var ICON={Musik:'M24 48V12H50V42M24 48A7 7 0 1 1 10 48A7 7 0 1 1 24 48M50 42A7 7 0 1 1 36 42A7 7 0 1 1 50 42',Markt:'M10 12H54V22A7.33 7.33 0 0 1 39.33 22A7.33 7.33 0 0 1 24.67 22A7.33 7.33 0 0 1 10 22ZM15 34V54H49V34',Wein:'M20 10H44V23A12 12 0 0 1 20 23ZM32 35V54M22 54H42',Kulinarik:'M4 54H60M8 30H56C56 44 46 54 32 54C18 54 8 44 8 30ZM24 22C19 17 29 13 24 8M40 22C35 17 45 13 40 8',Kultur:'M10 54V32A22 22 0 0 1 54 32V54M24 54V36A8 8 0 0 1 40 36V54',Fest:'M10 54H22C29 54 32 51 32 45V38M54 54H42C35 54 32 51 32 45M32 28V12M39 31L50 20M25 31L14 20M43 41H54M21 41H10',Sport:'M16 54V10H50L42 21L50 32H16',Familie:'M31 18A8 8 0 1 1 15 18A8 8 0 1 1 31 18M9 54V46A14 14 0 0 1 37 46V54M55.5 34A5.5 5.5 0 1 1 44.5 34A5.5 5.5 0 1 1 55.5 34M43.500 54V52.5A6.500 6.500 0 0 1 56.500 52.5V54'};
  var MOTIF={
    Musik:'M-900 150H112C140 150 146 138 146 122C146 106 104 102 104 128C104 154 146 150 146 122V44H226V112C226 96 184 92 184 118C184 144 226 140 226 112C226 140 234 150 256 150H1300',
    Markt:'M-900 150H112V96H90L173 40L256 96H234V150H1300M152 150V122C152 100 194 100 194 122V150',
    Wein:'M-900 150H140C158 150 164 144 164 130V108C140 104 132 84 134 42H212C214 84 206 104 182 108V130C182 144 188 150 206 150H1300M136 70H210',
    Kulinarik:'M-900 150H173C213 150 241 124 241 88H105C105 124 133 150 173 150H1300M151 68C139 56 163 44 151 32M195 68C183 56 207 44 195 32',
    Kultur:'M-900 150H106V100C106 34 240 34 240 100V150H1300M144 150V108C144 76 202 76 202 108V150',
    Fest:'M-900 150H146C166 150 173 140 173 118V96M173 118C173 140 180 150 200 150H1300M173 66V34M195 74L218 52M151 74L128 52M203 94H236M143 94H110',
    Sport:'M-900 150H103C123 150 130 143 130 128V42H226L205 70L226 98H130V128C130 143 137 150 157 150H1300',
    Familie:'M-900 150H104V130C104 90 172 90 172 130V150H192V140C192 112 240 112 240 140V150H1300M158 66A20 20 0 1 1 118 66A20 20 0 1 1 158 66M230 93A14 14 0 1 1 202 93A14 14 0 1 1 230 93'
  };
  /* Feste Farbe pro Bereich: b = Donaublau, r = Morgenrosa, w = Weiß, n = Tiefwasser */
  var TONE={Musik:'b',Markt:'r',Wein:'w',Kulinarik:'n',Kultur:'w',Fest:'n',Sport:'b',Familie:'r'};
  var REG={Wachau:['Dürnstein','Spitz','Weißenkirchen','Rossatz-Arnsdorf','Rossatz','Mautern'],Kremstal:['Krems','Krems-Stein','Stein','Furth bei Göttweig','Gföhl','Droß','Albrechtsberg an der Großen Krems'],Kamptal:['Langenlois','Gobelsburg','Schiltern','Zöbing','Reith','Grafenegg'],Traisental:['Traismauer','Herzogenburg']};
  function icon(c){return '<svg class="ci" viewBox="0 0 64 64" aria-hidden="true"><path d="'+(ICON[c]||ICON.Kultur)+'"/></svg>'}
  function kind(e){return !/Kulinarik|Familie/.test(e.cat)&&/silvester|feuerwerk|jahreswechsel|stadtfest/i.test(e.title)?'Fest':MOTIF[e.cat]?e.cat:'Kultur'}
  function art(e){return '<span class="noimg" role="img" aria-label="'+esc(e.cat)+'">'+icon(e.cat)+'</span>'}
  function clock(t){return !t?'':t.slice(-3)===':00'?(+t.slice(0,2))+' Uhr':t+' Uhr'}
  function when(e){var n=days(e);return (n===0?'Heute':n===1?'Morgen':short(e.date))+(e.t?' · '+clock(e.t):'')}
  function ad(e){return e.tier!=='free'?' <span class="ad">Anzeige</span>':''}
  /* Lange Titel sauber umbrechen: nach Klammer oder Schrägstrich, sonst mit Trennstrich. */
  function brk(t){return esc(t).replace(/([)\/])(?=[A-Za-zÄÖÜäöü])/g,'$1<wbr>')}
  function tip(e){return '<a class="ev tip c-'+TONE[kind(e)]+'" href="'+esc(e.url||'#')+'" data-i="'+e.i+'"><svg viewBox="35 10 276 165" aria-hidden="true"><path d="'+MOTIF[kind(e)]+'"/></svg><span class="tt"><span class="tw">'+when(e)+'</span><b>'+brk(e.title)+'</b><span class="to">'+esc(e.town||e.place)+cost(e)+ad(e)+'</span></span></a>'}
  function pic(e,extra){return e.image?'<div class="pic">'+'<img src="'+esc(e.image)+'" alt="'+esc(e.title)+'">'+extra+'</div>':'<div class="pic art c-'+TONE[kind(e)]+'"><svg viewBox="35 10 276 165" aria-hidden="true"><path d="'+MOTIF[kind(e)]+'"/></svg>'+extra+'</div>'}
  function fact(l,b,s){return '<div><span>'+l+'</span><b>'+b+'</b>'+(s?'<small>'+s+'</small>':'')+'</div>'}
  function span(e){return e.t+(e.tend?' bis '+e.tend:'')+' Uhr'}
  /* Kurz für die Liste: Name der Location ohne Adresse, dahinter der Ort. */
  function near(e){var p=e.place.split(',')[0].trim();return !e.town||p===e.town?p:!p?e.town:p.toLowerCase().indexOf(e.town.toLowerCase())>-1?p:p+', '+e.town}
  function cost(e){return /laut veranstalter|offen/i.test(e.price)?'':' · '+esc(e.price)}
  function card(e){return '<a class="ev rowev'+((e.tier==='top'||e.tier==='premium')?' hl':'')+'" href="'+esc(e.url||'#')+'" data-i="'+e.i+'"><span class="tm">'+(e.t?e.t+' Uhr':'Ganztägig')+'</span><h3>'+esc(e.title)+'</h3><span class="pl">'+esc(near(e))+'</span><span class="sub">'+esc(e.cat==='Markt'?'Märkte':e.cat)+cost(e)+(e.multi?' · bis '+dmy(e.last):'')+ad(e)+'</span></a>'}

  function range(e){return dmy(e.dates[0][0])+' – '+dmy(e.last)}
  function lcard(e){var run=e.dates[0][0]<=iso(base);return '<a class="ev lcard" href="'+esc(e.url||'#')+'" data-i="'+e.i+'">'+icon(e.cat)+'<span class="tm">'+range(e)+'</span><h3>'+brk(e.title)+'</h3><span class="pl">'+esc(e.town||near(e))+cost(e)+ad(e)+'</span>'+(run?'<span class="run">Läuft gerade</span>':'')+'</a>'}
  function uniq(a){var seen={};return a.filter(function(e){if(seen[e.title])return false;seen[e.title]=1;return true})}

  /* Filterlogik */
  function matchTime(e){
    var d=days(e),w=e.date.getDay();
    switch(F.time){
      case 'today':return d===0;
      case 'tomorrow':return d===1;
      case 'weekend':var dow=base.getDay();var toSat=dow===0?-1:(6-dow);return d>=toSat&&d<=toSat+1&&(w===6||w===0);
      case '7':return d<=7;
      case '30':return d<=30;
      case 'long':return e.long;
      case 'date':return F.date?iso(e.date)===F.date:true;
      default:return true;
    }
  }
  function match(e,skip){
    if(skip!=='q'&&F.q){var parts=F.q.toLowerCase().split(/\s+/).filter(Boolean);for(var i=0;i<parts.length;i++){if(e.hay.indexOf(parts[i])<0)return false}}
    if(!matchTime(e))return false;
    if(F.cats.length&&F.cats.indexOf(e.cat)<0)return false;
    if(F.towns.length&&F.towns.indexOf(e.town)<0)return false;
    if(F.reg&&REG[F.reg].indexOf(e.town)<0)return false;
    if(F.free&&!/^(frei|gratis|spende)/i.test(e.price))return false;
    return true;
  }
  function visible(){return EV.filter(function(e){return match(e)}).sort(function(a,b){return a.date-b.date||a.t.localeCompare(b.t)})}
  function activeCount(){return (F.time!=='all'?1:0)+F.cats.length+F.towns.length+(F.reg?1:0)+(F.free?1:0)}
  function timeName(){return {today:'Heute',tomorrow:'Morgen',weekend:'Wochenende','7':'Nächste 7 Tage','30':'Nächste 30 Tage','long':'Mehrtägig'}[F.time]||(F.time==='date'&&F.date?F.date.split('-').reverse().join('.'):'')}
  function toggle(arr,v){var i=arr.indexOf(v);if(i<0)arr.push(v);else arr.splice(i,1)}
  function resetAll(){F.time='all';F.date='';F.cats=[];F.towns=[];F.reg='';F.free=false;F.q='';$('#q').value='';render();if($('#filterScrim').classList.contains('open'))syncFilter()}

  function mk(txt,pressed,cls,fn){var b=document.createElement('button');b.className='chip '+(cls||'');b.innerHTML=txt;b.setAttribute('aria-pressed',pressed);b.onclick=fn;return b}
  /* Die Zeit-Reihe nur einmal aufbauen: sonst springt sie bei jeder Auswahl an den Anfang zurück. */
  function renderQuick(){
    var box=$('#quick');
    if(!box.children.length)[['all','Alle'],['today','Heute'],['tomorrow','Morgen'],['weekend','Wochenende'],['30','30 Tage'],['long','Mehrtägig']].forEach(function(t){var b=mk(t[1],false,'',function(){F.time=t[0];F.date='';render()});b.dataset.t=t[0];box.appendChild(b)});
    [].forEach.call(box.children,function(b){
      var on=F.time===b.dataset.t,was=b.getAttribute('aria-pressed')==='true';b.setAttribute('aria-pressed',on);
      if(on&&!was)box.scrollTo({left:b.offsetLeft-box.offsetLeft-(box.clientWidth-b.offsetWidth)/2,behavior:'smooth'});
    });
  }

  function render(){
    var key=JSON.stringify(F),jump=LASTKEY&&key!==LASTKEY;if(key!==LASTKEY){MORE=false;LASTKEY=key}
    renderQuick();
    var qc2=$('#qclr');if(qc2)qc2.hidden=!$('#q').value;
    var bn=$('#banner');
    if(S.banner&&C.btxt){bn.innerHTML='<button class="bnr" id="bnrBtn" type="button">'+esc(C.btxt)+' <span>›</span></button>';$('#bnrBtn').onclick=function(){F.q=C.blink||'';$('#q').value=F.q;render();toList()}}else bn.innerHTML='';
    var n=activeCount();$('#fcount').textContent=n?n:'';
    var all=visible(),isLong=F.time==='long',showRow=F.time==='all'&&!F.q,lg=uniq(all.filter(function(e){return e.long})),listAll=isLong?uniq(all):all;
    var parts=[];if(F.q)parts.push('„'+F.q+'“');if(F.time!=='all'&&timeName())parts.push(timeName());F.cats.forEach(function(c){parts.push(c)});F.towns.forEach(function(c){parts.push(c)});if(F.reg)parts.push(F.reg);if(F.free)parts.push('Gratis');
    var pl=[];
    if(F.q)pl.push(['q','','„'+F.q+'“']);
    if(['7','date'].indexOf(F.time)>-1&&timeName())pl.push(['time','',timeName()]);
    F.cats.forEach(function(c){pl.push(['cat',c,c==='Markt'?'Märkte':c])});F.towns.forEach(function(c){pl.push(['town',c,c])});if(F.reg)pl.push(['reg','',F.reg]);if(F.free)pl.push(['free','','Eintritt frei']);
    var pe=$('#pills');pe.hidden=!pl.length;
    pe.innerHTML=pl.map(function(p){return '<button class="pill" data-k="'+p[0]+'" data-v="'+esc(p[1])+'">'+esc(p[2])+'<b aria-hidden="true">×</b></button>'}).join('');
    pe.querySelectorAll('.pill').forEach(function(b){b.onclick=function(){var k=b.dataset.k,v=b.dataset.v;if(k==='q'){F.q='';$('#q').value=''}else if(k==='time'){F.time='all';F.date=''}else if(k==='cat')toggle(F.cats,v);else if(k==='town')toggle(F.towns,v);else if(k==='reg')F.reg='';else F.free=false;render()}});
    var fe=[];
    (C.top||[]).forEach(function(t){t=String(t).toLowerCase();var m=EV.filter(function(e){return e.title.toLowerCase().indexOf(t)>-1})[0];if(m&&!fe.some(function(x){return x.title===m.title}))fe.push(m)});
    if(fe.length<4)EV.filter(function(e){return e.tier==='top'||e.tier==='premium'}).forEach(function(e){if(fe.length<4&&!fe.some(function(x){return x.title===e.title}))fe.push(e)});
    /* Sind Tipps vorbei oder keine eingetragen, rücken die nächsten Events nach: jeder Bereich zuerst einmal. */
    [1,0].forEach(function(mix){EV.forEach(function(e){if(fe.length<4&&!e.long&&!fe.some(function(x){return x.title===e.title||(mix&&x.cat===e.cat)}))fe.push(e)})});
    fe=fe.slice(0,4);
    function wire(box){var sw=box&&box.querySelector('.snapwrap');if(!sw)return;var sn=sw.querySelector('.snap'),pv=sw.querySelector('.prev'),nx=sw.querySelector('.next');var upd=function(){pv.hidden=sn.scrollLeft<8;nx.hidden=sn.scrollLeft+sn.clientWidth>=sn.scrollWidth-8};pv.onclick=function(){sn.scrollBy({left:-sn.clientWidth*.8,behavior:'smooth'})};nx.onclick=function(){sn.scrollBy({left:sn.clientWidth*.8,behavior:'smooth'})};sn.addEventListener('scroll',upd,{passive:true});setTimeout(upd,50)}
    function row(items,fn,head,mt){return '<div class="section-head" style="margin-top:'+mt+'px">'+head+'</div><div class="snapwrap"><button type="button" class="snapnav prev" aria-label="Zurück" hidden>‹</button><div class="snap sm">'+items.map(fn).join('')+'</div><button type="button" class="snapnav next" aria-label="Weiter">›</button></div>'}
    var fb=$('#featuredBox');if(!fb.innerHTML&&fe.length){fb.innerHTML='<h2>Unsere Tipps</h2><div class="snapwrap"><button type="button" class="snapnav prev" aria-label="Zurück" hidden>‹</button><div class="snap tips">'+fe.map(tip).join('')+'</div><button type="button" class="snapnav next" aria-label="Weiter" hidden>›</button></div>';wire(fb)}
    var lb=$('#longBox');if(lb){lb.innerHTML=showRow&&lg.length?row(lg,lcard,'<h2>Mehrtägig</h2><span class="label">'+lg.length+(lg.length===1?' Event':' Events')+'</span>',56):'';wire(lb)}
    var wk=$('#weekBox');
    if(!parts.length){
      var picks=[['Jazz im Weinkeller','Kleiner Keller, großer Sound. Ideal für einen Abend zu zweit.'],['Weinwanderung im Dezember','Zwei Stunden durch die Terrassen, vier Stationen mit Verkostung.'],['Plätzchen backen für alle','Offene Backstube, perfekt für Familien am Nachmittag.']];
      picks=C.wk||[];var pk=picks.map(function(p){return EV.filter(function(x){return x.title===p[0]})[0]?p:null}).filter(Boolean);if(pk.length)wk.innerHTML='<section class="week"><span class="label">Unsere Wochenempfehlung</span><h2>Drei Tipps, die wir empfehlen</h2><p>Von uns ausgewählt, damit du nicht suchen musst.</p>'+picks.map(function(p){var e=EV.filter(function(x){return x.title===p[0]})[0];return e?'<button class="wk" data-i="'+e.i+'"><span class="wkpic">'+art(e)+'</span><span><b>'+esc(e.title)+'</b><small>'+esc(p[1])+'</small></span></button>':''}).join('')+'</section>';else wk.innerHTML='';
      wk.querySelectorAll('.wk').forEach(function(b){b.onclick=function(){openDetail(EV[+b.dataset.i])}});
    }else wk.innerHTML='';
    var html='';
    if(!listAll.length){
      var near=EV.filter(function(e){return match(e,'q')}).length;
      html='<div class="empty"><h3>Hier ist gerade nichts los</h3><p>'+(F.q?'Zu „'+esc(F.q)+'“ gibt es noch nichts. Versuch einen anderen Begriff.':'Mit weniger Filtern findest du bestimmt etwas.')+'</p><div class="row2"><button class="btn ghost" id="empty-reset">Zurücksetzen</button><button class="btn accent" data-open-submit>Event eintragen</button></div></div>';
    }else{
      var last='';
      var lim=MORE?1e6:(n||F.q?20:8),shown=listAll.slice(0,lim),rest=listAll.length-shown.length;
      if(isLong)html='<div class="lgrid">'+shown.map(lcard).join('')+'</div>';
      else{shown.forEach(function(e){var k=e.date.toDateString();if(k!==last){if(last)html+='</div></section>';html+='<section class="dgrp"><div class="day"><strong>'+lbl(e.date)+'</strong></div><div class="river">';last=k}html+=card(e)});html+='</div></section>'}
      if(rest)html+='<button type="button" class="btn ghost block" id="moreDays">'+(n||F.q?'Weitere '+rest+' anzeigen':'Alle '+listAll.length+' Termine ansehen')+'</button>';
    }
    $('#list').classList.remove('pending');
    $('#listTitle').textContent=parts.length?'Ergebnisse':'Alle Events';$('#listCount').textContent=listAll.length+(listAll.length===1?' Termin':' Termine');
    $('#list').innerHTML=html;
    document.querySelectorAll('#catBox button').forEach(function(b){b.setAttribute('aria-pressed',F.cats.indexOf(b.dataset.cat)>-1)});
    document.querySelectorAll('#regBox button').forEach(function(b){b.setAttribute('aria-pressed',F.reg===b.dataset.reg)});
    document.querySelectorAll('.ev').forEach(function(b){b.onclick=function(ev){if(ev&&(ev.metaKey||ev.ctrlKey||ev.shiftKey||ev.altKey||ev.button>0))return;if(ev&&ev.preventDefault)ev.preventDefault();openDetail(EV[+b.dataset.i])}});
    var er=$('#empty-reset');if(er)er.onclick=resetAll;
    flow($('#list'),'.rowev');
    if(jump)toList();
    var md=$('#moreDays');if(md)md.onclick=function(){MORE=true;render()};
  }

  function lock(on){document.body.style.overflow=on?'hidden':''}
  function openScrim(id){$(id).classList.add('open');lock(1)}
  function closeScrim(id){$(id).classList.remove('open');if(!document.querySelector('.scrim.open'))lock(0)}
  ['#detailScrim','#submitScrim','#filterScrim','#regionScrim'].forEach(function(id){$(id).addEventListener('click',function(ev){if(ev.target===$(id))closeScrim(id)})});
  document.addEventListener('keydown',function(ev){if(ev.key==='Escape'){['#detailScrim','#submitScrim','#filterScrim','#regionScrim'].forEach(closeScrim)}});

  /* Filter: Das Fenster wird einmal aufgebaut, danach ändern sich nur Auswahl, Orte und Zahl. So springt beim Antippen nichts. */
  var TIMES=[['all','Alle'],['today','Heute'],['tomorrow','Morgen'],['weekend','Wochenende'],['7','7 Tage'],['30','30 Tage'],['long','Mehrtägig'],['date','Datum']];
  function name(c){return c==='Markt'?'Märkte':c}
  function townCount(t){var u={};EV.forEach(function(e){if(e.town===t)u[e.title]=1});return Object.keys(u).length}
  function sync(){render();syncFilter()}
  function renderFilter(){
    var s=$('#filterSheet');
    s.innerHTML='<div class="pad"><div class="sheet-top"><h2>Filter</h2><button class="x" id="fx" aria-label="Schließen">×</button></div>'+
      '<section class="fgroup"><h3>Wann?</h3><div class="wrapchips" id="ft"></div><input type="date" id="fd" min="'+iso(base)+'" aria-label="Datum wählen" hidden></section>'+
      '<section class="fgroup"><h3>Was?</h3><div class="fcats" id="fc"></div></section>'+
      '<section class="fgroup"><h3>Wo?</h3><div class="wrapchips" id="fw"></div><div class="ftowns" id="fo" hidden></div></section>'+
      '<section class="fgroup"><label class="fsw"><span><b>Nur Eintritt frei</b></span><input type="checkbox" id="ff"><i aria-hidden="true"></i></label></section></div>'+
      '<div class="stickybtns"><button class="btn ghost" id="fr">Zurücksetzen</button><button class="btn accent" id="fs"></button></div>';
    TIMES.forEach(function(t){var b=mk(t[1],false,'',function(){F.time=t[0];if(t[0]!=='date')F.date='';else if(!F.date)F.date=iso(base);sync()});b.dataset.v=t[0];$('#ft').appendChild(b)});
    $('#fc').innerHTML=CATS.map(function(c){return '<button type="button" data-v="'+c+'" aria-pressed="false">'+icon(c)+'<span>'+name(c)+'</span></button>'}).join('');
    $('#fc').onclick=function(ev){var b=ev.target.closest('button');if(b){toggle(F.cats,b.dataset.v);sync()}};
    Object.keys(REG).forEach(function(k){var b=mk(k,false,'',function(){F.reg=F.reg===k?'':k;F.towns=[];sync()});b.dataset.v=k;$('#fw').appendChild(b)});
    $('#fo').onclick=function(ev){var b=ev.target.closest('button');if(b){toggle(F.towns,b.dataset.v);sync()}};
    $('#fd').onchange=function(){if(this.value){F.date=this.value;sync()}};
    $('#ff').onchange=function(){F.free=this.checked;sync()};
    $('#fx').onclick=$('#fs').onclick=function(){closeScrim('#filterScrim');toList()};
    $('#fr').onclick=resetAll;
    syncFilter();s.scrollTop=0;
  }
  function syncFilter(){
    function press(id,on){[].forEach.call($(id).children,function(b){b.setAttribute('aria-pressed',on(b.dataset.v))})}
    press('#ft',function(v){return F.time===v});press('#fc',function(v){return F.cats.indexOf(v)>-1});press('#fw',function(v){return F.reg===v});
    var d=$('#fd');d.hidden=F.time!=='date';d.value=F.date;$('#ff').checked=F.free;
    /* Orte erst zeigen, wenn ein Tal gewählt ist, und nur solche mit Events. */
    var o=$('#fo'),list=F.reg?REG[F.reg].map(function(t){return [t,townCount(t)]}).filter(function(x){return x[1]}).sort(function(a,b){return b[1]-a[1]}):[];
    o.hidden=list.length<2;
    if(o.dataset.r!==F.reg){o.dataset.r=F.reg;o.innerHTML=list.map(function(x){return '<button type="button" class="chip" data-v="'+esc(x[0])+'">'+esc(x[0])+'<small>'+x[1]+'</small></button>'}).join('')}
    press('#fo',function(v){return F.towns.indexOf(v)>-1});
    var c=(F.time==='long'?uniq(visible()):visible()).length;$('#fs').textContent=c?(c===1?'1 Termin':c+' Termine')+' anzeigen':'Keine Treffer';
    $('#fr').disabled=!activeCount()&&!F.q;
  }
  $('#fopen').onclick=function(){renderFilter();openScrim('#filterScrim')};
  var qt;$('#q').addEventListener('input',function(){var v=this.value;clearTimeout(qt);qt=setTimeout(function(){F.q=v.trim();render()},120)});

  /* Region */
  $('#regionBtn').onclick=function(){
    $('#regionSheet').innerHTML='<div class="pad"><div class="sheet-top"><h2 style="margin:0">Region</h2><button class="x" id="rx" aria-label="Schließen">×</button></div>'+
      '<div class="rlist"><button class="ritem on"><span><b>Region Krems</b><small>Krems | Wachau, Kremstal, Kamptal, Traisental</small></span><span class="badge">Aktiv</span></button>'+
      '</div>'+
      '<button class="btn ghost block" id="rc">Schließen</button></div>';
    $('#rx').onclick=$('#rc').onclick=function(){closeScrim('#regionScrim')};
    openScrim('#regionScrim');
  };

  function openDetail(e){
    window.ewentTrack&&ewentTrack('event_open',{event_title:e.title,event_category:e.cat});
    var s=$('#detailSheet'),more=EV.filter(function(x){return x.org===e.org&&x.title!==e.title}).slice(0,2);
    s.innerHTML=pic(e,'<button class="x" aria-label="Schließen" id="dx">×</button>')+
      '<div class="pad"><div class="evtop"><span class="label">'+esc(e.cat==='Markt'?'Märkte':e.cat)+((e.tier==='top'||e.tier==='premium')?' · Anzeige':'')+'</span><button class="shareic" type="button" id="d_shareic" aria-label="Teilen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V3"/><path d="M7.5 7.5 12 3l4.5 4.5"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg></button></div><h2>'+esc(e.title)+'</h2><p>'+esc(e.desc)+'</p>'+
      '<div class="facts">'+(e.multi?fact('Wann',range(e),'Nächster Termin: '+lbl(e.date)+', '+span(e)):fact('Wann',lbl(e.date),span(e)))+fact('Wo',esc(e.town||e.place),e.town&&e.place!==e.town?esc(e.place):'')+fact('Eintritt',esc(e.price),e.org?'Veranstalter: '+esc(e.org):'')+'</div>'+
      (e.multi?'<details class="all"><summary>Alle '+e.dates.length+' Termine</summary><div>'+e.dates.map(function(x){return short(dd(x[0]))+' · '+x[1]+' Uhr'}).join('<br>')+'</div></details>':'')+
      (e.link?'<a class="btn block" target="_blank" rel="noopener nofollow" href="'+esc(e.link)+'">Tickets / Anmeldung</a>':'')+
      '<div class="dact"><button class="btn ghost" id="d_share" type="button">Teilen</button><button class="btn ghost" id="d_cal" type="button">Kalender</button><a class="btn ghost" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query='+encodeURIComponent(e.place+', '+e.town)+'">Anfahrt</a></div>'+
      (more.length?'<div class="agrp"><span class="label">Mehr von '+esc(e.org)+'</span>'+more.map(function(x){return '<button class="wk" data-mi="'+x.i+'"><span class="wkpic">'+thumb(x)+'</span><span><b>'+esc(x.title)+'</b><small>'+short(x.date)+' · '+x.t+' Uhr</small></span></button>'}).join('')+'</div>':'')+
      '<p class="small">'+(e.image&&(e.credit||e.org)?'Bild: © '+esc(e.credit||e.org)+'. ':'')+'Angaben und Bilder stammen von den Veranstaltern. Für Inhalt, Richtigkeit und Bildrechte sind allein diese verantwortlich, nicht ewent. bzw. der Betreiber der Website.</p></div>';
    $('#dx').onclick=function(){closeScrim('#detailScrim')};
    var shareIc=$('#d_shareic');$('#d_share').onclick=shareIc.onclick=function(){var b=this,txt=e.title+' · '+lbl(e.date);if(navigator.share){navigator.share({url:e.url||location.href}).catch(function(){})}else{try{navigator.clipboard.writeText(txt+' '+(e.url||location.href))}catch(x){}if(b.id==='d_share'){b.textContent='Kopiert';setTimeout(function(){b.textContent='Teilen'},1600)}}};
    $('#d_cal').onclick=function(){var b=this;try{var blob=new Blob([ics(e)],{type:'text/calendar'}),a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='event.ics';document.body.appendChild(a);a.click();a.remove()}catch(x){}b.textContent='Geladen';setTimeout(function(){b.textContent='Kalender'},1600)};
    s.querySelectorAll('[data-mi]').forEach(function(b){b.onclick=function(){openDetail(EV[+b.dataset.mi]);$('#detailSheet').scrollTop=0}});
    openScrim('#detailScrim');flow(s.querySelector('.facts'),':scope>div');
  }

  function ics(e){var p=function(n){return (n<10?'0':'')+n},h=e.t.split(':'),ymd=e.date.getFullYear()+p(e.date.getMonth()+1)+p(e.date.getDate()),st=ymd+'T'+h[0]+h[1]+'00',en=ymd+'T'+p((+h[0]+2)%24)+h[1]+'00';return ['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//ewent.//DE','BEGIN:VEVENT','UID:'+e.i+'@ewent.','DTSTAMP:'+st,'DTSTART:'+st,'DTEND:'+en,'SUMMARY:'+e.title,'LOCATION:'+e.place+', '+e.town,'DESCRIPTION:'+e.desc,'END:VEVENT','END:VCALENDAR'].join('\r\n')}
  function packHTML(p){
    return '<div class="pack'+(p.hot?' hot':'')+(p.live?'':' soon')+'"><div class="row"><h3>'+p.name+'</h3>'+(p.hot&&p.live?'<span class="badge">Beliebt</span>':'')+'</div>'+
      '<div class="price">'+'€ '+p.price+'</div><small class="psub">'+'pro Event'+'</small>'+(p.desc?'<p class="pdesc">'+esc(p.desc)+'</p>':'')+'<div class="from"><span>'+p.from+'</span></div><ul>'+p.items.map(function(i){return '<li>'+esc(i)+'</li>'}).join('')+'</ul>'+
      (!p.live?'<button class="btn ghost block" disabled>Demnächst verfügbar</button>':'<button class="btn ghost block" data-pack="'+p.id+'">Gratis eintragen</button>')+'</div>';
  }
  $('#packGrid').innerHTML=PACKS.map(packHTML).join('');

  /* Eintragen */
  var form,step;
  function openSubmit(pack){form={title:'',date:'',time:'',place:'',town:'',cat:'',tend:'',desc:'',price:'',link:'',org:'',credit:'',mail:'',tel:'',pack:'free',ai:0,img:'',fly:'',until:''};step=1;renderForm();openScrim('#submitScrim');window.ewentTrack&&ewentTrack('submit_start')}
  function steps(){return '<div class="steps">'+[1,2,3,4].map(function(i){return '<i class="'+(i<=step?'on':'')+'"></i>'}).join('')+'</div>'}
  function head(t,sub){return '<div class="sheet-top"><span class="label">Schritt '+step+' von 4</span><button class="x" id="sx" aria-label="Schließen">×</button></div>'+steps()+'<h2>'+t+'</h2><p class="note">'+sub+'</p>'}
  function upl(id,key,title,sub,req){var v=form[key];return '<div class="field"><label for="'+id+'">'+title+(req?' *':'')+'</label>'+(v?'<div class="uplp"><img src="'+v+'" alt="Vorschau"><button type="button" class="btn ghost" data-rm="'+key+'">Entfernen</button></div>':'<label class="upl" for="'+id+'"><span class="ui">↑</span><b>Bild auswählen oder hierher ziehen</b><small>'+sub+'</small></label>')+'<input type="file" id="'+id+'" accept="image/jpeg,image/png,image/webp" hidden></div>'}
  function pVal(p){return !p||p==='Gratis'||p==='Frei'?'':String(p).replace(/[^\d,]/g,'')}
  function pFmt(r){r=(r||'').replace(/[^\d,]/g,'');return !r||/^0+(,0*)?$/.test(r)?'Frei':'€ '+r}
  document.addEventListener('input',function(ev){var t=ev.target;if(t.classList&&t.classList.contains('pin')){var v=t.value.replace(/[.]/g,',').replace(/[^\d,]/g,'');var i=v.indexOf(',');if(i>=0)v=v.slice(0,i+1)+v.slice(i+1).replace(/,/g,'').slice(0,2);t.value=v}});
  function val(id){var el=$('#'+id);return el?el.value.trim():''}
  function fmtD(v){var d=new Date(v+'T12:00:00');return DOW[d.getDay()]+', '+d.getDate()+'. '+MON[d.getMonth()]+' '+d.getFullYear()}
  var MONF=['Jänner','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'];
  function dpOpen(id){
    var box=$('#dpcal');if(box){box.remove();if(box.dataset.for===id)return}
    var inp=$('#'+id),btn=$('#'+id+'_b'),min=id==='f_until'?($('#f_date').value||iso(base)):iso(base),cur=inp.value||min,m=dd(cur>min?cur:min);m.setDate(1);
    box=document.createElement('div');box.id='dpcal';box.className='cal';box.dataset.for=id;btn.parentNode.appendChild(box);
    function draw(){
      var y=m.getFullYear(),mo=m.getMonth(),first=(new Date(y,mo,1).getDay()+6)%7,days=new Date(y,mo+1,0).getDate(),h='<div class="calh"><button type="button" class="calnav" data-n="-1" aria-label="Voriger Monat">‹</button><b>'+MONF[mo]+' '+y+'</b><button type="button" class="calnav" data-n="1" aria-label="Nächster Monat">›</button></div><div class="calg">'+['Mo','Di','Mi','Do','Fr','Sa','So'].map(function(x){return '<i>'+x+'</i>'}).join(''),i,v;
      for(i=0;i<first;i++)h+='<span></span>';
      for(i=1;i<=days;i++){v=y+'-'+pad2(mo+1)+'-'+pad2(i);h+='<button type="button" class="cald'+(v===inp.value?' on':'')+(v===iso(base)?' today':'')+'" data-v="'+v+'"'+(v<min?' disabled':'')+'>'+i+'</button>'}
      h+='</div>'+(id==='f_until'&&inp.value?'<button type="button" class="calclr" data-v="">Letzten Tag entfernen</button>':'');
      box.innerHTML=h;
      box.querySelectorAll('.calnav').forEach(function(b){b.onclick=function(){m.setMonth(m.getMonth()+(+b.dataset.n));draw()}});
      box.querySelectorAll('[data-v]').forEach(function(b){b.onclick=function(){var v=b.dataset.v;inp.value=v;btn.textContent=v?fmtD(v):(id==='f_until'?'Optional: letzten Tag wählen':'Datum wählen');if(id==='f_date'){var u=$('#f_until');if(u&&u.value&&u.value<=v){u.value='';var ub=$('#f_until_b');if(ub)ub.textContent='Optional: letzten Tag wählen'}}box.remove()}});
    }
    draw();
  }
  function tpOpen(id){
    var old=$('#tpcal');if(old){old.remove();if(old.dataset.for===id)return}
    var inp=$('#'+id),btn=$('#'+id+'_b'),box=document.createElement('div'),hh='',cur=inp.value;box.id='tpcal';box.className='cal';box.dataset.for=id;btn.parentNode.appendChild(box);
    var lab=id==='f_tend'?'Optional: Ende wählen':'Uhrzeit wählen';
    function done(v){inp.value=v;btn.textContent=v?v+' Uhr':lab;box.remove()}
    function draw(){
      var h='<div class="tph">'+(hh?'Minute für '+hh+' Uhr':'Stunde')+'</div><div class="tpg">',i;
      if(!hh){for(i=6;i<30;i++){var x=pad2(i%24);h+='<button type="button" class="tpb'+(cur&&cur.slice(0,2)===x?' on':'')+'" data-h="'+x+'">'+x+'</button>'}}
      else{for(i=0;i<60;i+=5){var m=pad2(i);h+='<button type="button" class="tpb'+(cur===hh+':'+m?' on':'')+'" data-m="'+m+'">'+m+'</button>'}}
      h+='</div>'+(hh?'<button type="button" class="calclr" data-back="1">Andere Stunde</button>':'')+(id==='f_tend'&&inp.value?'<button type="button" class="calclr" data-clr="1">Ende entfernen</button>':'');
      box.innerHTML=h;
      box.querySelectorAll('[data-h]').forEach(function(b){b.onclick=function(){hh=b.dataset.h;draw()}});
      box.querySelectorAll('[data-m]').forEach(function(b){b.onclick=function(){done(hh+':'+b.dataset.m)}});
      var bk=box.querySelector('[data-back]');if(bk)bk.onclick=function(){hh='';draw()};
      var cl=box.querySelector('[data-clr]');if(cl)cl.onclick=function(){done('')};
    }
    draw();
  }
  function need(ids){var bad=null;ids.forEach(function(id){var el=$('#'+id),v=el?el.value.trim():'',bx=el&&(el.closest('.field')||el.parentNode);if(bx)bx.classList.toggle('bad',!v);if(!v&&!bad)bad=bx||el});if(bad){bad.scrollIntoView({block:'center',behavior:'smooth'});toast('Bitte alle Pflichtfelder ausfüllen.');setTimeout(function(){toast('')},3500);return false}return true}
  function save(){var m={f_title:'title',f_date:'date',f_time:'time',f_tend:'tend',f_cat:'cat',f_until:'until',f_place:'place',f_town:'town',f_desc:'desc',f_price:'price',f_link:'link',f_org:'org',f_credit:'credit',f_mail:'mail',f_tel:'tel'};Object.keys(m).forEach(function(k){if($('#'+k))form[m[k]]=val(k)});if($('#f_price')){form.priceSet=val('f_price')!=='';form.price=pFmt(val('f_price'))}}
  function formTop(){$('#submitScrim .sheet').scrollTop=0}
  function renderForm(){
    var s=$('#submitPad'),h='';
    if(step===1){
      h=head('Wie sichtbar?','Zum Start ist alles gratis, auch Ticket-Link und mehrtägige Events.')+
      '<div class="opt">'+PACKS.map(function(p){var sub=p.id==='free'?'Startaktion: inklusive Ticket-Link und mehrtägigen Events':p.id==='plus'?'Ticket-Button und mehrtägige Events':p.id==='top'?'Hervorgehoben und Top-Platzierung auf der Startseite':'Top plus Newsletter und Social, wir melden uns persönlich';return '<button type="button" data-p="'+p.id+'"'+(p.live?'':' disabled class="soon"')+' aria-pressed="'+(form.pack===p.id)+'"><span><b>'+p.name+'</b><small>'+sub+'</small></span><span class="p">'+(!p.live?'Demnächst':'€ 0')+'</span></button>'}).join('')+'</div>'+
      '<p class="note">Du kannst ein Paket auch später ändern.</p>'+
      '<div class="nav"><button class="btn" id="next">Weiter</button></div>';
    }else if(step===2){
      h=head('Worum geht’s?',form.ai?'Von der KI ausgelesen. Bitte kurz prüfen, besonders die markierte Uhrzeit.':'Titel, Termin und Ort. Du hast einen Flyer? Schick ihn an info@ewent.at, wir tragen das Event für dich ein.')+
      '<div class="field"><label for="f_title">Titel *</label><input class="in" id="f_title" value="'+esc(form.title)+'" placeholder="z. B. Hofheuriger im Herbst"></div>'+
      '<div class="field"><label for="f_date_b">Datum *</label><button type="button" class="in dpbtn" id="f_date_b" data-dp="f_date">'+(form.date?fmtD(form.date):'Datum wählen')+'</button><input type="hidden" id="f_date" value="'+esc(form.date)+'"></div>'+
      '<div class="field"><label for="f_time_b">Beginn *'+(form.ai?' (bitte prüfen)':'')+'</label><button type="button" class="in dpbtn'+(form.ai?' flag':'')+'" id="f_time_b" data-tp="f_time">'+(form.time?form.time+' Uhr':'Uhrzeit wählen')+'</button><input type="hidden" id="f_time" value="'+esc(form.time)+'"><div class="tchips">'+['10:00','14:00','18:00','19:30','20:00'].map(function(t){return '<button type="button" class="chip'+(form.time===t?' on':'')+'" data-t="'+t+'">'+t+'</button>'}).join('')+'</div></div>'+
      '<div class="field"><label for="f_tend_b">Ende (optional)</label><button type="button" class="in dpbtn" id="f_tend_b" data-tp="f_tend">'+(form.tend?form.tend+' Uhr':'Optional: Ende wählen')+'</button><input type="hidden" id="f_tend" value="'+esc(form.tend||'')+'"></div>'+
      ((form.pack!=='free'||PROMO)?'<div class="field"><label for="f_until_b">Letzter Tag (nur bei mehrtägigen Events)</label><button type="button" class="in dpbtn" id="f_until_b" data-dp="f_until">'+(form.until?fmtD(form.until):'Optional: letzten Tag wählen')+'</button><input type="hidden" id="f_until" value="'+esc(form.until||'')+'"><p class="note" style="margin:6px 0 0">Bei unterschiedlichen Zeiten pro Tag: bitte in die Beschreibung schreiben.</p></div>':'<div class="field"><label>Mehrtägiges Event</label><div class="lockfield">Mehrtägige Events gibt es mit Plus.</div></div>')+
      '<div class="field"><label for="f_place">Location *</label><input class="in" id="f_place" value="'+esc(form.place)+'" placeholder="Name der Location"></div>'+
      '<div class="field"><label for="f_town">Ort *</label><input class="in" id="f_town" list="townlist" value="'+esc(form.town)+'" placeholder="z. B. Krems" autocomplete="off"><datalist id="townlist">'+TOWNS.map(function(t){return '<option value="'+esc(t)+'">'}).join('')+'</datalist></div>'+
      '<div class="field"><label for="f_cat">Kategorie *</label><select class="in" id="f_cat"><option value="">Kategorie wählen</option>'+CATS.map(function(c){return '<option'+(form.cat===c?' selected':'')+'>'+esc(c)+'</option>'}).join('')+'</select></div>'+
      '<div class="nav"><button class="btn ghost" id="back">Zurück</button><button class="btn" id="next">Weiter</button></div>';
    }else if(step===3){
      h=head('Mehr Details','Beschreibung, Eintritt, Link, Foto und Flyer.')+
      '<div class="field"><label for="f_desc">Beschreibung *</label><textarea class="in" id="f_desc" placeholder="Was erwartet die Gäste?">'+esc(form.desc)+'</textarea></div>'+
      '<div class="field"><label for="f_price">Eintritt *</label><div class="pricebox"><span>€</span><input class="in pin" id="f_price" inputmode="decimal" autocomplete="off" value="'+((form.price==='Gratis'||form.price==='Frei')&&form.priceSet?'0':pVal(form.price))+'" placeholder="0 = Eintritt frei"></div><small class="hint">0 = Eintritt frei.</small></div></div>'+((form.pack!=='free'||PROMO)?'<div class="field"><label for="f_link">Ticket-/Anmelde-Link (optional)</label><input class="in" id="f_link" inputmode="url" value="'+esc(form.link)+'" placeholder="https://"></div>':'<div class="field"><label>Ticket-/Anmelde-Link</label><div class="lockfield">Der Ticket-Button gehört zu Plus. Du kannst Plus in Schritt 1 wählen (aktuell gratis).</div></div>')+
      upl('f_img','img','Foto für die Eventansicht','JPG, PNG oder WebP. Ort, Essen oder Stimmung, bitte kein Flyer.',1)+upl('f_fly','fly','Flyer oder Plakat (optional)','Erscheint zusätzlich auf deiner Event-Seite. JPG, PNG oder WebP.',0)+'<div class="field"><label for="f_credit">Bildnachweis (Foto von) *</label><input class="in" id="f_credit" value="'+esc(form.credit)+'" placeholder="Name der Fotografin / des Fotografen"><small class="hint">Mit dem Einreichen bestätigst du, dass du die Rechte am Bild hast.</small></div>'+(form.ai?'<div class="fnote"><b>Dein Flyer ist gespeichert.</b> Er erscheint extra auf der Event-Seite.</div>':'')+
      '<div class="nav"><button class="btn ghost" id="back">Zurück</button><button class="btn" id="next">Weiter</button></div>';
    }else if(step===4){
      h=head('Wer lädt ein?','Für Rückfragen. Deine Adresse wird nicht veröffentlicht.')+
      '<div class="field"><label for="f_org">Veranstalter *</label><input class="in" id="f_org" value="'+esc(form.org)+'" placeholder="Name oder Verein"></div>'+
      '<div class="two"><div class="field"><label for="f_mail">E-Mail *</label><input class="in" id="f_mail" type="email" value="'+esc(form.mail)+'"></div><div class="field"><label for="f_tel">Telefon *</label><input class="in" id="f_tel" type="tel" value="'+esc(form.tel)+'"></div></div>'+
      '<p class="note">Du bist für Inhalt und Bildrechte deines Eintrags verantwortlich, nicht ewent. bzw. der Betreiber der Website.</p><p class="note">Dein Eintrag geht meist sofort online. Wenn wir ihn noch prüfen, schalten wir ihn innerhalb eines Tages frei.</p>'+
      (C.ts?'<div id="tsBox" style="margin:6px 0 14px;min-height:65px"></div>':'')+'<div class="nav"><button class="btn ghost" id="back">Zurück</button><button class="btn accent" id="send">Einreichen</button></div>';
    }else{
      var p=PACKS.filter(function(x){return x.id===form.pack})[0];
      h='<div class="sheet-top"><span class="label">Eingegangen</span><button class="x" id="sx" aria-label="Schließen">×</button></div><div class="done"><div class="ok">✓</div><h2>'+(form.live?'Danke, dein Event ist online.':'Danke, wir schauen drüber.')+'</h2><p class="note">„'+esc(form.title||'Dein Event')+'“ '+(form.live?'ist jetzt auf ewent. zu sehen. Wir schauen noch kurz drüber und melden uns, falls etwas fehlt.':'ist bei uns eingegangen. Wir schalten es meist innerhalb eines Tages frei.')+'</p>'+'<button class="btn block" id="fin">Fertig</button></div>';
    }
    s.innerHTML=h;
    var sx=$('#sx');if(sx)sx.onclick=function(){closeScrim('#submitScrim')};
    var n=$('#next');if(n)n.onclick=function(){save();if(step===2&&!need(['f_title','f_date','f_time','f_place','f_town','f_cat']))return;if(step===3&&!need(['f_desc','f_price','f_credit']))return;if(step===3&&!form.img){toast('Bitte lade ein Titelbild hoch.');setTimeout(function(){toast('')},3500);var q=$('#f_img');if(q)q.focus();return}step++;renderForm();formTop()};
    var b=$('#back');if(b)b.onclick=function(){save();step--;renderForm();formTop()};
    var f=$('#fin');if(f)f.onclick=function(){closeScrim('#submitScrim')};
    function bindUpl(id,key,max,q){var fi=$('#'+id);if(!fi)return;function take(f){if(!f)return;if(!/^image\/(jpeg|png|webp)$/.test(f.type)){toast('Bitte JPG, PNG oder WebP wählen.');setTimeout(function(){toast('')},3000);return}var im=new Image(),u=URL.createObjectURL(f);im.onload=function(){var w=im.width,h=im.height,k=Math.min(1,max/Math.max(w,h)),c=document.createElement('canvas');c.width=Math.round(w*k);c.height=Math.round(h*k);var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(im,0,0,c.width,c.height);form[key]=c.toDataURL('image/jpeg',q);URL.revokeObjectURL(u);save();renderForm()};im.onerror=function(){toast('Das Bild konnte nicht gelesen werden.');setTimeout(function(){toast('')},3000)};im.src=u}
      fi.onchange=function(){take(fi.files&&fi.files[0]);fi.value=''};
      var z=fi.parentNode.querySelector('label.upl');if(z){['dragenter','dragover'].forEach(function(n){z.addEventListener(n,function(e){e.preventDefault();z.classList.add('drag')})});['dragleave','drop'].forEach(function(n){z.addEventListener(n,function(e){e.preventDefault();z.classList.remove('drag')})});z.addEventListener('drop',function(e){var f=e.dataTransfer&&e.dataTransfer.files&&e.dataTransfer.files[0];take(f)})}}
    bindUpl('f_img','img',1280,0.8);bindUpl('f_fly','fly',1600,0.85);
    s.querySelectorAll('[data-rm]').forEach(function(x){x.onclick=function(){form[x.dataset.rm]='';save();renderForm()}});
    if(C.ts&&step===4){var tb=$('#tsBox');if(tb){var go=function(){try{window.turnstile.render('#tsBox',{sitekey:C.ts,callback:function(t){TS=t},'expired-callback':function(){TS=''}})}catch(x){}};if(window.turnstile)go();else{var sc=document.createElement('script');sc.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';sc.async=true;sc.onload=go;document.head.appendChild(sc)}}}
    var sd=$('#send');if(sd)sd.onclick=function(){save();if(C.ts&&!TS){toast('Bitte kurz die Sicherheitsprüfung abwarten.');setTimeout(function(){toast('')},3000);return}if(!need(['f_org','f_mail','f_tel']))return;if(!/^\S+@\S+\.\S+$/.test(form.mail)){toast('Bitte eine gültige E-Mail angeben.');setTimeout(function(){toast('')},3500);return}if(form.pack==='free'&&!PROMO){form.link='';form.until=''}sd.disabled=true;sd.textContent='Wird gesendet …';post('submit',{title:form.title,date:form.date,until:form.until||'',time:form.time,tend:form.tend||'',place:form.place,town:form.town,cat:form.cat,desc:form.desc,price:pFmt(form.price),link:form.link,org:form.org,credit:form.credit||'',mail:form.mail,tel:form.tel,pack:form.pack,img:form.img||'',flyer:form.fly||'',el:Math.round((Date.now()-T0)/1000),cf:TS}).then(function(j){form.live=!!(j&&j.live);window.ewentTrack&&ewentTrack('submit_success',{package:form.pack});step=5;renderForm();formTop()}).catch(function(er){sd.disabled=false;sd.textContent='Einreichen';toast(er.message);setTimeout(function(){toast('')},4000)})};
    s.querySelectorAll('[data-tp]').forEach(function(b){b.onclick=function(){tpOpen(b.dataset.tp)}});
    s.querySelectorAll('[data-dp]').forEach(function(b){b.onclick=function(){dpOpen(b.dataset.dp)}});
    s.querySelectorAll('[data-t]').forEach(function(b){b.onclick=function(){save();form.time=b.dataset.t;renderForm()}});
    var fcat=$('#fcat');if(fcat)CATS.forEach(function(c){fcat.appendChild(mk(c,form.cat===c,'cat',function(){save();form.cat=c;renderForm()}))});
    var ftown=$('#ftown');if(ftown)TOWNS.forEach(function(t){ftown.appendChild(mk(esc(t),form.town===t,'cat',function(){save();form.town=t;renderForm()}))});
    s.querySelectorAll('[data-p]:not([disabled])').forEach(function(c){c.onclick=function(){save();form.pack=c.dataset.p;renderForm()}});
  }
  ['dragover','drop'].forEach(function(n){window.addEventListener(n,function(e){if(!e.target.closest||!e.target.closest('label.upl'))e.preventDefault()})});
  document.querySelectorAll('[data-open-submit]').forEach(function(b){b.onclick=function(){openSubmit()}});
  document.addEventListener('click',function(ev){var b=ev.target.closest('[data-pack]');if(b)openSubmit(b.dataset.pack)});

  if($('#nlform'))$('#nlform').onsubmit=function(ev){ev.preventDefault();var f=this,m=$('#nlmail').value.trim(),s=$('#nlmsg');if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(m)){s.className='err';s.textContent='Bitte gib eine gültige E-Mail-Adresse ein.';return}var it=[].map.call(f.querySelectorAll('input[name=interests]:checked'),function(x){return x.value});var q=new URLSearchParams(location.search),src=q.get('utm_source')||(document.referrer&&document.referrer.indexOf(location.host)<0?(function(){try{return new URL(document.referrer).hostname}catch(e){return ''}})():'')||'direkt';var b=f.querySelector('button');b.disabled=true;s.className='';post('newsletter',{mail:m,interests:it,source:src,website:$('#nlhp').value}).then(function(r){f.innerHTML='<p class="nldone" role="status">'+(r&&r.doi?'Fast geschafft: Wir haben dir eine Mail geschickt. Bitte bestätige darin deine Anmeldung.':'Danke, du bist auf der Liste.')+'</p>';s.textContent=''}).catch(function(er){b.disabled=false;s.className='err';s.textContent=er.message})};
  var qc=$('#qclr');
  $('#q').addEventListener('input',function(){qc.hidden=!this.value});
  qc.onclick=function(){$('#q').value='';qc.hidden=true;F.q='';render();$('#q').focus({preventScroll:true})};
  document.addEventListener('click',function(ev){if(ev.target.closest('.empty [data-open-submit]'))openSubmit()});
  function toast(t){var el=$('#toast');if(t){el.textContent=t;el.hidden=false}else el.hidden=true}
  window.addEventListener('offline',function(){toast('Keine Verbindung. Du siehst den letzten Stand.')});
  window.addEventListener('online',function(){toast('');render()});
  /* Jede neue Auswahl beginnt oben bei „Alle Events“. Sofort statt weich, damit nichts hin- und herläuft. */
  function toList(){var l=document.querySelector('.evlist');if(!l)return;window.scrollTo({top:Math.ceil(l.getBoundingClientRect().top+window.scrollY),behavior:'instant'})}
  /* Laufband „Was interessiert dich?“: Alle Motive hängen an derselben Linie. Rechts zeichnet der rosa Punkt immer das nächste Motiv. */
  $('#catBox').innerHTML='<div class="crun">'+[0,1].map(function(n){return CATS.map(function(c){
    var m=MOTIF[c].replace('M-900','M35').replace('H1300','H311'),k=m.indexOf('M',1);
    return '<button type="button" data-cat="'+c+'" aria-pressed="false"'+(n?' tabindex="-1" aria-hidden="true"':'')+'><svg viewBox="35 22 276 134" aria-hidden="true"><path d="'+(k<0?m:m.slice(0,k))+'"/>'+(k<0?'':'<path pathLength="1" d="'+m.slice(k)+'"/>')+'</svg><span>'+(c==='Markt'?'Märkte':c)+'</span></button>'}).join('')}).join('')+'</div><i class="pen" hidden></i>';
  (function(){
    var box=$('#catBox'),run=box.firstChild,pen=box.lastChild,on=false,hold=false,last=0,pos=0,act=-1,W,S,P;
    if(!window.IntersectionObserver||matchMedia('(prefers-reduced-motion:reduce)').matches){box.classList.add('still');return}
    var T=[].map.call(run.children,function(b){var p=b.querySelectorAll('path'),L=p[0].getTotalLength();p[0].style.strokeDasharray=L+' '+(L+20);return {b:b,m:p[0],x:p[1],L:L}});
    function set(t,f,g){t.m.style.strokeDashoffset=t.L*(1-f);t.m.style.opacity=f?1:0;if(t.x){t.x.style.strokeDasharray='1 2';t.x.style.strokeDashoffset=1-g;t.x.style.opacity=g?1:0}t.b.classList.toggle('done',f>.55)}
    function size(){W=T[0].b.offsetWidth;S=W*CATS.length;P=box.clientWidth*(box.clientWidth<700?.8:.88);act=-1}
    /* Gezeichnet wird nur am aktiven Motiv, der Rest steht fertig oder ist noch leer. */
    function frame(now){
      if(!on)return;
      var d=Math.min(now-last,60);last=now;if(!hold)pos=(pos+d*W/4300)%S;
      var a=Math.floor((P+pos)/W),f=(P+pos)/W-a,t=T[a],z=W/276;
      if(a!==act){T.forEach(function(q,n){if(n!==a&&n!==a-1)set(q,n<a?1:0,n<a?1:0)});act=a}
      set(t,f,0);if(a)set(T[a-1],1,Math.min(1,f/.3));
      var o=t.m.getPointAtLength(t.L*f);
      run.style.transform='translate3d('+(-pos)+'px,0,0)';
      pen.style.transform='translate3d('+(a*W-pos+(o.x-35)*z)+'px,'+(o.y-22)*z+'px,0)';
      requestAnimationFrame(frame);
    }
    size();pen.hidden=false;window.addEventListener('resize',size);
    box.addEventListener('mouseenter',function(){hold=true});box.addEventListener('mouseleave',function(){hold=false});
    new IntersectionObserver(function(e){var v=e[0].isIntersecting;if(v&&!on){on=true;last=performance.now();requestAnimationFrame(frame)}on=v}).observe(box);
  })();
  $('#catBox').onclick=function(ev){var b=ev.target.closest('[data-cat]');if(!b)return;var on=F.cats.length===1&&F.cats[0]===b.dataset.cat;F.cats=on?[]:[b.dataset.cat];F.time='all';F.date='';F.reg='';F.towns=[];render();toList()};
  $('#regBox').innerHTML='<svg viewBox="0 0 400 100" preserveAspectRatio="none" aria-hidden="true"><path vector-effect="non-scaling-stroke" d="M-400 30H50C100 30 100 70 150 70C200 70 200 30 250 30C300 30 300 70 350 70H800"/></svg>'+Object.keys(REG).map(function(r){return '<button type="button" data-reg="'+r+'" aria-pressed="false"><i></i><span>'+r+'</span></button>'}).join('');
  $('#regBox').onclick=function(ev){var b=ev.target.closest('[data-reg]');if(!b)return;F.reg=F.reg===b.dataset.reg?'':b.dataset.reg;F.cats=[];F.towns=[];F.time='all';F.date='';render();toList()};

  /* Schnellwahl im Header: frischer Start mit genau diesem Zeitraum. */
  $('#hq').onclick=function(ev){var b=ev.target.closest('button');if(!b)return;F.time=b.dataset.t;F.date='';F.cats=[];F.towns=[];F.reg='';F.free=false;F.q='';$('#q').value='';render();toList()};
  render();flowWatch($('#list'),'.rowev');
  /* Pfeil zu „Alle Events“: zeigt hinunter oder hinauf, am Ziel ist er weg. Rechnet höchstens einmal pro Bild. */
  (function(){
    var l=document.querySelector('.evlist'),go=$('#goList'),wait=0,st='';if(!l||!go)return;
    function upd(){wait=0;var t=l.getBoundingClientRect().top,n='golist'+(t<0?' up':'')+(t<innerHeight-190&&t>-160?' off':'');if(n!==st){st=n;go.className=n;go.tabIndex=/off/.test(n)?-1:0}}
    go.onclick=function(){var t=l.getBoundingClientRect().top;if(Math.abs(t)>innerHeight*2)toList();else window.scrollTo({top:Math.ceil(t+window.scrollY),behavior:'smooth'})};
    upd();window.addEventListener('scroll',function(){if(!wait)wait=requestAnimationFrame(upd)},{passive:true});
  })();
  if(location.hash==='#submit'){openSubmit()}
  function hashWeekend(){if(location.hash==='#wochenende'){F.time='weekend';render();toList()}}
  hashWeekend();window.addEventListener('hashchange',hashWeekend);
})();