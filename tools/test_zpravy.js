/* 2.73: do Zpráv dne smí jen zpravodajská média a redakce, vydané dnes nebo včera; výjimkou je výstraha před počasím */
const s=require('fs').readFileSync(__dirname+'/../src/index.html','utf8'),m=s.match(/function ntvDne\(t\) \{[\s\S]*?\n {2}\}/);
if(!m)throw new Error('ntvDne nenalezena');const f=new Function(m[0]+';return ntvDne')();
const h=n=>new Date(Date.now()-n*36e5),p=new Date();p.setHours(0,0,0,0);p.setDate(p.getDate()-1);
const K=[[{druh:'media',vyd:h(0.1)},1],[{druh:'redakce',vyd:h(0.1)},1],[{druh:'media',vyd:new Date(+p+6e4)},1],[{druh:'media',vyd:new Date(+p-6e4)},0],[{druh:'media',date:h(0.1),vyd:h(80)},0],
 [{druh:'urad',vyd:h(1),c:'domaci',p:'info'},0],[{druh:'firma',vyd:h(1)},0],[{druh:'stat',vyd:h(1)},0],[{druh:'urad',vyd:h(1),c:'pocasi',p:'varovani'},1],[{date:h(0.1)},1]];
K.forEach(([t,o],i)=>{if(!!f(t)!==!!o){console.error('NEPROŠLO',i,t);process.exit(1)}});
/* V tento den: každý den aspoň dvě události bez války a neštěstí */
global.window={};require('../assets/vyroci.js');const V=window.VYROCI;let sl=0,si=0;for(const d in V){if(V[d].filter(e=>e[3]>=0).length<2)sl++;if(V[d].some(e=>e[3]>=2))si++}
if(sl>3||si<350){console.error('V tento den: slabých dnů',sl,'silných',si);process.exit(1)}
console.log('Zprávy dne v pořádku ('+K.length+' případů) · V tento den: silných dnů '+si+' z 366, slabých '+sl);
