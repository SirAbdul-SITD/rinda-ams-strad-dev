import sys,math,random;sys.path.insert(0,'/work/ln')
from fig import *
from math import hypot
S=Set('s1-geography-2025')
def add(i,n,F,t,a):S.add('s1-geography-2025-'+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
# 1-02-1 families of careers
F=Figure();y=10
for h,t,f in(('1 Land and maps','surveyor, cartographer,\nGIS analyst','lred'),('2 Air and water','meteorologist (weather),\nhydrologist (rivers, wells)','lblue'),('3 Towns and roads','town planner,\ntransport planner','lgrey'),('4 Nature','environmental officer,\npark ranger','lgreen'),('5 People','teacher, tourist guide,\ncensus officer','white')):
    F.rect(8,y,150,50,r=6,fill=f);T(F,83,y+25,h,bold=True,halo=False);F.arrow(160,y+25,184,y+25);F.rect(188,y,204,50,r=6);T(F,290,y+25,t,halo=False);y+=60
add('1-02',1,F,'Five families of careers in geography','Five boxes with arrows to jobs. Land and maps: surveyor, cartographer, GIS analyst. Air and water: meteorologist, hydrologist. Towns and roads: town planner, transport planner. Nature: environmental officer, park ranger. People: teacher, tourist guide, census officer.')
# 1-02-2 flood
F=Figure();F.rect(100,8,200,34,r=6,fill='lblue');T(F,200,25,'The river floods the town',bold=True,halo=False);y=58
for h,t in(('Meteorologist','warns of heavy rain'),('Hydrologist','measures how high the river rises'),('Surveyor and GIS analyst','map the low ground'),('Town planner','keeps homes out of it, plans drains'),('Teacher','explains danger and safe ways')):
    F.rect(30,y,340,42,r=6,fill='lgreen' if h=='Teacher' else 'white');T(F,200,y+13,h,bold=True,halo=False);T(F,200,y+30,t,halo=False)
    F.arrow(200,y-15,200,y-1);y+=58
add('1-02',2,F,'One flood, five kinds of work','A chain from the box The river floods the town through five boxes: the meteorologist warns of rain, the hydrologist measures the river, surveyor and GIS analyst map the low ground, the town planner keeps homes out of it, the teacher explains danger and safe ways.')
# 1-03-1 field sketch
F=Figure();F.rect(20,20,360,220,sw=2.4)
F.path('M20 128 C60 112 84 66 124 62 C158 60 176 108 214 118 C250 126 290 108 320 100 C346 94 364 100 380 104 L380 165 L20 165 Z',fill='lgrey',stroke='ink')
F.curve([(20,166),(100,158),(200,164),(300,156),(380,162)],w=1.6)
F.path('M206 121 C196 140 226 150 214 168 C200 190 250 200 236 239 L292 239 C290 206 238 192 240 168 C242 150 216 142 216 122 Z',fill='mblue',stroke='blue',w=1.8)
for x,y in((40,206),(66,212),(90,204),(114,214),(52,231),(94,233),(132,226)):
    for d in(-5,0,5):F.line(x,y,x+d,y-13,w=1.5,stroke='green')
F.path('M312 226 C308 196 330 184 350 190 C368 194 372 214 370 226 Z',fill='mgrey')
for x,y in((282,140),(300,146),(322,138),(344,144)):F.line(x,y,x,y+13,w=2);F.circle(x,y-5,8,fill='lgreen',w=1.4)
for t,px,py,tx,ty in(('steep hill',124,62,96,36),('gentle slope',320,101,318,48),('valley',212,119,206,48)):F.label(t,px,py,tx,ty)
T(F,88,177,'swamp with grass',size=13);T(F,340,208,'bare\nrock',halo=False,size=13);T(F,262,222,'stream',halo=False,size=13);T(F,322,172,'trees',size=13)
T(F,200,258,'Viewpoint: school gate, looking north',bold=True);T(F,200,276,'Kogin Dutse, 12 October (made up)',size=13)
add('1-03',1,F,'A field sketch with labels (made up)','A framed view. The skyline shows a steep hill on the left and a gentle slope on the right with a valley between. A stream comes out of the valley to the front. On its left lies a swamp with grass, on its right stand trees and a bare rock. Below are viewpoint, direction, place and date.')
# 3-06-1 price chain
F=Figure();A=F.axes((0,3),(0,14),1,2,h=210,xlabel='',ylabel='Price of a basket (thousand naira)',edge='xy') if 0 else None
base,k=230,.0145
F.line(60,40,60,base);F.line(60,base,390,base)
for v in range(0,13000,3000):y=base-v*k;F.line(56,y,60,y);T(F,52,y,num(v),anchor='end',size=13)
for i,(n,v,g) in enumerate((('farmer\nsells for',6000,6000),('wholesaler\nsells for',9000,3000),('retailer\nsells for',12000,3000))):
    x=80+i*108;F.rect(x,base-6000*k,72,6000*k,fill='mgreen')
    if v>6000:F.rect(x,base-9000*k,72,3000*k,fill='lblue')
    if v>9000:F.rect(x,base-12000*k,72,3000*k,fill='lred')
    T(F,x+36,base+20,n);T(F,x+36,base-v*k-12,num(v),bold=True)
    if i<2:F.arrow(x+78,base-30,x+102,base-30,w=2.6)
T(F,332,base-3000*k,'farm',halo=False);T(F,332,base-7500*k,'wholesaler',halo=False,size=13);T(F,332,base-10500*k,'retailer',halo=False,size=13);T(F,60,20,'naira for a basket',anchor='start',size=13)
add('3-06',1,F,'From farm to buyer: the price grows (made-up figures)','Three bars. The farmer sells a basket for 6,000 naira, the wholesaler for 9,000 and the retailer for 12,000 naira. The last bar shows the parts: farm 6,000, wholesaler 3,000, retailer 3,000.')
D=[('farming',14),('trade',10),('services',7),('crafts, industry',5),('transport',4)];assert sum(b for _,b in D)==40 and [b*9 for _,b in D]==[126,90,63,45,36]
F=Figure();a=90;cx,cy,r=200,125,95
for (n,v),f in zip(D,('mgreen','lblue','lgrey','lred','white')):
    d=v*9;F.sector(cx,cy,r,a-d,a,fill=f);m=a-d/2;X,Y=pol(cx,cy,r*.62,m);T(F,X,Y,f'{d}°',bold=True,halo=False,size=14)
    X,Y=pol(cx,cy,r+(26 if n in('trade','transport') else 12),m);c=math.cos(math.radians(m));T(F,X,Y,f'{n}\n{num(v/40*100)} per cent' if n!='transport' else 'transport\n10 per cent',anchor='start' if c>.2 else 'end' if c<-.2 else 'middle');a-=d
add('3-06',2,F,'The work of 40 adults near a school (made-up figures)','A pie chart: farming 126 degrees or 35 per cent, trade 90 degrees or 25 per cent, services 63 degrees or 17.5 per cent, crafts and industry 45 degrees or 12.5 per cent, transport 36 degrees or 10 per cent.')
# 3-10-1 three distances
F=Figure();u=32;X=lambda e:72+e*u;Y=lambda n:246-n*u
for i in range(9):F.line(X(i),Y(0),X(i),Y(6.6),w=.7,stroke='mgrey');T(F,X(i),Y(0)+16,str(i),size=13)
for i in range(7):F.line(X(0),Y(i),X(8.4),Y(i),w=.7,stroke='mgrey');T(F,X(0)-14,Y(i),str(i),size=13)
P=(3,4)
for (a,b),n,dd,c,(lo,hi) in(((0,0),'A',5,'red',(20,85)),((8,0),'B',6.4,'blue',(108,168)),((0,6),'C',3.6,'green',(-75,8))):
    assert round(hypot(a-3,b-4),1)==dd;F.arc(X(a),Y(b),hypot(a-3,b-4)*u,lo,hi,stroke=c,w=2.2);F.line(X(a),Y(b),X(3),Y(4),dash='5 4',w=1.3,stroke=c);F.polygon([(X(a),Y(b)-9),(X(a)-7,Y(b)+5),(X(a)+7,Y(b)+5)],fill='ink')
T(F,X(0)+12,Y(0)-14,'A',bold=True);T(F,X(8)-2,Y(0)-20,'B',bold=True);T(F,X(0)+14,Y(6)-14,'C',bold=True)
F.dot(X(3),Y(4),6,'ink');T(F,X(3)+34,Y(4)-6,'P (3, 4)',bold=True)
T(F,X(.75),Y(1.8),'5 km',color='red');T(F,X(5.8),Y(2.35),'6.4 km',color='blue');T(F,X(1.6),Y(5.35),'3.6 km',color='green')
add('3-10',1,F,'Three distances fix one place','A net of squares with the masts A at 0, 0, B at 8, 0 and C at 0, 6. Three arcs with the radii 5 km, 6.4 km and 3.6 km meet in the point P at 3, 4.')
# 3-10-2 picture and map
F=Figure();random.seed(4)
for side in(0,1):
    o=side*200
    F.rect(8+o,34,184,190,fill='#eef3e6' if side==0 else 'white',sw=2);T(F,100+o,18,'picture from above' if side==0 else 'map',bold=True)
    e=8 if side==0 else 3;pts=[(8+e+o,190),(60+o,170),(110+o,196),(192-e+o,172)]
    F.curve(pts,w=13 if side==0 else 5,stroke='mblue' if side==0 else 'blue')
    F.line(76+o,41-side*3,76+o,217+side*3,w=11 if side==0 else 6,stroke='mgrey' if side==0 else 'ink')
    if side:F.line(76+o,38,76+o,220,w=3,stroke='white')
for i in range(34):
    x,y=random.uniform(100,182),random.uniform(44,96);F.circle(x,y,6,fill='mgreen',stroke='green',w=1)
for x,y in((22,60),(44,60),(22,82),(44,84),(24,106),(46,108)):F.rect(x,y,14,11,fill='mred',sw=1);F.circle(x+18,y+14,3,fill='mgreen',w=.8)
for i in range(6):F.line(104,116+i*8,182,116+i*8,w=2.4,stroke='green' if i%2 else 'mred')
F.rect(73,120,6,11,fill='white',sw=1);F.rect(74,62,6,11,fill='red',sw=1)
F.rect(308,40,78,60,fill='lgreen',stroke='green',dash='5 4');T(F,347,70,'Kuka\nForest',size=13,halo=False);F.rect(304,114,80,42,fill='none',dash='3 3');T(F,344,135,'farms',size=13)
F.rect(222,68,34,44,fill='mgrey');T(F,240,54,'Zangon',size=13);T(F,336,208,'R. Sule',size=13,color='blue')
F.arrow(222,218,222,199,w=2);T(F,235,206,'N',size=13)
T(F,100,240,'all trees, roofs and cars,',size=13);T(F,100,256,'but no names',size=13);T(F,300,240,'chosen things only,',size=13);T(F,300,256,'with names and signs',size=13)
add('3-10',2,F,'The same place as picture and as map (made up)','Left a picture from above with a river, a road with two cars, single trees, roofs and striped fields. Right a map of the same place: Kuka Forest, farms, the village Zangon, the River Sule, the road and a north arrow.')
S.save()
