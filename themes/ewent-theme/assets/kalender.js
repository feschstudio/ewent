/* Kalender-Knopf: iPhone und iPad öffnen den Eintrag direkt, Android geht zu Google Kalender, am Computer kommt eine kleine Auswahl. */
(function(){
'use strict';
var ua=navigator.userAgent,droid=/Android/i.test(ua),ios=/iPhone|iPad|iPod/i.test(ua)||(/Macintosh/.test(ua)&&navigator.maxTouchPoints>1),box,knopf,oben;
function zu(f){if(!box)return;box.remove();box=null;knopf.setAttribute('aria-expanded','false');if(f)knopf.focus({preventScroll:true})}
function hin(s){var t=document.createElement('div');t.className='toast';t.setAttribute('role','status');t.textContent=s;document.body.appendChild(t);setTimeout(function(){t.remove()},6000)}
function auf(a){zu();knopf=a;box=document.createElement('div');box.className='kalw';box.setAttribute('role','group');box.setAttribute('aria-label','Kalender wählen');
  [['Google Kalender',a.href+'&g=1',1],['Apple oder Outlook',a.href,0]].forEach(function(x){var l=document.createElement('a');l.textContent=x[0];l.href=x[1];l.rel='nofollow noopener';if(x[2])l.target='_blank';l.onclick=function(){setTimeout(function(){zu(1);if(!x[2])hin('Datei geladen. Öffne sie, dann landet der Termin in deinem Kalender.')},50)};box.appendChild(l)});
  document.body.appendChild(box);a.setAttribute('aria-expanded','true');
  var r=a.getBoundingClientRect();oben=r.top;var w=box.offsetWidth,h=box.offsetHeight;box.style.left=Math.max(12,Math.min(innerWidth-w-12,r.left+r.width/2-w/2))+'px';box.style.top=(r.bottom+8+h>innerHeight?r.top-h-8:r.bottom+8)+'px';box.firstChild.focus({preventScroll:true})}
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[data-kal]');
  if(!a){if(box&&!box.contains(e.target))zu();return}
  if(ios||e.metaKey||e.ctrlKey)return;
  e.preventDefault();if(droid){window.open(a.href+'&g=1','_blank','noopener');return}
  if(box&&knopf===a)zu(1);else auf(a)});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&box){e.stopPropagation();zu(1)}},true);
addEventListener('scroll',function(){if(box&&Math.abs(knopf.getBoundingClientRect().top-oben)>30)zu()},true);addEventListener('resize',function(){zu()});
})();
