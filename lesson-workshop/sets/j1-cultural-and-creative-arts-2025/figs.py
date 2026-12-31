import sys;sys.path.insert(0,'/work/ln')
import fig
from fig import *
from math import *
P='j1-cultural-and-creative-arts-2025-';S=fig.Set(P[:-1])
CL='#d9a27c';DC='#8a4f2d';WD='#d9b588'
def A(i,n,F,t,a):S.add(P+i,n,F,t,a)
# 1-03
F=Figure();F.table([['Art','Materials','Tools','Equipment'],['drawing','paper, charcoal','pencil, eraser, ruler','drawing board'],['painting','paint, canvas','brush, palette','easel'],['pottery','clay, water, slip','scraper, pebble, wire','wheel, kiln'],['weaving','yarn, raffia','shuttle, comb, scissors','loom'],['carving','wood, calabash','adze, chisel, gouge','workbench'],['leather work','skins, thread, dye','knife, awl, needle','cutting board']])
A('1-03',1,F,'Materials, tools and equipment of six arts','A table with four columns, art, materials, tools and equipment, for drawing, painting, pottery, weaving, carving and leather work.')
# 1-07 forms
F=Figure()
def bx(x,y,w,t,c,h=30):F.rect(x,y,w,h,r=4,fill=c);F.text(x+w/2,y+h/2+1,t,halo=False)
F.text(6,12,'1 Call and response',anchor='start',bold=True)
for i in range(2):bx(6+i*196,24,78,'leader','lblue');bx(90+i*196,24,100,'all answer','lred')
F.text(6,84,'2 Verse and chorus',anchor='start',bold=True)
for i,(t,c,w) in enumerate((('verse 1','lblue',88),('chorus','lred',100),('verse 2','lblue',88),('chorus','lred',100))):bx(6+[0,92,196,288][i],96,w,t,c)
F.text(6,156,'3 A B and A B A',anchor='start',bold=True)
for i,(x,t,c) in enumerate(((6,'A','lblue'),(62,'B','lgreen'),(200,'A','lblue'),(256,'B','lgreen'),(312,'A','lblue'))):bx(x,168,52,t,c)
F.text(6,228,'4 Round',anchor='start',bold=True)
for g in range(3):
    F.text(6,254+g*36,f'group {g+1}',anchor='start');bx(70+g*56,240+g*36,200,'the same tune','lgrey')
F.arrow(70,352,386,352);F.text(228,368,'time')
A('1-07',1,F,'Four musical forms','Boxes in the order of time. 1: leader, all answer, leader, all answer. 2: verse 1, chorus, verse 2, chorus. 3: A B, and A B A, in which the first part returns. 4: in a round three groups sing the same tune and begin one after another.')
# 1-08 leaf
F=Figure()
def mid_(t,cx):  # vein curve from stalk (bottom) to tip (top)
    return cx+16*sin(pi*t*.9)-6*t, 210-170*t
def edge(cx,s):
    pts=[]
    for i in range(0,21):
        t=i/20;x,y=mid_(t,cx);w=(30 if s>0 else 25)*sin(pi*t**.8)**.85 if 0<t<1 else 0
        pts.append((x+s*w,y))
    return pts
for k,cx in enumerate((58,190,322)):
    V=[mid_(i/20,cx) for i in range(21)]
    if k==0:
        F.curve(V);F.line(V[0][0],V[0][1],V[0][0]-7,236)
        x,y=mid_(.42,cx);F.line(x-28,y,x+32,y,w=1.4,dash=True)
        for t in(0,1):
            x,y=mid_(t,cx);F.line(x-9,y,x+9,y,w=1.4)
        F.label('widest place',mid_(.42,cx)[0]+30,mid_(.42,cx)[1],108,170,anchor='middle') if 0 else None
    else:
        L=edge(cx,-1);R=edge(cx,1)
        F.polygon(L+R[::-1],fill='lgreen' if k==2 else 'none',stroke='ink')
        F.curve(V,w=2 if k==1 else 2.6);F.line(V[0][0],V[0][1],V[0][0]-7,236,w=2 if k==1 else 4)
        if k==2:
            for j in range(2,9):
                t=j/10;x,y=mid_(t,cx);t2=min(.97,t+.09)
                for s,E in((-1,L),(1,R)):
                    q=E[round(t2*20)];qq=(x+(q[0]-x)*.9,q[1]);F.curve([(x,y),((x+qq[0])/2+s*1,(y+qq[1])/2+3),qq],w=1.4)
                    if s>0:
                        for d in(3,6,9):F.line(x+4+d*.3,y+d*.5+1,x+(qq[0]-x)*.62,(y+(qq[1]-y)*.6)+d*.8+1,w=.9,stroke='green')
    F.text(cx+4,262,('1 middle vein','2 outline','3 veins and shade')[k],bold=True)
F.text(58,282,'and three marks')
A('1-08',1,F,'A leaf in three stages','Stage 1: a light curve for the middle vein with marks at the bottom, at the widest place and at the top. Stage 2: the outline with two unequal halves. Stage 3: side veins, light shading beside the veins and a dark stalk.')
# 1-08 figure
F=Figure();H=48;y0=20;cx=200
for i in range(8):
    y=y0+i*H;F.line(100,y,300,y,w=1,stroke='grey',dash=True);F.text(90,y,str(i),anchor='end')
yb=y0+7.5*H;F.line(100,yb,300,yb,w=2);F.text(90,yb+2,'7 1/2',anchor='end')
c='#ecd6c0'
def limb(a,b,w1,w2):
    d=atan2(b[1]-a[1],b[0]-a[0]);n=(-sin(d),cos(d))
    F.path(f'M{a[0]+n[0]*w1} {a[1]+n[1]*w1} L{b[0]+n[0]*w2} {b[1]+n[1]*w2} C{b[0]+n[0]*w2+cos(d)*w2*1.2} {b[1]+n[1]*w2+sin(d)*w2*1.2} {b[0]-n[0]*w2+cos(d)*w2*1.2} {b[1]-n[1]*w2+sin(d)*w2*1.2} {b[0]-n[0]*w2} {b[1]-n[1]*w2} L{a[0]-n[0]*w1} {a[1]-n[1]*w1} C{a[0]-n[0]*w1-cos(d)*w1*1.2} {a[1]-n[1]*w1-sin(d)*w1*1.2} {a[0]+n[0]*w1-cos(d)*w1*1.2} {a[1]+n[1]*w1-sin(d)*w1*1.2} {a[0]+n[0]*w1} {a[1]+n[1]*w1} Z',fill=c,w=1.8)
h=lambda u:y0+u*H
for s in(-1,1):
    limb((cx+s*17,h(3.75)),(cx+s*18,h(5.4)),14,10);limb((cx+s*18,h(5.5)),(cx+s*18,h(7.1)),10.5,6.5)
    F.path(f'M{cx+s*12} {h(7.22)} L{cx+s*25} {h(7.22)} L{cx+s*34} {yb-3} L{cx+s*34} {yb} L{cx+s*11} {yb} Z',fill=c,w=1.8)
    limb((cx+s*40,h(1.6)),(cx+s*47,h(2.75)),9,7);limb((cx+s*47,h(2.85)),(cx+s*50,h(3.95)),7,5);F.ellipse(cx+s*50,h(4.32),6.5,14,fill=c,w=1.8)
F.path(f'M{cx-7} {h(.95)} L{cx-7} {h(1.25)} L{cx-40} {h(1.42)} C{cx-46} {h(1.8)} {cx-30} {h(2.4)} {cx-26} {h(2.85)} L{cx-31} {h(3.55)} C{cx-20} {h(3.95)} {cx+20} {h(3.95)} {cx+31} {h(3.55)} L{cx+26} {h(2.85)} C{cx+30} {h(2.4)} {cx+46} {h(1.8)} {cx+40} {h(1.42)} L{cx+7} {h(1.25)} L{cx+7} {h(.95)} Z',fill=c,w=1.8)
F.ellipse(cx,h(.5),17,H/2,fill=c)
for t,x,y in(('chin',cx+6,h(1)),('elbow',cx+54,h(2.8)),('hip joint:\nthe middle',cx+30,h(3.75)),('fingertips',cx+53,h(4.6)),('knee',cx+28,h(5.45)),('sole',cx+34,yb-2)):
    F.label(t,x,y,312,y,anchor='start')
F.arrow(40,y0,40,y0+H,both=True,stroke='blue');F.text(34,y0+H/2,'1 head',anchor='middle',rot=-90) if 0 else F.text(36,y0+H+14,'1 head')
A('1-08',2,F,'A standing adult, seven and a half heads tall','A simple standing figure beside a ladder of head heights numbered 0 to 7 and a half. The chin is at 1, the elbow a little above 3, the hip joint at the middle, the fingertips at the middle of the upper leg, the knee near 5 and a half.')
# 2-01 places
F=Figure()
F.path('M2 232 L2 150 C30 140 40 70 78 52 C96 44 112 60 124 86 C140 122 160 138 196 150 L262 176 L262 200 C280 214 330 214 346 196 L346 184 L398 178 L398 232 Z',fill='#cdb79b')
F.path('M40 118 C52 82 62 62 78 52 C96 44 112 60 124 86 C130 100 136 112 146 122 C120 128 100 100 84 104 C66 108 54 120 40 118 Z',fill='#fbf5e6')
F.path('M136 112 C150 130 166 137 198 148 L256 172 C262 176 263 186 263 194',w=5,stroke='blue')
F.path('M262 190 C290 196 320 196 346 190 L346 196 C330 214 280 214 262 200 Z',fill='lblue',stroke='blue')
F.path('M262 200 C280 214 330 214 346 196 L346 210 C330 228 280 228 262 214 Z',fill=DC)
F.text(90,180,'mother rock',halo=False);F.label('1 primary clay, white',84,76,150,24,anchor='start')
F.text(150,42,'stays near its rock',anchor='start');F.label('water carries fine clay',200,144,232,100,anchor='start')
F.label('2 secondary clay, brown or grey,\nsettles in the valley',304,216,250,262)
A('2-01',1,F,'Where primary and secondary clay are found','A hill and a valley cut open. White primary clay lies on the hill near its mother rock. A stream carries fine clay down into the valley, where brown or grey secondary clay settles under the water.')
# 2-01 steps
F=Figure()
def pot(x,y,w=64,hh=34,c='lgrey'):F.path(f'M{x-w/2} {y-hh} L{x+w/2} {y-hh} L{x+w/2-8} {y} L{x-w/2+8} {y} Z',fill=c)
T=['1 dry and break','2 pick out stones','3 soak in water','4 sieve','5 dry, then knead','6 wrap and rest']
for i,t in enumerate(T):
    x=66+(i%3)*134;y=92+(i//3)*140
    F.rect(x-62,y-88,124,120,r=6,sw=1.2,stroke='grey');F.text(x,y+20,t,size=13.5)
    if i==0:
        for a,b,r in((-34,-8,9),(-12,-6,7),(8,-9,10),(32,-7,8)):F.polygon([(x+a-r,y+b+r-1),(x+a-r*.6,y+b-r*.8),(x+a+r*.5,y+b-r),(x+a+r,y+b+r-1)],fill=CL)
        F.line(x-30,y-70,x+4,y-32,w=5,stroke=DC);F.rect(x-1,y-39,16,22,fill=WD)
    if i==1:
        F.polygon([(x-48,y),(x-36,y-24),(x-8,y-32),(x+10,y-18),(x+14,y)],fill=CL);
        for a,b in((-30,-10),(-12,-20)):F.ellipse(x+a,y+b,5,4,fill='mgrey')
        F.bend(x-6,y-34,x+34,y-20,k=-.4,stroke='blue')
        for a,b in((30,-6),(42,-5),(37,-14)):F.ellipse(x+a,y+b,6,5,fill='mgrey')
    if i==2:pot(x,y,84,48,'lblue');F.path(f'M{x-32} {y-14} C{x-20} {y-28} {x+18} {y-28} {x+32} {y-14} L{x+34} {y} L{x-34} {y} Z',fill=CL);F.text(x,y-60,'water',size=13)
    if i==3:
        pot(x,y,70,32,CL);F.path(f'M{x-34} {y-62} C{x-26} {y-42} {x+26} {y-42} {x+34} {y-62} Z',fill='white');F.line(x+34,y-62,x+54,y-68,w=4)
        for a in(-16,-6,4,14):F.dot(x+a,y-60,3,fill='mgrey');F.line(x+a,y-44,x+a,y-34,w=2,stroke=DC)
    if i==4:
        F.rect(x-46,y-6,92,6,fill=WD);F.path(f'M{x-26} {y-6} C{x-32} {y-28} {x-8} {y-24} {x} {y-24} C{x+10} {y-30} {x+32} {y-28} {x+28} {y-6} Z',fill=CL)
        for s in(-1,1):F.arrow(x+s*14,y-62,x+s*8,y-28,w=2.4,stroke='blue')
        F.text(x,y-70,'press, fold, turn',size=13)
    if i==5:F.path(f'M{x-32} {y} C{x-42} {y-34} {x-16} {y-42} {x-6} {y-44} L{x-16} {y-60} L{x+16} {y-60} L{x+6} {y-44} C{x+18} {y-42} {x+42} {y-34} {x+32} {y} Z',fill='lgrey');F.ellipse(x,y-16,20,14,fill=CL);F.line(x-9,y-45,x+9,y-45,w=4,stroke='red')
A('2-01',2,F,'Preparing clay in six steps','Six pictures: dry lumps are broken with a mallet; stones are picked out; clay soaks in a bowl of water; it is passed through a sieve; it is kneaded on a board; it rests in a tied plastic bag.')
# 2-02
F=Figure();b=104
F.text(6,4,'Pinch pot, cut open',anchor='start',bold=True)
F.circle(48,b-26,26,fill=CL);F.text(48,b+18,'1 ball')
F.path(f'M126 {b-50} C108 {b-36} 112 {b} 146 {b} C180 {b} 184 {b-36} 166 {b-50} L156 {b-54} C158 {b-34} 156 {b-14} 146 {b-14} C136 {b-14} 134 {b-34} 136 {b-54} Z',fill=CL);F.path(f'M140 {b-82} L152 {b-82} L152 {b-24} C152 {b-16} 140 {b-16} 140 {b-24} Z',fill='white',w=1.6);F.text(146,b+18,'2 thumb in')
F.path(f'M204 {b-52} C206 {b-20} 212 {b} 246 {b} C280 {b} 286 {b-20} 288 {b-52} L274 {b-54} C272 {b-26} 266 {b-12} 246 {b-12} C226 {b-12} 220 {b-26} 218 {b-54} Z',fill=CL)
F.arrow(188,b-30,207,b-30,stroke='blue');F.arrow(242,b-34,221,b-34,stroke='blue');F.text(246,b+18,'3 pinch and turn')
F.path(f'M312 {b-60} C314 {b-20} 322 {b} 348 {b} C374 {b} 382 {b-20} 384 {b-60} L376 {b-60} C374 {b-24} 366 {b-9} 348 {b-9} C330 {b-9} 322 {b-24} 320 {b-60} Z',fill=CL);F.text(348,b+18,'4 even wall')
F.text(6,148,'Coil pot',anchor='start',bold=True);b=246
F.ellipse(56,b-8,42,10,fill=CL);
for j in range(12):F.line(24+j*5.6,b-9,27+j*5.6,b-5,w=1)
F.text(56,b+18,'1 base, scored')
F.rect(112,b-12,78,11,r=5.5,fill=CL);F.arrow(150,b-26,116,b-26,stroke='blue');F.arrow(152,b-26,186,b-26,stroke='blue');F.text(150,b+18,'2 roll coils')
for j,w in enumerate((30,33,36,37)):F.rect(246-w,b-11-j*11,2*w,11,r=5.5,fill=CL)
F.label('slip between',246-32,b-11,246,b-70);F.text(246,b+18,'3 lay coils')
F.path(f'M318 {b} C306 {b-22} 306 {b-50} 326 {b-62} L370 {b-62} C390 {b-50} 390 {b-22} 378 {b} Z',fill=CL);F.ellipse(348,b-62,22,5,fill=DC);F.ellipse(394,b-30,5,8,fill='mgrey',w=1.4) if 0 else None
F.text(348,b+18,'4 smooth')
A('2-02',1,F,'Pinch pot and coil pot step by step','Above, cut open: a ball; the thumb pressed in; the wall pinched and turned; an even wall. Below: a scored round base; coils rolled from the middle to the ends; coils laid on each other with slip; the pot with a smooth outside.')
# 3-02 three weaves
F=Figure();u=13
for k,nm in enumerate(('plain','twill')):
    x0=8+k*132;F.rect(x0,20,8*u,8*u)
    for r in range(8):
        for c_ in range(8):
            up=((r+c_)%2==0) if k==0 else ((c_-r)%4<2)
            if up:F.rect(x0+c_*u,20+r*u,u,u,fill='mblue',sw=.6)
    F.text(x0+4*u,144,nm,bold=True)
F.text(126,164,'dark: weft lies on top')
x0=276
for s in(-1,1):
    if s==1:
        for r in range(4):F.rect(x0,30+r*26,112,8,fill='mblue',sw=1.2)
    for p in range(4):
        a=x0+14+p*28
        pts=[(a+s*6,20)]
        for r in range(4):pts+= [(a+s*6*(-1)**r,34+r*26)]
        pts+=[(a+s*6*(-1)**4*(1 if 1 else 0),126)] if 0 else []
        F.polyline(pts+[(pts[-1][0],124)],w=3.4,stroke='ink' if s>0 else 'red')
F.text(332,144,'leno',bold=True);F.text(332,164,'warp pairs cross')
A('3-02',3,F,'Plain weave, twill and leno','Left, plain weave as a draughts board. Middle, twill with slanting lines: the weft goes over two and under two and moves one thread in each row. Right, leno: pairs of warp threads, one red and one black, cross between the rows of weft, with open spaces between them.')
# 3-05 time line
F=Figure();L=[('Fela Sowande',1905,1987,0),('Mamman Shata',1923,1999,1),('I. K. Dairo',1930,1996,1),('Rex Lawson',1938,1971,0),('Fela Kuti',1938,1997,0),('Dan Maraya Jos',1946,2015,1),('Christy Essien-Igbokwe',1960,2011,0)]
X=lambda y:16+(y-1900)*3.0
for y in range(1900,2021,20):F.line(X(y),16,X(y),330,w=1,stroke='grey');F.text(X(y),344,str(y),size=13)
for i,(n,a,b_,ab) in enumerate(L):
    y=20+i*44;F.text(X(a),y+4,n,anchor='start') if a<1955 else F.text(X(b_),y+4,n,anchor='end')
    F.rect(X(a),y+13,X(b_)-X(a),16,fill='lblue' if i%2 else 'lgreen');F.text((X(a)+X(b_))/2,y+22,('about ' if ab else '')+f'{a} to {b_}',size=13,halo=False)
A('3-05',1,F,'The lives of seven musicians','A time line from 1900 to 2020 with a bar for each life: Fela Sowande 1905 to 1987, Mamman Shata about 1923 to 1999, I. K. Dairo about 1930 to 1996, Rex Lawson 1938 to 1971, Fela Anikulapo Kuti 1938 to 1997, Dan Maraya Jos about 1946 to 2015, Christy Essien-Igbokwe 1960 to 2011.')
# 3-07 round / relief
F=Figure()
F.ellipse(95,176,62,13,fill=WD);F.path('M68 80 C74 110 78 130 60 168 L82 176 C92 150 92 120 90 86 Z',fill=WD);F.path('M122 80 C116 110 112 130 130 168 L108 176 C98 150 98 120 100 86 Z',fill=WD)
F.path('M33 64 L33 78 C40 98 150 98 157 78 L157 64 Z',fill=WD);F.ellipse(95,64,62,14,fill='#ead2ae')
F.text(95,212,'in the round: a stool',bold=True);F.bend(20,140,60,196,k=.5,stroke='blue') if 0 else None
F.text(95,20,'seen from all sides')
F.rect(236,34,128,154,fill='#c49a66');F.rect(246,44,108,134,fill=WD,sw=1.4)
F.path('M264 118 C280 90 312 90 330 112 L346 100 L344 136 L330 124 C312 146 280 146 264 118 Z',fill='#f0dcbc');F.dot(281,113,2.6);F.path('M294 100 C300 112 300 124 294 136',w=1.6)
for x in range(4):F.polygon([(252+x*26,60),(264+x*26,48),(276+x*26,60),(264+x*26,72)],fill='#f0dcbc',w=1.4);F.polygon([(252+x*26,162),(264+x*26,150),(276+x*26,162),(264+x*26,174)],fill='#f0dcbc',w=1.4)
F.text(300,20,'seen from the front');F.text(300,212,'relief: a door panel',bold=True)
A('3-07',1,F,'Carving in the round and relief','Left: a carved stool, which can be seen from all sides. Right: a door panel with a fish and two rows of diamonds, which stand out from a flat background.')
F=Figure()
def fish(x,y,k=1,**q):F.path(f'M{x-44} {y} C{x-28} {y-27} {x+6} {y-27} {x+22} {y-5} L{x+44} {y-22} L{x+44} {y+22} L{x+22} {y+5} C{x+6} {y+27} {x-28} {y+27} {x-44} {y} Z',**q)
for i,t in enumerate(('1 draw on the soap','2 cut the corners away','3 shape the tail','4 round and smooth')):
    x=100+(i%2)*200;y=58+(i//2)*136;G='#dcebd2'
    if i==0:F.rect(x-58,y-36,116,72,r=8,fill=G);fish(x,y,w=1.6,dash=True)
    if i==1:
        F.polygon([(x-54,y-8),(x-26,y-34),(x+24,y-34),(x+56,y-30),(x+56,y+30),(x+24,y+34),(x-26,y+34),(x-54,y+8)],fill=G);fish(x,y,w=1.6,dash=True)
        F.polygon([(x-66,y-22),(x-64,y-36),(x-42,y-40)],fill=G,w=1.4);F.arrow(x-36,y-44,x-74,y-12,stroke='blue')
    if i==2:F.path(f'M{x-48} {y} C{x-30} {y-32} {x+4} {y-32} {x+22} {y-9} L{x+50} {y-28} L{x+50} {y+28} L{x+22} {y+9} C{x+4} {y+32} {x-30} {y+32} {x-48} {y} Z',fill=G);F.arrow(x+20,y-40,x+20,y-14,stroke='blue');F.arrow(x+20,y+40,x+20,y+14,stroke='blue')
    if i==3:
        fish(x,y,fill=G);F.dot(x-30,y-5,3);F.path(f'M{x-18} {y-17} C{x-10} {y-6} {x-10} {y+6} {x-18} {y+17}',w=1.6)
        for a in(-4,6):
            for c_ in(-9,0,9):F.path(f'M{x+a} {y+c_-4} C{x+a+5} {y+c_-2} {x+a+5} {y+c_+2} {x+a} {y+c_+4}',w=1.3)
        for d in(-14,0,14):F.line(x+30,y+d*.4,x+41,y+d,w=1.3)
    F.text(x,y+56,t,bold=True)
A('3-07',2,F,'A soap fish in four stages','Stage 1: a fish is drawn on a bar of soap. Stage 2: the four corners are cut away in slices. Stage 3: the narrow part before the tail is shaped, arrows point to it. Stage 4: the fish is rounded and smooth with eye, gill, scales and tail lines.')
# 3-08 tree
F=Figure()
F.path('M176 214 C186 180 184 160 180 130 L220 130 C216 160 214 180 224 214 Z',fill=WD)
F.path('M66 122 C24 108 38 50 88 54 C104 14 170 4 200 26 C236 2 300 16 312 54 C366 52 374 110 332 124 C300 148 100 148 66 122 Z',fill='lgreen')
for t,x,y in(('clothes',112,66),('food',182,44),('dance',256,52),('houses',306,88),('music',92,102),('tools and art',164,112),('festivals',242,96)):F.text(x,y,t,halo=False)
F.line(4,214,396,214,w=2.4)
W=[('respect',50,252),('honesty',122,290),('hard work',200,322),('hospitality',284,290),('cooperation',346,252)]
for t,x,y in W:F.curve([(200+(x-200)*.1,214),(200+(x-200)*.55,226+(y-214)*.35),(x,y-11)],w=6,stroke=DC);F.text(x,y,t,bold=True)
F.text(4,176,'we see it:\nmaterial culture\nand action',anchor='start');F.text(4,318,'we do not see it:\nvalues',anchor='start')
A('3-08',1,F,'The tree of culture','A tree. In the crown stand things a visitor sees: clothes, food, dance, houses, music, tools and art, festivals. Under the ground five roots carry the values respect, honesty, hard work, hospitality and cooperation.')
# 3-09 roads
F=Figure()
F.rect(110,6,180,34,r=6,fill='lgrey');F.text(200,24,'finish basic education',bold=True,halo=False)
C=[(66,'lred','workshop',['agreement','learn by doing','freedom']),(200,'lblue','school',['senior secondary','college or university','certificate']),(334,'lgreen','self-training',['books and videos','practise daily','ask for correction'])]
for x,c,t,L in C:
    F.arrow(200+(x-200)*.35,41,x,66);F.rect(x-62,68,124,30,r=6,fill=c);F.text(x,84,t,bold=True,halo=False)
    for i,q in enumerate(L):
        y=116+i*46;F.rect(x-64,y,128,28,r=4,sw=1.4);F.text(x,y+15,q,size=13)
        if i<2:F.arrow(x,y+29,x,y+45)
    F.arrow(x,237,200+(x-200)*.35,264)
F.rect(90,266,220,34,r=6,fill='lgrey');F.text(200,284,'career in the arts',bold=True,halo=False)
A('3-09',1,F,'Three roads into a career in the arts','From finishing basic education three roads lead to a career in the arts. Workshop: agreement, learn by doing, freedom. School: senior secondary, college or university, certificate. Self-training: books and videos, practise daily, ask for correction.')
# 3-10 job
F=Figure();T=[('1 talk','what, for whom,\nsize, date'),('2 sketches','two ideas'),('3 agreement','price written,\nfirst part paid'),('4 work','make the sign'),('5 delivery','customer checks'),('6 payment','rest paid,\nreceipt')]
pos=[(66,40),(200,40),(334,40),(334,156),(200,156),(66,156)]
for (a,b_),(x,y) in zip(T,pos):F.rect(x-58,y-34,116,78,r=6,fill='lblue');F.text(x,y-18,a,bold=True,halo=False);F.text(x,y+15,b_,size=13,halo=False)
for i in range(5):
    (x,y),(p,q)=pos[i],pos[i+1]
    if y==q:s=1 if p>x else -1;F.arrow(x+s*58,y+4,p-s*58,q+4)
    else:F.arrow(x,y+44,p,q-34)
A('3-10',1,F,'The six stages of a job','Six boxes joined by arrows: talk, sketches, agreement with written price and first payment, work, delivery with a check by the customer, payment of the rest with a receipt.')
S.save()
