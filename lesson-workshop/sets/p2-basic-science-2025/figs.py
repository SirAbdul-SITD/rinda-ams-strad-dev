from picsc import *
hist=None
def _h():
    import importlib.util as u
    s=u.spec_from_file_location('hist1','/work/ln/tmp/p1-history/hist.py');m=u.module_from_spec(s);s.loader.exec_module(m);return m
hist=_h();CLAY='#c98a4b'
N='p2-basic-science-2025';S=Set(N)
def fig(i,n,F,t,a):S.add(f'{N}-{i}',n,F,t,a)
def road(F,x,y,w,h):
    F.path(f'M{x} {y} L{x+w} {y} L{x+w} {y+h} L{x} {y+h} Z',fill='mgrey',stroke='none');F.line(x,y,x+w,y,w=1.8);F.line(x,y+h,x+w,y+h,w=1.8)
def moto(F,x,y,k=1):
    "ground y, front right"
    with F.at(x,y,k):
        for a in(-26,26):F.circle(a,-12,12,fill='mgrey',w=3);F.circle(a,-12,3,fill='white',w=1.4)
        F.path('M-26 -12 L-14 -26 L12 -26 L20 -36 L26 -12 M-14 -26 L4 -12 L12 -26',w=3.4);F.path('M-30 -28 L-2 -28 L-4 -34 L-28 -34 Z',fill='ink');F.path('M-4 -28 L16 -28 L14 -38 L0 -37 Z',fill='mred');F.line(20,-36,12,-44,w=3)
        F.line(-14,-34,-12,-58,w=0.1);F.path('M-14 -34 L-10 -60 L4 -60 L2 -34 Z',fill='lblue');F.line(0,-54,13,-44,w=3.4);F.circle(-2,-71,11,fill='mred',w=2.2);F.line(2,-70,9,-70,w=3)
# ---- 1-06
F=Figure();R=grid(F,('eyes: I see the car','ears: I hear the horn','skin: I feel the wind','nose: I smell smoke'),2,193,120)
x,g,l,t=R[0];F.icon('eye',l+46,t+48,62);F.icon('car',l+140,t+52,74)
x,g,l,t=R[1];F.icon('ear',l+46,t+48,62);F.icon('bus',l+144,t+52,70);soundw(F,l+100,t+50,3,-1,r0=6,d=6)
x,g,l,t=R[2];F.icon('hand',l+42,t+48,60);[F.path(f'M{l+70} {t+q} Q{l+80} {t+q-7} {l+90} {t+q} Q{l+97} {t+q+6} {l+104} {t+q}',stroke='blue',w=2.4) for q in(36,50,64)]
bt.lorry(F,l+110,t+82,.48)
x,g,l,t=R[3];F.icon('nose',l+46,t+48,62);logs(F,l+140,t+92,.8);F.icon('fire',l+140,t+68,38);[F.path(f'M{l+a} {t+46} Q{l+a-8} {t+36} {l+a} {t+27} Q{l+a+8} {t+18} {l+a} {t+9}',stroke='grey',w=2.6) for a in(130,142,154)]
fig('1-06',1,F,'Four senses on the road','Four pictures. Eyes: I see the car. Ears: I hear the horn. Skin: I feel the wind of the lorry. Nose: I smell smoke.')
F=Figure()
for i,(nm,ok) in enumerate((('Bayo',0),('Ene',1))):
    l=4+i*199;F.rect(l,4,193,212,r=6,fill='white',sw=1.5);road(F,l+1.5,36,190,56);[F.rect(l+8+q*38,62,20,4,fill='white',sw=.8) for q in range(5)]
    moto(F,l+44,88,.6)
    X=l+120;G=184
    if ok:
        who(F,X,G,.84,dress='lred',hat='bun',arms=((-20,-34),(20,-34)));F.arrow(X-24,G-70,X-52,G-70,w=2.6);F.arrow(X+24,G-70,X+52,G-70,w=2.6);T(F,l+42,124,'looks');T(F,l+42,142,'listens')
    else:
        who(F,X,G,.84,shirt='lblue',hat='hair',arms=(((-14,-44),(-3,-50)),((16,-44),(5,-50))));bt.phone(F,X+1,G-45,24)
        F.arc(X,G-71,15,20,160,w=3,stroke='red');F.circle(X-13,G-69,5.5,fill='red',w=1.4);F.circle(X+13,G-69,5.5,fill='red',w=1.4);T(F,l+40,124,'phone');T(F,l+40,142,'music')
    T(F,l+96,202,nm+(': safe' if ok else ': not safe'),bold=True)
    if ok:F.polyline([(l+164,196),(l+170,204),(l+182,188)],w=4,stroke='green')
    else:F.line(l+166,190,l+182,206,w=4,stroke='red');F.line(l+182,190,l+166,206,w=4,stroke='red')
fig('1-06',2,F,'Who is safe?','Two children at the edge of a road. A motorcycle comes. Bayo looks at a phone and has music on his ears: not safe. Ene looks to both sides and listens: safe.')
# ---- 1-10
def bowl(F,x,y,w,h,wl):
    "glass bowl seen from the side, water level wl under the rim"
    F.path(f'M{x-w/2} {y+wl} L{x+w/2} {y+wl} L{x+w/2-8} {y+h} L{x-w/2+8} {y+h} Z',fill='lblue',stroke='none');F.line(x-w/2+1,y+wl,x+w/2-1,y+wl,stroke='blue',w=2.4);F.path(f'M{x-w/2-2} {y} L{x-w/2+8} {y+h} L{x+w/2-8} {y+h} L{x+w/2+2} {y}',w=3)
F=Figure()
for x,t,b in((100,'with peel: it floats',0),(300,'without peel: it sinks',1)):
    bowl(F,x,8,170,122,40)
    if b:F.circle(x,106,22,fill='#f7c98b');[F.line(x,106,*pol(x,106,21,a),w=1.2) for a in range(0,360,45)]
    else:
        F.circle(x,50,25,fill='#f0a040',w=2.6);[F.dot(x+a,50+c,1.3) for a,c in((-12,-6),(-3,-13),(9,-9),(14,3),(-7,7),(5,12),(2,-1),(-15,4))];F.line(x-24,48,x-83,48,stroke='blue',w=2.4) if 0 else None
    T(F,x,150,t,bold=True)
fig('1-10',1,F,"Musa's orange",'Two bowls of water. The orange with its peel floats on top. The orange without peel lies at the bottom.')
F=Figure()
for x,t,b in((100,'empty: it floats',0),(300,'full of stones: it sinks',1)):
    bowl(F,x,8,170,132,40);Y0=78 if not b else 138
    top=Y0-56
    F.path(f'M{x-24} {top} L{x+24} {top} L{x+24} {Y0} L{x-24} {Y0} Z',fill='white' if not b else 'lgrey',w=2.6);F.line(x-24,top+10,x+24,top+10,w=1.2,stroke='grey');F.line(x-24,Y0-8,x+24,Y0-8,w=1.2,stroke='grey')
    if b:
        for a,c in((-15,8),(0,8),(15,8),(-9,20),(7,20),(-16,31),(0,32),(15,31),(-8,43),(9,43)):F.ellipse(x+a,Y0-c+0,8,6,fill='grey',w=1.6)
    else:T(F,x,top+26,'air',bold=True,halo=False,color='blue')
    T(F,x,160,t,bold=True)
fig('1-10',2,F,'One tin, two answers','Two bowls of water with the same tin, cut open to see inside. The empty tin has air in it and floats. The tin full of stones lies at the bottom.')
# ---- 1-11
F=Figure();F.line(4,196,396,196,w=2.6)
for x,t in((104,'ball: fast'),(292,'flat sheet: slow')):T(F,x,214,t,bold=True)
F.circle(104,24,17,dash=True,w=1.6);F.line(104,46,104,140,w=1.6,dash=True) if 0 else F.arrow(104,48,104,144,stroke='red',w=3)
F.path('M88 178 L92 164 L104 160 L118 166 L122 180 L112 194 L96 194 Z',fill='white',w=2.4);F.path('M92 164 L106 176 L122 180 M104 160 L106 176 L96 194',w=1.4)
F.path('M252 28 L322 18 L334 32 L264 42 Z',w=1.6,dash=True);F.path('M292 46 C262 58 318 68 292 80 C270 90 300 94 292 102',stroke='red',w=3);F.head(290,106,250,12,fill='red')
F.path('M250 112 C274 102 306 124 334 110 L346 126 C318 140 286 118 262 130 Z',fill='white',w=2.4)
[F.arrow(q,166,q,142,stroke='blue',w=2.2) for q in(270,292,314)];T(F,340,152,'air',color='blue',anchor='start')
fig('1-11',1,F,'The same paper: ball and flat sheet','Two equal sheets of paper were dropped together. The one that is pressed into a ball is already at the floor. The flat sheet still floats slowly down on the air.')
F=Figure();cx,cy=200,104
P=[(cx,cy-98),(cx+78,cy-14),(cx,cy+70),(cx-78,cy-14)]
F.polygon(P,fill='lred',w=2.6);F.line(*P[0],*P[2],w=4,stroke='red');F.line(*P[1],*P[3],w=4,stroke='red')
tail=[(cx,cy+70),(cx-14,cy+92),(cx+10,cy+114),(cx-12,cy+136),(cx+8,cy+158)];F.curve(tail,w=2.4)
for a,b in tail[1:]:F.polygon([(a-13,b-6),(a-13,b+6),(a,b)],fill='mblue',w=1.6);F.polygon([(a+13,b-6),(a+13,b+6),(a,b)],fill='mblue',w=1.6)
st=[(cx,cy-14),(cx+50,cy+58),(cx+96,cy+108),(cx+150,cy+150)];F.curve(st,w=2,stroke='blue')
F.label('cover',cx-34,cy+6,52,cy+52);F.label('sticks',cx+2,cy-60,cx+100,cy-78);F.label('tail',cx-14,cy+92,62,cy+112);F.label('string',cx+96,cy+108,cx+150,cy+92)
fig('1-11',2,F,'The parts of a kite','A kite with four corners. Labels: the cover, two crossed sticks, the tail with bows at the lowest corner and the string that begins where the sticks meet.')
# ---- 2-01
def handspan(F,x,y,w,fill=SK):
    "open hand from above; thumb tip x, small finger tip x+w; tips on y"
    k=w/100
    with F.at(x,y,k):
        F.path('M6 -5 C-3 -9 -4 4 2 8 L26 26 C28 40 34 50 40 60 L74 60 C78 46 80 34 80 26 L99 6 C104 -2 95 -8 90 -2 L74 14 L70 -26 C69 -34 59 -34 59 -26 L58 10 L52 -34 C51 -42 41 -42 41 -34 L44 12 L32 -20 C28 -28 19 -24 21 -16 L31 18 Z',fill=fill,w=2/k*k)
F=Figure();handspan(F,18,62,150);F.line(18,72,18,172,w=1.2,stroke='blue',dash=True);F.line(168,72,168,172,w=1.2,stroke='blue',dash=True)
F.arrow(18,166,168,166,both=True,stroke='blue',w=2.4);T(F,93,188,'one hand span',bold=True)
F.path('M230 96 C224 84 226 66 244 66 C270 66 292 78 316 72 C340 64 366 58 380 70 C390 82 386 100 372 106 C346 114 318 104 292 106 C264 108 238 112 230 96 Z',fill=SK,w=2.4)
for i,(a,b,r) in enumerate(((385,75,11),(389,92,7.5),(385,104,6.5),(376,111,6),(366,115,5.5))):F.circle(a,b,r,fill=SK,w=2)
xe=396;F.line(227,34,227,80,w=1.2,stroke='blue',dash=True);F.line(xe,34,xe,70,w=1.2,stroke='blue',dash=True);F.arrow(227,28,xe,28,both=True,stroke='blue',w=2.4)
T(F,311,188,'one foot',bold=True);T(F,232,124,'heel',anchor='start')
fig('2-01',1,F,'Two measures on our body','Left: an open hand; an arrow goes from the tip of the thumb to the tip of the small finger: one hand span. Right: a foot from above; an arrow goes from the heel to the big toe: one foot.')
F=Figure();L=384;assert 8*15==6*20==120
def rope(y):F.rect(8,y-5,L,10,r=5,fill='lred',sw=2);[F.line(8+q,y-4,8+q+7,y+4,w=1.2) for q in range(8,L-8,14)]
def spans(y,n,name):
    w=L/n
    for i in range(n):
        F.arc(8+(i+.5)*w,y,w/2-1,0,180,ry=26,stroke='blue',w=2.4);T(F,8+(i+.5)*w,y-10,str(i+1),bold=True,size=16)
    T(F,8,y-42,name,anchor='start',bold=True)
rope(66);spans(58,8,'small hand: 8 spans');rope(152);spans(144,6,'big hand: 6 spans')
F.line(8,40,8,170,w=1.2,dash=True,stroke='grey');F.line(392,40,392,170,w=1.2,dash=True,stroke='grey');T(F,200,184,'It is the same rope.')
fig('2-01',2,F,'Same rope, two answers','The same rope is drawn two times. With a small hand it is 8 spans long, with a big hand it is 6 spans long.')
# ---- 2-02
F=Figure();F.line(200,2,200,20,w=2.6);F.path('M200 20 L112 56 L288 56 Z',w=3.4);F.circle(200,20,4,fill='ink')
for x in(112,288):
    F.path(f'M{x} 56 L{x-34} 108 M{x} 56 L{x+34} 108',w=1.8);F.path(f'M{x-46} 108 L{x+46} 108 L{x+40} 178 L{x-40} 178 Z',fill='lblue')
F.rect(86,118,52,56,r=3,fill='white',sw=2.2);T(F,112,138,'salt',halo=False);T(F,112,157,'1 kg',bold=True,halo=False,size=16)
for q in(268,308):F.rect(q-17,124,34,48,r=4,fill='mblue',sw=2);T(F,q,148,'50 cl',halo=False,size=13)
T(F,112,196,'1 kilogram',bold=True);T(F,288,196,'two full sachets',bold=True);T(F,200,92,'level',bold=True,color='red')
fig('2-02',1,F,'Two sachets of water and 1 kilogram','A clothes hanger as a balance. In the left bag is a packet of salt of 1 kg, in the right bag are two full sachets of water of 50 cl. The hanger is level.')
F=Figure();cx,cy=200,108
F.path(f'M{cx-86} 26 L{cx+86} 26 L{cx+70} 48 L{cx-70} 48 Z',fill='mgrey');[F.circle(cx+a,b,13,fill='#d7543a',w=2) for a,b in((-52,14),(-26,13),(0,14),(26,13),(52,14),(-38,2),(-12,0),(14,0),(39,2))]
F.rect(cx-8,48,16,12,fill='mgrey');F.circle(cx,cy,50,fill='white',w=3.4)
for v in range(8):
    a=90-v*45;F.line(*pol(cx,cy,50,a),*pol(cx,cy,42,a),w=2.4);T(F,*pol(cx,cy,31,a),str(v),bold=True,size=16)
    F.line(*pol(cx,cy,50,a-22.5),*pol(cx,cy,45,a-22.5),w=1.4)
p=pol(cx,cy,24,0);F.line(cx,cy,*p,w=3.4,stroke='red');F.head(cx+27,cy,0,9,fill='red');F.circle(cx,cy,4,fill='ink');T(F,cx,cy+14,'kg',size=14)
F.path(f'M{cx-52} {cy+36} L{cx-66} {cy+66} L{cx+66} {cy+66} L{cx+52} {cy+36}',w=3);F.line(70,cy+66,330,cy+66,w=3)
T(F,330,cy,'The pointer\nis at 2: 2 kg',bold=True);T(F,84,20,'tomatoes')
fig('2-02',2,F,'Tomatoes on a market scale','A market scale with a round face and the numbers 0 to 7. Tomatoes lie on the plate. The pointer stands at 2.')
# ---- 2-03
F=Figure();px,py=200,14;Ln=140
F.line(130,py,270,py,w=6);F.circle(px,py+3,3.4,fill='ink')
for a,d in((-24,0),(0,1),(24,0)):
    x,y=px+Ln*sin(radians(a)),py+Ln*cos(radians(a))
    if d:F.line(px,py,x,y,w=1.4,dash=True,stroke='grey');F.circle(x,y,15,dash=True,w=1.4,stroke='grey')
    else:F.line(px,py,x,y,w=2.2);F.circle(x,y,15,fill='mgrey',w=2.4)
xl,xr=px-Ln*sin(radians(24)),px+Ln*sin(radians(24));yy=py+Ln*cos(radians(24))
F.curvearrow([(xl+6,yy+30),(px,yy+46),(xr-6,yy+30)],stroke='red',w=3)
T(F,px,yy+64,'from side to side: about 1 second',bold=True);T(F,xl-22,yy+4,'clap!',anchor='end');T(F,xr+22,yy+4,'clap!',anchor='start');F.label('thread,\n1 metre long',px+32,py+72,330,60)
fig('2-03',1,F,'The stone that shows one second','A stone hangs on a thread 1 metre long and swings from the left side to the right side. From side to side it takes about one second. At each side the class claps.')
# ---- 2-04
F=Figure()
def ring(x,y,r,ns,hands=False):
    F.circle(x,y,r,fill='white',w=3);[T(F,*pol(x,y,r-14,90-30*n),str(n),bold=True,size=16) for n in ns]
    F.dot(x,y,2.6)
C=((88,82),(304,82),(88,266),(304,266))
ring(*C[0],70,());F.line(88,12,88,152,w=1.6,dash=True,stroke='blue');F.line(18,82,158,82,w=1.6,dash=True,stroke='blue')
ring(*C[1],70,(12,3,6,9));ring(*C[2],70,range(1,13));ring(*C[3],70,range(1,13))
x,y=C[3];F.line(x,y,x,y-46,w=4,stroke='blue');F.line(x,y,*pol(x,y,30,-210),w=6.5,stroke='red');F.circle(x,y,4.5,fill='ink')
for (x,y),n,t in zip(C,'1234',('fold it','first 12, 3, 6, 9','then the others','two hands')):F.mark(x-76,y-62,int(n));T(F,x,y+86,t,bold=True)
fig('2-04',1,F,'Four steps to a model clock',"Four pictures. 1: a round carton with two folds. 2: the numbers 12, 3, 6 and 9 are written. 3: all twelve numbers. 4: a short hand and a long hand are added; the clock shows 10 o'clock.")
F=Figure();x,y=200,128
F.circle(x,y,84,fill='white',w=3);[T(F,*pol(x,y,69,90-30*n),str(n),bold=True,size=17) for n in range(1,13)]
[T(F,*pol(x,y,104,90-30*n),str(5*n),color='blue',size=15) for n in range(1,13)];[F.line(*pol(x,y,84,90-6*n),*pol(x,y,80 if n%5 else 77,90-6*n),w=1.2) for n in range(60)]
F.line(x,y,x,y-54,w=3.4,stroke='blue',dash=True);F.line(x,y,*pol(x,y,54,60),w=4,stroke='blue');A=[pol(x,y,43,a) for a in(88,75,64)];F.curvearrow(A,stroke='red',w=2.6);F.circle(x,y,4.5,fill='ink')
T(F,332,40,'from 12 to 1:\n5 minutes',bold=True,color='red');T(F,62,24,'minutes',color='blue')
fig('2-04',2,F,'The way of the long hand','A clock face with the numbers 1 to 12. The long hand goes from 12 to 1, that is 5 minutes. Outside the ring stand the minutes: 5, 10, 15 and so on up to 60 at the 12.')
# ---- 3-01 fig 2
F=Figure();F.rect(6,4,388,214,r=4,fill='white',sw=2.4);[F.circle(18,q,4.5,fill='lgrey',w=1.4) for q in(40,110,180)]
with F.at(112,112,1,28):
    F.path('M0 -92 C26 -60 30 10 0 62 C-30 10 -26 -60 0 -92 Z',fill='mgreen',w=2.4);F.line(0,-88,0,92,w=2.6);[F.path(f'M0 {q} L{s*(19 if -50<q<20 else 13)} {q-14}',w=1.4) for q in range(-62,52,16) for s in(-1,1)]
for q,(a,b) in enumerate((('Name:','mango'),('Where it grows:','near the gate'),('How it looks:','long, dark green'),('It gives us:','fruit and shade'))):
    T(F,204,34+q*48,a,anchor='start',bold=True);T(F,204,53+q*48,b,anchor='start');F.line(204,63+q*48,382,63+q*48,w=1,stroke='grey')
fig('3-01',2,F,'A page of our plant album','A page with a long pressed leaf on the left. On the right: Name: mango. Where it grows: near the gate. How it looks: long, dark green. It gives us: fruit and shade.')
# ---- 3-05 fig 2
F=Figure();road(F,4,66,392,78);[F.rect(12+q*48,103,26,4,fill='white',sw=.8) for q in range(8)]
F.icon('car',46,120,74)
F.line(4,206,396,206,w=2,stroke='green')
for a in(166,232):F.icon('cow',a,172,80)
F.icon('goat',290,182,54)
who(F,352,206,.86,shirt='lgreen',hat='cap',arms=((-24,-42),(24,-50)));F.line(377,130,377,206,w=3.4,stroke=CLAY)
F.sign('warning',338,30,icon='cow',s=62);F.line(338,56,338,66,w=4)
T(F,46,162,'The car waits.',bold=True) if 0 else T(F,62,54,'The driver goes slowly.',bold=True,anchor='middle') if 0 else T(F,8,50,'The driver goes slowly.',bold=True,anchor='start')
T(F,200,222,'The herder leads the animals beside the road.',bold=True)
fig('3-05',2,F,'Animals beside the road','A herder with a stick leads two cows and a goat along the edge of a road. A car comes slowly. A sign with a cow warns the driver.')
# ---- 3-07
F=Figure();R=grid(F,('drum: we beat','shekere: we shake','goje: we pull the bow','flute: we blow'),2,193,138)
x,g,l,t=R[0]
F.path(f'M{x-32} {t+36} L{x+32} {t+36} L{x+20} {t+100} L{x-20} {t+100} Z',fill='mred');F.ellipse(x,t+36,32,9,fill='white');[F.line(x+a,t+44,x+a*.62,t+98,w=1.4) for a in(-28,-14,0,14,28)]
F.line(x+10,t+30,x+56,t+10,w=4);F.circle(x+11,t+29,4.5,fill='ink')
x,g,l,t=R[1]
F.path(f'M{x-6} {t+8} L{x+6} {t+8} L{x+8} {t+40} C{x+40} {t+46} {x+40} {t+102} {x} {t+104} C{x-40} {t+102} {x-40} {t+46} {x-8} {t+40} Z',fill='#ead2a0',w=2.4)
import math as _m
for r in range(4):
    w=(24,33,33,24)[r];yy=t+54+r*13
    F.curve([(x-w,yy),(x,yy+6),(x+w,yy)],w=1.1);[F.circle(x+a*w/3,yy+6*(1-(a/3)**2),3.2,fill='red',w=1) for a in(-3,-2,-1,0,1,2,3)]
[F.path(f'M{x+s*50} {t+50} Q{x+s*58} {t+70} {x+s*50} {t+90}',stroke='blue',w=2.4) for s in(-1,1)]
x,g,l,t=R[2]
F.line(l+18,t+56,l+128,t+56,w=6,stroke=CLAY);F.ellipse(l+134,t+58,33,29,fill='lred',w=2.6);F.circle(l+146,t+76,4,fill='ink');F.line(l+18,t+50,l+160,t+50,w=1.8);F.path(f'M{l+128} {t+60} L{l+133} {t+49} L{l+138} {t+60}',w=2.2)
F.path(f'M{l+72} {t+12} C{l+100} {t+20} {l+112} {t+56} {l+96} {t+92}',w=3.4,stroke='red');F.line(l+72,t+12,l+96,t+92,w=1.4)
x,g,l,t=R[3]
with F.at(x,t+58,1,14):F.rect(-76,-7,152,14,r=5,fill=CLAY,sw=2.4);[F.ellipse(a,0,4,3.4,fill='ink',stroke='none') for a in(-52,2,20,38,56)]
T(F,l+40,t+30,'air',color='blue',bold=True);F.arrow(l+42,t+40,l+45,t+62,stroke='blue',w=2.4)
fig('3-07',1,F,'Four instruments and how we play them','Four pictures. A drum with a stick: we beat it. A shekere, a gourd with a net of beads: we shake it. A goje with one string and a bow: we pull the bow over the string. A flute with holes: we blow it.')
# ---- 3-08
F=Figure();F.line(20,150,380,150,w=2.4)
with F.at(196,70,1,-24):
    F.rect(-128,-6,250,13,r=6,fill=CLAY,sw=2.4)
    F.path('M104 7 L122 7 L128 40 C126 58 96 58 94 40 Z',fill='mgrey',w=2.6)
F.label('handle (wood)',150,48,120,16);F.label('blade (iron)',284,166,200,134) if 0 else None
fig_h=F
F=Figure()
F.path('M60 34 C130 30 220 34 300 44 L299 58 C220 48 130 44 60 48 Z',fill=CLAY,w=2.4)
F.path('M288 40 L312 42 C314 70 304 104 284 128 L250 118 C272 98 284 70 288 40 Z',fill='mgrey',w=2.6);F.line(250,118,284,128,w=5)
F.path('M20 142 C80 138 160 140 250 142 C262 120 300 118 322 142 L390 142',stroke='green',w=2) if 0 else F.line(8,138,392,138,w=2.4);F.path('M30 138 C44 120 74 120 88 138 M104 138 C118 120 148 120 162 138',fill='lred')
F.label('handle of wood',150,41,120,12);F.label('blade\nof iron',302,84,346,92);T(F,96,154,'ridges')
fig('3-08',1,F,'The parts of a hoe','A hoe from the side. Labels: handle of wood, blade of iron. Below it are the ground and two ridges.')
F=Figure()
def stone(x,g,r=20):F.path(f'M{x-r} {g} C{x-r-4} {g-r*.9} {x-r*.4} {g-r*1.35} {x} {g-r*1.3} C{x+r*.6} {g-r*1.3} {x+r+4} {g-r*.8} {x+r} {g} Z',fill='mgrey',w=2.4)
g=168;F.line(4,g,170,g,w=2.4);stone(52,g);stone(118,g)
with F.at(94,g-27,1,-22):F.rect(-42,-54,84,54,r=5,fill='lblue',sw=2.6);F.ellipse(0,-54,42,8,fill='white',w=2.4)
F.path('M158 60 Q172 74 166 92',stroke='red',w=2.6);F.head(165,98,262,11,fill='red')
g2=168;F.line(214,g2,396,g2,w=2.4);stone(305,g2-8,17);stone(262,g2);stone(348,g2)
F.path('M262 134 L262 104',w=.1);F.path('M254 84 L356 84 C362 130 340 143 305 143 C270 143 248 130 254 84 Z',fill='mgrey',w=2.6);F.ellipse(305,84,52,9,fill='white',w=2.4)
T(F,87,188,'2 stones: it tips over',bold=True);T(F,305,188,'3 stones: it stands firm',bold=True)
fig('3-08',2,F,'Two stones and three stones','Left: a tin on two stones tips over. Right: a pot stands firm on three stones; the third stone is behind the others.')
# ---- 3-09
F=Figure();F.line(4,196,396,196,w=2.4)
hist.hut(F,56,196,1.15);hist.hut(F,346,196,1.15)
who(F,200,196,1.35,shirt='lred',hat='cap',mouth='open',arms=(((-26,-52),(-32,-36)),((28,-46),(12,-34))))
F.path('M146 144 L172 144 L178 178 L140 178 Z',fill='mgrey',w=2.4);F.path('M154 144 C154 134 164 134 164 144',w=2.4);F.line(216,150,182,164,w=4,stroke=CLAY);F.circle(181,164,4.5,fill='ink')
soundw(F,224,92,3,1,r0=10,d=8);soundw(F,134,160,2,-1,r0=6,d=7)
T(F,316,40,'"Good people,\ncome and listen!"',bold=True);F.label('gong',148,150,96,96)
fig('3-09',1,F,'The town crier','A town crier with a cap beats a metal gong with a stick and calls: Good people, come and listen! Two huts stand beside the way.')
F=Figure();F.line(4,184,396,184,w=2.4);hist.donkey(F,200,184,2);
F.path('M168 100 C184 88 214 88 226 100 L224 112 L170 112 Z',fill='mred');F.path('M172 104 C158 110 156 158 170 164 L222 164 C236 158 234 110 222 104 Z',fill='#ead2a0',w=2.6);F.line(178,112,216,112,w=2) if 0 else F.path('M172 112 Q197 120 222 112',w=2)
F.path('M176 82 C184 74 208 74 216 82 L222 102 L170 102 Z',fill='#ead2a0',w=2.4)
T(F,60,52,'one bag on\neach side',bold=True);F.line(102,66,176,130,w=1.2);F.line(102,58,180,90,w=1.2)
who(F,346,184,1.1,shirt='lgreen',hat='cap',arms=((-24,-46),(20,-36)));F.path('M288 72 Q296 124 319 134',w=2.2)
fig('3-09',2,F,'A donkey with its load','A man leads a donkey on a rope. A bag of grain hangs on the side that we see; the top of the other bag is seen behind the back of the donkey.')
# ---- 3-10
F=Figure();T(F,150,10,'simple',bold=True);T(F,308,10,'developed',bold=True)
def tractor(x,y,k=1):
    with F.at(x,y,k):
        F.path('M-6 -46 L46 -46 L50 -22 L-6 -22 Z',fill='mred');F.path('M-34 -76 L4 -76 L4 -72 L-34 -72 Z',fill='mgrey');F.line(-28,-72,-30,-40);F.line(0,-72,0,-44);F.rect(-34,-42,32,20,fill='mred');F.line(34,-46,34,-64,w=4)
        F.circle(-20,-22,22,fill='mgrey',w=3);F.circle(-20,-22,8,fill='white');F.circle(40,-13,13,fill='mgrey',w=3);F.circle(40,-13,4,fill='white')
def harv(x,y,k=1):
    with F.at(x,y,k):
        F.path('M-52 -66 L10 -66 L10 -20 L-52 -20 Z',fill='mgreen');F.path('M10 -72 L36 -72 L42 -44 L42 -20 L10 -20 Z',fill='lblue');F.line(-52,-50,10,-50,w=1.4);F.path('M-30 -66 L-46 -86 L-40 -90 L-20 -66 Z',fill='mgrey',w=1.8)
        F.circle(24,-17,17,fill='mgrey',w=3);F.circle(24,-17,6,fill='white');F.circle(-34,-11,11,fill='mgrey',w=3);F.circle(-34,-11,3.4,fill='white')
        F.path('M42 -30 L62 -16 L62 -6 L46 -6 Z',fill='mgrey',w=1.8);F.circle(72,-16,14,fill='white',w=2);[F.line(*pol(72,-16,14,a),*pol(72,-16,14,a+180),w=1.6) for a in(0,45,90,135)]
for i,t in enumerate(('digging\nthe soil','cutting\nthe rice','cooking')):
    y=22+i*104;F.rect(4,y,392,98,r=6,sw=1.5,fill='white');T(F,48,y+48,t,bold=True);F.line(96,y+8,96,y+90,w=1,stroke='grey');F.line(204,y+8,204,y+90,w=1,stroke='grey')
    ly=y+86
    if i==0:F.tool('hoe',150,y+42,68);T(F,150,ly,'hoe');tractor(322,y+76,.86);F.path(f'M292 {y+62} L262 {y+58} L252 {y+76} M262 {y+58} L240 {y+62} L236 {y+78}',w=3);F.path(f'M226 {y+76} L392 {y+76}',w=1.6);T(F,302,ly,'tractor with plough')
    if i==1:F.tool('sickle',150,y+42,62);T(F,150,ly,'sickle');harv(280,y+76,.84);F.line(216,y+76,392,y+76,w=1.6);[F.path(f'M{q} {y+76} L{q} {y+48} M{q} {y+56} L{q+5} {y+48} M{q} {y+52} L{q-5} {y+45}',stroke='green',w=1.8) for q in range(362,392,8)];T(F,302,ly,'harvester')
    if i==2:
        g=y+74
        for a in(132,168):F.path(f'M{a-9} {g} C{a-11} {g-12} {a-3} {g-16} {a} {g-16} C{a+7} {g-16} {a+11} {g-10} {a+9} {g} Z',fill='mgrey',w=1.8)
        F.icon('fire',150,g-11,26);F.icon('pot',150,g-34,52);T(F,150,ly,'three stones')
        F.rect(224,g-24,88,24,r=3,fill='lgrey');[F.circle(q,g-12,5,fill='white',w=1.6) for q in(246,268,290)];[F.path(f'M{q-5} {g-25} Q{q-6} {g-32} {q} {g-37} Q{q+6} {g-32} {q+5} {g-25} Z',fill='mblue',w=1.2) for q in(256,268,280)];F.line(244,g-38,292,g-38,w=3);F.icon('pot',268,g-52,42);T(F,268,ly,'gas cooker')
        F.rect(346,g-34,20,34,r=4,fill='mred');F.rect(348,g-44,16,10,fill='mgrey',sw=1.8);F.path(f'M356 {g-68} C364 {g-58} 363 {g-48} 356 {g-47} C349 {g-48} 348 {g-58} 356 {g-68} Z',fill='#f7d21e',stroke='red',w=1.8);T(F,356,ly,'lighter')
fig('3-10',1,F,'The same job, simple and developed','Three rows. Digging the soil: a hoe and a tractor with a plough. Cutting the rice: a sickle and a harvester. Cooking: a pot on three stones, a gas cooker and a lighter. Not to scale.')
# ---- 3-11
F=Figure()
F.line(20,132,380,132,w=2);bt.carside(F,46,132,.95)
F.line(178,60,186,45,w=4.6,stroke='red')
F.label('engine\n(inside)',84,76,40,34);F.label('steering wheel',183,51,250,10);F.label('wheel',271,132-22*.95,348,104)
T(F,200,154,'car',bold=True)
y=234;plane(F,196,y,2.1) if 0 else plane(F,206,y,1.5)
with F.at(206,y+22,1):F.rect(-15,-6,29,12,r=5,fill='mred');F.line(7,-6,7,6,w=1.4)
F.label('tail',140,y-26,70,y-34);F.label('wings',206,y-27,274,y-48);F.line(166,y+50,262,y-48,w=.1) if 0 else None;F.label('engine',212,y+23,290,y+40)
T(F,206,y+76,'aeroplane',bold=True)
fig('3-11',1,F,'A car and an aeroplane','A car from the side, front to the left. Labels: engine inside at the front, steering wheel behind the front window, wheel. Below it an aeroplane with labels: tail, wings, engine under the wing.')
F=Figure()
for i,(a,b) in enumerate((('on foot','about 5 weeks'),('with a donkey','about 5 weeks,\nit carries the bags'),('by car','one long day'),('by aeroplane','less than 2 hours'))):
    y=4+i*66;F.rect(4,y,392,60,r=6,fill='white',sw=1.5);T(F,14,y+30,a,anchor='start',bold=True);T(F,386,y+30,b,anchor='end')
    c=188
    if i==0:who(F,c,y+55,.52,shirt='lgreen',hat='hair')
    if i==1:hist.donkey(F,c,y+57,.54)
    if i==2:F.icon('car',c,y+32,74)
    if i==3:plane(F,c,y+30,.5)
F.arrow(200,272,200,296,stroke='red',w=3) if 0 else None
T(F,200,280,'From Kano to Lagos: about 1,000 km',bold=True)
fig('3-11',2,F,'From Kano to Lagos','Four rows from slow to fast. On foot: about 5 weeks. With a donkey: about 5 weeks, it carries the bags. By car: one long day. By aeroplane: less than 2 hours. The way is about 1,000 kilometres.')
S.save()
