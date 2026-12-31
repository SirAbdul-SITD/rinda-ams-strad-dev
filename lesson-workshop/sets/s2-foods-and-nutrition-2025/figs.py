import sys,math;sys.path.insert(0,'/work/ln')
from fig import *
ID='s2-foods-and-nutrition-2025-';S=Set('s2-foods-and-nutrition-2025')
def add(i,F,t,a,n=1):S.add(ID+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def box(F,x,y,w,h,t,fill='lblue',**k):F.rect(x,y,w,h,r=6,fill=fill,sw=1.8);T(F,x+w/2,y+h/2,t,halo=False,**k)
def tick(F,x,y,k=1):F.polyline([(x-7*k,y),(x-2*k,y+6*k),(x+8*k,y-7*k)],w=2.8,stroke='green')
# 1-01
F=Figure()
R=[('Moist heat','to 100 °C','boil, simmer, stew, steam, poach','lblue'),('Dry heat','150 to 250 °C','roast, grill, bake','lred'),('Hot fat','150 to 190 °C','sauté, shallow fry, deep fry','#f8e7b0'),('Two in one','brown, then simmer','braise','lgreen'),('Waves','heat in the food','microwave oven','lgrey')]
T(F,200,12,'How does heat reach the food?',bold=True)
F.line(16,30,16,30+4*58+24,w=2)
for k,(a,b,c,f) in enumerate(R):
    y=30+k*58;F.line(16,y+24,34,y+24,w=2);F.rect(34,y,134,48,r=6,fill=f,sw=1.8);T(F,101,y+15,a,bold=True,halo=False);T(F,101,y+34,b,halo=False)
    F.arrow(168,y+24,186,y+24,w=2);T(F,192,y+24,c,anchor='start',size=13.6)
add('1-01',F,'Classes of cooking methods','A list of five classes. Moist heat, to 100 °C: boil, simmer, stew, steam, poach. Dry heat, 150 to 250 °C: roast, grill, bake. Hot fat, 150 to 190 °C: sauté, shallow fry, deep fry. Two in one: braise. Waves: microwave oven.')
# 1-02
F=Figure();Q=['Food: tough or tender?','Who eats it?','Which nutrients shall stay?','Which taste and look?','How much time?','Which tools and fuel?','What does it cost?']
for k,q in enumerate(Q):
    y=6+k*42;w=330-k*26;x=200-w/2;F.path(f'M{x} {y} L{x+w} {y} L{x+w-13} {y+36} L{x+13} {y+36} Z',fill=['lblue','lgreen'][k%2],w=1.8);T(F,200,y+18,f'{k+1}  {q}',halo=False,size=14 if k<6 else 13.4)
F.arrow(200,298,200,322,w=2.6);box(F,120,324,160,36,'cooking method','mred',bold=True)
add('1-02',F,'Seven questions lead to the method','A funnel with seven questions from top to bottom: food tough or tender, who eats it, which nutrients shall stay, which taste and look, how much time, which tools and fuel, what does it cost. Out of the funnel comes the cooking method.')
# 1-03
A=[80,56,22.4,13.44];B=[80,76,53.2];assert abs(80*.7*.4*.6-A[3])<1e-9 and abs(80*.95*.7-B[2])<1e-9
F=Figure();y0=212
F.line(8,y0,392,y0,w=2)
for (x0,L,c,W,h) in((14,A,'mred',['at the\nstart','small,\nsoaked','boiled\nlong','kept\nwarm'],'Cook A'),(228,B,'mgreen',['at the\nstart','whole,\ncut late','short,\nlid on'],'Cook B')):
    T(F,x0+(96 if h=='Cook A' else 74),12,h,bold=True)
    for k,v in enumerate(L):
        x=x0+k*50;F.rect(x,y0-v*2,40,v*2,fill=c,sw=1.8);T(F,x+20,y0-v*2-10,('%.1f'%v).rstrip('0').rstrip('.'));T(F,x+20,y0+22,W[k],size=13)
T(F,200,264,'mg of vitamin C in the same leaves (example)')
add('1-03',F,'Vitamin C on two ways to the plate','Bars. Cook A: 80 mg at the start, 56 after cutting small and soaking, 22.4 after long boiling, 13.4 after keeping warm. Cook B: 80 mg at the start, 76 when washed whole and cut late, 53.2 after short cooking with the lid on.')
# 1-09
F=Figure();F.rect(8,24,384,300,r=8,fill='#f1e3cb',sw=2.2);F.line(200,24,200,324,w=1.6,dash='6 5')
T(F,104,12,'local way: swallow, soup',bold=True);T(F,296,12,'international way',bold=True)
def plate(x,y,r,f='white'):F.circle(x,y,r,fill=f,w=2);F.circle(x,y,r*.68,fill='none',w=1.2,stroke='grey')
F.circle(66,80,34,fill='lblue',w=2);F.rect(108,58,36,44,r=8,fill='lblue',sw=2);F.path('M144 66 C160 66 160 92 144 92',w=2);T(F,66,80,'wash',halo=False);T(F,126,80,'jug',halo=False)
F.circle(140,152,32,fill='mgreen',w=2);F.circle(140,152,5,fill='white',w=1.6);F.line(164,142,190,128,w=5,stroke='grey');T(F,62,152,'covered\ndish, spoon',size=13)
plate(60,250,36);F.circle(128,238,24,fill='#e8a05a',w=2);F.circle(172,250,14,fill='lblue',w=2);plate(118,292,16)
T(F,60,300,'swallow');T(F,128,204,'soup');T(F,172,278,'cup');T(F,158,304,'bones')
F.circle(296,92,30,fill='mgreen',w=2);F.circle(296,92,5,fill='white',w=1.6);F.line(322,84,350,72,w=5,stroke='grey');T(F,240,92,'dish')
plate(290,236,44)
F.line(228,196,228,280,w=4,stroke='grey')
for d in(-6,-2,2,6):F.line(228+d,192,228+d,210,w=1.4)
F.line(222,210,234,210,w=1.6)
F.path('M346 196 C338 210 338 230 344 244 L344 280 L350 280 L350 196 Z',fill='mgrey',w=1.4);F.ellipse(372,206,8,13,fill='mgrey',w=1.4);F.line(372,219,372,280,w=3,stroke='grey');F.circle(352,162,17,fill='lblue',w=2)
T(F,228,296,'fork');T(F,338,296,'knife');T(F,364,312,'spoon',size=13);T(F,318,150,'cup');T(F,290,302,'plate')
add('1-09',F,'Two ways to lay a family table','A table from above in two halves. Local way: washing bowl, jug, covered dish with serving spoon, plate for the swallow, soup bowl, cup, small plate for bones. International way: covered dish, plate, fork on the left, knife and spoon on the right, cup above the knife.')
# 1-10
F=Figure()
def pan(x,y,h,s):F.rect(x,y,188,150,r=6,fill='white',sw=1.8);T(F,x+94,y+16,h,bold=True,halo=False);T(F,x+94,y+136,s,halo=False,size=13.4)
pan(8,8,'family style','dishes go round');pan(204,8,'plate style','filled in the kitchen');pan(8,166,'help-yourself style','side table, a line of guests');pan(204,166,'tray style','one whole meal')
F.ellipse(102,82,66,34,fill='#f1e3cb',w=2)
for a in(0,60,120,180,240,300):
    x,y=102+54*math.cos(math.radians(a)),82+24*math.sin(math.radians(a));F.ellipse(x,y,9,6,fill='white',w=1.6)
F.circle(82,82,10,fill='mgreen',w=1.8);F.circle(124,82,9,fill='#e8a05a',w=1.8);F.arrow(94,82,112,82,w=2)
F.icon('pot',250,82,46);F.arrow(278,82,304,82,w=2.2)
for y in(54,82,110):F.circle(340,y,12,fill='white',w=2);F.path(f'M{334} {y+2} C334 {y-8} 346 {y-8} 346 {y+2} Z',fill='#e8a05a',w=1.2)
F.rect(30,192,142,26,fill='#f1e3cb',sw=2)
for x,f in((52,'mgreen'),(84,'#e8a05a'),(116,'white'),(148,'mred')):F.circle(x,205,9,fill=f,w=1.8)
for x in(50,84,118):F.stick(x,280,.44)
F.arrow(134,256,160,256,w=2.2)
F.rect(238,200,120,74,r=8,fill='#d8b483',sw=2.2);F.circle(272,240,19,fill='white',w=2);F.circle(308,224,12,fill='#e8a05a',w=1.8);F.circle(338,224,9,fill='lblue',w=1.8);F.circle(326,254,10,fill='#f0a030',w=1.8)
add('1-10',F,'Four ways to serve a meal at home','Four pictures. Family style: dishes on the table go round. Plate style: plates are filled in the kitchen. Help-yourself style: dishes on a side table, guests in a line. Tray style: one whole meal on a tray.')
# 2-01
F=Figure();F.circle(200,150,56,fill='white',w=2.4);F.circle(200,150,40,fill='lgreen',w=1.4);T(F,200,150,'MEAL',bold=True,halo=False)
P=[('Complete','energy, body-building,\nvegetable, water?',8,6),('Different','colour, taste, bite,\nway of cooking?',240,6),('Fitting','age, work, health,\nfaith, hour?',0,118),('In season','fresh and\ncheap now?',276,118),('Possible','time, fuel, tools,\nskill?',8,232),('Within the purse','can we\npay for it?',240,232)]
for h,t,x,y in P:
    w={0:134,276:124}.get(x,152);x=max(x,4);F.rect(x,y,w,64,r=6,fill='lblue',sw=1.8);T(F,x+w/2,y+13,h,bold=True,halo=False);T(F,x+w/2,y+41,t,halo=False,size=13.2)
add('2-01',F,'Six principles round a meal','A plate with the word meal in the middle and six boxes round it: complete, different, fitting, in season, possible, within the purse, each with its question.')
# 2-02
F=Figure();T(F,64,14,'Sunday',bold=True);T(F,328,14,'Monday',bold=True);F.line(262,6,262,276,w=1.6,dash='6 5')
box(F,8,96,112,56,'double pot\nof beans','mred',bold=True)
F.arrow(120,110,146,60,w=2.4);F.arrow(120,138,146,182,w=2.4)
box(F,148,30,104,58,'half: beans\nwith plantain','lgreen');box(F,148,160,104,58,'half: flat\nbowl, cool','lblue')
F.arrow(252,189,282,189,w=2.4);T(F,188,246,'covered, in the cold\nwithin 2 hours');box(F,284,160,108,58,'boil well:\nbean soup','lgreen');T(F,338,246,'warm up\nonly once')
add('2-02',F,'Cook once, eat twice','On Sunday a double pot of beans. One half is eaten at once with plantain. The other half cools in a flat bowl and stands covered in the cold within two hours. On Monday it is boiled well and becomes bean soup.')
# 2-03
a=[80,60,40,20,0];b=[80,45,20,5]
F=Figure();A=F.axes((0,4),(0,80),1,20,h=210,xlabel='weeks',ylabel='thousand naira left',edge='xy')
A.join(list(enumerate(a)),stroke='green',w=2.8);A.join(list(enumerate(b)),stroke='red',w=2.8,dash=True)
for i,v in enumerate(b):A.point(i,v,'' if i in(0,3) else f'{v},000','sw',fill='red')
for i,v in enumerate(a):A.point(i,v,'' if i in(0,4) else f'{v},000','ne',fill='green')
y=F.b[3]+20
F.line(40,y,76,y,w=3,stroke='green');T(F,84,y,'Danladi family, plan',anchor='start',size=13.4);F.line(236,y,272,y,w=3,stroke='red',dash=True);T(F,280,y,'Ibim, no plan',anchor='start',size=13.4)
add('2-03',F,'Food money of two families in one month','A graph of the food money left over four weeks. Both begin with 80,000 naira. With a plan 60,000, 40,000, 20,000 and 0 are left after each week. Without a plan 45,000, 20,000 and only 5,000 after week 3.')
# 2-04
F=Figure();assert (84000-32000)/4==13000
box(F,110,6,180,40,'₦84,000 for the month','mgreen',bold=True)
F.arrow(150,46,96,74,w=2.4);F.arrow(250,46,300,74,w=2.4);box(F,20,76,150,46,'dry goods, once\n₦32,000','#f1e3cb');box(F,230,76,150,46,'fresh food\n₦52,000','lgreen')
for k in range(4):
    x=8+k*98;F.arrow(305+(k-1.5)*30,122,x+45,148,w=1.8);F.rect(x,150,90,62,r=2,fill='white',sw=2);F.path(f'M{x} 150 L{x+45} 180 L{x+90} 150',fill='lblue',w=1.8);T(F,x+45,198,'₦13,000',halo=False,bold=True);T(F,x+45,228,f'week {k+1}')
T(F,200,254,'Do not open the next envelope before its week.')
add('2-04',F,'Envelopes for the weeks','84,000 naira for the month are divided: 32,000 for dry goods bought once and 52,000 for fresh food. The fresh food money lies in four envelopes of 13,000 naira, one for each week.')
# 2-05 steps
F=Figure();st=['1 Income','2 Fixed payments, reserve','3 Amount for food','4 Menus for the week','5 Foods and amounts, minus stock','6 Prices, add up','7 Compare with step 3']
for k,t in enumerate(st):
    y=6+k*48;box(F,60,y,250,36,t,{2:'mgreen',6:'mred'}.get(k,'lblue'),bold=k in(2,6))
    if k<6:F.arrow(185,y+36,185,y+47,w=2)
F.polyline([(310,312),(366,312),(366,168)],w=2);F.arrow(366,168,312,168,w=2);T(F,339,240,'does\nit fit?',anchor='middle')
add('2-05',F,'Seven steps of a food budget','Seven boxes from top to bottom: income; fixed payments and reserve; amount for food; menus for the week; foods and amounts minus stock; prices, add up; compare with step 3. An arrow leads from step 7 back to menus.')
# 2-06 table
L=[('Rice','2.5 kg','1,800',4500),('Beans','1.5 kg','1,900',2850),('Yam','1 tuber','2,500',2500),('Garri','2 kg','900',1800),('Eggs','12','220',2640),('Fresh fish','1 kg','3,200',3200),('Tomatoes, peppers, onions','','',2400),('Leaves, okra','','',1000),('Oil','0.5 litre','2,500',1250),('Fruit','','',1500)]
t=sum(x[3] for x in L);assert t==23640 and t-1800-1250==20590 and 20590-19600==990 and 20590-1100==19490
F=Figure();rows=[['Food','Amount','Price for 1, ₦','Cost, ₦']]+[[a,b or 'mixed',c or '',f'{d:,}'] for a,b,c,d in L]+[['Total','','',f'{t:,}'],['in the store: rice, oil','','','- 3,050'],['To buy','','','20,590'],['Limit','','','19,600']]
F.table(rows,x=4,w=392,size=13.6,widths=[1.7,.9,1.1,.9],fills={(11,3):'lblue',(13,3):'mred',(14,3):'mgreen'})
add('2-06',F,'The weekly list of the Hassan family','A table with food, amount, price and cost of ten lines. Total 23,640 naira. Minus 3,050 for rice and oil in the store: 20,590 naira to buy. The limit is 19,600 naira.')
# 2-07
p=[8000,6500,3400,1700];q=[7400,7900,3300,1700];assert sum(p)==19600 and sum(q)==20300
F=Figure();F.barchart({n:[a,b] for n,a,b in zip(['staples','protein','fruit, leaves','small things'],p,q)},series=['plan','spent'],ylabel='naira',step=2000,top=10000,values=False)
add('2-07',F,'Plan and spending in one week','Pairs of bars. Staples: plan 8,000, spent 7,400 naira. Body-building foods: 6,500 and 7,900. Vegetables and fruit: 3,400 and 3,300. Oil and small things: 1,700 and 1,700.')
# 2-08
F=Figure();M=[('7:00','rich pap with groundnut paste','lred'),('10:00','pawpaw, water','#f8e7b0'),('13:00','soft yam, leaf and fish sauce','lgreen'),('16:00','mashed beans or yoghurt','#f8e7b0'),('19:00','tuwo, groundnut soup','lred')]
F.line(70,20,70,20+4*56,w=3,stroke='grey')
for k,(h,t,f) in enumerate(M):
    y=20+k*56;F.circle(70,y,7,fill='blue');T(F,54,y,h,anchor='end',bold=True);big=k%2==0
    F.line(77,y,96,y,w=1.8);F.path(f'M98 {y-12} L142 {y-12} C140 {y+16} 100 {y+16} 98 {y-12} Z' if big else f'M106 {y-8} L134 {y-8} C133 {y+10} 107 {y+10} 106 {y-8} Z',fill=f,w=1.8);T(F,154,y,t,anchor='start')
T(F,200,274,'large bowl: meal; small bowl: snack; water in between',size=13.4)
add('2-08',F,'A day of a child of three','A time line with five eating times: 7:00 rich pap with groundnut paste, 10:00 pawpaw and water, 13:00 soft yam with leaf and fish sauce, 16:00 mashed beans or yoghurt, 19:00 tuwo with groundnut soup.')
# 2-09
F=Figure();F.table([['Person','Special need','Change on the plate'],['Tolu, 15','growth, iron','extra beans, fish and leaves; orange'],['Father, carries cement','heavy work, sweat','large swallow, much soup, more water'],['Aunt Sade, cashier','sits at work','small swallow, full okra and beans'],['Grandfather','weak teeth, little thirst','soft swallow, no bones, cut orange, water offered']],w=392,x=4,widths=[1.1,1.1,1.7],size=13.6,align='start')
y=F.b[3]+18;T(F,200,y,'one pot: eba, okra soup, beans, small fish, oranges',bold=True)
add('2-09',F,'One meal, four plates','A table of four persons with need and change: Tolu, 15, growth and iron: extra beans, fish, leaves, orange. Father, heavy work: large swallow, soup, water. Aunt Sade, sits at work: small swallow, full okra and beans. Grandfather: soft, no bones, cut orange, water.')
# 2-10
F=Figure();F.table([['Condition','Do','Do not'],['Diarrhoea','drink at once, go on feeding','stop food; guess the salt'],['Sickle cell disorder','much drink, leaves, beans, regular meals','fast, run dry, take iron without a test'],['Milk intolerance','small fish, leaves, a little fermented milk','large glass of milk'],['Food allergy','own pot and spoon, ask, label','"only a little"']],w=392,x=4,widths=[1,1.5,1.4],size=13.6,align='start')
add('2-10',F,'What the cook does and does not do','A table of four conditions. Diarrhoea: drink at once and go on feeding; do not stop food or guess the salt. Sickle cell disorder: much drink, leaves, beans, regular meals; no fasting, no iron without a test. Milk intolerance: small fish, leaves, a little fermented milk; no large glass of milk. Food allergy: own pot and spoon; never only a little.')
# 3-01
assert 3*200+4*300+3*400==3000
F=Figure();x=8
for n,m,c,t in((3,200,'lblue','small'),(4,300,'lgreen','middle'),(3,400,'lred','large')):
    w=n*m*384/3000;F.rect(x,196,w,34,fill=c,sw=1.8)
    for k in range(1,n):F.line(x+k*w/n,196,x+k*w/n,230,w=1.2)
    T(F,x+w/2,246,f'{n*m:,} g',bold=True);x+=w
T(F,200,270,'whole pot: 3,000 g')
for cx,n,m,c,t,r in((66,3,200,'lblue','small',26),(190,4,300,'lgreen','middle',32),(326,3,400,'lred','large',38)):
    F.path(f'M{cx-r} {100-r*.5} L{cx+r} {100-r*.5} C{cx+r-2} {100+r*.8} {cx-r+2} {100+r*.8} {cx-r} {100-r*.5} Z',fill=c,w=2);F.ellipse(cx,100-r*.5,r,r*.2,fill='white',w=2)
    T(F,cx,16,t,bold=True);T(F,cx,40,f'{m} g');T(F,cx,156,f'{n} × {m} g')
add('3-01',F,'Ten portions from one pot','Three bowls: small 200 g, middle 300 g, large 400 g. Below a bar for the pot of 3,000 g, divided into 3 small portions with 600 g, 4 middle ones with 1,200 g and 3 large ones with 1,200 g.')
# 3-02
F=Figure();F.stick(200,236,1.15,mouth='smile')
P=[('gives energy',74,40),('builds and\nrepairs',326,40),('protects and\ncontrols',70,184),('helps the mind',330,184),('joins people',200,300)]
for t,x,y in P:
    w=124;h=48;box(F,x-w/2,y-h/2,w,h,t,{'joins people':'lred'}.get(t,'lgreen'),bold=True)
F.arrow(136,66,174,112,w=2.2);F.arrow(264,66,226,112,w=2.2);F.arrow(134,184,168,184,w=2.2);F.arrow(266,184,232,184,w=2.2);F.arrow(200,274,200,248,w=2.2)
add('3-02',F,'What food does for us','A person in the middle and five boxes with arrows: food gives energy, builds and repairs, protects and controls, helps the mind, joins people.')
# 3-03 rings
F=Figure()
for r,c in((172,'white'),(130,'lgrey'),(88,'lblue'),(46,'mblue')):F.circle(200,176,r,fill=c,w=2)
T(F,200,164,'days',bold=True,halo=False);T(F,200,184,'tired, cold,\nno attention',halo=False,size=13) if False else T(F,200,186,'tired',halo=False)
T(F,200,104,'months',bold=True,halo=False);T(F,200,240,'often ill',halo=False)
T(F,200,62,'years',bold=True,halo=False);T(F,200,282,'weak bones',halo=False)
T(F,200,20,'children\'s children',bold=True,halo=False);T(F,200,326,'small, weak babies',halo=False)
add('3-03',F,'How far the rings go','Four rings like waves round a stone. Inside: days, tired. Then months: often ill. Then years: weak bones. Outside: children\'s children, small and weak babies.')
# 3-04
F=Figure()
F.rect(18,40,20,240,fill='mred',sw=2)
for y in range(52,280,12):F.line(18,y,38,y,w=1)
for y in range(40,280,24):F.line(28,y,28,y+12,w=1)
T(F,54,16,'1 wall',bold=True);T(F,58,300,'skin, linings');T(F,168,16,'2 guards',bold=True);T(F,170,306,'white blood cells\neat every germ');T(F,318,16,'3 trained team',bold=True);T(F,316,306,'antibodies fit\none germ')
def germ(x,y,r=9):
    F.circle(x,y,r,fill='green',w=1.4)
    for a in range(0,360,45):F.line(x+r*math.cos(math.radians(a)),y+r*math.sin(math.radians(a)),x+(r+4)*math.cos(math.radians(a)),y+(r+4)*math.sin(math.radians(a)),w=1.4)
def guard(x,y,d):
    F.path(f'M{x-28} {y} C{x-30} {y-30} {x+4} {y-36} {x+24} {y-22} L{x+8} {y} L{x+26} {y+20} C{x} {y+34} {x-30} {y+30} {x-28} {y} Z',fill='lblue',w=2);F.circle(x-10,y,8,fill='mblue',w=1.4)
guard(150,90,1);germ(182,90,7);guard(176,210,1);germ(208,210,7)
germ(316,150,22)
def Y(x,y,rot):
    with F.at(x,y,1,rot):F.line(0,0,0,18,w=4,stroke='red');F.line(0,0,-9,-11,w=4,stroke='red');F.line(0,0,9,-11,w=4,stroke='red')
Y(316,196,0);Y(316,104,180);Y(362,150,90);Y(270,150,270)
F.line(96,40,96,280,w=1.4,dash='5 5');F.line(244,40,244,280,w=1.4,dash='5 5')
for x,y in((60,90),(64,170),(58,240)):germ(x,y,7) if x==64 else None
T(F,64,196,'a few\npass',size=13)
add('3-04',F,'Three lines of defence','1 the wall: skin and linings, a few germs pass. 2 the guards: white blood cells that eat every germ. 3 the trained team: Y-shaped antibodies that fit exactly to one germ. Not to scale.')
# 3-05
F=Figure();F.table([['Cannot change','Can change myself','Can change together'],['age','salt and sugar','what the school kitchen sells'],['family','movement','price of fruit'],['illness from birth','tobacco, alcohol','safe ways to walk'],['','brushing teeth','advertising']],w=392,x=4,size=14)
add('3-05',F,'Risks: which ones can we change?','A table with three columns. Cannot change: age, family, illness from birth. Can change myself: salt and sugar, movement, tobacco and alcohol, brushing teeth. Can change together: what the school kitchen sells, price of fruit, safe ways to walk, advertising.')
# 3-06
F=Figure()
for x,h,L in((124,'Lunch A',[('white bread',2.5,'#f1e3cb'),('juice',.4,'#f0c060')]),(280,'Lunch B',[('brown bread',6,'#c89464'),('beans',7,'mred'),('orange',2.4,'#f0a030')])):
    y=234
    for n,v,c in L:
        F.rect(x-34,y-v*13,68,v*13,fill=c,sw=1.8)
        if v>1:T(F,x+(42 if x>200 else -42),y-v*6.5-(6 if v==2.5 else 0),f'{n}\n{v:g} g',anchor='start' if x>200 else 'end')
        else:F.label(f'{n} {v:g} g',x-20,y-v*6.5,x-40,y-26)
        y-=v*13
    t=sum(v for _,v,_ in L);T(F,x,y-12,f'{t:g} g',bold=True);T(F,x,250,h,bold=True)
F.line(20,234,380,234,w=2);T(F,200,274,'grams of fibre')
add('3-06',F,'Fibre in two lunches','Two stacked bars. Lunch A: white bread 2.5 g and juice 0.4 g, together 2.9 g of fibre. Lunch B: brown bread 6 g, beans 7 g, orange 2.4 g, together 15.4 g.')
# 3-07
F=Figure();F.stick(200,246,1.05,mouth='smile')
P=['price','place','time','friends','family','faith','taste','mood','advertising','knowledge']
for k,t in enumerate(P):
    a=math.radians(90-k*36);x=200+152*math.cos(a);y=186-164*math.sin(a);w=86;h=28
    box(F,x-w/2,y-h/2,w,h,t,'lblue' if k%2 else 'lgreen')
    f=.70 if abs(math.cos(a))<.7 else .56
    if k==5:F.arrow(200,334,200,256,w=2)
    elif k==0:F.arrow(200,38,200,120,w=2)
    else:F.arrow(200+(152*.68)*math.cos(a),186-(164*.80)*math.sin(a),200+152*.33*math.cos(a),186-164*.42*math.sin(a),w=2)
add('3-07',F,'Ten things that pull at our choice','A person in the middle; ten boxes in a ring with arrows to the person: price, place, time, friends, family, faith, taste, mood, advertising, knowledge.')
# 3-08
W=['1101101','1010110','1110111','1111011'];n=[w.count('1') for w in W];assert n==[5,4,6,6] and sum(n)==21
F=Figure();T(F,200,12,'When I come home, then I eat a fruit.',bold=True)
for d,t in enumerate(['Mon','Tue','Wed','Thu','Fri','Sat','Sun']):T(F,92+d*38,38,t,size=13.4)
T(F,362,38,'done')
for r,w in enumerate(W):
    y=52+r*42;T(F,38,y+20,f'week {r+1}',bold=True)
    for d,c in enumerate(w):
        F.rect(73+d*38,y,38,42,fill='white',sw=1.5)
        if c=='1':tick(F,92+d*38,y+21)
        else:F.circle(92+d*38,y+21,8,w=2,stroke='red')
    T(F,366,y+20,f'{n[r]} of 7')
T(F,200,238,'21 of 28 days = 75%',bold=True)
add('3-08',F,'A tick sheet for four weeks','A sheet with four weeks of seven days. A tick means done, a circle not done. Week 1: 5 of 7, week 2: 4, week 3: 6, week 4: 6. Together 21 of 28 days, 75 percent.')
# 3-09
F=Figure();F.cycle(['soil','cowpea\nplant','harvest,\ndrying','transport,\nmarket','kitchen','plate','peels,\ncompost'],title='life of\na cowpea',fill='lgreen')
add('3-09',F,'A closed circle: the life of a cowpea','A ring of seven boxes with arrows: soil, cowpea plant, harvest and drying, transport and market, kitchen, plate, peels and compost, and back to the soil.')
# 3-11
F=Figure();C=['plan, buy what is needed','in season, from near','more beans, varied staples','save fuel and water','keep and preserve','sort waste, compost']
for k,t in enumerate(C):
    y=212-k*40;x=10+k*24;w=226;F.rect(x,y,w,40,fill=['lgreen','lblue'][k%2],sw=1.8);T(F,x+w/2,y+20,f'{k+1}  {t}',halo=False,size=13.6)
F.arrow(300,206,366,112,w=3);T(F,342,232,'less waste,\nless cost,\nbetter food',bold=True)
add('3-11',F,'Six good choices','Six steps one above the other: plan and buy what is needed; in season and from near; more beans and varied staples; save fuel and water; keep and preserve; sort waste and compost. An arrow upwards: less waste, less cost, better food.')
S.save()
