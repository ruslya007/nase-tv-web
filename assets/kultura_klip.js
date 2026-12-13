/* Videoklip kanálu Kultura: ohňové pozadí řízené hudbou. Kreslí se v prohlížeči (canvas), nic se nestahuje ze sítě
   kromě samotné skladby. Plameny a jiskry reagují na hlasitost a rytmus (analýza zvuku přímo při přehrávání). */
(function(){
function rng(s){return function(){s|=0;s=s+0x6D2B79F5|0;var t=Math.imul(s^s>>>15,1|s);t=t+Math.imul(t^t>>>7,61|t)^t;return((t^t>>>14)>>>0)/4294967296;};}
var W=960,H=540;
function sprites(){var out=[],i;for(i=0;i<20;i++){var u=i/19,c=document.createElement("canvas");c.width=c.height=64;var g=c.getContext("2d"),r,gr,col;
  /* stáří 0 = bílo-žlutá, 1 = tmavě červená */
  var R=Math.round(255),G=Math.round(235-u*175),B=Math.round(160-u*150);if(B<0)B=0;
  gr=g.createRadialGradient(32,32,0,32,32,32);gr.addColorStop(0,"rgba("+R+","+G+","+B+","+(1-u*0.55)+")");gr.addColorStop(0.45,"rgba("+R+","+Math.round(G*0.7)+","+Math.round(B*0.4)+","+(0.55*(1-u*0.5))+")");gr.addColorStop(1,"rgba(120,20,0,0)");
  g.fillStyle=gr;g.fillRect(0,0,64,64);out.push(c);}return out;}
function mount(host,o){
  var cv=document.createElement("canvas");cv.width=W;cv.height=H;cv.style.cssText="position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#05070f;z-index:25";host.appendChild(cv);
  var g=cv.getContext("2d"),SP=sprites(),R=rng(2024),stars=[],trees=[],i;
  for(i=0;i<150;i++)stars.push({x:R()*W,y:R()*H*0.62,r:0.4+R()*1.2,p:R()*6.28,s:0.5+R()*2});
  var tx=-20;while(tx<W+40){var h=60+R()*110;trees.push({x:tx,h:h,w:26+R()*30,far:R()<0.45});tx+=14+R()*26;}
  var GN=null,FX=W*0.5,FY=H*0.86,parts=[],sparks=[],smoke=[],ae=null,ctx=null,an=null,fd=null,td=null,audio=new Audio(),alive=true,t0=performance.now(),last=t0,en=0,enMax=0.05,bass=0,bavg=0,lastBeat=0,pulse=0,playing=false,ended=false;
  audio.src=o.src;audio.preload="auto";audio.crossOrigin="anonymous";
  function setup(){try{var AC=window.AudioContext||window.webkitAudioContext;ctx=new AC();var s=ctx.createMediaElementSource(audio);an=ctx.createAnalyser();an.fftSize=1024;an.smoothingTimeConstant=0.6;s.connect(an);var gn=ctx.createGain();gn.gain.value=o.sound?1:0;an.connect(gn);gn.connect(ctx.destination);GN=gn;fd=new Uint8Array(an.frequencyBinCount);td=new Uint8Array(an.fftSize);}catch(e){an=null;}}
  setup();
  audio.addEventListener("ended",function(){ended=true;setTimeout(function(){if(alive&&o.onend)o.onend();},1200);});
  audio.addEventListener("error",function(){setTimeout(function(){if(alive&&o.onend)o.onend();},3000);});
  var pp=audio.play();if(pp&&pp.then)pp.then(function(){playing=true;},function(){playing=false;});
  function analyse(tt){var e=0,b=0,k;
    if(an&&playing&&!audio.paused){an.getByteTimeDomainData(td);var s=0;for(k=0;k<td.length;k++){var v=(td[k]-128)/128;s+=v*v;}e=Math.sqrt(s/td.length);an.getByteFrequencyData(fd);var bs=0;for(k=1;k<8;k++)bs+=fd[k];b=bs/7/255;}
    else{var ph=(tt*143/60)%1;e=0.12+0.08*Math.exp(-ph*5);b=0.4*Math.exp(-ph*6);}
    enMax=Math.max(enMax*0.9995,e);var n=Math.min(1,e/Math.max(0.08,enMax));en+=(n-en)*0.12;bass=b;bavg+=(b-bavg)*0.04;
    if(b>bavg*1.28&&b>0.35&&tt-lastBeat>0.22){lastBeat=tt;pulse=1;burst(8+Math.floor(en*22));}
    pulse*=0.92;}
  function emit(n){var k;for(k=0;k<n;k++){var a=(R()-0.5)*2;parts.push({x:FX+a*(34+en*46),y:FY-6,vx:a*-18+(R()-0.5)*10,vy:-(120+R()*90+en*140),l:0,L:0.9+R()*0.8+en*0.6,s:13+R()*16+en*14,w:R()*6.28});}if(parts.length>900)parts.splice(0,parts.length-900);}
  function burst(n){var k;for(k=0;k<n;k++)sparks.push({x:FX+(R()-0.5)*60,y:FY-30,vx:(R()-0.5)*90,vy:-(90+R()*190),l:0,L:1.4+R()*2.2,w:R()*6.28});if(sparks.length>260)sparks.splice(0,sparks.length-260);}
  function sky(tt){var gr=g.createLinearGradient(0,0,0,H);gr.addColorStop(0,"#03050d");gr.addColorStop(0.55,"#0b1230");gr.addColorStop(0.8,"#2a1a30");gr.addColorStop(1,"#120a10");g.fillStyle=gr;g.fillRect(0,0,W,H);
    stars.forEach(function(s){var a=0.35+0.65*Math.abs(Math.sin(tt*s.s+s.p));g.fillStyle="rgba(255,255,240,"+(a*0.85).toFixed(2)+")";g.beginPath();g.arc(s.x,s.y,s.r,0,6.283);g.fill();});
    var mg=g.createRadialGradient(150,95,6,150,95,80);mg.addColorStop(0,"rgba(255,252,235,0.95)");mg.addColorStop(0.18,"rgba(240,240,225,0.75)");mg.addColorStop(1,"rgba(150,170,220,0)");g.fillStyle=mg;g.beginPath();g.arc(150,95,80,0,6.283);g.fill();
    g.fillStyle="#f4f2e4";g.beginPath();g.arc(150,95,17,0,6.283);g.fill();}
  function forest(){var warm=0.18+en*0.3+pulse*0.12,k;
    [true,false].forEach(function(far){g.fillStyle=far?"rgb("+Math.round(12+warm*30)+",16,30)":"rgb("+Math.round(6+warm*40)+",8,14)";
      g.beginPath();g.moveTo(0,H);g.lineTo(0,H*(far?0.74:0.8));trees.forEach(function(t){if(t.far!==far)return;var by=H*(far?0.78:0.84);g.lineTo(t.x-t.w/2,by);g.lineTo(t.x,by-t.h*(far?0.8:1));g.lineTo(t.x+t.w/2,by);});g.lineTo(W,H*(far?0.78:0.84));g.lineTo(W,H);g.closePath();g.fill();});}
  function glow(){var r=260+en*260+pulse*60,gr=g.createRadialGradient(FX,FY-20,10,FX,FY-20,r);gr.addColorStop(0,"rgba(255,150,40,"+(0.34+en*0.3).toFixed(2)+")");gr.addColorStop(0.5,"rgba(200,70,20,"+(0.12+en*0.12).toFixed(2)+")");gr.addColorStop(1,"rgba(120,20,0,0)");
    g.globalCompositeOperation="lighter";g.fillStyle=gr;g.fillRect(0,0,W,H);g.globalCompositeOperation="source-over";}
  function logs(){g.save();g.translate(FX,FY+4);[[-0.28,1],[0.28,-1]].forEach(function(p){g.save();g.rotate(p[0]);g.fillStyle="#2a170c";g.beginPath();g.roundRect?g.roundRect(-96,-9,192,19,9):g.rect(-96,-9,192,19);g.fill();g.fillStyle="rgba(255,120,30,"+(0.35+en*0.5).toFixed(2)+")";g.fillRect(-70,-2,140,3);g.restore();});g.restore();
    g.fillStyle="#0a0608";g.beginPath();g.ellipse(FX,FY+22,170,16,0,0,6.283);g.fill();}
  function frame(now){if(!alive)return;requestAnimationFrame(frame);var tt=(now-t0)/1000,dt=Math.min(0.05,(now-last)/1000);last=now;analyse(tt);
    emit(Math.round((3+en*7)*dt*60+(R()<0.5?1:0)));
    sky(tt);forest();glow();logs();
    var k;g.globalCompositeOperation="lighter";
    for(k=parts.length-1;k>=0;k--){var p=parts[k];p.l+=dt;if(p.l>p.L){parts.splice(k,1);continue;}var u=p.l/p.L;p.x+=(p.vx+Math.sin(tt*5+p.w)*24*u+(FX-p.x)*1.6*u)*dt;p.y+=p.vy*dt*(1-u*0.35);var sz=p.s*(1-u*0.7)*(1+pulse*0.25);g.globalAlpha=Math.min(1,1.6-u*1.3)*0.3;g.drawImage(SP[Math.min(19,Math.floor(u*19.99))],p.x-sz,p.y-sz,sz*2,sz*2);}
    g.globalAlpha=1;
    for(k=sparks.length-1;k>=0;k--){var s=sparks[k];s.l+=dt;if(s.l>s.L){sparks.splice(k,1);continue;}s.x+=(s.vx+Math.sin(tt*3+s.w)*16)*dt;s.y+=s.vy*dt;s.vy*=0.992;var a=(1-s.l/s.L)*(0.6+0.4*Math.sin(tt*30+s.w));g.fillStyle="rgba(255,"+Math.round(170+60*a)+",90,"+a.toFixed(2)+")";g.beginPath();g.arc(s.x,s.y,1.3+a*1.6,0,6.283);g.fill();}
    g.globalCompositeOperation="source-over";
    /* název */
    var at=audio.currentTime||tt,show=at<7?Math.min(1,at/1.2,(7-at)/1.2):(ended?1:0);
    if(show>0.01){g.save();g.globalAlpha=Math.max(0,show);g.textAlign="center";g.fillStyle="#fff3dc";g.shadowColor="rgba(255,120,30,0.8)";g.shadowBlur=24;g.font="700 64px system-ui,Segoe UI,sans-serif";g.fillText(o.title||"",W/2,H*0.2);g.shadowBlur=0;g.font="500 20px system-ui,sans-serif";g.fillStyle="rgba(255,230,200,.85)";g.fillText(o.sub||"",W/2,H*0.2+34);g.restore();}
    g.save();g.globalAlpha=0.55;g.textAlign="center";g.font="500 13px system-ui,sans-serif";g.fillStyle="#ffe6c8";g.fillText("Hudba vytvořená pomocí AI · vizuál generovaný počítačem",W/2,H-16);g.restore();
  }
  requestAnimationFrame(frame);
  return {stop:function(){alive=false;try{audio.pause();audio.src="";}catch(e){}try{if(ctx)ctx.close();}catch(e){}if(cv.parentNode)cv.parentNode.removeChild(cv);},
    sound:function(v){if(GN)GN.gain.value=v?1:0;},pause:function(){try{audio.pause();}catch(e){}},resume:function(){try{audio.play();}catch(e){}},canvas:cv,audio:audio,state:function(){return {en:en,bass:bass,pulse:pulse,t:audio.currentTime,playing:playing,parts:parts.length,sparks:sparks.length};}};}
window.KULKLIP={mount:mount};
})();
