/* Lokal bearbeiten: Der Wirt kommt über den Link aus der Mail oder aus dem Konto. Alles ist direkt änderbar, ein Knopf speichert und bestätigt alles. */
(function(){
'use strict';
var X=window.EWENT_LOKW,B=document.getElementById('wirt');if(!X||!B)return;
var x=X.x,$=function(s,e){return(e||B).querySelector(s)},$$=function(s,e){return[].slice.call((e||B).querySelectorAll(s))},WL=['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'],WD=['So','Mo','Di','Mi','Do','Fr','Sa'],MO=['Jän','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'],TAGE=[1,2,3,4,5,6,0],busy=0,start='',fertig=0;
var T;try{T=new Date().toLocaleDateString('sv-SE',{timeZone:'Europe/Vienna'})}catch(e){}if(!/^\d{4}-\d\d-\d\d$/.test(T))T=new Date().toISOString().slice(0,10);
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function kd(s){var p=s.split('-');return +p[2]+'. '+MO[p[1]-1]+(p[0]!==T.slice(0,4)?' '+p[0]:'')}
function say(t){var e=document.getElementById('toast');e.textContent=t;e.hidden=false;clearTimeout(say.t);say.t=setTimeout(function(){e.hidden=true},4200)}
/* Uhrzeiten in Viertelstunden, der Tag beginnt um 6 Uhr. „bis“ kann offen bleiben. */
var ZT=[];(function(){for(var i=24;i<120;i++){var h=Math.floor(i/4)%24;ZT.push(('0'+h).slice(-2)+':'+('0'+i%4*15).slice(-2))}})();
function wahl(v,bis,l){var o=ZT.map(function(t){return bis&&t==='00:00'?'24:00':t});if(v&&o.indexOf(v)<0){o.push(v);o.sort(function(a,b){return(a<'06:00'?1:0)-(b<'06:00'?1:0)||(a<b?-1:1)})}
  return'<select aria-label="'+l+'">'+(bis?'<option value="">offen</option>':'')+o.map(function(t){return'<option value="'+t+'"'+(t===v?' selected':'')+'>'+(t==='24:00'?'0:00':t.replace(/^0/,''))+'</option>'}).join('')+'</select>'}
function paar(r,n,l){return'<div class="zp">'+wahl(r[0],0,l+', offen ab')+'<span>–</span>'+wahl(r[1],1,l+', offen bis')+(n?'<button type="button" class="wx" data-minus aria-label="'+l+', zweite Zeit entfernen">×</button>':'<button type="button" class="wx" data-plus aria-label="'+l+', zweite Zeit dazu">+</button>')+'</div>'}
function paare(z,l){return'<div class="zps" data-l="'+l+'">'+(z.length?z:[['11:00','22:00']]).slice(0,2).map(function(r,i){return paar(r,i,l)}).join('')+'</div>'}
function plus(e){var b=$('[data-plus]',e);if(b)b.style.visibility=$$('.zp',e).length>1?'hidden':''}
function lies(e){return $$('.zp',e).map(function(p){var s=$$('select',p);return[s[0].value,s[1].value]})}
function dat(v,l,c){return'<label>'+l+'<input type="date" class="in '+c+'" value="'+(v||'')+'"'+(c==='ua'&&v&&v<T?'':' min="'+T+'"')+' max="'+(+T.slice(0,4)+2)+'-12-31"></label>'}
function urlaub(u){return'<div class="wu" data-ur="'+esc(u[2]||'')+'"><div><span>'+esc(u[2]||'Urlaub')+'</span><button type="button" class="wx" data-weg aria-label="Urlaub entfernen">×</button></div><div class="wu2">'+dat(u[0],'Von','ua')+dat(u[1],'Bis','ub')+'</div></div>'}
function einzeln(d,z){return'<div class="wu" data-sp><div><span>Einzelner Tag</span><button type="button" class="wx" data-weg aria-label="Tag entfernen">×</button></div><div class="wu2">'+dat(d,'Tag','ud')+'<label>Was ist da?<select class="in us"><option value="">Geschlossen</option><option value="z"'+(z.length?' selected':'')+'>Andere Zeiten</option></select></label></div><div'+(z.length?'':' hidden')+'>'+paare(z,'Einzelner Tag')+'</div></div>'}
function orte(){var da=0,h=Object.keys(x.orte).map(function(g){return'<optgroup label="'+esc(g)+'">'+x.orte[g].map(function(o){if(o===x.o)da=1;return'<option'+(o===x.o?' selected':'')+'>'+esc(o)+'</option>'}).join('')+'</optgroup>'}).join('');return(da?'':'<option selected>'+esc(x.o)+'</option>')+h}
/* Titelbild, Speisekarte, Reservieren: Felder mit Paket, sonst ein kleiner Hinweis */
var bild='';
function bv(){var s=bild==='weg'?'':bild||x.bild;return(s?'<img src="'+esc(s)+'" alt="Titelbild" style="display:block;width:100%;aspect-ratio:3/2;object-fit:cover;border-radius:var(--r-sm)">':'')+'<div class="wn"><button type="button" class="btn ghost" data-bild>'+(s?'Anderes Bild':'Titelbild wählen')+'</button>'+(s?'<button type="button" class="btn ghost" data-bildweg>Entfernen</button>':'')+'</div>'}
function mehr(){var b=x.bis||[],top=b[1]>=T,l=x.kauf?'<br><a href="'+esc(x.kauf)+'">':'';
  if(!x.q)return l?'<h2>Mehr zeigen</h2><div class="wkarte"><p class="wname">Titelbild, Speisekarte und Reservieren-Button auf deiner Seite.'+l+'Pakete ansehen</a></p></div>':'';
  return'<h2>Titelbild und Reservierung</h2><div class="wkarte"><p class="wname">'+(top?'Top bis '+kd(b[1]):'Plus bis '+kd(b[0]))+(l?l+(top?'Verlängern':'Verlängern oder Top buchen')+'</a>':'')+'</p><div id="wbild" style="margin-top:18px">'+bv()+'</div><input type="file" id="wbf" accept="image/jpeg,image/png,image/webp" hidden><p class="hznote">Bitte nur Bilder, an denen du die Rechte hast.</p>'+
  '<label class="wl">Link zur Speisekarte<input type="text" inputmode="url" class="in" id="m1" maxlength="300" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="deinlokal.at/speisekarte" value="'+esc(x.menu)+'"></label><label class="wl">Reservieren: Link oder E-Mail<input type="text" class="in" id="m2" maxlength="300" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="deinlokal.at/reservieren" value="'+esc(x.book)+'"></label></div>'}
function lade(f){if(!f)return;if(!/^image\/(jpeg|png|webp)$/.test(f.type)){say('Bitte JPG, PNG oder WebP wählen.');return}var im=new Image(),u=URL.createObjectURL(f);im.onload=function(){var k=Math.min(1,1600/Math.max(im.width,im.height)),c=document.createElement('canvas');c.width=Math.round(im.width*k);c.height=Math.round(im.height*k);var g=c.getContext('2d');g.fillStyle='#fff';g.fillRect(0,0,c.width,c.height);g.drawImage(im,0,0,c.width,c.height);bild=c.toDataURL('image/jpeg',.85);URL.revokeObjectURL(u);$('#wbild').innerHTML=bv();knopf()};im.onerror=function(){say('Das Bild konnte nicht gelesen werden.')};im.src=u}
function draw(){bild='';var f=Array.isArray(x.f)?x.f:null,neu=x.ok===T;
  var e=x.ur.filter(function(u){return u[1]>=T}).map(function(u){return[u[0],urlaub(u)]}).concat(Object.keys(x.sp).filter(function(d){return d>=T}).map(function(d){return[d,einzeln(d,x.sp[d])]})).sort(function(a,b){return a[0]<b[0]?-1:1});
  B.innerHTML='<form novalidate><div class="box"><b>'+(fertig?'Danke, ist online.':'Stimmt alles noch?')+'</b><p>'+(fertig?'<a href="'+esc(x.u)+'">Mein Lokal ansehen</a>':'Ändere, was nicht passt, und speichere einmal.'+(x.ok&&!neu?' Zuletzt bestätigt am '+kd(x.ok)+'.':''))+'</p></div>'+
  '<h2>Öffnungszeiten</h2><div class="wkarte">'+TAGE.map(function(d){var z=x.w[d];return'<div class="wz" data-d="'+d+'"><label class="sw"><input type="checkbox" role="switch" aria-label="'+WL[d]+' offen"'+(z.length?' checked':'')+'><i></i></label><b aria-hidden="true">'+WD[d]+'</b><span class="aus"'+(z.length?' hidden':'')+'>geschlossen</span><div'+(z.length?'':' hidden')+'>'+paare(z,WL[d])+'</div></div>'}).join('')+
  '<div class="wz" id="wft"><label class="wf"><b>Feiertage</b><select class="in" id="f0"><option value="">Bitte nachfragen</option><option value="w"'+(x.f==='w'?' selected':'')+'>Wie gewohnt</option><option value="zu"'+(f&&!f.length?' selected':'')+'>Geschlossen</option><option value="z"'+(f&&f.length?' selected':'')+'>Eigene Zeiten</option></select></label><div class="wf"'+(f&&f.length?'':' hidden')+'>'+paare(f||[],'Feiertage')+'</div></div></div>'+
  '<h2>Urlaub und einzelne Tage</h2><div class="wkarte"><div id="wul">'+e.map(function(q){return q[1]}).join('')+'</div><div class="wn"><button type="button" class="btn ghost" data-neu="ur">+ Urlaub</button><button type="button" class="btn ghost" data-neu="sp">+ Einzelner Tag</button></div></div>'+
  '<h2>Angaben</h2><div class="wkarte"><p class="wname">Name<b>'+esc(x.n)+'</b><a href="mailto:info@ewent.at?subject='+encodeURIComponent('Neuer Name: '+x.n)+'&body='+encodeURIComponent('Hallo ewent.,\n\nunser Lokal „'+x.n+'“ soll künftig so heißen:\n\n')+'">Änderung per Mail anfragen</a></p>'+
  '<label class="wl">Art<select class="in" id="a1">'+['Restaurant','Café','Bar'].map(function(k){return'<option'+(k===x.k?' selected':'')+'>'+k+'</option>'}).join('')+'</select></label><label class="wl">Straße und Nummer<input type="text" class="in" id="a2" maxlength="100" value="'+esc(x.adr)+'"></label><label class="wl">Ort<select class="in" id="a3">'+orte()+'</select></label>'+
  '<label class="wl">E-Mail (nicht öffentlich)<input type="email" class="in" id="a4" maxlength="120" autocapitalize="none" autocomplete="email" value="'+esc(x.mail)+'"></label>'+(x.neu?'<p class="wneu">Wartet auf Bestätigung: '+esc(x.neu)+'. Der Link ist in der Mail dorthin.</p>':'')+'<label class="wl">Telefon<input type="tel" class="in" id="k1" maxlength="30" autocomplete="tel" value="'+esc(x.tel)+'"></label><label class="wl">Website<input type="text" inputmode="url" class="in" id="k2" maxlength="140" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="deinlokal.at" value="'+esc(x.web)+'"></label><label class="wl">Hinweis unter den Zeiten<textarea class="in" id="h1" rows="2" maxlength="160" placeholder="z. B. Küche bis 21 Uhr">'+esc(x.hin)+'</textarea></label></div>'+
  mehr()+
  '<p class="hznote">Frage? <a href="mailto:info@ewent.at?subject='+encodeURIComponent('Lokal: '+x.n)+'">info@ewent.at</a></p><div class="wsp"><button class="btn" id="wsb"></button></div></form>';
  $$('.zps').forEach(plus);start=JSON.stringify(alles());knopf()}
function alles(){var w=[];$$('.wz[data-d]').forEach(function(r){w[+r.dataset.d]=$('.sw input',r).checked?lies(r):[]});var f=$('#f0').value;
  var o={w:w,f:f==='zu'?[]:f==='z'?lies($('#wft')):f,ur:$$('[data-ur]').map(function(u){return[$('.ua',u).value,$('.ub',u).value,u.dataset.ur]}),sp:$$('[data-sp]').map(function(u){return[$('.ud',u).value,$('.us',u).value?lies(u):[]]}),tel:$('#k1').value,web:$('#k2').value,h:$('#h1').value,k:$('#a1').value,adr:$('#a2').value,o:$('#a3').value,mail:$('#a4').value.trim()};if($('#m1')){o.menu=$('#m1').value.trim();o.book=$('#m2').value.trim();o.bild=bild}return o}
function anders(){return JSON.stringify(alles())!==start}
function knopf(){var b=$('#wsb'),a=anders(),ok=x.ok===T&&!a;b.disabled=ok||!!busy;b.textContent=busy?'Speichert …':a?'Speichern':ok?'Alles gespeichert':'Stimmt alles so'}
function fehler(e,t){$$('.fehl').forEach(function(q){q.classList.remove('fehl')});if(e){e.classList.add('fehl');e.scrollIntoView({block:'center',behavior:'smooth'})}say(t);return true}
/* Zeiten prüfen: nicht gleich, zweite Zeit nach der ersten */
function schief(e){return $$('.zps',e).some(function(z){if(z.closest('[hidden]'))return false;var r=lies(z),l=z.dataset.l,p=$$('.zp',z);
  for(var i=0;i<r.length;i++)if(r[i][0]===r[i][1]||(r[i][0]==='00:00'&&r[i][1]==='24:00'))return fehler($$('select',p[i])[1],l+': „ab“ und „bis“ sind gleich.');
  if(r[1]){var s=r.slice().sort(function(a,b){return a[0]<b[0]?-1:1});if(!s[0][1]||s[0][1]>s[1][0]||s[0][1]<s[0][0])return fehler($$('select',p[1])[0],l+': Die zwei Zeiten überschneiden sich.')}})}
function pruef(o){if(schief(B))return false;if(!o.w.some(function(z){return z.length}))return!fehler(null,'So hättest du nie offen.');
  if(x.adr&&!$('#a2').value.trim())return!fehler($('#a2'),'Bitte gib die Adresse an.');if(o.mail!==x.mail&&!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(o.mail))return!fehler($('#a4'),'Bitte gib eine gültige E-Mail an.');
  var tage={};return!$$('.wu').some(function(u){var a=$('.ua',u),b=$('.ub',u),d=$('.ud',u);if(d){if(!d.value||d.value<T)return fehler(d,'Bitte wähl den Tag aus.');if(tage[d.value])return fehler(d,'Den Tag gibt es zweimal.');tage[d.value]=1;return false}
    if(!a.value)return fehler(a,'Ab wann hast du Urlaub?');if(!b.value||b.value<T)return fehler(b,'Bis wann hast du Urlaub?');if(b.value<a.value)return fehler(b,'Das Ende liegt vor dem Anfang.')})}
B.addEventListener('submit',function(ev){ev.preventDefault();if(busy)return;var o=alles();if(!pruef(o))return;busy=1;knopf();o.id=x.id;o.t=X.t;
  fetch(((window.EWENT&&window.EWENT.rest)||'/wp-json/ewent/v1/')+'lokal',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(o)}).then(function(r){return r.json().catch(function(){return{}}).then(function(d){if(!r.ok)throw new Error(d.message||'Das hat leider nicht geklappt. Bitte versuch es nochmal.');return d})})
  .then(function(d){busy=0;fertig=1;x=d.x;draw();say(x.neu&&o.mail!==x.mail?'Gespeichert. Bitte bestätige noch die Mail an '+x.neu+'.':'Gespeichert und schon online.');scrollTo({top:0,behavior:'smooth'})}).catch(function(e){busy=0;knopf();say(e instanceof TypeError?'Keine Verbindung. Bitte versuch es nochmal.':e.message)})});
B.addEventListener('click',function(ev){var b=ev.target.closest('button');if(!b||b.id==='wsb')return;
  if(b.hasAttribute('data-plus')){var z=b.closest('.zps'),r=lies(z)[0];z.insertAdjacentHTML('beforeend',paar([r[1]&&r[1]<'17:00'?'17:00':'18:00','22:00'],1,z.dataset.l));plus(z)}
  if(b.hasAttribute('data-minus')){var y=b.closest('.zps');b.closest('.zp').remove();plus(y)}
  if(b.hasAttribute('data-bild')){$('#wbf').click();return}
  if(b.hasAttribute('data-bildweg')){bild=x.bild?'weg':'';$('#wbild').innerHTML=bv()}
  if(b.hasAttribute('data-weg'))b.closest('.wu').remove();
  if(b.dataset.neu){$('#wul').insertAdjacentHTML('beforeend',b.dataset.neu==='ur'?urlaub(['','','']):einzeln('',[]));var n=$('#wul').lastElementChild;$$('.zps',n).forEach(plus);$('input',n).focus()}
  knopf()});
B.addEventListener('change',function(ev){if(ev.target.id==='wbf'){lade(ev.target.files[0]);ev.target.value='';return}var t=ev.target,r=t.closest('.wz');t.classList.remove('fehl');
  if(t.type==='checkbox'){$('.aus',r).hidden=t.checked;r.lastElementChild.hidden=!t.checked}
  if(t.id==='f0')r.lastElementChild.hidden=t.value!=='z';
  if(t.classList.contains('us'))t.closest('.wu').lastElementChild.hidden=!t.value;
  if(t.classList.contains('ua')){var b=$('.ub',t.closest('.wu'));if(t.value>=T)b.min=t.value;if(!b.value)b.value=t.value}
  knopf()});
B.addEventListener('input',knopf);
addEventListener('beforeunload',function(e){if(anders()&&!busy){e.preventDefault();e.returnValue=''}});
draw();
})();
