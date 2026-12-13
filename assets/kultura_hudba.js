/* Hudba kanálu Kultura: algoritmicky generovaná (skladba se počítá v prohlížeči z pravidel a náhody se zadaným semínkem).
   Není to neuronová síť a nic se nestahuje: žádné cizí služby, žádné nahrávky. Pad + basa + řídká melodie + dozvuk. */
(function(){
var MODES=[
 {n:"C dur",root:48,sc:[0,2,4,5,7,9,11],prog:[[0,4,5,3],[0,5,3,4],[0,3,4,3],[5,3,0,4]]},
 {n:"a moll",root:57,sc:[0,2,3,5,7,8,10],prog:[[0,5,2,6],[0,3,5,4],[0,5,3,6],[0,2,5,6]]},
 {n:"D dórsky",root:50,sc:[0,2,3,5,7,9,10],prog:[[0,3,0,6],[0,6,3,0],[0,4,3,6]]},
 {n:"F lydicky",root:53,sc:[0,2,4,6,7,9,11],prog:[[0,1,0,4],[0,4,5,1],[0,5,1,4]]}
];
var BPM=54,BEAT=60/BPM,BAR=4*BEAT;
function rng(s){return function(){s|=0;s=s+0x6D2B79F5|0;var t=Math.imul(s^s>>>15,1|s);t=t+Math.imul(t^t>>>7,61|t)^t;return((t^t>>>14)>>>0)/4294967296;};}
function hz(m){return 440*Math.pow(2,(m-69)/12);}
function degMidi(M,d){var o=Math.floor(d/7),k=((d%7)+7)%7;return M.root+12*o+M.sc[k];}
/* skladba: 8 taktů podle semínka; vrací události {t,d,m,k,v} (k: pad | bas | mel) */
function compose(seed,bars){var R=rng(seed),M=MODES[Math.floor(R()*MODES.length)],P=M.prog[Math.floor(R()*M.prog.length)],ev=[],last=7+Math.floor(R()*3),b,i;
 bars=bars||8;
 for(b=0;b<bars;b++){var deg=P[b%P.length],t0=b*BAR,ch=[deg,deg+2,deg+4];
  ch.forEach(function(d,j){ev.push({t:t0,d:BAR+0.9,m:degMidi(M,d)+(j===0?0:0),k:"pad",v:0.5});});
  ev.push({t:t0,d:BAR+0.4,m:degMidi(M,deg)-12,k:"bas",v:0.7});
  /* melodie: 2–5 tónů v taktu, krok po stupnici, přednost akordickým tónům */
  var pos=0,n=2+Math.floor(R()*4);
  for(i=0;i<n&&pos<3.9;i++){if(R()<0.22){pos+=1;continue;}
   var step=Math.round((R()-0.5)*3);if(R()<0.35)step=0;last=Math.max(5,Math.min(13,last+step));
   var dd=last;if(R()<0.55){var best=99,cd=[deg,deg+2,deg+4,deg+7,deg+9],q;for(q=0;q<cd.length;q++){var dist=Math.abs(cd[q]-last);if(dist<best){best=dist;dd=cd[q];}}last=dd;}
   var len=R()<0.5?1:2;ev.push({t:t0+pos*BEAT,d:len*BEAT+1.2,m:degMidi(M,dd),k:"mel",v:0.55+R()*0.3});pos+=len;}
 }
 return {mode:M.n,ev:ev,dur:bars*BAR};}
function impulse(ctx){var len=Math.floor(ctx.sampleRate*2.6),buf=ctx.createBuffer(2,len,ctx.sampleRate),R=rng(77),c,i;
 for(c=0;c<2;c++){var d=buf.getChannelData(c);for(i=0;i<len;i++){d[i]=(R()*2-1)*Math.pow(1-i/len,2.4);}}return buf;}
function chain(ctx,dest,vol){var m=ctx.createGain();m.gain.value=vol;var cm=ctx.createDynamicsCompressor();cm.threshold.value=-20;cm.ratio.value=3;
 var dry=ctx.createGain();dry.gain.value=0.75;var wet=ctx.createGain();wet.gain.value=0.45;var cv=ctx.createConvolver();cv.buffer=impulse(ctx);
 var lp=ctx.createBiquadFilter();lp.type="lowpass";lp.frequency.value=3800;
 var bus=ctx.createGain();bus.connect(lp);lp.connect(dry);lp.connect(cv);cv.connect(wet);dry.connect(m);wet.connect(m);m.connect(cm);cm.connect(dest);return {bus:bus,master:m};}
function note(ctx,bus,e,t){var o=ctx.createOscillator(),o2=ctx.createOscillator(),g=ctx.createGain(),f=hz(e.m),end=t+e.d;
 if(e.k==="mel"){o.type="sine";o2.type="triangle";o.frequency.value=f;o2.frequency.value=f*2;var g2=ctx.createGain();g2.gain.value=0.18;o2.connect(g2);g2.connect(g);
  g.gain.setValueAtTime(0.0001,t);g.gain.linearRampToValueAtTime(0.5*e.v,t+0.012);g.gain.exponentialRampToValueAtTime(0.0001,t+Math.min(e.d,3.2));}
 else if(e.k==="bas"){o.type="sine";o2.type="sine";o.frequency.value=f;o2.frequency.value=f*2;var g3=ctx.createGain();g3.gain.value=0.12;o2.connect(g3);g3.connect(g);
  g.gain.setValueAtTime(0.0001,t);g.gain.linearRampToValueAtTime(0.38*e.v,t+0.9);g.gain.setValueAtTime(0.38*e.v,t+e.d-1.4);g.gain.linearRampToValueAtTime(0.0001,t+e.d);}
 else{o.type="triangle";o2.type="sine";o.frequency.value=f;o2.frequency.value=f*1.004;var g4=ctx.createGain();g4.gain.value=0.8;o2.connect(g4);g4.connect(g);
  g.gain.setValueAtTime(0.0001,t);g.gain.linearRampToValueAtTime(0.16*e.v,t+1.4);g.gain.setValueAtTime(0.16*e.v,t+e.d-1.8);g.gain.linearRampToValueAtTime(0.0001,t+e.d);}
 o.connect(g);g.connect(bus);o.start(t);o2.start(t);o.stop(end+0.1);o2.stop(end+0.1);}
function schedule(ctx,bus,comp,t0){comp.ev.forEach(function(e){note(ctx,bus,e,t0+e.t);});}
var S={on:false,ctx:null,ch:null,next:0,n:0,timer:0,seed0:1,vol:0.14};
function seedFor(n){var d=new Date();return (Math.floor(d.getTime()/864e5)*131+n*7919)>>>0;}
function tick(){if(!S.on||!S.ctx)return;var c=S.ctx;if(c.state==="suspended"){try{c.resume();}catch(e){}return;}
 if(S.next<c.currentTime+6){var comp=compose(seedFor(S.n++),8);if(S.next<c.currentTime+0.3)S.next=c.currentTime+0.3;schedule(c,S.ch.bus,comp,S.next);S.mode=comp.mode;S.next+=comp.dur;}}
window.KULMUS={compose:compose,schedule:schedule,chain:chain,BAR:BAR,
 start:function(vol){if(S.on)return;var AC=window.AudioContext||window.webkitAudioContext;if(!AC)return;
  try{if(!S.ctx){S.ctx=new AC();S.ch=chain(S.ctx,S.ctx.destination,vol||S.vol);}S.ctx.resume&&S.ctx.resume();S.on=true;S.next=0;S.timer=setInterval(tick,400);tick();}catch(e){S.on=false;}},
 stop:function(){S.on=false;clearInterval(S.timer);if(S.ctx){try{S.ctx.close();}catch(e){}S.ctx=null;S.ch=null;}},
 state:function(){return {on:S.on,mode:S.mode,t:S.ctx&&S.ctx.currentTime};}};
})();
