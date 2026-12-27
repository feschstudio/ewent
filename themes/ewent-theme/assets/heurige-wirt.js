/* Heurige: Der Wirt ergänzt Uhrzeit, Ruhetage oder Termine. Eine Frage pro Schritt, am Ende geht alles als Vorschlag an ewent. */
(function(){
'use strict';
var $=function(s,e){return(e||document).querySelector(s)},$$=function(s,e){return[].slice.call((e||document).querySelectorAll(s))};
var MO=['Jän','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'],TG=['Mo','Di','Mi','Do','Fr','Sa','So'];
var C=(window.EWENT&&window.EWENT.config)||{},F,step,open,edit,TS='',busy;
var T;try{T=new Date().toLocaleDateString('sv-SE',{timeZone:'Europe/Vienna'})}catch(e){}if(!/^\d{4}-\d\d-\d\d$/.test(T))T=new Date().toISOString().slice(0,10);
if(!window.EWENT_HEU||!window.EWENT_HEU.one)return;
document.body.insertAdjacentHTML('beforeend','<div class="scrim" id="hfScrim" role="dialog" aria-modal="true" aria-labelledby="hfh"><div class="sheet"><div class="pad" id="hfPad"></div></div></div>'+($('#toast')?'':'<div class="toast" id="toast" role="status" hidden></div>'));
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function kd(s){var p=s.split('-');return +p[2]+'. '+MO[p[1]-1]}
function span(r){return r[0]===r[1]?kd(r[0]):kd(r[0])+' – '+kd(r[1])}
/* Kommende Zeiträume, von heurige.js schon zusammengefasst (Wochen mit fixen Ruhetagen = ein Termin) */
function B(){return(H().b||[]).filter(function(b){return b.b>=T})}
/* Ruhetage, wenn sie bei allen kommenden Terminen gleich sind (kürzere als eine Woche zählen nicht) */
function ruhe0(){var g=null;return B().every(function(b){var on={},k;if((new Date(b.b)-new Date(b.a))/864e5<6)return true;b.r.forEach(function(r){for(var d=new Date(r[0]+'T12:00:00'),e=new Date(r[1]+'T12:00:00');d<=e;d.setDate(d.getDate()+1))on[(d.getDay()+6)%7]=1});k=b.r.length>1?TG.filter(function(_,i){return!on[i]}).join():'';if(g===null)g=k;return g===k})&&g?g.split(','):[]}
function neu(){return{was:[],h:'',m:'00',we:0,wh:'',wm:'00',ruhe:ruhe0(),runs:B().map(function(b){return{o:[b.a,b.b],a:b.a,b:b.b,zu:0}}),text:'',name:'',kon:''}}
function H(){return window.EWENT_HEU.one}
function zt(h,m){return 'ab '+h+(m==='00'?'':':'+m)+' Uhr'}
function uhr(){return F.h?zt(F.h,F.m)+(F.we&&F.wh?', Sa/So/Feiertag '+zt(F.wh,F.wm):''):''}
function ruheT(){return F.ruhe.length?TG.filter(function(t){return F.ruhe.indexOf(t)>-1}).join(', '):''}
function geaendert(){return F.runs.filter(function(r){return r.zu||!r.o||r.o[0]!==r.a||r.o[1]!==r.b})}
function steps(){return['was'].concat(['zeit','ruhe','term','text'].filter(function(k){return F.was.indexOf(k)>-1}),'wer','check')}
function alt(){var z='';B().forEach(function(b){z=z||b.z});return z}
function std(id,h,m,von){var o='<div class="hfg" role="group">';for(var i=von;i<=von+11;i++)o+='<button type="button" class="tz" data-'+id+'h="'+i+'" aria-pressed="'+(String(i)===h)+'">'+i+'</button>';
  return o+'</div><div class="hfg d2" role="group" aria-label="Minuten">'+['00','30'].map(function(x){return'<button type="button" class="tz" data-'+id+'m="'+x+'" aria-pressed="'+(!!h&&x===m)+'"'+(h?'':' disabled')+'>:'+x+'</button>'}).join('')+'</div>'}
var Q={
  was:function(){var a=alt();return['Was möchtest du ändern?','<p class="note">Du kannst mehreres auswählen.</p><div class="opt hfo">'+[['zeit','Uhrzeit',a?'Derzeit: '+a:'Derzeit nicht angegeben'],['ruhe','Ruhetage','Tage, an denen du geschlossen hast'],['term','Termine','Verschieben, streichen, ergänzen'],['text','Etwas anderes','Telefon, Adresse, Hinweis']].map(function(x){return'<button type="button" data-was="'+x[0]+'" aria-pressed="'+(F.was.indexOf(x[0])>-1)+'"><span><b>'+x[1]+'</b><small>'+esc(x[2])+'</small></span></button>'}).join('')+'</div>']},
  zeit:function(){return['Ab wann hast du offen?',std('',F.h,F.m,9)+(F.we?'<p class="hfl">Samstag, Sonntag und Feiertag</p>'+std('w',F.wh,F.wm,9)+'<button type="button" class="qplus" data-we="0"><i aria-hidden="true">×</i>Doch jeden Tag gleich</button>':'<button type="button" class="qplus" data-we="1" style="margin-top:14px"><i aria-hidden="true">+</i>Am Wochenende anders</button>')]},
  ruhe:function(){return['Wann hast du Ruhetag?','<p class="note">Gilt für alle Zeiten, in denen du ausg’steckt hast.</p><div class="hfg d7" role="group">'+TG.map(function(t){return'<button type="button" class="tz" data-r="'+t+'" aria-pressed="'+(F.ruhe.indexOf(t)>-1)+'">'+t+'</button>'}).join('')+'</div><p class="hfsum" aria-live="polite">'+(ruheT()?ruheT()+' geschlossen':ruhe0().length?'Kein Ruhetag':'Tippe auf die Tage, an denen du geschlossen hast.')+'</p>']},
  term:function(){return['Welcher Termin stimmt nicht?',F.runs.map(function(r,i){var c=r.zu||!r.o||r.o[0]!==r.a||r.o[1]!==r.b;
    return'<div class="hft'+(r.zu?' zu':'')+'"><button type="button" data-e="'+i+'" aria-expanded="'+(edit===i)+'"><b>'+(r.a&&r.b?span([r.a,r.b]):'Neuer Termin')+'</b><i>'+(r.zu?'Gestrichen':edit===i?'Fertig':c?'Geändert':'Ändern')+'</i></button>'+(edit===i?'<div class="hfe">'+(r.zu?'':'<div class="field"><label for="hfa">Von</label><input class="in" type="date" id="hfa" value="'+r.a+'"></div><div class="field"><label for="hfz">Bis</label><input class="in" type="date" id="hfz" value="'+r.b+'"></div>')+'<button type="button" class="btn ghost" data-zu="'+i+'">'+(r.zu?'Doch offen':r.o?'Da haben wir geschlossen':'Entfernen')+'</button></div>':'')+'</div>'}).join('')+'<button type="button" class="qplus" data-neu><i aria-hidden="true">+</i>Termin dazu</button>']},
  text:function(){return['Was sollen wir ändern?','<div class="field"><label for="hftx">Deine Nachricht</label><textarea class="in" id="hftx" rows="6" maxlength="1000" placeholder="z. B. Wir haben eine neue Telefonnummer.">'+esc(F.text)+'</textarea></div>']},
  wer:function(){return['Wer bist du?','<div class="field"><label for="hfn">Name</label><input class="in" id="hfn" autocomplete="name" enterkeyhint="next" value="'+esc(F.name)+'"></div><div class="field"><label for="hfk">Telefon oder E-Mail</label><input class="in" id="hfk" enterkeyhint="done" value="'+esc(F.kon)+'"></div><p class="note">Nur für Rückfragen, beides wird nicht veröffentlicht. <a href="'+esc((window.EWENT&&window.EWENT.home)||'/')+'datenschutz/" target="_blank" rel="noopener">Datenschutz</a></p><input class="hfhp" id="hfhp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">']},
  check:function(){return['Passt alles?',diff()+'<div class="hfr"><small>Kontakt, nicht öffentlich</small><b>'+esc(F.name)+'</b><s style="text-decoration:none">'+esc(F.kon)+'</s></div><p class="note" style="margin-top:18px">Wir schauen kurz drüber, dann ist es online.</p>'+(C.ts?'<div id="hfts" style="min-height:65px"></div>':'')]}
};
/* Gleiche Zeilen für den Wirt und für die Freigabe */
function diff(){var o='',l=function(t,n,a){o+='<div class="hfr"><small>'+t+'</small><b>'+n+'</b>'+(a?'<s>'+a+'</s>':'')+'</div>'};
  if(F.was.indexOf('zeit')>-1)l('Uhrzeit',esc(uhr()),esc(alt()));
  if(F.was.indexOf('ruhe')>-1)l('Ruhetage',ruheT()||'kein Ruhetag');
  if(F.was.indexOf('term')>-1)geaendert().forEach(function(r){r.o?l('Termin',r.zu?'gestrichen':span([r.a,r.b]),span(r.o)):l('Neuer Termin',span([r.a,r.b]))});
  if(F.was.indexOf('text')>-1)l('Nachricht',esc(F.text));return o}
function say(t){var e=$('#toast');e.textContent=t;e.hidden=false;clearTimeout(say.t);say.t=setTimeout(function(){e.hidden=true},3200)}
function save(){[['hftx','text'],['hfn','name'],['hfk','kon'],['hfhp','hp']].forEach(function(x){var e=$('#'+x[0]);if(e)F[x[1]]=e.value.trim()});
  if($('#hfa')&&F.runs[edit]){F.runs[edit].a=$('#hfa').value;F.runs[edit].b=$('#hfz').value}}
function ok(){
  if(step==='was'&&!F.was.length)return'Tipp an, was du ändern möchtest.';
  if(step==='zeit'&&(!F.h||(F.we&&!F.wh)))return'Tipp die Stunde an, zu der du aufsperrst.';
  if(step==='ruhe'&&F.ruhe.slice().sort().join()===ruhe0().sort().join())return F.ruhe.length?'Diese Ruhetage sind schon eingetragen.':'Bitte mindestens einen Tag antippen.';
  if(step==='ruhe'&&F.ruhe.length===7)return'So hättest du nie offen.';
  if(step==='term'){if(F.runs.some(function(r){return!r.zu&&(!r.a||!r.b)}))return'Bitte Von und Bis angeben.';if(F.runs.some(function(r){return!r.zu&&r.b<r.a}))return'Bis liegt vor Von.';var o=F.runs.filter(function(r){return!r.zu}).sort(function(x,y){return x.a<y.a?-1:1});if(o.some(function(r,i){return i&&r.a<=o[i-1].b}))return'Zwei Termine überschneiden sich.';if(!geaendert().length)return'Tipp auf den Termin, der nicht stimmt.'}
  if(step==='text'&&!F.text)return'Schreib uns kurz, was nicht stimmt.';
  if(step==='wer'&&(!F.name||!F.kon))return'Name und Kontakt brauchen wir noch.';
  if(step==='wer'&&!/^\S+@\S+\.\S+$/.test(F.kon)&&F.kon.replace(/\D/g,'').length<6)return'Bitte Telefonnummer oder E-Mail prüfen.';
  return''}
function senden(){if(busy)return;if(C.ts&&!TS){say('Bitte kurz die Sicherheitsprüfung abwarten.');return}
  var b=$('#hfw');busy=1;b.disabled=true;b.textContent='Wird gesendet …';
  fetch(((window.EWENT&&window.EWENT.rest)||'/wp-json/ewent/v1/')+'heuriger',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:H().id,was:F.was,h:F.h,m:F.m,we:F.we,wh:F.wh,wm:F.wm,ruhe:F.ruhe,term:F.was.indexOf('term')>-1?geaendert():[],text:F.text,name:F.name,kon:F.kon,website:F.hp||'',cf:TS})})
  .then(function(r){return r.json().catch(function(){return{}}).then(function(j){if(!r.ok)throw new Error(j&&j.message||'Das hat leider nicht geklappt. Bitte versuch es nochmal.')})})
  .then(function(){busy=0;window.ewentTrack&&ewentTrack('heuriger_update');go('done')})
  .catch(function(e){busy=0;b.disabled=false;b.textContent='Absenden';say(e instanceof TypeError?'Keine Verbindung. Bitte versuch es nochmal.':e.message);if(C.ts&&window.turnstile){TS='';try{window.turnstile.reset('#hfts')}catch(x){}}})}
function pruef(){TS='';var g=function(){try{window.turnstile.render('#hfts',{sitekey:C.ts,callback:function(t){TS=t},'expired-callback':function(){TS=''}})}catch(x){}};if(window.turnstile)return g();var s=document.createElement('script');s.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';s.async=true;s.onload=g;document.head.appendChild(s)}
function go(k){$('#toast').hidden=true;step=k;edit=-1;draw();$('#hfScrim .sheet').scrollTop=0}
function weiter(){save();var e=ok();if(e){say(e);return}if(step==='check'){senden();return}var s=steps();go(s[s.indexOf(step)+1])}
function draw(fk){var p=$('#hfPad');
  if(step==='done'){p.innerHTML='<div class="sheet-top"><span class="label">Eingegangen</span><button class="x" id="hfx" aria-label="Schließen">×</button></div><div class="done"><div class="ok">✓</div><h2>Danke, wir haben’s.</h2><p class="note">Wir schauen kurz drüber und stellen es online. Wenn etwas unklar ist, melden wir uns.</p></div><div class="nav"><button class="btn" id="hfw">Fertig</button></div>';$('#hfx').onclick=$('#hfw').onclick=zu;return}
  var s=steps(),n=s.indexOf(step),q=Q[step](),tot=Math.max(s.length,4);
  p.innerHTML='<div class="sheet-top"><div class="qbar" role="progressbar" aria-label="Fortschritt" aria-valuemin="1" aria-valuemax="'+tot+'" aria-valuenow="'+(n+1)+'"><i style="width:'+Math.round((n+1)/tot*100)+'%"></i></div><button class="x" id="hfx" aria-label="Schließen">×</button></div><h2 id="hfh">'+q[0]+'</h2><div>'+q[1]+'</div><div class="nav">'+(n?'<button type="button" class="btn ghost" id="hfb">Zurück</button>':'')+'<button type="button" class="btn" id="hfw">'+(step==='check'?'Absenden':'Weiter')+'</button></div>';
  $('#hfx').onclick=function(){save();zu()};$('#hfw').onclick=weiter;if(n)$('#hfb').onclick=function(){save();go(s[n-1])};if(step==='check'&&C.ts)pruef();
  if(fk){var f=$(fk,p);if(f)f.focus({preventScroll:true})}}
document.addEventListener('click',function(ev){var b=ev.target.closest('button,[data-heu]');
  if(ev.target.id==='hfScrim'){save();zu();return}if(!b)return;
  if(b.hasAttribute('data-heu')){ev.preventDefault();auf(b.dataset.heu);return}
  if(!b.closest('#hfPad'))return;var d=b.dataset,i,f='';
  if(d.was){i=F.was.indexOf(d.was);i<0?F.was.push(d.was):F.was.splice(i,1);f='[data-was='+d.was+']'}
  else if(d.h){F.h=d.h;f='[data-h="'+d.h+'"]'}else if(d.m){F.m=d.m;f='[data-m="'+d.m+'"]'}
  else if(d.wh){F.wh=d.wh;f='[data-wh="'+d.wh+'"]'}else if(d.wm){F.wm=d.wm;f='[data-wm="'+d.wm+'"]'}
  else if(d.we){F.we=+d.we;f='[data-we]'}
  else if(d.r){i=F.ruhe.indexOf(d.r);i<0?F.ruhe.push(d.r):F.ruhe.splice(i,1);f='[data-r='+d.r+']'}
  else if(d.e){save();edit=edit===+d.e?-1:+d.e;f='[data-e="'+d.e+'"]'}
  else if(d.zu){var r=F.runs[+d.zu];save();if(r.o){r.zu=r.zu?0:1;edit=-1}else{F.runs.splice(+d.zu,1);edit=-1}f='[data-neu]'}
  else if('neu'in d){save();F.runs.push({o:null,a:'',b:'',zu:0});edit=F.runs.length-1;f='#hfa'}
  else return;draw(f)});
document.addEventListener('keydown',function(e){if(!open)return;if(e.key==='Escape'){save();zu()}else if(e.key==='Enter'&&e.target.matches('#hfPad input')){e.preventDefault();e.target.id==='hfn'?$('#hfk').focus():weiter()}});
var von;
function auf(k){von=document.activeElement;if(!F||step==='done'){F=neu();step='was';edit=-1}if(k&&F.was.indexOf(k)<0)F.was.push(k);if(k&&step==='was')step=k;open=1;draw('#hfx');$('#hfScrim').classList.add('open');document.body.style.overflow='hidden'}
function zu(){open=0;$('#hfScrim').classList.remove('open');document.body.style.overflow='';if(von&&von.focus)von.focus({preventScroll:true})}
})();
