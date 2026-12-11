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
    set.forEach(function(p,i){G.pl.push({tm:tm,i:i,role:roles[i],no:p.no,n:p.n,x:W/2,y:CY,vx:0,vy:0,tx:W/2,ty:CY,think:0,a:p,sk:0.88+0.24*clamp(((p.rych||60)-45)/45,0,1),face:tm?-1:1});});}
  G.skill=[1,1];G.log=[];G.cur=null;G.eps=[];G.mv=[];G.lastCmd=[-99,-99];G.coached=false;G.coachAuto=true;G.st=[];G.pend=[];G.anaT=0;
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
  play(G,CL);anaStep(G);}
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
    var opp=sk(G,1-car.tm),pr=0;for(i=0;i<opp.length;i++){var d=dist(opp[i],car);if(d<1.35){pr++;var ps=0.0065*(opp[i].a.def/0.9)*(1.7-clamp(car.a.tech/66,0.7,1.3)*0.5)/clamp(car.a.sila/66,0.7,1.3)*(1+Math.hypot(opp[i].vx-car.vx,opp[i].vy-car.vy)/10);if(r()<ps){var ob=opp[i];dlog(G,'steal',nm(G,ob)+' bere puk '+nm(G,car)+': šance '+(ps*6000).toFixed(0)+' %/s (obrana '+opp[i].a.def.toFixed(2)+', technika nositele '+car.a.tech+', síla '+car.a.sila+')');steal(G,ob,car);car=G.carrier;break;}}}
  }
  if(!G.carrier){ /* volný puk */
    P.x+=P.vx*DT;P.y+=P.vy*DT;var sp=Math.hypot(P.vx,P.vy),fr=Math.max(0,1-(P.shot?0.15:0.55)*DT);P.vx*=fr;P.vy*=fr;
    /* branka? */
    var gx=[goalX(G,0,false),goalX(G,1,false)];
    for(i=0;i<2;i++){var line=gx[i],d=dirOf(G,i); /* tým i střílí na gx[i] */
      var prev=P.x-P.vx*DT;if((prev-line)*(P.x-line)<=0&&P.vx!==0&&((d>0&&P.vx>0)||(d<0&&P.vx<0))&&P.shot&&P.shot.tm===i){
        var t=(line-prev)/(P.x-prev||1),yc=P.y-P.vy*DT*(1-t)+0;yc=P.y-P.vy*DT*(1-t);
        if(Math.abs(yc-CY)<GW/2){var gk=goalie(G,1-i);var gq=gk.a.g/1.06,reach=0.50+0.28*gq+Math.max(0,(26-sp))*0.012,dd0=Math.abs(gk.y-yc),rl=r();
          if(dd0<reach&&rl<0.97){dlog(G,'save','ZÁKROK '+nm(G,gk)+': dosah '+reach.toFixed(2)+' m ≥ vzdálenost od střely '+dd0.toFixed(2)+' m (brankář g='+gk.a.g.toFixed(2)+', rychlost střely '+sp.toFixed(0)+' m/s)');save(G,i,gk);}else{dlog(G,'goal','GÓL: střela mimo dosah '+dd0.toFixed(2)+' m > '+reach.toFixed(2)+' m (brankář g='+gk.a.g.toFixed(2)+')');goal(G,i);}return;}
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
function dlog(G,k,t){G.log.push({t:G.t,k:k,s:t,per:G.per,pt:G.pt});if(G.log.length>40)G.log.shift();}
function steal(G,ob,car){try{anaDec(G,car,'carry',null);}catch(e){}resolvePass(G,ob);G.carrier=ob;G.puck.last=ob.tm;ob.think=0.25;msg(G,"Puk bere "+nm(G,ob),1.6);}
function take(G,p){var P=G.puck;resolvePass(G,p);if(G.carrier!==p&&P.last!==p.tm&&Math.hypot(P.vx,P.vy)>8){G.ev.length=G.ev.length;}G.carrier=p;P.last=p.tm;P.shot=null;p.think=0.15;}
function save(G,tm,gk){var P=G.puck;resolveShot(G,tm,'zákrok brankáře');P.shot=null;G.carrier=null;G.lockT=0.5;var a=(G.r()-0.5)*1.6;P.vx=-dirOf(G,tm)*(2+G.r()*5);P.vy=a*6;P.last=1-tm;P.x+=P.vx>0?0.3:-0.3;
  msg(G,"Zákrok! "+nm(G,gk),2.2);}
function goal(G,tm){resolveShot(G,tm,'GÓL');var P=G.puck,sc=P.shot&&P.shot.p?P.shot.p:null;G.sc[tm]++;G.flash=2.5;var m=minute(G);
  var who=sc?nm(G,sc):G.CLN[tm];var t="Gól! "+G.sc[0]+":"+G.sc[1]+" – "+who+(G.per===4?" (prodloužení)":"");
  G.ev.push({m:m,t:m+". min  "+t,tm:tm});msg(G,t,6);P.shot=null;G.carrier=null;
  if(G.per===4){finish(G);return;}
  setFace(G);G.faceoff=4;P.x=W/2;P.y=CY;}
function shoot(G,p){anaDec(G,p,'shoot',null);var r=G.r,P=G.puck,tm=p.tm,d=dirOf(G,tm),gx=goalX(G,tm,false);
  var dd=Math.hypot(gx-p.x,CY-p.y),aim=(r()-0.5)*(GW-0.3),tq=clamp(p.a.tech/66,0.7,1.3),sg=0.6+dd*0.05+(1.2-tq)*0.5,err=gauss(r)*sg;
  var ty=CY+aim+err,sp=19+p.a.sila/100*9+r()*3;if(G.cur)G.cur.err=err,G.cur.sg=sg;var dx=gx-p.x,dy=ty-p.y,l=Math.hypot(dx,dy)||1;
  /* ostré úhly – střela na krátkou stranu nemíří přes brankoviště čtyřikrát tak často */
  G.carrier=null;P.x=p.x+dx/l*0.9;P.y=p.y+dy/l*0.9;P.vx=dx/l*sp;P.vy=dy/l*sp;P.shot={tm:tm,p:p};P.last=tm;G.lockT=0.35;p.think=0.8;
  G.sh[tm]++;G.shotsAttempt=(G.shotsAttempt||0)+1;
  if(r()<0.55)msg(G,"Střela! "+nm(G,p),1.2);}
function pass(G,p,q){anaDec(G,p,'pass',q);var r=G.r,P=G.puck,kq=clamp(1.8-p.a.tech/66,0.5,1.2),t=0.35+dist(p,q)/40,tx=q.x+q.vx*t+(r()-0.5)*1.6*kq,ty=q.y+q.vy*t+(r()-0.5)*1.6*kq;
  var dx=tx-p.x,dy=ty-p.y,l=Math.hypot(dx,dy)||1,sp=Math.min(24,12+l*0.8);
  G.carrier=null;P.x=p.x+dx/l*0.9;P.y=p.y+dy/l*0.9;P.vx=dx/l*sp;P.vy=dy/l*sp;P.shot=null;P.last=p.tm;G.lockT=0.22;p.think=0.7;q.think=0;p.passTo=q;}
function ai(G,p){
  if(p.cmd&&G.t>=p.cmd.until&&!p.cmd.done)endCmd(G,p);
  var cmk=p.cmd&&G.t<p.cmd.until?p.cmd.k:null;
  var r=G.r,P=G.puck,tm=p.tm,d=dirOf(G,tm),myU=uOf(G,tm,p.x),pu=uOf(G,tm,P.x),has=G.carrier&&G.carrier.tm===tm,opHas=G.carrier&&G.carrier.tm!==tm;
  var mates=sk(G,tm),opps=sk(G,1-tm),tx,ty,k=1;
  p.think-=DT;
  if(G.carrier===p){ /* nositel puku */
    var gx=goalX(G,tm,false),dg=Math.hypot(gx-p.x,CY-p.y),near=null,nd=99;
    for(var i=0;i<opps.length;i++){var dd=dist(opps[i],p);if(dd<nd){nd=dd;near=opps[i];}}
    if(p.think<=0){p.think=0.22;
      var inZone=(gx-p.x)*d>0&&dg<(cmk==='shoot'?25:19),am=clamp(p.a.att,0.4,1.5)*(cmk==='shoot'?2.6:cmk==='pass'?0.35:1);
      var ps=[];if(inZone){if(dg<9)ps.push(["do 9 m od brány",0.09]);if(nd>2.5)ps.push(["volný (soupeř >2,5 m)",0.045]);if(nd<2)ps.push(["pod tlakem (<2 m)",0.03]);if(dg<14)ps.push(["do 14 m od brány",0.03]);if(cmk==="shoot")ps.push(["zákřik trenéra: Střílej!",0.12]);}
      var q0=1;ps.forEach(function(x){q0*=1-Math.min(0.95,x[1]*am);});var pS=1-q0,rS=r();
      var bq=null,bs=-99;
      mates.forEach(function(q){if(q===p)return;var mind=99;opps.forEach(function(o){var dd=Math.min(dist(o,q),segD(o,p,q)*1.5);if(dd<mind)mind=dd;});
        var prog=(uOf(G,tm,q.x)-myU),sc2=Math.min(mind,6)*1.2+prog*0.35-dist(p,q)*0.05+r()*1.5;if(mind>2.2&&sc2>bs){bs=sc2;bq=q;}});
      var press=nd<3.2,pp=[];if(bq){if(press)pp.push(["pod tlakem",0.55]);if(bs>5.5)pp.push(["lepší volný spoluhráč",0.20]);pp.push(["náhodně",0.045]);if(cmk==="pass")pp.push(["zákřik trenéra: Přihraj!",0.55]);}
      var q1=1;pp.forEach(function(x){q1*=1-x[1];});var pP=1-q1,rP=r();
      G.cur={p:p,dg:dg,nd:nd,am:am,ps:ps,pS:pS,rS:rS,pP:pP,rP:rP,pp:pp,bq:bq,bs:bs,t:G.t,dec:"vedení puku"};
      if(rS<pS&&ps.length){G.cur.dec="STŘELA";dlog(G,"shoot",nm(G,p)+" STŘELA: šance "+(pS*100).toFixed(0)+" % (útočnost "+am.toFixed(2)+", brána "+dg.toFixed(1)+" m, soupeř "+nd.toFixed(1)+" m), hod "+(rS*100).toFixed(0));shoot(G,p);return;}
      if(bq&&rP<pP){G.cur.dec="PŘIHRÁVKA";dlog(G,"pass",nm(G,p)+" přihrává na #"+bq.no+": šance "+(pP*100).toFixed(0)+" % (tlak "+nd.toFixed(1)+" m, technika "+p.a.tech+")");pass(G,p,bq);return;}
    }
    /* vedení: k brance, vyhýbání obránci */
    var gx2=gx-d*3,gy2=CY+(p.y>CY?3:-3)*(dg<14?0.3:1);
    tx=gx2;ty=dg>18?CY+(p.y-CY)*0.6:CY+(p.y>CY?1:-1)*2.5;
    if(near&&nd<4){var ax=p.x-near.x,ay=p.y-near.y,al=Math.hypot(ax,ay)||1;tx+=ax/al*5;ty+=ay/al*5;}
    ty=clamp(ty,2,H-2);
    /* vlastní brankoviště se nenabíhá zpět */
    move(p,tx,ty,0.95*(cmk==='fast'?1.15:1));p.tx=tx;p.ty=ty;return;}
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
  var ck=p.cmd&&G.t<p.cmd.until?p.cmd.k:null;
  if(ck==='fast')k*=1.15;
  else if(ck==='hold'){tx=p.cmd.ax;ty=p.cmd.ay;}
  else if(ck==='press'){if(G.carrier&&G.carrier.tm!==tm){tx=G.carrier.x+G.carrier.vx*0.3;ty=G.carrier.y+G.carrier.vy*0.3;k*=1.05;}else if(!G.carrier){tx=P.x+P.vx*0.25;ty=P.y+P.vy*0.25;}}
  else if(ck==='back'){tx=xOf(G,tm,Math.min(myU,14));ty=CY+(p.y-CY)*0.6;}
  ty=clamp(ty,1.5,H-1.5);tx=clamp(tx,1.5,W-1.5);p.tx=tx;p.ty=ty;move(p,tx,ty,k);}
function distToTraj(P,a){var vl=Math.hypot(P.vx,P.vy)||1,dx=a.x-P.x,dy=a.y-P.y,t=(dx*P.vx+dy*P.vy)/vl;if(t<0)return 99;return Math.abs((dx*P.vy-dy*P.vx)/vl)+t*0.05;}
function segD(o,a,b){var dx=b.x-a.x,dy=b.y-a.y,l2=dx*dx+dy*dy||1,t=clamp(((o.x-a.x)*dx+(o.y-a.y)*dy)/l2,0,1);return Math.hypot(o.x-(a.x+t*dx),o.y-(a.y+t*dy));}
function goalAI(G,tm){var g=goalie(G,tm),P=G.puck,gx=goalX(G,tm,true),d=dirOf(G,tm),sx=gx+d*(1.0+Math.min(2,Math.max(0,(Math.hypot(P.x-gx,P.y-CY)-6)*0.08)));
  var ty=CY+clamp((P.y+P.vy*0.12-CY)*0.55,-1.7,1.7);
  /* střela: sleduje trajektorii */
  if(P.shot&&P.shot.tm!==tm&&Math.abs(P.vx)>1){var t=(gx-P.x)/P.vx;if(t>0&&t<1.5)ty=CY+clamp((P.y+P.vy*t-CY)*0.92,-1.5,1.5);}
  var dy=ty-g.y,dxx=sx-g.x;var mx=(P.shot&&P.shot.tm!==tm?7.2:4)*DT*(g.a.g/1.06);
  var l=Math.hypot(dxx,dy);if(l>mx){dxx*=mx/l;dy*=mx/l;}g.x+=dxx;g.y+=dy;g.vx=dxx/DT;g.vy=dy/DT;
  if(G.carrier&&G.carrier===g){/* brankář vyhodí puk */G.carrier=null;}}

/* ---------- TRENÉR: rozbor rozhodnutí a pohybu hráčů (post-factum, z úplných dat zápasu) ---------- */
function minD(arr,q){var m=99;for(var i=0;i<arr.length;i++){var d=Math.hypot(arr[i].x-q.x,arr[i].y-q.y);if(d<m)m=d;}return m;}
function xg(G,tm,x,y,nd,tech){var gx=goalX(G,tm,false),dx=(gx-x)*dirOf(G,tm);if(dx<=0.3)return 0;var dist=Math.hypot(dx,y-CY),ang=dx/dist;
  return Math.min(0.5,0.30*Math.exp(-dist/8.5)*ang*(nd>2.5?1:0.55+0.18*nd)*clamp((tech||66)/66,0.7,1.3));}
function pc(t){return (t<0.1?(t*100).toFixed(1).replace(".",","):Math.round(t*100))+" %";}
function m1(v){return v.toFixed(1).replace(".",",");}
function whoS(G,p){return "#"+p.no+" "+p.n.split(" ").pop()+" ("+G.CLN[p.tm]+")";}
function stOf(G,p){var k=p.tm*6+p.i;return G.st[k]||(G.st[k]={dec:0,good:0,ok:0,bad:0,dn:0,dok:0,sn:0,sok:0,slow:0,fast:0,wrong:{},p:p});}
function addEp(G,e){e.t=G.t;e.per=G.per;e.pt=G.pt;var L=e.k==='move'?G.mv:G.eps;L.push(e);if(L.length>(e.k==='move'?160:240))L.shift();}
/* rozhodnutí nositele puku: porovnání s nejlepší volbou vzhledem k poloze ostatních */
function anaDec(G,p,kind,target){
  var tm=p.tm,opps=sk(G,1-tm),mates=sk(G,tm).filter(function(q){return q!==p;}),nd=minD(opps,p);
  var vS=xg(G,tm,p.x,p.y,nd,p.a.tech),opts=[{k:"shoot",v:vS,txt:"střelu",xg:vS}];
  mates.forEach(function(q){var ln=99;opps.forEach(function(o){var dd=segD(o,p,q);if(dd<ln)ln=dd;});var pcp=clamp(0.25+0.14*ln,0.1,0.95)*(1-Math.min(0.5,dist(p,q)/80));
    var qo=minD(opps,q),vq=xg(G,tm,q.x+q.vx*0.5,q.y+q.vy*0.5,qo,q.a.tech)*0.85+0.0015*(uOf(G,tm,q.x)-uOf(G,tm,p.x));
    opts.push({k:"pass",q:q,v:pcp*Math.max(vq,0.0005)+pcp*0.004,txt:"přihrávku na #"+q.no,pc:pcp,vq:vq,qo:qo});});
  var vc=xg(G,tm,p.x+dirOf(G,tm)*4,p.y,Math.max(0.5,nd-1),p.a.tech)*0.6*(nd>1.5?1:0.4)+0.003;opts.push({k:"carry",v:vc,txt:"vedení puku"});
  var ch=opts.filter(function(o){return kind==="shoot"?o.k==="shoot":kind==="pass"?o.q===target:o.k==="carry";})[0]||opts[opts.length-1];
  var best=opts.slice().sort(function(a,b){return b.v-a.v;})[0],gap=best.v-ch.v,ratio=best.v>0?ch.v/best.v:1;
  var verdict=(ratio>=0.85||gap<0.004)?"dobře":(ratio>=0.5||gap<0.012)?"přijatelně":"špatně";
  var S=stOf(G,p);S.dec++;S[verdict==="dobře"?"good":verdict==="přijatelně"?"ok":"bad"]++;
  var dd=Math.hypot(goalX(G,tm,false)-p.x,CY-p.y),h;
  if(kind==="shoot")h=whoS(G,p)+" vystřelil z "+m1(dd)+" m (šance na gól "+pc(vS)+", soupeř "+m1(nd)+" m).";
  else if(kind==="pass")h=whoS(G,p)+" přihrál na #"+target.no+" (dojde asi "+pc(ch.pc)+", spoluhráč je "+m1(ch.qo)+" m od obránce).";
  else h=whoS(G,p)+" ztratil puk při vedení (soupeř "+m1(nd)+" m).";
  var adv="";
  if(verdict!=="dobře"){adv=best.k==="shoot"?" Měl střílet: šance "+pc(best.v)+" a nikdo lepší nebyl volný.":best.k==="pass"?" Měl přihrát na #"+best.q.no+": volný "+m1(best.qo)+" m od obránce, blíž k bráně, hodnota "+pc(best.v)+" proti "+pc(ch.v)+".":" Měl vést puk dál: žádná lepší možnost nebyla a hodnota "+pc(best.v)+".";
    var key=best.k+" místo "+ch.k;S.wrong[key]=(S.wrong[key]||0)+1;}
  var e={pi:p.i,bestK:best.k,k:"dec",tm:tm,pno:p.no,pn:p.n,kind:kind,verdict:verdict,chosen:ch.txt,best:best.txt,vC:ch.v,vB:best.v,nd:nd,dg:dd,txt:h+" "+(verdict==="dobře"?"Správně.":verdict==="přijatelně"?"Přijatelné.":"Špatně.")+(verdict==="přijatelně"?adv.replace(" Měl "," Ještě lepší bylo "):adv),out:null};
  addEp(G,e);if(kind==="shoot"||kind==="pass"){e.p0=p;e.q=target;G.pend.push(e);}return e;}
function resolvePass(G,np){G.pend.forEach(function(e){if(e.out||e.kind!=="pass")return;e.out=np.tm===e.tm?"dorazila":"zachycena";e.txt+=" Výsledek: "+(e.out==="dorazila"?"přihrávka dorazila.":"zachycena soupeřem.")+(e.out==="zachycena"&&e.verdict==="dobře"?" (rozhodnutí bylo správné, soupeř zasáhl.)":"");});G.pend=G.pend.filter(function(e){return !e.out;});}
function resolveShot(G,tm,out){G.pend.forEach(function(e){if(e.out||e.kind!=="shoot"||e.tm!==tm)return;e.out=out;e.txt+=" Výsledek: "+out+".";});G.pend=G.pend.filter(function(e){return !e.out;});}
/* bez puku: kam má hráč jet (ideální cíl podle polohy ostatních) */
function ideal(G,p){
  var tm=p.tm,car=G.carrier,has=car&&car.tm===tm,op=car&&car.tm!==tm,opps=sk(G,1-tm),mates=sk(G,tm);
  if(has){var best=null,bv=-1;for(var dx=-8;dx<=8;dx+=2)for(var dy=-8;dy<=8;dy+=2){var d0=Math.hypot(dx,dy);if(d0>9)continue;var x=clamp(p.x+dx,2,W-2),y=clamp(p.y+dy,2,H-2);
      if(p.role==="D"&&uOf(G,tm,x)>uOf(G,tm,car.x)+4)continue;var pt={x:x,y:y},ln=99;opps.forEach(function(o){var dd=segD(o,car,pt);if(dd<ln)ln=dd;});
      var v=xg(G,tm,x,y,minD(opps,pt),p.a.tech)*clamp(0.25+0.14*ln,0.1,0.95)+0.002*Math.min(minD(opps,pt),5)/5-0.0004*d0;if(v>bv){bv=v;best={x:x,y:y};}}
    return {x:best?best.x:p.x,y:best?best.y:p.y,why:"volné místo pro přihrávku"};}
  if(op){var near=mates.slice().sort(function(a,b){return dist(a,car)-dist(b,car);})[0];
    if(near===p)return {x:car.x+car.vx*0.3,y:car.y+car.vy*0.3,why:"tlačit na držitele puku"};
    var gxo=goalX(G,tm,true),bo=null,bt=-1;opps.forEach(function(o){if(o===car)return;var cover=minD(mates,o),thr=xg(G,1-tm,o.x,o.y,cover,66)+0.001;var asg=thr/(1+0.12*dist(p,o));if(asg>bt){bt=asg;bo=o;}});
    bo=bo||car;return {x:bo.x+(gxo-bo.x)*0.2,y:bo.y+(CY-bo.y)*0.2,why:"hlídat #"+bo.no+" (nejnebezpečnější volný soupeř)"};}
  var cand=mates.slice().sort(function(a,b){return dist(a,G.puck)-dist(b,G.puck);})[0];
  if(cand===p)return {x:G.puck.x+G.puck.vx*0.25,y:G.puck.y+G.puck.vy*0.25,why:"zajet pro volný puk"};
  return {x:xOf(G,tm,clamp(uOf(G,tm,G.puck.x)-3,8,45)),y:CY+(G.puck.y-CY)*0.5,why:"držet pozici v podpoře puku"};}
function anaStep(G){
  G.anaT+=DT;if(G.anaT<0.5)return;G.anaT=0;
  var i,p;coachAI(G);
  for(i=0;i<12;i++){p=G.pl[i];if(p.role==="G"||G.carrier===p)continue;
    var id=ideal(G,p),dx=id.x-p.x,dy=id.y-p.y,d=Math.hypot(dx,dy),sp=Math.hypot(p.vx,p.vy),vi=d<1.2?Math.min(d*2,2):clamp(d/1.0,0,VMAX*p.sk);
    var angE=0;if(sp>0.8&&d>1.5){var a1=Math.atan2(p.vy,p.vx),a2=Math.atan2(dy,dx),da=Math.abs(a1-a2);if(da>Math.PI)da=2*Math.PI-da;angE=da*57.3;}else if(d>3&&sp<=0.8)angE=90;
    var dirOk=d<1.5||angE<50,spOk=Math.abs(sp-vi)<2.5||(vi>0&&sp/vi>0.6&&sp/vi<1.5);
    var S=stOf(G,p);S.dn++;if(dirOk)S.dok++;S.sn++;if(spOk)S.sok++;if(!spOk){if(sp<vi)S.slow++;else S.fast++;}
    var w=p.w||(p.w={n:0,ang:0,sp:0,vi:0,bd:0,bs:0,why:id.why,tx:0,ty:0,dist:0});w.n++;w.ang+=angE;w.sp+=sp;w.vi+=vi;w.dist+=d;if(!dirOk)w.bd++;if(!spOk)w.bs++;w.why=id.why;w.tx=id.x;w.ty=id.y;
    if(w.n>=6){var aa=w.ang/w.n,ss=w.sp/w.n,vv=w.vi/w.n,badD=w.bd>=3,badS=w.bs>=3,slow=ss<vv;
      if(badD||badS||((G.mv.length*7+p.no)%9===0)){
        var txt=whoS(G,p)+" bez puku, 3 s: cíl „"+w.why+"“; jel rychlostí "+m1(ss)+" m/s. Směr: "+(badD?"špatně (odchylka "+Math.round(aa)+"°)":"správně ("+Math.round(aa)+"°)")+". Rychlost: "+(badS?(slow?"příliš pomalu, měl asi "+m1(vv)+" m/s":"příliš rychle, měl asi "+m1(vv)+" m/s (přejel by cíl)"):"správně")+".";
        if(badD||badS)S.wrong["pohyb: "+w.why]=(S.wrong["pohyb: "+w.why]||0)+1;
        addEp(G,{pi:p.i,why:w.why,slow:badS&&slow,badD:badD,badS:badS,k:"move",tm:tm0(p),pno:p.no,pn:p.n,verdict:(badD||badS)?"špatně":"dobře",txt:txt});}
      p.w=null;}}
  for(i=G.pend.length-1;i>=0;i--){var e=G.pend[i];if(G.t-e.t>3){e.out=e.kind==="shoot"?"mimo nebo zablokováno":"nedorazila";e.txt+=" Výsledek: "+e.out+".";G.pend.splice(i,1);}}}
function tm0(p){return p.tm;}
function lessonOf(G,k){var S=G.st[k];if(!S)return "";var parts=[];
  if(S.dec>=2&&S.bad>S.dec*0.4)parts.push("rozhodování: "+S.bad+"× špatná volba");
  if(S.dn>=6){var dp=S.dok/S.dn,sp=S.sok/S.sn;if(dp<0.7)parts.push("častěji jel špatným směrem ("+Math.round(dp*100)+" %)");if(sp<0.7)parts.push(S.slow>=S.fast?"jezdil pomalu":"zbytečně rychle");}
  var wk=Object.keys(S.wrong).sort(function(a,b){return S.wrong[b]-S.wrong[a];})[0];if(wk&&S.wrong[wk]>=2)parts.push("opakovaně: "+wk);
  return parts.length?parts.join("; "):(S.dec+S.dn>=3?"bez větších chyb":"");}


/* ---------- zákřiky trenéra (platí jen pro tohoto diváka – jeho vlastní kopie zápasu) ---------- */
var CMDS={shoot:["Střílej!",10],pass:["Přihraj!",10],fast:["Rychleji!",10],hold:["Drž pozici!",10],press:["Tlač na puk!",10],back:["Zpátky do obrany!",10]};
function coachCmd(G,p,k,reason,auto){if(!CMDS[k]||p.role==="G")return false;if(G.ph!=="p1"&&G.ph!=="p2"&&G.ph!=="p3"&&G.ph!=="ot")return false;
  if(G.t-G.lastCmd[p.tm]<3)return false;G.lastCmd[p.tm]=G.t;if(!auto)G.coached=true;var S=stOf(G,p);
  p.cmd={k:k,t0:G.t,until:G.t+CMDS[k][1],ax:p.x,ay:p.y,done:false,base:{dec:S.dec,good:S.good,bad:S.bad,dn:S.dn,dok:S.dok,sn:S.sn,sok:S.sok,sc:G.sc[p.tm],sh:G.sh[p.tm]}};
  dlog(G,"pass","TRENÉR "+G.CLN[p.tm]+" křičí na "+nm(G,p)+": „"+CMDS[k][0]+"“"+(reason?" – "+reason:""));addEp(G,{k:"shout",tm:p.tm,pno:p.no,pn:p.n,verdict:"přijatelně",txt:"TRENÉR "+G.CLN[p.tm]+" → "+whoS(G,p)+": „"+CMDS[k][0]+"“"+(reason?". Důvod: "+reason:"")+(auto?"":" (ruční zákřik)")});msg(G,"Trenér "+G.CLN[p.tm]+": „"+CMDS[k][0]+"“ – #"+p.no,2.4);return true;}
function endCmd(G,p){var c=p.cmd;c.done=true;var S=stOf(G,p),b=c.base,dd=S.dec-b.dec,dg=S.good-b.good,db=S.bad-b.bad,dn=S.dn-b.dn,dk=S.dok-b.dok,sn=S.sn-b.sn,sk2=S.sok-b.sok;
  var res=whoS(G,p)+" – po zákřiku „"+CMDS[c.k][0]+"“ (10 s): rozhodnutí s pukem "+dd+" (dobrých "+dg+", špatných "+db+"), správný směr "+(dn?Math.round(dk/dn*100):0)+" %, správná rychlost "+(sn?Math.round(sk2/sn*100):0)+" %; střely týmu "+(G.sh[p.tm]-b.sh)+", góly týmu "+(G.sc[p.tm]-b.sc)+".";
  addEp(G,{k:"cmd",tm:p.tm,pno:p.no,pn:p.n,verdict:(db>dg?"špatně":"dobře"),txt:res});}


/* ---------- AI trenér: čte rozbor a sám zakřikuje na hráče, kteří hrají špatně (deterministicky, všichni diváci vidí totéž) ---------- */
function coachAI(G){if(!G.coachAuto)return;
  for(var tm=0;tm<2;tm++){if(G.t-G.lastCmd[tm]<7)continue;var best=null,bs=0;
    G.eps.slice(-14).concat(G.mv.slice(-14)).forEach(function(e){if(e.used||e.tm!==tm||e.pi===undefined||G.t-e.t>9||e.k==="cmd"||e.k==="shout")return;var p=G.pl[tm*6+e.pi];if(!p||p.cmd&&G.t<p.cmd.until)return;
      var k=null,sev=0,why="";
      if(e.k==="dec"&&e.verdict!=="dobře"&&e.bestK!=="carry"){k=e.bestK==="pass"?"pass":e.bestK==="shoot"?"shoot":null;sev=e.verdict==="špatně"?3:1;why="rozbor: "+(e.verdict==="špatně"?"špatná":"nejlepší nebyla")+" volba, lépe "+(e.bestK==="pass"?"přihrát":"střílet");}
      else if(e.k==="move"&&e.badS){k=e.slow?"fast":"hold";sev=2;why="rozbor: jel "+(e.slow?"příliš pomalu":"příliš rychle");}
      else if(e.k==="move"&&e.badD&&/hlídat|tlačit/.test(e.why||"")){k="press";sev=1.5;why="rozbor: špatný směr při obraně";}
      if(k&&sev>bs){bs=sev;best={e:e,p:p,k:k,why:why};}});
    if(best&&bs>=1.5){best.e.used=true;coachCmd(G,best.p,best.k,best.why,true);}}}

/* ---------- veřejné rozhraní ---------- */
function stepTo(G,CL,tSec){while(G.t<tSec-DT/2)step(G,CL);}
function make(idxNow,CL,HK){var G=create(idxNow,CL,function(ci){return HK.roster("sim",ci).L;});G.CLN=[CL[G.clubs[0]].nick,CL[G.clubs[1]].nick];G.CL=CL;return G;}
function idxAt(ms){return Math.floor(ms/1000/CYC);}
function secAt(ms){return (ms/1000)%CYC;}
/* ---------- kreslení ---------- */
function mount(host,HK,opt){
  var CL=HK.CL,cv=document.createElement("canvas"),ctx,G,idx=-1,acc=0,last=0,raf=0,stopped=false,wide=1600,hi=wide*9/16,sc=1,sw=0;
  cv.width=1600;cv.height=900;cv.style.cssText="width:100%;height:100%;display:block;background:#0b1020;object-fit:contain";cv.setAttribute("role","img");cv.setAttribute("aria-label","Živý simulovaný hokejový zápas, oba týmy řídí algoritmus");host.appendChild(cv);ctx=cv.getContext("2d");
  var dbg=true,RX=40,RW=1520,RS=RW/W,RY=150,RH=H*RS,BX=800;
  function layout(){RW=dbg?1090:1520;RS=RW/W;RH=H*RS;RY=Math.max(135,(900-RH)/2+20);BX=RX+RW/2;}layout();
  var tab='coach';
  function cpos(e){var r=cv.getBoundingClientRect(),sc=Math.min(r.width/1600,r.height/900),ox=(r.width-1600*sc)/2,oy=(r.height-900*sc)/2;return {x:(e.clientX-r.left-ox)/sc,y:(e.clientY-r.top-oy)/sc};}
  var sel=-1,btns=[];
  cv.addEventListener('click',function(e){var c=cpos(e);
    if(dbg&&c.x>1136){ /* panel */
      if(c.y<50){if(c.x>1440){dbg=false;layout();}else tab=c.x<1300?'logic':'coach';return;}
      for(var bi=0;bi<btns.length;bi++){var B=btns[bi];if(c.x>=B.x&&c.x<=B.x+B.w&&c.y>=B.y&&c.y<=B.y+B.h){if(B.k==='save'){save();}else if(B.k==='auto'){G.coachAuto=!G.coachAuto;}else if(sel>=0){B.ok=HKSIM.coachCmd(G,G.pl[sel],B.k);flash0=G.t;}return;}}
      return;}
    if(!dbg&&c.x>1420&&c.y<60){dbg=true;layout();return;}
    /* kliknutí na hráče na ledě = výběr */
    var bi2=-1,bd=34;G.pl.forEach(function(p,i){if(p.role==='G')return;var d=Math.hypot(X(p.x)-c.x,Y(p.y)-c.y);if(d<bd){bd=d;bi2=i;}});sel=bi2;if(bi2>=0&&dbg)tab='coach';});cv.style.cursor='pointer';
  function save(){if(!G)return;var b=new Blob([JSON.stringify({zapas:G.CLN,skore:G.sc,rozhodnuti:G.eps.map(clean),pohyb:G.mv.map(clean),hraci:G.st.map(function(x,i){return x&&{hrac:x.p.no+' '+x.p.n,tym:G.CLN[x.p.tm],rozhodnuti:[x.good,x.ok,x.bad],smer:[x.dok,x.dn],rychlost:[x.sok,x.sn],pouceni:lessonOf(G,i)};}).filter(Boolean)},null,1)],{type:'application/json'});var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download='epizody-'+idx+'.json';document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove();},500);}
  var flash0=0;
  function clean(e){return {minuta:minute0(e),hrac:'#'+e.pno+' '+e.pn,druh:e.k==='dec'?'rozhodnuti':(e.k==='cmd'||e.k==='shout')?'zakrik trenera':'pohyb',hodnoceni:e.verdict,text:e.txt};}
  function minute0(e){return e.per>=1&&e.per<=3?(e.per-1)*20+Math.min(20,e.pt/PER*20):e.per===4?60+e.pt/OTL*5:0;}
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

  function wrap(t,x,y,w,lh,max,col,size){ctx.font="600 "+size+"px system-ui,sans-serif";ctx.fillStyle=col;ctx.textAlign="left";ctx.textBaseline="top";var ws=t.split(" "),ln="",n=0;
    for(var i=0;i<ws.length;i++){var tt=ln?ln+" "+ws[i]:ws[i];if(ctx.measureText(tt).width>w&&ln){ctx.fillText(ln,x,y+n*lh);n++;if(n>=max)return n;ln=ws[i];}else ln=tt;}
    if(ln&&n<max){ctx.fillText(ln,x,y+n*lh);n++;}return n;}
  function bar(label,v,max,x,y,w,c){ctx.font="600 14px system-ui,sans-serif";ctx.textAlign="left";ctx.textBaseline="middle";ctx.fillStyle="#9fb0d0";ctx.fillText(label,x,y);ctx.fillStyle="#1c2a4d";ctx.fillRect(x+92,y-6,w-150,12);ctx.fillStyle=c;ctx.fillRect(x+92,y-6,(w-150)*clamp(v/max,0,1),12);ctx.fillStyle="#fff";ctx.textAlign="right";ctx.fillText(typeof v==="number"?(v<5?v.toFixed(2):Math.round(v)):v,x+w,y);}
  function tabs(){var x=1150;[['logic','Logika',x,128],['coach','Trenér',x+138,128],['x','✕',x+276,40]].forEach(function(t){ctx.fillStyle=t[0]==='x'?'#3a2030':tab===t[0]?'#ffd34a':'#1c2a4d';rr(t[2],18,t[3],30,10);ctx.fill();txt(t[1],t[2]+t[3]/2,34,17,t[0]!=='x'&&tab===t[0]?'#0b1020':'#c8d4ee','center','800');});}
  function coach(){var x=1150,w=420,y=62,brk=(G.ph==='i1'||G.ph==='i2'||G.ph==='end');
    txt(brk?'Poučení po třetině':'Trenér – rozbor v reálném čase',x,y+6,17,'#fff','left','800');y+=24;
    [0,1].forEach(function(t){txt(G.CLN[t],x,y+6,14,col0(t),'left','800');y+=18;
      for(var i=1;i<6;i++){var k=t*6+i,S=G.st[k],p=G.pl[k];if(!S){continue;}
        var dec=S.dec?S.good+'/'+S.dec:'–',dp=S.dn?Math.round(S.dok/S.dn*100):0,sp=S.sn?Math.round(S.sok/S.sn*100):0;
        txt('#'+p.no+' '+p.n.split(' ').pop(),x,y+7,13,'#fff','left','700');txt('rozh. '+dec+' · směr '+dp+' % · rychl. '+sp+' %',x+w,y+7,12.5,'#9fb0d0','right','600');y+=17;
        if(brk){var ls=lessonOf(G,k);if(ls){var n=wrap('→ '+ls,x+8,y,w-8,14,2,'#ffd34a',12);y+=n*14+2;}}}
      y+=4;});
    ctx.fillStyle='#2a3a66';ctx.fillRect(x,y+4,w,1);y+=12;
    txt('Poslední epizody',x,y+6,15,'#fff','left','800');y+=20;
    var Ls=G.eps.slice(-4).concat(G.mv.slice(-3)).sort(function(a,b){return b.t-a.t;}).slice(0,brk?4:7),cm={'dobře':'#5ad18b','přijatelně':'#ffd34a','špatně':'#ff7b7b'};
    var ymax=sel>=0?(brk?560:620):620;Ls.forEach(function(e){if(y>ymax)return;var n=wrap(e.txt,x,y,w,14,4,cm[e.verdict]||'#c8d4ee',12);y+=n*14+5;});
    btns=[];ctx.fillStyle=G.coachAuto?'#2e7d4f':'#4a2a35';rr(x,632,w,24,8);ctx.fill();txt(G.coachAuto?'AI trenér zapnutý – sám sleduje rozbor a zakřikuje (klik = vypnout)':'AI trenér vypnutý (klik = zapnout)',x+w/2,644,12.5,'#fff','center','700');btns.push({x:x,y:632,w:w,h:24,k:'auto'});
    if(sel>=0){var p=G.pl[sel],S=G.st[sel],cy=660;ctx.fillStyle='#142348';rr(x-6,cy-8,w+12,176,12);ctx.fill();
      txt('Ruční zkouška – hráč #'+p.no+' '+p.n.split(' ').pop()+' ('+G.CLN[p.tm]+')',x,cy+6,15,'#ffd34a','left','800');
      var last=null;G.eps.concat(G.mv).forEach(function(e){if(e.pno===p.no&&e.tm===p.tm&&(!last||e.t>last.t))last=e;});
      var sug=null,why='';if(last){if(last.k==='dec'&&last.verdict!=='dobře'){sug=last.bestK==='pass'?'pass':last.bestK==='shoot'?'shoot':null;why='naposledy: '+last.verdict+' (měl '+(last.bestK==='pass'?'přihrát':last.bestK==='shoot'?'střílet':'vést puk')+')';}else if(last.k==='move'&&last.badS&&last.slow){sug='fast';why='naposledy jel příliš pomalu';}else if(last.k==='move'&&last.badD){why='naposledy jel špatným směrem';}else why='naposledy: '+last.verdict;}
      wrap(S?('rozh. '+S.good+' dobře, '+S.bad+' špatně · směr '+(S.dn?Math.round(S.dok/S.dn*100):0)+' % · rychl. '+(S.sn?Math.round(S.sok/S.sn*100):0)+' %'):'zatím bez dat',x,cy+26,w,14,1,'#9fb0d0',12.5);
      wrap(why?('Doporučení: '+(sug?CMDS[sug][0]:'bez zákřiku')+' – '+why):'',x,cy+44,w,14,2,'#c8d4ee',12.5);
      var ks=['shoot','pass','fast','hold','press','back'],bw=(w-16)/3,act=p.cmd&&G.t<p.cmd.until?p.cmd.k:null;
      ks.forEach(function(k,i){var bx=x+(i%3)*(bw+8),by=cy+78+Math.floor(i/3)*42;ctx.fillStyle=act===k?'#2e7d4f':'#1c2a4d';rr(bx,by,bw,34,9);ctx.fill();if(k===sug){ctx.strokeStyle='#ffd34a';ctx.lineWidth=3;rr(bx,by,bw,34,9);ctx.stroke();}
        txt(CMDS[k][0],bx+bw/2,by+17,13.5,'#fff','center','700');btns.push({x:bx,y:by,w:bw,h:34,k:k});});
      var cd=Math.max(0,3-(G.t-G.lastCmd[p.tm]));if(act)txt('platí ještě '+Math.ceil(p.cmd.until-G.t)+' s',x+w,cy+6,12.5,'#5ad18b','right','700');else if(cd>0)txt('další zákřik za '+Math.ceil(cd)+' s',x+w,cy+6,12.5,'#9fb0d0','right','600');}
    else txt('Klik na hráče na ledě = ruční zkouška zákřiku',x,700,14,'#9fb0d0','left','600');
    ctx.fillStyle='#1c2a4d';rr(x,842,w,32,10);ctx.fill();txt('⬇ Uložit epizody (JSON)',x+w/2,858,15,'#fff','center','700');btns.push({x:x,y:842,w:w,h:32,k:'save'});}
  function panel(){if(tab==='coach'){var x=1150;ctx.fillStyle='rgba(8,14,34,.96)';rr(x-14,10,448,880,16);ctx.fill();tabs();coach();return;}
    var x=1150,w=420,y=20;ctx.fillStyle="rgba(8,14,34,.96)";rr(x-14,10,w+28,880,16);ctx.fill();tabs();
    y=58;
    var c=G.cur,car=G.carrier;
    if(car){var a=car.a;txt("Puk: #"+car.no+" "+car.n+" ("+G.CLN[car.tm]+", "+(car.role==="D"?"obránce":"útočník")+")",x,y+6,16,"#fff","left","700");y+=24;
      bar("technika",a.tech,100,x,y,w,"#4ea1ff");y+=20;bar("rychlost",a.rych,100,x,y,w,"#5ad18b");y+=20;bar("síla",a.sila,100,x,y,w,"#e5a13b");y+=20;bar("útočnost",a.att*66,100,x,y,w,"#ff6b6b");y+=20;bar("obrana",a.def*66,100,x,y,w,"#b48cff");y+=14;}
    else{txt("Puk je volný – nejbližší bruslaři soupeřů o něj závodí",x,y+6,15,"#c8d4ee","left","600");y+=60;}
    ctx.fillStyle="#2a3a66";ctx.fillRect(x,y+6,w,1);y+=16;
    txt("Poslední rozhodování nositele puku",x,y+6,16,"#fff","left","700");y+=22;
    if(c){var age=G.t-c.t;ctx.globalAlpha=age<1.2?1:0.65;
      var n=wrap("Brána "+c.dg.toFixed(1)+" m · nejbližší soupeř "+c.nd.toFixed(1)+" m · útočnost ×"+c.am.toFixed(2),x,y,w,18,2,"#c8d4ee",14);y+=n*18+4;
      /* pruh střely: šance a hod */
      function pbar(lbl,p,roll,yy){ctx.font="700 14px system-ui,sans-serif";ctx.textAlign="left";ctx.textBaseline="middle";ctx.fillStyle="#fff";ctx.fillText(lbl+" "+Math.round(p*100)+" %",x,yy);ctx.fillStyle="#1c2a4d";ctx.fillRect(x+150,yy-7,w-150,14);ctx.fillStyle=roll<p?"#3fcf7f":"#6b7aa6";ctx.fillRect(x+150,yy-7,(w-150)*p,14);ctx.fillStyle="#fff";ctx.fillRect(x+150+(w-150)*roll-1,yy-10,3,20);}
      pbar("střela",c.pS,c.rS,y+8);y+=26;pbar("přihrávka",c.pP,c.rP,y+8);y+=22;
      txt("bílá čárka = hod kostkou; zelená = rozhodlo se",x,y+6,12,"#7f93bd","left","600");y+=18;
      txt("→ "+c.dec,x,y+8,20,c.dec==="STŘELA"?"#ff6b6b":c.dec==="PŘIHRÁVKA"?"#ffd34a":"#c8d4ee","left","800");y+=26;
      if(c.ps.length){var s0=c.ps.map(function(q){return q[0]+" +"+Math.round(q[1]*c.am*100)+" %";}).join("; ");y+=wrap("Střela: "+s0,x,y,w,16,3,"#9fb0d0",13)*16+2;}
      ctx.globalAlpha=1;}
    else{txt("čekám na držitele puku…",x,y+6,15,"#7f93bd","left","600");y+=26;}
    ctx.fillStyle="#2a3a66";ctx.fillRect(x,y+6,w,1);y+=14;
    txt("Brankáři (síla g)",x,y+6,15,"#fff","left","700");y+=20;
    [0,1].forEach(function(t){var gk=goalie(G,t);bar(G.CLN[t],gk.a.g*50,100,x,y+4,w,col0(t));y+=20;});y+=6;
    ctx.fillStyle="#2a3a66";ctx.fillRect(x,y+6,w,1);y+=14;
    txt("Poslední události",x,y+6,16,"#fff","left","700");y+=22;
    var L=G.log.slice(-9).reverse(),cm={shoot:"#ff9b6b",pass:"#ffd34a",steal:"#b48cff",save:"#5ac8fa",goal:"#ff4d6d"};
    L.forEach(function(e){var nlines=wrap(mmClock(e)+"  "+e.s,x,y,w,15,3,cm[e.k]||"#c8d4ee",12.5);y+=nlines*15+4;});
    txt("Klik na obraz = skrýt / ukázat panel",x,874,12,"#7f93bd","left","600");}
  function col0(t){var c=CL[G.clubs[t]].c;return lum(c[0])<70?c[1]:c[0];}
  function mmClock(e){if(e.per<1)return "před";var s=Math.min(1200,e.pt/PER*1200);return e.per+".tř "+mm(1200-s);}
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
    if(dbg){ctx.lineWidth=2;G.pl.forEach(function(p){if(p.role==='G')return;ctx.strokeStyle=col[p.tm][0]+'88';ctx.beginPath();ctx.moveTo(X(p.x),Y(p.y));ctx.lineTo(X(p.tx),Y(p.ty));ctx.stroke();ctx.fillStyle=col[p.tm][0]+'aa';ctx.beginPath();ctx.arc(X(p.tx),Y(p.ty),4,0,6.2832);ctx.fill();});
      var c0=G.cur;if(c0&&G.carrier===c0.p){var cx0=X(c0.p.x),cy0=Y(c0.p.y);ctx.font='800 15px system-ui,sans-serif';ctx.textAlign='left';ctx.fillStyle='#0b1020';ctx.fillText('střela '+Math.round(c0.pS*100)+' % · přihrávka '+Math.round(c0.pP*100)+' %',cx0+18,cy0-22);if(c0.bq){ctx.strokeStyle='#ffd34a';ctx.setLineDash([6,5]);ctx.lineWidth=3;ctx.beginPath();ctx.moveTo(cx0,cy0);ctx.lineTo(X(c0.bq.x),Y(c0.bq.y));ctx.stroke();ctx.setLineDash([]);}}}
    if(sel>=0&&G.pl[sel]){var sp0=G.pl[sel];ctx.strokeStyle='#ffd34a';ctx.lineWidth=4;ctx.beginPath();ctx.arc(X(sp0.x),Y(sp0.y),1.4*RS,0,6.2832);ctx.stroke();}
    G.pl.forEach(function(p){if(p.cmd&&G.t<p.cmd.until){var w0=CMDS[p.cmd.k][0]+' '+Math.ceil(p.cmd.until-G.t);ctx.font='800 17px system-ui,sans-serif';var tw=ctx.measureText(w0).width+16;ctx.fillStyle='rgba(46,125,79,.95)';rr(X(p.x)-tw/2,Y(p.y)-RS*1.2-36,tw,26,8);ctx.fill();txt(w0,X(p.x),Y(p.y)-RS*1.2-23,17,'#fff','center','800');}});
    /* puk */
    var P=G.puck;ctx.fillStyle="#111";ctx.beginPath();ctx.arc(X(P.x),Y(P.y),0.2*RS+1.5,0,6.2832);ctx.fill();
    if(Math.hypot(P.vx,P.vy)>12){ctx.strokeStyle="rgba(20,20,40,.35)";ctx.lineWidth=4;ctx.beginPath();ctx.moveTo(X(P.x),Y(P.y));ctx.lineTo(X(P.x-P.vx*0.05),Y(P.y-P.vy*0.05));ctx.stroke();}
    /* tabule */
    var bx=BX;ctx.fillStyle="rgba(8,14,34,.94)";rr(bx-420,18,840,98,18);ctx.fill();
    function sw(tm,x,al){var c=col[tm];ctx.fillStyle=c[0];rr(x-(al==="right"?0:0),30,14,74,6);}
    ctx.fillStyle=col[0][0];ctx.fillRect(bx-405,32,12,70);ctx.fillStyle=col[0][1];ctx.fillRect(bx-393,32,6,70);
    ctx.fillStyle=col[1][0];ctx.fillRect(bx+393,32,12,70);ctx.fillStyle=col[1][1];ctx.fillRect(bx+387,32,6,70);
    txt(G.CLN[0].toUpperCase(),bx-370,52,34,"#fff","left","800");txt(CL[G.clubs[0]].town,bx-370,86,20,"#9fb0d0","left","600");
    txt(G.CLN[1].toUpperCase(),bx+370,52,34,"#fff","right","800");txt(CL[G.clubs[1]].town,bx+370,86,20,"#9fb0d0","right","600");
    txt(String(G.sc[0]),bx-110,66,70,"#ffd34a","center","900");txt(String(G.sc[1]),bx+110,66,70,"#ffd34a","center","900");txt(":",bx,64,56,"#fff","center","800");
    txt(clockTxt(G),bx,40,30,"#fff","center","800");txt(perTxt(G),bx,94,20,"#9fb0d0","center","600");
    txt("Střely "+G.sh[0]+" : "+G.sh[1],bx-230,100,16,"#7f93bd","center","600");
    /* hláška */
    if(G.msg){var w=Math.min(1400,ctx.measureText(G.msg).width+70);ctx.font="800 34px system-ui,sans-serif";w=Math.min(RW-20,ctx.measureText(G.msg).width+80);ctx.fillStyle=G.flash>0?"rgba(214,40,57,.95)":"rgba(8,14,34,.88)";rr(BX-w/2,RY+RH+10,w,52,14);ctx.fill();txt(G.msg,BX,RY+RH+36,30,"#fff","center","800");}
    if(G.flash>0){ctx.fillStyle="rgba(255,255,255,"+(0.25*Math.min(1,G.flash)*Math.abs(Math.sin(G.flash*9)))+")";ctx.fillRect(0,0,1600,900);}
    /* označení */
    txt("VYMYŠLENÁ LIGA · ZÁPAS ŘÍDÍ ALGORITMUS, NE HRÁČI · BEZ SÁZEK",BX,884,16,"#7f93bd","center","700");
    if(dbg)panel();else{ctx.fillStyle='rgba(8,14,34,.85)';rr(1430,12,150,34,10);ctx.fill();txt('Panel ▸',1505,29,15,'#fff','center','700');}
    /* poslední události */
    var evs=G.ev.filter(function(e){return e.tm!==undefined;}).slice(-3);evs.forEach(function(e,i){txt(e.t,RX+4,RY+RH+86+i*24,19,"#c8d4ee","left","600");});
  }
  function frame(ts){if(stopped)return;var ms=Date.now(),ix=idxAt(ms);if(ix!==idx)load(ms);var tg=secAt(ms);
    /* při velkém skoku (karta na pozadí) dožene; jinak plynule */
    if(G.coached&&idxAt(ms)===idx){var n0=0;while(G.t<tg&&n0<3000){step(G,CL);n0++;}}else if(tg-G.t>3||tg<G.t-3){load(ms);}else{var n=0;while(G.t<tg&&n<400){step(G,CL);n++;}}
    draw();raf=requestAnimationFrame(frame);}
  load(Date.now());raf=requestAnimationFrame(frame);
  return {stop:function(){stopped=true;cancelAnimationFrame(raf);if(cv.parentNode)cv.parentNode.removeChild(cv);},canvas:cv,state:function(){return G;}};}
return {coachAI:coachAI,coachCmd:coachCmd,CMDS:CMDS,create:create,step:step,make:make,mount:mount,core:{rng:rng,PER:PER,PRE:PRE,INTM:INTM,OTL:OTL,CYC:CYC,idxAt:idxAt,secAt:secAt}};
})();
if(typeof module!=="undefined")module.exports=HKSIM;
