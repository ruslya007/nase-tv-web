/* ===== Hokej live – fyzikální simulace zápasu, oba týmy řídí algoritmus =====
   Vymyšlené kluby z Naší hokejové ligy. Žádní živí hráči, žádné sázky, žádné cizí značky ani hráči.
   Deterministické: zápas je dán jen časem (každých 20 minut nový), všichni diváci vidí totéž.
   Rozměry: kluziště 60 × 26 m, brankoviště 1,83 m, bruslař max. 8,5 m/s, střela 22–30 m/s. */
var HKSIM=(function(){
var W=60,H=26,GL=3.4,GW=1.83,CY=13,DT=1/60,PRE=30,PER=300,INTM=30,OTL=120,CYC=1200;
function rng(seed){var s=seed>>>0;return function(){s=(s+0x6D2B79F5)>>>0;var t=s;t=Math.imul(t^t>>>15,t|1);t^=t+Math.imul(t^t>>>7,t|61);return((t^t>>>14)>>>0)/4294967296;};}
function gauss(r){var u=0,v=0;while(!u)u=r();v=r();return Math.sqrt(-2*Math.log(u))*Math.cos(6.2831853*v);}
function clamp(v,a,b){return v<a?a:v>b?b:v;}
function dist(a,b){return Math.hypot(a.x-b.x,a.y-b.y);}
var VMAX=8.5,ACC=15,CR=8;
function create(idx,CL,roster){
  var r=rng(idx*7919+13),a=Math.floor(r()*CL.length),b;do{b=Math.floor(r()*CL.length);}while(b===a);
  var G={idx:idx,r:rng(idx*104729+7),clubs:[a,b],sc:[0,0],sh:[0,0],ph:"pre",pt:0,per:0,t:0,ev:[],msg:"",msgT:0,carrier:null,lockT:0,shootout:null,done:false,flash:0,faceoff:0,
    puck:{x:W/2,y:CY,vx:0,vy:0,shot:null,last:-1,tgt:null}};
  G.pl=[];
  for(var tm=0;tm<2;tm++){var R=roster(G.clubs[tm]),gs=R.filter(function(p){return p.pos==="G";}),ds=R.filter(function(p){return p.pos==="D";}),fs=R.filter(function(p){return p.pos==="F";});
    var set=[gs[0],ds[0],ds[1],fs[0],fs[1],fs[2]],roles=["G","D","D","C","L","R"];
    set.forEach(function(p,i){G.pl.push({tm:tm,i:i,role:roles[i],no:p.no,n:p.n,x:W/2,y:CY,vx:0,vy:0,tx:W/2,ty:CY,think:0,sk:0.9+0.2*G.r(),face:tm?-1:1});});}
  G.skill=[0.92+G.r()*0.16,0.92+G.r()*0.16];
  setFace(G);return G;}
function dirOf(G,tm){var p=G.per<1?1:G.per;var d=(p%2===1)?1:-1;return tm===0?d:-d;}
function goalX(G,tm,own){var d=dirOf(G,tm);var ownX=d>0?GL:W-GL;return own?ownX:(d>0?W-GL:GL);}
function uOf(G,tm,x){return (x-goalX(G,tm,true))*dirOf(G,tm);} /* 0 = vlastní brankoviště, ~53 = soupeřovo */
function xOf(G,tm,u){return goalX(G,tm,true)+dirOf(G,tm)*u;}
function setFace(G){ /* postavení před vhazováním */
  G.pl.forEach(function(p){var d=dirOf(G,p.tm),spots={G:[1.3,0],D:[16,5],C:[27,1.5],L:[24,-7],R:[24,7]},s=spots[p.role];var sy=s[1];if(p.role==="D")sy=(p.i===1?-1:1)*5;
    p.x=xOf(G,p.tm,s[0]);p.y=CY+sy*(p.tm?1:1);p.vx=p.vy=0;});
  var P=G.puck;P.x=W/2;P.y=CY;P.vx=P.vy=0;P.shot=null;G.carrier=null;G.lockT=0.8;G.faceoff=1.2;}
function sk(G,tm){return G.pl.filter(function(p){return p.tm===tm&&p.role!=="G";});}
function goalie(G,tm){return G.pl[tm*6];}
function msg(G,s,hold){G.msg=s;G.msgT=hold||4;}
function clockTxt(G){if(G.ph==="pre")return "před zápasem";if(G.ph==="end")return "konec";if(G.ph==="i1"||G.ph==="i2")return "přestávka";
  if(G.ph==="ot"){var rem=Math.max(0,(OTL-G.pt)/OTL*300);return mm(rem);}return mm(Math.max(0,(PER-G.pt)/PER*1200));}
function mm(s){s=Math.ceil(s);return Math.floor(s/60)+":"+("0"+(s%60)).slice(-2);}
function perTxt(G){return {pre:"před zápasem",p1:"1. třetina",i1:"přestávka",p2:"2. třetina",i2:"přestávka",p3:"3. třetina",ot:"prodloužení",end:G.shootout?"po nájezdech":"konec zápasu"}[G.ph];}
function minute(G){var base=G.per>=1&&G.per<=3?(G.per-1)*20+Math.min(20,G.pt/PER*20):(G.per===4?60+G.pt/OTL*5:0);return Math.floor(base)+1;}
function nm(G,p){return "#"+p.no+" "+p.n+" ("+G.CLN[p.tm]+")";}
function step(G,CL){
  var r=G.r;G.t+=DT;G.pt+=DT;G.flash=Math.max(0,G.flash-DT);if(G.msgT>0){G.msgT-=DT;if(G.msgT<=0)G.msg="";}
  /* fáze */
  var ph=G.ph;
  if(ph==="pre"&&G.pt>=PRE){G.ph="p1";G.per=1;G.pt=0;setFace(G);msg(G,"Začíná zápas!");}
  else if(ph==="p1"&&G.pt>=PER){G.ph="i1";G.pt=0;msg(G,"Konec 1. třetiny "+G.sc[0]+":"+G.sc[1],8);G.ev.push({m:20,t:"Konec 1. třetiny "+G.sc[0]+":"+G.sc[1]});}
  else if(ph==="i1"&&G.pt>=INTM){G.ph="p2";G.per=2;G.pt=0;setFace(G);msg(G,"Začíná 2. třetina");}
  else if(ph==="p2"&&G.pt>=PER){G.ph="i2";G.pt=0;msg(G,"Konec 2. třetiny "+G.sc[0]+":"+G.sc[1],8);G.ev.push({m:40,t:"Konec 2. třetiny "+G.sc[0]+":"+G.sc[1]});}
  else if(ph==="i2"&&G.pt>=INTM){G.ph="p3";G.per=3;G.pt=0;setFace(G);msg(G,"Začíná 3. třetina");}
  else if(ph==="p3"&&G.pt>=PER){if(G.sc[0]===G.sc[1]){G.ph="ot";G.per=4;G.pt=0;setFace(G);msg(G,"Prodloužení – kdo dá gól, vyhrává",6);}else finish(G);}
  else if(ph==="ot"&&G.pt>=OTL){G.shootout=r()<0.5?0:1;G.sc[G.shootout]++;finish(G,true);}
  if(G.ph==="pre"||G.ph==="i1"||G.ph==="i2"||G.ph==="end"){ambient(G);return;}
  if(G.faceoff>0){G.faceoff-=DT;if(G.faceoff<=0){var t0=r()<0.5?0:1,c=sk(G,t0).filter(function(p){return p.role==="C";})[0];G.puck.vx=(r()-0.5)*3+dirOf(G,t0)*2;G.puck.vy=(r()-0.5)*3;}else{return;}}
  play(G,CL);}
function finish(G,so){G.ph="end";G.pt=0;G.done=true;var w=G.sc[0]>G.sc[1]?0:1;msg(G,"Konec zápasu. Vítězí "+G.CLN[w]+" "+Math.max(G.sc[0],G.sc[1])+":"+Math.min(G.sc[0],G.sc[1])+(so?" po nájezdech":G.per===4?" po prodloužení":""),30);
  G.ev.push({m:60,t:"Konec zápasu "+G.sc[0]+":"+G.sc[1]+(so?" (nájezdy)":G.per===4?" (prodloužení)":"")});}
function ambient(G){ /* bruslení naprázdno při přestávce */
  G.pl.forEach(function(p){var a=G.t*0.4+p.i+p.tm*3;p.tx=W/2+Math.cos(a)*(8+p.i*2.5)*(p.tm?-1:1)+ (p.tm?8:-8);p.ty=CY+Math.sin(a*1.3)*(5+p.i);move(p,p.tx,p.ty,0.35);});}
function move(p,tx,ty,k){ /* zrychlení k cílové rychlosti (setrvačnost, bruslařský oblouk) */
  var dx=tx-p.x,dy=ty-p.y,d=Math.hypot(dx,dy)||1,v=Math.min(VMAX*p.sk*(k||1),d*3.2),wx=dx/d*v,wy=dy/d*v;
  var ax=wx-p.vx,ay=wy-p.vy,al=Math.hypot(ax,ay),mx=ACC*DT;if(al>mx){ax*=mx/al;ay*=mx/al;}
  p.vx+=ax;p.vy+=ay;p.x+=p.vx*DT;p.y+=p.vy*DT;wall(p,0.6);}
function wall(o,m,bounce){
  var x=o.x,y=o.y,hit=false;
  if(x<m){o.x=m;if(bounce)o.vx=Math.abs(o.vx)*0.7;hit=true;}if(x>W-m){o.x=W-m;if(bounce)o.vx=-Math.abs(o.vx)*0.7;hit=true;}
  if(y<m){o.y=m;if(bounce)o.vy=Math.abs(o.vy)*0.7;hit=true;}if(y>H-m){o.y=H-m;if(bounce)o.vy=-Math.abs(o.vy)*0.7;hit=true;}
  var cx=o.x<CR?CR:o.x>W-CR?W-CR:null,cy=o.y<CR?CR:o.y>H-CR?H-CR:null;
  if(cx!==null&&cy!==null){var dx=o.x-cx,dy=o.y-cy,d=Math.hypot(dx,dy),R=CR-m;if(d>R){var nx=dx/d,ny=dy/d;o.x=cx+nx*R;o.y=cy+ny*R;if(bounce){var vn=o.vx*nx+o.vy*ny;if(vn>0){o.vx-=1.7*vn*nx;o.vy-=1.7*vn*ny;}}hit=true;}}
  return hit;}
function play(G,CL){
  var r=G.r,P=G.puck,i,j,p,q;
  /* kdo má puk */
  var car=G.carrier;
  if(car){ /* puk u hole */
    var ux=car.vx,uy=car.vy,ul=Math.hypot(ux,uy);if(ul<0.5){ux=car.face;uy=0;ul=1;}
    var fx=ux/ul,fy=uy/ul;car.face=fx>0?1:-1;P.x=car.x+fx*0.9;P.y=car.y+fy*0.9;P.vx=car.vx;P.vy=car.vy;
    /* odebrání puku soupeřem */
    var opp=sk(G,1-car.tm),pr=0;for(i=0;i<opp.length;i++){var d=dist(opp[i],car);if(d<1.35){pr++;if(r()<0.0065*opp[i].sk*(1.7-G.skill[car.tm]*0.5)*(1+Math.hypot(opp[i].vx-car.vx,opp[i].vy-car.vy)/10)){var ob=opp[i];steal(G,ob,car);car=G.carrier;break;}}}
  }
  if(!G.carrier){ /* volný puk */
    P.x+=P.vx*DT;P.y+=P.vy*DT;var sp=Math.hypot(P.vx,P.vy),fr=Math.max(0,1-(P.shot?0.15:0.55)*DT);P.vx*=fr;P.vy*=fr;
    /* branka? */
    var gx=[goalX(G,0,false),goalX(G,1,false)];
    for(i=0;i<2;i++){var line=gx[i],d=dirOf(G,i); /* tým i střílí na gx[i] */
      var prev=P.x-P.vx*DT;if((prev-line)*(P.x-line)<=0&&P.vx!==0&&((d>0&&P.vx>0)||(d<0&&P.vx<0))&&P.shot&&P.shot.tm===i){
        var t=(line-prev)/(P.x-prev||1),yc=P.y-P.vy*DT*(1-t)+0;yc=P.y-P.vy*DT*(1-t);
        if(Math.abs(yc-CY)<GW/2){var gk=goalie(G,1-i);var reach=0.50+0.28*G.skill[1-i]+Math.max(0,(26-sp))*0.012;
          if(Math.abs(gk.y-yc)<reach&&r()<0.97){save(G,i,gk);}else goal(G,i);return;}
        else{P.shot=null;if(Math.abs(yc-CY)<GW/2+0.25){msg(G,"Do tyčky!",2.2);P.vx*=-0.4;}}}}
    var hb=wall(P,0.15,true);if(hb)P.shot=P.shot&&Math.hypot(P.vx,P.vy)>12?P.shot:null;
    if(sp<4)P.shot=null;
    G.lockT=Math.max(0,G.lockT-DT);
    /* sebrání volného puku */
    if(G.lockT<=0||(P.last!==null&&false)){var best=null,bd=1.25;for(i=0;i<12;i++){p=G.pl[i];if(p.role==="G"&&(!P.shot||P.shot.tm===p.tm))continue;
      if(p.role==="G"&&dist(p,P)>1)continue;if(P.shot&&P.shot.tm!==p.tm&&p.role!=="G"&&r()>0.04)continue;
      var d2=dist(p,P);if(d2<bd&&(sp<13||p.role==="G")){bd=d2;best=p;}}
      if(best&&sp<20){take(G,best);}}
  }
  /* AI hráčů */
  for(i=0;i<12;i++){p=G.pl[i];if(p.role==="G")continue;ai(G,p);}
  for(var tm=0;tm<2;tm++)goalAI(G,tm);
  /* odpuzování */
  for(i=0;i<12;i++)for(j=i+1;j<12;j++){var a=G.pl[i],b=G.pl[j],dx=a.x-b.x,dy=a.y-b.y,d=Math.hypot(dx,dy);if(d<0.9&&d>0.001){var f=(0.9-d)*0.5;a.x+=dx/d*f;a.y+=dy/d*f;b.x-=dx/d*f;b.y-=dy/d*f;}}
}
function steal(G,ob,car){G.carrier=ob;G.puck.last=ob.tm;ob.think=0.25;msg(G,"Puk bere "+nm(G,ob),1.6);}
function take(G,p){var P=G.puck;if(G.carrier!==p&&P.last!==p.tm&&Math.hypot(P.vx,P.vy)>8){G.ev.length=G.ev.length;}G.carrier=p;P.last=p.tm;P.shot=null;p.think=0.15;}
function save(G,tm,gk){var P=G.puck;P.shot=null;G.carrier=null;G.lockT=0.5;var a=(G.r()-0.5)*1.6;P.vx=-dirOf(G,tm)*(2+G.r()*5);P.vy=a*6;P.last=1-tm;P.x+=P.vx>0?0.3:-0.3;
  msg(G,"Zákrok! "+nm(G,gk),2.2);}
function goal(G,tm){var P=G.puck,sc=P.shot&&P.shot.p?P.shot.p:null;G.sc[tm]++;G.flash=2.5;var m=minute(G);
  var who=sc?nm(G,sc):G.CLN[tm];var t="Gól! "+G.sc[0]+":"+G.sc[1]+" – "+who+(G.per===4?" (prodloužení)":"");
  G.ev.push({m:m,t:m+". min  "+t,tm:tm});msg(G,t,6);P.shot=null;G.carrier=null;
  if(G.per===4){finish(G);return;}
  setFace(G);G.faceoff=4;P.x=W/2;P.y=CY;}
function shoot(G,p){var r=G.r,P=G.puck,tm=p.tm,d=dirOf(G,tm),gx=goalX(G,tm,false);
  var dd=Math.hypot(gx-p.x,CY-p.y),aim=(r()-0.5)*(GW-0.3),sg=0.6+dd*0.05+(1.2-G.skill[tm])*0.5,err=gauss(r)*sg;
  var ty=CY+aim+err,sp=22+r()*8;var dx=gx-p.x,dy=ty-p.y,l=Math.hypot(dx,dy)||1;
  /* ostré úhly – střela na krátkou stranu nemíří přes brankoviště čtyřikrát tak často */
  G.carrier=null;P.x=p.x+dx/l*0.9;P.y=p.y+dy/l*0.9;P.vx=dx/l*sp;P.vy=dy/l*sp;P.shot={tm:tm,p:p};P.last=tm;G.lockT=0.35;p.think=0.8;
  G.sh[tm]++;G.shotsAttempt=(G.shotsAttempt||0)+1;
  if(r()<0.55)msg(G,"Střela! "+nm(G,p),1.2);}
function pass(G,p,q){var r=G.r,P=G.puck,t=0.35+dist(p,q)/40,tx=q.x+q.vx*t+(r()-0.5)*1.4,ty=q.y+q.vy*t+(r()-0.5)*1.4;
  var dx=tx-p.x,dy=ty-p.y,l=Math.hypot(dx,dy)||1,sp=Math.min(24,12+l*0.8);
  G.carrier=null;P.x=p.x+dx/l*0.9;P.y=p.y+dy/l*0.9;P.vx=dx/l*sp;P.vy=dy/l*sp;P.shot=null;P.last=p.tm;G.lockT=0.22;p.think=0.7;q.think=0;p.passTo=q;}
function ai(G,p){
  var r=G.r,P=G.puck,tm=p.tm,d=dirOf(G,tm),myU=uOf(G,tm,p.x),pu=uOf(G,tm,P.x),has=G.carrier&&G.carrier.tm===tm,opHas=G.carrier&&G.carrier.tm!==tm;
  var mates=sk(G,tm),opps=sk(G,1-tm),tx,ty,k=1;
  p.think-=DT;
  if(G.carrier===p){ /* nositel puku */
    var gx=goalX(G,tm,false),dg=Math.hypot(gx-p.x,CY-p.y),near=null,nd=99;
    for(var i=0;i<opps.length;i++){var dd=dist(opps[i],p);if(dd<nd){nd=dd;near=opps[i];}}
    if(p.think<=0){p.think=0.22;
      var inZone=(gx-p.x)*d>0&&dg<19;
      if(inZone&&((dg<9&&r()<0.09)||(nd>2.5&&r()<0.045)||(nd<2&&r()<0.03)||(dg<14&&r()<0.03))){shoot(G,p);return;}
      /* přihrávka */
      var bq=null,bs=-99;
      mates.forEach(function(q){if(q===p)return;var mind=99;opps.forEach(function(o){var dd=Math.min(dist(o,q),segD(o,p,q)*1.5);if(dd<mind)mind=dd;});
        var prog=(uOf(G,tm,q.x)-myU),s=Math.min(mind,6)*1.2+prog*0.35-dist(p,q)*0.05+r()*1.5;if(mind>2.2&&s>bs){bs=s;bq=q;}});
      var press=nd<3.2;
      if(bq&&((press&&r()<0.55)||(bs>5.5&&r()<0.20)||(r()<0.045))){pass(G,p,bq);return;}
    }
    /* vedení: k brance, vyhýbání obránci */
    var gx2=gx-d*3,gy2=CY+(p.y>CY?3:-3)*(dg<14?0.3:1);
    tx=gx2;ty=dg>18?CY+(p.y-CY)*0.6:CY+(p.y>CY?1:-1)*2.5;
    if(near&&nd<4){var ax=p.x-near.x,ay=p.y-near.y,al=Math.hypot(ax,ay)||1;tx+=ax/al*5;ty+=ay/al*5;}
    ty=clamp(ty,2,H-2);
    /* vlastní brankoviště se nenabíhá zpět */
    move(p,tx,ty,0.95);p.tx=tx;p.ty=ty;return;}
  /* bez puku */
  var role=p.role,pl=G.puck;
  if(has){ /* útok */
    var base=clamp(pu,8,52);
    if(role==="D"){tx=xOf(G,tm,clamp(pu-9,13,40));ty=CY+(p.i===1?-1:1)*(6+Math.sin(G.t*0.7+p.i)*1.2);}
    else if(role==="C"){tx=xOf(G,tm,clamp(pu+7,18,50));ty=CY+Math.sin(G.t*0.9+p.tm)*3.5;}
    else{tx=xOf(G,tm,clamp(pu+4,18,49));ty=CY+(role==="L"?-1:1)*(8+Math.sin(G.t*0.6+p.i)*1.5);}
    /* otevřít se k nositeli, pokud je pod tlakem */
    if(p.passTo===undefined){}
  }
  else if(opHas){ /* obrana */
    var holder=G.carrier,gxo=goalX(G,tm,true);
    /* nejbližší tlačí na nositele */
    var cand=mates.slice().sort(function(a,b){return dist(a,holder)-dist(b,holder);});
    if(cand[0]===p||(cand[1]===p&&dist(p,holder)<7&&r()<0.8)){tx=holder.x+holder.vx*0.3;ty=holder.y+holder.vy*0.3;k=1.0;}
    else{ /* hlídání soupeře na straně branky */
      var ho=opps.filter(function(o){return o!==holder;}),idx=Math.max(0,mates.indexOf(p));
      var mk=ho.slice().sort(function(a,b){return dist(a,p)-dist(b,p);})[0]||holder;
      if(role==="D"){tx=mk.x+(gxo-mk.x)*0.35;ty=mk.y+(CY-mk.y)*0.35;}
      else{tx=mk.x+(gxo-mk.x)*0.22;ty=mk.y+(CY-mk.y)*0.22;}
      /* nehrát hlouběji než k vlastní modré čáře při puku daleko */
      var mu=uOf(G,tm,tx);if(role==="D")tx=xOf(G,tm,clamp(mu,4,38));
    }
  }
  else{ /* volný puk – nejbližší z každého týmu jde pro něj */
    var ex=P.x+P.vx*0.25,ey=P.y+P.vy*0.25,c2=mates.slice().sort(function(a,b){return dist(a,P)-dist(b,P);});
    if(c2[0]===p||(p.passTo===undefined&&false)){tx=ex;ty=ey;}
    else{var sw=(G.puck.last===tm);if(role==="D"){tx=xOf(G,tm,clamp(pu-8*(sw?1:-0.2),8,38));ty=CY+(p.i===1?-1:1)*6;}
      else{tx=xOf(G,tm,clamp(pu+(sw?5:-2),12,48));ty=CY+(role==="L"?-1:role==="R"?1:0)*7;}}
    if(p.passTo===p){}
  }
  /* příjemce přihrávky jde přímo pro puk */
  var pq=G.puck.last===tm&&!G.carrier&&!G.puck.shot&&Math.hypot(G.puck.vx,G.puck.vy)>5;
  if(pq){var best=mates.slice().sort(function(a,b){return distToTraj(P,a)-distToTraj(P,b);})[0];if(best===p){tx=P.x+P.vx*0.3;ty=P.y+P.vy*0.3;k=1;}}
  ty=clamp(ty,1.5,H-1.5);tx=clamp(tx,1.5,W-1.5);p.tx=tx;p.ty=ty;move(p,tx,ty,k);}
function distToTraj(P,a){var vl=Math.hypot(P.vx,P.vy)||1,dx=a.x-P.x,dy=a.y-P.y,t=(dx*P.vx+dy*P.vy)/vl;if(t<0)return 99;return Math.abs((dx*P.vy-dy*P.vx)/vl)+t*0.05;}
function segD(o,a,b){var dx=b.x-a.x,dy=b.y-a.y,l2=dx*dx+dy*dy||1,t=clamp(((o.x-a.x)*dx+(o.y-a.y)*dy)/l2,0,1);return Math.hypot(o.x-(a.x+t*dx),o.y-(a.y+t*dy));}
function goalAI(G,tm){var g=goalie(G,tm),P=G.puck,gx=goalX(G,tm,true),d=dirOf(G,tm),sx=gx+d*(1.0+Math.min(2,Math.max(0,(Math.hypot(P.x-gx,P.y-CY)-6)*0.08)));
  var ty=CY+clamp((P.y+P.vy*0.12-CY)*0.55,-1.7,1.7);
  /* střela: sleduje trajektorii */
  if(P.shot&&P.shot.tm!==tm&&Math.abs(P.vx)>1){var t=(gx-P.x)/P.vx;if(t>0&&t<1.5)ty=CY+clamp((P.y+P.vy*t-CY)*0.92,-1.5,1.5);}
  var dy=ty-g.y,dxx=sx-g.x;var mx=(P.shot&&P.shot.tm!==tm?7.2:4)*DT*G.skill[tm];
  var l=Math.hypot(dxx,dy);if(l>mx){dxx*=mx/l;dy*=mx/l;}g.x+=dxx;g.y+=dy;g.vx=dxx/DT;g.vy=dy/DT;
  if(G.carrier&&G.carrier===g){/* brankář vyhodí puk */G.carrier=null;}}
/* ---------- veřejné rozhraní ---------- */
function stepTo(G,CL,tSec){while(G.t<tSec-DT/2)step(G,CL);}
function make(idxNow,CL,HK){var G=create(idxNow,CL,function(ci){return HK.roster("sim",ci).L;});G.CLN=[CL[G.clubs[0]].nick,CL[G.clubs[1]].nick];G.CL=CL;return G;}
function idxAt(ms){return Math.floor(ms/1000/CYC);}
function secAt(ms){return (ms/1000)%CYC;}
/* ---------- kreslení ---------- */
function mount(host,HK,opt){
  var CL=HK.CL,cv=document.createElement("canvas"),ctx,G,idx=-1,acc=0,last=0,raf=0,stopped=false,wide=1600,hi=wide*9/16,sc=1,sw=0;
  cv.width=1600;cv.height=900;cv.style.cssText="width:100%;height:100%;display:block;background:#0b1020";cv.setAttribute("role","img");cv.setAttribute("aria-label","Živý simulovaný hokejový zápas, oba týmy řídí algoritmus");host.appendChild(cv);ctx=cv.getContext("2d");
  var RX=40,RW=1520,RS=RW/W,RY=(900-H*RS)/2+10;if(RY<150)RY=150;var RH=H*RS;
  function X(x){return RX+x*RS;}function Y(y){return RY+y*RS;}
  function load(ms){idx=idxAt(ms);G=make(idx,CL,HK);var tg=secAt(ms);var guard=0;stepTo(G,CL,tg);}
  function rink(){ctx.fillStyle="#0b1020";ctx.fillRect(0,0,1600,900);
    ctx.save();rr(X(0)-6,Y(0)-6,RW+12,RH+12,CR*RS+6);ctx.fillStyle="#9aa6bd";ctx.fill();rr(X(0),Y(0),RW,RH,CR*RS);ctx.fillStyle="#eaf4ff";ctx.fill();ctx.clip();
    var g=ctx.createLinearGradient(0,Y(0),0,Y(H));g.addColorStop(0,"#dcecfa");g.addColorStop(0.5,"#f4fbff");g.addColorStop(1,"#d6e7f6");ctx.fillStyle=g;ctx.fillRect(X(0),Y(0),RW,RH);
    ctx.lineWidth=3;ctx.strokeStyle="rgba(200,30,40,.85)";ln(W/2,0,W/2,H);ctx.setLineDash([10,7]);ctx.lineWidth=8;ctx.strokeStyle="rgba(255,255,255,.7)";ln(W/2,0,W/2,H);ctx.setLineDash([]);
    ctx.lineWidth=7;ctx.strokeStyle="rgba(40,90,200,.8)";ln(22.9,0,22.9,H);ln(W-22.9,0,W-22.9,H);
    ctx.lineWidth=3;ctx.strokeStyle="rgba(200,30,40,.85)";ln(GL,0,GL,H);ln(W-GL,0,W-GL,H);
    ctx.lineWidth=3;ctx.strokeStyle="rgba(40,90,200,.8)";circ(W/2,CY,4.5);[[GL+6.1,CY-6.7],[GL+6.1,CY+6.7],[W-GL-6.1,CY-6.7],[W-GL-6.1,CY+6.7]].forEach(function(c){ctx.strokeStyle="rgba(200,30,40,.8)";circ(c[0],c[1],4.5);});
    ctx.fillStyle="rgba(40,90,200,.8)";dot(W/2,CY,0.4);[[22.9+3,CY-6.7],[22.9+3,CY+6.7],[W-22.9-3,CY-6.7],[W-22.9-3,CY+6.7]].forEach(function(c){dot(c[0],c[1],0.3);});
    /* branky */
    [[GL,1],[W-GL,-1]].forEach(function(a){ctx.fillStyle="rgba(120,170,230,.45)";var cx=a[0],s=a[1];ctx.beginPath();ctx.moveTo(X(cx),Y(CY-1.8));ctx.arc(X(cx),Y(CY),1.8*RS,-Math.PI/2*s+(s>0?0:0),Math.PI/2*s,s<0);ctx.closePath();ctx.fill();
      ctx.lineWidth=5;ctx.strokeStyle="#c0392b";ctx.strokeRect(X(cx)-(s>0?1.1*RS:0),Y(CY-GW/2),1.1*RS,GW*RS);ctx.fillStyle="rgba(255,255,255,.35)";ctx.fillRect(X(cx)-(s>0?1.1*RS:0),Y(CY-GW/2),1.1*RS,GW*RS);});
    ctx.restore();}
  function rr(x,y,w,h,r){ctx.beginPath();ctx.moveTo(x+r,y);ctx.arcTo(x+w,y,x+w,y+h,r);ctx.arcTo(x+w,y+h,x,y+h,r);ctx.arcTo(x,y+h,x,y,r);ctx.arcTo(x,y,x+w,y,r);ctx.closePath();}
  function ln(a,b,c,d){ctx.beginPath();ctx.moveTo(X(a),Y(b));ctx.lineTo(X(c),Y(d));ctx.stroke();}
  function circ(x,y,r){ctx.beginPath();ctx.arc(X(x),Y(y),r*RS,0,6.2832);ctx.stroke();}
  function dot(x,y,r){ctx.beginPath();ctx.arc(X(x),Y(y),r*RS,0,6.2832);ctx.fill();}
  function txt(s,x,y,size,col,al,wt){ctx.font=(wt||"700")+" "+size+"px system-ui,sans-serif";ctx.fillStyle=col;ctx.textAlign=al||"left";ctx.textBaseline="middle";ctx.fillText(s,x,y);}
  function lum(c){var n=parseInt(c.slice(1),16);return ((n>>16&255)*0.3+(n>>8&255)*0.59+(n&255)*0.11);}
  function draw(){
    rink();
    var col=[CL[G.clubs[0]].c,CL[G.clubs[1]].c];
    /* stíny + hráči */
    G.pl.forEach(function(p){var c=col[p.tm][0],c2=col[p.tm][1];var x=X(p.x),y=Y(p.y),rad=(p.role==="G"?0.75:0.62)*RS;
      ctx.fillStyle="rgba(20,40,80,.22)";ctx.beginPath();ctx.ellipse(x+3,y+rad*0.8,rad*1.0,rad*0.45,0,0,6.2832);ctx.fill();
      var ang=Math.atan2(p.vy||0.001,p.vx||p.face);if(p.role!=="G"){ctx.strokeStyle="#5b4630";ctx.lineWidth=4;ctx.beginPath();var sa=ang+0.5;ctx.moveTo(x+Math.cos(sa)*rad*0.6,y+Math.sin(sa)*rad*0.6);ctx.lineTo(x+Math.cos(sa)*rad*1.9,y+Math.sin(sa)*rad*1.9);ctx.stroke();}
      ctx.fillStyle=c;ctx.beginPath();ctx.ellipse(x,y,rad*1.05,rad*0.85,ang,0,6.2832);ctx.fill();ctx.lineWidth=3;ctx.strokeStyle=c2;ctx.stroke();
      ctx.fillStyle=p.role==="G"?c2:"#f1d2b5";ctx.beginPath();ctx.arc(x+Math.cos(ang)*rad*0.25,y+Math.sin(ang)*rad*0.25,rad*0.42,0,6.2832);ctx.fill();
      if(G.carrier===p){ctx.strokeStyle="#ffd34a";ctx.lineWidth=3;ctx.beginPath();ctx.arc(x,y,rad*1.5,0,6.2832);ctx.stroke();}
      txt(String(p.no),x,y-rad*1.55,16,"#0b1020","center","800");});
    /* puk */
    var P=G.puck;ctx.fillStyle="#111";ctx.beginPath();ctx.arc(X(P.x),Y(P.y),0.2*RS+1.5,0,6.2832);ctx.fill();
    if(Math.hypot(P.vx,P.vy)>12){ctx.strokeStyle="rgba(20,20,40,.35)";ctx.lineWidth=4;ctx.beginPath();ctx.moveTo(X(P.x),Y(P.y));ctx.lineTo(X(P.x-P.vx*0.05),Y(P.y-P.vy*0.05));ctx.stroke();}
    /* tabule */
    var bx=800;ctx.fillStyle="rgba(8,14,34,.94)";rr(bx-420,18,840,98,18);ctx.fill();
    function sw(tm,x,al){var c=col[tm];ctx.fillStyle=c[0];rr(x-(al==="right"?0:0),30,14,74,6);}
    ctx.fillStyle=col[0][0];ctx.fillRect(bx-405,32,12,70);ctx.fillStyle=col[0][1];ctx.fillRect(bx-393,32,6,70);
    ctx.fillStyle=col[1][0];ctx.fillRect(bx+393,32,12,70);ctx.fillStyle=col[1][1];ctx.fillRect(bx+387,32,6,70);
    txt(G.CLN[0].toUpperCase(),bx-370,52,34,"#fff","left","800");txt(CL[G.clubs[0]].town,bx-370,86,20,"#9fb0d0","left","600");
    txt(G.CLN[1].toUpperCase(),bx+370,52,34,"#fff","right","800");txt(CL[G.clubs[1]].town,bx+370,86,20,"#9fb0d0","right","600");
    txt(String(G.sc[0]),bx-110,66,70,"#ffd34a","center","900");txt(String(G.sc[1]),bx+110,66,70,"#ffd34a","center","900");txt(":",bx,64,56,"#fff","center","800");
    txt(clockTxt(G),bx,40,30,"#fff","center","800");txt(perTxt(G),bx,94,20,"#9fb0d0","center","600");
    txt("Střely "+G.sh[0]+" : "+G.sh[1],bx-230,100,16,"#7f93bd","center","600");
    /* hláška */
    if(G.msg){var w=Math.min(1400,ctx.measureText(G.msg).width+70);ctx.font="800 34px system-ui,sans-serif";w=Math.min(1450,ctx.measureText(G.msg).width+80);ctx.fillStyle=G.flash>0?"rgba(214,40,57,.95)":"rgba(8,14,34,.88)";rr(800-w/2,RY+RH+10,w,52,14);ctx.fill();txt(G.msg,800,RY+RH+36,30,"#fff","center","800");}
    if(G.flash>0){ctx.fillStyle="rgba(255,255,255,"+(0.25*Math.min(1,G.flash)*Math.abs(Math.sin(G.flash*9)))+")";ctx.fillRect(0,0,1600,900);}
    /* označení */
    txt("VYMYŠLENÁ LIGA · ZÁPAS ŘÍDÍ ALGORITMUS, NE HRÁČI · BEZ SÁZEK",800,884,16,"#7f93bd","center","700");
    /* poslední události */
    var evs=G.ev.filter(function(e){return e.tm!==undefined;}).slice(-3);evs.forEach(function(e,i){txt(e.t,RX+4,RY+RH+86+i*24,19,"#c8d4ee","left","600");});
  }
  function frame(ts){if(stopped)return;var ms=Date.now(),ix=idxAt(ms);if(ix!==idx)load(ms);var tg=secAt(ms);
    /* při velkém skoku (karta na pozadí) dožene; jinak plynule */
    if(tg-G.t>3||tg<G.t-3){load(ms);}else{var n=0;while(G.t<tg&&n<400){step(G,CL);n++;}}
    draw();raf=requestAnimationFrame(frame);}
  load(Date.now());raf=requestAnimationFrame(frame);
  return {stop:function(){stopped=true;cancelAnimationFrame(raf);if(cv.parentNode)cv.parentNode.removeChild(cv);},canvas:cv,state:function(){return G;}};}
return {create:create,step:step,make:make,mount:mount,core:{rng:rng,PER:PER,PRE:PRE,INTM:INTM,OTL:OTL,CYC:CYC,idxAt:idxAt,secAt:secAt}};
})();
if(typeof module!=="undefined")module.exports=HKSIM;
