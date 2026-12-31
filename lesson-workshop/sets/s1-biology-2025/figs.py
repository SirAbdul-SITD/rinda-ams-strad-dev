import sys,math,random;sys.path.insert(0,'/work/ln')
from fig import *
S=Set('s1-biology-2025')
def add(i,n,F,t,a):S.add('s1-biology-2025-'+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def box(F,x,y,w,h,t,fill='lblue',**k):F.rect(x-w/2,y-h/2,w,h,r=6,fill=fill);T(F,x,y,t,halo=False,**k)
# 1-02 signs
F=Figure()
for x,y,t in((100,70,'catches fire easily'),(300,70,'poison'),(100,240,'eats skin and metal'),(300,240,'germs or blood')):
    if t[:5]=='germs':F.polygon([(x,y-66),(x+72,y+59),(x-72,y+59)],fill='#f7dc7a',w=5)
    else:F.polygon([(x,y-62),(x+62,y),(x,y+62),(x-62,y)],fill='white',stroke='red',w=3.5)
    T(F,x,y+82,t,bold=True)
F.path('M100 100 C74 98 74 74 86 62 C88 70 92 72 94 70 C92 54 98 44 108 36 C106 50 124 60 124 80 C124 94 114 100 100 100 Z',fill='mgrey');F.line(80,107,120,107,w=3)
F.path('M100 97 C90 95 91 84 100 76 C108 84 110 95 100 97 Z',fill='white',w=1.5)
x,y=300,62;F.line(270,82,330,104,w=5);F.line(330,82,270,104,w=5);F.circle(x,y-2,21,fill='white',w=2.2);F.rect(x-11,y+15,22,14,r=4,fill='white',sw=2.2);F.circle(x-8,y-1,5.5,fill='ink');F.circle(x+8,y-1,5.5,fill='ink');F.polygon([(x,y+6),(x-3,y+12),(x+3,y+12)],fill='ink',w=1)
for a in(-5,0,5):F.line(x+a,y+20,x+a,y+28,w=1.4)
x,y=100,240
with F.at(82,216,1,-28):F.path('M-7 -26 L7 -26 L7 0 C7 6 -7 6 -7 0 Z',fill='white')
F.path('M74 252 L60 252 M130 246 L112 246 C110 236 104 234 101 240 C98 248 92 248 90 244 C86 238 80 240 80 246 L64 246 C58 246 58 256 64 258 L112 262 L130 262',fill='white',w=2.2)
for a,b in((95,226),(98,233),(93,232)):F.path(f'M{a} {b} C{a-3} {b+5} {a+3} {b+5} {a} {b} Z',fill='ink',w=1.5)
F.path('M88 236 C86 230 90 228 88 222 M108 232 C106 226 110 224 108 218',w=1.5)
x,y=300,262
for a in(90,210,330):
    p=pol(x,y,14,a);F.arc(p[0],p[1],14,a-140,a+140,w=4.5)
    F.circle(*pol(x,y,28,a),4,fill='#f7dc7a',stroke='#f7dc7a',w=2)
F.circle(x,y,10,w=2.2);F.circle(x,y,3.5,fill='#f7dc7a',w=2)
add('1-02',1,F,'Four warning signs','Three red diamonds and a triangle. Diamonds: a flame, catches fire easily; a skull with crossed bones, poison; liquid from a tube that eats into a hand, corrosive. Triangle with three joined open rings: germs or blood.')
# 1-03 plan of the room
F=Figure();F.rect(40,20,320,210,sw=4)
F.line(300,230,346,230,w=6,stroke='white');F.line(300,230,300,192,w=2.4);F.path('M300 192 C326 192 346 210 346 230',dash=True,w=1.3)
F.line(54,20,100,20,w=6,stroke='white');F.line(54,20,54,58,w=2.4);F.path('M54 58 C80 58 100 42 100 20',dash=True,w=1.3)
F.rect(150,30,100,22,fill='lgrey');T(F,200,41,'teacher',size=13,halo=False)
for y in(84,134,184):
    for x in(110,216):F.rect(x,y,76,24,fill='white');
F.rect(320,34,28,28,fill='lgrey');F.dots([(322,36),(346,36),(346,60),(322,60)]);T(F,310,48,'sand',anchor='end',size=13)
F.rect(320,82,28,28,fill='lblue');F.circle(334,96,9,fill='white',w=1.6);T(F,334,122,'water',size=13)
F.rect(46,142,30,24,fill='white');F.line(61,147,61,161,w=4,stroke='red');F.line(54,154,68,154,w=4,stroke='red');T(F,46,186,'first\naid box',anchor='start',size=13)
F.arrow(200,210,318,250,w=3,stroke='green') if 0 else None
F.arrow(323,212,323,262,w=3.5,stroke='green');T(F,316,262,'way out 1',anchor='end',bold=True,color='green')
F.arrow(77,40,77,-14,w=3.5,stroke='green');T(F,86,-6,'way out 2',anchor='start',bold=True,color='green');T(F,163,121,'benches',size=13)
add('1-03',1,F,'Safety plan of a laboratory','A room seen from above with six benches and the teacher\'s table. Way out 1 is a door at the back right, way out 2 a door at the front left. The bucket of sand and the water stand at the right wall, the first aid box hangs on the left wall.')
# 1-04 collecting tools
F=Figure()
with F.at(66,60):
    F.path('M-34 -14 C-30 30 -10 62 14 66 C30 60 34 20 32 -14 Z',fill='lgrey');[F.path(f'M{-34+a*11} -14 L{-14+a*7} {40+abs(3-a)*-2+20}',w=1) for a in range(1,6)];F.path('M-31 6 L31 6 M-26 24 L29 24 M-18 42 L25 42',w=1);F.ellipse(-1,-14,33,9,fill='white',w=3);F.line(32,-14,86,-44,w=4)
T(F,72,146,'sweep net',bold=True)
F.rect(180,56,44,64,r=6,fill='white');F.rect(184,46,36,12,fill='mgrey')
F.path('M194 92 L194 44 C194 24 176 24 160 34',w=4);F.path('M210 72 L210 44 C210 18 232 14 252 24',w=4)
F.rect(204,70,12,7,fill='red',sw=1);T(F,202,146,'pooter',bold=True)
for a in(190,204,216):F.ellipse(a,112,4,2.6,fill='ink',w=1)
F.label('mouth tube',250,22,292,6);F.label('cloth',214,74,254,76);T(F,160,8,'to the insect',size=14);F.line(160,17,161,29,w=1.2)
F.rect(312,60,56,62,r=8,fill='white');F.rect(308,48,64,13,r=3,fill='mgrey');[F.circle(a,54.5,1.8,fill='white',w=1) for a in(322,334,346,358)];F.line(328,120,340,84,stroke='green',w=2.5);F.ellipse(346,82,8,4,rot=20,fill='mgreen',w=1.3);T(F,340,146,'specimen jar',bold=True)
F.label('holes',360,54,380,34)
F.rect(40,240,130,12,fill='mgrey');F.rect(40,188,130,12,fill='mgrey')
for i in range(6):F.line(46,206+i*6,164,206+i*6,w=1.6)
F.path('M66 188 L66 252 M144 188 L144 252',w=3.5);T(F,105,272,'plant press',bold=True);F.label('newspaper',164,218,214,218);F.label('board',170,194,206,190)
with F.at(320,224,1,-35):F.path('M-6 0 L-60 -14 C-76 -8 -76 8 -60 14 L-6 0',fill='lgrey');F.line(-6,0,10,0,w=4);F.rect(10,-7,44,14,r=6,fill='mgrey')
T(F,320,272,'trowel',bold=True);T(F,200,296,'not to scale',size=13)
add('1-04',1,F,'Tools for collecting','A sweep net with ring and handle; a pooter, a closed bottle with two tubes and cloth over the end of the mouth tube; a specimen jar with holes in the lid; a plant press of two boards with newspaper between them; a trowel.')
# 1-05-1 pixels
F=Figure()
def inleaf(u,v):
    if not 0<u<1:return False
    return abs(v-.5)<.42*math.sin(math.pi*u**.8)
def pix(x0,y0,n,W=160):
    s=W/n;G=[[None]*n for _ in range(n)]
    for i in range(n):
        for j in range(n):
            u,v=(i+.5)/n,(j+.5)/n
            q=inleaf(u,v);vein=abs(v-.5)<.5/n if n<9 else (abs(v-.5)<.03 or any(abs(abs(v-.5)-(u-a)*.8)<.022 and u>a for a in(.12,.27,.42,.57,.72)))
            G[j][i]=('green' if vein and n>9 else 'mgreen') if q else None
    for j in range(n):
        i=0
        while i<n:
            e=i
            while e<n and G[j][e]==G[j][i]:e+=1
            if G[j][i]:F.rect(x0+i*s,y0+j*s,(e-i)*s,s,fill=G[j][i],stroke='none',sw=0)
            i=e
    F.rect(x0,y0,W,W,sw=1.6)
    if 1:
        for i in range(1,n):F.line(x0+i*s,y0,x0+i*s,y0+W,w=.8 if n<9 else .35,stroke='grey');F.line(x0,y0+i*s,x0+W,y0+i*s,w=.8 if n<9 else .35,stroke='grey')
pix(20,10,8);pix(220,10,32);T(F,100,188,'few large squares',bold=True);T(F,300,188,'many small squares',bold=True);T(F,100,206,'8 × 8 = 64');T(F,300,206,'32 × 32 = 1,024')
add('1-05',1,F,'The same leaf in large and in small squares','Two pictures of one leaf. Left, 8 by 8 large squares: only a rough shape. Right, 32 by 32 small squares: the outline and the veins can be seen.')
F=Figure();X=[60,100,220,340];Y0=14
for j in range(7):
    for i in range(3):
        h=j==0 or i==0;F.rect(X[i],Y0+j*28,X[i+1]-X[i],28,fill='lgrey' if h else('mblue' if (i,j)==(2,3) else 'white'),sw=1.4)
for i,t in enumerate(['','A','B']):T(F,(X[i]+X[i+1])/2,Y0+14,t,bold=True,halo=False)
R=[('leaf','length (cm)'),(1,6),(2,8),(3,7),(4,9),(5,10)]
assert sum(r[1] for r in R[1:])/5==8
for j,(a,b) in enumerate(R,1):T(F,80,Y0+j*28+14,str(j),bold=True,halo=False);T(F,160,Y0+j*28+14,str(a),halo=False);T(F,280,Y0+j*28+14,str(b),halo=False)
assert R[2]==(2,8)
T(F,372,Y0+3*28+14,'B3',bold=True,color='blue',size=16);F.line(341,Y0+98,358,Y0+98,stroke='blue')
T(F,200,Y0+216,'=AVERAGE(B2:B6)  gives  8')
add('1-05',2,F,'A small spreadsheet with leaf lengths','A table with columns A and B and rows 1 to 6. Row 1 has the headings leaf and length in cm. The lengths 6, 8, 7, 9 and 10 stand in B2 to B6. The box B3 with the number 8 is marked.')
# 2-04 report
F=Figure()
P=[('Title','What does salt solution do to strips of yam?'),('Aim','What do we want to find out?'),('Materials and method','What did we do, step by step?'),('Results','What did we see and measure?'),('Discussion','What does it mean? What went wrong?'),('Conclusion','The answer to the aim, short')]
y=10
for i,(a,b) in enumerate(P):
    F.rect(30,y,340,40,r=5,fill='lgrey' if i==3 else 'white');T(F,42,y+12,f'{i+1}  {a}',anchor='start',bold=True,halo=False,color='blue');T(F,60,y+29,b,anchor='start',halo=False)
    if i<5:F.arrow(200,y+40,200,y+53,w=1.6,size=6)
    y+=54
add('2-04',1,F,'The six parts of a report','Six boxes in order: title; aim, what do we want to find out; materials and method, what did we do; results, what did we see and measure; discussion, what does it mean; conclusion, the short answer to the aim.')
S.remove('s1-biology-2025-2-06',2)
# 3-01 spacing
F=Figure();u=200/60  # 60 cm = 200
x0,y0=80,30;k=200/60
for r in range(2):
    for c in range(5):
        x,y=x0+c*20*k,y0+r*60*k*.8
        F.line(x,y,x,y-14,stroke='green',w=2.2);[F.ellipse(x+s*8,y-14,8,4.5,rot=s*20,fill='mgreen',w=1.3) for s in(-1,1)];F.ellipse(x,y-21,4.5,7,fill='mgreen',w=1.3)
F=Figure();k=2.6;x0,y0=90,30
F.rect(x0+20*k-10*k,y0+60*k-30*k,20*k,60*k,fill='lblue',stroke='blue',dash=True)
for r in range(3):
    for c in range(5):
        x,y=x0+c*20*k,y0+r*60*k*.999
        for a in range(0,360,72):F.ellipse(*pol(x,y,8,a+20),7,4,rot=-(a+20),fill='mgreen',w=1.2)
        F.dot(x,y,2.5)
F.dim((x0+40*k,y0),(x0+60*k,y0),'20 cm',off=-22) ;F.dim((x0+80*k,y0),(x0+80*k,y0+60*k),'60 cm',off=24)
T(F,x0-2,y0+30*k+12,'space of\none plant\n0.12 m²',color='blue',bold=True,anchor='end',size=13);F.line(x0,y0+30*k+12,x0+10*k-2,y0+30*k+12,stroke='blue',w=1.3)
T(F,x0+40*k,y0+120*k+26,'cowpea rows seen from above')
assert abs(.6*.2-.12)<1e-9 and round(60/.12)==500 and round(9/.18)==50
add('3-01',1,F,'Spacing of cowpea','Three rows of cowpea seen from above. The rows are 60 cm apart, the plants in a row 20 cm. A broken blue line shows the space of one plant, 0.12 square metres.')
# 3-02 heap
F=Figure();L=[('coarse stalks',24,'white'),('brown: dry leaves, straw',26,'#e9dfb8'),('green: weeds, peelings',24,'mgreen'),('dung',11,'mgrey'),('soil',9,'#c9b08a'),('brown',26,'#e9dfb8'),('green',24,'mgreen'),('dung',11,'mgrey'),('soil',9,'#c9b08a')]
H=sum(l[1] for l in L);yb=30+H;y=yb;E=lambda y:(yb-y)*.22
for t,h,f in L:
    y2=y-h;F.polygon([(40+E(y),y),(220-E(y),y),(220-E(y2),y2),(40+E(y2),y2)],fill=f,w=1.6)
    if t=='coarse stalks':[F.line(52+a*20,y-5-(a%2)*8,68+a*20,y-7-(a%2)*8,w=3) for a in range(8)]
    if t in('coarse stalks','dung','soil') or ':' in t or 1:F.label(t,216-E((y+y2)/2),(y+y2)/2,250,{0:yb-10}.get(yb-y,(y+y2)/2)) if 0 else None
    y=y2
q=yb;ys=[]
for t,h,f in L:ys.append((t,q-h/2));q-=h
Z=[yb-8+0,yb-36,yb-60,yb-80,yb-98,yb-118,yb-141,yb-158,yb-175]
for (t,a),b in zip(ys,Z):F.line(218-E(a)-4,a,246,b,w=1.2);T(F,250,b,{'brown: dry leaves, straw':'brown: dry leaves','green: weeds, peelings':'green: weeds, peels'}.get(t,t),anchor='start',size=13)
F.path(f'M{40+E(y)-4} {y} C{70} {y-26} {190} {y-26} {220-E(y)+4} {y} Z',fill='lgreen');[F.path(f'M{80+a*14} {y-14} L{74+a*14} {y-4}',stroke='green',w=1.5) for a in range(8)]
T(F,226,y-32,'cover: palm leaves, grass',anchor='start',size=13);F.line(170,y-17,222,y-32,w=1.2)
F.line(110,y-46,122,yb-34,w=4,stroke='#8a5a2b');F.label('stick',110,y-40,62,y-40);F.line(16,yb,240,yb,w=2.4);F.dim((34,yb),(34,y),'1 m',off=-8)
add('3-02',1,F,'Layers of a compost heap','A heap about 1 m high on the ground. From the bottom: coarse stalks, brown dry matter, green matter, a thin layer of dung, a thin layer of soil, then the same again, and a cover of palm leaves. A stick reaches from the top into the middle.')
F=Figure();D=[(0,28),(3,52),(6,60),(12,55),(20,45),(30,38),(45,31),(60,29)]
A=F.axes((0,60),(20,70),10,10,h=200,xlabel='days',ylabel='temperature (°C)');F.curve([A.p(*q) for q in D],stroke='red',w=2.8)
for q in D:F.dot(*A.p(*q),3.5,'red')
T(F,A.X(12),A.Y(65),'hottest: 60 °C on day 6',anchor='start',size=13)
assert 60-28==32
add('3-02',2,F,'Temperature inside a compost heap','A curve over 60 days. It starts at 28 degrees, rises to 60 degrees on day 6 and then falls: 55 on day 12, 45 on day 20, 38 on day 30 and 29 on day 60.')
# 3-03
F=Figure();D=[(0,7),(1,3),(2,1),(4,2),(6,4),(8,6),(10,7)];A=F.axes((0,10),(0,8),2,2,h=190,xlabel='distance below the outlet (km)',ylabel='oxygen (mg in a litre)')
F.polyline([A.p(*q) for q in D],stroke='blue',w=2.8);[F.dot(*A.p(*q),4,'blue') for q in D];T(F,A.X(1.2),A.Y(7.4),'outlet of the abattoir at 0 km',anchor='start',size=13);T(F,A.X(2.2),A.Y(.55),'lowest',size=13,anchor='start')
add('3-03',1,F,'Oxygen in a stream below an abattoir','A graph of oxygen against distance. At the outlet 7 mg in a litre, after 1 km 3, after 2 km only 1, after 4 km 2, after 6 km 4, after 8 km 6 and after 10 km 7 again.')
F=Figure();N=[('water plant','0.02','grass'),('small fish','0.3','fish'),('large fish','1.5','fish'),('fish eagle','12','hawk')]
assert abs(12/.02-600)<1e-6
random.seed(3)
for i,(a,b,ic) in enumerate(N):
    x=52+i*99
    if i==0:
        F.path('M52 112 C46 92 58 80 52 56 M52 96 L38 82 M52 88 L66 74 M52 76 L40 62 M52 68 L64 54',stroke='green',w=2.6)
    else:F.icon(ic,x,84,[0,34,66,70][i])
    n=[1,4,12,34][i]
    F.rect(x-34,126,68,40,sw=1.4);
    for q in range(n):F.dot(x-28+(q%12)*5.1 if n>12 else x-24+(q%6)*9.6,134+(q//(12 if n>12 else 6))*11,2.4,'red')
    T(F,x,182,a,bold=True,size=13);T(F,x,200,b+' mg',size=14)
    if i<3:F.arrow(x+38,84 if i else 84,x+(64 if i<2 else 60),84,w=2.2)
T(F,200,222,'poison in each kg of the body; red dots: more and more',size=13);T(F,200,240,'arrows point to the eater; not to scale',size=13)
add('3-03',2,F,'A poison becomes stronger along the food chain','Water plant 0.02 mg in each kg, small fish 0.3, large fish 1.5, fish eagle 12. Arrows point from the food to the eater. Boxes below hold more and more red dots for the poison.')
# 3-04
V={'peelings':3,'paper':1.2,'plastic':.5,'metal, glass':.3};assert abs(sum(V.values())-5)<1e-9
F=Figure();P={k:v/5*100 for k,v in V.items()};print(P)
F.barchart({k:round(v) for k,v in P.items()},ylabel='per cent of the waste',step=20,top=80,values=True)
add('3-04',1,F,'What is in 5 kg of school waste?','Bar chart: peelings and leaves 60 per cent, paper 24, plastic 10, metal and glass 6 per cent.')
F=Figure()
for x0,g in((10,1),(210,0)):
    F.polygon([(x0,110),(x0+180,170),(x0+180,205),(x0,205)],fill='#d9c3a0',w=2)
    for i in range(10):F.line(x0+16+i*17,4+(i%2)*8,x0+10+i*17,20+(i%2)*8,stroke='blue',w=2)
    if g:
        for a in(30,85,140):
            yy=110+a/3;F.rect(x0+a-4,yy-34,8,34,fill='mred',sw=1.4);F.circle(x0+a,yy-48,23,fill='mgreen',w=1.6);F.path(f'M{x0+a} {yy} L{x0+a-10} {yy+18} M{x0+a} {yy} L{x0+a+2} {yy+24} M{x0+a} {yy} L{x0+a+13} {yy+18}',w=1.8)
        for a in(56,112):F.arrow(x0+a,112+a/3,x0+a,150+a/3-6,stroke='blue',w=2.4)
        F.arrow(x0+150,152,x0+180,162,stroke='blue',w=2)
        T(F,x0+90,224,'with trees',bold=True);T(F,x0+90,254,'water sinks in,\nlittle and clear runs off',size=13)
    else:
        for a,b in((30,70),(95,140)):F.arrow(x0+a,110+a/3-9,x0+b+22,110+(b+22)/3-9,stroke='blue',w=5,size=13)
        F.polyline([(x0+60,130),(x0+66,144),(x0+76,140),(x0+82,137)],w=1.8);F.polyline([(x0+120,150),(x0+127,166),(x0+138,162),(x0+144,158)],w=1.8)
        T(F,x0+90,224,'without trees',bold=True);T(F,x0+90,254,'much muddy water\ncarries soil away',size=13)
add('3-04',2,F,'Rain on a slope with and without trees','Two slopes in the rain. With trees, the crowns break the drops, roots hold the soil and water sinks in. Without trees, much muddy water runs down and cuts gullies.')
# 3-07 four roads
F=Figure()
def pers(x,y,sick):
    F.circle(x,y,11,fill='mred' if sick else 'white');F.path(f'M{x-15} {y+46} L{x-15} {y+28} C{x-15} {y+16} {x+15} {y+16} {x+15} {y+28} L{x+15} {y+46} Z',fill='mred' if sick else 'white')
R=[('air','coronavirus disease, tuberculosis'),('water, food, hands','typhoid, Lassa fever'),('mosquito','malaria'),('blood and body fluids','HIV infection, Lassa fever')]
pers(38,120,1);pers(362,120,0);T(F,38,186,'infected\nhost',size=13);T(F,362,186,'new\nhost',size=13)
for i,(a,b) in enumerate(R):
    y=26+i*72;F.rect(100,y-20,200,48,r=8,fill=['lblue','lgreen','lgrey','lred'][i]);T(F,200,y-6,a,bold=True,halo=False);T(F,200,y+14,b,size=13 if len(b)<30 else 13,halo=False)
    F.arrow(58,128+(i-1.5)*8,97,y+4,w=2);F.arrow(303,y+4,342,128+(i-1.5)*8,w=2)
T(F,200,290,'Animals can also be the infected host: rat, dog, bird.',size=13)
add('3-07',1,F,'Four roads by which pathogens travel','Arrows lead from an infected host by four roads to a new host. Air: coronavirus disease, tuberculosis. Water, food, hands: typhoid, Lassa fever. Mosquito: malaria. Blood and body fluids: HIV infection, Lassa fever.')
# 3-09 cross
F=Figure();x0,y0,s=130,64,84
T(F,x0+s,12,'father AS',bold=True,color='blue');T(F,36,y0+s,'mother\nAS',bold=True,color='red')
for i,g in enumerate('AS'):
    F.circle(x0+i*s+s/2,y0-22,14,fill='lblue',stroke='blue');T(F,x0+i*s+s/2,y0-22,g,bold=True,halo=False)
    F.circle(x0-24,y0+i*s+s/2,14,fill='lred',stroke='red');T(F,x0-24,y0+i*s+s/2,g,bold=True,halo=False)
    for j,h in enumerate('AS'):
        F.rect(x0+i*s,y0+j*s,s,s,fill='mgrey' if g+h=='SS' else 'white');q=''.join(sorted(g+h));T(F,x0+i*s+s/2,y0+j*s+s/2-(20 if q=='SS' else 8),q,bold=True,size=20,halo=False);T(F,x0+i*s+s/2,y0+j*s+s/2+16,{'AA':'healthy','AS':'carrier','SS':'sickle cell\ndisorder'}[q],size=13,halo=False)
for i,t in enumerate(('AA  1 in 4','AS  2 in 4','SS  1 in 4')):T(F,316,y0+40+i*34,t,anchor='start',bold=True,size=14)
T(F,200,y0+2*s+22,'the same chance again for every child')
add('3-09',1,F,'Children of two parents with AS','A square with four fields. Father and mother each give A or S. The fields are AA, AS, AS and SS: chance 1 in 4 for AA, 2 in 4 for AS and 1 in 4 for SS, again for every child.')
# 3-10
F=Figure();Q=['1  Who is touched by it?','2  Do they know and agree?','3  Whom does it help?','4  Whom can it harm? Is there a milder way?','5  Is it fair and honest?']
for i,t in enumerate(Q):
    y=20+i*44;box(F,200,y,330,28,t,'lblue' if i%2==0 else 'white')
    F.arrow(200,y+14,200,y+30,w=1.8,size=7)
box(F,200,248,250,42,'Decide and give your reasons.\nIf unsure: ask, change or stop.','lgreen')
add('3-10',1,F,'Five questions for a case of right and wrong','Five boxes one below the other: who is touched by it; do they know and agree; whom does it help; whom can it harm and is there a milder way; is it fair and honest. Last box: decide and give reasons; if unsure ask, change or stop.')
# 3-11
F=Figure();box(F,200,140,116,46,'Biology\nat work','mblue',bold=True)
for x,y,t,b,f in((92,44,'Medicine','vaccines, antibiotics,\nblood tests, drips','lred'),(308,44,'Farming','improved seeds, compost,\nnatural enemies','lgreen'),(92,236,'Industry','bread, yoghurt, garri,\nwashing powder','lgrey'),(308,236,'Nature','clean water, reserves,\ntree planting','lblue')):
    F.line(200+(x-200)*.35,140+(y-140)*.24,x+(200-x)*.15,y+(140-y)*.36,w=2.4);F.rect(x-86,y-36,172,72,r=10,fill=f);T(F,x,y-20,t,bold=True,halo=False,size=15);T(F,x,y+11,b,size=13,halo=False)
add('3-11',1,F,'Four roads from biology to daily life','In the middle: biology at work. Medicine: vaccines, antibiotics, blood tests, drips. Farming: improved seeds, compost, natural enemies. Industry: bread, yoghurt, garri, washing powder. Nature: clean water, reserves, tree planting.')
S.save()
