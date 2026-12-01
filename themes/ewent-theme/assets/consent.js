/* ewent. Statistik (Google Analytics 4): lädt erst nach Zustimmung. Ohne Mess-ID passiert nichts. */
(function(){
  var ID=window.EWENT_GA||'';
  window.ewentTrack=function(){};
  if(!/^G-[A-Z0-9]{6,}$/.test(ID))return;
  var KEY='ewent_consent',loaded=false,box=null;
  function get(){try{return localStorage.getItem(KEY)}catch(e){return null}}
  function put(v){try{localStorage.setItem(KEY,v)}catch(e){}}
  function wipe(){
    window['ga-disable-'+ID]=true;
    var host=location.hostname.split('.'),doms=['',location.hostname,'.'+location.hostname,'.'+host.slice(-2).join('.')];
    document.cookie.split(';').forEach(function(c){var n=c.split('=')[0].trim();if(n==='_ga'||n.indexOf('_ga_')===0){doms.forEach(function(d){document.cookie=n+'=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/'+(d?';domain='+d:'')})}});
  }
  function load(){
    window['ga-disable-'+ID]=false;
    if(loaded)return;loaded=true;
    window.dataLayer=window.dataLayer||[];
    window.gtag=function(){window.dataLayer.push(arguments)};
    gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied'});
    gtag('js',new Date());
    gtag('consent','update',{analytics_storage:'granted'});
    gtag('config',ID,{allow_google_signals:false,allow_ad_personalization_signals:false});
    var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(ID);document.head.appendChild(s);
  }
  window.ewentTrack=function(n,p){if(get()==='granted'&&window.gtag)window.gtag('event',n,p||{})};
  function hide(){if(box){box.remove();box=null}}
  function show(){
    if(box)return;
    box=document.createElement('div');box.className='cb';box.setAttribute('role','dialog');box.setAttribute('aria-label','Statistik und Cookies');
    var link=window.EWENT_PRIV?' <a href="'+window.EWENT_PRIV+'">Mehr dazu</a>':'';
    box.innerHTML='<p><b>Darf ewent. anonym mitzählen?</b><br>Mit Google Analytics sehen wir, welche Seiten und Events gefragt sind. Ohne dein Ja wird nichts gemessen und kein Cookie gesetzt.'+link+'</p><div class="cbb"><button type="button" data-c="no">Ablehnen</button><button type="button" class="cby" data-c="yes">Zustimmen</button></div>';
    box.addEventListener('click',function(e){var b=e.target.closest('[data-c]');if(!b)return;if(b.dataset.c==='yes'){put('granted');load()}else{put('denied');if(loaded&&window.gtag)gtag('consent','update',{analytics_storage:'denied'});wipe()}hide()});
    document.body.appendChild(box);
  }
  document.addEventListener('click',function(e){var a=e.target.closest('[data-cookie]');if(a){e.preventDefault();show()}});
  function init(){var v=get();if(v==='granted')load();else if(v!=='denied')show()}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
