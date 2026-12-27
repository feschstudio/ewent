/* Reihung nach Entfernung. Der Browser fragt beim Öffnen der Seite um Erlaubnis. Der Standort bleibt im Browser und wird nirgends gespeichert oder verschickt. */
(function(){
'use strict';
var KREMS=[48.4102,15.6005],GRENZE=40,FLAG='ewent_nah',pos=null,laed=false,
/* Donau von Ybbs bis Tulln, vereinfacht aus OpenStreetMap, und die Brücken: Melk, Mautern, Krems, Traismauer, Tulln */
F=[[48.18,15.08],[48.232,15.325],[48.255,15.37],[48.297,15.402],[48.3285,15.4089],[48.3353,15.4073],[48.3472,15.4076],[48.3518,15.4083],[48.3568,15.4112],[48.3655,15.4259],[48.3712,15.4439],[48.3744,15.4507],[48.3983,15.4781],[48.4071,15.4914],[48.4092,15.4978],[48.409,15.5041],[48.4043,15.5125],[48.3946,15.5166],[48.3864,15.5227],[48.384,15.5317],[48.3858,15.5458],[48.3968,15.5724],[48.4007,15.5859],[48.4026,15.605],[48.4034,15.6271],[48.4023,15.6348],[48.3978,15.6478],[48.3868,15.6591],[48.3814,15.6689],[48.3813,15.676],[48.3828,15.6847],[48.3882,15.697],[48.3883,15.711],[48.3846,15.7211],[48.372,15.7436],[48.3715,15.749],[48.3731,15.7641],[48.3814,15.792],[48.3815,15.7999],[48.3794,15.8124],[48.3812,15.8331],[48.3797,15.8505],[48.3786,15.8547],[48.335,16.05]],
B=[[48.2335,15.318],[48.3978,15.575],[48.4015,15.6248],[48.3822,15.718],[48.335,16.07]];
function luft(a,b){var y=(a[0]-b[0])*111.2,x=(a[1]-b[1])*111.32*Math.cos(48.4*Math.PI/180);return Math.sqrt(x*x+y*y)}
/* Nordufer? Punkt im Vieleck aus Fluss und zwei Ecken weit im Norden */
function nord(p){var P=F.concat([[49.5,F[F.length-1][1]],[49.5,F[0][1]]]),r=false;for(var i=0,j=P.length-1;i<P.length;j=i++){var a=P[i],b=P[j];if((a[1]>p[1])!==(b[1]>p[1])&&p[0]<(b[0]-a[0])*(p[1]-a[1])/(b[1]-a[1])+a[0])r=!r}return r}
function km(a,b){if(!a||!b)return 999;if(nord(a)===nord(b))return luft(a,b);return Math.min.apply(null,B.map(function(c){return luft(a,c)+luft(c,b)}))}
function text(n){return n>=100?'':n<10?(Math.max(.1,Math.round(n*10)/10)).toFixed(1).replace('.',',')+' km':Math.round(n)+' km'}
/* gemerkt wird nur ein oder aus, nie die Position */
function merk(v){try{localStorage.setItem(FLAG,v?'1':'0')}catch(e){}}
function sag(s){var t=document.querySelector('.toast');if(!t){t=document.createElement('div');t.className='toast';t.setAttribute('role','status');document.body.appendChild(t)}t.textContent=s;t.hidden=false;clearTimeout(sag.t);sag.t=setTimeout(function(){t.hidden=true},5200)}
function hol(fertig,leise){laed=true;fertig();
  navigator.geolocation.getCurrentPosition(function(g){laed=false;var p=[g.coords.latitude,g.coords.longitude];
    if(luft(p,KREMS)>GRENZE){if(!leise)sag('Du bist gerade weiter weg. Wir reihen ab Krems Zentrum.')}else{pos=p;merk(1);if(!leise)sag('Gereiht ab deinem Standort.')}fertig(1)},
  function(e){laed=false;if(e.code===1)merk(0);if(!leise)sag(e.code===1?'Standort nicht erlaubt. Wir reihen ab Krems Zentrum.':'Standort nicht gefunden. Wir reihen ab Krems Zentrum.');fertig()},{enableHighAccuracy:false,timeout:9000,maximumAge:300000})}
window.EWNAH={
  krems:KREMS,km:km,text:text,an:function(){return!!pos},
  /* Ausgangspunkt: Standort, sonst Mitte der übergebenen Betriebe, sonst Krems */
  ab:function(l){if(pos)return pos;l=(l||[]).filter(function(x){return x.xy});if(!l.length)return KREMS;return[0,1].map(function(i){return l.reduce(function(s,x){return s+x.xy[i]},0)/l.length})},
  knopf:function(){return navigator.geolocation?'<button type="button" class="chip nah" data-nah="1" title="In meiner Nähe" aria-label="In meiner Nähe" aria-pressed="'+!!pos+'"'+(laed?' aria-busy="true"':'')+'><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.500 3.500L3.500 10.600L10.900 13.100L13.400 20.500Z"/></svg></button>':''},
  tipp:function(fertig){if(laed)return;if(pos){pos=null;merk(0);sag('Standort aus.');fertig(1)}else hol(fertig)},
  /* Beim Öffnen gleich einschalten. Nicht, wenn abgelehnt oder ausgeschaltet. Der Cookie-Hinweis kommt zuerst, damit nie zwei Fragen gleichzeitig dastehen. */
  start:function(fertig){var f;try{f=localStorage.getItem(FLAG)}catch(e){}if(f==='0'||!navigator.geolocation)return;
    var los=function(){if(pos||laed)return;if(document.querySelector('.cb')){setTimeout(los,400);return}hol(fertig,1)},P=navigator.permissions;
    var q=P&&P.query?P.query({name:'geolocation'}).then(function(s){return s.state},function(){return''}):Promise.resolve('');
    q.then(function(s){if(s!=='denied')setTimeout(los,150)})}
};
})();
