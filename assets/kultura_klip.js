/* Videoklip kanálu Kultura: cesta od ohně do vesmíru. Kreslí se v prohlížeči (canvas) uvnitř vysílací scény (scene.id "klip"),
   takže okolo je stejný rám jako u zpráv (logo, štítky, ticker, ovládání, okno i celá obrazovka).
   Časová osa podle skladby: oheň -> vzlet -> hvězdná obloha -> Země se zmenšuje -> let mezi hvězdami -> zdroj vesmírného světla.
   Oheň, hvězdy a záře reagují na hlasitost a rytmus (analýza zvuku při přehrávání). Nic se nestahuje kromě skladby. */
(function(){
function rng(s){return function(){s|=0;s=s+0x6D2B79F5|0;var t=Math.imul(s^s>>>15,1|s);t=t+Math.imul(t^t>>>7,61|t)^t;return((t^t>>>14)>>>0)/4294967296;};}
var W=960,H=540,FX=W*0.5,FY=H*0.86,VPX=W*0.5,VPY=H*0.40,TAU=6.283185;
function sm(a,b,t){var u=Math.max(0,Math.min(1,(t-a)/(b-a)));return u*u*(3-2*u);}
function sprites(){var out=[],i;for(i=0;i<20;i++){var u=i/19,c=document.createElement("canvas");c.width=c.height=64;var g=c.getContext("2d"),gr;
  var R=255,G=Math.round(235-u*175),B=Math.max(0,Math.round(160-u*150));
  gr=g.createRadialGradient(32,32,0,32,32,32);gr.addColorStop(0,"rgba("+R+","+G+","+B+","+(1-u*0.55)+")");gr.addColorStop(0.45,"rgba("+R+","+Math.round(G*0.7)+","+Math.round(B*0.4)+","+(0.55*(1-u*0.5))+")");gr.addColorStop(1,"rgba(120,20,0,0)");
  g.fillStyle=gr;g.fillRect(0,0,64,64);out.push(c);}return out;}
/* klíčové body Země: [čas, střed x, y horního okraje, poloměr] */
var PK=[[0,480,466,6000],[60,480,470,2200],[85,480,430,900],[100,480,380,480],[115,480,330,300],[128,480,290,190],[145,300,360,55],[160,190,455,18],[180,150,490,5]];
function planetAt(T){var i=0;while(i<PK.length-2&&T>PK[i+1][0])i++;var a=PK[i],b=PK[i+1],u=Math.max(0,Math.min(1,(T-a[0])/(b[0]-a[0])));u=u*u*(3-2*u);
  var r=Math.exp(Math.log(a[3])+(Math.log(b[3])-Math.log(a[3]))*u),yt=a[2]+(b[2]-a[2])*u;return {x:a[1]+(b[1]-a[1])*u,y:yt+r,r:r,top:yt};}
function scene(cv,o){
  var g=cv.getContext("2d"),GC=document.createElement("canvas");GC.width=W;GC.height=H;var gg=GC.getContext("2d"),SP=sprites(),R=rng(2024),i;
  var stars=[],trees=[],cities=[],neb=[],sf=[];
  for(i=0;i<230;i++)stars.push({x:R()*W,y:R()*H,r:0.4+R()*1.3,p:R()*TAU,s:0.5+R()*2,d:0.2+R()*0.8});
  var tx=-20;while(tx<W+40){trees.push({x:tx,h:60+R()*110,w:26+R()*30,far:R()<0.45});tx+=14+R()*26;}
  for(i=0;i<620;i++){var uu=(R()-0.5)*0.95,vv=-1+R()*0.07;cities.push({u:uu,v:vv*Math.sqrt(Math.max(0,1-uu*uu))*0.99,a:0.35+R()*0.6});}
  for(i=0;i<14;i++){var ca=R()*3.2-0.6,cr=R()*0.8,cu=Math.cos(ca)*cr,cv2=Math.sin(ca)*cr*0.9;for(var q=0;q<34;q++){var ux=cu+(R()-0.5)*0.12,vy=cv2+(R()-0.5)*0.12;if(ux*ux+vy*vy<0.96&&ux>-0.35)cities.push({u:ux,v:vy,a:0.3+R()*0.6});}}
  var NH=[265,300,215,190,330,245,280,200,320];for(i=0;i<9;i++)neb.push({a:R()*TAU,d:0.25+R()*0.7,r:90+R()*190,h:NH[i],al:0.07+R()*0.09});
  for(i=0;i<520;i++)sf.push({x:(R()-0.5)*2,y:(R()-0.5)*2,z:0.05+R()*0.95});
  var parts=[],sparks=[],audio=new Audio(),ctx=null,an=null,td=null,fd=null,GN=null,alive=true,paused=false,clock=0,last=performance.now(),playing=false;
  var forceT=null,en=0,enMax=0.05,bass=0,bavg=0,lastBeat=0,pulse=0,T=0;
  audio.src=o.src;audio.preload="auto";audio.crossOrigin="anonymous";
  try{var AC=window.AudioContext||window.webkitAudioContext;ctx=new AC();var s0=ctx.createMediaElementSource(audio);an=ctx.createAnalyser();an.fftSize=1024;an.smoothingTimeConstant=0.6;s0.connect(an);GN=ctx.createGain();GN.gain.value=(o.sound&&o.sound())?1:0;an.connect(GN);GN.connect(ctx.destination);fd=new Uint8Array(an.frequencyBinCount);td=new Uint8Array(an.fftSize);}catch(e){an=null;}
  var pp=audio.play();if(pp&&pp.then)pp.then(function(){playing=true;},function(){playing=false;});
  function analyse(){var e=0,b=0,k;
    if(an&&playing&&!audio.paused){an.getByteTimeDomainData(td);var s=0;for(k=0;k<td.length;k++){var v=(td[k]-128)/128;s+=v*v;}e=Math.sqrt(s/td.length);an.getByteFrequencyData(fd);var bs=0;for(k=1;k<8;k++)bs+=fd[k];b=bs/7/255;}
    else{var ph=(T*143/60)%1;e=0.12+0.08*Math.exp(-ph*5);b=0.4*Math.exp(-ph*6);}
    enMax=Math.max(enMax*0.9995,e);var n=Math.min(1,e/Math.max(0.08,enMax));en+=(n-en)*0.12;bass=b;bavg+=(b-bavg)*0.04;
    if(b>bavg*1.28&&b>0.35&&T-lastBeat>0.22){lastBeat=T;pulse=1;if(T<75)burst(8+Math.floor(en*22));}
    pulse*=0.92;}
  function emit(n){var k;for(k=0;k<n;k++){var a=(R()-0.5)*2;parts.push({x:FX+a*(34+en*46),y:FY-6,vx:a*-18+(R()-0.5)*10,vy:-(120+R()*90+en*140),l:0,L:0.9+R()*0.8+en*0.6,s:13+R()*16+en*14,w:R()*TAU});}if(parts.length>900)parts.splice(0,parts.length-900);}
  function burst(n){var k;for(k=0;k<n;k++)sparks.push({x:FX+(R()-0.5)*60,y:FY-30,vx:(R()-0.5)*90,vy:-(90+R()*190),l:0,L:1.4+R()*2.2,w:R()*TAU});if(sparks.length>260)sparks.splice(0,sparks.length-260);}
  /* země: les, oheň, záře (do samostatné vrstvy, která se při vzletu zmenšuje) */
  function ground(dt){gg.clearRect(0,0,W,H);var warm=0.18+en*0.3+pulse*0.12,k;
    [true,false].forEach(function(far){gg.fillStyle=far?"rgb("+Math.round(12+warm*30)+",16,30)":"rgb("+Math.round(6+warm*40)+",8,14)";gg.beginPath();gg.moveTo(0,H);gg.lineTo(0,H*(far?0.74:0.8));
      trees.forEach(function(t){if(t.far!==far)return;var by=H*(far?0.78:0.84);gg.lineTo(t.x-t.w/2,by);gg.lineTo(t.x,by-t.h*(far?0.8:1));gg.lineTo(t.x+t.w/2,by);});gg.lineTo(W,H*(far?0.78:0.84));gg.lineTo(W,H);gg.closePath();gg.fill();});
    gg.fillStyle="#0a0608";gg.fillRect(0,H*0.84,W,H);
    var r=260+en*260+pulse*60,gr=gg.createRadialGradient(FX,FY-20,10,FX,FY-20,r);gr.addColorStop(0,"rgba(255,150,40,"+(0.34+en*0.3).toFixed(2)+")");gr.addColorStop(0.5,"rgba(200,70,20,"+(0.12+en*0.12).toFixed(2)+")");gr.addColorStop(1,"rgba(120,20,0,0)");
    gg.globalCompositeOperation="lighter";gg.fillStyle=gr;gg.fillRect(0,0,W,H);gg.globalCompositeOperation="source-over";
    gg.save();gg.translate(FX,FY+4);[-0.28,0.28].forEach(function(a){gg.save();gg.rotate(a);gg.fillStyle="#2a170c";gg.beginPath();if(gg.roundRect)gg.roundRect(-96,-9,192,19,9);else gg.rect(-96,-9,192,19);gg.fill();gg.fillStyle="rgba(255,120,30,"+(0.35+en*0.5).toFixed(2)+")";gg.fillRect(-70,-2,140,3);gg.restore();});gg.restore();
    gg.fillStyle="#0a0608";gg.beginPath();gg.ellipse(FX,FY+22,170,16,0,0,TAU);gg.fill();
    emit(Math.round((3+en*7)*dt*60+(R()<0.5?1:0)));gg.globalCompositeOperation="lighter";
    for(k=parts.length-1;k>=0;k--){var p=parts[k];p.l+=dt;if(p.l>p.L){parts.splice(k,1);continue;}var u=p.l/p.L;p.x+=(p.vx+Math.sin(T*5+p.w)*24*u+(FX-p.x)*1.6*u)*dt;p.y+=p.vy*dt*(1-u*0.35);var sz=p.s*(1-u*0.7)*(1+pulse*0.25);gg.globalAlpha=Math.min(1,1.6-u*1.3)*0.3;gg.drawImage(SP[Math.min(19,Math.floor(u*19.99))],p.x-sz,p.y-sz,sz*2,sz*2);}
    gg.globalAlpha=1;
    for(k=sparks.length-1;k>=0;k--){var s=sparks[k];s.l+=dt;if(s.l>s.L){sparks.splice(k,1);continue;}s.x+=(s.vx+Math.sin(T*3+s.w)*16)*dt;s.y+=s.vy*dt;s.vy*=0.992;var a=(1-s.l/s.L)*(0.6+0.4*Math.sin(T*30+s.w));gg.fillStyle="rgba(255,"+Math.round(170+60*a)+",90,"+a.toFixed(2)+")";gg.beginPath();gg.arc(s.x,s.y,1.3+a*1.6,0,TAU);gg.fill();}
    gg.globalCompositeOperation="source-over";}
  function sky(){var m=sm(20,75,T),gr=g.createLinearGradient(0,0,0,H),mix=function(a,b){return Math.round(a+(b-a)*m);};
    gr.addColorStop(0,"rgb("+mix(3,2)+","+mix(5,3)+","+mix(13,9)+")");gr.addColorStop(0.55,"rgb("+mix(11,3)+","+mix(18,5)+","+mix(48,14)+")");gr.addColorStop(0.8,"rgb("+mix(42,5)+","+mix(26,7)+","+mix(48,16)+")");gr.addColorStop(1,"rgb("+mix(18,3)+","+mix(10,4)+","+mix(16,10)+")");
    g.fillStyle=gr;g.fillRect(0,0,W,H);}
  function sky2d(){var al=(0.45+0.55*sm(0,40,T))*(1-sm(112,130,T)),off=260*sm(16,112,T);if(al<=0.01)return;
    stars.forEach(function(s){var y=(s.y+off*s.d)%H,a=(0.35+0.65*Math.abs(Math.sin(T*s.s+s.p)))*al*(1+pulse*0.4);g.fillStyle="rgba(255,255,240,"+Math.min(1,a*0.85).toFixed(2)+")";g.beginPath();g.arc(s.x,y,s.r*(1+sm(30,100,T)*0.4),0,TAU);g.fill();});
    var ma=1-sm(14,46,T);if(ma>0.02){var my=95+off*0.8,mg=g.createRadialGradient(150,my,6,150,my,80);mg.addColorStop(0,"rgba(255,252,235,"+(0.95*ma).toFixed(2)+")");mg.addColorStop(0.18,"rgba(240,240,225,"+(0.75*ma).toFixed(2)+")");mg.addColorStop(1,"rgba(150,170,220,0)");g.fillStyle=mg;g.beginPath();g.arc(150,my,80,0,TAU);g.fill();g.fillStyle="rgba(244,242,228,"+ma.toFixed(2)+")";g.beginPath();g.arc(150,my,17,0,TAU);g.fill();}}
  function milky(){var a=sm(52,95,T)*(1-sm(125,150,T))*0.5;if(a<=0.01)return;g.save();g.translate(W*0.5,H*0.35);g.rotate(-0.5);g.globalCompositeOperation="lighter";
    var gr=g.createLinearGradient(0,-90,0,90);gr.addColorStop(0,"rgba(120,100,200,0)");gr.addColorStop(0.5,"rgba(170,150,230,"+(a*0.35).toFixed(3)+")");gr.addColorStop(1,"rgba(120,100,200,0)");g.fillStyle=gr;g.fillRect(-W,-90,W*2,180);g.restore();}
  function planet(P){var r=P.r,cx=P.x,cy=P.y,al=sm(24,36,T)*(1-sm(176,180,T));if(al<=0.01||cy-r>H+10||cx+r<-10||cx-r>W+10)return;
    g.save();g.globalAlpha=al;g.globalCompositeOperation="lighter";
    var ag=g.createRadialGradient(cx,cy,r*0.985,cx,cy,r*1.07+5);ag.addColorStop(0,"rgba(90,170,255,0.6)");ag.addColorStop(0.35,"rgba(60,110,230,0.24)");ag.addColorStop(1,"rgba(20,40,120,0)");g.fillStyle=ag;g.beginPath();g.arc(cx,cy,r*1.07+5,0,TAU);g.fill();g.restore();
    g.save();g.globalAlpha=al;g.beginPath();g.arc(cx,cy,r,0,TAU);g.clip();
    var bg=g.createRadialGradient(cx,cy-r*0.2,r*0.1,cx,cy,r);bg.addColorStop(0,"#07102a");bg.addColorStop(1,"#02040c");g.fillStyle=bg;g.fillRect(cx-r,cy-r,r*2,r*2);
    var lx=cx-r*1.25,ly=cy-r*0.15,lg=g.createRadialGradient(lx,ly,r*0.2,lx,ly,r*2.05);lg.addColorStop(0,"rgba(110,170,255,0.7)");lg.addColorStop(0.7,"rgba(40,90,200,0.3)");lg.addColorStop(1,"rgba(0,0,0,0)");g.fillStyle=lg;g.fillRect(cx-r,cy-r,r*2,r*2);
    if(r>30){var sz=Math.max(0.8,Math.min(2.4,r*0.0022)),k,c;g.globalCompositeOperation="lighter";for(k=0;k<cities.length;k++){c=cities[k];var x=cx+c.u*r,y=cy+c.v*r;if(x<-3||x>W+3||y<-3||y>H+3)continue;g.fillStyle="rgba(255,206,120,"+(c.a*(0.8+0.2*Math.sin(T*2+k))).toFixed(2)+")";g.fillRect(x,y,sz,sz);}}
    g.restore();
    /* náš oheň: teplý bod na vrcholu planety, doprovází nás celou cestou */
    var fa=al*(1-sm(150,170,T)),fr=Math.max(5,Math.min(34,r*0.03))+en*8+pulse*10;
    if(fa>0.02){g.save();g.globalCompositeOperation="lighter";var fg=g.createRadialGradient(cx,P.top,0,cx,P.top,fr*2.6);fg.addColorStop(0,"rgba(255,220,150,"+(0.95*fa).toFixed(2)+")");fg.addColorStop(0.3,"rgba(255,140,40,"+(0.6*fa).toFixed(2)+")");fg.addColorStop(1,"rgba(200,60,10,0)");g.fillStyle=fg;g.beginPath();g.arc(cx,P.top,fr*2.6,0,TAU);g.fill();g.restore();}}
  function nebulae(){var a=sm(104,132,T)*(1-sm(160,172,T));if(a<=0.01)return;var sc=1+sm(104,175,T)*2.4;g.save();g.globalCompositeOperation="lighter";
    neb.forEach(function(n){var d=n.d*sc*260,x=VPX+Math.cos(n.a)*d,y=VPY+Math.sin(n.a)*d*0.7,r=n.r*sc,gr=g.createRadialGradient(x,y,0,x,y,r);gr.addColorStop(0,"hsla("+n.h+",80%,55%,"+(n.al*a*(1+en*0.5)).toFixed(3)+")");gr.addColorStop(1,"hsla("+n.h+",80%,40%,0)");g.fillStyle=gr;g.fillRect(x-r,y-r,r*2,r*2);});g.restore();}
  function flight(dt){var a=sm(98,126,T)*(1-sm(166,174,T));if(a<=0.01)return;var sp=(0.05+0.5*sm(110,160,T)+en*0.2)*dt*0.9,k;g.save();
    for(k=0;k<sf.length;k++){var s=sf[k],z0=s.z;s.z-=sp*(0.4+s.z);if(s.z<0.02){s.x=(R()-0.5)*2;s.y=(R()-0.5)*2;s.z=1;z0=1;}
      var f=W*0.5,x1=VPX+s.x/s.z*f*0.5,y1=VPY+s.y/s.z*f*0.5,x0=VPX+s.x/z0*f*0.5,y0=VPY+s.y/z0*f*0.5;if(x1<-20||x1>W+20||y1<-20||y1>H+20)continue;
      var br=Math.min(1,(1.1-s.z))*a*(0.6+pulse*0.4);g.strokeStyle="rgba(235,240,255,"+br.toFixed(2)+")";g.lineWidth=0.6+(1-s.z)*1.6;g.beginPath();g.moveTo(x0,y0);g.lineTo(x1,y1);g.stroke();}
    g.restore();}
  function source(){var a=sm(126,136,T);if(a<=0.01)return;var rs=2+Math.pow(sm(126,174,T),2.4)*760,k;g.save();g.globalCompositeOperation="lighter";
    var gr=g.createRadialGradient(VPX,VPY,0,VPX,VPY,rs*2.2+20);gr.addColorStop(0,"rgba(255,252,235,"+(0.98*a).toFixed(2)+")");gr.addColorStop(0.22,"rgba(255,215,140,"+(0.75*a).toFixed(2)+")");gr.addColorStop(0.6,"rgba(255,140,60,"+(0.28*a).toFixed(2)+")");gr.addColorStop(1,"rgba(160,60,20,0)");g.fillStyle=gr;g.beginPath();g.arc(VPX,VPY,rs*2.2+20,0,TAU);g.fill();
    var rot=T*0.35;
    for(k=0;k<28;k++){var an2=rot+k/28*TAU,len=rs*(1.4+0.9*Math.abs(Math.sin(k*3.7+T*0.8)))*(1+en*0.5)+30;g.strokeStyle="rgba(255,225,170,"+(0.1*a*(0.5+en)).toFixed(3)+")";g.lineWidth=2+rs*0.01;g.beginPath();g.moveTo(VPX+Math.cos(an2)*rs*0.3,VPY+Math.sin(an2)*rs*0.3);g.lineTo(VPX+Math.cos(an2)*len,VPY+Math.sin(an2)*len);g.stroke();}
    for(k=0;k<240;k++){var th=k*0.37+T*0.55,rr=rs*(0.25+(k/240)*1.5),px=VPX+Math.cos(th)*rr,py=VPY+Math.sin(th)*rr*0.55;g.fillStyle="rgba(255,"+Math.round(190+50*Math.sin(k))+",120,"+(0.5*a*(1-k/260)).toFixed(2)+")";g.beginPath();g.arc(px,py,1+rs*0.004+en*1.2,0,TAU);g.fill();}
    g.restore();}
  function frame(now){if(!alive)return;requestAnimationFrame(frame);var dt=Math.min(0.05,(now-last)/1000);last=now;if(paused)return;
    if(GN&&o.sound)GN.gain.value=o.sound()?1:0;
    clock+=dt;if(forceT!==null)T=forceT;else T=(playing&&!audio.paused&&audio.currentTime>0)?audio.currentTime:(playing?T:clock);
    analyse();
    var z1=sm(16,56,T);
    sky();sky2d();milky();nebulae();flight(dt);
    planet(planetAt(T));
    var ga=1-sm(44,70,T);
    ground(dt);
    if(ga>0.01){var s=1-0.78*z1,ty=z1*70;g.save();g.globalAlpha=ga;g.translate(FX,FY+ty);g.scale(s,s);g.translate(-FX,-FY);g.drawImage(GC,0,0);g.restore();}
    source();
    var wa=sm(165,173,T);if(wa>0){g.fillStyle="rgba(255,246,224,"+wa.toFixed(3)+")";g.fillRect(0,0,W,H);}
    var tin=T<8?Math.min(1,T/1.2,(8-T)/1.2):0,tout=sm(171,175,T);
    if(tin>0.01||tout>0.01){g.save();g.textAlign="center";if(tin>0.01){g.globalAlpha=tin;g.fillStyle="#fff3dc";g.shadowColor="rgba(255,120,30,0.8)";g.shadowBlur=24;g.font="700 64px system-ui,Segoe UI,sans-serif";g.fillText(o.title||"",W/2,H*0.2);g.shadowBlur=0;g.font="500 20px system-ui,sans-serif";g.fillStyle="rgba(255,230,200,.85)";g.fillText(o.sub||"",W/2,H*0.2+34);}
      if(tout>0.01){g.globalAlpha=tout;g.fillStyle="#6b3410";g.font="700 64px system-ui,Segoe UI,sans-serif";g.fillText(o.title||"",W/2,H*0.5);g.font="500 20px system-ui,sans-serif";g.fillStyle="#8a5a30";g.fillText(o.sub||"",W/2,H*0.5+34);}g.restore();}
  }
  requestAnimationFrame(frame);
  return {stop:function(){alive=false;try{audio.pause();audio.src="";}catch(e){}try{if(ctx)ctx.close();}catch(e){}},
    pause:function(){paused=true;try{audio.pause();}catch(e){}},resume:function(){paused=false;last=performance.now();try{audio.play();}catch(e){}},
    hold:function(t){forceT=t;},seek:function(t){try{audio.currentTime=t;}catch(e){}clock=t;T=t;},audio:audio,state:function(){return {T:T,en:en,pulse:pulse,playing:playing,parts:parts.length};}};}
/* Klip „kostel“: pomalé přejezdy kamery přes tři ilustrace (generované AI), sníh, světlo svíček a paprsky reagující na hudbu. */
var KG=[[[.12,.66],[.88,.66],[.43,.64],[.57,.64],[.5,.86],[.5,.43,1]],
        [[.6,.72],[.92,.67],[.12,.70],[.26,.80],[.74,.80],[.5,.5,1]],
        [[.22,.64],[.88,.62],[.88,.80],[.63,.60],[.75,.60],[.19,.73],[.62,.30,1]]];
function kostel(cv,o){
  var g=cv.getContext("2d"),R=rng(77),alive=true,paused=false,clock=0,last=performance.now(),playing=false,forceT=null,T=0,en=0,enMax=0.05,bavg=0,pulse=0,lastBeat=0,ctx=null,an=null,td=null,fd=null,GN=null,audio=new Audio(),IM=[],i,flakes=[];
  var E=function(){return (isFinite(audio.duration)&&audio.duration>20)?audio.duration:Math.max(60,(o.dur||182)-1);};
  var SC=[{k:0,a:0,z0:1.0,z1:1.4,x0:.5,y0:.62,x1:.5,y1:.46,b:52},
          {k:1,a:48,z0:1.7,z1:1.05,x0:.64,y0:.74,x1:.5,y1:.52,b:100},
          {k:2,a:96,z0:1.0,z1:1.6,x0:.5,y0:.58,x1:.43,y1:.58,b:148},
          {k:0,a:144,z0:1.4,z1:1.0,x0:.5,y0:.46,x1:.5,y1:.6,b:999}];
  for(i=0;i<3;i++){var im=new Image();im.src=(o.imgs||[])[i]||"";IM.push(im);}
  for(i=0;i<170;i++)flakes.push({x:R()*W,y:R()*H,d:R(),p:R()*TAU});
  audio.src=o.src;audio.preload="auto";audio.crossOrigin="anonymous";
  try{var AC=window.AudioContext||window.webkitAudioContext;ctx=new AC();var s0=ctx.createMediaElementSource(audio);an=ctx.createAnalyser();an.fftSize=1024;an.smoothingTimeConstant=0.6;s0.connect(an);GN=ctx.createGain();GN.gain.value=(o.sound&&o.sound())?1:0;an.connect(GN);GN.connect(ctx.destination);fd=new Uint8Array(an.frequencyBinCount);td=new Uint8Array(an.fftSize);}catch(e){an=null;}
  var pp=audio.play();if(pp&&pp.then)pp.then(function(){playing=true;},function(){playing=false;});
  function analyse(){var e=0,b=0,k;
    if(an&&playing&&!audio.paused){an.getByteTimeDomainData(td);var s=0;for(k=0;k<td.length;k++){var v=(td[k]-128)/128;s+=v*v;}e=Math.sqrt(s/td.length);an.getByteFrequencyData(fd);var bs=0;for(k=1;k<8;k++)bs+=fd[k];b=bs/7/255;}
    else{var ph=(T*90/60)%1;e=0.12+0.06*Math.exp(-ph*4);b=0.4*Math.exp(-ph*6);}
    enMax=Math.max(enMax*0.9995,e);en+=(Math.min(1,e/Math.max(0.08,enMax))-en)*0.1;bavg+=(b-bavg)*0.04;
    if(b>bavg*1.3&&b>0.3&&T-lastBeat>0.3){lastBeat=T;pulse=1;}pulse*=0.93;}
  function view(s,t,im){var u=Math.max(0,Math.min(1,(t-s.a)/((s.b>900?E():s.b)-s.a)));u=u*u*(3-2*u);var S=im.naturalWidth||1440,z=s.z0+(s.z1-s.z0)*u,sw=S/z,sh=sw*H/W,cx=(s.x0+(s.x1-s.x0)*u)*S,cy=(s.y0+(s.y1-s.y0)*u)*S;
    var sx=Math.max(0,Math.min(S-sw,cx-sw/2)),sy=Math.max(0,Math.min(S-sh,cy-sh/2));return {S:S,sx:sx,sy:sy,sw:sw,sh:sh};}
  function draw(s,idx,al){var im=IM[s.k];if(!im.complete||!im.naturalWidth)return;var v=view(s,T,im);g.globalAlpha=al;g.drawImage(im,v.sx,v.sy,v.sw,v.sh,0,0,W,H);
    g.globalCompositeOperation="lighter";KG[s.k].forEach(function(p,j){var px=(p[0]*v.S-v.sx)/v.sw*W,py=(p[1]*v.S-v.sy)/v.sh*H;if(px<-80||px>W+80||py<-80||py>H+80)return;
      var f=0.65+0.35*Math.sin(T*(5+j*1.3)+j*2.1)+en*0.5+pulse*0.25,r=(p[2]?90:46+en*34)*(v.S/v.sw),gr=g.createRadialGradient(px,py,0,px,py,r);
      gr.addColorStop(0,p[2]?"rgba(150,170,255,"+(0.22*f*al).toFixed(3)+")":"rgba(255,190,90,"+(0.34*f*al).toFixed(3)+")");gr.addColorStop(1,"rgba(255,150,40,0)");g.globalAlpha=1;g.fillStyle=gr;g.fillRect(px-r,py-r,r*2,r*2);});
    g.globalCompositeOperation="source-over";g.globalAlpha=1;}
  function frame(now){if(!alive)return;requestAnimationFrame(frame);var dt=Math.min(0.05,(now-last)/1000);last=now;if(paused)return;
    if(GN&&o.sound)GN.gain.value=o.sound()?1:0;
    clock+=dt;if(forceT!==null)T=forceT;else T=(playing&&!audio.paused&&audio.currentTime>0)?audio.currentTime:(playing?T:clock);
    analyse();var END=E(),k;
    g.fillStyle="#04060c";g.fillRect(0,0,W,H);
    SC.forEach(function(s,idx){if(T<s.a)return;var al=idx===0?Math.min(1,T/2.5):Math.min(1,(T-s.a)/4);al=al*al*(3-2*al);if(al>0.001)draw(s,idx,al);});
    /* paprsky světla */
    g.globalCompositeOperation="lighter";[0.22,0.7].forEach(function(bx,j){var x=bx*W+Math.sin(T*0.15+j*3)*40,gr=g.createLinearGradient(x,0,x+170,H);var a=(0.035+en*0.05+pulse*0.03)*(1+0.3*Math.sin(T*0.7+j));
      gr.addColorStop(0,"rgba(200,215,255,"+a.toFixed(3)+")");gr.addColorStop(1,"rgba(200,215,255,0)");g.fillStyle=gr;g.beginPath();g.moveTo(x-30,0);g.lineTo(x+90,0);g.lineTo(x+330,H);g.lineTo(x+90,H);g.closePath();g.fill();});
    if(pulse>0.02){g.fillStyle="rgba(255,205,130,"+(pulse*0.045).toFixed(3)+")";g.fillRect(0,0,W,H);}
    g.globalCompositeOperation="source-over";
    /* sníh */
    for(k=0;k<flakes.length;k++){var f=flakes[k],sp=18+f.d*62+en*30;f.y+=sp*dt;f.x+=Math.sin(T*0.8+f.p)*14*dt*(0.4+f.d);if(f.y>H+6){f.y=-6;f.x=R()*W;}if(f.x>W+6)f.x=-6;if(f.x<-6)f.x=W+6;
      g.globalAlpha=0.25+f.d*0.55;g.fillStyle="#eef3ff";g.beginPath();g.arc(f.x,f.y,0.7+f.d*2.1,0,TAU);g.fill();}
    g.globalAlpha=1;
    /* vinětace */
    var vg=g.createRadialGradient(W/2,H/2,H*0.35,W/2,H/2,H*0.95);vg.addColorStop(0,"rgba(0,0,0,0)");vg.addColorStop(1,"rgba(0,0,0,0.55)");g.fillStyle=vg;g.fillRect(0,0,W,H);
    var fo=sm(END-5,END-0.3,T);if(fo>0){g.fillStyle="rgba(4,6,12,"+fo.toFixed(3)+")";g.fillRect(0,0,W,H);}
    var tin=T<9?Math.min(1,T/1.5,(9-T)/1.5):0,tout=T>END-12?Math.min(1,(T-(END-12))/2,(END-3-T)/2):0,ta=Math.max(tin,tout);
    if(ta>0.01){g.save();g.textAlign="center";g.globalAlpha=Math.max(0,ta);g.fillStyle="#fff3dc";g.shadowColor="rgba(0,0,0,0.85)";g.shadowBlur=22;g.font="700 62px Georgia,'Times New Roman',serif";g.fillText(o.title||"",W/2,H*0.2);g.font="500 20px system-ui,sans-serif";g.fillStyle="#f0dcb8";g.fillText(o.sub||"",W/2,H*0.2+34);g.restore();}
  }
  requestAnimationFrame(frame);
  return {stop:function(){alive=false;try{audio.pause();audio.src="";}catch(e){}try{if(ctx)ctx.close();}catch(e){}},
    pause:function(){paused=true;try{audio.pause();}catch(e){}},resume:function(){paused=false;last=performance.now();try{audio.play();}catch(e){}},
    hold:function(t){forceT=t;},seek:function(t){try{audio.currentTime=t;}catch(e){}clock=t;T=t;},audio:audio,state:function(){return {T:T,en:en,pulse:pulse,playing:playing};}};}
function klip(cv,o){return o.vizual==="kostel"?kostel(cv,o):scene(cv,o);}
window.KULKLIP={scene:klip,planetAt:planetAt};
})();
