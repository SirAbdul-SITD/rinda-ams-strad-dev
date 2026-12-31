import sys,json;sys.path.insert(0,'/work/ln')
from fig import *
from math import sin,cos,pi
B='s2-home-management';I=B+'-2025-';S=Set(B+'-2025')
OLD=json.load(open(f'/work/ln/out/{B}.figures.json'));ON={n['id']:n for n in json.load(open(f'/work/ln/out/{B}.json'))['notes']}
def t(F,x,y,s,a='start',b=False,z=None,**k):F.text(x,y,s,anchor=a,bold=b,size=z,halo=False,**k)
def tab(note,n,rows,title,alt,**k):
    F=Figure();k.setdefault('w',386);F.table(rows,**k);S.add(I+note,n,F,title,alt)
W3=[1,1.4,1.4]
tab('1-03',1,[['','Physical fatigue','Psychological fatigue'],['What is tired','the muscles','the mind and will'],['Causes','heavy or long work, bad posture, heat, hunger, thirst, no sleep, illness','boredom, failure again and again, worry, no thanks'],['Example','cutting grass for two hours in the sun','sorting beans alone; a zip that breaks three times'],['What helps','rest, water, food, sleep, better tools','change, company, music, a small goal, help, praise']],'Two kinds of fatigue','A table that compares physical fatigue of the muscles with psychological fatigue of the mind: causes, an example and what helps.',widths=W3,firstcol=True,align='start')
F=Figure();F.flow(['1 Say no and leave,\nif that is possible','2 Tell an adult you trust;\nif no help comes, tell the next','3 Keep messages, write down\nday and place','Hospital or referral centre\nat once after sexual violence'],w=290)
S.add(I+'1-05',1,F,'What to do when somebody crosses the line','A chain of four boxes: say no and leave if possible; tell a trusted adult and the next one if no help comes; keep messages and write down day and place; hospital or referral centre at once after sexual violence.')
tab('1-06',1,[['A child has the right to','so the family'],['life and health','gives food, vaccines, clinic, safe sleep'],['a name and birth registration','registers the birth'],['education','sends boys and girls alike to school'],['protection','never beats, sells, marries off or overworks'],['be heard','listens before it decides'],['rest and play','leaves time each day'],['dignity and privacy','does not insult or shame'],['no discrimination','treats all children alike, with or without disability']],'Rights of the child and what the family does','A table of eight rights of the child, from life and health to no discrimination, with what the family does for each.',widths=[1.2,1.6],align='start')
tab('1-07',1,[['','Bacteria, parasites','Viruses'],['Examples','gonorrhoea, chlamydia, syphilis, trichomoniasis','HIV, hepatitis B, herpes, HPV'],['Treatment','can be cured with the right medicine','no quick cure; medicine controls HIV, hepatitis B, herpes'],['Vaccine','none in general use','hepatitis B, HPV'],['Test','yes, at the clinic','yes, at the clinic']],'STIs that can be cured and STIs that can be controlled','A table: infections by bacteria and parasites can be cured with the right medicine; virus infections can be controlled, and vaccines protect from hepatitis B and HPV.',widths=[.85,1.3,1.4],firstcol=True,align='start')
tab('1-08',1,[['','Ebola','COVID-19','Lassa fever'],['Known since','1976','2019','1969'],['Way to us','body fluids of sick or dead; sick wild animals','breath: droplets, fine particles','food and dust with rat urine; body fluids'],['Incubation','2 to 21 days','up to 14 days','2 to 21 days'],['Signs','fever, vomiting, diarrhoea, bleeding','fever, cough, loss of smell','fever, sore throat, later bleeding'],['Protect','no touching, soap, call health team','air, distance, mask, vaccine','closed food, no rats, soap']],'Three viral diseases compared','A table that compares Ebola, COVID-19 and Lassa fever: known since, way to people, incubation, signs and protection.',widths=[.95,1.2,1.1,1.2],firstcol=True,align='start')
# food tests: five tubes
F=Figure()
def tube(x,c1,c2,n,a,b):
    F.path(f'M{x-15} 60 L{x-15} 150 Q{x-15} 166 {x} 166 Q{x+15} 166 {x+15} 150 L{x+15} 60 Z',fill=c2,stroke='none');F.path(f'M{x-15} 40 L{x-15} 150 Q{x-15} 166 {x} 166 Q{x+15} 166 {x+15} 150 L{x+15} 40');F.line(x-15,60,x+15,60,w=1.4);F.line(x-20,40,x-13,40);F.line(x+13,40,x+20,40)
    t(F,x,18,n,'middle',True);t(F,x,206,a,'middle');t(F,x,262,b,'middle',True)
tube(48,0,'#33406b','starch','iodine','blue-black');tube(146,0,'#b5532f','sugar','Benedict\'s\nand heat','green to\nbrick red');tube(248,0,'#9a7fb8','protein','hydroxide and\ncopper sulphate','violet')
F.rect(312,52,76,108,fill='#c9a878',sw=1.6);F.ellipse(350,92,17,12,fill='#f0e4cd',w=1.2);t(F,350,130,'spot stays','middle',z=13);t(F,350,18,'fat','middle',True);t(F,350,206,'brown\npaper','middle');t(F,350,262,'clear spot','middle',True)
S.add(I+'2-03',1,F,'Four food tests and their signs','Three test tubes and a paper: starch with iodine becomes blue-black; reducing sugar with Benedict\'s solution and heat becomes green to brick red; protein with hydroxide and copper sulphate becomes violet; fat leaves a clear spot on brown paper.')
tab('2-04',1,[['Nutrient','What heat does','Rule for the cook'],['Protein','sets; too long: tough','mild heat, short time for egg and fish'],['Starch','swells, thickens; browns when dry','cold water first, stir'],['Sugar','melts, browns, burns','low heat, watch it'],['Fat','melts; smokes when too hot','no smoking oil'],['Minerals','stay, but go into the water','use the water'],['Vitamins A, D','mostly stay','a little oil helps'],['Vitamins B, C','go into water; C destroyed by heat and air','lid, little water, short time, no soda']],'What heat does to nutrients','A table of nutrients with the effect of heat and a rule for the cook: protein sets, starch swells, sugar browns, fat melts, minerals go into the water, vitamins B and C are partly lost.',widths=[1,1.5,1.5],firstcol=True,align='start')
# store: fridge, shelf, clay cooler
F=Figure();F.rect(8,24,120,226,r=8,fill='white');F.rect(16,32,104,40,fill='lgrey');t(F,68,46,'freezer -18 °C'.replace('-','−'),'middle',z=13);t(F,68,62,'date on packs','middle',z=13)
for y,a in((76,'cooked food'),(116,'eggs, milk'),(156,'raw meat, fish\nin a closed bowl'),(204,'leaves, fruit')):
    F.rect(16,y,104,36 if y!=156 else 44,fill='lblue' if y!=156 else 'lred',sw=1.4);t(F,68,y+(18 if y!=156 else 22),a,'middle',z=13)
t(F,68,12,'refrigerator, 4 °C','middle',True)
t(F,268,12,'dry store: cool, dark, airy','middle',True)
F.line(146,24,146,134,w=3);F.line(390,24,390,134,w=3)
for y in(76,134):F.line(146,y,390,y,w=3)
for x,a in((180,'rice'),(240,'beans'),(300,'salt'),(358,'flour')):F.rect(x-23,38,46,36,r=5,fill='lgreen',sw=1.6);F.rect(x-19,31,38,8,r=2,fill='mgrey',sw=1.4);t(F,x,56,a,'middle')
for i in range(4):F.ellipse(172+30*i,121,17,9,rot=8,fill='lred',w=1.5)
t(F,228,95,'yams, single','middle')
F.path('M322 134 C312 112 326 98 338 96 L346 96 C360 98 372 112 362 134 Z',fill='white',w=1.5);[F.circle(x,y,7,fill='lred',w=1.2) for x,y in((332,125),(346,126),(338,112),(352,113))];t(F,372,86,'onions','end')
F.rect(165,146,90,42,fill='lgreen');t(F,210,167,'drum: maize','middle',z=13);F.rect(280,146,90,42,fill='lgreen');t(F,325,167,'drum: millet','middle',z=13);F.line(152,190,384,190,w=3);[F.line(x,190,x,199,w=3) for x in(165,268,370)]
F.path('M176 214 L250 214 L240 276 L186 276 Z',fill='mred');F.path('M190 208 L236 208 L230 264 L196 264 Z',fill='white');F.line(176,206,250,206,w=5,stroke='blue');F.label('damp cloth',246,206,290,206);F.label('wet sand',241,240,290,232);F.label('leaves in the\ninner pot',216,240,296,264)
S.add(I+'2-05',1,F,'Where food is kept','A refrigerator with cooked food above and raw meat and fish in a closed bowl below, vegetables in the drawer; a dry store with closed tins, yams side by side, onions in a net and a drum of maize; a clay pot cooler with wet sand between two pots.')
tab('2-06',1,[['Method','Takes from germs','Local foods'],['drying','water','okro, pepper, fish, yam chips'],['salting','water','fish, meat'],['smoking','water; smoke harms germs','catfish, meat'],['much sugar','water','jam, candied peel'],['chilling, freezing','warmth: they sleep','fish, meat, leaves'],['boiling, bottling','life; then no air enters','sour fruit juice'],['vinegar, fermenting','sour: they cannot grow','ogi, nono, pepper in vinegar']],'How preservation stops germs','A table of seven methods, drying, salting, smoking, much sugar, chilling and freezing, boiling and bottling, vinegar and fermenting, with what each takes from the germs and local foods.',widths=[1.1,1.4,1.4],firstcol=True,align='start')
tab('2-07',1,[['Mixture','Flour : liquid','Feels','Products'],['pouring batter','1 : 1','runs like cream','pancakes'],['dropping batter','2 : 1','falls from a spoon','puff-puff, cake'],['soft dough','3 : 1','soft, can be handled','bread, buns, doughnuts'],['stiff dough','4 : 1 or drier','firm, rolls out','chin chin, pastry, biscuits']],'Batters and doughs','A table of four flour mixtures with flour and liquid by volume: pouring batter 1 to 1, dropping batter 2 to 1, soft dough 3 to 1, stiff dough 4 to 1 or drier, how each feels and what is made of it.',widths=[1.1,1,1.2,1.3],firstcol=True)
F=Figure();F.path('M96 70 L96 196 Q96 212 112 212 L288 212 Q304 212 304 196 L304 70');F.rect(99,176,202,32,fill='#e8d3a4',sw=0) if 0 else F.path('M98 178 L302 178 L302 196 Q302 210 288 210 L112 210 Q98 210 98 196 Z',fill='#e8d3a4',stroke='none')
F.dots([(100,182),(300,182),(296,206),(104,206)]) ;F.path('M88 66 Q200 34 312 66 Z',fill='lgrey');F.rect(190,38,20,10,r=3,fill='mgrey')
F.rect(140,150,12,28,fill='mgrey',sw=1.6);F.rect(248,150,12,28,fill='mgrey',sw=1.6);F.rect(116,142,168,8,fill='mgrey',sw=1.6)
for x in(134,167,200,233,266):F.path(f'M{x-14} 142 Q{x-15} 126 {x-5} 122 Q{x+2} 116 {x+8} 124 Q{x+16} 128 {x+14} 142 Z',fill='lred',w=1.6)
for x in(140,170,200,230,260):F.path(f'M{x} 240 Q{x-9} 228 {x} 216 Q{x+9} 228 {x} 240 Z',fill='mred',w=1.2)
F.rect(110,242,180,10,fill='mgrey',sw=1.6)
F.label('lid',290,60,330,40);F.label('buns on a\ngreased tray',274,132,318,108);F.label('ring or\nstones',254,164,320,158);F.label('3 cm dry\nsand',110,196,76,196);F.label('medium\nflame',142,230,80,240)
S.add(I+'2-08',1,F,'A heavy pot as an oven','A pot cut open: 3 cm of dry sand on the bottom, a ring or stones on it, a greased tray with buns on the ring, a lid on top and a medium flame below.')
tab('2-09',1,[['Work','Things','Watch'],['collecting','basket, bag, bucket with lid','airy; empty often'],['washing','basin, bucket, scrubbing board, brush, machine','smooth, no rust'],['drying','line, pegs, rack, hanger','clean the line first'],['finishing','iron, ironing table, sprinkler, starch sieve','cable, heel, plug'],['storing','cupboard, hanger, box','dry, closed']],'Laundry equipment by its work','A table of laundry equipment in five groups: collecting, washing, drying, finishing and storing, with what to watch.',widths=[.9,1.6,1.2],firstcol=True,align='start')
tab('2-10',1,[['','Soap','Detergent'],['made of','fat or oil and alkali','factory cleaners, often from oil'],['hard water','scum, much soap needed','works well'],['cold water','dissolves slowly','works well'],['skin and fine cloth','milder','dries the skin; use little'],['use for','hand wash, baby things, wool as jelly','machine, greasy and dark things'],['rinsing','until no scum','very well, three times']],'Soap and detergent compared','A table that compares soap and detergent: what they are made of, hard water, cold water, skin and fine cloth, use and rinsing.',widths=[1,1.3,1.4],firstcol=True,align='start')
tab('2-11',1,[['Stain','First','Then'],['tea, zobo, fruit','cold water','lime and salt or soap'],['blood, egg, milk','cold salt water, 30 minutes','soap, normal wash'],['oil, butter','flour or powder takes it up','washing-up liquid, warm water'],['ball pen ink','cloth below, few drops of spirit','soap; rinse'],['grass','soap','a little spirit'],['rust','lime and salt, in the sun','rinse well'],['mud','let it dry, brush','soap'],['mould','brush outside','soap, sun; white cotton: bleach']],'First and second help for stains','A table of eight kinds of stains with what is done first and what is done then.',widths=[1.1,1.3,1.3],firstcol=True,align='start')
# care symbols
F=Figure()
def tub(x,y,s='',hand=False,cross=False):
    F.path(f'M{x-24} {y-14} L{x-18} {y+18} L{x+18} {y+18} L{x+24} {y-14}');F.path(f'M{x-22} {y-6} Q{x-16} {y-12} {x-10} {y-6} Q{x-4} {y} {x+2} {y-6} Q{x+8} {y-12} {x+14} {y-6} Q{x+18} {y-2} {x+22} {y-6}',w=1.6)
    if s:t(F,x,y+7,s,'middle',True)
    if hand:F.path(f'M{x-14} {y-22} L{x-2} {y+8} Q{x+4} {y+14} {x+10} {y+8} L{x+4} {y-4} L{x-6} {y-24} Z',fill='white',w=1.5)
def iron(x,y,n):
    F.path(f'M{x-24} {y+14} Q{x-22} {y-4} {x} {y-6} L{x+16} {y-6} L{x+24} {y+14} Z');F.path(f'M{x-8} {y-6} L{x-4} {y-16} L{x+12} {y-16} L{x+16} {y-6}');[F.circle(x+(i-(n-1)/2)*9,y+5,2.4,fill='ink') for i in range(n)]
def X(x,y):F.line(x-24,y-20,x+24,y+22,stroke='red',w=2.6);F.line(x+24,y-20,x-24,y+22,stroke='red',w=2.6)
P=[(50,40),(150,40),(250,40),(350,40),(50,140),(150,140),(250,140),(350,140)]
C=['wash, up to\n40 degrees','wash by hand','bleach\nallowed','do not\nbleach','cool iron','hot iron','dry on a line','dry cleaning']
tub(*P[0],'40');tub(*P[1],hand=True)
for q in(2,3):x,y=P[q];F.polygon([(x-22,y+18),(x+22,y+18),(x,y-20)])
X(*P[3]);iron(*P[4],1);iron(*P[5],3);x,y=P[6];F.rect(x-20,y-20,40,40);F.curve([(x-20,y-20),(x,y-8),(x+20,y-20)],w=1.8);F.circle(P[7][0],P[7][1],20);t(F,P[7][0],P[7][1],'P','middle',True,16)
for (x,y),c in zip(P,C):t(F,x,y+42,c,'middle')
S.add(I+'3-01',1,F,'Signs on a care label','Eight care symbols: tub with 40, tub with a hand, triangle for bleach, crossed triangle for do not bleach, iron with one dot, iron with three dots, square with a curved line for drying on a line, circle with P for dry cleaning.')
# cupboard
F=Figure();F.rect(70,14,260,300,r=4,fill='white',sw=3);F.line(200,72,200,262);F.line(70,72,330,72);F.line(70,262,330,262);F.line(200,120,330,120);F.line(200,168,330,168);F.line(200,215,330,215)
F.rect(86,30,90,38,fill='lgrey',sw=1.5);t(F,131,49,'blankets','middle');F.rect(216,34,90,34,fill='lgrey',sw=1.5);t(F,261,51,'feast plates','middle',z=13)
F.line(74,86,196,86,w=3)
for x,c in((92,'lblue'),(116,'lgreen'),(140,'lred'),(164,'lblue')):
    F.path(f'M{x} 86 L{x} 94',w=1.6);F.path(f'M{x} 94 L{x+10} 104 L{x+8} 200 L{x-8} 200 L{x-10} 104 Z',fill=c,w=1.5)
t(F,134,222,'shirts, gowns','middle')
def pile(x,y,n,c,w=52):[F.rect(x-w/2,y-7*(i+1),w,7,r=3,fill=c,sw=1.2) for i in range(n)]
pile(232,118,4,'lgreen');t(F,296,98,'pullovers','middle',z=13);pile(232,166,5,'lblue');t(F,296,146,'towels','middle',z=13);pile(232,213,5,'lgrey');t(F,296,194,'sheets','middle',z=13);pile(232,260,3,'lred');t(F,294,240,'underwear','middle',z=13)
for x in(90,128):F.path(f'M{x} 306 L{x} 296 Q{x+10} 292 {x+14} 286 L{x+30} 286 L{x+30} 306 Z',fill='mgrey',w=1.5)
t(F,132,274,'shoes','middle');F.rect(212,276,104,32,fill='lgrey',sw=1.5);t(F,264,292,'mattress covers','middle',z=13)
t(F,10,45,'seldom\nused');t(F,10,170,'often\nused');t(F,10,288,'heavy');t(F,200,332,'a list of all things hangs inside the door','middle')
S.add(I+'3-02',1,F,'A cupboard in order','A cupboard: seldom used blankets and feast plates on top; shirts and gowns on hangers on the left; piles of pullovers, towels, sheets and underwear on the right; shoes and heavy covers at the bottom.')
tab('3-08',1,[['Law or body','Protects','Complaints about'],['FCCP Act 2018, FCCPC','fair prices, information, safe and sound goods','shops, services, false advertising'],['NAFDAC','food, medicines, cosmetics, packaged water, chemicals','expired, unregistered, false goods'],['SON','standards for goods','cables, tiles, tyres, cylinders'],['Weights and measures law','true scales, pumps, metre rules','short weight and measure'],['Local health office','clean markets and kitchens','dirty food places'],['Courts; small claims in some states','contracts','money that is not paid back']],'Laws and bodies that protect the consumer','A table of six laws or bodies with what they protect and which complaints they take.',widths=[1.2,1.4,1.3],firstcol=True,align='start')
F=Figure();F.flow(['Do I need it?','What may I spend?','What do I know? Three sources','Which gives most for the money?','Does it harm anybody?','Buy, keep the receipt'],w=250)
S.add(I+'3-09',1,F,'The way of a wise purchase','A chain of six boxes: do I need it, what may I spend, what do I know from three sources, which gives most for the money, does it harm anybody, buy and keep the receipt.')
F=Figure();A=[('farmer',20000),('village trader',2500),('transporter',6000),('wholesaler',4500),('retailer',9000),('shop: packing, rent',3000)];b=0;k=205/45000
for i,(n,v) in enumerate(A):
    y=16+36*i;F.rect(130+b*k,y,v*k,26,fill='lgreen' if i==0 else 'mblue',sw=1.5);t(F,122,y+13,n,'end');b+=v;t(F,130+b*k+6,y+13,('' if i==0 else '+')+f'{v:,}')
assert b==45000
F.line(130,8,130,236);F.line(130,240,130+45000*k,240,w=1.4) if 0 else F.dim((130,226),(130+45000*k,226),'buyer pays ₦45,000',off=16)
S.add(I+'3-10',1,F,'From 20,000 to 45,000 naira','Bars like a staircase for one basket of tomatoes: farmer 20,000, village trader 2,500, transporter 6,000, wholesaler 4,500, retailer 9,000, shop 3,000; together 45,000 naira.')
F=Figure()
for i,(a,c,e) in enumerate([('Refuse','lgreen','no bag for one loaf'),('Reduce','lgreen','refill, cook what is eaten'),('Reuse','lblue','jars, bottles, old cloth'),('Repair','lblue','shoes, buckets, chairs'),('Recycle','lgrey','tins, paper, compost')]):
    w=370-40*i;F.rect(200-w/2,10+48*i,w,44,fill=c);t(F,200,24+48*i,f'{i+1} {a}','middle',True);t(F,200,41+48*i,e,'middle',z=13)
S.add(I+'3-11',1,F,'Five Rs, the first saves most','Five bars that grow shorter from above: refuse, reduce, reuse, repair, recycle, each with an example.')
S.save()
