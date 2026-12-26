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
var OHNE='Uhrzeit beim Betrieb';
function bis(b,d){return b.b===d?(d===T?'nur noch heute':'letzter Tag'):(b.w&&b.w[0]!=='-'?b.w+' ':'')+'bis '+kd(b.b)+(b.w[0]==='-'?', '+b.w.slice(1)+' zu':'')}
function row(h,d){var b=at(h,d),i,s;if(b){i='<i'+(zeit(b.z,d)?'':' class="zu"')+'>'+esc(zeit(b.z,d)||OHNE)+'</i>';s=bis(b,d)}else{var n=next(h,d);i='<i class="zu">'+(d===T?'heute zu':'zu')+'</i>';s=n?'wieder ab '+kd(n[0]):'kein Termin mehr'}
  return'<a class="hz" href="'+esc(h.u)+'"><div><b>'+esc(h.n)+'</b>'+i+'</div><div><span>'+esc(h.o)+'</span><small>'+s+'</small></div></a>'}
/* Startseite: Streifen unter dem Header */
function karte(){var c=$('#hcard'),k=X.card;if(!c||!k)return;var d=k.days[T],t=$('h2',c),p=$('p',c),n=function(x){return x===1?'1 Heuriger offen':x+' Heurige offen'};if(!d)return;
  if(d[0]){t.textContent='Heute ausg’steckt';p.textContent=n(d[0])}
  else if(k.next>T){t.textContent='Bald ausg’steckt';p.textContent=(k.next===add(T,1)?'Ab morgen ':diff(T,k.next)<7?'Ab '+WL[wd(k.next)]+' ':'Ab '+kd(k.next)+' ')+n(k.nextn)}}

/* Übersicht */
var S={d:'',t:'',q:''};
function liste(){
  var q=S.q.trim().toLowerCase(),d=S.d,passt=function(x){return!q||(x.n+' '+x.o+' '+x.g).toLowerCase().indexOf(q)>-1};
  var von=S.d>=T&&diff(T,S.d)<21?T:S.d,h='';if(von!==T)h='<button type="button" data-d="'+T+'" aria-pressed="false"><small>Heute</small>'+D(T).getDate()+'</button>';
  for(var i=0;i<21;i++){var x=add(von,i);h+='<button type="button" data-d="'+x+'" aria-pressed="'+(x===S.d)+'" aria-label="'+WL[wd(x)]+', '+kd(x)+'"><small>'+(x===T?'Heute':WD[wd(x)])+'</small>'+D(x).getDate()+'</button>'}
  $('#days').innerHTML=h;$('#dp').value=S.d;if($('#zul'))$('#zul').href=$('#zul').href.split('#')[0]+'#'+S.d;
  var pool=H.filter(function(x){return at(x,d)&&passt(x)});
  var je={};pool.forEach(function(x){je[x.g]=(je[x.g]||0)+1});
  [].forEach.call($('#ort').options,function(p){if(!p.value)return;var k=p.dataset.k||(p.dataset.k=p.textContent);p.textContent=k+' ('+(je[p.value]||0)+')'});
  var wahl=$('#ort').selectedOptions[0];pille('#wann',d===T?'Heute':d===add(T,1)?'Morgen':WD[wd(d)]+', '+kd(d),d!==T);pille('#ortw',S.t?wahl.dataset.k:'Ort',!!S.t);
  var l=pool.filter(function(x){return!S.t||x.g===S.t});
  $('#hzc').textContent=l.length+' offen';$('#wannOk').textContent=l.length?l.length+(l.length===1?' Heurigen':' Heurige')+' ansehen':'Fertig';
  $('#hzd').textContent=S.d===T?'Heute, '+kd(S.d):WL[wd(S.d)]+', '+kd(S.d);
  var z=q&&!l.length?H.filter(function(x){return passt(x)&&(!S.t||x.g===S.t)}):[],zn=z.length===1&&next(z[0],d);
  $('#hzo').innerHTML=l.length?TAL.map(function(t){var g=l.filter(function(x){return x.t===t});return g.length?'<section class="hzg">'+(S.t?'':'<h3>'+t+'</h3>')+'<div class="hzr">'+g.map(function(x){return row(x,d)}).join('')+'</div></section>':''}).join(''):'<div class="empty"><h3>'+(z.length===1?esc(z[0].n)+' hat zu':q&&!z.length?'Nichts gefunden':'Hier ist alles zu')+'</h3><p>'+(z.length===1?(zn?'Wieder ab '+WL[wd(zn[0])]+', '+kd(zn[0])+'.':'Aktuell ist kein weiterer Termin eingetragen.'):q&&!z.length?'Probier einen Ort oder einen anderen Namen.':'Wähl einen anderen Tag oder einen anderen Ort.')+'</p><div class="row2"><button type="button" class="btn ghost" id="hzr">'+(q?'Suche löschen':'Alle Orte zeigen')+'</button></div></div>';
  var r=$('#hzr');if(r)r.onclick=function(){S.q='';$('#hq').value='';$('#hx').hidden=true;S.t='';$('#ort').value='';liste()};
  if(!liste.k)scrollTo(0,0);liste.k=1}
function pille(k,s,an){var e=$(k);$('span',e).textContent=s;e.classList.toggle('an',an)}
function mitte(){var c=$('.days'),p=$('[aria-pressed=true]',c);if(p)c.scrollLeft=p.offsetLeft-(c.clientWidth-p.offsetWidth)/2}
/* Der Tag liegt in einem eigenen Fenster, die Liste dahinter ändert sich gleich mit */
function dialog(){var c=$('#wann'),w=$('#wannScrim'),zu=function(){w.classList.remove('open');document.documentElement.style.overflow='';c.focus({preventScroll:true})};
  c.onclick=function(){w.classList.add('open');document.documentElement.style.overflow='hidden';mitte();$('#wannOk').focus({focusVisible:false,preventScroll:true})};
  w.onclick=function(e){if(e.target===w||e.target.closest('.x')||e.target.closest('#wannOk'))zu()};
  addEventListener('keydown',function(e){if(!w.classList.contains('open'))return;if(e.key==='Escape')zu();if(e.key==='Tab'){var f=[].filter.call(w.querySelectorAll('button,input'),function(x){return x.offsetWidth}),v=f[0],n=f[f.length-1];if(e.shiftKey&&document.activeElement===v){e.preventDefault();n.focus()}else if(!e.shiftKey&&document.activeElement===n){e.preventDefault();v.focus()}}})}
function rauf(){var e=$('.hzl'),f=$('.hzf');var y=f.parentNode.getBoundingClientRect().top+scrollY;if(scrollY>y)scrollTo({top:y,behavior:'instant'})}
/* Hat heute niemand offen, beginnt die Übersicht beim nächsten offenen Tag. */
function start1(){if(H.some(function(h){return at(h,T)}))return T;var n='';H.forEach(function(h){var x=next(h,T);if(x&&(!n||x[0]<n))n=x[0]});return n||T}
function uebersicht(){if(!$('#hzo'))return;var hh=location.hash.slice(1);S.d=/^\d{4}-\d\d-\d\d$/.test(hh)&&hh>=T&&hh<=$('#dp').max?hh:start1();liste.k=0;liste();
  if(uebersicht.k)return;uebersicht.k=1;
  $('#days').onclick=function(e){var b=e.target.closest('button');if(!b)return;S.d=b.dataset.d;liste();mitte();rauf()};
  $('#dp').onchange=function(){if(!this.value)return;S.d=this.value;liste();mitte();rauf()};
  $('#ort').value='';$('#ort').onchange=function(){S.t=this.value;liste();rauf()};dialog();
  $('#hq').oninput=function(){S.q=this.value;if(S.q&&S.t){S.t='';$('#ort').value=''}$('#hx').hidden=!S.q;liste();rauf()};
  $('#hx').onclick=function(){S.q='';$('#hq').value='';this.hidden=true;liste();$('#hq').focus()}}

/* Ein Heuriger: Name, Adresse und Telefon kommen fertig vom Server. */
function einer(){var h=X.one,st=$('#hst');if(!h||!st)return;
  var b=at(h,T),n=next(h,T),nb=n&&at(h,n[0]);st.className='hstat'+(b?'':' zu');
  st.innerHTML=b?'<b>Heute ausg’steckt</b><span>'+esc([zeit(b.z,T)||OHNE,bis(b,T)].join(', '))+'</span>':'<b>Heute zu</b><span>'+(n?'Wieder ab '+WL[wd(n[0])]+', '+kd(n[0])+(zeit(nb.z,n[0])?', '+esc(zeit(nb.z,n[0])):''):'Aktuell ist kein weiterer Termin eingetragen.')+'</span>';
  var akt=b||nb||h.b[h.b.length-1],hi=(b||nb||{}).i;if(!akt)return;
  if(hi){$('#hin').textContent=(hi.charAt(0).toUpperCase()+hi.slice(1)).replace(/\.?$/,'.');$('#hin').hidden=false}
  if(!akt.z&&X.wirt)$('#huz').innerHTML='Nicht angegeben, bitte beim Betrieb nachfragen.<br><button type="button" class="lnk" data-heu="zeit">Bist du der Wirt? Uhrzeit eintragen</button>';else $('#huz').textContent=akt.z||'Nicht angegeben, bitte beim Betrieb nachfragen.';
  /* Jahr: heuer, oder das nächste, sobald heuer nichts mehr kommt. */
  var Y=+(b||n?(b?T:n[0]):akt.b).slice(0,4),m='';$('#hja').textContent='Ausg’steckt '+Y;
  for(var i=0;i<12;i++){var len=new Date(Y,i+1,0).getDate(),a=Y+'-'+('0'+(i+1)).slice(-2)+'-01',e=add(a,len-1);
    m+='<div class="mo"><span>'+MO[i]+'</span><div>'+h.r.filter(function(r){return r[0]<=e&&r[1]>=a}).map(function(r){var x=r[0]<a?0:diff(a,r[0]),y=r[1]>e?len:diff(a,r[1])+1;return'<u class="'+(r[0]<=T&&T<=r[1]?'n':'')+'" style="left:'+(x/len*100).toFixed(2)+'%;width:max(9px,'+((y-x)/len*100-(r[1]>e?0:.5)).toFixed(2)+'%)" title="'+kd(r[0])+' – '+kd(r[1])+'"></u>'}).join('')+'</div></div>'}
  $('#hmo').innerHTML=m;
  $('#hzl').innerHTML=h.b.filter(function(x){return x.b.slice(0,4)>=Y}).map(function(x){return'<li><b>'+(x.a===x.b?WD[wd(x.a)]+', '+kd(x.a):kd(x.a)+' – '+kd(x.b))+'</b><span>'+esc([x.w[0]==='-'?x.w.slice(1)+' zu':x.w,x.z||OHNE].filter(function(v,i){return v&&!(i===0&&x.w[0]!=='-'&&/^(Mo|Di|Mi|Do|Fr|Sa|So)/.test(x.z||''))}).join(', '))+'</span></li>'}).join('');
  var nah=H.filter(function(x){return at(x,T)}).sort(function(x,y){return(y.o===h.o)-(x.o===h.o)||(y.g===h.g)-(x.g===h.g)}).slice(0,4),nr=$('#hnear');nr.hidden=!nah.length;
  $('.hzr',nr).innerHTML=nah.map(function(x){return row(x,T)}).join('')}
karte();uebersicht();einer();
})();
