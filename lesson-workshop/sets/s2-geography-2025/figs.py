import sys,math,random;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-geography']
from geolib import *
S=Set('s2-geography-2025')
def add(i,n,F,t,a):S.add('s2-geography-2025-'+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
# 1-01-1 water store
F=Figure();sc=300/1000;y=36
T(F,200,14,'All water of the earth = 1,000 litres',bold=True)
F.rect(20,y,360*.975,44,fill='mblue');F.rect(20+351,y,9,44,fill='white');T(F,195,y+22,'salt water 975 litres',halo=False)
F.line(371,y+44,20,y+92,dash='4 4',w=1.3);F.line(380,y+44,380,y+92,dash='4 4',w=1.3);T(F,374,y+80,'fresh water 25 litres, enlarged:',size=13,anchor='end')
w=[17.2,7.5,.3];assert abs(sum(w)-25)<1e-9;x=20
for v,f in zip(w,('white','lblue','blue')):F.rect(x,y+92,v/25*360,44,fill=f);x+=v/25*360
T(F,20+17.2/50*360,y+114,'ice 17 litres',halo=False);T(F,20+(17.2+3.75)/25*360,y+107,'ground water',halo=False,size=13);T(F,20+(17.2+3.75)/25*360,y+123,'7.5 litres',halo=False,size=13)
F.arrow(378,y+162,378,y+139);T(F,384,y+174,'lakes, rivers, soil, air: less than half a litre',anchor='end',size=13)
add('1-01',1,F,'The water store of the earth as 1,000 litres','A bar for 1,000 litres: 975 litres are salt water and a thin strip of 25 litres is fresh. The strip enlarged: ice 17 litres, ground water 7.5 litres, lakes, rivers, soil and air less than half a litre.')
# 1-01-2 four components
F=Figure();B={'AIR':(200,58,'lgrey'),'LIFE':(66,190,'lgreen'),'WATER':(334,190,'lblue'),'LAND':(200,322,'lred')}
F.icon('sun',46,44,50);T(F,46,82,'energy',size=13);F.arrow(76,48,136,54,w=2.4,stroke='red')
for n,(x,y,f) in B.items():F.rect(x-54,y-22,108,44,r=8,fill=f);T(F,x,y,n,bold=True,halo=False)
def two(P,Q,off=9):
    a=math.atan2(Q[1]-P[1],Q[0]-P[0]);dx,dy=-math.sin(a)*off,math.cos(a)*off
    F.arrow(P[0]+dx,P[1]+dy,Q[0]+dx,Q[1]+dy);F.arrow(Q[0]-dx,Q[1]-dy,P[0]-dx,P[1]-dy)
two((154,92),(98,158));two((246,92),(302,158));two((98,222),(154,288));two((302,222),(246,288));two((124,190),(276,190),8)
T(F,62,112,'oxygen,\ncarbon dioxide',size=13);T(F,338,112,'evaporation,\nrain',size=13);T(F,58,264,'minerals,\nsoil from\ndead things',size=13);T(F,344,264,'wearing down,\nmud, minerals',size=13);T(F,200,168,'drinking, sap, breath',size=13)
F.arrow(200,298,200,82,both=True,dash='5 4');T(F,200,244,'dust, volcanic gas',size=13)
add('1-01',2,F,'The four components exchange matter and energy','Four boxes: air at the top, life on the left, water on the right, land at the bottom. Arrows in both directions join them: oxygen and carbon dioxide, evaporation and rain, minerals and soil, wearing down and mud, drinking and breath, dust and volcanic gas. The sun gives energy.')
# 1-11-1 slopes
F=Figure()
shapes=(('even',lambda t:t),('convex',lambda t:1-(1-t)**2.4),('concave',lambda t:t**2.4))   # t 0 foot (left) .. 1 top
for j,(n,f) in enumerate(shapes):
    x0,w,yb,h=14+j*130,112,250,96
    T(F,x0+w/2,14,n,bold=True);F.rect(x0,28,w,96,sw=1.6)
    pts=[(x0+w*i/40,yb-h*f(i/40)) for i in range(41)]
    F.path('M'+' L'.join(f'{a:.1f} {b:.1f}' for a,b in pts+[(x0+w,yb+10),(x0,yb+10)])+' Z',fill='lgreen')
    for q in(1,2,3,4,5):
        lv=q/5.5;t=next(i/1000 for i in range(1001) if f(i/1000)>=lv);X=x0+w*t
        F.curve([(X+3,30),(X,76),(X+3,122)],stroke='red',w=1.7);F.line(X,124,X,yb-h*lv,dash='3 4',w=1,stroke='grey')
    T(F,x0+14,274,'foot',size=13);T(F,x0+w-12,274,'top',size=13)
T(F,200,298,'above: contours (every 50 m)   below: side view',size=13)
add('1-11',1,F,'Even, convex and concave slope','Three pairs of drawings with the foot on the left and the top on the right. Even slope: contours at equal distances. Convex slope: contours crowd at the foot. Concave slope: contours crowd at the top. Below each the side view.')
# 1-11-2 drainage
F=Figure()
def riv(P,w=2):F.curve(P,stroke='blue',w=w)
C=[(8,24),(206,24),(8,200),(206,200)]
for (x,y),t in zip(C,('dendritic','trellis','radial','centripetal')):F.rect(x,y,186,142,sw=1.5);T(F,x+93,y-11,t,bold=True)
x,y=C[0];riv([(x+93,y+142),(x+90,y+100),(x+98,y+60),(x+92,y+12)],3.4)
for a,b,c,d,e,g in((90,104,60,84,22,70),(97,68,130,50,166,40),(95,40,70,28,46,14),(92,118,126,100,164,92)):riv([(x+a,y+b),(x+c,y+d),(x+e,y+g)],2.4)
for a,b,c,d in((60,84,48,54),(130,50,140,18),(126,100,142,74),(40,76,18,100),(130,50,162,66)):riv([(x+a,y+b),(x+c,y+d)],1.6)
x,y=C[1]
for i,X in enumerate((38,93,148)):riv([(x+X,y+8),(x+X+2,y+60),(x+X,y+122)],2.6)
riv([(x+6,y+122),(x+93,y+124),(x+185,y+130)],3.6)
for X in(38,93,148):
    for i,Yy in enumerate((26,54,82,104)):
        s=1 if i%2 else -1;riv([(x+X,y+Yy),(x+X+s*21,y+Yy)],1.7)
for X in(12,66,121,174):F.line(x+X,y+12,x+X,y+112,w=5,stroke='mgrey') if X in(66,121) else None
x,y=C[2];F.polygon([(x+93,y+58),(x+82,y+78),(x+104,y+78)],fill='mgrey')
for a in range(0,360,45):
    P=pol(x+93,y+71,20,a);Q=pol(x+93,y+71,44,a+8);R=pol(x+93,y+71,64,a-2);F.curve([P,Q,R],stroke='blue',w=2.2);A=pol(x+93,y+71,60,a);F.arrow(*Q,*R,stroke='blue',w=2)
x,y=C[3];F.ellipse(x+93,y+71,22,14,fill='mblue',stroke='blue')
for a in range(20,380,45):
    P=pol(x+93,y+71,66,a);Q=pol(x+93,y+71,44,a+8);R=pol(x+93,y+71,25,a);F.curve([P,Q,R],stroke='blue',w=2.2);F.arrow(*Q,*R,stroke='blue',w=2)
T(F,200,360,'grey triangle: high centre   blue: lake in a low centre',size=13);T(F,200,378,'grey bars: bands of hard rock',size=13)
add('1-11',2,F,'Four patterns of rivers seen from above','Dendritic: streams join like branches of a tree. Trellis: long parallel streams with short tributaries at right angles between bands of hard rock. Radial: streams run out from a high centre. Centripetal: streams run in to a lake in a low centre.')
# 2-08-1 dams
F=Figure();m=nig(F,states=False,rivers=False);quiet(F,lambda:[K._pmap(F,m,[p for p in P if 3.55<p[0]<13.3 and p[1]<11.75],False,stroke='blue',w=2.4) for R_n in ('Niger','Benue') for P in K._maps()['N']['rivers'][R_n] if len([p for p in P if 3.55<p[0]<13.3 and p[1]<11.75])>1])
X,Y=m.p(13.8,13.1);F.ellipse(X,Y,8,8,fill='mblue',stroke='blue');T(F,X-16,Y+12,'Lake Chad',anchor='end',size=13);T(F,*m.p(4.6,8.3),'River\nNiger',size=13,color='blue');T(F,*m.p(10.4,7.75),'River Benue',size=13,color='blue')
DM=[('1',4.6,9.86),('2',4.8,9.14),('3',6.84,9.97),('4',6.3,9.9),('5',8.4,11.43),('6',8.02,11.68),('7',5.9,13.5),('8',11.48,10.32)]
for t,a,b in DM:
    X,Y=m.p(a,b);X+={'3':7,'4':-7,'5':7,'6':-7}.get(t,0);F.rect(X-9,Y-9,18,18,fill='lblue' if t in'1234' else 'white',sw=1.6);T(F,X,Y,t,bold=True,halo=False,size=13,ok=True)
X,Y=m.p(6.8,5.7);F.circle(X,Y,7,fill='mblue',stroke='blue');T(F,X+14,Y+3,'Oguta Lake',anchor='start',size=13)
y=366
for i,t in enumerate(('1 Kainji (Niger)','2 Jebba (Niger)','3 Shiroro (Kaduna)','4 Zungeru (Kaduna)','5 Tiga (Kano River)','6 Challawa Gorge','7 Goronyo (Rima)','8 Dadin Kowa (Gongola)')):T(F,24+(i%2)*190,y+(i//2)*18,t,anchor='start',size=13)
F.rect(24,y+74,14,12,fill='lblue',sw=1.3);T(F,44,y+80,'mainly power',anchor='start',size=13);F.rect(214,y+74,14,12,sw=1.3);T(F,234,y+80,'mainly fields and water supply',anchor='start',size=13)
add('2-08',1,F,'Some dams and lakes of Nigeria (rough map)','A map with numbers. 1 Kainji and 2 Jebba on the Niger in the west, 3 Shiroro and 4 Zungeru on the Kaduna, 5 Tiga and 6 Challawa Gorge south of Kano, 7 Goronyo in the north-west, 8 Dadin Kowa on the Gongola in the north-east. Lake Chad in the north-east corner and Oguta Lake in the south.')
Q=[8,5,3,2,10,25,60,110,80,30,15,10];assert [i for i,q in enumerate(Q) if q<20]==[0,1,2,3,4,10,11] and max(Q)==110==Q[7]
F=Figure();x0,yb,k=52,220,1.6
for v in range(0,121,20):F.line(x0,yb-v*k,x0+324,yb-v*k,w=.7,stroke='mgrey');T(F,x0-7,yb-v*k,str(v),anchor='end',size=13)
for i,q in enumerate(Q):F.rect(x0+i*27+2,yb-q*k,23,q*k,fill='mblue',stroke='blue',sw=1.3);T(F,x0+i*27+13.5,yb+13,MON[i],size=13)
F.line(x0,yb,x0+324,yb);F.line(x0,yb,x0,yb-196);F.line(x0,yb-20*k,x0+324,yb-20*k,dash='7 4',stroke='red',w=2.4);T(F,x0+68,yb-20*k-12,'need: 20',color='red',bold=True)
T(F,x0-36,8,'m³ a second',anchor='start',size=13);T(F,x0+92,yb-104,'water to store',size=14);F.arrow(x0+142,yb-104,x0+186,yb-104)
add('2-08',2,F,'A river of the north through the year (made-up figures)','Bars for the flow in the twelve months: 8, 5, 3, 2, 10, 25, 60, 110, 80, 30, 15 and 10 m³ a second. A broken line shows the need of 20. From November to May the bars stay below the line, from June to October above it.')
# 2-09-1 forest belts strip
F=Figure();g=122
F.rect(6,g,388,12,fill='lgrey',stroke='none',sw=0);F.rect(6,g,60,12,fill='mblue',stroke='none',sw=0)
def tr(x,h,r,f='mgreen',e=1.0):F.line(x,g,x,g-h,w=2.6);F.ellipse(x,g-h,r,r*e,fill=f,stroke='green',w=1.5)
for x in(22,48):
    tr(x,40,15,e=.7)
    for d in(-9,-4,4,9):F.curve([(x,g-16),(x+d*.8,g-9),(x+d,g+8)],w=1.6)
for x in(92,122):
    F.line(x,g,x,g-34,w=3)
    for a in(20,55,90,125,160):P=pol(x,g-34,26,a);F.curve([(x,g-34),pol(x,g-40,16,a),P],stroke='green',w=2.6)
for x,h,r in((160,92,17),(184,58,14),(205,86,17),(226,50,12)):tr(x,h,r,e=.75)
for x,h in((262,34),(300,30)):tr(x,h,17,e=.5)
for x in range(248,316,9):F.line(x,g,x-2,g-9,w=1.3,stroke='green');F.line(x,g,x+3,g-8,w=1.3,stroke='green')
for x in(338,352,366,380):tr(x,54,6,f='lgreen',e=2.1)
F.line(6,g,394,g)
for x in(72,142,240,324):F.line(x,16,x,g+130,dash='3 4',w=1,stroke='grey')
for x,a,b in((38,'Man-\ngrove','poles,\nfuel,\nfish\nnursery'),(107,'Swamp','raffia,\ncane,\nabura'),(191,'Rain\nforest','iroko,\nmahogany,\nobeche, fruits,\nsoup leaves'),(282,'Savanna\nwoodland','shea, locust\nbean, gum,\nhoney, fuel'),(360,'Plan-\ntation','teak,\ngmelina:\npoles,\npaper')):T(F,x,g+34,a,bold=True,size=13);T(F,x,g+90,b,size=13)
add('2-09',1,F,'Forests of Nigeria and their products (simple sketch)','A strip with five kinds of forest. Mangrove on roots in water: poles, fuel, fish nursery. Swamp with palms: raffia, cane, abura. Tall rain forest: iroko, mahogany, obeche, fruits, soup leaves. Savanna woodland with grass: shea, locust bean, gum, honey, fuel. Plantation in rows: teak and gmelina for poles and paper.')
F=Figure()
for i in range(20):
    r,c=divmod(i,5);x,y=20+c*72,34+r*50;age=i+1;F.rect(x,y,72,50,fill='mred' if age==20 else 'lgreen' if age>10 else 'white',sw=1.6);T(F,x+36,y+25,f'{age}',bold=True,halo=False,size=16)
T(F,200,14,'20 plots of 10 ha: number = age of the trees in years',size=13);T(F,200,250,'20 = ripe: cut this year and plant again',bold=True);T(F,200,270,'Next year the plot that is 19 now is ripe.',size=13)
add('2-09',2,F,'A plantation that never ends','A net of 20 plots of 10 hectares each. The numbers 1 to 20 give the age of the trees. The plot with age 20 is shaded: it is cut this year and planted again.')
# 3-03-1 trap
F=Figure();L=16;R=384
def bed(y,amp):return [(x,y-amp*math.exp(-((x-200)/95)**2)) for x in range(L,R+1,8)]
def fillb(a,b,f):F.path('M'+' L'.join(f'{p:.1f} {q:.1f}' for p,q in a+b[::-1])+' Z',fill=f,w=1.6)
top=bed(60,0);b1=bed(150,58);b2=bed(178,58);b3=bed(262,58);b4=bed(300,40);bot=bed(322,0)
fillb(top,b1,'white');fillb(b1,b2,'mgrey');fillb(b2,b3,'white');fillb(b3,b4,'lgrey');fillb(b4,bot,'white')
def fluid(y0,y1,f):
    P=[(x,max(y,y0)) for x,y in bed(178,58) if y<y1];up=[(x,y) for x,y in P];lo=[(x,y1) for x,_ in P];F.path('M'+' L'.join(f'{p:.1f} {q:.1f}' for p,q in up+lo[::-1])+' Z',fill=f,w=1.2)
xs=bed(178,58)
F.path('M'+' L'.join(f'{p:.1f} {q:.1f}' for p,q in b2+b3[::-1])+' Z',fill='lblue',w=1.6)
fluid(0,162,'mred');fluid(0,139,'white');F.dots([(24,186),(24,250),(130,222),(190,210),(270,220),(376,252),(376,186),(300,170),(200,166),(100,170)],gap=15)
wx=164;wy=152;F.line(wx,60,wx,wy,w=4);F.polygon([(wx-14,60),(wx+14,60),(wx+4,16),(wx-4,16)],fill='white',w=2);F.line(wx-10,46,wx+8,32,w=1.4);F.line(wx+10,46,wx-8,32,w=1.4);F.dot(wx,wy,4)
T(F,200,130,'gas',halo=False,size=13);T(F,212,151,'oil',bold=True,halo=False,size=14);T(F,200,186,'salt water',size=13)
T(F,270,40,'rig',size=13);F.line(256,40,182,40,w=1.2)
T(F,48,159,'cap rock',size=13,halo=False);T(F,76,222,'reservoir rock\n(sandstone)',size=13);T(F,56,279,'source rock',size=13,halo=False);T(F,320,96,'other layers',size=13)
add('3-03',1,F,'An oil trap in an upfold (not to scale)','Layers of rock bent upwards. Under the tight cap rock lies the reservoir rock, a sandstone with pores. In the top of the fold is gas, below it oil, below that salt water. Under it lies the source rock. A rig stands on the ground, and its hole reaches the oil.')
F=Figure();m=nig(F,states=True,mark={**{s:'mred' for s in('Rivers','Bayelsa','Delta','Akwa Ibom')},**{s:'lred' for s in('Ondo','Edo','Imo','Abia')}})
for t,a,b,tx,ty in(('Oloibiri',6.31,4.68,4.05,5.15),('Bonny',7.17,4.43,8.35,3.6),('Forcados',5.35,5.36,3.75,5.7)):F.dot(*m.p(a,b),4,'blue');F.label(t,*m.p(a,b),*m.p(tx,ty),size=13) if 0 else (F.line(*m.p(a,b),*m.p(tx,ty),w=1.2),T(F,*m.p(tx,ty),t,anchor='end' if tx<6 else 'start',size=13))
for t,a,b in(('Kaduna',7.44,10.52),('Warri',5.75,5.52),('Port Harcourt',7.03,4.82),('Lekki',3.98,6.45)):X,Y=m.p(a,b);F.rect(X-5,Y-5,10,10,fill='ink',sw=1)
T(F,m.p(7.44,10.52)[0]+12,m.p(7.44,10.52)[1],'Kaduna',anchor='start');T(F,*m.p(3.7,6.95),'Lekki',size=13);
a,b=m.p(5.75,5.52);F.line(a,b,*m.p(6.0,7.3),w=1.2);T(F,*m.p(6.0,7.5),'Warri',size=13);a,b=m.p(7.03,4.82);F.line(a,b,*m.p(8.9,5.6),w=1.2);T(F,*m.p(8.95,5.6),'Port Harcourt',anchor='start',size=13)
y=372;F.rect(20,y,16,12,fill='mred',sw=1);T(F,42,y+6,'large production',anchor='start',size=13);F.rect(20,y+20,16,12,fill='lred',sw=1);T(F,42,y+26,'smaller production',anchor='start',size=13)
F.rect(206,y+1,10,10,fill='ink',sw=1);T(F,224,y+6,'refinery',anchor='start',size=13);F.dot(211,y+26,4,'blue');T(F,224,y+26,'oil field or terminal',anchor='start',size=13)
add('3-03',2,F,'Oil and gas in Nigeria (rough map)','A map of the states. Large production: Rivers, Bayelsa, Delta and Akwa Ibom. Smaller production: Ondo, Edo, Imo and Abia. Refineries at Port Harcourt, Warri, Kaduna and Lekki. Dots mark the first field Oloibiri and the terminals Bonny and Forcados.')
# 3-04-1
F=Figure();yb,k=220,1.45
for v in range(0,121,30):F.line(70,yb-v*k,370,yb-v*k,w=.7,stroke='mgrey');T(F,62,yb-v*k,str(v),anchor='end',size=13)
assert 1.5*80==120 and 1.5*50==75
for x,v,t in((110,120,'80 dollars'),(250,75,'50 dollars')):F.rect(x,yb-v*k,80,v*k,fill='mblue');T(F,x+40,yb-v*k/2,str(v),bold=True,halo=False,size=16);T(F,x+40,yb+14,t);T(F,x+40,yb+31,'a barrel',size=13)
F.rect(250,yb-120*k,80,45*k,fill='white',dash='5 4',stroke='red',sw=2);T(F,290,yb-97*k,'lost: 45',color='red',bold=True)
F.line(70,yb,370,yb);F.line(70,yb,70,yb-128*k);T(F,20,18,'million dollars a day',anchor='start',size=13)
add('3-04',1,F,'What a lower oil price does (made-up country)','Two bars for 1.5 million barrels a day. At 80 dollars a barrel the income is 120 million dollars a day, at 50 dollars 75 million. A broken frame shows the 45 million that are lost.')
F=Figure();y=8
for i,(t,u) in enumerate((('Oil leaves a broken pipe','rust, accident, theft'),('A film covers creek and mud','no light and air in the water'),('Mangrove, fish and crabs die','nursery of the sea is lost'),('No catch, bad wells, poor farms','income and health suffer'),('People move away or quarrel','the village loses its young people'))):
    F.rect(60,y,280,44,r=6,fill='mgrey' if i==0 else 'white');T(F,200,y+14,t,bold=True,halo=False);T(F,200,y+31,u,halo=False,size=13)
    if i<4:F.arrow(200,y+45,200,y+62,w=2.6)
    y+=63
T(F,200,y+4,'Where can the chain be stopped, and by whom?',color='red',bold=True,size=13)
add('3-04',2,F,'The chain of an oil spill','Five boxes joined by arrows: oil leaves a broken pipe; a film covers creek and mud; mangrove, fish and crabs die; no catch, bad wells and poor farms; people move away or quarrel. A question asks where the chain can be stopped.')
# 3-05-1 table
F=Figure();W=[78,104,100,106];x0=6;R_=[('Mineral','Where','Mining','Use'),('coal','Enugu, Kogi,\nBenue','underground,\nopen-cast','heat, power'),('tin','Jos Plateau','open-cast,\nwashing','coating of cans,\nsolder'),('iron ore','Itakpe\n(Kogi)','open-cast','steel'),('limestone','Ogun, Kogi,\nBenue, Gombe,\nSokoto','open-cast','cement, lime'),('gold','Zamfara,\nOsun, Niger','open-cast,\nwashing','jewellery,\nsavings, phones')]
y=8
for r,row in enumerate(R_):
    h=28 if r==0 else 20+18*max(c.count('\n')+1 for c in row);x=x0
    for c,(t,w) in enumerate(zip(row,W)):F.rect(x,y,w,h,fill='lgrey' if r==0 else 'white',sw=1.4);T(F,x+w/2,y+h/2,t,bold=r==0 or c==0,halo=False,size=13);x+=w
    y+=h
add('3-05',1,F,'Five solid minerals of Nigeria','A table with mineral, place, mining and use. Coal: Enugu, Kogi, Benue; heat and power. Tin: Jos Plateau; cans and solder. Iron ore: Itakpe; steel. Limestone: Ogun, Kogi, Benue, Gombe, Sokoto; cement. Gold: Zamfara, Osun, Niger; jewellery, savings, phones.')
F=Figure()
def ground(y0,pts,f='lred'):F.path('M10 '+str(y0)+' L'+' L'.join(f'{a} {b}' for a,b in pts)+f' L390 {y0} L390 {y0+86} L10 {y0+86} Z',fill=f)
T(F,200,12,'left as it is',bold=True);y=78
ground(y,[(130,y),(146,y+28),(160,y+28),(176,y+60),(262,y+60),(276,y+28),(290,y+28),(304,y)]);F.polygon([(171,y+48),(269,y+48),(262,y+60),(176,y+60)],fill='mblue',stroke='blue')
F.polygon([(24,y),(64,y-36),(104,y)],fill='mgrey');T(F,64,y-46,'loose waste rock',size=13);T(F,220,y+36,'deep water',size=13);F.person(344,y-1,38) if 0 else F.icon('person',344,y-20,38);T(F,330,y-50,'no fence: danger',size=13,color='red')
T(F,200,184,'closed with care',bold=True);y=262
ground(y,[(130,y),(200,y+7),(250,y+7),(304,y)]);F.polyline([(130,y+2),(146,y+28),(160,y+28),(176,y+60),(262,y+60),(276,y+28),(290,y+28),(304,y+2)],dash='5 4',w=1.6)
F.dots([(150,y+20),(180,y+52),(258,y+52),(290,y+14)],gap=12);F.path(f'M10 {y} L130 {y} L200 {y+7} L250 {y+7} L304 {y} L390 {y} L390 {y+8} L304 {y+9} L250 {y+16} L200 {y+16} L130 {y+9} L10 {y+8} Z',fill='mgrey',w=1.2)
for x in(60,110,168,226,284,340):yy=y+(6 if 170<x<270 else 2);F.line(x,yy,x,yy-26,w=2.4);F.circle(x,yy-34,12,fill='mgreen',stroke='green',w=1.5)
T(F,219,y+40,'waste rock',size=13);T(F,64,y+34,'top soil spread,\ntrees planted',size=13);F.line(64,y+20,64,y+6,w=1.2)
add('3-05',2,F,'An open pit: left as it is, or closed with care','Above: a pit with steps and deep water at the bottom, a heap of loose waste rock beside it and a person at the edge without a fence. Below: the waste rock has been put back into the pit, top soil is spread over it and trees grow on it.')
S.save()
