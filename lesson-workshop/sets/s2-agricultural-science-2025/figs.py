import sys,math,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-agricultural-science','/work/ln/tmp/s1-horticulture-and-crop-production','/work/ln/tmp/s1-livestock-farming']
from fig import *
import an,hd
from sslib import ground,maize,tree,tuft,num,person
SOIL='#d9b48c';WOOD='#8a5a38'
S=Set('s2-agricultural-science-2025');ID='s2-agricultural-science-2025-'
def add(i,n,F,t,a):S.add(ID+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def copy(i,n,old,m):
    s=old.rsplit('-',2)[0];x=[f for y in json.load(open(f'/work/ln/out/{s}.json'))['notes'] if y['id']==old for f in y['figures'] if f['n']==m][0]
    S.add(ID+i,n,json.load(open(f'/work/ln/out/{s}.figures.json'))[f'{old}-{m}'],x['title'],x['alt'])
A='s1-agricultural-science-'
# 1-02
F=Figure()
def cube(x,y,s,f,w=2):
    d=s*.38;F.path(f'M{x} {y} L{x+s} {y} L{x+s} {y+s} L{x} {y+s} Z',fill=f[0],w=w);F.path(f'M{x} {y} L{x+d} {y-d} L{x+s+d} {y-d} L{x+s} {y} Z',fill=f[1],w=w);F.path(f'M{x+s} {y} L{x+s+d} {y-d} L{x+s+d} {y+s-d} L{x+s} {y+s} Z',fill=f[2],w=w)
C=('lred','white','mred');cube(24,64,96,C);F.arrow(172,104,204,104,w=3)
assert 6*9==54 and 27*6==162
for z in(2,1,0):
    for r in(2,1,0):
        for c in(0,1,2):cube(214+c*43+z*17,86+r*43-z*17,32,C,1.5)
T(F,96,196,'1 cube, edge 3 cm',bold=True);T(F,300,236,'27 cubes, edge 1 cm',bold=True)
T(F,96,218,'surface 54 cm²');T(F,300,258,'surface 162 cm²');T(F,200,286,'the volume is 27 cm³ both times')
add('1-02',1,F,'Broken rock has more surface','Left a cube of 3 cm with a surface of 54 square centimetres. Right the same cube cut into 27 cubes of 1 cm with a surface of 162 square centimetres. The volume is the same.')
copy('1-02',3,A+'2-05',1)
copy('1-03',1,A+'2-06',1);copy('1-03',2,A+'2-07',1)
copy('1-04',1,A+'2-06',2);copy('1-04',2,A+'2-08',1)
# 1-07 six ways of giving fertilizer
F=Figure();B_=[('broadcasting','grains even, then worked in'),('band','5 cm beside the seed row'),('side dressing','10 cm from the stem'),('ring','under the edge of the crown'),('foliar spray','thin solution on leaves'),('fertigation','in the drip water')]
GR=lambda x,y:F.circle(x,y,2.6,fill='mblue',w=1)
for k,(t,s) in enumerate(B_):
    x=6+(k%2)*200;y=6+(k//2)*150;F.rect(x,y,188,140,fill='white',sw=1.8);T(F,x+94,y+14,t,bold=True);T(F,x+94,y+128,s,size=13)
    g=y+86;cx=x+94
    if t!='ring' or True:
        F.path(f'M{x+2} {g} L{x+186} {g} L{x+186} {g+28} L{x+2} {g+28} Z',fill=SOIL,stroke='none');F.line(x+2,g,x+186,g,w=2)
    if t=='broadcasting':
        for i in range(17):GR(x+12+i*10.2,g+5+(i*7)%14)
        person(F,x+40,g,.62)
        for a in(0,14,28,42):q=pol(x+56,g-32,30+a*.4,15-a);F.dot(*q,2.4)
    elif t=='band':
        for i in(0,1,2):
            q=x+44+i*50;F.ellipse(q,g+9,5,3.6,fill='#f2dc7a',w=1.6);GR(q+15,g+17);GR(q+20,g+17)
        F.label('seed',x+44,g+7,x+34,g-28);F.label('fertilizer',x+111,g+15,x+132,g-28)
    elif t=='side dressing':
        for i in(0,1,2):maize(F,x+38+i*54,g,50,False,1.8);GR(x+54+i*54,g+6);GR(x+58+i*54,g+6);GR(x+56+i*54,g+10)
    elif t=='ring':
        tree(F,cx,g,56)
        for i in(-1,1):
            for j in range(3):GR(cx+i*(26+j*4),g+6)
        F.ellipse(cx,g,30,6,stroke='blue',dash=True,w=1.8)
    elif t=='foliar spray':
        for i in(0,1):maize(F,x+100+i*46,g,50,False,1.8)
        F.tool('knapsack sprayer',x+34,g-26,48)
        for j in range(3):F.line(x+66,g-34+j*7,x+82,g-40+j*13,stroke='blue',w=1.8,dash=True)
    else:
        F.rect(x+10,g-46,34,30,fill='mblue',sw=1.8);F.line(x+14,g-16,x+14,g,w=2);F.line(x+40,g-16,x+40,g,w=2)
        F.polyline([(x+44,g-22),(x+54,g-22),(x+54,g-5),(x+180,g-5)],stroke='blue',w=3)
        for i in(0,1,2):hd.seedling(F,x+82+i*38,g,34);F.line(x+76+i*38,g-3,x+76+i*38,g+9,stroke='blue',w=2,dash=True)
add('1-07',1,F,'Six ways to give fertilizer','Six boxes. Broadcasting: grains all over the soil. Band: a line beside and below the seed row. Side dressing: a little beside each maize plant. Ring: a circle under the edge of the crown of a tree. Foliar spray: solution on leaves. Fertigation: with the drip water.')
# 1-09 layout; scale 1 m = 1.9
F=Figure();s=1.9;X=lambda m:8+m*s;Y=lambda m:30+m*s
F.rect(X(0),Y(0),200*s,120*s,fill='white',sw=2.4)
F.path(f'M{X(0)} {Y(0)} L{X(200)} {Y(0)} L{X(200)} {Y(14)} L{X(0)} {Y(20)} Z',fill='lgreen',w=1.4)
for m in range(8,200,16):F.circle(X(m),Y(8),7,fill='mgreen',w=1.4)
T(F,X(100),Y(24)+2,'trees on the steep edge',size=13.4)
F.rect(X(74),Y(34),70*s,54*s,fill='#f2dc7a',sw=1.6)
for k in(1,5):F.line(X(74),Y(34+k*9),X(144),Y(34+k*9),w=1)
T(F,X(109),Y(61),'large crops,\nflat land')
F.rect(X(8),Y(92),26*s,18*s,fill='mred',sw=1.8);T(F,X(21),Y(101),'house',halo=False)
F.rect(X(40),Y(92),20*s,18*s,fill='lgrey',sw=1.8);T(F,X(50),Y(101),'store',halo=False)
F.circle(X(46),Y(76),8,fill='mblue');T(F,X(46)+14,Y(76),'well',anchor='start')
F.rect(X(8),Y(42),28*s,24*s,fill='lgreen',sw=1.6);T(F,X(22),Y(54),'vege-\ntables',halo=False,size=13.4)
F.rect(X(154),Y(62),38*s,20*s,fill='lblue',sw=1.8);T(F,X(173),Y(72),'animals',halo=False)
F.rect(X(160),Y(90),32*s,14*s,fill='mgrey',sw=1.6);T(F,X(176),Y(97),'manure',halo=False,size=13)
F.arrow(X(66),Y(100),X(150),Y(74) if 0 else Y(100),w=3,stroke='blue');T(F,X(108),Y(108),'main wind',color='blue')
F.rect(X(0),Y(120),200*s,16,fill='mgrey',sw=1.6);T(F,X(100),Y(120)+8,'road',halo=False)
F.line(X(0),14,X(50),14,w=4);T(F,X(50)+8,14,'50 m',anchor='start');F.arrow(X(196),24,X(196),2,w=2.2);T(F,X(188),12,'N',bold=True)
add('1-09',3,F,'Layout of a small farm (example)','A plan of a farm of 200 by 120 metres. House and store stand near the road in the south-west, the well and vegetables behind them, large crops in the middle, animals and manure in the east, where the wind blows to. Trees grow on the steep northern edge.')
# 1-10
So=[20,50,110,150,230,280,240,150,300,230,80,25];N=[0,0,5,20,70,130,190,250,140,25,0,0]
assert sum(N)==830 and sum(v>=60 for v in So)==9 and sum(v>=60 for v in N)==5 and round(250/830*100)==30
F=Figure()
for k,(D,t,f) in enumerate(((So,'wet south (example)','mblue'),(N,'dry north (example)','mred'))):
    y0=190+k*224
    for v in(0,100,200,300):F.line(44,y0-v*.5,392,y0-v*.5,stroke='mgrey',w=1);T(F,38,y0-v*.5,str(v),anchor='end',size=13.4)
    for i,v in enumerate(D):
        x=50+i*28.5
        if v:F.rect(x,y0-v*.5,22,v*.5,fill=f if v>=60 else 'white',sw=1.8)
        T(F,x+11,y0+14,'JFMAMJJASOND'[i])
    F.line(44,y0-30,392,y0-30,stroke='red',w=2,dash=True);F.line(44,y0,392,y0,w=2)
    T(F,218,y0-166,t,bold=True);T(F,44,y0-166,'rain in mm',size=13)
T(F,120,372,'60 mm',color='red');T(F,200,448,'filled bars: months with 60 mm or more')
add('1-10',1,F,'Rain in the months of a year at two places','Two bar charts. In the wet south nine months, March to November, have 60 millimetres of rain or more, with a dip in August. In the dry north only five months, May to September, reach 60 millimetres; August has 250 millimetres.')
copy('1-10',2,A+'2-02',1)
# 1-11 nursery plan 12 m x 8 m, 1 m = 30
F=Figure();s=30;X=lambda m:20+m*s;Y=lambda m:24+m*s
F.rect(X(0),Y(0),12*s,8*s,fill='white',sw=2.4,dash='7 4') if 0 else F.rect(X(0),Y(0),12*s,8*s,fill='white',sw=2.4)
for i in range(3):
    y=.6+i*1.5;F.rect(X(.6),Y(y),6*s,s,fill=SOIL,sw=1.8)
    for r in range(3):
        for c in range(20):F.circle(X(.6)+8+c*8.7,Y(y)+6+r*9,2.6,fill='green',w=.8)
F.dim((X(6.6),Y(.6)),(X(6.6),Y(1.6)),'',off=0) if 0 else None
F.arrow(X(6.8),Y(.6),X(6.8),Y(1.6),both=True,w=1.6);T(F,X(6.95),Y(1.1),'1 m',anchor='start',size=13.4)
F.arrow(X(6.8),Y(1.6),X(6.8),Y(2.1),w=1.4,both=True);T(F,X(6.95),Y(1.86),'path 50 cm',anchor='start',size=13.4)
T(F,X(3.6),Y(1.86),'raised beds',size=13.4)
F.rect(X(.6),Y(5.6),4.6*s,1.8*s,fill='lgreen',sw=1.8)
for r in range(2):
    for c in range(8):
        x=X(.6)+14+c*16;y=Y(5.6)+12+r*14 if 0 else Y(5.6)+10+r*13;F.circle(x,y,5,fill=SOIL,w=1.2);F.dot(x,y,1.6)
T(F,X(2.9),Y(7),'bags under shade',size=13.4,halo=False)
F.rect(X(9.4),Y(.6),2*s,1.6*s,fill='mblue',sw=1.8);T(F,X(10.4),Y(1.4),'water\ntank',halo=False,size=13.4)
F.rect(X(9.4),Y(2.8),2*s,1.5*s,fill='mgrey',sw=1.8);T(F,X(10.4),Y(3.55),'compost',halo=False,size=13)
F.rect(X(9.4),Y(4.9),2*s,1.5*s,fill='lgrey',sw=1.8);T(F,X(10.4),Y(5.65),'tools',halo=False,size=13.4)
F.rect(X(6),Y(5.6),2.6*s,1.5*s,fill='white',sw=1.8);T(F,X(7.3),Y(6.35),'table for\nsowing',size=13.4,halo=False)
F.line(X(6.6),Y(8),X(8),Y(8),w=7,stroke='white');F.line(X(6.6),Y(8),X(7.6),Y(8)+24,w=3);T(F,X(8.3),Y(8)+16,'gate',anchor='start',size=13.4)
T(F,X(2.5),Y(8)+16,'fence against goats and hens',size=13.4)
F.icon('sun',X(12)-8,12,24) if 0 else T(F,X(6),12,'nursery from above, 12 m by 8 m',bold=True)
add('1-11',1,F,'Plan of a small nursery','A fenced nursery of 12 by 8 metres from above: three raised beds 1 metre wide with paths of 50 centimetres, bags under shade, a table for sowing, water tank, compost, tools and a gate.')
# 2-07
own=lambda a:3+.018*a;hire=lambda a:.042*a
assert abs(own(125)-hire(125))<1e-9 and abs(own(50)-3.9)<1e-9 and abs(hire(200)-8.4)<1e-9
F=Figure();G=F.axes((0,220),(0,10),20,1,h=240,x=40,w=340,xlabel='area in a year (hectares)',ylabel='cost (million naira)',xnames=['0','','40','','80','','120','','160','','200',''])
G.plot(own,0,214);G.plot(hire,0,214,stroke='red',dash=True);G.point(125,5.25,'125 ha: equal','se')
x,y=G.p(190,own(190));T(F,x+4,y+18,'own',color='blue',bold=True);x,y=G.p(190,hire(190));T(F,x-18,y-12,'hire',color='red',bold=True)
x,y=G.p(56,8.2);T(F,x,y,'left of 125 ha:\nhire is cheaper')
add('2-07',1,F,'Own a tractor or hire it?','A graph. The line for owning starts at 3 million naira and rises slowly. The broken line for hiring starts at 0 and rises faster. They cross at 125 hectares and 5.25 million naira.')
copy('3-09',2,'s2-agricultural-science-3-04',1)
# 3-11 stair of seven steps
F=Figure();L=['see a need, ask ten buyers','check skill, time, place','test small','write a plan','find money','register, learn the rules','start, record, improve']
for k,t in enumerate(L):
    y=330-k*50;x=10+k*22;F.rect(x,y,380-x if 0 else 246,40,r=5,fill='lgreen' if k%2 else 'lblue',sw=1.8);num(F,k+1,x+20,y+20);T(F,x+40,y+20,t,anchor='start',halo=False)
    if k<6:F.arrow(x+200,y-1,x+200,y-9,w=2.2)
F.curvearrow([(390,56),(396,170),(376,300),(262,352)],stroke='red',w=2.4,dash=True);T(F,328,372,'learn and begin the next round',color='red',size=13.4) if 0 else T(F,330,376,'learn, next round',color='red',size=13.4)
add('3-11',1,F,'Seven steps to a farm business','A stair of seven steps from below to the top: see a need and ask ten buyers; check skill, time and place; test small; write a plan; find money; register and learn the rules; start, record and improve. A broken arrow leads back to the first step.')
S.save()
