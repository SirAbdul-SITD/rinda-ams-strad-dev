"own drawings, Primary 4 CCA 2025"
import sys,math
sys.path[:0]=['/work/ln','/work/ln/tmp/p1-social-studies','/work/ln/tmp/j1-cultural-and-creative-arts','/work/ln/tmp/p4-cultural-and-creative-arts']
from fig import *
from lib import who,T,pic,bubble
import kit4 as K
import ccapics as C
CL='#c98f5e';CR='#f3dcc0'
def capp(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-38 22 C-40 -10 -26 -24 0 -26 C26 -24 40 -10 38 22 C18 32 -18 32 -38 22 Z',fill='mblue');F.path('M-38 12 C-18 22 18 22 38 12',w=1.8);F.polyline([(-32+q*8,8-(12 if q%2 else 0)) for q in range(9)],w=1.6)
def net(F,x,y,k=1):
    with F.at(x,y,k):
        F.path('M-40 -28 Q0 -16 40 -28 L32 24 Q0 40 -32 24 Z',fill='white',w=2)
        for q in range(5):
            a=-32+q*16;F.line(a,-24+abs(q-2)*-1.5,a*.55+9,30,w=1);F.line(a,-24+abs(q-2)*-1.5,a*.55-9,30,w=1)
        for h in(-10,4,18):F.path(f'M{-38+h*.12} {h-4} Q0 {h+10} {38-h*.12} {h-4}',w=1)
        for q in(-36,-18,0,18,36):F.circle(q,-24+(6 if q==0 else 3 if abs(q)<30 else -2),4,fill='mred',w=1.4)
def eye(F,x,y,L):F.path(f'M{x-L} {y} Q{x} {y-L*.8} {x+L} {y} Q{x} {y+L*.7} {x-L} {y} Z',fill='white',w=2);F.dot(x,y-1,L*.36)
def brush(F,x,y,k=1,rot=0,fill='mblue'):
    with F.at(x,y,k,rot):F.path('M0 0 C-8 -9 -6 -17 -5 -22 L5 -22 C6 -17 8 -9 0 0 Z',fill=fill,w=1.8);F.rect(-5,-32,10,10,fill='mgrey',sw=1.8);F.path('M-4 -32 L-2.5 -80 L2.5 -80 L4 -32 Z',fill='lred',w=1.8)
def draw(S,I):
    def add(i,F,t,a,n=1):S.add(I+i,n,F,t,a)
    # 1-04 pairs
    F=Figure();T(F,72,14,'material',bold=True);T(F,300,14,'non-material',bold=True)
    for i,(t,u) in enumerate((('net','the skill of knotting'),('pot','the recipe'),('cap','the rule: when do\nI take it off?'),('house','the custom of\nwelcoming a guest'))):
        y=28+i*82;F.rect(8,y,128,74,r=6,fill='white',sw=1.6);F.rect(204,y,190,74,r=16,fill='lblue',sw=1.6);T(F,110,y+38,t,bold=True);T(F,299,y+37,u);F.arrow(142,y+37,198,y+37,both=True,w=2.2)
        if i==0:net(F,50,y+38,.78)
        if i==1:C.pot(F,50,y+37,.72)
        if i==2:capp(F,50,y+34,.85)
        if i==3:K.hut(F,50,y+68,.8)
    T(F,170,20,'need\neach other',size=13) if 0 else None
    add('1-04',F,'Things and the knowledge that belongs to them','Four pairs joined by arrows: a net and the skill of knotting, a pot and the recipe, a cap and the rule when to take it off, a house and the custom of welcoming a guest.')
    # 1-05-1
    F=Figure()
    for i,(h,q) in enumerate((('Material','becomes a part\nof the work'),('Tool','is held in\nthe hand'),('Equipment','stands there and\nserves many'))):
        x=4+i*133;F.rect(x,4,126,238,r=6,fill='white',sw=1.6);T(F,x+63,20,h,bold=True);T(F,x+63,213,q)
    F.rect(24,40,40,50,fill='lblue',sw=2);F.rect(30,46,40,50,fill='white',sw=2);T(F,48,110,'paper')
    F.path('M84 60 L84 88 C88 96 116 96 120 88 L120 60 Z',fill='mblue');F.ellipse(102,60,18,6,fill='blue');T(F,102,110,'paint')
    F.path('M40 168 C32 146 50 130 70 134 C94 136 102 154 94 168 Z',fill=CL);T(F,68,182,'clay')
    F.line(156,38,156,96,w=1) if 0 else None
    with F.at(160,98,.62,14):F.path('M0 0 L-7 -18 L7 -18 Z',fill='white');F.path('M0 0 L-3 -7 L3 -7 Z',fill='ink',w=1);F.rect(-7,-86,14,68,fill='mgreen',sw=2.6)
    T(F,166,110,'pencil');brush(F,222,98,.72,18);T(F,234,110,'brush')
    F.line(170,146,206,162,w=5,stroke='grey');F.line(170,162,206,146,w=5,stroke='grey');F.circle(214,143,7,fill='white',w=3);F.circle(214,165,7,fill='white',w=3);T(F,200,182,'scissors')
    F.line(296,108,312,40,w=3);F.line(330,108,314,40,w=3);F.rect(294,52,38,34,fill='lgreen',sw=2);F.line(290,88,336,88,w=3);T(F,312,120,'easel')
    F.path('M344 106 L344 72 C344 44 386 44 386 72 L386 106 Z',fill='mred');F.path('M356 106 L356 88 Q365 78 374 88 L374 106 Z',fill='ink',w=1);T(F,365,120,'kiln')
    F.rect(296,138,74,6,fill='mred',sw=2);F.line(302,144,302,170,w=4);F.line(364,144,364,170,w=4);T(F,333,182,'table')
    add('1-05',F,'Material, tool or equipment?','Three groups. Material: paper, paint, clay. Tool: pencil, brush, scissors. Equipment: easel, kiln, table.')
    F=Figure()
    for i,t in enumerate(('paint plate','dabber','clay comb','clay spoon')):x=4+i*99;F.rect(x,4,94,132,r=6,fill='white',sw=1.6);T(F,x+47,122,t)
    F.rect(14,20,74,84,r=4,fill=CR)
    for a in range(6):F.circle(33+(a%2)*36,34+(a//2)*27,11,fill=('mblue','mred','mgreen','lgreen','white','lblue')[a])
    F.line(150,44,150,106,w=6);F.line(150,44,150,106,w=2.4,stroke='lred');F.path('M134 40 C124 16 176 16 166 40 L156 52 L144 52 Z',fill='lblue');F.line(142,54,158,54,w=3,stroke='red');F.line(142,59,158,59,w=3,stroke='red')
    F.path('M214 24 L276 24 L276 66 '+' '.join(f'L{276-6-q*12} {92} L{276-12-q*12} {66}' for q in range(5))+' L214 66 Z',fill='lgrey')
    F.path('M334 26 C348 26 358 42 350 62 C344 72 326 72 320 62 C312 42 322 26 334 26 Z',fill='mgrey');F.line(335,68,350,108,w=6);F.ellipse(335,48,9,14,w=1.4)
    F.path('M302 102 C312 92 330 90 340 98 L338 108 L304 108 Z',fill=CL,w=1.8) if 0 else None
    add('1-05',F,'Four tools from waste','A carton with six bottle lids as a paint plate, a stick with a tied ball of cloth as a dabber, a piece of plastic with teeth as a clay comb, an old spoon as a clay spoon.',2)
    # 2-03 design steps
    F=Figure()
    for i,t in enumerate(('need','idea','plan','make','test')):
        x,y=((4+i*133,6) if i<3 else (70+(i-3)*133,156));F.panel(x,y,126,112,i+1,t)
        if i==0:
            for q in range(3):F.path(f'M{x+14+q*34} 104 L{x+14+q*34} 66 Q{x+30+q*34} 50 {x+44+q*34} 66 L{x+44+q*34} 104 Z',fill='mgreen');F.line(x+16+q*34,82,x+42+q*34,82,w=1.6)
            T(F,x+68,36,'? ? ?',bold=True)
        if i==1:F.rect(x+18,48,36,24,fill='white',sw=1.8,dash='4 3');F.circle(x+88,62,17,fill='white',w=1.8,dash='4 3');T(F,x+36,90,'A');T(F,x+88,90,'B')
        if i==2:F.rect(x+22,44,81,45,fill='white');F.circle(x+31,66,4);F.dim(x+22,100,x+103,100,'9 cm') if 0 else None;T(F,x+62,102,'9 cm');T(F,x+62,34,'hole 1 cm in');T(F,x+70,66,'5 cm')
        if i==3:F.rect(x+34,y+36,70,40,r=6,fill='lblue');F.circle(x+43,y+56,4,fill='white');T(F,x+76,y+66,'ADA',bold=True,size=13);F.polygon([(x+76,y+40),(x+82,y+52),(x+70,y+52)],fill='mred',w=1.4);F.path(f'M{x+43} {y+56} C{x+20} {y+40} {x+14} {y+80} {x+26} {y+92}',stroke='red',w=2.4)
        if i==4:F.path(f'M{x+38} {y+104} L{x+38} {y+54} Q{x+66} {y+22} {x+94} {y+54} L{x+94} {y+104} Z',fill='mgreen');F.line(x+40,y+72,x+92,y+72,w=1.8);F.rect(x+72,y+80,36,20,r=3,fill='lblue',sw=1.8);T(F,x+91,y+90,'ADA',size=13);F.line(x+76,y+73,x+76,y+82,stroke='red',w=2)
    F.arrow(132,62,136,62) if 0 else None
    add('2-03',F,'Five steps of design','1 need: three bags look alike. 2 idea: two small sketches. 3 plan: a rectangle of 9 cm by 5 cm with a hole. 4 make: the coloured tag with a string. 5 test: the tag hangs on the bag.')
    # 2-04-1 loom
    F=Figure();u=5.6;x0=20;y0=34
    T(F,x0+12*u,14,'folded sheet',bold=True);F.rect(x0,y0,24*u,12*u,fill='lblue');F.line(x0,y0+12*u,x0+24*u,y0+12*u,w=5);F.line(x0,y0+3*u,x0+24*u,y0+3*u,stroke='red',w=2.4,dash='7 4')
    for q in range(3,22,3):F.line(x0+q*u,y0+3*u,x0+q*u,y0+12*u,w=2)
    T(F,x0+24*u+8,y0+1.5*u,'3 cm',anchor='start');F.line(x0+24*u+2,y0,x0+24*u+2,y0+3*u,w=1.6)
    T(F,x0+24*u+8,y0+3*u+8,'stop line',anchor='start',color='red');T(F,x0+24*u+8,y0+12*u-4,'fold',anchor='start',bold=True)
    for q in range(8):T(F,x0+1.5*u+q*3*u,y0+12*u+15,'3')
    T(F,x0+12*u,y0+12*u+33,'every space 3 cm')
    X=246;Y=150;v=5.8;T(F,X+12*v,Y-14,'open loom',bold=True);F.rect(X,Y,24*v,24*v,fill='lblue')
    for q in range(3,22,3):F.line(X+q*v,Y+3*v,X+q*v,Y+21*v,w=2)
    for q in range(6):T(F,X+(4.5+q*3)*v,Y+12*v,str(q+1),bold=True)
    T(F,118,190,'seven cuts,\nsix warp strips',bold=True);F.arrow(176,190,238,206,w=2)
    add('2-04',F,'The paper loom','Left: the folded sheet, 24 cm wide, with the fold below, a stop line 3 cm under the open edge and seven cuts 3 cm apart. Right: the open loom with six warp strips.')
    F=Figure();x0=70;y0=36;w=36
    for c in range(6):F.rect(x0+c*w,y0-18,w,6*w+36,fill='lblue',sw=2);T(F,x0+c*w+w/2,y0-26,str(c+1))
    for r_ in range(6):
        y=y0+r_*w+3
        F.rect(x0-24,y,24,w-6,fill='mred',sw=1.8);F.rect(x0+6*w,y,24,w-6,fill='mred',sw=1.8)
        for c in range(6):
            if (r_+c)%2==0:F.rect(x0+c*w-3,y,w+6,w-6,fill='mred',sw=2)
        T(F,x0-34,y+w/2-3,str(r_+1),bold=True)
        if r_<2:T(F,x0+6*w+32,y+w/2-3,('over first','under first')[r_],anchor='start')
    T(F,18,y0-26,'row',bold=True)
    T(F,x0+3*w,y0+6*w+34,'blue: warp     red: weft',bold=True)
    add('2-04',F,'Plain weave: six rows','Six warp strips and six weft rows. In rows 1, 3 and 5 the weft lies over the first strip, in rows 2, 4 and 6 under the first strip, so that a checked pattern appears.',2)
    # 2-05 carton loom
    F=Figure();k=17;x0=22;y0=30;W=12*k;H=15*k
    P=[(x0,y0)]
    for q in range(1,12):P+=[(x0+q*k-3,y0),(x0+q*k,y0+8),(x0+q*k+3,y0)]
    P+=[(x0+W,y0),(x0+W,y0+H)]
    for q in range(11,0,-1):P+=[(x0+q*k+3,y0+H),(x0+q*k,y0+H-8),(x0+q*k-3,y0+H)]
    P+=[(x0,y0+H)];F.polygon(P,fill=CR)
    for q in range(1,12):F.line(x0+q*k,y0+8,x0+q*k,y0+H-8,w=2)
    for r_ in range(7):
        y=y0+H-26-r_*13;col='mblue' if r_<4 else 'mred'
        for q in range(1,12):
            if (q+r_)%2:F.rect(x0+q*k-9,y,18,10,r=4,fill=col,sw=1.4)
        F.line(x0+k-8,y+5,x0+k-3,y+5,w=1.4)
    y=y0+H-26-7*13-4;F.curve([(x0+11*k+2,y+9),(x0+9*k,y-6),(x0+6*k,y-20),(x0+3*k,y-14),(x0+k,y-2)],stroke='red',w=4)
    F.path('M190 66 L262 40 L268 50 L196 78 Z',fill='lgreen');F.circle(201,69,3,fill='white',w=1.4);F.curve([(x0+k,y-2),(x0+k-10,100),(100,74),(200,69)],stroke='red',w=2.4)
    F.label('carton stick',250,48,300,40);F.label('warp',x0+11*k,120,300,110);F.label('a small hill\nof wool',x0+9*k,y-6,300,160) ;F.label('woven rows',x0+11*k+6,y0+H-50,300,226);F.label('notch',x0+11*k,y0+H-4,300,272)
    T(F,x0+W/2,14,'12 cm: eleven notches');
    add('2-05',F,'Weaving on a carton loom','A carton with eleven notches at the top and at the bottom and eleven warp threads. Seven rows are woven below. The next thread lies in a small hill before it is beaten down. A carton stick carries the wool.')
    # 2-06 head
    F=Figure()
    def egg(x,y,**q):F.path(f'M{x} {y-44} C{x+34} {y-44} {x+38} {y-6} {x+30} {y+14} C{x+22} {y+38} {x+8} {y+46} {x} {y+46} C{x-8} {y+46} {x-22} {y+38} {x-30} {y+14} C{x-38} {y-6} {x-34} {y-44} {x} {y-44} Z',fill=CL,**q)
    for i,t in enumerate(('egg on a neck','cross lines','eyes','nose, lips, ears','hair and feeling','scratch, slip,\npress, smooth')):
        x=4+(i%3)*133;y=6+(i//3)*156;F.panel(x,y,126,126,i+1,t);c=x+63;m=y+58
        if i<5:
            F.path(f'M{c-14} {m+34} L{c-18} {m+62} L{c+18} {m+62} L{c+14} {m+34} Z',fill=CL)
            if i>=3:F.path(f'M{c-33} {m-8} C{c-46} {m-14} {c-44} {m+14} {c-31} {m+10} Z',fill=CL,w=1.8);F.path(f'M{c+33} {m-8} C{c+46} {m-14} {c+44} {m+14} {c+31} {m+10} Z',fill=CL,w=1.8)
            egg(c,m)
            if i==1:F.line(c,m-44,c,m+46,w=1.8,dash='5 4');F.line(c-34,m,c+34,m,w=1.8,dash='5 4')
            if i>=2:
                for s in(-1,1):eye(F,c+s*15,m,9);F.path(f'M{c+s*15-10} {m-2} Q{c+s*15} {m-13} {c+s*15+10} {m-2}',w=3)
            if i>=3:F.path(f'M{c-2} {m+2} L{c-8} {m+17} Q{c} {m+22} {c+8} {m+17} L{c+2} {m+2}',fill=CL,w=1.8);F.path(f'M{c-12} {m+29} Q{c} {m+22 if i==3 else m+27} {c+12} {m+29} Q{c} {m+36 if i==3 else m+42} {c-12} {m+29} Z',fill='mred',w=1.8)
            if i==4:
                for q in range(7):F.circle(c-27+q*9,m-34+abs(q-3)**2*1.5-3,6.5,fill='ink',w=1)
                for s in(-1,1):F.path(f'M{c+s*7} {m-17} Q{c+s*15} {m-25} {c+s*25} {m-17}',w=2.4)
        else:
            F.path(f'M{c-46} {m+36} L{c-46} {m-2} L{c-6} {m-2} L{c-6} {m+36} Z',fill=CL);F.path(f'M{c+8} {m-34} L{c+44} {m-34} L{c+44} {m-10} L{c+8} {m-10} Z',fill=CL)
            for q in range(4):F.line(c-40+q*8,m-1,c-36+q*8,m+7,w=1.6);F.line(c-36+q*8,m-1,c-40+q*8,m+7,w=1.6);F.line(c+12+q*8,m-11,c+16+q*8,m-19,w=1.6);F.line(c+16+q*8,m-11,c+12+q*8,m-19,w=1.6)
            F.path(f'M{c-46} {m-2} Q{c-36} {m-10} {c-26} {m-3} Q{c-16} {m-10} {c-6} {m-2} Z',fill='mblue',w=1.6);F.curvearrow([(c+22,m-4),(c+12,m+12),(c-2,m+4)],stroke='red',w=2.6)
    add('2-06',F,'A clay head step by step','1: an egg on a neck. 2: cross lines, the eyes sit at half the height. 3: eyes with lids. 4: nose, lips, ears. 5: hair, eyebrows and a smile. 6: joining two pieces: both are scratched, slip is put on, they are pressed together.')
    # 2-07 soap fish
    F=Figure();fish='M{0} {y} C{1} {a} {2} {a} {3} {b} L{4} {c} L{5} {y} L{4} {d} L{3} {e} C{2} {f} {1} {f} {0} {y} Z'
    def fi(x,y,**q):F.path(f'M{x-50} {y} C{x-34} {y-34} {x+6} {y-32} {x+26} {y-8} L{x+50} {y-26} L{x+44} {y} L{x+50} {y+26} L{x+26} {y+8} C{x+6} {y+32} {x-34} {y+34} {x-50} {y} Z',**q)
    for i,t in enumerate(('draw the fish','shade what goes','scrape the corners','round and polish')):
        x=4+(i%2)*200;y=6+(i//2)*136;F.panel(x,y,190,106,i+1,t);c=x+95;m=y+54
        if i<2:
            F.rect(c-56,m-36,112,72,r=5,fill='lblue')
            if i==1:
                F.hatch([(c-56,m-36),(c+56,m-36),(c+56,m+36),(c-56,m+36)],gap=7);
            fi(c,m,fill='lblue' if i==0 else 'white',dash='5 3' if i==0 else None)
        if i==2:
            F.polygon([(c-54,m-8),(c-34,m-32),(c+14,m-32),(c+28,m-16),(c+56,m-34),(c+56,m+34),(c+28,m+16),(c+14,m+32),(c-34,m+32),(c-54,m+8)],fill='lblue');fi(c,m,fill='none',dash='5 3',w=1.6)
            with F.at(c-42,m-20,.62,-60):F.ellipse(0,-6,8,12,fill='mgrey');F.line(0,-18,0,-46,w=5)
            F.arrow(c-60,m-4,c-74,m+14,stroke='red',w=2.4);[F.path(f'M{c-78+q*9} {m+34-q*5} q0 0 0 0') if 0 else F.ellipse(c-78+q*9,m+38-(q%2)*8,5,2.4,rot=q*30,fill='white',w=1.4) for q in range(3)]
        if i==3:
            fi(c,m,fill='lblue',w=2.6);eye(F,c-32,m-5,5);F.path(f'M{c-18} {m-20} Q{c-8} {m} {c-18} {m+20}',w=2.2)
            for q,h in((0,-8),(0,8),(12,0),(12,-14),(12,14),(-10,0) ,(24,-1)):F.arc(c+q,m+h,6,-70,70,w=1.6)
            for q in(-14,-8,8,14):F.line(c+34,m+q*.6,c+45,m+q,w=1.4)
    add('2-07',F,'From a bar of soap to a fish','1: a fish is drawn on the block. 2: the parts that must go are shaded. 3: a spoon scrapes the corners away. 4: the round fish with eye, gill and scales.')
    # 2-08 professionals
    F=Figure()
    for i,t in enumerate(('painter','sculptor','fashion designer','architect','photographer','musician')):
        x=4+(i%3)*133;y=6+(i//3)*140;F.rect(x,y,126,132,r=6,fill='white',sw=1.6);T(F,x+63,y+119,t);g=y+106;a=x+40
        F.line(x+8,g,x+118,g,w=1.4)
        if i==0:who(F,a,g,.85,shirt='lblue',hat='hair',arms=((-14,-36),(28,-54)));F.rect(x+78,y+28,36,44,fill='lgreen',sw=2);F.circle(x+96,y+46,8,fill='mred',w=1.6);F.line(x+84,y+72,x+80,g,w=2.4);F.line(x+108,y+72,x+112,g,w=2.4);F.line(a+22,g-44,x+84,y+52,w=3,stroke='red')
        if i==1:who(F,a,g,.85,dress='lred',hat='bun',arms=((-14,-36),(28,-50)));F.rect(x+80,g-26,34,26,fill='mgrey',sw=2);F.path(f'M{x+86} {g-26} L{x+88} {g-50} C{x+78} {g-74} {x+112} {g-74} {x+106} {g-50} L{x+108} {g-26} Z',fill=CL);F.line(a+22,g-42,x+86,g-52,w=3)
        if i==2:who(F,a,g,.85,dress='lgreen',hat='tie',arms=((-14,-36),(28,-50)));F.path(f'M{x+88} {y+34} L{x+106} {y+34} L{x+104} {y+56} L{x+116} {y+90} L{x+78} {y+90} L{x+90} {y+56} Z',fill='mblue');F.line(x+97,y+90,x+97,g,w=3);F.line(x+86,y+74,x+108,y+74,w=1.6,dash='4 3')
        if i==3:who(F,a-8,g,.85,shirt='lgreen',hat='hair',arms=((-14,-36),(26,-46)));F.rect(x+58,y+78,62,5,fill='mred',sw=1.6);F.line(x+64,y+83,x+64,g,w=3);F.line(x+114,y+83,x+114,g,w=3);F.rect(x+66,y+34,48,42,fill='white',sw=1.8);F.polygon([(x+74,y+52),(x+90,y+40),(x+106,y+52)],w=1.6);F.rect(x+78,y+52,24,18,sw=1.6)
        if i==4:who(F,a+6,g,.85,shirt='lred',hat='cap',arms=((16,-62),(26,-62)));F.rect(a+24,g-64,18,13,fill='ink',sw=1);F.circle(a+42,g-57,5,fill='mgrey',w=1.8);K.leaf(F,x+102,y+94,36,60) ;F.circle(x+111,y+62,7,fill='mred',w=1.6) if 0 else None
        if i==5:who(F,a+4,g,.85,shirt='lblue',hat='hair',mouth='open',arms=((14,-44),(28,-46)));C.drum(F,x+88,y+80,.62);C.note(F,x+92,y+38,4,8)
    add('2-08',F,'Six people who live by their art','A painter at an easel, a sculptor with a clay head, a fashion designer with a dress, an architect with the plan of a house, a photographer with a camera and a musician with a drum.')
    # 3-02 functions
    F=Figure()
    for i,t in enumerate(('entertainment','worship','work','teaching','message','unity')):
        x=4+(i%3)*133;y=6+(i//3)*142;F.panel(x,y,126,112,i+1,t);c=x+63;g=y+106
        if i==0:who(F,c-24,g,.8,shirt='lblue',hat='hair',arms=((-24,-80),(24,-60)),lean=-3);who(F,c+26,g,.8,dress='lred',hat='bun',arms=((-22,-56),(24,-78)),lean=3);C.note(F,c+2,y+34,4,8)
        if i==1:
            for q in(-30,2,34):who(F,c+q,g,.74,dress='lgreen' if q==2 else 'lblue',hat='hair' if q!=2 else 'tie',mouth='open',arms=((-6,-50),(6,-50)))
            C.note(F,c+50,y+34,4,7)
        if i==2:
            F.line(x+8,g-34,x+118,g-34,w=4,stroke='red')
            for q in(-36,-4,28):who(F,c+q,g,.74,shirt='lred',hat='hair',mouth='open',lean=-7,arms=((12,-46),(22,-46)),legs=((-12,0),(12,0)))
        if i==3:F.rect(x+50,y+16,68,40,fill='white',sw=2);T(F,x+84,y+36,'A B C',bold=True);who(F,x+30,g,.8,dress='lgreen',hat='bun',mouth='open',arms=((-14,-36),(24,-70)));[who(F,x+q,g,.5,shirt='lblue',hat='hair',mouth='open') for q in(70,102)]
        if i==4:
            who(F,x+30,g,.8,shirt='lblue',hat='cap',mouth='',arms=((18,-66),(24,-60)));F.path(f'M{x+38} {g-60} L{x+92} {y+34} L{x+106} {y+20} L{x+112} {y+46} L{x+94} {y+40} L{x+40} {g-56} Z',fill='mgrey')
            for r_ in(10,18):F.arc(x+106,y+33,r_+4,-35,30,w=1.8) if r_==0 else None
        if i==5:
            F.line(x+20,g,x+20,y+20,w=3);F.rect(x+20,y+22,42,24,fill='white',sw=1.8);F.rect(x+20,y+22,14,24,fill='mgreen',sw=1.2);F.rect(x+48,y+22,14,24,fill='mgreen',sw=1.2)
            for q in(46,74,102):who(F,x+q,g,.62,shirt=('lblue','lgreen','lred')[(q-46)//28],hat='hair',mouth='open',arms=((-8,-32),(8,-32)))
    add('3-02',F,'Six functions of music','1 entertainment: two people dance. 2 worship: three people sing. 3 work: three people pull a rope and sing. 4 teaching: a teacher sings the alphabet. 5 message: a man blows a long trumpet. 6 unity: children sing beside the flag.'.replace('a man','a player'))
    # 3-10 masks
    F=Figure()
    for i,(t,u) in enumerate((('tragedy','serious,\nsad end'),('comedy','funny,\nall ends well'),('satire','laughs at\na bad habit'))):
        x=67+i*133;F.rect(x-63,4,126,206,r=6,fill='white',sw=1.6)
        F.path(f'M{x-44} 28 Q{x} 12 {x+44} 28 C{x+46} 84 {x+26} 122 {x} 126 C{x-26} 122 {x-46} 84 {x-44} 28 Z',fill=('lblue',CR,'lgreen')[i],w=2.6);T(F,x,146,t,bold=True);T(F,x,176,u)
        for s in(-1,1):
            if i==0:F.path(f'M{x+s*10} 60 Q{x+s*20} 52 {x+s*32} 66 Q{x+s*20} 68 {x+s*10} 60 Z',fill='ink',w=1);F.line(x+s*8,46,x+s*32,54,w=3)
            if i==1 or (i==2 and s==-1):F.path(f'M{x+s*10} 64 Q{x+s*20} 48 {x+s*32} 62 Q{x+s*20} 58 {x+s*10} 64 Z',fill='ink',w=1);F.path(f'M{x+s*9} 48 Q{x+s*20} 36 {x+s*33} 46',w=3)
            if i==2 and s==1:F.path(f'M{x+10} 62 Q{x+20} 70 {x+32} 60',w=4);F.path(f'M{x+9} 50 Q{x+20} 48 {x+33} 52',w=3)
        F.path(f'M{x} 66 L{x-6} 82 L{x+6} 82',w=2)
        if i==0:F.path(f'M{x-22} 110 Q{x} 82 {x+22} 110 Q{x} 100 {x-22} 110 Z',fill='ink',w=1);F.path(f'M{x+24} 74 C{x+30} 84 {x+18} 84 {x+24} 74 Z',fill='mblue',w=1.4)
        if i==1:F.path(f'M{x-26} 88 Q{x} 98 {x+26} 88 Q{x} 124 {x-26} 88 Z',fill='ink',w=1)
        if i==2:F.path(f'M{x-20} 98 Q{x+4} 108 {x+26} 88 Q{x+8} 116 {x-20} 98 Z',fill='ink',w=1)
    add('3-10',F,'Three masks','Tragedy: a sad mask with a tear, serious with a sad end. Comedy: a laughing mask, funny, all ends well. Satire: a mask that winks with one eye and smiles on one side, it laughs at a bad habit.')
    # 3-11 Zainab
    F=Figure()
    for i,t in enumerate(('respect','helpfulness','honesty','hospitality','hard work','self-control')):
        x=4+(i%3)*133;y=6+(i//3)*142;F.panel(x,y,126,112,i+1,t);c=x+63;g=y+106
        Z=lambda X,m='smile',**q:who(F,X,g,.76,dress='lred',hat='bun',mouth=m,**q)
        if i==0:
            who(F,c+30,g,.86,shirt='lgreen',hat='grey',arms=((-22,-46),(14,-34)));Z(c-22,lean=4,legs=(((12,-18),(-6,0)),((18,-16),(4,0))),arms=((8,-38),(18,-40)))
        if i==1:Z(c-24,arms=((-14,-36),(18,-28)));F.path(f'M{c-20} {g-26} L{c+4} {g-26} L{c+2} {g-6} L{c-18} {g-6} Z',fill='mblue');who(F,c+32,g,.86,dress='lgreen',hat='tie')
        if i==2:who(F,c-26,g,.66,dress='lred',hat='bun',mouth='open',arms=((-14,-36),(14,-52)));who(F,c+30,g,.77,shirt='lblue',hat='hair',mouth='smile');bubble(F,x+24,y+6,98,24,'I forgot it.',(c-18,y+42))
        if i==3:Z(c-30,arms=((-10,-40),(26,-44)));F.rect(c-13,g-40,12,14,fill='lblue',sw=1.8);who(F,c+28,g,.86,shirt='lblue',hat='cap',seat=True,arms=((-14,-40),(16,-38)));F.line(c+14,g-28,c+46,g-28,w=4);F.line(c+16,g-28,c+16,g,w=3);F.line(c+16,g-28,c+13,g-60,w=3)
        if i==4:
            Z(c-22,arms=((14,-42),(26,-40)));F.path(f'M{c+4} {g-34} L{c+50} {g-34} L{c+44} {g-14} L{c+10} {g-14} Z',fill='mblue');F.rect(c+2,g-14,50,14,fill='lgrey',sw=2)
            for q in range(3):F.ellipse(c+27,g-39-q*5,17,3.6,fill='white',w=1.6)
        if i==5:Z(c-26,'',arms=((-14,-36),(4,-48)));who(F,c+32,g,.7,shirt='lgreen',hat='hair',mouth='sad',arms=((-24,-46),(12,-34)));F.line(c+4,g-24,c+16,g-34,w=4,stroke='blue');T(F,c+16,y+18,'1, 2, 3 ...')
    add('3-11',F,'A day with Zainab','1 respect: she greets her grandfather with bent knees. 2 helpfulness: she carries a bag for a neighbour. 3 honesty: she tells the teacher that she forgot her homework. 4 hospitality: she brings water to a guest. 5 hard work: she washes plates. 6 self-control: she counts and listens before she speaks to her brother.')
