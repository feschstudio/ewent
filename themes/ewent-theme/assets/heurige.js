/* Heurigenkalender: Streifen auf der Startseite, Übersicht, Seite eines Heurigen. */
(function(){
'use strict';
var X=window.EWENT_HEU||{},H=X.list||[],$=function(s,e){return(e||document).querySelector(s)},TAL=['Wachau','Kremstal','Kamptal','Traisental'];
var WD=['So','Mo','Di','Mi','Do','Fr','Sa'],WL=['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'],MO=['Jän','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'];
/* Feiertage in Österreich, bewegliche aus dem Ostersonntag */
function frei(s){var y=+s.slice(0,4),a=y%19,b=Math.floor(y/100),c=y%100,d=Math.floor(b/4),e=b%4,g=Math.floor((8*b+13)/25),h=(19*a+b-d-g+15)%30,i=Math.floor(c/4),k=c%4,l=(32+2*e+2*i-h-k)%7,m=Math.floor((a+11*h+22*l)/451),n=h+l-7*m+114,o=iso(new Date(y,Math.floor(n/31)-1,n%31+1,12));return['01-01','01-06','05-01','08-15','10-26','11-01','12-08','12-25','12-26'].indexOf(s.slice(5))>-1||[0,1,39,50,60].some(function(x){return add(o,x)===s})}
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function D(s){var p=s.split('-');return new Date(+p[0],p[1]-1,+p[2],12)}
function iso(d){return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2)}
function add(s,n){var d=D(s);d.setDate(d.getDate()+n);return iso(d)}
function diff(a,b){return Math.round((D(b)-D(a))/864e5)}
function kd(s){var d=D(s);return d.getDate()+'. '+MO[d.getMonth()]}
function wd(s){return D(s).getDay()}
var T;try{T=new Date().toLocaleDateString('sv-SE',{timeZone:'Europe/Vienna'})}catch(e){}if(!/^\d{4}-\d\d-\d\d$/.test(T))T=iso(new Date());
/* Zeiträume: Wochen mit fixen Ruhetagen gehören zusammen, sonst zählt der einzelne Zeitraum. */
function wdName(a){a=a.map(function(x){return(x+6)%7}).sort(function(x,y){return x-y});var N=['Mo','Di','Mi','Do','Fr','Sa','So'];var zu=N.filter(function(_,i){return a.indexOf(i)<0});var seq=a.every(function(x,i){return!i||x===a[i-1]+1});return seq&&a.length>2?N[a[0]]+'–'+N[a[a.length-1]]:a.length>3?'-'+zu.join('/'):a.map(function(x){return N[x]}).join('/')}
function same(run){var a=run[0][0],b=run[run.length-1][1];if(diff(a,b)<7)return null;var on={},off={};for(var d=a;d<=b;d=add(d,1)){var o=run.some(function(r){return r[0]<=d&&d<=r[1]});(o?on:off)[wd(d)]=1}var k=Object.keys(on).map(Number);return k.some(function(x){return off[x]})?null:k}
H.concat(X.one||[]).forEach(function(h){var B=[],cur=[];h.r.forEach(function(r){var t=cur.concat([r]);if(cur.length&&r[2]===cur[0][2]&&r[3]===cur[0][3]&&diff(cur[cur.length-1][1],r[0])<=7&&same(t))cur=t;else{if(cur.length)B.push(cur);cur=[r]}});if(cur.length)B.push(cur);
  h.b=B.map(function(c){return{a:c[0][0],b:c[c.length-1][1],r:c,z:c[0][2],i:c[0][3],w:c.length>1?wdName(same(c)):''}})});
function at(h,d){for(var i=0;i<h.b.length;i++)for(var j=0;j<h.b[i].r.length;j++){var r=h.b[i].r[j];if(r[0]<=d&&d<=r[1])return h.b[i]}return null}
function next(h,d){for(var i=0;i<h.r.length;i++)if(h.r[i][0]>d)return h.r[i];return null}
/* Aus „Mi–Sa ab 16 Uhr, So/Feiertag ab 15 Uhr“ die Zeit für einen bestimmten Tag */
function zeit(z,d){if(!z)return'';var N={Mo:1,Di:2,Mi:3,Do:4,Fr:5,Sa:6,So:0},w=wd(d),ft=frei(d),base='',hit='',fh='',ok=1;
  z.split(', ').forEach(function(p){var m=p.match(/^((?:Mo|Di|Mi|Do|Fr|Sa|So|Feiertag|Wochenende)(?:[–\/](?:Mo|Di|Mi|Do|Fr|Sa|So|Feiertag))*) (.+)$/);if(!m){base=p;return}
    var days=[];if(m[1].indexOf('–')>-1){var q=m[1].split('–'),x=N[q[0]],e=N[q[1]];for(var k=0;k<7;k++){days.push(x);if(x===e)break;x=(x+1)%7}}else m[1].split('/').forEach(function(t){if(t==='Feiertag'){if(ft)fh=m[2]}else if(t==='Wochenende')days.push(6,0);else days.push(N[t])});
    if(days.indexOf(w)>-1)hit=m[2]});
  var o=(ft&&fh)||hit||base||z;return/nachfragen|Mittagstisch/.test(o)?(o.indexOf('Uhrzeit')===0?'':z):o}
var OHNE='Öffnungszeit nicht bekannt';
function bis(b,d){return b.b===d?(d===T?'nur noch heute':'letzter Tag'):(b.w&&b.w[0]!=='-'?b.w+' ':'')+'bis '+kd(b.b)+(b.w[0]==='-'?', '+b.w.slice(1)+' geschlossen':'')}
var NAH=window.EWNAH;
function weit(l,p){l.forEach(function(x){x.km=NAH.km(p,x.xy)});return l}
function row(h,d){var b=at(h,d),i,s;if(b){i='<i'+(zeit(b.z,d)?'':' class="zu"')+'>'+esc(zeit(b.z,d)||OHNE)+'</i>';s=bis(b,d)}else{var n=next(h,d);i='<i class="zu">'+(d===T?'heute geschlossen':'geschlossen')+'</i>';s=n?'wieder ab '+kd(n[0]):'kein Termin mehr'}
  return'<a class="hz" href="'+esc(h.u)+'"><div><b>'+esc(h.n)+'</b>'+i+'</div><div><span>'+esc(h.o+(NAH.an()&&h.km<900?' · '+NAH.text(h.km):''))+'</span><small>'+s+'</small></div></a>'}
/* Kranz: Linie läuft herein und formt den Arm, dann hängt sich der Kranz ein und pendelt aus. */
function hang(v){var a=$('.ka',v),b=$('.kb',v),g=$('.kg',v);if(!a.animate||matchMedia('(prefers-reduced-motion:reduce)').matches)return;
  var r=v.getBoundingClientRect(),u=r.width/276,L=a.getTotalLength(),R=b.getTotalLength(),x=Math.max(0,900+35-r.left/u),re=Math.min(R,(innerWidth-r.left)/u+35-75);
  a.style.strokeDasharray=L;b.style.strokeDasharray=R;
  a.animate([{strokeDashoffset:L-x},{strokeDashoffset:0}],{duration:1150,easing:'cubic-bezier(.45,0,.25,1)',fill:'backwards'});
  b.animate([{strokeDashoffset:R},{strokeDashoffset:R-re}],{duration:650,delay:560,easing:'cubic-bezier(.3,0,.3,1)',fill:'backwards'}).onfinish=function(){b.style.strokeDasharray=''};
  g.animate([{opacity:0},{opacity:1}],{duration:200,delay:1050,fill:'backwards'});
  var W=[17,-12,8,-5.5,3.5,-2,0],k=[{transform:'rotate(0deg)'}].concat(W.map(function(w){return{transform:'rotate('+w+'deg)'}}));
  k[0].transform='rotate(-24deg)';k.forEach(function(f){f.easing='cubic-bezier(.4,0,.6,1)'});
  g.animate(k,{duration:4600,delay:1050,fill:'backwards'}).onfinish=function(){g.animate([{transform:'rotate(0deg)'},{transform:'rotate(1.8deg)'},{transform:'rotate(0deg)'},{transform:'rotate(-1.8deg)'},{transform:'rotate(0deg)'}].map(function(f){f.easing='ease-in-out';return f}),{duration:6000,iterations:Infinity})}}

/* Startseite: Streifen unter dem Header */
function karte(){var c=$('#hcard'),k=X.card;if(!c||!k)return;var d=k.days[T],t=$('h2',c),p=$('p',c),n=function(x){return x===1?'1 Heuriger offen':x+' Heurige offen'};if(!d)return;
  if(d[0]){t.textContent='Heute ausg’steckt';p.textContent=n(d[0])}
  else if(k.next>T){t.textContent='Bald ausg’steckt';p.textContent=(k.next===add(T,1)?'Ab morgen ':diff(T,k.next)<7?'Ab '+WL[wd(k.next)]+' ':'Ab '+kd(k.next)+' ')+n(k.nextn)}}

/* Übersicht */
var S={d:'',w:0,q:'',o:[]},GR;
/* Wochenende: Freitag bis Sonntag. Läuft es schon, zählen nur die Tage, die noch kommen. */
function we(){var x=wd(T),so=(7-x)%7,a=[];for(var i=Math.max(0,so-2);i<=so;i++)a.push(add(T,i));return a}
/* Gleiche Zeiten zusammenfassen: „ab 15 Uhr, Freitag bis Sonntag“, sonst „Fr ab 16 Uhr“ und darunter „Sa/So ab 11 Uhr“ */
function zeileWe(h,E){var o=E.filter(function(e){return at(h,e)}),g=[];o.forEach(function(e){var z=zeit(at(h,e).z,e)||OHNE,l=g[g.length-1];if(l&&l.z===z)l.d.push(e);else g.push({z:z,d:[e]})});
  var kz=function(x){return x.d.map(function(e){return WD[wd(e)]}).join('/')+' '+x.z},s=g.length>1?g.slice(1).map(kz).join(', '):o.length===1?'nur '+WL[wd(o[0])]:o.length===3?'Freitag bis Sonntag':WL[wd(o[0])]+' und '+WL[wd(o[1])],r=row(h,o[0]).replace(/<small>.*?<\/small>/,'<small>'+esc(s)+'</small>');
  return g.length>1?r.replace(/(<i[^>]*>).*?<\/i>/,function(m,p){return p+esc(kz(g[0]))+'</i>'}):r}
function norm(s){s=String(s).toLowerCase();return s.normalize?s.normalize('NFD').replace(/[\u0300-\u036f’'.]/g,''):s}
function liste(){
  var q=norm(S.q.trim()),E=S.w?we():[S.d],d=S.w?S.d=E[0]:S.d,off=function(x){return E.some(function(e){return at(x,e)})},passt=function(x){var n=norm(x.n+' '+x.o+' '+x.g);return q.split(/\s+/).every(function(w){return n.indexOf(w)>-1})};
  var von=S.d>=T&&diff(T,S.d)<21?T:S.d,h='';if(von!==T)h='<button type="button" data-d="'+T+'" aria-pressed="false"><small>Heute</small>'+D(T).getDate()+'</button>';
  for(var i=0;i<21;i++){var x=add(von,i);h+='<button type="button" data-d="'+x+'" aria-pressed="'+(E.indexOf(x)>-1)+'" aria-label="'+WL[wd(x)]+', '+kd(x)+'"><small>'+(x===T?'Heute':WD[wd(x)])+'</small>'+D(x).getDate()+'</button>'}
  $('#days').innerHTML=h;$('#dp').value=S.d;if($('#zul'))$('#zul').href=$('#zul').href.split('#')[0]+'#'+S.d;
  weit(H,NAH.ab(S.o.length?H.filter(function(x){return x.g===S.o[0]}):[]));
  var pool=H.filter(function(x){return off(x)&&passt(x)});
  var je={};pool.forEach(function(x){je[x.g]=(je[x.g]||0)+1});
  orte(je,GR=GR||gruppen(H,'t','g'),kurz);
  var sl=schnell(),eig=S.w||sl.some(function(q){return q[1]===d});
  $('#quick').innerHTML=NAH.knopf()+sl.map(function(q){return'<button type="button" class="chip" data-d="'+q[1]+'" aria-pressed="'+(q[1]==='we'?!!S.w:!S.w&&q[1]===d)+'">'+q[0]+'</button>'}).join('');
  pillen((eig?[]:[['w',WD[wd(d)]+', '+kd(d)]]).concat(S.o.map(function(o){return['o:'+o,kurz(o)]})));
  var l=pool.filter(function(x){return!S.o.length||S.o.indexOf(x.g)>-1});
  $('#hzc').textContent=l.length+' offen';$('#lfs').textContent=l.length?l.length+(l.length===1?' Heurigen':' Heurige')+' anzeigen':'Keine Treffer';
  $('#hzd').textContent=S.w?'Wochenende, '+(E[1]?(E[0].slice(5,7)===E[E.length-1].slice(5,7)?D(E[0]).getDate()+'.':kd(E[0]))+' – '+kd(E[E.length-1]):kd(E[0])):S.d===T?'Heute, '+kd(S.d):WL[wd(S.d)]+', '+kd(S.d);
  /* Suche: auch wer da zu hat, darunter und mit dem nächsten Termin */
  var z=q?H.filter(function(x){return passt(x)&&!off(x)}).map(function(x,i){return[(norm(x.n).indexOf(q)<0?1e4:0)+x.km,i,x]}).sort(function(a,b){return a[0]-b[0]||a[1]-b[1]}).map(function(a){return a[2]}):[];
  l=l.map(function(x,i){return[x.km,i,x]}).sort(function(a,b){return a[0]-b[0]||a[1]-b[1]}).map(function(a){return a[2]});
  /* Täler in fixer Reihenfolge, mit Standort oder gewähltem Ort das nächste Tal zuerst */
  var tl=TAL.slice();if(NAH.an()||S.o.length)tl.sort(function(a,b){var f=function(t){for(var i=0;i<l.length;i++)if(l[i].t===t)return i;return 999};return f(a)-f(b)});
  $('#hzo').innerHTML=l.length?tl.map(function(t){var g=l.filter(function(x){return x.t===t});return g.length?'<section class="hzg">'+'<h3>'+t+'</h3>'+'<div class="hzr">'+g.map(function(x){return E[1]?zeileWe(x,E):row(x,d)}).join('')+'</div></section>':''}).join(''):z.length?'':'<div class="empty"><h3>'+(q?'Nichts gefunden':'Hier ist alles geschlossen')+'</h3><p>'+(q?'Probier einen Ort oder einen anderen Namen.':'Wähl einen anderen Tag oder einen anderen Ort.')+'</p><div class="row2"><button type="button" class="btn ghost" id="hzr">'+(q?'Suche löschen':'Alle Orte zeigen')+'</button></div></div>';
  if(z.length)$('#hzo').innerHTML+='<section class="hzg"><h3>'+(S.w?'Am Wochenende geschlossen':d===T?'Heute geschlossen':'An dem Tag geschlossen')+'</h3><div class="hzr">'+z.map(function(x){return row(x,d)}).join('')+'</div></section>';
  var r=$('#hzr');if(r)r.onclick=function(){S.q='';$('#hq').value='';$('#hx').hidden=true;S.o=[];liste()};
  if(!liste.k)scrollTo(0,0);liste.k=1}
/* Filterfenster wie auf der Startseite: Auswahl wirkt sofort auf die Liste dahinter */
function dialog(){var c=$('#fopen'),w=$('#lfScrim'),zu=function(){w.classList.remove('open');document.documentElement.style.overflow='';c.focus({preventScroll:true})};
  c.onclick=function(){w.classList.add('open');document.documentElement.style.overflow='hidden';$('.sheet',w).scrollTop=0;mitte();$('.x',w).focus({focusVisible:false,preventScroll:true})};
  w.onclick=function(e){if(e.target===w||e.target.closest('.x')||e.target.closest('#lfs')){zu();rauf()}};
  addEventListener('keydown',function(e){if(!w.classList.contains('open'))return;if(e.key==='Escape')zu();if(e.key==='Tab'){var f=[].filter.call(w.querySelectorAll('button,input'),function(x){return x.offsetWidth&&!x.disabled}),v=f[0],n=f[f.length-1];if(e.shiftKey&&document.activeElement===v){e.preventDefault();n.focus()}else if(!e.shiftKey&&document.activeElement===n){e.preventDefault();v.focus()}}})}
/* Orte mit offenen Betrieben, nach Gegend. Gewählte bleiben stehen, auch wenn dort gerade alles zu hat. */
function orte(je,gr,kurz){$('#lfo').innerHTML=Object.keys(gr).sort(function(a,b){var G=TAL,x=G.indexOf(a),y=G.indexOf(b);return(x<0?9:x)-(y<0?9:y)}).map(function(g){var l=gr[g].filter(function(o){return je[o]||S.o.indexOf(o)>-1});return l.length?'<h4>'+esc(g)+'</h4><div class="wrapchips">'+l.map(function(o){return'<button type="button" class="chip" data-o="'+esc(o)+'" aria-pressed="'+(S.o.indexOf(o)>-1)+'">'+esc(kurz(o))+'<small>'+(je[o]||0)+'</small></button>'}).join('')+'</div>':''}).join('')||'<p>Zu dieser Zeit hat nirgends etwas offen.</p>'}
function pillen(p){$('#pills').innerHTML=p.map(function(x){return'<button type="button" class="pill" data-weg="'+esc(x[0])+'" aria-label="'+esc(x[1])+' entfernen">'+esc(x[1])+'<b aria-hidden="true">×</b></button>'}).join('');$('#pills').hidden=!p.length;$('#fcount').textContent=p.length||'';$('#lfr').disabled=!p.length&&!S.q&&!S.w&&S.d===start1()}
function gruppen(l,g,o){var r={};l.forEach(function(x){var k=x[g]||'Weitere Orte';r[k]=r[k]||[];if(r[k].indexOf(x[o])<0)r[k].push(x[o])});Object.keys(r).forEach(function(k){r[k].sort(function(a,b){return a.localeCompare(b,'de')})});return r}
function umschalten(a,v){var i=a.indexOf(v);i<0?a.push(v):a.splice(i,1)}
/* „Krems an der Donau“ -> „Krems“, wie ewent_ort_kurz() */
function kurz(g){return g.replace(/( an der Donau| in der Wachau| bei .+| am Kamp| im .+| ob der .+|-Kammern)$/,'')}
function schnell(){return[['Heute',T],['Morgen',add(T,1)],['Wochenende','we']]}
function mitte(){var c=$('.lfs .days'),p=$('[aria-pressed=true]',c);if(p)c.scrollLeft=p.offsetLeft-(c.clientWidth-p.offsetWidth)/2}
function rauf(){var e=$('.hzl'),f=$('.hzf');var y=f.parentNode.getBoundingClientRect().top+scrollY;if(scrollY>y)scrollTo({top:y,behavior:'instant'})}
/* Hat heute niemand offen, beginnt die Übersicht beim nächsten offenen Tag. */
function start1(){if(H.some(function(h){return at(h,T)}))return T;var n='';H.forEach(function(h){var x=next(h,T);if(x&&(!n||x[0]<n))n=x[0]});return n||T}
function uebersicht(){if(!$('#hzo'))return;var hh=location.hash.slice(1);S.d=/^\d{4}-\d\d-\d\d$/.test(hh)&&hh>=T&&hh<=$('#dp').max?hh:start1();liste.k=0;liste();
  if(uebersicht.k)return;uebersicht.k=1;
  $('#days').onclick=function(e){var b=e.target.closest('button');if(!b)return;S.w=0;S.d=b.dataset.d;liste();mitte();rauf()};
  $('#dp').onchange=function(){if(!this.value)return;S.w=0;S.d=this.value;liste();mitte();rauf()};
  dialog();
  var neu=function(k){var q=$('#quick'),l=q.scrollLeft;liste();q.scrollLeft=l;if(k)rauf()};NAH.start(neu);
  $('#quick').onclick=function(e){var b=e.target.closest('button');if(!b)return;if(b.dataset.nah){NAH.tipp(neu);return}S.w=b.dataset.d==='we'?1:0;if(!S.w)S.d=b.dataset.d;var l=this.scrollLeft;liste();this.scrollLeft=l;rauf()};
  $('#lfo').onclick=function(e){var b=e.target.closest('button');if(b){umschalten(S.o,b.dataset.o);liste()}};
  $('#lfr').onclick=function(){S.w=0;S.d=start1();S.o=[];S.q='';$('#hq').value='';$('#hx').hidden=true;liste();mitte()};
  $('#pills').onclick=function(e){var b=e.target.closest('button');if(!b)return;var w=b.dataset.weg;if(w==='w')S.d=start1();else umschalten(S.o,w.slice(2));liste();rauf()};
  $('#hq').oninput=function(){S.q=this.value;if(S.q)S.o=[];$('#hx').hidden=!S.q;liste();rauf()};
  $('#hx').onclick=function(){S.q='';$('#hq').value='';this.hidden=true;liste();$('#hq').focus()}}

/* Ein Heuriger: Name, Adresse und Telefon kommen fertig vom Server. */
function einer(){var h=X.one,st=$('#hst');if(!h||!st)return;
  var b=at(h,T),n=next(h,T),nb=n&&at(h,n[0]);st.className='hstat'+(b?'':' zu');
  st.innerHTML=b?'<b>Heute ausg’steckt</b><span>'+esc([zeit(b.z,T)||OHNE,bis(b,T)].join(', '))+'</span>':'<b>Heute geschlossen</b><span>'+(n?'Wieder ab '+WL[wd(n[0])]+', '+kd(n[0])+(zeit(nb.z,n[0])?', '+esc(zeit(nb.z,n[0])):''):'Aktuell ist kein weiterer Termin eingetragen.')+'</span>';
  var akt=b||nb||h.b[h.b.length-1],hi=(b||nb||{}).i;if(!akt)return;
  if(hi){$('#hin').textContent=(hi.charAt(0).toUpperCase()+hi.slice(1)).replace(/\.?$/,'.');$('#hin').hidden=false}
  if(!akt.z&&X.wirt)$('#huz').innerHTML='Nicht angegeben, bitte beim Betrieb nachfragen.<br><button type="button" class="lnk" data-heu="zeit">Bist du der Wirt? Uhrzeit eintragen</button>';else $('#huz').textContent=akt.z||'Nicht angegeben, bitte beim Betrieb nachfragen.';
  /* Balken ab dem laufenden Monat bis zum letzten Termin, höchstens zwölf Monate. Vergangenes interessiert niemanden mehr. */
  var los=(b||n?(b?T:n[0]):akt.a).slice(0,7),Y=+los.slice(0,4),M=+los.slice(5)-1,ende=h.r[h.r.length-1][1].slice(0,7),m='';if(los>T.slice(0,7)&&(b||n)){Y=+T.slice(0,4);M=+T.slice(5,7)-1}$('#hja').textContent='Ausg’steckt';
  for(var i=0;i<12;i++){var y0=Y+Math.floor((M+i)/12),mi=(M+i)%12,len=new Date(y0,mi+1,0).getDate(),a=y0+'-'+('0'+(mi+1)).slice(-2)+'-01',e=add(a,len-1);if(i&&a.slice(0,7)>ende)break;
    m+='<div class="mo"><span>'+MO[mi]+'</span><div>'+h.r.filter(function(r){return r[0]<=e&&r[1]>=a}).map(function(r){var x=r[0]<a?0:diff(a,r[0]),y=r[1]>e?len:diff(a,r[1])+1;return'<u class="'+(r[0]<=T&&T<=r[1]?'n':'')+'" style="left:'+(x/len*100).toFixed(2)+'%;width:max(9px,'+((y-x)/len*100-(r[1]>e?0:.5)).toFixed(2)+'%)" title="'+kd(r[0])+' – '+kd(r[1])+'"></u>'}).join('')+'</div></div>'}
  $('#hmo').innerHTML=m;
  $('#hzl').innerHTML=h.b.filter(function(x){return x.b>=(b||n?T:akt.a)}).map(function(x){return'<li><b>'+(x.a===x.b?WD[wd(x.a)]+', '+kd(x.a):kd(x.a)+' – '+kd(x.b))+'</b><span>'+esc([x.w[0]==='-'?x.w.slice(1)+' geschlossen':x.w,x.z||OHNE].filter(function(v,i){return v&&!(i===0&&x.w[0]!=='-'&&/^(Mo|Di|Mi|Do|Fr|Sa|So)/.test(x.z||''))}).join(', '))+'</span></li>'}).join('');
  var nah=weit(H,h.xy||NAH.krems).filter(function(x){return at(x,T)}).sort(function(x,y){return x.km-y.km}).slice(0,4),nr=$('#hnear');nr.hidden=!nah.length;
  $('.hzr',nr).innerHTML=nah.map(function(x){return row(x,T)}).join('')}
karte();uebersicht();einer();
document.querySelectorAll('.kr').forEach(function(v){if(!window.IntersectionObserver)return;v.classList.add('wart');var o=new IntersectionObserver(function(e){if(e[0].isIntersecting){o.disconnect();v.classList.remove('wart');hang(v)}},{threshold:.35});o.observe(v)});
})();
