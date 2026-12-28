(function(){
  /* Farben für eine Reihe von Karten: jede startet mit der Farbe ihres Bereichs. Gleiche Bereiche und Nachbarn bekommen eine andere Kombination. */
  function farben(K,T){var o='brnw'.split(''),out=[],je={},ges={};K.forEach(function(k,i){var b=T[k]||'b',best='',min=1e9;[b].concat(o.filter(function(x){return x!==b})).forEach(function(x,n){var c=(je[k+x]||0)*10+(i&&out[i-1]===x?100:0)+(ges[x]||0)+n*.1;if(c<min){min=c;best=x}});out.push(best);je[k+best]=(je[k+best]||0)+1;ges[best]=(ges[best]||0)+1});return out}
  window.EWFARBEN=farben;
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
  var CATS=['Wein','Kulinarik','Musik','Markt','Kultur','Familie','Sport','Sonstiges'];
  var TOWNS=['Krems','Stein','Dürnstein','Spitz','Weißenkirchen','Furth bei Göttweig','Langenlois','Gobelsburg','Traismauer','Herzogenburg'];
  var C=(window.EWENT&&window.EWENT.config)||{};
  /* C.paid: Schalter „Bezahlpakete“ in den Einstellungen. Aus = Startaktion, alles gratis. */
  var PAID=!!C.paid,PROMO=!PAID;
  var PACKS=[
    {id:'free',name:'Gratis',price:0,live:1,desc:PAID?'':'Startaktion: inklusive Ticket-Link und mehrtägigen Events.',from:'Höhepunkte',items:['Eintrag in der Liste','Eigene Event-Seite','Teilen, Kalender und Karte','Bearbeiten im Kundenkonto']},
    {id:'plus',name:'Plus',price:19,live:PAID,from:'Alles vom Gratis-Eintrag',items:['Ticket-Button zu deinem Ticket- oder Anmelde-Link','Mehrtägige Events']},
    {id:'top',name:'Top',price:49,hot:1,live:PAID,from:'Alles aus Plus',items:['Hervorgehoben in der Liste','Top-Platzierung Startseite']},
    {id:'premium',name:'Premium',price:89,live:PAID&&!!C.prem,from:'Alles aus Top',items:['Newsletter-Erwähnung','Social-Post von ewent.','Wir melden uns persönlich und besprechen die Inhalte mit dir']}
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
  var T0=Date.now(),TS='',MORE=false,S={banner:!!C.btxt};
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
  var ICON={Musik:'M24 48V12H50V42M24 48A7 7 0 1 1 10 48A7 7 0 1 1 24 48M50 42A7 7 0 1 1 36 42A7 7 0 1 1 50 42',Markt:'M10 12H54V22A7.33 7.33 0 0 1 39.33 22A7.33 7.33 0 0 1 24.67 22A7.33 7.33 0 0 1 10 22ZM15 34V54H49V34',Wein:'M20 10H44V23A12 12 0 0 1 20 23ZM32 35V54M22 54H42',Kulinarik:'M4 54H60M8 30H56C56 44 46 54 32 54C18 54 8 44 8 30ZM24 22C19 17 29 13 24 8M40 22C35 17 45 13 40 8',Kultur:'M10 54V32A22 22 0 0 1 54 32V54M24 54V36A8 8 0 0 1 40 36V54',Sonstiges:'M47 23A15 16 0 1 1 17 23A15 16 0 1 1 47 23M32 39L28 44H36ZM32 44C32 49 38 49 38 53C38 57 32 56 32 60',Fest:'M10 54H22C29 54 32 51 32 45V38M54 54H42C35 54 32 51 32 45M32 28V12M39 31L50 20M25 31L14 20M43 41H54M21 41H10',Sport:'M16 54V10H50L42 21L50 32H16',Familie:'M31 18A8 8 0 1 1 15 18A8 8 0 1 1 31 18M9 54V46A14 14 0 0 1 37 46V54M55.5 34A5.5 5.5 0 1 1 44.5 34A5.5 5.5 0 1 1 55.5 34M43.500 54V52.5A6.500 6.500 0 0 1 56.500 52.5V54'};
  var MOTIF={
    Sonstiges:'M-900 150H120C158 150 186 146 186 130C186 116 160 122 160 106C160 98 173 98 173 88M166 97L173 87L180 97ZM186 130C186 146 200 150 230 150H1300M207 49A34 38 0 1 1 139 49A34 38 0 1 1 207 49',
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
  var TONE={Musik:'b',Markt:'r',Wein:'w',Kulinarik:'n',Kultur:'w',Fest:'n',Sport:'b',Familie:'r',Sonstiges:'b'};
  var REG={Wachau:['Dürnstein','Spitz','Weißenkirchen','Rossatz-Arnsdorf','Rossatz','Mautern','Maria Laach am Jauerling'],Kremstal:['Krems','Krems-Stein','Stein','Furth bei Göttweig','Gföhl','Droß','Albrechtsberg an der Großen Krems','Senftenberg','Paudorf','Gedersdorf'],Kamptal:['Langenlois','Gobelsburg','Schiltern','Zöbing','Reith','Grafenegg','Straß im Straßertale','Schönberg am Kamp'],Traisental:['Traismauer','Herzogenburg']};
  function icon(c){return '<svg class="ci" viewBox="0 0 64 64" aria-hidden="true"><path d="'+(ICON[c]||ICON.Kultur)+'"/></svg>'}
  function kind(e){return !/Kulinarik|Familie/.test(e.cat)&&/silvester|feuerwerk|jahreswechsel|stadtfest/i.test(e.title)?'Fest':MOTIF[e.cat]?e.cat:'Kultur'}
  function art(e){return '<span class="noimg" role="img" aria-label="'+esc(e.cat)+'">'+icon(e.cat)+'</span>'}
  function clock(t){return !t?'':t.slice(-3)===':00'?(+t.slice(0,2))+' Uhr':t+' Uhr'}
  function when(e){var n=days(e);return (n===0?'Heute':n===1?'Morgen':short(e.date))+(e.t?' · '+clock(e.t):'')}
  function ad(e){return e.tier==='top'||e.tier==='premium'?' <span class="ad">Anzeige</span>':''}
  /* Lange Titel sauber umbrechen: nach Klammer oder Schrägstrich, sonst mit Trennstrich. */
  function brk(t){return esc(t).replace(/([)\/])(?=[A-Za-zÄÖÜäöü])/g,'$1<wbr>')}
  function tip(e,i,a){return '<a class="ev tip c-'+(a&&a.map?farben(a.map(kind),TONE)[i]:TONE[kind(e)])+'" href="'+esc(e.url||'#')+'" data-i="'+e.i+'"><svg viewBox="35 10 276 165" aria-hidden="true"><path d="'+MOTIF[kind(e)]+'"/></svg><span class="tt"><span class="tw">'+when(e)+'</span><b>'+brk(e.title)+'</b><span class="to">'+esc(e.town||e.place)+cost(e)+ad(e)+'</span></span></a>'}
  function pic(e,extra){return e.image?'<div class="pic">'+'<img src="'+esc(e.image)+'" alt="'+esc(e.title)+'">'+extra+'</div>':'<div class="pic art c-'+TONE[kind(e)]+'"><svg viewBox="35 10 276 165" aria-hidden="true"><path d="'+MOTIF[kind(e)]+'"/></svg>'+extra+'</div>'}
  function fact(l,b,s){return '<div><span>'+l+'</span><b>'+b+'</b>'+(s?'<small>'+s+'</small>':'')+'</div>'}
  function span(e){return e.t+(e.tend?' bis '+e.tend:'')+' Uhr'}
  /* Kurz für die Liste: Name der Location ohne Adresse, dahinter der Ort. */
  function near(e){var p=e.place.split(',')[0].trim();return !e.town||p===e.town?p:!p?e.town:p.toLowerCase().indexOf(e.town.toLowerCase())>-1?p:p+', '+e.town}
  function cost(e){return kosten(e).replace(/€ (?=\d)/g,"€\u00a0")}
  function kosten(e){return /laut veranstalter|offen/i.test(e.price)?'':' · '+esc(e.price)}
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
      /* Freitag zählt, sobald es Abend wird: Beginn ab 16 Uhr oder Ende nach 18 Uhr. Am Samstag und Sonntag gilt das laufende Wochenende. */
      case 'weekend':var so=(7-base.getDay())%7;return d>=0&&d<=so&&(w===6||w===0||(w===5&&!!e.t&&(e.t>='16:00'||(!!e.tend&&(e.tend>'18:00'||e.tend<e.t)))));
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
    /* Bezahlte Top-Plätze kommen immer zuerst, danach die eigenen Tipps. */
    var fe=uniq(EV.filter(function(e){return e.tier==='top'||e.tier==='premium'})).slice(0,8),mx=Math.max(4,fe.length);
    (C.top||[]).forEach(function(t){t=String(t).toLowerCase();var m=EV.filter(function(e){return e.title.toLowerCase().indexOf(t)>-1})[0];if(m&&!fe.some(function(x){return x.title===m.title}))fe.push(m)});
    /* Sind Tipps vorbei oder keine eingetragen, rücken die nächsten Events nach: jeder Bereich zuerst einmal. */
    [1,0].forEach(function(mix){EV.forEach(function(e){if(fe.length<4&&!e.long&&!fe.some(function(x){return x.title===e.title||(mix&&x.cat===e.cat)}))fe.push(e)})});
    fe=fe.slice(0,mx);
    function wire(box){var sw=box&&box.querySelector('.snapwrap');if(!sw)return;var sn=sw.querySelector('.snap'),pv=sw.querySelector('.prev'),nx=sw.querySelector('.next');var upd=function(){pv.hidden=sn.scrollLeft<8;nx.hidden=sn.scrollLeft+sn.clientWidth>=sn.scrollWidth-8};pv.onclick=function(){sn.scrollBy({left:-sn.clientWidth*.8,behavior:'smooth'})};nx.onclick=function(){sn.scrollBy({left:sn.clientWidth*.8,behavior:'smooth'})};sn.addEventListener('scroll',upd,{passive:true});setTimeout(upd,50)}
    function row(items,fn,head,mt){return '<div class="section-head" style="margin-top:'+mt+'px">'+head+'</div><div class="snapwrap"><button type="button" class="snapnav prev" aria-label="Zurück" hidden>‹</button><div class="snap sm">'+items.map(fn).join('')+'</div><button type="button" class="snapnav next" aria-label="Weiter">›</button></div>'}
    var fb=$('#featuredBox');if(!fb.innerHTML&&fe.length){fb.innerHTML='<h2>Unsere Tipps</h2><div class="snapwrap"><button type="button" class="snapnav prev" aria-label="Zurück" hidden>‹</button><div class="snap tips">'+fe.map(tip).join('')+'</div><button type="button" class="snapnav next" aria-label="Weiter" hidden>›</button></div>'+(PAID&&fe.some(function(e){return ad(e)})?'<p class="auchhier"><a href="#pakete">Auch hier stehen?</a></p>':'');wire(fb)}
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
    var md=$('#moreDays');if(md)md.onclick=function(){
      /* An der Stelle bleiben: Der Browser würde sich sonst am Bereich unter der Liste festhalten und ans Ende springen. */
      var y=window.scrollY,H=document.documentElement,n=$('#list').querySelectorAll('.river>*,.lgrid>*').length,halt=function(){if(Math.abs(window.scrollY-y)>1)window.scrollTo({top:y,behavior:'instant'})};
      H.style.overflowAnchor='none';MORE=true;render();halt();
      var neu=$('#list').querySelectorAll('.river>*,.lgrid>*')[n];if(neu){var f=neu.matches('a,button')?neu:neu.querySelector('a,button');if(f)f.focus({preventScroll:true})}
      requestAnimationFrame(function(){halt();requestAnimationFrame(function(){halt();H.style.overflowAnchor=''})})};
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
      (C.bald||[]).map(function(r){return'<div class="ritem bald"><span><b>Region '+r[0]+'</b><small>'+r[0]+' | '+r[1]+'</small></span><span class="badge">Demnächst</span></div>'}).join('')+'</div>'+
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
      '<div class="dact"><button class="btn ghost" id="d_share" type="button">Teilen</button><a class="btn ghost" id="d_cal" data-kal rel="nofollow" href="'+esc((e.url||'')+((e.url||'').indexOf('?')<0?'?':'&')+'kalender='+iso(e.date)+'-'+(e.t||'00:00').replace(':',''))+'">Kalender</a><a class="btn ghost" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query='+encodeURIComponent(e.place+', '+e.town)+'">Anfahrt</a></div>'+
      (more.length?'<div class="agrp"><span class="label">Mehr von '+esc(e.org)+'</span>'+more.map(function(x,i){return '<button class="wk" data-mi="'+x.i+'"><span class="wkpic art c-'+farben(more.map(kind),TONE)[i]+'" style="background:var(--bg)"><svg viewBox="90 10 166 165" aria-hidden="true"><path d="'+MOTIF[kind(x)]+'"/></svg></span><span><b>'+esc(x.title)+'</b><small>'+short(x.date)+' · '+x.t+' Uhr</small></span></button>'}).join('')+'</div>':'')+
      (e.tier!=='premium'&&(e.tier!=='top'||C.prem)?'<div class="mine"><p><b>Du willst dieses Event hervorheben?</b>Mit Top'+(C.prem?' oder Premium':'')+' sehen es mehr Leute.</p><a class="btn ghost" href="/konto/?hervorheben='+(+e.id)+'">Hier mehr</a></div>':'')+
      '<p class="small">'+(e.image&&(e.credit||e.org)?'Bild: © '+esc(e.credit||e.org)+'. ':'')+'Angaben ohne Gewähr, im Zweifel gilt die Auskunft vom Veranstalter.</p></div>';
    $('#dx').onclick=function(){closeScrim('#detailScrim')};
    var shareIc=$('#d_shareic');$('#d_share').onclick=shareIc.onclick=function(){var b=this,txt=e.title+' · '+lbl(e.date);if(navigator.share){navigator.share({url:e.url||location.href}).catch(function(){})}else{try{navigator.clipboard.writeText(txt+' '+(e.url||location.href))}catch(x){}if(b.id==='d_share'){b.textContent='Kopiert';setTimeout(function(){b.textContent='Teilen'},1600)}}};
    s.querySelectorAll('[data-mi]').forEach(function(b){b.onclick=function(){openDetail(EV[+b.dataset.mi]);$('#detailSheet').scrollTop=0}});
    openScrim('#detailScrim');flow(s.querySelector('.facts'),':scope>div');
  }

  function packHTML(p){
    return '<div class="pack'+(p.hot?' hot':'')+(p.live?'':' soon')+'"><div class="row"><h3>'+p.name+'</h3>'+(p.hot&&p.live?'<span class="badge">Empfohlen</span>':'')+'</div>'+
      '<div class="price">'+'€ '+p.price+'</div><small class="psub">'+'pro Event'+'</small>'+(p.desc?'<p class="pdesc">'+esc(p.desc)+'</p>':'')+'<div class="from"><span>'+p.from+'</span></div><ul>'+p.items.map(function(i){return '<li>'+esc(i)+'</li>'}).join('')+'</ul>'+
      (!p.live?'<button class="btn ghost block" disabled>Demnächst verfügbar</button>':'<button class="btn ghost block" data-pack="'+p.id+'">'+(p.price?p.name+' wählen':'Gratis eintragen')+'</button>')+'</div>';
  }
  /* Gratis braucht keine eigene Box: Was immer dabei ist, steht als Zeile über den Paketen. */
  (function(){var g=PACKS[0],b=$('#packGrid');b.insertAdjacentHTML('beforebegin','<div class="pfree"><h3>Gratis immer dabei</h3><ul>'+g.items.map(function(i){return '<li>'+esc(i)+'</li>'}).join('')+'</ul>'+(g.desc?'<p>Zum Start auch gratis: Ticket-Link und mehrtägige Events.</p>':'')+'</div>');b.innerHTML=PACKS.slice(1).map(packHTML).join('');
    /* Am Handy steht nur Name und Preis da, der Rest klappt beim Antippen auf */
    [].forEach.call(b.querySelectorAll('.pack'),function(k,i){var p=PACKS[i+1];k.classList.add('kl');k.insertAdjacentHTML('afterbegin','<button type="button" class="auf" aria-expanded="false"><b>'+p.name+'</b><span>'+(PAID&&!p.live?'Demnächst':'€ '+p.price+' pro Event')+'</span><svg class="pf" viewBox="0 0 14 8" aria-hidden="true"><path d="M1 1l6 6 6-6"/></svg></button>');
      k.firstChild.onclick=function(){this.setAttribute('aria-expanded',k.classList.toggle('offen'))}});
    /* Pakete für Lokale: gebucht wird auf der Seite vom Lokal, deshalb führt der Knopf zur Liste */
    if(C.lokp&&C.lokp.length){b.insertAdjacentHTML('afterend','<h3 class="plok" id="lokalpakete">Für dein Lokal</h3><div class="pgrid pg2">'+C.lokp.map(function(p){return '<div class="pack kl"><button type="button" class="auf" aria-expanded="false"><b>'+esc(p.name)+'</b><span>€ '+(+p.price)+' für '+esc(p.zeit)+'</span><svg class="pf" viewBox="0 0 14 8" aria-hidden="true"><path d="M1 1l6 6 6-6"/></svg></button><div class="row"><h3>'+esc(p.name)+'</h3></div><div class="price">€ '+(+p.price)+'</div><small class="psub">für '+esc(p.zeit)+', endet von selbst</small><ul>'+p.li.map(function(i){return '<li>'+esc(i)+'</li>'}).join('')+'</ul><a class="btn ghost block" href="'+esc(C.lokl)+'">Dein Lokal suchen</a></div>'}).join('')+'</div>');
      [].forEach.call(document.querySelectorAll('.pg2 .pack'),function(k){k.firstChild.onclick=function(){this.setAttribute('aria-expanded',k.classList.toggle('offen'))}});if(location.hash==='#lokalpakete')$('#lokalpakete').scrollIntoView()}
  })();

  /* Eintragen: eine Frage pro Schritt, am Ende ein Überblick */
  var form,step,back2;
  var ST=['title','cat','date','time','place','desc','price','pics','org','mail'].concat(PAID?['pack','check']:['check']);
  function pk(id){return PACKS.filter(function(p){return p.id===id})[0]}
  /* Ticket-Button und mehrere Tage gibt es ab Plus. */
  function braucht(){return PAID?[form.until?'mehrere Tage':'',form.link?'Ticket-Button':''].filter(Boolean):[]}
  function paket(){if(!PAID)form.pack='free';else if(braucht().length){if(form.pack==='free')form.pack='plus'}else if(form.pack==='plus')form.pack='free'}
  function openSubmit(pack){
    if(!form||step==='done'){form={title:'',date:'',time:'',place:'',town:'',cat:'',tend:'',desc:'',price:'',paid:null,link:'',org:'',credit:'',mail:'',tel:'',pack:'free',img:'',fly:'',until:''};step=ST[0]}
    if(pack&&PAID&&pk(pack)&&pk(pack).live)form.pack=pack;back2='';renderForm();openScrim('#submitScrim');window.ewentTrack&&ewentTrack('submit_start')}
  function pFmt(r){r=(r||'').replace(/[^\d,]/g,'');return !r||/^0+(,0*)?$/.test(r)?'Frei':'€ '+r}
  document.addEventListener('input',function(ev){var t=ev.target;if(t.classList&&t.classList.contains('pin')){var v=t.value.replace(/[.]/g,',').replace(/[^\d,]/g,'');var i=v.indexOf(',');if(i>=0)v=v.slice(0,i+1)+v.slice(i+1).replace(/,/g,'').slice(0,2);t.value=v}});
  function val(id){var el=$('#'+id);return el?el.value.trim():''}
  function fmtD(v){var d=new Date(v+'T12:00:00');return DOW[d.getDay()]+', '+d.getDate()+'. '+MON[d.getMonth()]+' '+d.getFullYear()}
  var MONF=['Jänner','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'];
  function say(t){toast(t);setTimeout(function(){toast('')},3500)}
  /* Kalender: bleibt offen, „von“ und bei mehrtägigen Events „bis“ */
  function calDraw(box,cur,min,pick){
    var m=dd(cur>min?cur:min);m.setDate(1);
    (function draw(){
      var y=m.getFullYear(),mo=m.getMonth(),first=(new Date(y,mo,1).getDay()+6)%7,days=new Date(y,mo+1,0).getDate(),i,v,
        h='<div class="calh"><button type="button" class="calnav" data-n="-1" aria-label="Voriger Monat">‹</button><b>'+MONF[mo]+' '+y+'</b><button type="button" class="calnav" data-n="1" aria-label="Nächster Monat">›</button></div><div class="calg">'+['Mo','Di','Mi','Do','Fr','Sa','So'].map(function(x){return '<i>'+x+'</i>'}).join('');
      for(i=0;i<first;i++)h+='<span></span>';
      for(i=1;i<=days;i++){v=y+'-'+pad2(mo+1)+'-'+pad2(i);h+='<button type="button" class="cald'+(v===form.date||v===form.until?' on':form.until&&v>form.date&&v<form.until?' mid':'')+(v===iso(base)?' today':'')+'" data-v="'+v+'"'+(v<min?' disabled':'')+'>'+i+'</button>'}
      box.innerHTML=h+'</div>';
      box.querySelectorAll('.calnav').forEach(function(b){b.onclick=function(){m.setMonth(m.getMonth()+(+b.dataset.n));draw()}});
      box.querySelectorAll('[data-v]').forEach(function(b){b.onclick=function(){pick(b.dataset.v)}});
    })()}
  function save(){['title','place','town','desc','link','org','credit','mail','tel'].forEach(function(k){if($('#f_'+k))form[k]=val('f_'+k)});if($('#f_price'))form.price=val('f_price');}
  /* Gibt es das Event schon? Dann ergänzen statt doppelt anlegen. */
  function schonDa(){var N=function(s){return String(s).toLowerCase().replace(/[^a-z0-9äöüß]+/g,' ').trim()},q=N(val('f_title')),bx=$('#dup'),w=q.split(' ').filter(function(x){return x.length>3}),hit=q.length<4?[]:uniq(EV.filter(function(e){var t=N(e.title);return t.indexOf(q)>-1||q.indexOf(t)>-1||(w.length>1&&w.filter(function(x){return t.indexOf(x)>-1}).length>=Math.max(2,Math.ceil(w.length*.6)))})).slice(0,2);
    bx.innerHTML=hit.length?'<p class="note">Ist es schon da? Dann kannst du es dort ergänzen.</p>'+hit.map(function(e){return '<a class="dupl" href="'+esc(e.url||'#')+'"><b>'+esc(e.title)+'</b><small>'+short(e.date)+' · '+esc(e.town||e.place)+'</small></a>'}).join(''):''}
  /* Uhrzeit: oben Beginn und Ende, darunter eine Auswahl für das aktive Feld. Stunde antippen reicht, Minuten sind Feinschliff. */
  var TA='time',TM=0,TF=0;
  function zeit(fk){
    var bx=$('#tp');if(!bx)return;
    var P=function(n){return (n<10?'0':'')+n},v=form[TA]||'',h=v?+v.slice(0,2):-1,m=v?+v.slice(3):-1,end=TA==='tend',b0=form.time,bh=b0?+b0.slice(0,2):0,H=[],i,fr=TF||(!end&&h>-1&&h<8);
    if(end&&!form.until)for(i=0;i<18;i++)H.push((bh+(b0.slice(3)>='55'?1:0)+i)%24);else if(end||fr)for(i=0;i<24;i++)H.push(i);else for(i=8;i<24;i++)H.push(i);
    var fine=TM||(m>-1&&m%15),M=fine?[0,5,10,15,20,25,30,35,40,45,50,55]:[0,15,30,45];if(m>-1&&M.indexOf(m)<0)M=M.concat(m).sort(function(a,b){return a-b});
    var zu=function(x){return end&&!form.until&&h===bh&&x<=+b0.slice(3)};
    var box=function(k,l,leer){return '<button type="button" class="tbox" data-k="'+k+'" aria-pressed="'+(TA===k)+'"'+(k==='tend'&&!b0?' disabled':'')+'><small>'+l+'</small><b'+(form[k]?'':' class="leer"')+'>'+(form[k]||leer)+'</b></button>'};
    bx.innerHTML='<div class="tboxes">'+box('time','Beginn','– –')+box('tend','Ende','offen')+'</div>'+
      '<p class="tl" id="tlh">'+(end?'Bis wann?':'Stunde')+'</p><div class="tgrid" role="group" aria-labelledby="tlh">'+H.map(function(x){return '<button type="button" class="tz" data-h="'+x+'" aria-pressed="'+(x===h)+'">'+x+'</button>'}).join('')+(!end&&!fr?'<button type="button" class="tz tw" data-z="fr">Vor 8</button>':'')+'</div>'+
      '<p class="tl" id="tlm">Minuten</p><div class="tgrid" role="group" aria-labelledby="tlm">'+M.map(function(x){return '<button type="button" class="tz" data-m="'+x+'" aria-pressed="'+(x===m)+'"'+(h<0||zu(x)?' disabled':'')+'>:'+P(x)+'</button>'}).join('')+(fine?'':'<button type="button" class="tz tw" data-z="fein"'+(h<0?' disabled':'')+'>Genauer</button>')+'</div>'+
(end&&v?'<div class="tmore"><button type="button" data-z="weg">Ende weglassen</button></div>':'');
    bx.onclick=function(ev){var t=ev.target.closest('button');if(!t||t.disabled)return;toast('');var d=t.dataset,f;
      if(d.k){TA=d.k;TM=0;f='[data-k='+d.k+']'}
      else if(d.h){var mm=m>-1?m:0;if(end&&!form.until&&+d.h===bh&&mm<=+b0.slice(3))mm=Math.min(55,(Math.floor(+b0.slice(3)/15)+1)*15);form[TA]=P(+d.h)+':'+P(mm);f='[data-h="'+d.h+'"]'}
      else if(d.m){form[TA]=P(h)+':'+P(+d.m);f='[data-m="'+d.m+'"]'}
      else if(d.z==='fr'){TF=1;f='[data-h="0"]'}else if(d.z==='fein'){TM=1;f='[data-m="0"]'}else if(d.z==='weg'){form.tend='';TA='time';f='[data-k=tend]'}
      if(!form.until&&form.tend&&form.tend===form.time)form.tend='';
      zeit(f)};
    if(fk){var e=bx.querySelector(fk);if(e)e.focus({preventScroll:true})}}
  function need(ids){var bad=null;ids.forEach(function(id){var el=$('#'+id),v=el?el.value.trim():'',bx=el&&el.closest('.field');if(bx)bx.classList.toggle('bad',!v);if(!v&&!bad)bad=el});if(bad){bad.focus();say('Das brauchen wir noch.');return false}return true}
  function fld(id,label,attr,ph){return '<div class="field"><label for="f_'+id+'">'+label+'</label><input class="in" id="f_'+id+'" value="'+esc(form[id])+'" placeholder="'+(ph||'')+'" '+(attr||'')+'></div>'}
  function plus(k,t,z){return '<button type="button" class="qplus" data-more="'+k+'"><i aria-hidden="true">+</i><span>'+t+(z&&PAID?'<small>Teil von Plus, € '+pk('plus').price+' pro Event</small>':'')+'</span></button>'}
  function pic1(key,t){return '<div class="uplp"><img src="'+form[key]+'" alt="Vorschau"><b>'+t+'</b><button type="button" class="btn ghost" data-rm="'+key+'">Entfernen</button></div>'}
  var Q={
    /* Verkauf am Schluss: Pflicht nur mit Ticket-Button oder mehreren Tagen, sonst ein Angebot. */
    pack:function(){paket();var n=braucht(),L=(n.length?['plus','top','premium']:['free','top','premium']).filter(function(id){return pk(id).live}),T={free:'Normaler Eintrag, alles Wichtige ist drin.',plus:'Mit '+n.join(' und ').replace('mehrere Tage','mehreren Tagen')+'.',top:'Ganz oben auf der Startseite und in der Liste hervorgehoben.',premium:'Wie Top, dazu Newsletter und Social-Post von ewent.'};
      return [n.length?'Dein Event braucht Plus':'Soll dein Event herausstechen?',(n.length?'<p class="note">'+(n.length>1?'Mehrere Tage und Ticket-Button gibt':n[0]==='Ticket-Button'?'Den Ticket-Button gibt':'Mehrtägige Events gibt')+' es ab Plus. Du zahlst einmal pro Event.</p>':'<p class="note">Gratis passt immer. Mit Top sehen es mehr Leute.</p>')+
      '<div class="opt">'+L.map(function(id){var p=pk(id);return '<button type="button" data-p="'+id+'" aria-pressed="'+(form.pack===id)+'"><span><b>'+p.name+'</b><small>'+T[id]+'</small></span><span class="p">'+(p.price?'€ '+p.price:'€ 0')+'</span></button>'}).join('')+'</div>'+
      (n.length?'<button type="button" class="qplus" data-gratis><i aria-hidden="true">×</i><span>Doch gratis eintragen<small>'+(form.until?'Dann nur am '+fmtD(form.date):'')+(form.until&&form.link?' und ohne':form.link?'Dann ohne':'')+(form.link?' Ticket-Button':'')+'</small></span></button>':'')+'<p class="note">Preise pro Event, inkl. 20 % USt.</p>']},
    title:function(){return ['Wie heißt dein Event?',fld('title','Titel','maxlength="120" enterkeyhint="next"','z. B. Hofheuriger im Herbst')+'<p class="note">Du hast nur einen Flyer? Schick ihn an <a href="mailto:info@ewent.at">info@ewent.at</a>, wir tragen das Event für dich ein.</p>']},
    cat:function(){return ['Was passt am besten?','<div class="fcats qcats">'+CATS.map(function(c){return '<button type="button" data-c="'+c+'" aria-pressed="'+(form.cat===c)+'">'+icon(c)+(c==='Markt'?'Märkte':c)+'</button>'}).join('')+'</div>',1]},
    date:function(){return ['Wann ist es?','<div class="cal" id="qcal"></div><p class="qsel">'+(form.date?fmtD(form.date)+(form.until?' bis '+fmtD(form.until):form.multi?' bis … letzten Tag wählen':''):'Tippe auf den Tag.')+'</p>'+((form.multi?'<button type="button" class="qplus" data-one><i aria-hidden="true">×</i>Doch nur ein Tag</button>':plus('multi','Dauert mehrere Tage',1)))]},
    time:function(){return ['Wann geht es los?','<div id="tp"></div>'+(form.until?'<p class="note">Gibt es pro Tag andere Zeiten? Schreib sie im nächsten Schritt einfach in die Beschreibung.</p>':'')]},
    place:function(){return ['Wo findet es statt?',fld('place','Location','enterkeyhint="next"','z. B. Kesselhaus')+'<div class="field"><label for="f_town">Ort</label><input class="in" id="f_town" list="townlist" value="'+esc(form.town)+'" placeholder="z. B. Krems" autocomplete="off" enterkeyhint="next"><datalist id="townlist">'+TOWNS.map(function(t){return '<option value="'+esc(t)+'">'}).join('')+'</datalist></div>']},
    desc:function(){return ['Was erwartet die Gäste?','<div class="field"><label for="f_desc">Beschreibung</label><textarea class="in" id="f_desc" rows="6" placeholder="Zwei, drei Sätze reichen.">'+esc(form.desc)+'</textarea></div>']},
    price:function(){return ['Was kostet der Eintritt?','<div class="opt"><button type="button" data-paid="0" aria-pressed="'+(form.paid===false)+'"><b>Eintritt frei</b></button><button type="button" data-paid="1" aria-pressed="'+(form.paid===true)+'"><b>Kostet etwas</b></button></div>'+(form.paid?'<div class="field"><label for="f_price">Preis in Euro</label><div class="pricebox"><span>€</span><input class="in pin" id="f_price" inputmode="decimal" autocomplete="off" value="'+esc(form.price)+'" placeholder="z. B. 12"></div></div>':'')+((form.link||form.mlink?fld('link','Link zu Tickets oder Anmeldung','inputmode="url" autocapitalize="off"','https://'):plus('mlink','Ticket- oder Anmelde-Link',1)))]},
    pics:function(){return ['Magst du ein Bild dazugeben?',(form.img?pic1('img','Vorschaubild'):'<label class="upl" for="f_img"><svg class="qmot" viewBox="35 22 276 134" aria-hidden="true"><path d="'+(MOTIF[form.cat]||MOTIF.Musik)+'"/></svg><b>Vorschaubild hochladen</b><small>Freiwillig. Ohne Bild zeigen wir dieses Motiv.</small></label>')+'<input type="file" id="f_img" accept="image/jpeg,image/png,image/webp" hidden>'+
      (form.fly?pic1('fly','Flyer'):'<label class="qplus" for="f_fly"><i aria-hidden="true">+</i>Flyer hochladen</label>')+'<input type="file" id="f_fly" accept="image/jpeg,image/png,image/webp" hidden>'+
      (form.img||form.fly?fld('credit','Foto von (optional)','','leer = Veranstalter')+'<p class="note">Mit dem Einreichen bestätigst du, dass du die Rechte an den Bildern hast.</p>':'')]},
    org:function(){return ['Wer veranstaltet?',fld('org','Veranstalter','enterkeyhint="next" autocomplete="organization"','Name, Betrieb oder Verein')]},
    mail:function(){return ['Wie erreichen wir dich?',fld('mail','E-Mail','type="email" autocomplete="email" enterkeyhint="next"')+fld('tel','Telefon','type="tel" autocomplete="tel" enterkeyhint="next"')+'<p class="note">Nur für Rückfragen, beides wird nicht veröffentlicht. Mit der E-Mail kannst du dein Event später bearbeiten.</p>']},
    check:function(){function r(k,l,v){return '<button type="button" class="qrow" data-go="'+k+'"><span><small>'+l+'</small><b>'+v+'</b></span><i>Ändern</i></button>'}
      return ['Passt alles?',r('title','Titel',esc(form.title))+r('cat','Kategorie',form.cat==='Markt'?'Märkte':form.cat)+r('date','Datum',fmtD(form.date)+(form.until?' bis '+fmtD(form.until):''))+r('time','Uhrzeit',form.time+(form.tend?' bis '+form.tend:'')+' Uhr')+r('place','Wo',esc(form.place+', '+form.town))+r('desc','Beschreibung',esc(form.desc.length>90?form.desc.slice(0,88)+' …':form.desc))+r('price','Eintritt',priceOut()+(form.link?', mit Link':''))+r('pics','Bilder',[form.img?'Vorschaubild':'',form.fly?'Flyer':''].filter(Boolean).join(' und ')||'Unser Motiv')+r('org','Veranstalter',esc(form.org))+r('mail','Kontakt',esc(form.mail))+(PAID?r('pack','Paket',pk(form.pack).name+' · € '+pk(form.pack).price):'')+
        '<p class="note" style="margin-top:18px">'+(form.pack!=='free'?(braucht().length?'Nach der Zahlung geht dein Event online.':'Dein Event wird nach der Zahlung hervorgehoben.'):'Dein Eintrag geht meist sofort online.')+' Für Inhalt und Bildrechte bist du verantwortlich, nicht ewent. bzw. der Betreiber der Website.</p>'+(C.ts?'<div id="tsBox" style="min-height:65px"></div>':'')]}
  };
  function priceOut(){return form.paid?pFmt(form.price):'Frei'}
  function ok(){
    if(step==='title')return need(['f_title']);
    if(step==='cat'){if(!form.cat){say('Bitte wähl eine Kategorie.');return false}}
    if(step==='date'){if(!form.date){say('Bitte wähl einen Tag.');return false}if(form.multi&&!form.until){say('Bitte wähl auch den letzten Tag.');return false}}
    if(step==='time'){if(form.time)return true;say('Tipp die Stunde an, zu der es losgeht.');return false}
    if(step==='place')return need(['f_place','f_town']);
    if(step==='desc')return need(['f_desc']);
    if(step==='price'){if(form.paid===null){say('Frei oder kostet es etwas?');return false}if(form.paid)return need(['f_price'])}
    if(step==='org')return need(['f_org']);
    if(step==='mail'){if(!need(['f_mail','f_tel']))return false;if(!/^\S+@\S+\.\S+$/.test(form.mail)){say('Bitte eine gültige E-Mail angeben.');return false}}
    return true}
  function go(k){toast('');step=k;renderForm();$('#submitScrim .sheet').scrollTop=0;var f=$('#submitPad .qb input:not([type=file]):not([type=time]),#submitPad .qb textarea');if(f&&k!=='pics'&&!(k==='price'&&!form.paid)&&!f.value)f.focus({preventScroll:true})}
  function weiter(){save();if(!ok())return;if(back2){var f0=form.pack;back2='';paket();go(PAID&&step!=='pack'&&f0!==form.pack?'pack':'check')}else{paket();go(ST[ST.indexOf(step)+1])}}
  function renderForm(){
    var s=$('#submitPad');
    if(step==='done'){
      s.innerHTML='<div class="sheet-top"><span class="label">Eingegangen</span><button class="x" id="sx" aria-label="Schließen">×</button></div><div class="done qb"><div class="ok">✓</div><h2>'+(form.live?'Danke, dein Event ist online.':'Danke, wir schauen drüber.')+'</h2><p class="note">„'+esc(form.title)+'“ '+(form.live?'ist jetzt auf ewent. zu sehen. Wir schauen noch kurz drüber und melden uns, falls etwas fehlt.':'ist bei uns eingegangen. Wir schalten es meist innerhalb eines Tages frei.')+'</p>'+(PAID&&form.live&&form.eid?'<p class="note leise">Später doch hervorheben? <a href="/konto/?hervorheben='+(+form.eid)+'">Geht jederzeit</a>.</p>':'')+'</div><div class="nav"><button class="btn" id="fin">Fertig</button></div>';
      $('#sx').onclick=$('#fin').onclick=function(){closeScrim('#submitScrim')};return}
    var n=ST.indexOf(step),q=Q[step](),last=step==='check',empty=step==='pics'&&!form.img&&!form.fly;
    s.innerHTML='<div class="sheet-top"><div class="qbar" role="progressbar" aria-label="Fortschritt" aria-valuemin="1" aria-valuemax="'+ST.length+'" aria-valuenow="'+(n+1)+'"><i style="width:'+Math.round((n+1)/ST.length*100)+'%"></i></div><button class="x" id="sx" aria-label="Schließen">×</button></div><h2>'+q[0]+'</h2><div class="qb">'+q[1]+'</div><div class="nav">'+(n||back2?'<button type="button" class="btn ghost" id="back">Zurück</button>':'')+'<button type="button" class="btn" id="'+(last?'send':'next')+'">'+(last?(form.pack!=='free'?'Weiter zur Zahlung':'Einreichen'):back2?'Übernehmen':empty?'Ohne Bild weiter':'Weiter')+'</button></div>';
    $('#sx').onclick=function(){save();closeScrim('#submitScrim')};
    if($('#next'))$('#next').onclick=weiter;
    if($('#back'))$('#back').onclick=function(){save();if(back2){back2='';go('check')}else go(ST[n-1])};
    s.querySelectorAll('input:not([type=file])').forEach(function(i){i.onkeydown=function(e){if(e.key==='Enter'){e.preventDefault();var a=[].slice.call(s.querySelectorAll('.qb input:not([type=file])')),x=a[a.indexOf(i)+1];if(x&&!x.value)x.focus();else weiter()}}});
    if(step==='title'){$('#dup')||s.querySelector('.qb').insertAdjacentHTML('beforeend','<div id="dup" aria-live="polite"></div>');$('#f_title').addEventListener('input',schonDa);schonDa()}
    s.querySelectorAll('[data-c]').forEach(function(b){b.onclick=function(){form.cat=b.dataset.c;weiter()}});
    s.querySelectorAll('[data-p]:not([disabled])').forEach(function(b){b.onclick=function(){form.pack=b.dataset.p;renderForm()}});
    var gr=s.querySelector('[data-gratis]');if(gr)gr.onclick=function(){form.until='';form.multi=0;form.link='';form.mlink=0;form.pack='free';renderForm()};
    if(step==='time'){TA='time';TM=0;zeit()}
    s.querySelectorAll('[data-paid]').forEach(function(b){b.onclick=function(){save();form.paid=b.dataset.paid==='1';if(!form.paid)form.price='';renderForm();if(form.paid)$('#f_price').focus()}});
    s.querySelectorAll('[data-more]').forEach(function(b){b.onclick=function(){save();var k=b.dataset.more;form[k]=1;renderForm();var f=$({mlink:'#f_link'}[k]||'#none');if(f)f.focus()}});
    var one=s.querySelector('[data-one]');if(one)one.onclick=function(){form.multi=0;form.until='';renderForm()};
    s.querySelectorAll('[data-go]').forEach(function(b){b.onclick=function(){back2='1';go(b.dataset.go)}});
    if($('#qcal'))calDraw($('#qcal'),form.until||form.date,iso(base),function(v){if(form.multi&&form.date&&!form.until&&v>form.date)form.until=v;else{form.date=v;form.until=''}renderForm()});
    s.querySelectorAll('[data-rm]').forEach(function(x){x.onclick=function(){save();form[x.dataset.rm]='';renderForm()}});
    function bindUpl(id,key,max,qu){var fi=$('#'+id);if(!fi)return;function take(f){if(!f)return;if(!/^image\/(jpeg|png|webp)$/.test(f.type)){say('Bitte JPG, PNG oder WebP wählen.');return}var im=new Image(),u=URL.createObjectURL(f);im.onload=function(){var w=im.width,h=im.height,k=Math.min(1,max/Math.max(w,h)),c=document.createElement('canvas');c.width=Math.round(w*k);c.height=Math.round(h*k);var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(im,0,0,c.width,c.height);save();form[key]=c.toDataURL('image/jpeg',qu);URL.revokeObjectURL(u);if(step==='pics')renderForm()};im.onerror=function(){say('Das Bild konnte nicht gelesen werden.')};im.src=u}
      fi.onchange=function(){take(fi.files&&fi.files[0]);fi.value=''};
      var z=s.querySelector('label[for='+id+']');if(z){['dragenter','dragover'].forEach(function(n){z.addEventListener(n,function(e){e.preventDefault();z.classList.add('drag')})});['dragleave','drop'].forEach(function(n){z.addEventListener(n,function(e){e.preventDefault();z.classList.remove('drag')})});z.addEventListener('drop',function(e){take(e.dataTransfer&&e.dataTransfer.files&&e.dataTransfer.files[0])})}}
    bindUpl('f_img','img',1280,.8);bindUpl('f_fly','fly',1600,.85);
    if(C.ts&&last){TS='';var gt=function(){try{window.turnstile.render('#tsBox',{sitekey:C.ts,callback:function(t){TS=t},'expired-callback':function(){TS=''}})}catch(x){}};if(window.turnstile)gt();else{var sc=document.createElement('script');sc.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';sc.async=true;sc.onload=gt;document.head.appendChild(sc)}}
    var sd=$('#send');if(sd)sd.onclick=function(){if(C.ts&&!TS){say('Bitte kurz die Sicherheitsprüfung abwarten.');return}sd.disabled=true;sd.textContent='Wird gesendet …';post('submit',{title:form.title,date:form.date,until:form.until||'',time:form.time,tend:form.tend||'',place:form.place,town:form.town,cat:form.cat,desc:form.desc,price:priceOut(),link:form.link,org:form.org,credit:form.credit||'',mail:form.mail,tel:form.tel,pack:form.pack,img:form.img||'',flyer:form.fly||'',el:Math.round((Date.now()-T0)/1000),cf:TS}).then(function(j){form.live=!!(j&&j.live);form.eid=j&&j.id||0;window.ewentTrack&&ewentTrack('submit_success',{package:form.pack});if(j&&j.pay){sd.textContent='Zur Kasse …';location.href=j.pay;form=null;return}step='done';renderForm()}).catch(function(er){sd.disabled=false;sd.textContent=form.pack!=='free'?'Weiter zur Zahlung':'Einreichen';say(er.message);if(C.ts&&window.turnstile){TS='';try{window.turnstile.reset('#tsBox')}catch(x){}}})};
  }
  ['dragover','drop'].forEach(function(n){window.addEventListener(n,function(e){if(!e.target.closest||!e.target.closest('label'))e.preventDefault()})});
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
    var l=document.querySelector('.evlist'),go=$('#goList'),hs=$('#hcard')||document.querySelector('.hstrip'),wait=0,st='';if(!l||!go)return;
    function upd(){wait=0;var t=l.getBoundingClientRect().top,n='golist'+(t<0?' up':'')+((t<innerHeight-190&&t>-160)||(hs&&hs.getBoundingClientRect().top>0)?' off':'');if(n!==st){st=n;go.className=n;go.tabIndex=/off/.test(n)?-1:0}}
    go.onclick=function(){var t=l.getBoundingClientRect().top;if(Math.abs(t)>innerHeight*2)toList();else window.scrollTo({top:Math.ceil(t+window.scrollY),behavior:'smooth'})};
    upd();window.addEventListener('scroll',function(){if(!wait)wait=requestAnimationFrame(upd)},{passive:true});
  })();
  function hashSubmit(){if(location.hash==='#submit'){try{history.replaceState(null,'',location.pathname+location.search)}catch(e){}openSubmit()}}
  hashSubmit();window.addEventListener('hashchange',hashSubmit);
  /* ewent.at/melk und die anderen nächsten Regionen landen hier */
  function hashRegion(){if(location.hash==='#region'){try{history.replaceState(null,'',location.pathname+location.search)}catch(e){}$('#regionBtn').click()}}
  hashRegion();window.addEventListener('hashchange',hashRegion);
  function hashWeekend(){if(location.hash==='#wochenende'){F.time='weekend';render();toList()}}
  hashWeekend();window.addEventListener('hashchange',hashWeekend);
})();