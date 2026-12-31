# ---- 2-05 bracket third angle
F=Figure();k=1.95;b=D(F,46,320,k)
Yp=90+20;x0=80+20
pl_=[(0,0),(12,0),(12,78),(80,78),(80,90),(0,90)];rib=[(12,20),(70,78),(12,78)]
eq(70-12,78-20);v=(1.2*6*9+6.8*6*1.2+5.8*5.8/2);eq(v,130.58,.01);vh=2*pi*.55**2*1.2+2*pi*.45**2*1.2;eq(vh,3.81,.02);eq((v-vh)*7.2,913,1.5)
b.poly(pl_,fill='lblue');hat(b,pl_,8,45);b.poly(pl_);b.line((12,20),(70,78));b.line((12,20),(12,78));b.line((12,78),(70,78))
b.line((-4,40),(16,40),'l');b.line((52,74),(52,94),'l');F.text(*b.p((28,60)),'rib',size=13);capt(b,(56,10),'section A-A')
b.poly([(0,Yp),(80,Yp),(80,Yp+60),(0,Yp+60)],fill='lblue')
for q in(15,45):b.circ((52,Yp+q),4.5,'o','white');b.cross((52,Yp+q),4.5,3)
for q in(25,35):b.line((12,Yp+q),(70,Yp+q),'h')
b.line((70,Yp+25),(70,Yp+35),'h');b.line((12,Yp),(12,Yp+60),'h')
b.line((-14,Yp+30),(94,Yp+30),'l');
for q,s_ in((-14,1),(94,-1)):F.line(*b.p((q,Yp+30)),*b.p((q+s_*8,Yp+30)),w=3);F.arrow(*b.p((q,Yp+30)),*b.p((q,Yp+42)),w=1.6);F.text(*b.p((q,Yp+47.5)),'A',bold=True)
capt(b,(26,Yp+51),'plan',halo=False)
b.poly([(x0,0),(x0+60,0),(x0+60,90),(x0,90)],fill='lblue');b.line((x0,78),(x0+60,78));b.poly([(x0+25,20),(x0+35,20),(x0+35,78),(x0+25,78)],'o','white')
for q in(15,45):b.circ((x0+q,40),5.5,'o','white');b.cross((x0+q,40),5.5,3);b.line((x0+q-4.5,78),(x0+q-4.5,90),'h');b.line((x0+q+4.5,78),(x0+q+4.5,90),'h')
b.dim((x0,0),(x0+60,0),'60',12);b.dim((0,0),(80,0),'80',14) if 0 else None;b.dim((0,90),(80,90),'80',-14);b.dim((0,90),(0,0),'90',14);b.dim((x0+60,0),(x0+60,40),'40',14);b.dim((x0+15,0),(x0+45,0),'30',-0) if 0 else None;b.dim((12,0),(12,20),'20',12);b.dim((0,0),(12,0),'12',12);b.dim((80,78),(80,90),'12',10)
F.label('2 × Ø11',*b.p((x0+41,37)),*b.p((x0+44,12)));F.label('2 × Ø9',*b.p((55,Yp+12)),*b.p((92,Yp+4)));third(F,300,60,.9)
fig('2-05',F,'Working drawing of the wall bracket','Third angle projection. Below on the left the front view as section A-A: plate and shelf are hatched as one piece, the rib is left white. Above it the plan with two holes and the cutting plane A-A. On the right the view from the right with the rib as a strip, two holes of 11 mm in the plate.')
# ---- 2-06 vee block
VB=[(-35,0),(35,0),(35,15),(27,15),(27,25),(35,25),(35,60),(25,60),(2,37),(2,30),(-2,30),(-2,37),(-25,60),(-35,60),(-35,25),(-27,25),(-27,15),(-35,15)]
eq(15*sqrt(2),21.21,.01);eq(25*sqrt(2),35.36,.01)
F=Figure();b=D(F,122,190,2.3);b.poly(VB,fill='lblue');b.line((0,-4),(0,66),'l');b.line((2,37),(0,35),'p');b.line((-2,37),(0,35),'p')
b.dim((-25,60),(25,60),'50',-16);b.dim((-35,0),(35,0),'70',16);b.dim((-35,60),(-35,0),'60',14);b.ang((25,60),(0,35),(-25,60),'90°',30) ;capt(b,(0,-18),'front view');b.dim((35,15),(35,25),'10',8);b.line((27,15),(27,25))
bs=D(F,250,190,2.3);bs.poly([(0,0),(50,0),(50,60),(0,60)],fill='lblue')
for z in(15,25):bs.line((0,z),(50,z))
for z in(30,37):bs.line((0,z),(50,z),'h')
bs.dim((0,0),(50,0),'50',16);capt(bs,(25,-18),'view from the left');F.label('bottom of\nthe slot',*bs.p((44,30)),*bs.p((57,50))) if 0 else F.text(*bs.p((25,33.5)),'hidden: slot',size=13,halo=False);F.text(*bs.p((25,20)),'groove',size=13,halo=False)
fig('2-06',F,'The vee-block','Front view with a vee of 90 degrees, 50 mm wide at the top, a slot of 4 mm at its bottom and a groove in each side. The view from the left shows the groove as two full lines and the slot as broken lines.')
F=Figure();b=D(F,200,226,2.3);cz=35+15*sqrt(2);eq(cz+15,71.2,.05)
b.poly(VB,fill='lblue')
# frame
In=47;tp=86;Fr=[(27.5,15.5),(27.5,24.5),(37,24.5),(37,tp),(-37,tp),(-37,24.5),(-27.5,24.5),(-27.5,15.5),(-47,15.5),(-47,tp+10),(47,tp+10),(47,15.5)]
b.poly(Fr,fill='lgrey')
b.circ((0,cz),15,'o','white');hat(b,[pt((0,cz),15,a) for a in range(0,360,6)],7,45);b.circ((0,cz),15)
zt=cz+15;b.poly([(-5,zt),(5,zt),(5,110),(-5,110)],fill='white')
for q in(-4.25,4.25):b.line((q,zt+3),(q,110),'n')
b.poly([(-14,110),(14,110),(14,116),(-14,116)],fill='white');b.line((0,-5),(0,122),'l');b.line((-22,cz),(22,cz),'l')
T1_=(15/sqrt(2),cz-15/sqrt(2));eq(T1_[1]-35,T1_[0],1e-6)
F.dot(*b.p(T1_),3.6);F.dot(*b.p((-T1_[0],T1_[1])),3.6)
b.dim((47,0),(47,cz),'56.2',42);b.line((15,cz),(66,cz),'t');b.line((35,0),(66,0),'t');F.dim(b.p((-47,zt)),b.p((-47,0)),'71.2',22);b.line((-47,zt),(-15,zt),'t');b.line((-47,0),(-35,0),'t')
F.label('screw M10',*b.p((5,100)),*b.p((26,108)));F.label('bar Ø30',*b.p((-9,62)),*b.p((-60,104)));F.label('frame',*b.p((47,80)),*b.p((58,88)))
fig('2-06',F,'Bar in the vee, held by the clamp','A bar of 30 mm touches both faces of the vee at the black dots. Its centre lies 56.2 mm above the ground, its top 71.2 mm. A frame reaches with its feet into the grooves; a screw M10 presses on the bar from above.',2)
# ---- 2-07 casting
eq(120*1.01,121.2,.01);eq(43*1.01,43.43,.01);eq(34*1.01,34.34,.01);eq(43.4*tan(radians(2)),1.52,.02)
F=Figure();b=D(F,60,150,2.2);dr=1.5*1.6;t3=3*1.7
CS=[(-dr*0,43+3),( 0,43)]
out_=[(-dr,0),(120+dr,0),(120,40+t3),(0,40+t3)];b.poly(out_,'h','lred')
for a_,c_ in((0,40),(80,120)):
    P=[(a_,0),(c_,0),(c_,40),(a_,40)];b.poly(P,fill='white');hat(b,P,9,45)
b.line((40,40),(80,40));b.line((40,0),(80,0));b.line((60,-6),(60,50),'l')
for x in(40+t3,80-t3):b.line((x,0),(x,40+t3),'h')
b.dim((0,0),(120,0),'120',18);b.dim((0,40),(0,0),'40',18);b.dim((40,0),(80,0),'Ø40',34) if 0 else F.text(*b.p((60,16)),'Ø40',size=13)
F.label('3 mm for machining',*b.p((30,40+t3/2)),*b.p((22,62)));F.label('casting: Ø34',*b.p((40+t3,28)),*b.p((76,62))) ;F.label('draft',*b.p((121,14)),*b.p((134,30)))
F.text(200,206,'full line: finished part; broken line: casting\n(allowances drawn larger)',size=13)
fig('2-07',F,'Finished part and casting','Section of a block 120 mm long and 40 mm high with an upright hole of 40 mm. Around it the broken outline of the casting: more metal on the top and inside the hole, side faces that slope a little.')
F=Figure();x0_,x1_=50,350
def sand(P):F.polygon(P,fill='lgrey',stroke='none',w=.1);F.dots(P,gap=17,r=1.2)
ypl=120
sand([(x0_,30),(x1_,30),(x1_,210),(x0_,210)])
# cavity: casting lies upside in lower box, wide end at the parting line
cav=[(124,ypl),(276,ypl),(272,170),(128,170)];F.polygon(cav,fill='lred',w=2.4)
F.polygon([(176,ypl-14),(224,ypl-14),(224,184),(176,184)],fill='white',w=2);F.dots([(176,ypl-14),(224,ypl-14),(224,184),(176,184)],gap=9,r=1)
F.polygon([(84,30),(104,30),(98,ypl),(90,ypl)],fill='lred',w=2);F.polygon([(88,ypl),(126,ypl),(126,ypl+9),(88,ypl+9)],fill='lred',w=2);F.polygon([(248,30),(270,30),(266,ypl),(252,ypl)],fill='lred',w=2)
F.rect(x0_,30,300,90,sw=3);F.rect(x0_,120,300,90,sw=3);F.line(x0_-14,120,x1_+14,120,**ST['l'])
F.arrow(94,2,94,26,stroke='red',w=2.4);F.text(100,12,'metal in: sprue',anchor='start',size=13.4);F.text(259,17,'riser',size=13.4);F.text(200,150,'core',size=13.4,bold=True)
F.text(x1_+6,72,'upper\nbox',anchor='start',size=13);F.text(x1_+6,166,'lower\nbox',anchor='start',size=13);F.label('parting line',x0_-10,120,40,232) ;F.text(150,152,'cast-\ning',size=13,halo=False);F.label('sand',320,190,330,232);F.label('core print',180,180,190,232)
fig('2-07',F,'Sand mould in section','A box of two halves filled with sand. Between them lies the parting line. In the lower half the hollow for the casting, widest at the parting line; in it stands a core on its prints. The sprue on the left leads the metal in, the riser on the right lets the air out.',2)
# ---- 2-09 quick return
C_=(0,0);O_=(0,60);cr=30;Lq=140
def cp(i):return pt(O_,cr,90-30*i)
def swing(i):P=cp(i);return degrees(atan2(P[0],P[1]))
sw=[Lq*sin(radians(swing(i))) for i in range(13)];print('  swing',[round(v,1) for v in sw]);
for v,w in zip(sw,(0,24,46,63,70,57,0)):eq(v,w,.6)
eq(degrees(asin(30/60)) if 'asin' in globals() else 30,30)
F=Figure();b=D(F,150,300,1.75)
b.arc(C_,Lq,58,122,'c');b.circ(O_,cr,'n')
for i in range(12):
    P=cp(i);Q=pt(C_,Lq,90-swing(i));b.line(C_,Q,'p' if i not in(4,8,1) else 'n')
    b.F.dot(*b.p(P),2.8);b.text(pt(O_,cr+(6.5 if i not in(4,8) else 7),90-30*i+(0 if i not in(4,8) else (12 if i==4 else -12))),str(i),size=13)
    if i<=4 or i==8:F.dot(*b.p(Q),3)
for i in(4,8):b.line(C_,pt(C_,Lq,90-swing(i)),'o')
b.line(O_,cp(4),'r');b.right(O_,cp(4),C_,8);b.line(O_,C_,'l')
b.pt(O_,'O',150,12);b.pt(C_,'C',-90,14);b.pt(pt(C_,Lq,60),'Q',30,14)
b.ang(pt(C_,10,90),C_,pt(C_,10,60),'30°',46);b.dim((-70,Lq*cos(radians(30))),(70,Lq*cos(radians(30))),'stroke 140',-46)
b.arc(O_,40,-28,208,'r') if 0 else None
F.arc(*b.p(O_),14*1.75,-30,210,w=2,stroke='red') if 0 else None
F.text(334,150,'P goes from 8 over 0\nto 4: 240°, cutting',size=13);F.text(334,216,'P goes from 4 over 6\nto 8: 120°, way back',size=13);F.text(334,262,'OC = 60, OP = 30\nCQ = 140',size=13)
fig('2-09',F,'Crank and slotted lever in twelve positions','C lies 60 mm below O. The crank of 30 mm carries the pin through the points 0 to 11. From C a line through each point gives the lever; its end Q lies 140 mm from C. In the positions 4 and 8 the lever touches the crank circle and stands 30 degrees to the right and to the left.')
F=Figure();x9=lambda i:50+27*i;y9=lambda v:104-v*1.15
for v in(-70,-35,0,35,70):F.line(50,y9(v),374,y9(v),w=1,stroke='mgrey');F.text(42,y9(v),str(v).replace('-','−'),anchor='end',size=13)
for i in range(13):F.line(x9(i),y9(-70),x9(i),y9(70),w=1,stroke='mgrey');F.text(x9(i),y9(-70)+14,str(i),size=13)
F.line(50,y9(0),374,y9(0),w=2)
def sf(t):
    P=pt(O_,cr,90-30*t);return Lq*P[0]/hypot(*P)
F.curve([(x9(t/4),y9(sf(t/4))) for t in range(49)],stroke='red',w=2.8)
for i in range(13):F.dot(x9(i),y9(sw[i]),3)
F.arrow(x9(4),y9(70)-10,x9(8),y9(70)-10,both=True,w=1.6);F.text(x9(6),y9(70)-20,'way back: 4 parts',size=13);F.arrow(x9(0),y9(70)-10,x9(4)-4,y9(70)-10,w=1.6);F.text(x9(2)-10,y9(70)-20,'forward',size=13);F.arrow(x9(8)+4,y9(70)-10,x9(12),y9(70)-10,w=1.6);F.text(x9(10)+8,y9(70)-20,'forward',size=13)
F.text(212,y9(-70)+32,'position of the crank',size=13.4);F.text(8,-14,'way of Q in mm',anchor='start',size=13.4)
fig('2-09',F,'Way of Q against the position of the crank','Curve through 0, 24, 46, 63, 70, 57, 0 and the same below the line. From position 4 to 8 it falls steeply through 140 mm; the way back up needs the eight parts from 8 over 12 to 4.',2)
# ---- 2-10 CAD
F=Figure()
F.rect(8,8,384,206,sw=2.6,r=4);F.rect(8,8,384,28,sw=1.4,fill='lblue');F.rect(8,170,384,22,sw=1.4,fill='lgrey');F.rect(8,192,384,22,sw=1.4,fill='white')
for i in range(8):F.rect(18+i*30,12,22,20,sw=1.3,fill='white')
F.line(23,28,35,16,w=2);F.circle(59,22,6,w=1.8);F.rect(81,17,16,10,sw=1.8);F.arc(119,27,9,0,180,w=1.8);F.text(149,22.5,'A',bold=True,halo=False,size=14)
F.arrow(172,22,188,22,both=True,w=1.4,size=5);F.line(202,17,216,17,w=1.6);F.line(202,27,216,27,w=1.6);F.line(230,28,230,20,w=1.8);F.arc(236,20,6,90,180,w=1.8);F.line(236,14,246,14,w=1.8)
F.arrow(28,154,28,122,w=2);F.arrow(28,154,60,154,w=2);F.text(28,113,'y',bold=True);F.text(68,154,'x',bold=True)
F.polygon([(130,146),(250,146),(250,96),(210,66),(130,66)],fill='lblue');F.line(300,96,300,120,w=1.4);F.line(288,108,312,108,w=1.4);F.rect(296,104,8,8,sw=1.2)
F.text(16,181,'Command: line   first point: 20,20   next point: @60,0',anchor='start',size=13,halo=False);F.text(16,203,'x 84.0  y 41.5     GRID    SNAP    layer: outline',anchor='start',size=13,halo=False)
for n,x,y in((1,270,22),(2,190,106),(3,80,130),(4,376,181),(5,376,203)):step(F,n,x,y)
F.text(342,130,'cursor',size=13);F.text(200,232,'1 tool bar   2 drawing area   3 axes   4 command line   5 status bar',size=13)
fig('2-10',F,'Screen of a drawing program','A window with five numbered places: 1 tool bar with small pictures, 2 drawing area with a part and the cursor, 3 axes x and y, 4 command line with the text of a line command, 5 status bar with position, grid, snap and layer.')
eq(hypot(80,40),89.44,.01);eq(30+50*cos(radians(30)),73.3,.01);eq(20+50*sin(radians(30)),45,1e-9);eq(80*sin(radians(60)),69.28,.01)
F=Figure();b=D(F,64,196,2.6);R_=[]
for C,a in(((90,50),0),((10,50),90),((10,10),180),((90,10),270)):R_+=b.ar(C,10,a,a+90,12)
b.poly(R_,fill='lblue');b.circ((50,30),15,'o','white');b.cross((50,30),15)
for C,n,a in(((10,10),'10,10',30),((90,10),'90,10',150),((90,50),'90,50',210),((10,50),'10,50',-30)):b.circ(C,4,'o','white');b.cross(C,4,3);F.text(*b.p((C[0]+(15 if C[0]<50 else -15),C[1]+(-6 if C[1]>30 else 6))),n,size=13,halo=False,color='red')
F.text(*b.p((63,36)) if 0 else b.p((50,40)) if 0 else b.p((50,8.5)),'Ø30 at 50,30',size=13,halo=False,color='red');b.dim((0,0),(100,0),'100',26);b.dim((100,0),(100,60),'60',20);F.label('R10',*b.p(pt((10,50),10,135)),*b.p((-12,66)));F.label('4 × Ø8',*b.p(pt((90,50),4,60)),*b.p((106,72)));F.arrow(*b.p((0,0)),*b.p((0,22)),stroke='blue',w=1.8) if 0 else None;F.dot(*b.p((0,0)),4);F.text(*b.p((-9,-4)),'0,0',size=13.4,color='red')
fig('2-10',F,'The gasket with its points','A plate of 100 by 60 mm with corners of radius 10 mm. The lower left corner of the rectangle is 0,0. The centres of the four holes of 8 mm are 10,10; 90,10; 90,50 and 10,50, the hole of 30 mm lies at 50,30.',2)
# ---- 2-11 layers
F=Figure()
def sheet(x,y,t,c):
    s_=lambda u,v:(x+u*1.0+v*.42,y-v*.42);F.polygon([s_(0,0),s_(150,0),s_(150,120),s_(0,120)],fill='white',w=1.6,stroke='grey');return s_
def el(s_,cx,cy,r,**k):F.curve([s_(cx+r*cos(radians(a)),cy+r*sin(radians(a))) for a in range(0,360,12)],closed=True,**k)
def six(s_):
    for a in range(0,360,60):el(s_,75+36*cos(radians(a)),60+36*sin(radians(a)),5,w=2.2)
s1_=sheet(20,232,'','');s2_=sheet(20,152,'','');s3_=sheet(20,72,'','')
for r_ in(50,17):el(s1_,75,60,r_,w=2.6)
six(s1_)
el(s2_,75,60,36,**ST['l']);F.seg(s2_(15,60),s2_(135,60),**ST['l']);F.seg(s2_(75,5),s2_(75,115),**ST['l'])
F.arrow(*s3_(25,14),*s3_(125,14),both=True,w=1.3,size=7,stroke='blue');F.text(*s3_(75,30),'Ø90',size=13,color='blue');F.seg(s3_(25,8),s3_(25,60),stroke='blue',w=1.1);F.seg(s3_(125,8),s3_(125,60),stroke='blue',w=1.1)
for y,t,c in((46,'layer DIMENSIONS\nblue, full, 0.25 mm','blue'),(126,'layer CENTRE\nred, chain line, 0.25 mm','red'),(206,'layer OUTLINE\nblack, full, 0.5 mm','ink')):F.text(246,y,t,anchor='start',size=13.4,color=c,bold=False)
fig('2-11',F,'Three layers of one drawing','Three clear sheets above each other: below the outline with circles and holes, in the middle the centre lines with the pitch circle, above the dimension. Each layer has its own name, colour, line type and thickness.')
eq(33*cos(radians(60)),16.5);eq(33*sin(radians(60)),28.58,.01)
F=Figure();b=D(F,200,130,2.1);O=(0,0);b.circ(O,45,'o','lblue');b.circ(O,15,'o','white');b.circ(O,33,'l');b.line((-52,0),(52,0),'l');b.line((0,-52),(0,52),'l')
for i in range(6):
    P=pt(O,33,60*i);b.circ(P,4.5,'o','white');b.line(pt(O,26,60*i),pt(O,40,60*i),'l')
b.ang((33,0),O,pt(O,33,60),'60°',46)
for i,(n,x,y) in enumerate([('33,0',56,10),('16.5,28.6',46,42),('-16.5,28.6',-46,42),('-33,0',-56,10),('-16.5,-28.6',-46,-42),('16.5,-28.6',46,-42)]):
    F.label(f'{i+1}: '+n.replace('-','−'),*b.p(pt(pt(O,33,60*i),4.5,60*i)),*b.p((x,y)),color='red')
b.dim((-45,0),(45,0),'Ø90',112);F.text(*b.p((0,6)),'Ø30',size=13);F.text(*b.p((0,-6)),'0,0',size=13,color='red')
fig('2-11',F,'The flange with six holes','A disc of 90 mm with a bore of 30 mm. Six holes of 9 mm lie 60 degrees apart on the pitch circle of 66 mm. Their centres: 33,0; 16.5,28.6; −16.5,28.6; −33,0; −16.5,−28.6; 16.5,−28.6.',2)
# ---- 3-01 foundations
def earth(F,x0,x1,y,n=None):
    F.line(x0,y,x1,y,w=2.2);x=x0+6
    while x<x1-8:
        for j in range(3):F.line(x+j*4,y+1,x+j*4-5,y+7,w=1)
        x+=26
F=Figure()
def gr(x,y,w=84):earth(F,x-w,x+w,y)
def conc(P):F.polygon(P,fill='lblue',w=2.4);F.dots(P,gap=9,r=1)
for n,x,y,t in((1,104,58,'strip'),(2,300,58,'pad'),(3,104,200,'raft'),(4,300,200,'piles')):
    gr(x,y);step(F,n,x-84,y-42)
    F.text(x,y+82 if n!=4 else y+82,t,bold=True,size=13.4)
for x,y in((104,58),):
    for q in(-46,46):F.polygon([(x+q-6,y-34),(x+q+6,y-34),(x+q+6,y+38),(x+q-6,y+38)],fill='white',w=2);F.hatch([(x+q-6,y-34),(x+q+6,y-34),(x+q+6,y+38),(x+q-6,y+38)],gap=7);conc([(x+q-18,y+38),(x+q+18,y+38),(x+q+18,y+52),(x+q-18,y+52)])
x,y=300,58;conc([(x-7,y-34),(x+7,y-34),(x+7,y+34),(x-7,y+34)]);conc([(x-32,y+34),(x+32,y+34),(x+32,y+52),(x-32,y+52)])
x,y=104,200;conc([(x-70,y+8),(x+70,y+8),(x+70,y+28),(x-70,y+28)])
for q in(-50,50):F.polygon([(x+q-6,y-34),(x+q+6,y-34),(x+q+6,y+8),(x+q-6,y+8)],fill='white',w=2);F.hatch([(x+q-6,y-34),(x+q+6,y-34),(x+q+6,y+8),(x+q-6,y+8)],gap=7)
F.text(x,y+44,'soft soil',size=13)
x,y=300,200;conc([(x-44,y-2),(x+44,y-2),(x+44,y+12),(x-44,y+12)]);conc([(x-7,y-34),(x+7,y-34),(x+7,y-2),(x-7,y-2)])
for q in(-34,0,34):conc([(x+q-5,y+12),(x+q+5,y+12),(x+q+5,y+62),(x+q-5,y+62)])
F.line(x-84,y+56,x-42,y+56,w=1.6);F.line(x+42,y+56,x+84,y+56,w=1.6);F.text(x-64,y+68,'firm',size=13);F.text(x+62,y+68,'ground',size=13)
F.text(x+64,y+34,'soft',size=13)
fig('3-01',F,'Four kinds of foundations','1 strip: a band of concrete under each wall. 2 pad: a square plate under one column. 3 raft: one plate under the whole house on soft soil. 4 piles: long columns through soft soil down to firm ground.')
eq(sqrt(1.8),1.342,.001);eq(sqrt(.9),.949,.001);eq(sqrt(.8),.894,.001)
F=Figure();sc=.2;x0,gy=150,132;X=lambda v:x0+v*sc;Z=lambda v:gy-v*sc
def slab(x1,x2,z1,z2,f='white',h=None,dt=False,g=8):
    P=[(X(x1),Z(z2)),(X(x2),Z(z2)),(X(x2),Z(z1)),(X(x1),Z(z1))];F.polygon(P,fill=f,w=1.8)
    if h is not None:F.hatch(P,gap=g,deg=h)
    if dt:F.dots(P,gap=9,r=1.1)
W2=900
slab(75,W2,-150,0,'lgrey');slab(75,W2,0,150,'white');slab(75,W2,150,175,'white');slab(75,W2,175,275,'lblue',dt=True);slab(75,W2,275,300,'white')
import random as _r
R_=_r.Random(4)
for i in range(26):
    cx,cz=95+31*i,30+R_.random()*30 if i%2 else 95+R_.random()*20;F.polygon([(X(cx)+R_.uniform(4,7)*cos(radians(a)),Z(cz)+R_.uniform(4,7)*sin(radians(a))) for a in range(0,360,72)],w=1.1,fill='mgrey')
slab(-75,75,-600,560,'white',45);slab(-225,225,-750,-600,'lblue',dt=True)
F.line(X(-75),Z(175),X(75),Z(175),w=4,stroke='red');F.line(X(75),Z(175),X(W2),Z(175),w=2.6,stroke='red',dash='8 4')
earth(F,16,X(-75),gy);F.line(X(-225),Z(0),X(-225),Z(-750),w=1.4,dash='5 4');F.line(X(225),Z(-150),X(225),Z(-750),w=1.4,dash='5 4')
F.dim((X(-225),Z(-750)),(X(225),Z(-750)),'450',16);F.dim((X(225),Z(-600)),(X(225),Z(-750)),'150',-14);F.dim((X(-225),Z(0)),(X(-225),Z(-750)),'750',22);F.dim((X(-75),Z(560)),(X(75),Z(560)),'150',-12)
F.dim((X(W2),Z(300)),(X(W2),Z(0)),'300',-12) ;F.label('damp-proof\ncourse',X(-60),Z(175),52,Z(330),color='red')
F.label('screed 25',X(300),Z(288),X(480),Z(570));F.label('concrete slab 100',X(560),Z(230),X(600),Z(430));F.label('sand 25 and\nmembrane',X(130),Z(165),X(440),Z(-400));F.label('hardcore 150',X(870),Z(60),X(900),Z(-250));F.text(X(530),Z(-75),'rammed filling 150',size=13,halo=False);F.text(48,Z(-62),'ground',size=13);F.label('concrete strip',X(150),Z(-690),X(640),Z(-760))
fig('3-01',F,'Strip foundation, wall and ground floor','Section: a concrete strip 450 by 150 mm lies 750 mm deep under a wall of 150 mm. Inside, from below: rammed filling, hardcore 150, sand 25 with the membrane, slab 100, screed 25 mm; the floor lies 300 mm above the ground. The damp-proof course in the wall joins the membrane.',2)
# ---- 3-02 wall
F=Figure();sc=.1;x0,yb=20,296;X=lambda v:x0+v*sc;Z=lambda v:yb-v*sc
DR=(450,1350,0,2025);WN=(1800,3150,900,2025);LT=(225,3375,2025,2250)
def cut_out(row,a,b):
    z=row*225;segs=[(a,b)]
    for o in(DR,WN,LT):
        if o[2]<=z<o[3]:
            n=[]
            for p,q in segs:
                if o[1]<=p or o[0]>=q:n.append((p,q));continue
                if p<o[0]:n.append((p,o[0]))
                if o[1]<q:n.append((o[1],q))
            segs=n
    return segs
tot_=0
for r_ in range(12):
    for a,b_ in cut_out(r_,0,3600):
        ed=[a]+[v for v in range(0 if r_%2==0 else 225,3601,450) if a<v<b_]+[b_]
        for p,q in zip(ed,ed[1:]):
            tot_+=(q-p)/450;F.rect(X(p),Z((r_+1)*225),(q-p)*sc,22.5,sw=1.1,fill='white' if q-p>300 else 'lgrey')
eq(tot_,56,1e-9);eq(8*12-18-15-7,56)
F.rect(X(225),Z(2250),315,22.5,sw=2.2,fill='lred');F.text(X(1800),Z(2137),'lintel 3150',size=13,halo=False)
F.rect(X(450),Z(2025),90,202.5,sw=2.4,fill='white');F.rect(X(1800),Z(2025),135,112.5,sw=2.4,fill='white');F.text(X(900),Z(1100),'door',size=13.4);F.text(X(2475),Z(1450),'window',size=13.4)
F.rect(X(0),Z(2700),360,270,sw=2.6)
F.dim((X(0),Z(0)),(X(3600),Z(0)),'3600 = 8 blocks',34);F.dim((X(0),Z(0)),(X(450),Z(0)),'450',14);F.dim((X(450),Z(0)),(X(1350),Z(0)),'900',14);F.dim((X(1350),Z(0)),(X(1800),Z(0)),'450',14);F.dim((X(1800),Z(0)),(X(3150),Z(0)),'1350',14);F.dim((X(3150),Z(0)),(X(3600),Z(0)),'450',14)
F.dim((X(2475),Z(0)),(X(2475),Z(900)),'900',0) if 0 else None
F.text(200,14,'height 2700 = 12 courses;  sill at 900, heads at 2025',size=13)
fig('3-02',F,'Wall with door and window in stretcher bond','Elevation of a wall of 3600 by 2700 mm: twelve courses of blocks, moved by half a block from course to course; half blocks are grey. Door 900 by 2025 mm, window 1350 by 1125 mm with its sill at 900 mm. One lintel of 3150 mm lies over both.')
F=Figure();y0,T=70,22.5
def wall(p,q):
    P=[(X(p),y0),(X(q),y0),(X(q),y0+T),(X(p),y0+T)];F.polygon(P,fill='white',w=2.6);F.hatch(P,gap=7)
for p,q in((0,450),(1350,1800),(3150,3600)):wall(p,q)
F.line(X(450),y0,X(450),y0-90,w=2.6) if 0 else None
# door leaf opens to the inside (up), hinge left
F.line(X(450),y0+0,X(450),y0-90,w=2.6);F.arc(X(450),y0,90,0,90,w=1.2);F.line(X(450),y0+T,X(1350),y0+T,w=1);F.line(X(450),y0,X(1350),y0,w=1)
for q in(0,T):F.line(X(1800),y0+q,X(3150),y0+q,w=1.2)
F.line(X(1800),y0+T/2,X(3150),y0+T/2,w=1.8,stroke='blue')
F.label('glass',X(2300),y0+T/2,X(2200),y0-30);F.label('hinge side',X(450),y0-6,X(130) if 0 else 48,y0-44);F.label('way of the leaf',*pol(X(450),y0,90,50),208,y0-86)
F.text(330,y0-46,'inside',size=13.4);F.text(32,y0+T+18,'outside',size=13.4);F.dim((X(450),y0+T),(X(1350),y0+T),'900',18);F.dim((X(1800),y0+T),(X(3150),y0+T),'1350',34);F.dim((X(0),y0),(X(0),y0+T),'',0) if 0 else None
fig('3-02',F,'Plan of the same wall','Horizontal cut at 1.2 m. The cut pieces of wall are thick and hatched. The door leaf stands open to the inside, a quarter circle shows its way. The window has two thin lines for the wall edges and a line for the glass.',2)
# ---- 3-03 roofs
eq(degrees(atan2(1.2,2.4)),26.57,.01);eq(hypot(2.4,1.2),2.683,.001);eq(hypot(3,1.5),3.354,.001);eq(7.8/.65,12,1e-9);eq(degrees(atan2(.6,3)),11.31,.01)
F=Figure()
def house(x,y,kind,n):
    I=Iso(F,x,y,1.0);A,B_,H=70,52,34;c='white'
    I.poly([(0,0,0),(A,0,0),(A,0,H),(0,0,H)],'lblue');
    if kind=='flat roof':
        I.poly([(0,0,0),(0,B_,0),(0,B_,H),(0,0,H)],'white');I.poly([(-4,-4,H),(A+4,-4,H),(A+4,-4,H+5),(-4,-4,H+5)],'white');I.poly([(-4,-4,H),(-4,B_+4,H+3),(-4,B_+4,H+8),(-4,-4,H+5)],'white');I.poly([(-4,-4,H+5),(A+4,-4,H+5),(A+4,B_+4,H+8),(-4,B_+4,H+8)],'lred')
    if kind=='lean-to roof':
        I.poly([(0,0,0),(0,B_,0),(0,B_,H+22),(0,0,H)],'white');e=4;s_=22/B_;I.poly([(-4,-e,H-e*s_),(A+4,-e,H-e*s_),(A+4,B_,H+22),(-4,B_,H+22)],'lred')
    if kind=='gable roof':
        h=24;I.poly([(0,0,0),(0,B_,0),(0,B_,H),(0,B_/2,H+h),(0,0,H)],'white');s_=h/(B_/2);e=5;I.poly([(-4,-e,H-e*s_),(A+4,-e,H-e*s_),(A+4,B_/2,H+h),(-4,B_/2,H+h)],'lred')
        I.line((-4,B_/2,H+h),(-4,B_+e,H-e*s_))
    if kind=='hipped roof':
        h=24;I.poly([(0,0,0),(0,B_,0),(0,B_,H),(0,0,H)],'white');e=4;E1,E2,E3=(-e,-e,H),(A+e,-e,H),(-e,B_+e,H);r1,r2=(B_/2,B_/2,H+h),(A-B_/2,B_/2,H+h);I.poly([E1,E2,r2,r1],'lred');I.poly([E1,E3,r1],'mred' if 0 else 'white');I.line(E2,r2)
    step(F,n,x-70,y-104);F.text(x+6,y+16,kind,bold=True,size=13.4)
for n,(x,y,t) in enumerate(((94,124,'flat roof'),(292,124,'lean-to roof'),(94,266,'gable roof'),(292,266,'hipped roof'))):house(x,y,t,n+1)
fig('3-03',F,'Four shapes of roofs','1 flat roof with a very small fall, 2 lean-to roof with one slope, 3 gable roof with two slopes and a triangular end wall, 4 hipped roof with slopes on all sides.')
F=Figure();sc=.054;xm,yp=200,150;X=lambda v:xm+v*sc;Z=lambda v:yp-v*sc
for s_ in(-1,1):
    P=[(X(s_*2400-75),Z(0)),(X(s_*2400+75),Z(0)),(X(s_*2400+75),Z(-1500)),(X(s_*2400-75),Z(-1500))];F.polygon(P,fill='white',w=2.2);F.hatch(P,gap=6)
    F.rect(X(s_*2400)-6,yp-6,12,6,sw=1.8,fill='mred')
    a=(X(s_*3000),Z(-300)-6);r_=(X(0),Z(1200)-6);eq((r_[1]-a[1])/(r_[0]-a[0]),-.5*(1 if s_<0 else -1),1e-6)
    F.line(*a,*r_,w=5.5);F.line(*a,*r_,w=2.2,stroke='lred')
    nx,ny=(-.447 if s_<0 else .447),-.894
    for j in range(5):
        q=mid(a,r_,.06+.215*j);F.rect(q[0]+nx*6-3,q[1]+ny*6-3,6,6,sw=1.4,fill='white')
    F.line(a[0]+nx*11,a[1]+ny*11,r_[0]+(0),r_[1]-12.2,w=2.6,stroke='blue')
    F.line(X(s_*0),yp-10,X(s_*1200),Z(600)-6,w=3);F.rect(a[0]-(4 if s_<0 else 0),a[1]-6,4,16,sw=1.6,fill='white')
F.line(X(-2400),yp-9,X(2400),yp-9,w=5);F.line(X(0),yp-9,X(0),Z(1200)-4,w=4);F.line(X(-2325),yp+4,X(2325),yp+4,w=1.6)
F.dim((X(-2400),Z(-1500)),(X(2400),Z(-1500)),'span 4800',16);F.dim((X(2400),Z(0)),(X(2400),Z(1200)),'1200',58) if 0 else None
F.line(X(2400),yp,378,yp,w=1);F.line(X(0),Z(1200),378,Z(1200),w=1);F.arrow(372,yp,372,Z(1200),both=True,w=1,size=8);F.text(374,Z(600),'rise\n1200',size=13)
F.label('king post',X(0),Z(750),X(-900) if 0 else 128,58);F.label('strut',X(700),Z(330)-4,X(900),yp+28);F.label('tie beam',X(-1400),yp-8,X(-1300),yp+28);F.label('wall plate',X(-2400)-5,yp-3,48,yp+36);F.label('ceiling',X(200),yp+4,X(0),yp+48)
F.label('rafter',*mid((X(-3000),Z(-300)-6),(X(0),Z(1200)-6),.38),74,84);F.label('purlin',*(lambda q:(q[0]+2.7,q[1]-5.4))(mid((X(3000),Z(-300)-6),(X(0),Z(1200)-6),.49)),324,62) ;F.label('sheets',X(500),Z(950)-18,270,40);F.label('ridge',X(0),Z(1200)-10,176,34);F.label('fascia',X(-3000)-2,Z(-300),22,120)
fig('3-03',F,'Section of the gable roof','Between two walls with a span of 4800 mm lies the tie beam on wall plates. Two rafters rise 1200 mm to the ridge and reach 600 mm beyond the walls. King post and struts support them; purlins carry the sheets. The fascia closes the lower end, the ceiling hangs below the tie beam.',2)
# ---- 3-04 shop
F=Figure();sc=.0525;x0,yt=26,40;X=lambda v:x0+v*sc;Yv=lambda v:yt+(4050-v)*sc
L_,W_=6450,4050;eq(225+3450+150+2400+225,L_);eq(3600+450,W_);eq(6.45*4.05,26.12,.005);eq(3.45*3.6+2.4*3.6,21.06,1e-9)
def wl(a,b_,c,d_):
    P=[(X(a),Yv(d_)),(X(c),Yv(d_)),(X(c),Yv(b_)),(X(a),Yv(b_))];F.polygon(P,fill='mgrey',w=2);F.hatch(P,gap=6)
en=(675,1875);sw=(2325,3525);xi=3675;dv=(4050-225-300-900,4050-225-300);rw=(4050/2-450,4050/2+450);bw=(1350,2550)
for a,b_ in((0,en[0]),(en[1],sw[0]),(sw[1],L_)):wl(a,0,b_,225)
for a,b_ in((0,bw[0]),(bw[1],L_)):wl(a,3825,b_,4050)
wl(0,225,225,3825);wl(xi,225,xi+150,dv[0]);wl(xi,dv[1],xi+150,3825);wl(6225,225,6450,rw[0]);wl(6225,rw[1],6450,3825)
def hwin(a,b_,y):
    for q in(0,112,225):F.line(X(a),Yv(y+q),X(b_),Yv(y+q),w=1.2 if q!=112 else 1.6,stroke='ink' if q!=112 else 'blue')
hwin(*sw,0);hwin(*bw,3825)
for q in(0,112,225):F.line(X(6225+q),Yv(rw[0]),X(6225+q),Yv(rw[1]),w=1.2 if q!=112 else 1.6,stroke='ink' if q!=112 else 'blue')
for hx,s_ in((en[0],1),(en[1],-1)):
    F.line(X(hx),Yv(225),X(hx),Yv(825),w=2.4);F.arc(X(hx),Yv(225),600*sc,0 if s_>0 else 90,90 if s_>0 else 180,w=1.1)
F.line(X(xi+150),Yv(dv[1]),X(xi+1050),Yv(dv[1]),w=2.4);F.arc(X(xi+150),Yv(dv[1]),900*sc,270,360,w=1.1)
cy=(4050-225-900-600,4050-225-900);F.rect(X(225+900) if 0 else X(225),Yv(cy[1]),(3450-750)*sc,600*sc,sw=1.4,fill='white');F.text(X(1575),Yv(cy[0]+300),'counter',size=13,halo=False)
F.text(X(1950),Yv(1560),'SHOP\n12.42 m²',bold=True,size=13.4);F.text(X(5050),Yv(1300),'STORE\n8.64 m²',bold=True,size=13.4)
yb=Yv(0)
ch=[0,675,1875,2325,3525,6450]
for a,b_ in zip(ch,ch[1:]):F.dim((X(a),yb),(X(b_),yb),str(b_-a),14)
F.dim((X(0),yb),(X(6450),yb),'6450',36)
F.dim((X(6450),Yv(0)),(X(6450),Yv(4050)),'4050',-0) if 0 else F.dim((X(6450),yb),(X(6450),Yv(4050)),'4050',14)
for a,b_ in((225,3675),(3825,6225)):F.dim((X(a),Yv(4050)),(X(b_),Yv(4050)),str(b_-a),-12)
F.arrow(384,Yv(700),384,Yv(1750),w=2.2);F.text(384,Yv(2020),'N',bold=True) if 0 else F.text(396,Yv(1200),'N',bold=True)
fig('3-04',F,'Floor plan of the shop','Outside 6450 by 4050 mm. On the left the shop, 3450 by 3600 mm, with a counter, an entrance of 1200 mm with two leaves and a shop window of 1200 mm in the front wall, a window in the back wall. On the right the store, 2400 by 3600 mm, with a door of 900 mm from the shop and a window in the right wall.')
F=Figure();sc=.047;x0,yg=26,206;X=lambda v:x0+v*sc;Z=lambda v:yg-v*sc
earth(F,10,392,yg);F.rect(X(-0),Z(300),6450*sc,300*sc,sw=2.2,fill='lgrey');F.rect(X(0),Z(3000),6450*sc,2700*sc,sw=2.6,fill='lblue');F.rect(X(-300),Z(3180),7050*sc,300*sc,sw=2.6,fill='lred')
F.rect(X(en[0]),Z(2400),1200*sc,2100*sc,sw=2.2,fill='white');F.line(X(1275),Z(2400),X(1275),Z(300),w=1.8);F.dot(X(1210),Z(1300),2.2);F.dot(X(1340),Z(1300),2.2)
F.rect(X(sw[0]),Z(2400),1200*sc,1200*sc,sw=2.2,fill='white');F.line(X(2925),Z(2400),X(2925),Z(1200),w=1.4)
F.rect(X(en[0]-150),Z(300),1500*sc,150*sc,sw=1.8,fill='white');F.rect(X(en[0]-300),Z(150),1800*sc,150*sc,sw=1.8,fill='white')
F.text(X(4900),Z(3030),'fascia of the lean-to roof',size=13,halo=False);F.text(X(4900),Z(1700),'wall of the store',size=13,halo=False)
F.dim((X(6450),yg),(X(6450),Z(300)),'300',24);F.dim((X(6450),Z(300)),(X(6450),Z(3000)),'2700',24)
F.line(X(3525),Z(1200),X(3900),Z(1200),w=1);F.line(X(1875),Z(2400),X(3900),Z(2400),w=1,dash='4 4');F.line(X(1875),Z(300),X(3900),Z(300),w=1) if 0 else None
F.arrow(X(3800),Z(300),X(3800),Z(1200),both=True,w=1,size=7);F.text(X(3800)+17,Z(750),'900',size=13);F.arrow(X(450),Z(300),X(450),Z(2400),both=True,w=1,size=7);F.text(X(330),Z(1350),'2100',size=13,rot=-90)
F.dim((X(0),yg),(X(6450),yg),'6450',20)
fig('3-04',F,'Front elevation of the shop','The floor lies 300 mm above the ground, two steps lead to the entrance. The wall is 2700 mm high; the heads of door and shop window are both 2100 mm above the floor, the sill 900 mm. On top the level fascia of the lean-to roof reaches 300 mm beyond the wall at each end.',2)
