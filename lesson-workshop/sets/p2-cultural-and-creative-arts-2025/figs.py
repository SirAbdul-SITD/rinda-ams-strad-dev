"own drawings, Primary 2 CCA 2025"
import sys,math
sys.path[:0]=['/work/ln','/work/ln/tmp/p1-social-studies','/work/ln/tmp/j1-cultural-and-creative-arts']
from fig import *
from lib import who,T,pic,bubble
YE='#f7d21e';OR='#ef8f2f';GR='#3f9a49'
def bott(F,x,y,k=1,st=4):
    "bottle, foot at x,y, 130 high; st: drawing stage 1..4"
    with F.at(x,y,k):
        F.line(0,-140,0,8,w=1.2,dash='4 4') if st<4 else None
        if st==1:F.rect(-24,-88,48,88,sw=2)
        if st==2:F.path('M-24 0 L-24 -74 C-24 -96 -9 -94 -9 -106 L-9 -124 L9 -124 L9 -106 C9 -94 24 -96 24 -74 L24 0 Z',w=2)
        if st>=3:
            F.path('M-24 -6 L-24 -74 C-24 -96 -9 -94 -9 -106 L-9 -122 L9 -122 L9 -106 C9 -94 24 -96 24 -74 L24 -6 Q24 2 0 2 Q-24 2 -24 -6 Z',fill='white')
            if st==4:
                F.path('M9 -122 L9 -106 C9 -94 24 -96 24 -74 L24 -6 Q24 2 6 2 C12 -20 12 -60 10 -84 C8 -94 3 -98 3 -106 L3 -122 Z',fill='mgrey',stroke='none',w=0);F.path('M24 -74 L24 -6 Q24 1 15 1 C19 -20 19 -56 18 -84 Q24 -84 24 -74 Z',fill='grey',stroke='none',w=0)
                F.path('M-24 -6 L-24 -74 C-24 -96 -9 -94 -9 -106 L-9 -122 L9 -122 L9 -106 C9 -94 24 -96 24 -74 L24 -6 Q24 2 0 2 Q-24 2 -24 -6 Z')
            F.rect(-12,-134,24,12,fill='white' if st==3 else 'lgrey',sw=2);F.path('M-24 -58 Q0 -52 24 -58 M-24 -26 Q0 -20 24 -26',w=1.8)
def face(F,x,y,r=44):F.circle(x,y,r,fill='#c98f5e',w=2.4)
def draw(S,I):
    def add(i,F,t,a,n=1):S.add(I+i,n,F,t,a)
    # 1-04
    F=Figure()
    for i,t in enumerate(('standing','lying','leaning','curved')):
        x=4+i*99;F.rect(x,4,94,88,r=6,fill='white',sw=1.6);T(F,x+47,80,t);c=x+47
        if i==0:F.line(c,14,c,66,w=5)
        if i==1:F.line(c-32,42,c+32,42,w=5)
        if i==2:F.line(c-18,66,c+18,14,w=5)
        if i==3:F.path(f'M{c-30} 58 Q{c} -8 {c+30} 58',w=5)
    F.rect(4,104,391,170,r=6,fill='white',sw=1.6)
    F.line(10,252,389,252,w=4);F.line(60,132,60,250,w=5);F.rect(38,120,44,26,fill='lblue',sw=2);T(F,60,133,'BUS')
    F.line(330,120,330,250,w=5);F.line(300,122,360,122,w=3);F.line(110,222,200,222,w=5);F.line(120,222,120,250,w=4);F.line(190,222,190,250,w=4)
    who(F,248,250,.88,dress='lred',hat='bun',arms=((-16,-36),(20,-58)));F.line(265,214,265,138,w=3);F.path('M212 166 C216 116 314 116 318 166 Q300 156 283 166 Q265 156 247 166 Q230 156 212 166 Z',fill='mblue')
    for x,y in((100,120),(130,150),(160,118),(190,150),(150,186),(108,186),(210,190),(350,150),(378,180),(362,216),(30,170),(28,214),(92,216),(204,122),(300,200),(382,130),(312,232)):F.line(x+7,y,x-3,y+20,stroke='blue',w=2)
    add('1-04',F,'Four lines and a rainy day','Four boxes: a standing, a lying, a leaning and a curved line. Below a bus stop in the rain: poles stand, the road and the bench lie, the rain leans, the umbrella of a girl is curved.')
    # 1-05
    F=Figure()
    for i,t in enumerate(('big shape','neck and\nshoulders','cap, label,\nbottom','light and\nshade')):
        x=4+i*99;F.panel(x,6,94,176,i+1,t);bott(F,x+47,164,1,i+1)
    F.path('M348 166 L392 170 L392 176 L350 169 Z',fill='grey',stroke='none',w=0);F.arrow(308,60,324,76,stroke='red',w=2.4);T(F,322,44,'light',color='red')
    add('1-05',F,'A bottle in four steps','1: a tall rectangle round a middle line. 2: neck and round shoulders are added. 3: cap, label and curved bottom. 4: light comes from the left, the right side is shaded grey.')
    # 1-06
    F=Figure()
    for i,t in enumerate(('crayon','colour pencil','brush','sponge','chalk','leaf')):
        x=4+(i%3)*133;y=6+(i//3)*104;F.rect(x,y,126,96,r=6,fill='white',sw=1.6);T(F,x+63,y+83,t);c=x+63;m=y+38
        z=lambda n,h:[(c-46+q*92/n,m+(h if q%2 else -h)) for q in range(n+1)]
        if i==0:F.polyline(z(13,20),stroke='mred',w=7);[F.dot(c-44+(q*37)%90,m-18+(q*23)%36,1.6,fill='white') if 0 else F.circle(c-44+(q*37)%90,m-18+(q*23)%36,1.7,fill='white',w=0,stroke='none') for q in range(26)]
        if i==1:F.polyline(z(34,20),stroke='red',w=1.4)
        if i==2:F.path(f'M{c-46} {m-8} C{c-20} {m-26} {c+10} {m-14} {c+48} {m-20} L{c+44} {m+14} C{c+14} {m+22} {c-16} {m+8} {c-44} {m+18} Z',fill='mblue',stroke='none',w=0)
        if i==3:
            for q in range(70):
                a=q*2.4;r=math.sqrt(q/70);F.circle(c+46*r*math.cos(a),m+24*r*math.sin(a),2.6 if q%3 else 3.8,fill='blue',w=0,stroke='none')
        if i==4:F.polyline(z(9,16),stroke='grey',w=11);F.polyline([(a+3,b+2) for a,b in z(9,16)],stroke='white',w=2,dash='2 5')
        if i==5:F.path(f'M{c-34} {m+16} C{c-30} {m-26} {c+16} {m-26} {c+38} {m-12} C{c+26} {m+18} {c-8} {m+28} {c-34} {m+16} Z',fill='mgreen',stroke='none',w=0);F.line(c-40,m+20,c+36,m-11,stroke='green',w=2);[F.line(c-14+q*14,m+9-q*6,c-6+q*14,m-8-q*4,stroke='green',w=1.6) for q in range(3)]
    add('1-06',F,'Six marks on the test sheet','Crayon: thick and rough. Colour pencil: thin lines. Brush: a smooth patch. Sponge: many small dots. Chalk: a soft broad line. Leaf: a green rubbed mark.')
    # 1-08
    F=Figure();B='#2f6fb5'
    for i,(w,a,b) in enumerate((('tint','white','#a9c9e8'),('shade','black','#17385f'),('tone','grey','#6d88a3'))):
        y=30+i*62;F.circle(40,y,22,fill=B);T(F,79,y,'and');F.circle(112,y,16,fill={'white':'white','black':'ink','grey':'#9a9a96'}[a]);T(F,140,y,a,anchor='start');F.arrow(190,y,226,y,w=2.6);F.circle(256,y,22,fill=b);T(F,290,y,w,anchor='start',bold=True)
    T(F,8,212,'colour ladder: from light to dark',anchor='start',bold=True)
    for i,c in enumerate(('#dbe8f5','#9dc0e2',B,'#1c426f')):
        F.rect(8+i*96,226,90,38,fill=c,sw=2);T(F,53+i*96,278,str(i+1),bold=True)
    add('1-08',F,'Tint, shade and tone of blue','Blue and white give a light tint. Blue and black give a dark shade. Blue and grey give a quiet tone. Below a ladder of four boxes from light blue to dark blue.')
    # 2-02
    F=Figure()
    for i,t in enumerate(('fold','draw','cut','open')):F.panel(4+i*99,6,94,136,i+1,t)
    F.path('M16 36 L50 30 L50 120 L16 126 Z',fill='lgrey');F.path('M50 30 L84 36 L84 126 L50 120 Z',fill='white');F.line(50,30,50,120,w=2,dash='5 4');F.curvearrow([(24,28),(48,14),(76,28)],w=2,stroke='red')
    half='M{0} 50 C{1} 24 {2} 30 {3} 52 C{4} 66 {5} 74 {6} 78 C{5} 84 {4} 98 {7} 112 C{8} 118 {1} 108 {0} 100 Z'
    def wing(x,s,**k):
        v=lambda d:x+s*d;F.path(f'M{x} 50 C{v(10)} 24 {v(34)} 26 {v(36)} 46 C{v(37)} 62 {v(26)} 70 {v(16)} 74 C{v(28)} 78 {v(32)} 94 {v(24)} 106 C{v(14)} 116 {v(6)} 106 {x} 100 Z',**k)
    for q,x in((1,128),(2,227)):F.rect(x,28,56,96,fill='white');F.line(x,28,x,124,w=4,stroke='red');wing(x+2,1,w=2,dash='5 4',fill='none' if q==1 else 'lred')
    T(F,160,116,'fold') if 0 else None
    F.tool('scissors',270,112,34) if 0 else None
    with F.at(262,118,.5,-35):F.line(0,0,-10,-46,w=5);F.line(0,0,12,-46,w=5);F.circle(-9,14,11,fill='white',w=5);F.circle(11,14,11,fill='white',w=5)
    wing(349,1,fill='lred');wing(349,-1,fill='lred');F.ellipse(349,76,4,28,fill='ink');F.line(348,50,340,36,w=2);F.line(350,50,358,36,w=2)
    for s in(1,-1):F.circle(349+s*24,48,6,fill='mblue',w=1.6);F.circle(349+s*20,94,5,fill='mblue',w=1.6)
    T(F,8,182,'The red line is the fold. We never cut along it.',anchor='start')
    add('2-02',F,'Fold, draw, cut, open','1: a paper is folded in the middle. 2: half a butterfly is drawn at the fold. 3: scissors cut along the drawn line. 4: the open butterfly has two equal wings.')
    # 2-09
    F=Figure()
    for i,t in enumerate(('roll a ball','make a hole','let it dry')):F.panel(4+i*133,6,126,112,i+1,t)
    F.circle(67,64,21,fill='#c98f5e');F.path('M30 42 C44 28 90 28 104 42 L98 50 C84 40 50 40 36 50 Z',fill='white');F.path('M30 88 C44 102 90 102 104 88 L98 80 C84 90 50 90 36 80 Z',fill='white');F.curvearrow([(74,20),(100,24),(112,40)],w=2,stroke='red')
    F.line(142,64,258,64,w=7);F.line(142,64,258,64,w=3,stroke='lred');F.circle(200,64,24,fill='#c98f5e');F.ellipse(224,64,3.5,7,fill='ink',w=1)
    F.path('M282 84 C300 40 370 44 386 76 C362 108 306 108 282 84 Z',fill='mgreen');[F.circle(x,y,10,fill='#c98f5e') or F.dot(x+4,y-2,2.4) for x,y in((312,76),(336,64),(360,76),(336,90))]
    T(F,8,158,'our pattern:',anchor='start',bold=True);F.line(12,190,392,190,w=2.4);F.circle(14,190,5,fill='ink')
    for i in range(9):
        c=i%3==2;F.circle(44+i*36,190,16,fill='mblue' if c else '#e6c19c')
        if c:F.line(34+i*36,184,54+i*36,184,w=1.6);F.line(34+i*36,196,54+i*36,196,w=1.6)
    F.line(368,190,392,190,w=5,stroke='red');T(F,372,212,'stiff end')
    for i in range(3):F.path(f'M{30+i*108} 214 L{30+i*108} 222 L{130+i*108} 222 L{130+i*108} 214',w=1.8);T(F,80+i*108,238,str(i+1),bold=True)
    add('2-09',F,'From a lump of clay to a string of beads','1: a ball is rolled between two hands. 2: a stick makes a hole. 3: beads dry on a leaf. Below a string with nine beads in the pattern plain, plain, coloured, three times.')
    # 2-10
    F=Figure();T(F,8,14,'the running stitch, seen from the front',anchor='start',bold=True);F.rect(14,28,372,56,r=4,fill='#f3dcc0')
    X=[44+i*44 for i in range(8)]
    for i,x in enumerate(X):F.circle(x,56,4.5,fill='white',w=1.6);T(F,x,74,str(i+1))
    for i in range(0,8,2):F.line(X[i],56,X[i+1],56,w=5,stroke='red')
    for i in range(1,7,2):F.line(X[i]+6,56,X[i+1]-6,56,w=1.6,stroke='grey',dash='3 4')
    T(F,8,104,'the same, seen from the side',anchor='start',bold=True);F.rect(14,132,372,7,fill='#f3dcc0',sw=1.6)
    P=[(24,152)]
    for i,x in enumerate(X):P+=[(x,148 if i%2==0 else 122),(x,122 if i%2==0 else 148)]
    F.polyline(P+[(376,150)],stroke='red',w=3.6);F.circle(24,152,5,fill='red');T(F,60,166,'knot');F.line(28,154,44,163,w=1.4)
    T(F,X[2]+22,113,'up',) if 0 else None
    F.arrow(X[2]-9,146,X[2]-9,124,w=2);F.arrow(X[3]+9,124,X[3]+9,146,w=2);T(F,X[2]-9,164,'up');T(F,X[3]+9,164,'down')
    F.rect(110,184,180,112,r=5,fill='#f3dcc0')
    E=[(150+70*0+  (52*math.cos(math.radians(a)))+36,240-30*math.sin(math.radians(a))) for a in range(0,360,20)]
    for q in range(0,18,2):F.line(*E[q],*E[q+1],w=5,stroke='red')
    T1=[(238,240),(268,214),(268,240),(268,266)]
    F.line(240,232,266,214,w=5,stroke='red');F.line(240,248,266,266,w=5,stroke='red');F.line(266,226,266,254,w=5,stroke='red')
    for p in E+[(240,232),(266,214),(240,248),(266,266),(266,226),(266,254)]:F.circle(*p,3.2,fill='white',w=1.4)
    F.circle(156,232,4,fill='ink');T(F,200,308,'a fish on a card',bold=True)
    add('2-10',F,'Up and down: the running stitch','From the front the thread shows line, gap, line, gap through eight holes. From the side it goes up and down through the card and begins with a knot. Below a fish stitched on a card.')
    # 2-11
    F=Figure()
    for i,t in enumerate(('for a feast','a cat','a grandfather')):
        F.panel(4+i*133,6,126,126,i+1,t);x=67+i*133;y=74;face(F,x,y)
        for s in(-1,1):F.ellipse(x+s*16,y-8,6,4.4,fill='white',w=1.6);F.dot(x+s*16,y-8,2.4)
        if i!=1:F.path(f'M{x-3} {y+2} Q{x} {y+8} {x+3} {y+2}',w=1.8)
        F.path(f'M{x-13} {y+20} Q{x} {y+31} {x+13} {y+20}',fill='mred' if i==0 else 'none',w=2)
        if i==0:
            for s in(-1,1):
                for q in range(4):F.circle(x+s*(6+q*7.5),y-24+q*q*.9,2.3,fill='white',w=.8)
                F.line(x+s*24,y+8,x+s*34,y+4,stroke='white',w=3);F.line(x+s*24,y+14,x+s*33,y+11,stroke='white',w=3)
        if i==1:
            F.polygon([(x-8,y+2),(x+8,y+2),(x,y+11)],fill='ink');F.line(x,y+11,x,y+23,w=1.8)
            for s in(-1,1):
                for q in(-5,1,7):F.line(x+s*13,y+12+q*.5,x+s*39,y+10+q*1.6,stroke='white',w=2.6)
        if i==2:
            for q in(0,7,14):F.path(f'M{x-18+q*.2} {y-21-q} Q{x} {y-26-q} {x+18-q*.2} {y-21-q}',w=1.8)
            for s in(-1,1):F.path(f'M{x+s*7} {y-16} Q{x+s*17} {y-23} {x+s*26} {y-15}',stroke='white',w=5);F.path(f'M{x+s*9} {y+8} Q{x+s*18} {y+13} {x+s*17} {y+24}',w=1.8)
    add('2-11',F,'Three faces with make up','1: a feast face with white dots over the eyes and lines on the cheeks. 2: a cat face with a dark nose and whiskers. 3: a grandfather with white eyebrows and lines on the forehead.')
    # 3-04
    F=Figure()
    for i,l in enumerate('ABCDEFGA'):
        x=10+i*46;h=26+i*21;F.rect(x,210-h,46,h,fill='mblue' if l=='A' else ('lblue' if i%2 else 'white'),sw=2);T(F,x+23,210-h+13,l,bold=True)
    who(F,33,184,.62,shirt='lred',hat='hair',mouth='open');who(F,355,37+0,.36,shirt='lred') if 0 else None
    F.arrow(120,110,250,48,w=2.6,stroke='red');T(F,150,66,'up: higher',color='red',bold=True)
    T(F,33,226,'low A');T(F,350,226,'high A')
    add('3-04',F,'The stairs of the musical alphabet','A staircase with eight steps: A, B, C, D, E, F, G and again A. The two steps with A have the same colour. A child stands on the lowest step and sings.')
    # 3-08
    F=Figure()
    for i,t in enumerate(('Bisi buys bread.','She counts twice.','She gives back\n100 naira.')):F.panel(4+i*133,6,126,130,i+1,t)
    def shop(x,m='smile'):F.rect(x-24,92,48,40,fill='lgreen',sw=2);who(F,x,106,.8,shirt='lblue',hat='cap',mouth=m,arms=((-20,-22),(18,-22)));F.rect(x-24,92,48,40,fill='lgreen',sw=2)
    def loaf(x,y):F.rect(x-13,y-6,26,13,r=5,fill='#e2b27a',sw=1.8)
    def money(x,y):F.rect(x-10,y-6,20,11,fill='white',sw=1.6);F.circle(x,y-.5,2.4,w=1.2)
    shop(96);loaf(92,85);who(F,40,132,.8,dress='lred',hat='bun',arms=((-14,-36),(24,-50)));money(64,88)
    who(F,196,132,.88,dress='lred',hat='bun',mouth='',arms=((-18,-40),(26,-52)));loaf(176,102);[money(228,84-q*15) for q in range(3)];T(F,176,34,'1, 2, 3 ...') if 0 else T(F,213,24,'100, 200, 300!')
    shop(362);who(F,304,132,.8,dress='lred',hat='bun',arms=((-14,-36),(24,-50)));money(330,88)
    add('3-08',F,'Bisi and the change','1: Bisi buys bread from Baba Sule. 2: on the way home she counts three notes of 100 naira. 3: she goes back and gives him 100 naira.')
