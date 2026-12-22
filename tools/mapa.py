#!/usr/bin/env python3
"""Mapový podklad panelu výstrah: assets/mapa.js (obrysy) a lib/mista.json (místa pro hledání v českém textu).
Vstup ve složce GEO: Natural Earth (volné dílo) ne_50m_admin_0_countries.geojson a adm1.geojson (= ne_10m_admin_1_states_provinces.geojson).
Města: GeoNames (CC BY 4.0) přes balík geonamescache. České názvy zemí: Unicode CLDR přes Node.
Použití: python3 tools/mapa.py GEO   (potřebuje: npm i mapshaper ve složce GEO, pip install geonamescache). Pouští se jen při změně podkladu."""
import json,re,subprocess,sys,pathlib,geonamescache
R=pathlib.Path(__file__).resolve().parent.parent;G=pathlib.Path(sys.argv[1]).resolve();MS=str(G/'node_modules/.bin/mapshaper')
def ms(*a):subprocess.run([MS,*a],cwd=G,check=True,capture_output=True)
ms('ne_50m_admin_0_countries.geojson','-filter','ADM0_A3!="ATA"','-simplify','42%','keep-shapes','-clean','-each','a=ADM0_A3,x=LABEL_X,y=LABEL_Y,i=ISO_A2_EH,j=ISO_A3_EH,e=NAME_LONG,p=POP_EST','-filter-fields','a,x,y,i,j,e,p','-rename-layers','svet','-o','svet.json','format=topojson','quantization=30000')
ms('adm1.geojson','-filter','adm0_a3=="CZE"','-simplify','55%','keep-shapes','-each','k=iso_3166_2.slice(3)','-filter-fields','k','-rename-layers','kraje','-o','kraje.json','format=topojson','quantization=8000')
S=json.loads((G/'svet.json').read_text());K=json.loads((G/'kraje.json').read_text())
# kód ISO kraje v Natural Earth -> kód stanice a název
KR={'PR':('PHA','Praha',50.08,14.44),'ST':('STC','Středočeský kraj',49.95,14.75),'JC':('JHC','Jihočeský kraj',49.05,14.45),'PL':('PLK','Plzeňský kraj',49.6,13.2),'KA':('KVK','Karlovarský kraj',50.17,12.75),'US':('ULK','Ústecký kraj',50.55,13.85),
 'LI':('LBK','Liberecký kraj',50.72,14.98),'KR':('HKK','Královéhradecký kraj',50.4,15.85),'PA':('PAK','Pardubický kraj',49.9,16.1),'VY':('VYS','Kraj Vysočina',49.4,15.65),'JM':('JHM','Jihomoravský kraj',49.0,16.6),
 'OL':('OLK','Olomoucký kraj',49.85,17.1),'ZL':('ZLK','Zlínský kraj',49.22,17.75),'MO':('MSK','Moravskoslezský kraj',49.8,18.1)}
kody=[g['properties']['i'] for g in S['objects']['svet']['geometries']]
js="const d=new Intl.DisplayNames(['cs'],{type:'region'});console.log(JSON.stringify(Object.fromEntries("+json.dumps([k for k in kody if re.fullmatch('[A-Z]{2}',k or '')])+".map(k=>[k,d.of(k)]))))"
CS=json.loads(subprocess.run(['node','-e',js],capture_output=True,text=True,check=True).stdout)
RUCNE={'KOS':'Kosovo','CYN':'Severní Kypr','SOL':'Somaliland','KAS':'Ašmír','TWN':'Tchaj-wan','USA':'USA','GBR':'Velká Británie','COD':'Demokratická republika Kongo','COG':'Republika Kongo','CZE':'Česko','PSX':'Palestinská území','MMR':'Myanmar'}
Z=re.compile
SAM='aeiouyáéíóúůýě'
def kmen(w,kratke=None):
    """slovo v pádech: Praha/Praze, Liberec/Liberci, Šumperk/Šumpersku"""
    k='[a-zá-ž]{0,3}'
    if re.search('[eě]c$',w):s=re.escape(w[:-2])+'(?:ec|c)'
    elif w.endswith('ek'):s=re.escape(w[:-2])+'(?:ek|k|c)'
    elif w.endswith('k') and len(w)>4:s=re.escape(w[:-1])+'(?:k|c|s)'
    elif w[-1]=='ň':s=re.escape(w[:-1])+'(?:ň|n[ěií])'
    elif w[-1] in SAM:
        b=w.rstrip(SAM) if len(w.rstrip(SAM))>=len(w)-2 else w[:-1];s=re.escape(b)
        m={'h':'[hz]','k':'[kc]','r':'[rř]','g':'[gz]'}.get(b[-1])
        if m:s=re.escape(b[:-1])+m
        if len(b)<=4:k='(?:[aeiouyáéíýěůú]|em|ou|ům|ám|ách|ech|ém|ého|ých|ým|ské|sk[uoa])?'
    else:
        s=re.escape(w)
        if len(w)<=4:k='(?:[aeiouyáéíýěůú]|em|ou|ů|ům|ech|sk[uoa])?'
    return s+k
NESKL={'Mali','Peru','Chile','Haiti','Kiribati','Fidži','Palau','Togo','Tonga','Samoa','Guam','Omán','Malta','Čad','Benin','Niger','USA','Nauru','Tuvalu','Niue','Macao','Aruba','Lesotho','Svazijsko'}
def vzor(n):
    if n in NESKL:return re.escape(n)+('[a-zá-ž]{0,2}' if n in{'Omán','Benin','Niger','Čad'} else '')
    return ' '.join(w if w in{'a','nad','pod','u','na','v'} else kmen(w) if w[0].isupper() else re.escape(w[:max(3,len(w)-2)])+'[a-zá-ž]*' for w in n.split(' '))
M=[];zeme={};EN={}
for g in S['objects']['svet']['geometries']:
    p=g['properties'];n=RUCNE.get(p['a']) or CS.get(p['i']) or p['e'];zeme[p['a']]=n;EN[p['e'].lower()]=p['a'];EN[(p['j'] or '').lower()]=p['a']
    v=[vzor(n)]
    v+={'USA':['Spojen[ýé][a-z]* stát[a-zůá-ž]*','Americ[ek][a-z]*','Kaliforni[a-zí]*','Florid[aeuyě][a-z]*','Texas[ua]?'],'GBR':['Británi[ei]','Angli[ei]','Skotsk[ouae]m?'],'PSX':['Gaz[aeuy]','Palestin[aeuyě]'],'TWN':['Taiwan[ue]?m?'],'COD':['Kong[oau]'],'MMR':['Barm[aeuyě]'],'NLD':['Holandsk[ou]'],'TUR':['Tureck[ou]'],'ARE':['Emirát[a-zůá-ž]*'],'CZE':['Česk[ou]','České republi[ckz][a-z]*']}.get(p['a'],[])
    a=max(1,p['p'] or 1);M.append({'t':'zeme','n':n,'a':p['a'],'la':round(p['y'],2),'lo':round(p['x'],2),'v':'|'.join(v)})
    g['properties']={'a':p['a'],'n':n,'x':round(p['x'],2),'y':round(p['y'],2),'p':len(str(int(a)))}
EN.pop('-99',None);EN.pop('',None);EN.update({'russia':'RUS','turkey':'TUR','türkiye':'TUR','u.s.':'USA','south korea':'KOR','north korea':'PRK','czech republic':'CZE','philippines':'PHL','taiwan':'TWN','alaska':'USA','california':'USA','hawaii':'USA','nevada':'USA','ca':'USA','burma':'MMR','micronesia':'FSM'})
for g in K['objects']['kraje']['geometries']:
    k,n,la,lo=KR[g['properties']['k']];g['properties']={'k':k,'n':n}
    if k=='PHA':continue
    z=n.replace(' kraj','').replace('Kraj ','')
    M.append({'t':'kraj','n':n,'k':k,'la':la,'lo':lo,'v':(re.escape(z[:-1])+'[a-zá-ž]{1,3} kraj[a-z]*' if z!='Vysočina' else 'Vysočin[aeouyě]u?')})
# světová města: český název = název v GeoNames
SV='''Londýn=London/GB Paříž=Paris/FR Berlín=Berlin/DE Mnichov=Munich/DE Hamburk=Hamburg/DE Drážďany=Dresden/DE Lipsko=Leipzig/DE Frankfurt=Frankfurt am Main/DE Kolín nad Rýnem=Köln/DE Vídeň=Vienna/AT Linec=Linz/AT Salcburk=Salzburg/AT Bratislava=Bratislava/SK Košice=Košice/SK Žilina=Žilina/SK
Varšava=Warsaw/PL Krakov=Kraków/PL Vratislav=Wrocław/PL Gdaňsk=Gdańsk/PL Katovice=Katowice/PL Budapešť=Budapest/HU Bukurešť=Bucharest/RO Sofie=Sofia/BG Bělehrad=Belgrade/RS Záhřeb=Zagreb/HR Split=Split/HR Lublaň=Ljubljana/SI Sarajevo=Sarajevo/BA Skopje=Skopje/MK Tirana=Tirana/AL Athény=Athens/GR Soluň=Thessaloníki/GR
Řím=Rome/IT Milán=Milan/IT Benátky=Venice/IT Neapol=Napoli/IT Turín=Turin/IT Florencie=Florence/IT Janov=Genoa/IT Palermo=Palermo/IT Madrid=Madrid/ES Barcelona=Barcelona/ES Valencie=Valencia/ES Sevilla=Sevilla/ES Lisabon=Lisbon/PT Porto=Porto/PT Marseille=Marseille/FR Lyon=Lyon/FR Nice=Nice/FR Štrasburk=Strasbourg/FR
Brusel=Brussels/BE Antverpy=Antwerpen/BE Amsterdam=Amsterdam/NL Rotterdam=Rotterdam/NL Haag=The Hague/NL Lucemburk=Luxembourg/LU Curych=Zürich/CH Ženeva=Genève/CH Bern=Bern/CH Kodaň=Copenhagen/DK Stockholm=Stockholm/SE Oslo=Oslo/NO Helsinky=Helsinki/FI Reykjavík=Reykjavík/IS Dublin=Dublin/IE Edinburgh=Edinburgh/GB Manchester=Manchester/GB Liverpool=Liverpool/GB
Tallinn=Tallinn/EE Riga=Riga/LV Vilnius=Vilnius/LT Minsk=Minsk/BY Kyjev=Kyiv/UA Charkov=Kharkiv/UA Oděsa=Odesa/UA Lvov=Lviv/UA Dnipro=Dnipro/UA Záporoží=Zaporizhzhya/UA Moskva=Moscow/RU Petrohrad=Saint Petersburg/RU Istanbul=Istanbul/TR Ankara=Ankara/TR Tbilisi=Tbilisi/GE Jerevan=Yerevan/AM Baku=Baku/AZ
Jeruzalém=Jerusalem/IL Bejrút=Beirut/LB Damašek=Damascus/SY Bagdád=Baghdad/IQ Teherán=Tehran/IR Rijád=Riyadh/SA Dubaj=Dubai/AE Dauhá=Doha/QA Káhira=Cairo/EG Tripolis=Tripoli/LY Tunis=Tunis/TN Alžír=Algiers/DZ Casablanca=Casablanca/MA Nairobi=Nairobi/KE Lagos=Lagos/NG Kinshasa=Kinshasa/CD Johannesburg=Johannesburg/ZA
Kábul=Kabul/AF Islámábád=Islamabad/PK Karáčí=Karachi/PK Dillí=Delhi/IN Bombaj=Mumbai/IN Kalkata=Kolkata/IN Dháka=Dhaka/BD Káthmándú=Kathmandu/NP Bangkok=Bangkok/TH Hanoj=Hanoi/VN Singapur=Singapore/SG Jakarta=Jakarta/ID Manila=Manila/PH Peking=Beijing/CN Šanghaj=Shanghai/CN Hongkong=Hong Kong/HK Tchaj-pej=Taipei/TW Soul=Seoul/KR Pchjongjang=Pyongyang/KP Tokio=Tokyo/JP Ósaka=Osaka/JP Hirošima=Hiroshima/JP
Sydney=Sydney/AU Melbourne=Melbourne/AU Auckland=Auckland/NZ Washington=Washington/US New York=New York City/US Boston=Boston/US Chicago=Chicago/US Miami=Miami/US Houston=Houston/US Dallas=Dallas/US Los Angeles=Los Angeles/US San Francisco=San Francisco/US Seattle=Seattle/US Las Vegas=Las Vegas/US Toronto=Toronto/CA Montreal=Montréal/CA Vancouver=Vancouver/CA Ottawa=Ottawa/CA
Havana=Havana/CU Bogotá=Bogotá/CO Caracas=Caracas/VE Lima=Lima/PE Santiago=Santiago/CL São Paulo=São Paulo/BR Rio de Janeiro=Rio de Janeiro/BR Brasília=Brasília/BR Buenos Aires=Buenos Aires/AR'''
gc=geonamescache.GeonamesCache(min_city_population=5000).get_cities().values();chybi=[];vel={}
for c in gc:
    for n in{c['name'],*c.get('alternatenames',[])}:
        k=(n,c['countrycode'])
        if k not in vel or c['population']>vel[k]['population']:vel[k]=c
iso={g['properties']['i']:a for g,a in[]}
for q in re.findall(r'(\S[^=]*?)=([^/]+)/([A-Z]{2})\s*',SV):
    c=vel.get((q[1],q[2]))
    if not c:chybi.append(q);continue
    pevne={'Soul':'Soulu?|Souluem','Nice':'(?<=[Vv] )Nice','Split':'(?<=[Vv]e )Splitu','Lima':'Lim[aěyuo]u?','Sofie':'(?<=[Vv] )Sofii','Porto':'Port[ou]','Bern':'Bern[uě]?','Lagos':'Lagosu?','Baku':'Baku','Santiago':'Santiag[ou]','Haag':'Haagu?','Vídeň':'Víd(?:eň|n[ěií])[a-z]*','Budapešť':'Budapešt?ť?[ií]?','Bukurešť':'Bukurešt?ť?[ií]?','Paříž':'Paříž[ei]?','Řím':'Řím[aěu]?','Dillí':'Dillí','Valencie':'Valenci[ei]','Tunis':'(?<=[Vv] )Tunisu','Kolín nad Rýnem':'Kolín[a-zě]* nad Rýnem','Washington':'Washington[uem]*','New York':'New York[uem]*','Kyjev':'Kyjev[aěuem]*'}
    M.append({'t':'mesto','n':q[0],'c':q[2],'la':round(c['latitude'],2),'lo':round(c['longitude'],2),'v':pevne.get(q[0]) or vzor(q[0])})
if chybi:print('CHYBÍ',chybi)
# česká města a obce nad 5 000 obyvatel; víceznačná jen s předložkou
PRED={'Most','Písek','Tábor','Hranice','Ostrov','Háje','Prosek','Braník','Nové Město','Slaný','Louny','Kolín','Beroun','Trmice','Bor','Aš','Rokycany','Dobříš','Krupka','Hlinsko','Lázně','Sokolov','Orlová','Nová Paka','Nýřany','Studénka','Rosice','Litovel','Vysočany','Letná','Kamenice','Jeseník','Vítkov','Zábřeh','Duchcov','Bohnice','Bruntál','Příbor','Lovosice','Horka','Lanškroun','Hostivař','Planá','Nový Bor','Kyje','Benešov','Chodov','Michle','Žacléř','Holice','Čáslav','Černošice','Vítězná','Lysá'}
JM={'Prague':'Praha','Pilsen':'Plzeň','Brandýs nad Labem-Stará Boleslav':'Brandýs nad Labem'};vid={}
LOK={'Most':'Most(?:ě|em|u)|Mosteck[uo]','Písek':'Písk(?:u|em)|Píseck[uo]','Tábor':'Táboř?[eua]m?|Táborsk[uo]','Kolín':'Kolín[ěaem]*(?! nad)|Kolínsk[uo]','Aš':'Aši|Ašsk[uo]','Praha':'Pra(?:h|z)[aeuyo]u?','Plzeň':'Plz(?:eň|n[ěií])[a-z]*|Plzeňsk[uo]','Brno':'Brn[oaěu]m?|Brněnsk[uo]','Ústí nad Labem':'Ústí(?! nad Orlicí)[a-z]*(?: nad Labem)?|Ústeck[uo]','Ústí nad Orlicí':'Ústí nad Orlicí|Orlickoústeck[uo]','Hranice':'Hranicích|Hranicku','Zlín':'Zlín[ěaem]*|Zlínsk[uo]','Cheb':'Cheb[ueam]*|Chebsk[uo]'}
for c in sorted((c for c in gc if c['countrycode']=='CZ'),key=lambda c:-c['population']):
    n=JM.get(c['name'],c['name']).replace('-',' ');z=re.split(' (?:nad|pod|u|na) ',n)[0]
    if n in vid or (z in vid and z!='Ústí'):continue
    vid[n]=vid[z]=1;v=LOK.get(n) or vzor(z)
    if '-' in c['name'] and n==z:v=v.replace(' ','[ -]',1);n=c['name']
    if n in PRED:v='(?<=[VvZz] |[Nn]a |[Uu] |[Dd]o )(?:'+v+')|(?<=[Vv]e |[Zz]e )(?:'+v+')'
    M.append({'t':'obec','n':n,'la':round(c['latitude'],2),'lo':round(c['longitude'],2),'v':v})
R.joinpath('lib/mista.json').write_text('{"popis":"Místa pro panel výstrah. Vytváří tools/mapa.py. Zdroje: GeoNames (CC BY 4.0), Natural Earth (volné dílo), Unicode CLDR.",\n"en":'+json.dumps(EN,ensure_ascii=False,separators=(',',':'))+',\n"kraje":'+json.dumps({a:[b,c,d] for a,b,c,d in KR.values()},ensure_ascii=False,separators=(',',':'))+',\n"mista":[\n'+',\n'.join(json.dumps(m,ensure_ascii=False,separators=(',',':')) for m in M)+'\n]}\n',encoding='utf-8')
def top(T,o):
    for g in T['objects'][o]['geometries']:g.pop('id',None)
    return {'s':T['transform']['scale'],'t':T['transform']['translate'],'a':T['arcs'],'g':[[g['properties'],g['arcs'] if g['type']=='MultiPolygon' else [g['arcs']]] for g in T['objects'][o]['geometries'] if g.get('arcs')]}
from collections import Counter
pouz=Counter(a if a>=0 else ~a for g in K['objects']['kraje']['geometries'] for p in(g['arcs'] if g['type']=='MultiPolygon' else [g['arcs']]) for r in p for a in r);obrys=[a for a,n in pouz.items() if n==1]   # vnější hranice Česka ze stejných čar jako kraje
mesta=[[m['n'],m['la'],m['lo']] for m in M if m['t']=='obec' and m['n'] in('Praha','Brno','Ostrava','Plzeň','Liberec','Olomouc','České Budějovice','Hradec Králové','Ústí nad Labem','Pardubice','Zlín','Jihlava','Karlovy Vary')]
out='/* Mapa pro panel výstrah: Natural Earth (volné dílo), vytváří tools/mapa.py */\nwindow.NTV_MAPA='+json.dumps({'svet':top(S,'svet'),'kraje':{**top(K,'kraje'),'o':obrys},'mesta':mesta},ensure_ascii=False,separators=(',',':'))+';\n'
R.joinpath('assets/mapa.js').write_text(out,encoding='utf-8');print('assets/mapa.js',len(out.encode()),'B · míst',len(M),'· bodů',sum(map(len,S['arcs'])),'+',sum(map(len,K['arcs'])))
