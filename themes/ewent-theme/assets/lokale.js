/* Lokale „Wer hat offen?“: Streifen und Auswahl auf der Startseite, Übersicht, Seite eines Lokals, „Danach noch offen“ beim Event.
   Reihenfolge pro Tag wie in includes/lokale.php: Sonderzeit, Urlaub, Feiertag, normale Woche. */
(function(){
'use strict';
var X=window.EWENT_LOK||{},L=X.list||[],$=function(s,e){return(e||document).querySelector(s)},ARTEN=[['Restaurant','Restaurants & Wirtshäuser'],['Café','Cafés & Konditoreien'],['Bar','Bars & Weinbars']];
var WD=['So','Mo','Di','Mi','Do','Fr','Sa'],WL=['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'],MO=['Jän','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'];
var FIX={'01-01':'Neujahr','01-06':'Dreikönig','05-01':'Staatsfeiertag','08-15':'Mariä Himmelfahrt','10-26':'Nationalfeiertag','11-01':'Allerheiligen','12-08':'Mariä Empfängnis','12-25':'Christtag','12-26':'Stefanitag'},BEW={0:'Ostersonntag',1:'Ostermontag',39:'Christi Himmelfahrt',49:'Pfingstsonntag',50:'Pfingstmontag',60:'Fronleichnam'};
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function D(s){var p=s.split('-');return new Date(+p[0],p[1]-1,+p[2],12)}
function iso(d){return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2)}
function add(s,n){var d=D(s);d.setDate(d.getDate()+n);return iso(d)}
function diff(a,b){return Math.round((D(b)-D(a))/864e5)}
function kd(s){var d=D(s);return d.getDate()+'. '+MO[d.getMonth()]}
function wd(s){return D(s).getDay()}
var T,Z;
function uhrzeit(){var n=new Date();try{T=n.toLocaleDateString('sv-SE',{timeZone:'Europe/Vienna'});Z=n.toLocaleTimeString('sv-SE',{timeZone:'Europe/Vienna',hour:'2-digit',minute:'2-digit'})}catch(e){}
  if(!/^\d{4}-\d\d-\d\d$/.test(T))T=iso(n);if(!/^\d\d:\d\d$/.test(Z))Z=('0'+n.getHours()).slice(-2)+':'+('0'+n.getMinutes()).slice(-2)}
uhrzeit();
var OST={};
function feiertag(s){if(FIX[s.slice(5)])return FIX[s.slice(5)];var y=+s.slice(0,4);if(!OST[y]){var a=y%19,b=Math.floor(y/100),c=y%100,h=(19*a+b-Math.floor(b/4)-Math.floor((8*b+13)/25)+15)%30,l=(32+2*(b%4)+2*Math.floor(c/4)-h-c%4)%7,m=Math.floor((a+11*h+22*l)/451),n=h+l-7*m+114;OST[y]=iso(new Date(y,Math.floor(n/31)-1,n%31+1,12))}return BEW[diff(OST[y],s)]||''}
/* 24. und 31. Dezember: kein Feiertag, aber viele sperren früher zu */
function halbtag(s){return{'12-24':'Heiliger Abend','12-31':'Silvester'}[s.slice(5)]||''}
function tag(x,d){if(x.sp[d])return{z:x.sp[d]};
  for(var i=0;i<x.ur.length;i++)if(x.ur[i][0]<=d&&d<=x.ur[i][1])return{z:[],u:x.ur[i]};
  if(halbtag(d))return x.w[wd(d)].length?{z:[],f:1}:{z:[]};
  if(x.f!=='w'&&feiertag(d))return x.f===''?{z:[],f:1}:{z:x.f};
  return{z:x.w[wd(d)]}}
function uhr(t){return t.replace(/^0(?=\d)/,'').replace(':00','')}
function zeit(z){return z.map(function(r){return r[1]?uhr(r[0])+'–'+uhr(r[1]):'ab '+uhr(r[0])}).join(', ')+' Uhr'}
function min(t){return t.split(':')[0]*60+ +t.split(':')[1]}
/* Ende in Minuten ab Mitternacht des Tages. Ende offen: bis Mitternacht, bei spätem Beginn bis 2 Uhr. */
function ende(q){if(!q[1])return min(q[0])>=1200?1560:1440;var b=min(q[1]);return b<=min(q[0])?b+1440:b}
function jetzt(x){var m=min(Z),r=null;
  tag(x,T).z.forEach(function(q){if(m>=min(q[0])&&m<ende(q))r=q});
  if(!r)tag(x,add(T,-1)).z.forEach(function(q){if(m<ende(q)-1440)r=q});return r}
function spaeter(x){return tag(x,T).z.filter(function(q){return min(q[0])>min(Z)})[0]}
function naechst(x,d){for(var i=1;i<370;i++){var e=add(d,i),t=tag(x,e);if(t.z.length)return[e,t.z]}return null}
/* Was in der Zeile steht: normalerweise die Zeiten des Tages, kurz nach Mitternacht die laufende Runde von gestern. */
function zeiten(x,d){var z=tag(x,d).z,j=d===T&&jetzt(x);return j&&z.indexOf(j)<0?[j].concat(z):z}
function neben(x,d){if(d!==T)return'';var s=spaeter(x);return jetzt(x)?'':s?'öffnet um '+uhr(s[0])+' Uhr':'heute schon geschlossen'}
/* Bestätigte Lokale tragen nur ein kleines Häkchen, gereiht wird nach Entfernung */
var NAH=window.EWNAH;
var HERZ='<svg class="hf" viewBox="0 0 20 20" role="img" aria-label="Besucherliebling"><path d="M10 17.500s-7-4.400-7-9.300C3 5.700 4.800 4 6.900 4c1.300 0 2.400.7 3.100 1.700C10.700 4.700 11.800 4 13.100 4 15.200 4 17 5.700 17 8.200c0 4.900-7 9.300-7 9.300z"/></svg>';
L.forEach(function(x){x.z=Math.random()});
function name(x){return'<b>'+esc(x.n)+(x.h?'&nbsp;'+HERZ:'')+'</b>'}
function wo(x){return'<span>'+esc(x.k+' · '+x.o+(NAH.an()?' · '+NAH.text(x.km):''))+'</span>'}
function weit(l,p){l.forEach(function(x){x.km=NAH.km(p,x.xy)});return l}
function row(x,d){var t=tag(x,d),j=d===T&&jetzt(x),z=zeiten(x,d),n=!z.length&&t.f;
  return'<a class="hz" href="'+esc(x.u)+'"><div>'+name(x)+'<i class="'+(n||(d===T&&!j&&!spaeter(x))?'zu':j?'jetzt':'')+'">'+(n?'keine Zeiten':zeit(z))+'</i></div><div>'+wo(x)+'<small>'+(n?'':neben(x,d))+'</small></div></a>'}
/* Vorschaubild ist immer das Linien-Motiv der Art in wechselnden Farben. Das Titelbild vom Lokal kommt erst auf der Unterseite. */
var MOT={'Restaurant':'M-900 150H173C213 150 241 124 241 88H105C105 124 133 150 173 150H1300M151 68C139 56 163 44 151 32M195 68C183 56 207 44 195 32','Café':'M-900 150H168C130 150 114 134 114 108V80H214V108C214 134 198 150 160 150H1300M214 88H226C250 88 250 124 226 124H211M146 62C134 50 158 38 146 26M182 62C170 50 194 38 182 26','Bar':'M-900 150H140C158 150 164 144 164 130V108C140 104 132 84 134 42H212C214 84 206 104 182 108V130C182 144 188 150 206 150H1300M136 70H210'},TON={'Restaurant':'n','Café':'r','Bar':'b'};
function illu(k,c){return'<span class="lkb c-'+c+'"><svg viewBox="85 10 176 165" aria-hidden="true"><path d="'+MOT[k]+'"/></svg></span>'}
function toast(s){var t=$('.toast');if(!t){t=document.createElement('div');t.className='toast';t.setAttribute('role','status');document.body.appendChild(t)}t.textContent=s;t.hidden=false;clearTimeout(toast.t);toast.t=setTimeout(function(){t.hidden=true},4600)}

/* Übersicht */
/* u: gewählte Uhrzeit, leer = jetzt (nur heute) */
var S={d:'',u:'',k:'',q:'',o:[]},ABEND='18:00';
function um(){return S.u||Z}
/* Runde, in der das Lokal an dem Tag um die Uhrzeit offen hat, samt Minuten bis zum Zusperren */
function bei(x,d,t){var m=min(t),r=null;
  tag(x,d).z.forEach(function(q){if(m>=min(q[0])&&m<ende(q))r={q:q,n:ende(q)-m}});
  if(!r)tag(x,add(d,-1)).z.forEach(function(q){if(m<ende(q)-1440)r={q:q,n:ende(q)-1440-m}});return r}
function zeile(x){var o=bei(x,S.d,um()),bald=o.q[1]&&o.n<=60;
  return'<a class="hz" href="'+esc(x.u)+'"><div>'+name(x)+'<i>'+(o.q[1]?'bis '+uhr(o.q[1])+' Uhr':'Ende offen')+'</i></div><div>'+wo(x)+'<small>'+(bald?S.u?'schließt bald':'nur noch '+o.n+' Min':'')+'</small></div></a>'}
function stunden(){var h=S.d===T?'<button type="button" data-u="" aria-pressed="'+!S.u+'">Jetzt</button>':'',a=[],von=S.d===T?Math.floor(min(Z)/60)+1:7;
  for(var i=von;i<24;i++)a.push(('0'+i).slice(-2)+':00');if(S.u&&a.indexOf(S.u)<0)a.push(S.u);a.sort();
  $('#std').innerHTML=h+a.map(function(t){return'<button type="button" data-u="'+t+'" aria-pressed="'+(t===S.u)+'">'+uhr(t)+' Uhr</button>'}).join('');$('#zp').value=um()}
function norm(s){s=String(s).toLowerCase();return s.normalize?s.normalize('NFD').replace(/[\u0300-\u036f’'.]/g,''):s}
function passt(x,alle){if(S.o.length&&alle!==1&&S.o.indexOf(x.c)<0)return false;var n=norm(x.n+' '+x.o+' '+x.k);return norm(S.q).split(/\s+/).every(function(w){return n.indexOf(w)>-1})}
/* 0 = Name beginnt so, 1 = kommt im Namen vor, 2 = nur Ort oder Art */
function treffer(x){var i=norm(x.n).indexOf(norm(S.q.trim()));return i<0?2:i?1:0}
/* Zeile für Geschlossene: wann es wieder aufsperrt */
function zuzeile(x,d,t){var h=tag(x,d),s=h.z.filter(function(q){return min(q[0])>min(t)})[0],e=s?null:naechst(x,d),w=s?'öffnet um '+uhr(s[0])+' Uhr':h.f&&d===T?'heute bitte anrufen':e?'wieder '+(diff(T,e[0])>6?'am '+kd(e[0]):(diff(T,e[0])===1?'morgen':WD[wd(e[0])])+' ab '+uhr(e[1][0][0])+' Uhr'):'';
  return'<a class="hz" href="'+esc(x.u)+'"><div>'+name(x)+'<i class="zu">'+(h.f?'keine Zeiten':h.u&&h.u[2]?esc(h.u[2]):h.u?'Urlaub':'geschlossen')+'</i></div><div>'+wo(x)+'<small>'+w+'</small></div></a>'}
/* Anzeigen: nur wer da offen hat und höchstens 15 km weg ist, höchstens drei, bei mehr täglich im Wechsel */
function anzeige(d,l){var a=l.filter(function(x){return x.p&&x.km<=15});var n=a.length?Math.floor(D(d)/864e5)%a.length:0;return a.slice(n).concat(a.slice(0,n)).slice(0,3)}
function liste(){var d=S.d,t=um(),hb=halbtag(d),f=feiertag(d)||hb;
  weit(L,NAH.ab(S.o.length?L.filter(function(x){return x.c===S.o[0]}):[]));
  $('#lkt').textContent=S.u?'Wer hat da offen?':'Wer hat jetzt offen?';
  var von=d>=T&&diff(T,d)<21?T:d,h='';if(von!==T)h='<button type="button" data-d="'+T+'" aria-pressed="false"><small>Heute</small>'+D(T).getDate()+'</button>';
  for(var i=0;i<21;i++){var y=add(von,i);h+='<button type="button" data-d="'+y+'" aria-pressed="'+(y===d)+'" aria-label="'+WL[wd(y)]+', '+kd(y)+'"><small>'+(y===T?'Heute':WD[wd(y)])+'</small>'+D(y).getDate()+'</button>'}
  $('#days').innerHTML=h;$('#dp').value=d;stunden();if($('#zuh'))$('#zuh').href=$('#zuh').href.split('#')[0]+'#'+d;
  var da=L.filter(function(x){return passt(x)}),art=function(x){return!S.k||x.k===S.k},offen=da.filter(function(x){return bei(x,d,t)}),o=offen.filter(art),ohne=da.filter(function(x){return art(x)&&tag(x,d).f&&!bei(x,d,t)}),a=anzeige(d,o);
  $('#lfk').innerHTML=ARTEN.map(function(q){return'<button type="button" data-k="'+q[0]+'" aria-pressed="'+(S.k===q[0])+'"><svg viewBox="85 10 176 165" aria-hidden="true"><path d="'+MOT[q[0]].replace('M-900 150H','M96 150H').replace('H1300','H250')+'"/></svg><span>'+q[1].split(' & ')[0]+'<small>'+offen.filter(function(x){return x.k===q[0]}).length+'</small></span></button>'}).join('');
  var je={};L.forEach(function(x){if(passt(x,1)&&art(x)&&bei(x,d,t))je[x.c]=(je[x.c]||0)+1});orte(je,GR=GR||gruppen(L,'t','c'),String);
  var sl=schnell(),wn=S.u?(d===T?'Heute':d===add(T,1)?'Morgen':WD[wd(d)]+', '+kd(d))+', '+uhr(t)+' Uhr':'',eig=sl.some(function(q){return q[1]===d&&q[2]===S.u});
  $('#quick').innerHTML=NAH.knopf()+sl.map(function(q){return'<button type="button" class="chip" data-z="'+q[1]+' '+q[2]+'" aria-pressed="'+(q[1]===d&&q[2]===S.u)+'">'+q[0]+'</button>'}).join('');
  pillen((eig?[]:[['w',wn]]).concat(S.k?[['k',ARTEN.filter(function(q){return q[0]===S.k})[0][1].split(' & ')[0]]]:[],S.o.map(function(o){return['o:'+o,o]})));
  $('#lkd').textContent=S.u?(d===T?'Heute':WL[wd(d)]+', '+kd(d))+', '+uhr(t)+' Uhr':'Jetzt gerade';$('#lkc').textContent=o.length+' offen';$('#lfs').textContent=o.length?o.length+(o.length===1?' Lokal':' Lokale')+' anzeigen':'Keine Treffer';
  /* Das Nächste zuerst. Wer in der nächsten halben Stunde zusperrt, steht ganz unten. */
  var nah=NAH.an(),rg=function(x){return(nah?x.km:x.h?x.z:100+x.z)+(bei(x,d,t).n<=30?1e4:0)};
  var r=o.filter(function(x){return a.indexOf(x)<0}).map(function(x,i){return[rg(x),i,x]}).sort(function(p,q){return p[0]-q[0]||p[1]-q[1]}).map(function(p){return p[2]});
  var out='';
  if(a.length){var C=window.EWFARBEN?window.EWFARBEN(a.map(function(y){return y.k}),TON):['b','r','n'];out+='<div class="lkas">'+a.map(function(x,i){var e=bei(x,d,t);return'<a class="lka" href="'+esc(x.u)+'">'+illu(x.k,C[i])+'<span class="lkx"><small class="anz">Anzeige</small>'+name(x)+wo(x)+'<i>'+(e.q[1]?'bis '+uhr(e.q[1])+' Uhr':'Ende offen')+'</i></span><svg class="p" viewBox="0 0 12 20" aria-hidden="true"><path d="M2 2L10 10L2 18"/></svg></a>'}).join('')+'</div>'+(X.kauf?'<p class="auchhier"><a href="'+esc(X.kauf)+'">Auch hier stehen?</a></p>':'')}
  if(r.length)out+='<div class="hzr lkl">'+r.map(zeile).join('')+'</div>';
  /* Suche: auch wer gerade zu hat, darunter und mit der nächsten Öffnung */
  var such=S.q.trim(),zu=such?da.filter(function(x){return art(x)&&o.indexOf(x)<0}).sort(function(p,q){return treffer(p)-treffer(q)||p.km-q.km}):[];
  if(zu.length)out+='<section class="hzg"><h3>'+(S.u?'Da geschlossen':'Gerade geschlossen')+'</h3><div class="hzr">'+zu.map(function(x){return zuzeile(x,d,t)}).join('')+'</div></section>';
  if(!o.length&&!zu.length){var nx='';
    if(!such)for(i=min(t)-min(t)%60+60;i<min(t)+1440&&!nx;i+=60){var nd=i<1440?d:add(d,1),nt=('0'+Math.floor(i%1440/60)).slice(-2)+':00';if(L.some(function(x){return passt(x)&&art(x)&&bei(x,nd,nt)}))nx='<button type="button" class="btn" data-hin="'+nd+' '+nt+'">'+(nd===T?'Heute':nd===add(T,1)?'Morgen':WL[wd(nd)])+' um '+uhr(nt)+' Uhr ansehen</button>'}
    out='<div class="empty"><h3>'+(such?'Nichts gefunden':'Da ist alles geschlossen')+'</h3><p>'+(such?'Probier einen anderen Namen oder Ort.':'Wähl eine andere Uhrzeit oder einen anderen Tag.')+'</p><div class="row2">'+(nx||'<button type="button" class="btn ghost" id="lkr">Alle zeigen</button>')+'</div></div>'}
  if(ohne.length&&!such)out+='<details class="all lko"><summary>'+ohne.length+' Lokale, deren '+(hb?'Zeiten für '+(hb==='Silvester'?hb:'den Heiligen Abend'):'Feiertagszeiten')+' wir nicht kennen</summary><p>'+(hb?'Viele schließen an dem Tag früher.':f+' ist ein Feiertag.')+' Ruf dort am besten kurz an.</p><div class="hzr">'+ohne.map(function(x){return'<a class="hz" href="'+esc(x.u)+'"><div><b>'+esc(x.n)+'</b></div><div><span>'+esc(x.k+' · '+x.o)+'</span></div></a>'}).join('')+'</div></details>';
  if(r.some(function(x){return x.h}))out+='<p class="lkleg">'+HERZ.replace(' role="img" aria-label="Besucherliebling"',' aria-hidden="true"')+' Besucherlieblinge</p>';
  $('#lko').innerHTML=out;var b=$('#lkr');if(b)b.onclick=function(){S.k='';S.q='';S.o=[];$('#hq').value='';$('#hx').hidden=true;liste()};
  b=$('[data-hin]');if(b)b.onclick=function(){var q=this.dataset.hin.split(' ');S.d=q[0];S.u=q[1];liste();mitte()};
  if(!liste.k){mitte();scrollTo(0,0)}liste.k=1}
/* Filterfenster wie auf der Startseite: Auswahl wirkt sofort auf die Liste dahinter */
function dialog(){var c=$('#fopen'),w=$('#lfScrim'),zu=function(){w.classList.remove('open');document.documentElement.style.overflow='';c.focus({preventScroll:true})};
  c.onclick=function(){w.classList.add('open');document.documentElement.style.overflow='hidden';$('.sheet',w).scrollTop=0;mitte();$('.x',w).focus({focusVisible:false,preventScroll:true})};
  w.onclick=function(e){if(e.target===w||e.target.closest('.x')||e.target.closest('#lfs')){zu();rauf()}};
  addEventListener('keydown',function(e){if(!w.classList.contains('open'))return;if(e.key==='Escape')zu();if(e.key==='Tab'){var f=[].filter.call(w.querySelectorAll('button,input'),function(x){return x.offsetWidth&&!x.disabled}),v=f[0],n=f[f.length-1];if(e.shiftKey&&document.activeElement===v){e.preventDefault();n.focus()}else if(!e.shiftKey&&document.activeElement===n){e.preventDefault();v.focus()}}})}
/* Orte mit offenen Betrieben, nach Gegend. Gewählte bleiben stehen, auch wenn dort gerade alles zu hat. */
function orte(je,gr,kurz){$('#lfo').innerHTML=Object.keys(gr).sort(function(a,b){var G=['Krems & Mautern','Wachau','Kremstal','Kamptal','Traisental'],x=G.indexOf(a),y=G.indexOf(b);return(x<0?9:x)-(y<0?9:y)}).map(function(g){var l=gr[g].filter(function(o){return je[o]||S.o.indexOf(o)>-1});return l.length?'<h4>'+esc(g)+'</h4><div class="wrapchips">'+l.map(function(o){return'<button type="button" class="chip" data-o="'+esc(o)+'" aria-pressed="'+(S.o.indexOf(o)>-1)+'">'+esc(kurz(o))+'<small>'+(je[o]||0)+'</small></button>'}).join('')+'</div>':''}).join('')||'<p>Zu dieser Zeit hat nirgends etwas offen.</p>'}
function pillen(p){$('#pills').innerHTML=p.map(function(x){return'<button type="button" class="pill" data-weg="'+esc(x[0])+'" aria-label="'+esc(x[1])+' entfernen">'+esc(x[1])+'<b aria-hidden="true">×</b></button>'}).join('');$('#pills').hidden=!p.length;$('#fcount').textContent=p.length||'';$('#lfr').disabled=!p.length&&!S.q&&S.d===T&&!S.u}
function gruppen(l,g,o){var r={};l.forEach(function(x){var k=x[g]||'Weitere Orte';r[k]=r[k]||[];if(r[k].indexOf(x[o])<0)r[k].push(x[o])});Object.keys(r).forEach(function(k){r[k].sort(function(a,b){return a.localeCompare(b,'de')})});return r}
function umschalten(a,v){var i=a.indexOf(v);i<0?a.push(v):a.splice(i,1)}
var GR;
/* Schnelle Auswahl. Was heute schon vorbei ist, fällt weg. */
function schnell(){var m=add(T,1);return[['Jetzt',T,'']].concat(min(Z)<1110?[['Heute Abend',T,'19:00']]:[],[['Morgen Mittag',m,'12:00'],['Morgen Abend',m,'19:00']])}
/* Gewählten Tag und gewählte Uhrzeit in den sichtbaren Bereich holen */
function mitte(n){(n?[n]:['.lfs .days','.lfs .std']).forEach(function(k){var c=$(k),p=$('[aria-pressed=true]',c);if(p)c.scrollLeft=p.offsetLeft-(c.clientWidth-p.offsetWidth)/2})}
function rauf(){var y=$('.hzf').parentNode.getBoundingClientRect().top+scrollY;if(scrollY>y)scrollTo({top:y,behavior:'instant'})}
/* Anderer Tag: die Uhrzeit bleibt. Statt „Jetzt“ gilt dort der Abend. */
function tagw(d){S.d=d;if(d===T){if(S.u&&S.u<=Z)S.u=''}else if(!S.u)S.u=ABEND}
function uebersicht(){if(!$('#lko'))return;var h=location.hash.slice(1);S.d=/^\d{4}-\d\d-\d\d$/.test(h)&&h>=T&&h<=$('#dp').max?h:T;S.u=S.d===T?'':ABEND;liste();
  $('#days').onclick=function(e){var b=e.target.closest('button');if(!b)return;tagw(b.dataset.d);liste();mitte('.std');rauf()};
  $('#dp').onchange=function(){if(this.value){tagw(this.value);liste();mitte();rauf()}};
  $('#std').onclick=function(e){var b=e.target.closest('button');if(!b)return;S.u=b.dataset.u;liste();rauf()};
  $('#zp').onchange=function(){if(!this.value)return;S.u=S.d===T&&this.value<=Z?'':this.value;liste();mitte();rauf()};
  dialog();
  var neu=function(k){var q=$('#quick'),l=q.scrollLeft;liste();q.scrollLeft=l;if(k)rauf()};NAH.start(neu);
  $('#quick').onclick=function(e){var b=e.target.closest('button');if(!b)return;if(b.dataset.nah){NAH.tipp(neu);return}var q=b.dataset.z.split(' ');S.d=q[0];S.u=q[1]||'';var l=this.scrollLeft;liste();this.scrollLeft=l;rauf()};
  $('#lfk').onclick=function(e){var b=e.target.closest('button');if(b){S.k=S.k===b.dataset.k?'':b.dataset.k;liste()}};
  $('#lfo').onclick=function(e){var b=e.target.closest('button');if(b){umschalten(S.o,b.dataset.o);liste()}};
  $('#lfr').onclick=function(){S.d=T;S.u='';S.k='';S.o=[];S.q='';$('#hq').value='';$('#hx').hidden=true;liste();mitte()};
  $('#pills').onclick=function(e){var b=e.target.closest('button');if(!b)return;var w=b.dataset.weg;if(w==='w'){S.d=T;S.u=''}else if(w==='k')S.k='';else umschalten(S.o,w.slice(2));liste();rauf()};
  $('#hq').oninput=function(){S.q=this.value;if(S.q){S.o=[];S.k=''}$('#hx').hidden=!S.q;liste();rauf()};
  $('#hx').onclick=function(){S.q='';$('#hq').value='';this.hidden=true;liste();$('#hq').focus()}}

/* Ein Lokal: Zeiten kommen fertig vom Server, hier nur der Status von jetzt */
function eins(){var x=X.one,st=$('#lkst');if(!x||!st)return;var t=tag(x,T),j=jetzt(x),s=spaeter(x),b,p,n;
  if(j){b='Jetzt offen';p=j[1]?'Bis '+uhr(j[1])+' Uhr':'Seit '+uhr(j[0])+' Uhr, Ende offen'}
  else if(s){b='Heute ab '+uhr(s[0])+' Uhr';p=s[1]?'Offen '+zeit([s]):'Ende offen'}
  else if(t.f){b=(feiertag(T)||halbtag(T))+', keine Zeiten';p='Für heute liegen uns keine Zeiten vor. Bitte beim Lokal nachfragen.'}
  else{n=naechst(x,T);b=t.u?t.u[2]||'Betriebsurlaub':t.z.length?'Heute schon geschlossen':'Heute geschlossen';p=n?(diff(T,n[0])===1?'Wieder morgen':'Wieder am '+WL[wd(n[0])]+', '+kd(n[0]))+', '+zeit(n[1]):''}
  st.className='hstat'+(j||s?'':' zu');st.innerHTML='<b>'+esc(b)+'</b><span>'+esc(p)+'</span>';
  var h=$('.wt [data-w="'+wd(T)+'"]');if(h)h.className='h';
  var l=$('#lklink');if(l&&!l.k){l.k=1;l.onclick=function(){l.disabled=true;l.textContent='Wird geschickt …';
    fetch(((window.EWENT&&window.EWENT.rest)||'/wp-json/ewent/v1/')+'lokal-link',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:x.id})}).then(function(r){return r.json().catch(function(){return{}}).then(function(d){if(!r.ok)throw new Error(d.message||'Das hat leider nicht geklappt. Bitte versuch es nochmal.')})})
    .then(function(){l.outerHTML='<p role="status" style="margin:0"><b>Der Link ist unterwegs.</b> Schau in dein Postfach, auch in den Spam-Ordner.</p>'})
    .catch(function(e){l.disabled=false;l.textContent='Link schicken';toast(e instanceof TypeError?'Keine Verbindung. Bitte versuch es nochmal.':e.message)})}}}

/* Startseite: Zahlen im Streifen, Heurige für heute, Lokale für diese Viertelstunde */
function zahlen(){var c=$('#hcard'),k=X.card&&X.card[T];if(!c||!k)return;var h=k[0],l=k[1][Math.floor(min(Z)/15)],w=$('#wahlScrim');
  $('p',c).textContent=[h?h+(h===1?' Heuriger':' Heurige'):'',l?l+(l===1?' Lokal':' Lokale'):''].filter(Boolean).join(', ')||'Gerade alles geschlossen';
  if(w){$('#wzh').textContent=h?h+' heute ausg’steckt':'Heute keiner ausg’steckt';$('#wzl').textContent=l?l+' jetzt offen':'Gerade alle geschlossen'}}
/* Antippen fragt, was man sehen möchte */
function auswahl(){var c=$('#hcard'),w=$('#wahlScrim');if(!c||!w)return;
  var zu=function(){w.classList.remove('open');document.documentElement.style.overflow='';c.focus({preventScroll:true})};
  c.setAttribute('role','button');c.setAttribute('aria-haspopup','dialog');
  c.addEventListener('click',function(e){if(e.metaKey||e.ctrlKey)return;e.preventDefault();w.classList.add('open');document.documentElement.style.overflow='hidden';$('.wahl a',w).focus({focusVisible:false,preventScroll:true})});
  c.addEventListener('keydown',function(e){if(e.key===' '){e.preventDefault();c.click()}});
  w.addEventListener('click',function(e){if(e.target===w||e.target.closest('.x'))zu()});
  addEventListener('pageshow',function(){if(w.classList.contains('open'))zu()});
  addEventListener('keydown',function(e){if(!w.classList.contains('open'))return;if(e.key==='Escape')zu();if(e.key==='Tab'){var f=w.querySelectorAll('button,a'),v=f[0],n=f[f.length-1];if(e.shiftKey&&document.activeElement===v){e.preventDefault();n.focus()}else if(!e.shiftKey&&document.activeElement===n){e.preventDefault();v.focus()}}})}

/* Event-Seite: wer hat danach noch mindestens eine Stunde offen, vom Ort des Events aus das Nächste zuerst. */
function danach(){var e=$('#lkdanach'),a=X.after;if(!e||!a)return;var m=a.m;weit(a.l,a.xy||NAH.krems);
  var l=a.l.filter(function(x){return tag(x,a.d).z.some(function(r){return ende(r)>=m+60&&min(r[0])<=m+30})});
  l=l.filter(function(x){return x.km<=15});
  l=l.map(function(x,i){return[x.km,i,x]}).sort(function(p,q){return p[0]-q[0]||p[1]-q[1]}).slice(0,4).map(function(p){return p[2]});
  e.hidden=!l.length;$('.hzr',e).innerHTML=l.map(function(x){return row(x,a.d)}).join('')}
/* Schüssel: Linie zeichnet sich einmal */
function schale(){var v=$('.schale');if(!v||!v.animate||matchMedia('(prefers-reduced-motion:reduce)').matches)return;var p=$('path',v),d=$('.dampf',v),n=p.getTotalLength(),off=4000;p.style.strokeDasharray=n;p.animate([{strokeDashoffset:n-off*.955},{strokeDashoffset:0}],{duration:1700,easing:'cubic-bezier(.45,0,.25,1)'}).onfinish=function(){p.style.strokeDasharray=''};d.animate([{opacity:0,transform:'translateY(10px)'},{opacity:1,transform:'none'}],{duration:700,delay:1100,fill:'backwards',easing:'ease-out'})}
uebersicht();eins();zahlen();auswahl();danach();schale();
/* Wer die Seite später wieder öffnet, sieht den aktuellen Stand */
document.addEventListener('visibilitychange',function(){if(document.hidden)return;var a=T,b=Z;uhrzeit();if(a===T&&b===Z)return;if($('#lko')){if(S.d===a||S.d<T)tagw(T);liste()}eins();zahlen()});
})();
