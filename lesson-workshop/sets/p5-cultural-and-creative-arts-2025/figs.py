"own drawings, Primary 5 CCA 2025"
import sys,math
sys.path[:0]=['/work/ln','/work/ln/tmp/p1-social-studies','/work/ln/tmp/j1-cultural-and-creative-arts','/work/ln/tmp/p4-cultural-and-creative-arts','/work/ln/tmp/p5-cultural-and-creative-arts']
from fig import *
from lib import who,T,pic,bubble
import kit4 as K
import kit5 as K5
import ccapics as C
CL='#c98f5e';CR='#f3dcc0';YE='#f7d21e';OR='#ef8f2f'
def bird(F,x,y,k=1,fill='mblue'):
    with F.at(x,y,k):F.path('M-24 0 C-20 -18 6 -18 14 -6 L34 -10 L22 6 C10 20 -20 18 -24 0 Z',fill=fill);F.circle(-20,-10,10,fill=fill);F.polygon([(-29,-12),(-40,-7),(-28,-5)],fill=OR,w=1.6);F.dot(-22,-12,2);F.path('M-6 -4 Q8 -4 12 6 Q-2 10 -6 -4 Z',fill='white',w=1.6);F.line(-4,15,-4,26,w=2);F.line(4,14,4,26,w=2)
def cage(F,x,y,k=1):
    with F.at(x,y,k):
        F.path('M-34 34 L-34 -10 C-34 -46 34 -46 34 -10 L34 34 Z',w=2.6);F.circle(0,-42,5,w=2.2);F.line(-40,34,40,34,w=4)
        for q in(-20,-7,7,20):F.line(q,34,q*.8,-34+abs(q)*.3,w=1.7)
def spool(F,x,y,k=1):pass
def draw(S,I):
    def add(i,F,t,a,n=1):S.add(I+i,n,F,t,a)
    # 1-01
    F=Figure();L=('drawing','painting','printing','sculpture','pottery','weaving','graphic design','photography')
    for i,t in enumerate(L):
        x=2+(i%4)*100;y=4+(i//4)*122;F.rect(x,y,96,114,r=6,fill='white',sw=1.6);T(F,x+48,y+101,t,size=13.5);c=x+48;m=y+46
        if i==0:F.rect(c-32,m-32,60,70,fill='white',sw=1.8);K.leaf(F,c-18,m+24,60,50,fill='white')
        if i==1:F.rect(c-36,m-30,72,60,fill='lblue',sw=3);F.circle(c+18,m-14,8,fill=YE,w=1.6);F.path(f'M{c-35} {m+29} L{c-35} {m+8} Q{c-16} {m-8} {c+4} {m+8} Q{c+20} {m-2} {c+35} {m+10} L{c+35} {m+29} Z',fill='mgreen',w=1.8)
        if i==2:
            for a in range(3):
                for b in range(2):K.leaf(F,c-34+a*24,m+(-4 if b==0 else 32),26,50,fill='mred' if (a+b)%2 else 'mblue',veins=3,w=1.4)
        if i==3:F.rect(c-22,m+22,44,16,fill='mgrey',sw=2);F.path(f'M{c-12} {m+22} L{c-10} {m+4} C{c-22} {m-34} {c+22} {m-34} {c+10} {m+4} L{c+12} {m+22} Z',fill=CL);F.dot(c-5,m-9,1.8);F.dot(c+5,m-9,1.8);F.path(f'M{c-5} {m} Q{c} {m+4} {c+5} {m}',w=1.6)
        if i==4:C.pot(F,c,m+4,.85)
        if i==5:
            for a in range(6):
                for b in range(6):F.rect(c-33+a*11,m-32+b*11,11,11,fill='mred' if (a+b)%2 else 'lblue',sw=1.2)
        if i==6:F.rect(c-29,m-36,58,76,fill='lgreen',sw=2);T(F,c,m-24,'SALE',bold=True);F.icon('shoe',c,m+4,40);F.line(c-18,m+30,c+18,m+30,w=3)
        if i==7:F.rect(c-34,m-16,68,46,r=6,fill='grey');F.rect(c-14,m-26,28,12,fill='grey',sw=2);F.circle(c,m+7,17,fill='white',w=3);F.circle(c,m+7,9,fill='mblue')
    add('1-01',F,'Eight forms of visual art','Eight small pictures: drawing (a leaf), painting (a landscape), printing (leaf prints), sculpture (a head on a block), pottery (a pot), weaving (a checked cloth), graphic design (a poster), photography (a camera).')
    # 1-02
    F=Figure();cx,cy=200,140
    P=[('picture',70,60),('clay',330,60),('poem',62,214),('sound',200,250),('dance',338,214)]
    for t,x,y in P:
        d=dist((cx,cy),(x,y));F.arrow(cx+(x-cx)*.36,cy+(y-cy)*.36,cx+(x-cx)*.56 if t!='sound' else x,cy+(y-cy)*.56 if t!='sound' else y-52,w=2.2)
    F.ellipse(cx,cy,56,32,fill='mblue');T(F,cx,cy-8,'idea:',bold=True);T(F,cx,cy+9,'the storm',bold=True)
    F.rect(20,14,96,68,fill='white',sw=2.4);F.path('M30 40 C28 24 48 22 54 30 C62 20 84 24 82 38 Z',fill='mgrey');F.polyline([(62,42),(54,56),(64,56),(56,74)],stroke='red',w=2.6);[F.line(a,46,a-6,60,stroke='blue',w=1.8) for a in(38,46,76,86,96)];T(F,68,96,'picture',bold=True)
    F.path('M318 84 C322 62 316 50 326 34 C332 20 356 20 372 26 C360 32 372 40 382 42 C364 48 346 48 336 52 C332 62 334 74 340 84 Z',fill=CL);F.line(304,85,352,85,w=4);T(F,336,100,'clay',bold=True)
    F.rect(14,168,100,68,fill='white',sw=2);[F.line(24,182+q*13,(100,88,102,80)[q],182+q*13,w=2.4) for q in range(4)];T(F,64,250,'poem',bold=True)
    C.drum(F,186,226,.55);C.note(F,222,240,4,8);C.note(F,240,234,4,8);T(F,204,266,'sound',bold=True)
    who(F,338,240,.8,dress='lgreen',hat='bun',lean=9,arms=((22,-84),(34,-66)),legs=((-14,0),(8,0)),mouth='');T(F,338,254,'dance',bold=True)
    add('1-02',F,'One idea, five forms','In the middle the idea of the storm. Arrows lead to five forms: a picture with clouds and lightning, a bent tree of clay, a poem of four lines, sound with a drum, a dancer who bends in the wind.')
    # 1-03 balance
    F=Figure()
    for i,(a,t) in enumerate((('A','symmetry'),('B','asymmetry'),('C','radial balance'))):
        x=4+i*133;c=x+63;F.rect(x,4,126,126,fill='white',sw=1.8);T(F,x+12,18,a,bold=True);T(F,c,146,t,bold=True)
        if i==0:
            F.line(c,12,c,122,dash='5 4',w=1.4)
            for s in(-1,1):F.circle(c+s*36,52,15,fill='mblue');F.rect(c+s*36-10,84,20,20,fill='mred');F.polygon([(c+s*10,40),(c+s*10+7,54),(c+s*10-7,54)],fill='mgreen')
        if i==1:F.circle(c-14,72,28,fill='mblue');F.circle(c+44,40,8,fill='mred');F.circle(c+50,70,8,fill='mred');F.circle(c+42,102,8,fill='mred')
        if i==2:
            for q in range(8):
                with F.at(c,68,1,q*45):F.path('M0 -14 C10 -26 8 -42 0 -50 C-8 -42 -10 -26 0 -14 Z',fill='mblue' if q%2 else 'mred')
            F.circle(c,68,11,fill=YE)
    for i in range(3):
        c=67+i*133
        if i<2:
            F.line(c-54,192,c+54,192,w=4);F.polygon([(c,194),(c-10,212),(c+10,212)],fill='grey')
            if i==0:F.circle(c-40,180,10,fill='mblue');F.circle(c+40,180,10,fill='mblue')
            else:F.circle(c-20,176,14,fill='mblue');[F.circle(c+30+q*9,185,5,fill='mred',w=1.6) for q in range(3)]
        else:F.circle(c,190,20,fill='white',w=4);[F.line(*pol(c,190,3,a),*pol(c,190,20,a),w=1.8) for a in range(0,360,45)];F.dot(c,190,4)
    add('1-03',F,'Three kinds of balance','A: both halves are the same, like scales with equal weights. B: one large circle near the middle and three small ones far away weigh the same. C: petals go out from the middle like the spokes of a wheel.')
    # 1-04 posters
    F=Figure()
    for x,t in((8,'weak'),(208,'strong')):F.rect(x,6,184,190,fill='white',sw=2.4);T(F,x+92,212,t,bold=True)
    F.rect(16,14,60,56,fill='lgrey',stroke='grey',sw=1.2) if 0 else None
    T(F,56,24,'Plant a tree',color='grey');F.line(26,60,26,74,w=2,stroke='grey');F.circle(26,54,8,fill='lgrey',stroke='grey',w=1.4);F.rect(44,56,18,14,fill='lgrey',stroke='grey',sw=1.4);F.circle(78,62,6,fill='lgrey',stroke='grey',w=1.4)
    F.path('M210 172 Q250 158 300 164 Q350 168 390 158 L390 194 L210 194 Z',fill='mgreen',w=1.8)
    F.path('M318 168 C324 140 320 120 316 104 L340 104 C336 122 336 142 344 168 Z',fill=CL);F.curve([(328,18),(294,28),(276,54),(284,88),(310,108),(344,108),(370,90),(378,58),(362,30)],closed=True,fill='green')
    F.rect(210,146,90,40,fill='ink',sw=1);F.text(255,158,'Plant',color='white',bold=True,halo=False);F.text(255,175,'a tree!',color='white',bold=True,halo=False)
    for x,y,k in((228,122,6),(242,96,9),(262,66,12)):F.path(f'M{x-k} {y-k*.6} Q{x-k*.3} {y-k} {x} {y} Q{x+k*.3} {y-k} {x+k} {y-k*.6}',w=2.6,stroke='red')
    add('1-04',F,'A weak poster and its cure','Left: tiny grey words, a tiny tree, a house and a ball stand in one corner. Right: a large green tree, the words on a dark band and three birds that lead the eye from the words to the crown.')
    # 1-07 still life
    F=Figure()
    def group(cool):
        fo=OR if cool else 'white';F.path('M10 176 Q60 160 100 168 Q150 178 190 164 L190 210 L10 210 Z',fill='lblue' if cool else 'white',w=1.8)
        if cool:F.path('M104 186 C130 178 168 180 184 188 C168 198 128 198 104 194 Z',fill='#8fa3c4',stroke='none',w=0)
        F.path('M52 188 C38 160 44 118 62 104 L98 104 C116 118 122 160 108 188 Q80 196 52 188 Z',fill='#e7a04c' if cool else 'white');F.ellipse(80,104,18,5,fill='lred' if cool else 'white');F.circle(80,96,5,fill='white',w=1.8);F.path('M58 108 C40 70 120 70 102 108',w=4)
        F.path('M112 134 L136 116 L142 122 L117 154 Z',fill='#e7a04c' if cool else 'white')
        if cool:F.path('M98 105 C116 118 122 160 108 188 Q100 191 92 192 C106 170 104 130 90 105 Z',fill='#7d6a8e',stroke='none',w=0);F.path('M52 188 C38 160 44 118 62 104 L98 104 C116 118 122 160 108 188 Q80 196 52 188 Z')
        F.path('M22 162 L60 162 L55 194 L28 194 Z',fill=YE if cool else 'white') ;F.ellipse(41,162,19,5,fill='white')
        for x,y in((122,184),(148,192)):
            F.circle(x,y,14,fill=fo)
            if cool:F.path(f'M{x+9.9} {y-9.9} C{x+18} {y+4} {x+8} {y+15} {x-5} {y+13} C{x+4} {y+8} {x+8} {y} {x+9.9} {y-9.9} Z',fill='#a5564a',stroke='none',w=0);F.circle(x,y,14)
    F.rect(4,6,192,212,fill='white',sw=1.6);group(False);F.path('M4 6 L196 6 L196 218 L4 218 Z M14 66 L14 212 L178 212 L178 66 Z',fill='lgrey') if 0 else F.rect(14,64,164,149,stroke='red',sw=5)
    F.polyline([(18,206),(80,72),(172,206)],stroke='red',w=1.8,dash='6 4');T(F,100,232,'1. choose and arrange',bold=True);T(F,96,40,'viewfinder',color='red')
    with F.at(202,0):F.rect(2,6,192,212,fill='white',sw=1.6);group(True);F.arrow(16,60,42,92,stroke='red',w=3);T(F,40,44,'light');T(F,150,150,'warm',anchor='middle') if 0 else None;T(F,98,232,'2. warm light, cool shadow',bold=True);T(F,156,88,'cool\nshadow')
    F.line(202+146,106,202+112,136,w=1.5)
    add('1-07',F,'A still life through the viewfinder','1: a kettle, a cup and two oranges on a cloth form a triangle inside a red frame. 2: the light comes from the left; the light sides are yellow and orange, the dark sides and the cast shadow bluish.')
    # 2-03 beads
    F=Figure()
    for i,t in enumerate(('string of\ncoral beads','cap covered\nwith beads','glass bangle\nand beads')):
        x=4+i*133;F.rect(x,4,126,130,r=6,fill='white',sw=1.6);T(F,x+63,106,t);c=x+63
        if i==0:
            for q in range(17):a=math.radians(-20-q*(140/16)) ;F.circle(c+44*math.cos(a),20-52*math.sin(a)*1.05,5.4,fill='red',w=1.3)
        if i==1:
            F.path(f'M{c-34} 84 C{c-34} 40 {c-18} 18 {c} 14 C{c+18} 18 {c+34} 40 {c+34} 84 Q{c} 92 {c-34} 84 Z',fill='lblue')
            for r_,(y,w) in enumerate(((78,30),(66,30),(54,27),(42,22),(30,14))):
                n=max(2,int(w/5));[F.circle(c-w+q*2*w/n,y+3*(1-((q-n/2)/(n/2))**2),4.2,fill=('mred','white',YE)[(q+r_)%3],w=1.1) for q in range(n+1)]
        if i==2:F.circle(c-24,50,26,fill='mgreen');F.circle(c-24,50,17,fill='white');[F.circle(c+24+(q%2)*18,26+(q//2)*22,8,fill=('mblue',YE,'mred')[(q)%3]) or F.dot(c+24+(q%2)*18,26+(q//2)*22,2.2) for q in range(6)]
    T(F,8,154,'our bracelet: 16 beads, unit A A B C',anchor='start',bold=True);F.line(4,186,396,186,w=2);F.circle(8,186,4.5,fill='ink')
    for i in range(16):
        u='AABC'[i%4];F.rect(18+i*22.6,175,20.6,22,r=5,fill={'A':'mblue','B':YE,'C':'white'}[u],sw=1.8);F.text(28.3+i*22.6,186,u,halo=False,size=13.5,bold=True)
    for i in range(4):x=18+i*90.4;F.path(f'M{x} 203 L{x} 211 L{x+87} 211 L{x+87} 203',w=1.7);T(F,x+43,225,'unit '+str(i+1))
    add('2-03',F,'Beads that speak and a bracelet with a plan','Above: a string of red coral beads, a cap covered with beads, a glass bangle with glass beads. Below: sixteen beads in four units of A, A, B, C.')
    # 2-04 chart
    F=Figure();u=20;x0=26;y0=40;D=(1,3,5,7,5,3,1);T(F,x0+4.5*u,14,'chart: 7 rows, 9 boxes',bold=True)
    for r_ in range(7):
        T(F,x0-13,y0+r_*u+10,str(r_+1),bold=True)
        for c in range(9):F.rect(x0+c*u,y0+r_*u,u,u,fill='blue' if abs(c-4)<=D[r_]//2 else 'white',sw=1.2)
        T(F,x0+9*u+8,y0+r_*u+10,f'{(9-D[r_])//2}, {D[r_]}, {(9-D[r_])//2}',anchor='start')
    X=262;Y=34;F.rect(X,Y,134,152,fill=CR)
    for r_ in range(7):
        y=Y+20+r_*18.6;F.line(X,y,X+134,y,w=1.4)
        if r_<4:
            for c in range(9):F.rect(X+12+c*12.2,y-5,11.4,10,r=3,fill='blue' if abs(c-4)<=D[r_]//2 else 'white',sw=1.2)
    T(F,X+67,14,'carton frame',bold=True);T(F,X+67,204,'four rows are ready');T(F,x0+4.5*u,204,'dark 25, light 38')
    add('2-04',F,'From the chart to the threads','Left: a chart with seven rows of nine boxes. The dark boxes 1, 3, 5, 7, 5, 3, 1 form a diamond. Right: a carton frame with seven threads. Four rows are strung with beads.')
    # 2-05-1
    F=Figure();F.rect(4,4,192,196,r=6,fill='white',sw=1.6);F.rect(204,4,192,196,r=6,fill='white',sw=1.6)
    def hen(F,x,y,k,**q):
        with F.at(x,y,k):F.path('M-46 -10 C-52 -34 -34 -44 -22 -38 C-10 -32 -14 -14 4 -14 C22 -14 28 -28 46 -36 C48 -6 34 28 0 30 C-30 30 -40 10 -46 -10 Z',**q)
    F.ellipse(100,160,66,16,fill='mgrey');F.path('M34 160 L34 172 C40 192 160 192 166 172 L166 160',fill='mgrey');F.ellipse(100,160,66,16,fill='mgrey');hen(F,100,112,1.1,fill=CL);F.dot(66,82,3);F.line(92,144,92,160,w=5);F.line(110,144,110,160,w=5);F.curvearrow([(22,130),(18,160),(60,192),(140,192),(182,160),(178,130)],stroke='red',w=2.4,both=True)
    F.path('M236 44 L346 44 L346 154 L236 154 Z',fill=CR);F.path('M346 44 L360 34 L360 142 L346 154 Z',fill=CL);F.path('M236 44 L250 34 L360 34 L346 44 Z',fill='lred');hen(F,295,102,.9,fill='grey',stroke='none',w=0);hen(F,291,98,.9,fill=CL);F.dot(264,74,2.6);F.arrow(214,176,262,162,stroke='red',w=2.4) if 0 else None
    T(F,100,216,'in the round',bold=True);T(F,300,216,'relief',bold=True);T(F,300,178,'seen from the front')
    add('2-05',F,'Two kinds of sculpture','Left: a bird stands free on a round base; an arrow shows that we can go round it. Right: the same bird rises from a flat tile and throws a small shadow on it.')
    F=Figure()
    for i,(t,q) in enumerate((('modelling','build up'),('carving','take away'),('casting','pour into a mould'),('construction','join parts'))):
        x=4+(i%2)*200;y=4+(i//2)*146;F.rect(x,y,192,138,r=6,fill='white',sw=1.6);T(F,x+96,y+108,t,bold=True);T(F,x+96,y+125,q);c=x+96;m=y+52
        if i==0:F.path(f'M{c-34} {m+38} C{c-46} {m+4} {c-20} {m-20} {c-4} {m-18} C{c+22} {m-18} {c+36} {m+10} {c+28} {m+38} Z',fill=CL);F.circle(c+50,m-20,10,fill=CL);F.arrow(c+40,m-14,c+20,m-2,stroke='red',w=2.6);F.circle(c-52,m-14,8,fill=CL);F.arrow(c-44,m-10,c-28,m,stroke='red',w=2.6)
        if i==1:
            F.path(f'M{c-34} {m-34} L{c+4} {m-34} L{c+4} {m-10} L{c+30} {m-10} L{c+30} {m+38} L{c-34} {m+38} Z',fill='mgrey');F.line(c+8,m-14,c+40,m-40,w=6);F.line(c+8,m-14,c+20,m-24,w=9,stroke='grey')
            for a,b in((c+46,m+8),(c+56,m+22),(c+44,m+34)):F.polygon([(a-6,b+3),(a,b-6),(a+7,b+2)],fill='mgrey',w=1.5)
        if i==2:
            F.path(f'M{c-52} {m-6} L{c-26} {m-6} C{c-24} {m+34} {c+24} {m+34} {c+26} {m-6} L{c+52} {m-6} L{c+52} {m+40} L{c-52} {m+40} Z',fill='mgrey');F.path(f'M{c-25} {m+4} C{c-20} {m+31} {c+20} {m+31} {c+25} {m+4} Z',fill=OR,w=1.6)
            F.path(f'M{c+16} {m-40} L{c+50} {m-46} L{c+56} {m-24} L{c+26} {m-20} Z',fill='grey');F.curve([(c+18,m-36),(c+6,m-26),(c+2,m+4)],stroke=OR,w=6)
        if i==3:F.rect(c-18,m-16,36,34,fill='lblue',sw=2);F.rect(c-13,m-40,26,20,fill='mred',sw=2);F.dot(c-5,m-31,2.2);F.dot(c+5,m-31,2.2);F.line(c-18,m-8,c-40,m+6,w=4);F.line(c+18,m-8,c+40,m-22,w=4);F.rect(c-16,m+22,10,18,fill='mgrey',sw=2);F.rect(c+6,m+22,10,18,fill='mgrey',sw=2)
    add('2-05',F,'Four ways to make a sculpture','Modelling: balls of clay are added to a lump. Carving: a chisel takes pieces from a block. Casting: liquid is poured into a mould. Construction: tins and sticks are joined to a robot.',2)
    # 2-06 slots
    F=Figure();u=11;x=20;y=60   # body trunk 16x8
    F.path(f'M{x} {y} L{x-4} {y-40} L{x+8} {y-30} L{x+22} {y-42} L{x+34} {y-20} L{x+44} {y} L{x+16*u-6} {y} L{x+16*u} {y-22} L{x+16*u} {y+8*u} L{x+13*u+2} {y+8*u} L{x+13*u+2} {y+4*u} L{x+13*u-3} {y+4*u} L{x+13*u-3} {y+8*u} L{x+3*u+3} {y+8*u} L{x+3*u+3} {y+4*u} L{x+3*u-2} {y+4*u} L{x+3*u-2} {y+8*u} L{x} {y+8*u} Z',fill='mred');F.dot(x+10,y-18,2.6)
    T(F,x+8*u,y+2*u,'body',bold=True);F.dim(x,y+8*u+18,x+16*u,y+8*u+18,'16 cm') if 0 else (F.arrow(x,y+8*u+16,x+16*u,y+8*u+16,both=True,w=1.4),T(F,x+8*u,y+8*u+30,'16 cm'))
    F.arrow(x+16*u+10,y,x+16*u+10,y+8*u,both=True,w=1.4);T(F,x+16*u+16,y+4*u,'8 cm',anchor='start');T(F,x+5.6*u,y+6*u,'4 cm');T(F,x+10.6*u,y+6*u,'4 cm')
    T(F,x+1.4*u,y+8*u+10,'3',size=13) if 0 else None
    X=296;Y=30;F.path(f'M{X} {Y} L{X+4*u-2.5} {Y} L{X+4*u-2.5} {Y+4*u} L{X+4*u+2.5} {Y+4*u} L{X+4*u+2.5} {Y} L{X+8*u} {Y} L{X+8*u} {Y+12*u} L{X+6*u} {Y+12*u} C{X+6*u} {Y+7*u} {X+2*u} {Y+7*u} {X+2*u} {Y+12*u} L{X} {Y+12*u} Z',fill='mblue')
    T(F,X+4*u,Y+5.6*u,'legs',bold=True);T(F,X+4*u,Y+12*u+14,'8 cm wide');T(F,X+4*u,Y-14,'2 pieces',bold=True);T(F,X-8,Y+9.5*u,'12\ncm',anchor='end') ;T(F,X+6*u+2,Y+2*u,'4 cm')
    with F.at(20,214):
        F.line(0,132,360,132,w=2.4);v=10;bx=40;by=132-12*v
        for q in(3,13):
            sx=bx+q*v;F.path(f'M{sx} {by+0*v} L{sx+16} {by-10} L{sx+16} {132-10} L{sx+8} {132-6} L{sx+8} {by+7.5*v} L{sx} {by+8*v} Z',fill='mblue',w=1.8)
        F.path(f'M{bx} {by} L{bx-4} {by-36} L{bx+7} {by-27} L{bx+20} {by-38} L{bx+31} {by-18} L{bx+40} {by} L{bx+16*v-6} {by} L{bx+16*v} {by-20} L{bx+16*v} {by+8*v} L{bx} {by+8*v} Z',fill='mred');F.dot(bx+9,by-16,2.4)
        for q in(3,13):
            sx=bx+q*v;F.path(f'M{sx} {by} L{sx-16} {by+10} L{sx-16} 132 L{sx-8} 128 L{sx-8} {by+8.5*v} L{sx} {by+8*v} Z',fill='mblue',w=1.8);F.line(sx,by,sx,by+8*v,w=2.4)
        F.arrow(bx+18.5*v,by+8*v,bx+18.5*v,132,both=True,w=1.6);T(F,bx+18.5*v+10,by+10*v,'4 cm above the ground',anchor='start');T(F,bx+20*v,by+3*v,'it stands!',anchor='start',bold=True)
    add('2-06',F,'A goat of carton with slots','Above: the body, 16 cm long and 8 cm high, with two slots of 4 cm from below; a leg piece, 8 cm wide and 12 cm high, with a slot of 4 cm from above. Below: the joined goat stands, its belly is 4 cm above the ground.')
    # 2-07 road
    F=Figure()
    R=(('writing and\ndrawing',('charcoal','pencil','press','computer')),('cloth',('needle','loom','sewing machine','factory')),('pictures of\npeople',('painting','camera','phone')),('music',('voice','drum','radio','studio')))
    T(F,150,12,'by hand',bold=True);T(F,330,12,'by machine',bold=True);F.arrow(186,12,284,12,w=2.4)
    for i,(h,L) in enumerate(R):
        y=28+i*66;F.rect(2,y,394,60,r=6,fill='lblue' if i%2 else 'white',sw=1.4);T(F,46,y+30,h,bold=True,size=13.5)
        n=len(L)
        for j,t in enumerate(L):
            c=122+j*78 if n==4 else 130+j*104;m=y+22;T(F,c,y+50,t,size=13)
            if t=='charcoal':F.path(f'M{c-20} {m+6} L{c-16} {m-6} L{c+18} {m-10} L{c+20} {m} Z',fill='ink',w=1)
            if t=='pencil':F.rect(c-22,m-5,32,9,fill='mgreen',sw=1.6);F.polygon([(c+10,m-5),(c+22,m-.5),(c+10,m+4)],fill='white',w=1.6)
            if t=='press':F.rect(c-18,m+4,36,8,fill='mgrey',sw=1.6);F.rect(c-13,m-10,26,8,fill='mred',sw=1.6);F.line(c,m-18,c,m-10,w=4);F.line(c-9,m-18,c+9,m-18,w=3)
            if t=='computer':F.rect(c-17,m-17,34,23,fill='white',sw=2.4);F.line(c-22,m+11,c+22,m+11,w=4);F.circle(c,m-6,5,fill='mred',w=1.4)
            if t=='needle':F.line(c-20,m+8,c+18,m-10,w=2.6);F.curve([(c+16,m-9),(c+24,m-2),(c+12,m+6),(c+20,m+12)],stroke='red',w=2)
            if t=='loom':F.rect(c-17,m-16,34,28,fill='white',sw=2.6);[F.line(c-12+q*6,m-16,c-12+q*6,m+12,w=1.2) for q in range(5)];[F.line(c-16,m+8-q*4,c+16,m+8-q*4,stroke='red',w=2) for q in range(3)]
            if t=='sewing machine':F.path(f'M{c-22} {m+12} L{c+22} {m+12} L{c+22} {m-14} L{c-18} {m-14} L{c-18} {m} L{c-10} {m} L{c-10} {m-4} L{c+10} {m-4} L{c+10} {m+6} L{c-22} {m+6} Z',fill='mblue',w=1.8);F.line(c-14,m,c-14,m+6,w=1.8)
            if t=='factory':F.path(f'M{c-20} {m+12} L{c-20} {m-6} L{c-6} {m-14} L{c-6} {m-6} L{c+8} {m-14} L{c+8} {m+12} Z',fill='mred',w=1.8);F.rect(c+11,m-18,8,30,fill='mgrey',sw=1.8)
            if t=='painting':F.rect(c-15,m-18,30,32,fill=CR,sw=2.6);F.circle(c,m-6,7,fill=CL,w=1.6);F.path(f'M{c-11} {m+13} Q{c} {m-2} {c+11} {m+13} Z',fill='mblue',w=1.4)
            if t=='camera':F.rect(c-20,m-9,40,22,r=3,fill='grey',sw=2);F.rect(c-7,m-15,14,7,fill='grey',sw=1.6);F.circle(c,m+2,8,fill='white',w=2)
            if t=='phone':F.rect(c-10,m-18,20,32,r=3,fill='white',sw=2.4);F.circle(c,m-6,5,fill=CL,w=1.4);F.line(c-3,m+10,c+3,m+10,w=2)
            if t=='voice':F.circle(c-4,m-2,13,fill='white');F.dot(c-8,m-6,1.6);F.dot(c,m-6,1.6);F.ellipse(c-4,m+4,3.5,4,fill='mred',w=1.4);[F.arc(c+4,m+2,r_,-35,35,w=1.6) for r_ in(12,18)]
            if t=='drum':C.drum(F,c,m-1,.36)
            if t=='radio':F.rect(c-20,m-10,40,22,r=3,fill='mred',sw=2);F.circle(c-9,m+1,6,fill='white',w=1.6);F.line(c+2,m-4,c+15,m-4,w=2);F.line(c+12,m-10,c+20,m-19,w=1.8)
            if t=='studio':F.ellipse(c,m-9,7,9,fill='mgrey');F.line(c,m,c,m+13,w=2.6);F.line(c-9,m+13,c+9,m+13,w=3);F.path(f'M{c-11} {m-8} Q{c-11} {m+4} {c} {m+4} Q{c+11} {m+4} {c+11} {m-8}',w=1.8)
    add('2-07',F,'The road from hand to machine','Four rows. Writing and drawing: charcoal, pencil, printing press, computer. Cloth: needle, loom, sewing machine, factory. Pictures of people: painting, camera, phone. Music: voice, drum, radio, studio.')
    # 2-08 pixels
    F=Figure();G=[(4,5),(3,4,5,6),range(2,8),range(1,9),range(2,8),(2,3,6,7),(2,3,6,7),(2,3,6,7)];u=21;x0=30;y0=30
    for i in range(8):T(F,x0+i*u+u/2,y0-12,str(i+1));T(F,x0-13,y0+i*u+u/2,str(i+1))
    for r_ in range(8):
        for c in range(1,9):F.rect(x0+(c-1)*u,y0+r_*u,u,u,fill='blue' if c in G[r_] else 'white',sw=1.2)
    for r_,t in enumerate(('4, 5','3 to 6','2 to 7','1 to 8','2 to 7','2, 3, 6, 7','2, 3, 6, 7','2, 3, 6, 7')):T(F,x0+8*u+10,y0+r_*u+u/2,t,anchor='start')
    X=292
    T(F,X+48,18,'8 x 8',bold=True);T(F,X+48,134,'16 x 16',bold=True)
    def slope(n,X,Y,w):
        s=w/n
        for r_ in range(n):
            for c in range(n):F.rect(X+c*s,Y+r_*s,s,s,fill='mred' if c>=n-1-r_ else 'white',sw=.8)
    slope(4,X+8,28,80);slope(8,X+8,144,80)
    T(F,X+48,116,'big steps',size=13);T(F,X+48,236,'small steps',size=13);T(F,x0+4*u,212,'38 filled, 26 empty')
    add('2-08',F,'A house of 64 small squares','Left: a board of eight rows and eight columns with a house made of filled boxes and the list of numbers beside each row. Right: a part of a roof edge with big steps on the 8 x 8 board and with steps half as big on the 16 x 16 board.')
    # 2-09
    F=Figure()
    for i,t in enumerate(('front','back','spin!')):
        c=67+i*133;y=78
        if i<2:
            F.line(c-64,y,c-46,y,stroke='red',w=2.6);F.line(c+46,y,c+64,y,stroke='red',w=2.6);F.circle(c,y,50,fill='white',w=2.6);F.circle(c-44,y,3,fill='ink');F.circle(c+44,y,3,fill='ink')
            if i==0:bird(F,c+2,y,.8)
            else:
                with F.at(c,y,.78,180):cage(F,0,4)
        else:
            F.line(c-64,y,c-46,y,stroke='red',w=2.6);F.line(c+46,y,c+64,y,stroke='red',w=2.6);F.circle(c,y,50,fill='lblue',w=1.6,dash='4 4');bird(F,c+2,y+2,.62);cage(F,c,y+2,.86);F.arc(c-54,y,9,60,300,w=1.8) if 0 else None
        T(F,c,144,t,bold=True)
    T(F,134,166,'the cage is upside down',anchor='start')
    add('2-09',F,'A disc with two pictures','Front: a bird in a circle with a thread at the left and at the right. Back: an empty cage, upside down. When the disc spins, the bird seems to sit in the cage.')
    F=Figure()
    for i in range(4):
        x=4+i*99;F.rect(x,6,94,120,fill='white',sw=2);F.line(x+4,112,x+90,112,w=2.6);F.mark(x+13,19,i+1);c=x+47
        if i==0:F.circle(c,40,14,fill='mred')
        if i==1:F.circle(c,72,14,fill='mred');[F.line(c+q,38,c+q,50,w=1.6) for q in(-7,0,7)]
        if i==2:F.ellipse(c,101,18,10,fill='mred')
        if i==3:F.circle(c,66,14,fill='mred');[F.line(c+q,88,c+q,100,w=1.6) for q in(-7,0,7)]
    add('2-09',F,'A ball falls and jumps in four pictures','1: the ball is high. 2: it falls. 3: it touches the ground and is pressed flat. 4: it jumps up again. The ground stays in the same place.',2)
    # 3-01
    F=Figure();F.ellipse(118,118,112,92,fill='lblue');F.ellipse(282,118,112,92,fill='lgreen');T(F,96,44,'sacred',bold=True);T(F,304,44,'secular',bold=True)
    F.rect(44,146,312,48,r=22,fill='white',sw=2,dash='7 4');T(F,200,170,'folk music',bold=True)
    T(F,74,84,'hymn');T(F,82,112,'song of praise\nin worship') ;T(F,326,84,'football song');T(F,316,112,'school song\nparty song')
    T(F,98,170,'song that asks\nGod for rain',size=13);T(F,302,170,'lullaby,\nwork song',size=13)
    add('3-01',F,'Three words for music','Two fields side by side: sacred, with hymn and song of praise in worship, and secular, with football song, school song and party song. A band called folk music lies across both, with a song that asks God for rain on the sacred side and lullaby and work song on the secular side.')
    # 3-02 jazz
    F=Figure();L=('trumpet','saxophone','trombone','piano','double bass','drum set')
    for i,t in enumerate(L):
        x=4+(i%3)*133;y=4+(i//3)*122;F.rect(x,y,126,114,r=6,fill='white',sw=1.6);T(F,x+63,y+101,t);c=x+63;m=y+46
        if i==0:K.trumpet(F,c,m,.8)
        if i==1:
            F.path(f'M{c-26} {m-34} L{c-12} {m-40} C{c-4} {m-40} {c} {m-30} {c+2} {m-18} L{c+8} {m+22} C{c+10} {m+34} {c+24} {m+32} {c+24} {m+20} L{c+20} {m-4} L{c+44} {m-10} L{c+40} {m+26} C{c+34} {m+50} {c-2} {m+48} {c-6} {m+24} L{c-10} {m-16} C{c-12} {m-28} {c-16} {m-28} {c-24} {m-26} Z',fill='#e6c35c')
            for q in range(4):F.circle(c-3+q*2.6,m-12+q*10,2.8,fill='white',w=1.3)
        if i==2:
            F.path(f'M{c+52} {m-26} L{c+36} {m-14} L{c-30} {m-14} C{c-50} {m-14} {c-50} {m+4} {c-34} {m+4} L{c+40} {m+4}',w=4);F.path(f'M{c+34} {m-16} L{c+56} {m-32} L{c+56} {m+2} L{c+34} {m-11} Z',fill='#e6c35c',w=2);F.path(f'M{c-14} {m+4} L{c-14} {m+22} L{c+48} {m+22} C{c+58} {m+22} {c+58} {m+10} {c+48} {m+10} L{c+6} {m+10}',w=3.2)
            F.line(c+38,m+4,c+44,m+4,w=6)
        if i==3:K.piano(F,c,m,.8)
        if i==4:
            F.path(f'M{c} {m-20} C{c+14} {m-20} {c+16} {m-8} {c+11} {m+2} C{c+8} {m+8} {c+22} {m+12} {c+20} {m+28} C{c+18} {m+40} {c-18} {m+40} {c-20} {m+28} C{c-22} {m+12} {c-8} {m+8} {c-11} {m+2} C{c-16} {m-8} {c-14} {m-20} {c} {m-20} Z',fill='mred');F.rect(c-3,m-42,6,44,fill='ink',sw=1);F.line(c-7,m+18,c+7,m+18,w=3);[F.line(c+q,m-40,c+q*1.4,m+30,w=.9,stroke='white' if 0 else 'ink') for q in(-2.4,2.4)];F.line(c,m+39,c,m+46,w=3);F.line(c+28,m-22,c+34,m+34,w=2.4)
        if i==5:K.drumset(F,c,m,.8)
    add('3-02',F,'Instruments of a jazz band','Six instruments: trumpet, saxophone, trombone, piano, double bass and drum set.')
    # 3-09
    F=Figure();T(F,100,14,'on the lines',bold=True);F.staff('E4 1 G4 1 B4 1 D5 1 F5 1 ||',names=True,x=22,w=200,y=52);T(F,322,14,'in the spaces',bold=True);F.staff('F4 1 A4 1 C5 1 E5 1 ||',names=True,x=240,w=155,y=52)
    for q in range(5):T(F,10,52+40-q*10,str(q+1),size=13) if q in(0,2,4) else None
    F.text(100,150,'Emeka Gives Bola Dried Fish',bold=False);F.text(322,150,'F A C E = face')
    add('3-09',F,'The names in the treble staff','Two staffs with treble clef. On the lines from the bottom: E, G, B, D, F. In the spaces from the bottom: F, A, C, E. The lines are numbered from the bottom.',2)
    F=Figure()
    F.staff('C4 1 ||',names=False,x=10,w=150,y=46);F.label('middle C on a\nledger line',88,96,86,136) if 0 else None
    T(F,84,128,'middle C stands on\na ledger line',bold=True)
    x=232;ys=[36+q*22 for q in range(5)]
    F.path('M330 18 C300 12 286 24 280 28 L206 28 C196 30 196 44 206 46 L272 46',w=0,stroke='none') if 0 else None
    F.rect(320,26,66,110,r=16,fill=CL)
    for q in range(5):
        L=(84,104,112,104,78)[q];yy=36+q*22;F.rect(326-L,yy-9,L+10,18,r=9,fill=CL,sw=2)
        F.text(300,yy,str(5-q),bold=True,halo=False)
    F.rect(323,28,26,106,fill=CL,stroke='none',sw=0)
    for q in range(5):F.text(352,36+q*22,'FDBGE'[q],bold=True,halo=False)
    for q in range(5):T(F,316-(84,104,112,104,78)[q]-0 if 0 else 372,36+q*22,str(5-q),bold=True) if 0 else None
    T(F,290,160,'hand staff: five fingers, five lines',bold=True)
    add('3-09',F,'Middle C and the hand staff','Left: a treble staff with one note on a short extra line below it, middle C. Right: a hand held sideways. The five fingers are the five lines E, G, B, D, F from the little finger to the thumb.')
    # 3-10
    F=Figure();F.staff('C4 4 C4 4 D4 4 E4 4 | E4 4 D4 4 E4 4 C4 4 |',words=['d','d','r','m','m','r','m','d'],x=8,w=384,y=40);F.staff('D4 4 D4 4 E4 4 F4 4 | E4 4 D4 4 C4 2 ||',words=['r','r','m','f','m','r','d'],x=8,w=384,y=162)
    add('3-10',F,'Our tune on the staff','Four bars in the treble staff. Bar 1: C C D E. Bar 2: E D E C. Bar 3: D D E F. Bar 4: E D C, the last note is a minim. Below stand the solfa names.')
    F=Figure();T(F,110,14,'on the lines',bold=True);F.staff('G2 1 B2 1 D3 1 F3 1 A3 1 ||',clef='bass',names=True,x=10,w=205,y=46);T(F,318,14,'in the spaces',bold=True);F.staff('A2 1 C3 1 E3 1 G3 1 ||',clef='bass',names=True,x=228,w=165,y=46)
    F.arrow(52,120,40,64,stroke='red',w=2) if 0 else None;T(F,8,152,'The two dots stand beside line 4. Line 4 is F.',anchor='start')
    add('3-10',F,'The bass clef','Two staffs with bass clef, whose two dots stand beside line 4. On the lines from the bottom: G, B, D, F, A. In the spaces: A, C, E, G.',2)
    # 3-11 signs
    F=Figure()
    for i,(t,A) in enumerate((('breathe',((-26,-70),(26,-70))),('begin',((-24,-40),(24,-40))),('softer',((-30,-30),(30,-30))),('louder',((-32,-86),(32,-86))),('stop',((-14,-52),(14,-52))))):
        x=2+i*80;F.rect(x,4,76,128,r=6,fill='white',sw=1.6);T(F,x+38,118,t,bold=True);c=x+38;who(F,c,106,.86,shirt='lblue',hat='hair',mouth='open' if i==0 else 'smile',arms=A)
        for s in(-1,1):
            X=c+s*abs(A[0][0])*.86;Y=106+A[0][1]*.86
            if i in(0,3):F.arrow(X,Y-6,X,Y-24,stroke='red',w=2.2,size=8)
            if i in(1,):F.arrow(X,Y+2,X,Y+22,stroke='red',w=2.2,size=8)
            if i==2:F.line(X-7,Y+2,X+7,Y+2,w=4)
            if i==4:F.circle(X,Y,5,fill='ink')
    add('3-11',F,'Signs of the leader','Breathe: both hands rise. Begin: the hands come down. Softer: flat hands low. Louder: hands high and rising. Stop: both hands closed.')
