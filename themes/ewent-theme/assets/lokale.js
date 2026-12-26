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
function neben(x,d){if(d!==T)return'';var s=spaeter(x);return jetzt(x)?'':s?'öffnet um '+uhr(s[0])+' Uhr':'für heute schon zu'}
function row(x,d){var t=tag(x,d),j=d===T&&jetzt(x),z=zeiten(x,d),n=!z.length&&t.f;
  return'<a class="hz" href="'+esc(x.u)+'"><div><b>'+esc(x.n)+'</b><i class="'+(n||(d===T&&!j&&!spaeter(x))?'zu':j?'jetzt':'')+'">'+(n?'keine Zeiten':zeit(z))+'</i></div><div><span>'+esc(x.k+' · '+x.o)+'</span><small>'+(n?'':neben(x,d))+'</small></div></a>'}
/* Vorschaubild ist immer das Linien-Motiv der Art in wechselnden Farben. Das Titelbild vom Lokal kommt erst auf der Unterseite. */
var MOT={'Restaurant':'M-900 150H173C213 150 241 124 241 88H105C105 124 133 150 173 150H1300M151 68C139 56 163 44 151 32M195 68C183 56 207 44 195 32','Café':'M-900 150H168C130 150 114 134 114 108V80H214V108C214 134 198 150 160 150H1300M214 88H226C250 88 250 124 226 124H211M146 62C134 50 158 38 146 26M182 62C170 50 194 38 182 26','Bar':'M-900 150H140C158 150 164 144 164 130V108C140 104 132 84 134 42H212C214 84 206 104 182 108V130C182 144 188 150 206 150H1300M136 70H210'},TON={'Restaurant':'n','Café':'r','Bar':'b'};
function illu(k,c){return'<span class="lkb c-'+c+'"><svg viewBox="85 10 176 165" aria-hidden="true"><path d="'+MOT[k]+'"/></svg></span>'}
function toast(s){var t=$('.toast');if(!t){t=document.createElement('div');t.className='toast';t.setAttribute('role','status');document.body.appendChild(t)}t.textContent=s;t.hidden=false;clearTimeout(toast.t);toast.t=setTimeout(function(){t.hidden=true},4600)}

/* Übersicht */
var S={d:'',k:'',q:'',j:false};
function norm(s){s=String(s).toLowerCase();return s.normalize?s.normalize('NFD').replace(/[\u0300-\u036f’'.]/g,''):s}
function passt(x){var q=norm(S.q.trim());return!q||norm(x.n+' '+x.o+' '+x.k).indexOf(q)>-1}
function auf(x,d){return zeiten(x,d).length>0}
/* Anzeigen: nur wer an dem Tag offen hat, höchstens drei, bei mehr täglich im Wechsel */
function anzeige(d,l){var a=l.filter(function(x){return x.p});var n=a.length?Math.floor(D(d)/864e5)%a.length:0;return a.slice(n).concat(a.slice(0,n)).slice(0,3)}
function liste(){var d=S.d,hb=halbtag(d),f=feiertag(d)||hb;
  $('#lkt').textContent='Wer hat '+(d===T?'heute':d===add(T,1)?'morgen':'am '+WL[wd(d)])+' offen?';
  var von=d>=T&&diff(T,d)<21?T:d,h='';if(von!==T)h='<button type="button" data-d="'+T+'" aria-pressed="false"><small>Heute</small>'+D(T).getDate()+'</button>';
  for(var i=0;i<21;i++){var y=add(von,i);h+='<button type="button" data-d="'+y+'" aria-pressed="'+(y===d)+'" aria-label="'+WL[wd(y)]+', '+kd(y)+'"><small>'+(y===T?'Heute':WD[wd(y)])+'</small>'+D(y).getDate()+'</button>'}
  $('#days').innerHTML=h;$('#dp').value=d;if($('#zuh'))$('#zuh').href=$('#zuh').href.split('#')[0]+'#'+d;
  var da=L.filter(passt),offen=da.filter(function(x){return auf(x,d)}),pool=da.filter(function(x){return auf(x,d)||tag(x,d).f}),nj=d===T?offen.filter(jetzt).length:0;
  $('#art').innerHTML=(d===T?'<button type="button" class="chip" data-j="1" aria-pressed="'+S.j+'">Jetzt offen<small>'+nj+'</small></button>':'')+[['','Alle']].concat(ARTEN).map(function(a){return'<button type="button" class="chip" data-k="'+a[0]+'" aria-pressed="'+(S.k===a[0])+'">'+esc(a[1])+'<small>'+offen.filter(function(x){return!a[0]||x.k===a[0]}).length+'</small></button>'}).join('');
  var l=pool.filter(function(x){return(!S.k||x.k===S.k)&&(!S.j||d!==T||jetzt(x))}),o=l.filter(function(x){return auf(x,d)}),a=anzeige(d,o);
  $('#lkd').textContent=(d===T?'Heute, ':WL[wd(d)]+', ')+kd(d);$('#lkc').textContent=o.length+' offen';
  /* Bestätigte zuerst, darin jetzt offen vor später offen. Was heute schon zu hat, ganz unten. */
  var rg=function(x){var z=d!==T||jetzt(x)?0:spaeter(x)?1:9;return z+(2-x.g)*2};
  var r=o.filter(function(x){return a.indexOf(x)<0}).map(function(x,i){return[rg(x),i,x]}).sort(function(p,q){return p[0]-q[0]||p[1]-q[1]}).map(function(p){return p[2]}),ohne=l.filter(function(x){return!auf(x,d)});
  var out=f?'<p class="hinw"><b>'+(hb?(hb==='Silvester'?'Zu Silvester':'Am Heiligen Abend')+' sperren viele früher zu.':f+' ist ein Feiertag.')+'</b> Fix offen haben nur Lokale, von denen wir die Zeiten für diesen Tag kennen.</p>':'';
  if(a.length){var C=window.EWFARBEN?window.EWFARBEN(a.map(function(y){return y.k}),TON):['b','r','n'];out+='<div class="lkas">'+a.map(function(x,i){return'<a class="lka" href="'+esc(x.u)+'">'+illu(x.k,C[i])+'<span class="lkx"><small class="anz">Anzeige</small><b>'+esc(x.n)+'</b><span>'+esc(x.k+' · '+x.o)+'</span><i'+(d===T&&!jetzt(x)&&!spaeter(x)?' class="zu">für heute schon zu':'>'+zeit(zeiten(x,d)))+'</i></span><svg class="p" viewBox="0 0 12 20" aria-hidden="true"><path d="M2 2L10 10L2 18"/></svg></a>'}).join('')+'</div>'}
  if(r.length)out+='<div class="hzr lkl">'+r.map(function(x){return row(x,d)}).join('')+'</div>';
  if(ohne.length)out+='<section class="lks"><h3>'+(hb?'Zeiten nicht bekannt':'Keine Feiertagszeiten')+'</h3><p>Für '+(hb&&hb!=='Silvester'?'den Heiligen Abend':f)+' liegen uns keine Zeiten vor. Bitte beim Lokal nachfragen.</p><div class="hzr">'+ohne.map(function(x){return row(x,d)}).join('')+'</div></section>';
  if(!l.length){var zu=S.q.trim()?da.filter(function(x){return!S.k||x.k===S.k}):[],e=zu.length===1&&naechst(zu[0],d);
    out='<div class="empty"><h3>'+(zu.length===1?esc(zu[0].n)+' hat '+(S.j&&auf(zu[0],d)?'gerade ':'')+'zu':zu.length?'Hier ist alles zu':'Nichts gefunden')+'</h3><p>'+(zu.length===1?(e?'Wieder offen am '+WL[wd(e[0])]+', '+kd(e[0])+', '+zeit(e[1])+'. ':'')+'<a href="'+esc(zu[0].u)+'">Zum Lokal</a>':'Probier einen anderen Tag, eine andere Art oder einen anderen Namen.')+'</p><div class="row2"><button type="button" class="btn ghost" id="lkr">Alle zeigen</button></div></div>'}
  $('#lko').innerHTML=out;var b=$('#lkr');if(b)b.onclick=function(){S.k='';S.j=false;S.q='';$('#hq').value='';$('#hx').hidden=true;liste()};
  var p=$('#days [aria-pressed=true]');if(p&&!liste.k){p.scrollIntoView({block:'nearest',inline:'center'});scrollTo(0,0)}liste.k=1}
function rauf(){var y=$('.hzf').parentNode.getBoundingClientRect().top+scrollY;if(scrollY>y)scrollTo({top:y,behavior:'instant'})}
function uebersicht(){if(!$('#lko'))return;var h=location.hash.slice(1);S.d=/^\d{4}-\d\d-\d\d$/.test(h)&&h>=T&&h<=$('#dp').max?h:T;liste();
  $('#days').onclick=function(e){var b=e.target.closest('button');if(!b)return;S.d=b.dataset.d;liste();rauf()};
  $('#dp').onchange=function(){if(this.value){S.d=this.value;liste();$('.days').scrollLeft=0;rauf()}};
  $('#art').onclick=function(e){var b=e.target.closest('button');if(!b)return;var s=this.scrollLeft;if(b.dataset.j)S.j=!S.j;else S.k=b.dataset.k;liste();this.scrollLeft=s;rauf()};
  $('#hq').oninput=function(){S.q=this.value;$('#hx').hidden=!S.q;liste();rauf()};
  $('#hx').onclick=function(){S.q='';$('#hq').value='';this.hidden=true;liste();$('#hq').focus()}}

/* Ein Lokal: Zeiten kommen fertig vom Server, hier nur der Status von jetzt */
function eins(){var x=X.one,st=$('#lkst');if(!x||!st)return;var t=tag(x,T),j=jetzt(x),s=spaeter(x),b,p,n;
  if(j){b='Jetzt offen';p=j[1]?'Bis '+uhr(j[1])+' Uhr':'Seit '+uhr(j[0])+' Uhr, Ende offen'}
  else if(s){b='Heute ab '+uhr(s[0])+' Uhr';p=s[1]?'Offen '+zeit([s]):'Ende offen'}
  else if(t.f){b=(feiertag(T)||halbtag(T))+', keine Zeiten';p='Für heute liegen uns keine Zeiten vor. Bitte beim Lokal nachfragen.'}
  else{n=naechst(x,T);b=t.u?t.u[2]||'Betriebsurlaub':t.z.length?'Für heute schon zu':'Heute zu';p=n?(diff(T,n[0])===1?'Wieder morgen':'Wieder am '+WL[wd(n[0])]+', '+kd(n[0]))+', '+zeit(n[1]):''}
  st.className='hstat'+(j||s?'':' zu');st.innerHTML='<b>'+esc(b)+'</b><span>'+esc(p)+'</span>';
  var h=$('.wt [data-w="'+wd(T)+'"]');if(h)h.className='h';
  var l=$('#lklink');if(l&&!l.k){l.k=1;l.onclick=function(){l.disabled=true;l.textContent='Wird geschickt …';
    fetch(((window.EWENT&&window.EWENT.rest)||'/wp-json/ewent/v1/')+'lokal-link',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:x.id})}).then(function(r){return r.json().catch(function(){return{}}).then(function(d){if(!r.ok)throw new Error(d.message||'Das hat leider nicht geklappt. Bitte versuch es nochmal.')})})
    .then(function(){l.outerHTML='<p role="status" style="margin:0"><b>Der Link ist unterwegs.</b> Schau in dein Postfach, auch in den Spam-Ordner.</p>'})
    .catch(function(e){l.disabled=false;l.textContent='Link schicken';toast(e instanceof TypeError?'Keine Verbindung. Bitte versuch es nochmal.':e.message)})}}}

/* Startseite: der Streifen zählt Heurige und Lokale. Gibt es beides, fragt ein Fenster, was man sehen möchte. */
function streifen(){var c=$('#hcard'),k=X.card;if(!c||!k)return;var n=k[T]||[0,0],h=n[0],l=n[1],w=$('#wahlScrim');
  $('p',c).textContent=[h?h+(h===1?' Heuriger':' Heurige'):'',l?l+(l===1?' Lokal':' Lokale'):''].filter(Boolean).join(' und ')||'Heurige und Lokale in der Region';
  if(!w)return;$('#wzh').textContent=h?h+' heute ausg’steckt':'Heute keiner ausg’steckt';$('#wzl').textContent=l?l+' heute offen':'Heute keines offen';
  var zu=function(){w.classList.remove('open');document.documentElement.style.overflow='';c.focus({preventScroll:true})};
  c.setAttribute('role','button');c.setAttribute('aria-haspopup','dialog');
  c.addEventListener('click',function(e){if(e.metaKey||e.ctrlKey)return;e.preventDefault();w.classList.add('open');document.documentElement.style.overflow='hidden';$('.wahl a',w).focus({focusVisible:false,preventScroll:true})});
  c.addEventListener('keydown',function(e){if(e.key===' '){e.preventDefault();c.click()}});
  w.addEventListener('click',function(e){if(e.target===w||e.target.closest('.x'))zu()});
  addEventListener('pageshow',function(){if(w.classList.contains('open'))zu()});
  addEventListener('keydown',function(e){if(!w.classList.contains('open'))return;if(e.key==='Escape')zu();if(e.key==='Tab'){var f=w.querySelectorAll('button,a'),v=f[0],n=f[f.length-1];if(e.shiftKey&&document.activeElement===v){e.preventDefault();n.focus()}else if(!e.shiftKey&&document.activeElement===n){e.preventDefault();v.focus()}}})}

/* Event-Seite: wer hat danach noch mindestens eine Stunde offen. Gleicher Ort zuerst, täglich in anderer Reihenfolge. */
function danach(){var e=$('#lkdanach'),a=X.after;if(!e||!a)return;var m=a.m,o=Math.floor(D(a.d)/864e5);
  var l=a.l.filter(function(x){return tag(x,a.d).z.some(function(r){return ende(r)>=m+60&&min(r[0])<=m+30})});
  if(l.length){o%=l.length;l=l.slice(o).concat(l.slice(0,o))}
  l=l.map(function(x,i){return[(x.o===a.o?0:10)-x.g,i,x]}).sort(function(p,q){return p[0]-q[0]||p[1]-q[1]}).slice(0,4).map(function(p){return p[2]});
  e.hidden=!l.length;$('.hzr',e).innerHTML=l.map(function(x){return row(x,a.d)}).join('')}
/* Schüssel: Linie zeichnet sich einmal */
function schale(){var v=$('.schale');if(!v||!v.animate||matchMedia('(prefers-reduced-motion:reduce)').matches)return;var p=$('path',v),d=$('.dampf',v),n=p.getTotalLength(),off=900;p.style.strokeDasharray=n;p.animate([{strokeDashoffset:n-off*.75},{strokeDashoffset:0}],{duration:1700,easing:'cubic-bezier(.45,0,.25,1)'}).onfinish=function(){p.style.strokeDasharray=''};d.animate([{opacity:0,transform:'translateY(10px)'},{opacity:1,transform:'none'}],{duration:700,delay:1100,fill:'backwards',easing:'ease-out'})}
uebersicht();eins();streifen();danach();schale();
/* Wer die Seite später wieder öffnet, sieht den aktuellen Stand */
document.addEventListener('visibilitychange',function(){if(document.hidden)return;var a=T,b=Z;uhrzeit();if(a===T&&b===Z)return;if($('#lko')){if(S.d===a||S.d<T)S.d=T;liste()}eins()});
})();
