/* Lokal: Der Wirt kommt über den Link aus der Mail, bestätigt seine Zeiten oder ändert Woche, Feiertage und Urlaub. Sofort online. */
(function(){
'use strict';
var X=window.EWENT_LOKW,B=document.getElementById('wirt');if(!X||!B)return;
var x=X.x,$=function(s){return document.querySelector(s)},WL=['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'],MO=['Jän','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'],edit=0,busy=0,frisch=0;
var T;try{T=new Date().toLocaleDateString('sv-SE',{timeZone:'Europe/Vienna'})}catch(e){}if(!/^\d{4}-\d\d-\d\d$/.test(T))T=new Date().toISOString().slice(0,10);
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function kd(s){var p=s.split('-');return +p[2]+'. '+MO[p[1]-1]+(p[0]!==T.slice(0,4)?' '+p[0]:'')}
function uhr(t){return t.replace(/^0(?=\d)/,'').replace(':00','')}
function zeit(z){return z.length?z.map(function(r){return r[1]?uhr(r[0])+'–'+uhr(r[1]):'ab '+uhr(r[0])}).join(', ')+' Uhr':'geschlossen'}
function say(t){var e=$('#toast');e.textContent=t;e.hidden=false;clearTimeout(say.t);say.t=setTimeout(function(){e.hidden=true},4200)}
function send(o,ok){if(busy)return;busy=1;o.id=x.id;o.t=X.t;
  fetch(((window.EWENT&&window.EWENT.rest)||'/wp-json/ewent/v1/')+'lokal',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(o)}).then(function(r){return r.json().catch(function(){return{}}).then(function(d){if(!r.ok)throw new Error(d.message||'Das hat leider nicht geklappt. Bitte versuch es nochmal.');return d})})
  .then(function(d){busy=0;x=d.x;edit=0;draw();say(ok)}).catch(function(e){busy=0;say(e instanceof TypeError?'Keine Verbindung. Bitte versuch es nochmal.':e.message)})}
var TAGE=[1,2,3,4,5,6,0];
function ti(d,n,v,l){return'<input type="time" class="in" data-t="'+d+'-'+n+'" value="'+(v==='24:00'?'00:00':v||'')+'" aria-label="'+WL[d]+', '+l+'">'}
function woche(){if(!edit)return'<ul class="wt">'+TAGE.map(function(d){return'<li>'+WL[d]+'<span>'+zeit(x.w[d])+'</span></li>'}).join('')+'</ul><button type="button" class="btn ghost" id="we" style="margin-top:16px">Woche ändern</button>';
  return'<p class="hint">Bei „bis“ leer lassen, wenn das Ende offen ist. Die zweite Zeile ist für den Abend, wenn du dazwischen geschlossen hast.</p><form id="wwf">'+TAGE.map(function(d){var z=x.w[d],a=z[0]||[],b=z[1]||[];return'<fieldset class="lwd"><legend>'+WL[d]+'</legend><label class="lwz"><input type="checkbox" data-zu="'+d+'"'+(z.length?'':' checked')+'> geschlossen</label><div class="lwt"'+(z.length?'':' hidden')+'><div>'+ti(d,0,a[0],'offen ab')+'<span>bis</span>'+ti(d,1,a[1],'offen bis')+'</div><div'+(b[0]?'':' hidden')+'>'+ti(d,2,b[0],'wieder ab')+'<span>bis</span>'+ti(d,3,b[1],'wieder bis')+'</div>'+(b[0]?'':'<button type="button" class="lnk" data-plus>+ Zweite Zeit</button>')+'</div></fieldset>'}).join('')+'<div class="nav"><button type="button" class="btn ghost" id="wx">Abbrechen</button><button class="btn">Speichern</button></div></form>'}
function draw(){var neu=x.ok===T;
  var e=Object.keys(x.sp).filter(function(d){return d>=T}).map(function(d){return[d,kd(d),x.sp[d].length?zeit(x.sp[d]):'geschlossen',d]}).concat(x.ur.filter(function(u){return u[1]>=T}).map(function(u){return[u[0],kd(u[0])+' – '+kd(u[1]),u[2]||'Betriebsurlaub',u[0]+'_'+u[1]]})).sort(function(a,b){return a[0]<b[0]?-1:1});
  var j=new Date(T+'T12:00:00');j.setDate(j.getDate()+X.gilt);
  B.innerHTML='<div class="box"><b>'+(neu?'Danke, alles bestätigt.':'Stimmen deine Zeiten noch?')+'</b><p>'+(neu?'Das gilt drei Monate, bis '+kd(j.toISOString().slice(0,10))+'.':x.ok?'Zuletzt bestätigt am '+kd(x.ok)+'. Ein Tipp genügt.':'Schau kurz auf deine Woche. Wenn alles passt, bestätige sie, dann bekommst du in der Liste ein Häkchen.')+'</p>'+(neu?'<a class="btn" href="'+esc(x.u)+'">Mein Lokal ansehen</a>':'<button type="button" class="btn" id="wok">Ja, stimmt alles</button>')+'</div>'+
  '<h2>Deine Woche</h2>'+woche()+
  '<h2>Feiertag oder Urlaub eintragen</h2><p class="hint">Geht sofort online.</p><form class="lkf" id="wf"><label class="w">Was ist an dem Tag?<select id="wa"><option value="zu">Geschlossen</option><option value="offen">Andere Zeiten</option><option value="urlaub">Betriebsurlaub, mehrere Tage</option></select></label><label id="l1" class="w"><span>Tag</span><input type="date" id="wv" min="'+T+'" required></label><label id="l2" hidden>Bis<input type="date" id="wb" min="'+T+'"></label><label class="z" hidden>Offen ab<input type="time" id="z1" value="11:00"></label><label class="z" hidden>Offen bis<input type="time" id="z2" value="18:00"></label><button class="btn w">Eintragen</button></form>'+
  (e.length?'<h2>Schon eingetragen</h2><ul class="zl">'+e.map(function(q){return'<li><div><b>'+esc(q[1])+'</b><span>'+esc(q[2])+'</span></div><button type="button" class="lkd" data-weg="'+esc(q[3])+'" aria-label="'+esc(q[1])+' löschen">Löschen</button></li>'}).join('')+'</ul>':'')+
  '<h2>Telefon und Website</h2><form class="lkf" id="wk" novalidate><label class="w">Telefon<input type="tel" id="k1" maxlength="30" autocomplete="tel" value="'+esc(x.tel)+'"></label><label class="w">Website<input type="text" inputmode="url" id="k2" maxlength="140" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="deinlokal.at" value="'+esc(x.web)+'"></label><button class="btn w">Speichern</button></form>'+
  '<p class="hznote">Name, Adresse, E-Mail oder sonst etwas stimmt nicht? Schreib uns an <a href="mailto:info@ewent.at?subject='+encodeURIComponent('Lokal: '+x.n)+'">info@ewent.at</a>.</p>'}
B.addEventListener('click',function(ev){var b=ev.target.closest('button');if(!b)return;
  if(b.id==='wok'){send({tun:'ok'},'Danke! Deine Zeiten sind bestätigt.');scrollTo(0,0)}
  else if(b.id==='we'){edit=1;draw();$('#wwf input').focus({preventScroll:true})}
  else if(b.id==='wx'){edit=0;draw()}
  else if(b.hasAttribute('data-plus')){b.previousElementSibling.hidden=false;b.previousElementSibling.querySelector('input').focus();b.remove()}
  else if(b.dataset.weg)send({tun:'weg',k:b.dataset.weg},'Gelöscht und schon online.')});
B.addEventListener('change',function(ev){var t=ev.target;
  if(t.dataset.zu)t.closest('fieldset').querySelector('.lwt').hidden=t.checked;
  if(t.id==='wa'){var u=t.value==='urlaub';$('#l2').hidden=!u;$('#wb').required=u;$('#l1').className=u?'':'w';$('#l1 span').textContent=u?'Von':'Tag';document.querySelectorAll('.lkf .z').forEach(function(e){e.hidden=t.value!=='offen'})}});
B.addEventListener('submit',function(ev){ev.preventDefault();
  if(ev.target.id==='wwf'){var w=[[],[],[],[],[],[],[]],bad='';TAGE.forEach(function(d){if($('[data-zu="'+d+'"]').checked)return;var v=[0,1,2,3].map(function(n){return $('[data-t="'+d+'-'+n+'"]').value});
      if(!v[0]){bad=bad||'Bei '+WL[d]+' fehlt die Zeit zum Aufsperren.';return}w[d].push([v[0],v[1]]);if(v[2])w[d].push([v[2],v[3]])});
    if(bad)return say(bad);if(!w.some(function(z){return z.length}))return say('So hättest du nie offen.');return send({tun:'woche',w:w},'Gespeichert und schon online.')}
  if(ev.target.id==='wk')return send({tun:'kontakt',tel:$('#k1').value,web:$('#k2').value},'Gespeichert und schon online.');
  if(ev.target.id==='wf'){var a=$('#wa').value,v=$('#wv').value,b=$('#wb').value;
    if(a==='urlaub'){if(b<v)return say('Das Ende liegt vor dem Anfang.');return send({tun:'urlaub',a:v,b:b},'Eingetragen und schon online.')}
    if(a==='zu')return send({tun:'tag',a:v,zu:1},'Eingetragen und schon online.');
    if(!$('#z1').value)return say('Bitte gib an, ab wann du offen hast.');send({tun:'tag',a:v,z:[[$('#z1').value,$('#z2').value]]},'Eingetragen und schon online.')}});
draw();
})();
