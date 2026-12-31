/* 2.91: žlutá lišta – jen celé věty ze zpravodajství, žádné kvízy, sport, otázky ani návnady; ceny s trendem; pevné pořadí bloků */
require('../src/assets/pas.js');const P=globalThis.NTV_PAS,ted=Date.now(),h=n=>new Date(ted-n*36e5);let n=0;
const je=(a,b,c)=>{n++;if(JSON.stringify(a)!==JSON.stringify(b)){console.error('NEPROŠLO',c||'',JSON.stringify(a),'≠',JSON.stringify(b));process.exit(1)}};
const V=(title,text)=>P.veta({title,text});
for(const t of ['KVÍZ: Myslíte si, že máte rok 2026 v malíčku? Dejte si náš test','Kdo zaplatí daně za práci robotů? Evropa hledá odpověď','Divoký vstup do nového roku. Meteorologové ukázali, co se žene do Česka na silvestra','Tipy na Silvestra a víkend: Rozjeté party, novoroční výšlapy i bruslení','„Nepřibližuj se k týmu!“ Hvězdný Rus doplatil na nevhodné chování','2026: Kulturní osobnosti, které opustily tento svět','Silvestr už je za ro… No prostě je blízko','Milníky 2026 v Hradeckém kraji: Sníh, balony i otevřená křižovatka','Léčba rakoviny prošla velkým posunem. Pacientům říkám vždy pravdu, říká onkolog','Francouzské krajiny a pomíjivost v galerii','Silvestr na horách deštivý. Pozor bude třeba dát i na náledí'])je(V(t),'',t);
je(V('Vánoční obleva výrazně snížila zásoby vody ve sněhu'),'Vánoční obleva výrazně snížila zásoby vody ve sněhu.');
je(V('Obdivuhodné. Celé Třebenice děkují muži, který ochránil děti na hřišti. Počet obyvatel klesl'),'Celé Třebenice děkují muži, který ochránil děti na hřišti. Počet obyvatel klesl.');
je(V('Krátký titulek','Vláda ve středu schválila rozpočet na rok 2027 se schodkem 280 miliard korun. Hlasování trvalo dvě hodiny.'),'Vláda ve středu schválila rozpočet na rok 2027 se schodkem 280 miliard korun.');
je(V('Krátký titulek','Nová pravidla začnou platit 1. ledna a dotknou se všech řidičů v zemi. Další věta.'),'Nová pravidla začnou platit 1. ledna a dotknou se všech řidičů v zemi.');
const z=(uid,title,c,src,x)=>({uid,title,text:'',c,src,druh:'media',vyd:h(1),...x});
const Z=[z('a','Vláda schválila rozpočet na příští rok','domaci','A, B, C'),z('b','Vláda dnes schválila rozpočet na příští rok','domaci','D'),z('c','Pardubice přetlačily Motor a doma vyhrály podeváté','domaci','E'),z('d','Soud potvrdil trest pro bývalého starostu města','domaci','F',{druh:'urad'}),
 z('e','SpaceX chce na Měsíci vybudovat internetovou síť Lunarlink','domaci','G – zprávy (ČTK), H'),z('f','Dálnice na východ Čech zůstane uzavřená do pátku','domaci','I',{vyd:h(80)}),z('g','Herečka získala v Berlíně hlavní cenu za svou roli','kultura','J'),z(undefined,'Ukázková zpráva dostane na lištu zákaz vstupu','domaci','K'),
 ...['Nemocnice v Brně otevře novou kliniku pro seniory','Ceny elektřiny od ledna mírně klesnou domácnostem, potvrdil regulátor','Most přes Labe dostane příští rok novou konstrukci','Hasiči zasahovali u požáru skladu v Ostravě celou noc a uhasili plameny'].map((t,i)=>z('x'+i,t,'domaci','L'))];
const H=P.vyber(Z,ted);je(H.length<=5,true,'nejvýš pět');je(H[0].uid,'a','víc zdrojů napřed');je(H.some(x=>['b','c','d','f','g',undefined].includes(x.uid)),false,'zdvojení, sport, úřad, staré, kultura, ukázka');
je(P.technika(Z,ted,[]).uid,'e');je(P.technika(Z,ted,[{uid:'e'}]),null,'nezazní dvakrát');je(P.technika(Z,ted,[]).z,'G');
const C={plyn:{h:2.62,d:'2026-12-29',per:'t',proc:0.04,rozdil:0,z:'EIA'},ropa:{h:88.09,d:'2026-12-29',per:'t',proc:-5.3,rozdil:-4.96,z:'EIA'},nafta:{h:40.21,d:'2026-12-14',z:'ČSÚ'},benzin:{h:36.4,d:'2026-12-14',per:'t',proc:1,rozdil:.4,z:'ČSÚ'},eurczk:{h:24.1,d:'2026-12-30',per:'t',proc:.2,rozdil:.05,z:'ECB'},btc:{h:91234,d:'2026-12-31',z:'redakce'},
 inflace:{h:2.4,d:'2026-11-01',per:'m',proc:0,rozdil:0,z:'ČSÚ'},hdp:{h:-1.7,d:'2026-07-01',per:'q',proc:-5,rozdil:-.4,z:'Eurostat'},dluh:{h:352511,d:'2026-04-01',per:'q',proc:.4,rozdil:1362,z:'Eurostat'}};
const c=P.ceny(C),w=L=>L.map(x=>[x.n,x.h,x.t,x.d].filter(Boolean).join(' ')).join('|').replace(/\s/g,' ');
je(w(c.sur),'Zemní plyn (USA) 2,62 USD za MMBtu ► beze změny za týden 29. 12.|Ropa Brent 88,09 USD za barel ▼ −5,3 % za týden 29. 12.|Nafta 40,21 Kč/l 14. 12.|Benzin Natural 95 36,40 Kč/l ▲ +0,40 Kč za týden 14. 12.','pořadí ze Studia');
je(w(c.men),'1 euro 24,10 Kč ▲ +0,2 % za týden 30. 12.|Bitcoin 91 234 USD 31. 12.');
je(w(c.cr),'Meziroční inflace 2,4 % ► beze změny za měsíc listopad 2026|HDP meziročně pokles 1,7 % ▼ −0,4 bodu za čtvrtletí 3. čtvrtletí 2026|Veřejný dluh na obyvatele 352 511 Kč ▲ +1 362 Kč za čtvrtletí 2. čtvrtletí 2026');
je(P.ceny(null),{sur:[],men:[],cr:[]});const B=P.bloky(Z,C,ted,{veta:{t:'Věta redakce',do:ted/1e3+60},skryt:['a']});
je(B.map(b=>b.n).slice(0,5),['HLAVNÍ ZPRÁVY','NAŠE TV','SUROVINY A PALIVA','MĚNY','ČESKO V ČÍSLECH']);je(B[2].z,'EIA, ČSÚ');je(B[0].zpravy.some(x=>x.uid==='a'),false,'stažená zpráva');
je(P.bloky(Z,null,ted,{veta:{t:'Prošlá',do:ted/1e3-1}}).some(b=>b.n==='NAŠE TV'),false);je(P.bloky([],null,ted),[]);
console.log('Žlutá lišta v pořádku ('+n+' kontrol)');
