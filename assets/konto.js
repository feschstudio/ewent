(function(){
  var f=document.getElementById('kform');if(!f)return;
  f.onsubmit=function(ev){ev.preventDefault();
    var m=document.getElementById('k_mail').value.trim(),o=document.getElementById('k_msg'),b=f.querySelector('button');
    if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(m)){o.style.color='#B3261E';o.textContent='Bitte gib eine gültige E-Mail-Adresse ein.';return}
    b.disabled=true;o.style.color='';
    fetch(EWENT_KONTO.rest+'login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({mail:m})})
      .then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.message||'Das hat leider nicht geklappt.');return j})})
      .then(function(){f.innerHTML='<p class="note"><b>Schau in dein Postfach.</b> Wenn zu dieser Adresse ein Event oder ein Lokal hinterlegt ist, haben wir dir einen Link geschickt. Er gilt 15 Minuten.</p>'})
      .catch(function(e){b.disabled=false;o.style.color='#B3261E';o.textContent=e.message});
  };
})();

/* Meine Events: Termine hinzufügen und entfernen, gewählte Bilder anzeigen */
(function(){
  document.documentElement.classList.add('js');
  document.addEventListener('click',function(e){
    var x=e.target.closest('.kx'),a=e.target.closest('.kadd');
    if(x){var r=x.parentNode,box=r.parentNode;if(box.classList.contains('kds')&&box.children.length<2)r.querySelectorAll('input').forEach(function(i){i.value=''});else r.remove()}
    if(a){var l=a.previousElementSibling,n=l.lastElementChild.cloneNode(true),d=n.querySelector('[type=date]'),v=l.lastElementChild.querySelector('[type=date]').value;
      if(v){var p=v.split('-'),t=new Date(Date.UTC(+p[0],p[1]-1,+p[2]+1));d.value=t.toISOString().slice(0,10)}
      n.querySelector('[type=time]').value=l.lastElementChild.querySelector('[type=time]').value;l.appendChild(n);d.focus()}
  });
  document.addEventListener('change',function(e){
    var i=e.target;if(!i.matches||!i.matches('.kup input'))return;var u=i.closest('.kup'),f=i.files[0],b=u.querySelector('b'),r=u.parentNode.querySelector('.krights');
    if(!b.dataset.t)b.dataset.t=b.textContent;u.classList.toggle('has',!!f);b.textContent=f?f.name:b.dataset.t;
    if(r){r.classList.toggle('show',!!f);r.querySelector('input').required=!!f}
    var s=u.querySelector('small');s.textContent=f&&f.size>8388608?'Zu groß, bitte unter 8 MB':f?'Wird beim Speichern hochgeladen':'JPG, PNG oder WebP, bis 8 MB'});
})();

/* Event ergänzen: Zugang anfragen */
(function(){
  var f=document.getElementById('kclaim');if(!f)return;
  f.onsubmit=function(ev){ev.preventDefault();
    var m=document.getElementById('c_mail').value.trim(),o=document.getElementById('c_msg'),b=f.querySelector('button');
    if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(m)){o.style.color='#B3261E';o.textContent='Bitte gib eine gültige E-Mail-Adresse ein.';return}
    b.disabled=true;o.style.color='';
    fetch(EWENT_KONTO.rest+'claim',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({mail:m,event:+f.dataset.event,website:document.getElementById('c_hp').value})})
      .then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.message||'Das hat leider nicht geklappt.');return j})})
      .then(function(){f.innerHTML='<p class="note" role="status"><b>Danke, ist angekommen.</b> Wir schauen kurz drüber und melden uns per Mail bei dir.</p>'})
      .catch(function(e){b.disabled=false;o.style.color='#B3261E';o.textContent=e.message});
  };
})();
