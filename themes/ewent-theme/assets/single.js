(function(){
  var D=window.EWENT_SINGLE;if(!D)return;
  function flash(b,txt){var o=b.textContent;if(b.classList.contains('shareic')){b.classList.add('ok');setTimeout(function(){b.classList.remove('ok')},1400);return}b.textContent=txt;setTimeout(function(){b.textContent=o},1600)}
  document.querySelectorAll('[data-share]').forEach(function(b){b.onclick=function(){
    var url=location.href.split('#')[0];
    if(navigator.share){navigator.share({url:url}).catch(function(){});return}
    try{navigator.clipboard.writeText(D.title+' '+url)}catch(x){}
    flash(b,'Kopiert');
  }});
  /* Android kennt keine Kalenderdatei im Browser, dort geht es direkt zu Google Kalender */
  if(/Android/i.test(navigator.userAgent))document.querySelectorAll('[data-kal]').forEach(function(a){a.href+='&g=1';a.target='_blank'});
})();
