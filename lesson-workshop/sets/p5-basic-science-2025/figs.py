from fig import *
import random
YEL='#f2e2b8'
def compasses(F,x,y,R,h,w=6):
    K=(x+R/2,y-h);F.seg(K,(x,y-10),w=w);F.seg(K,(x+R-1,y-22),w=w);F.line(x,y-12,x,y,w=2)
    L=(x+R,y);u=(L[0]-K[0])/dist(K,L),(L[1]-K[1])/dist(K,L);n=(-u[1],u[0]);q=lambda a,b:(L[0]-u[0]*a+n[0]*b,L[1]-u[1]*a+n[1]*b)
    F.polygon([q(0,0),q(12,5),q(44,5),q(44,-5),q(12,-5)],fill='mred',w=1.6);F.polygon([q(0,0),q(5,2),q(5,-2)],fill='ink',w=1)
    F.line(K[0],K[1]-8,K[0],K[1]-24,w=7);F.circle(*K,9,fill='mgrey');return K
def quad(F,cx,cy,k=1,d=78,prop=46,ang=(45,135,225,315)):
    for a in ang:
        p=pol(cx,cy,d*1.414*k,a);F.line(cx,cy,*p,w=11*k);F.line(cx,cy,*p,w=7*k,stroke='lgrey')
    for i,a in enumerate(ang):
        p=pol(cx,cy,d*1.414*k,a);F.circle(*p,prop*k,dash=True,w=1)
        for s in(0,180):
            q=pol(*p,prop*k*.5,a+70+s);F.ellipse(*q,prop*k*.5,6*k,rot=-(a+70),fill='lblue',w=1.4)
        F.circle(*p,9*k,fill='mgrey')
    F.rect(cx-30*k,cy-34*k,60*k,68*k,r=12*k,fill='mblue')
def side(F,x,y,k=1,cam=False):
    with F.at(x,y,k):
        F.line(-52,-4,52,-4,w=7);F.line(-52,-4,52,-4,w=3.6,stroke='lgrey');F.rect(-20,-14,40,24,r=7,fill='mblue')
        for s in(-52,52):F.rect(s-5,-14,10,12,fill='mgrey',sw=1.5);F.ellipse(s,-17,28,3.5,fill='lblue',w=1.4)
        F.line(-12,10,-18,24,w=2.4);F.line(12,10,18,24,w=2.4)
        if cam:F.circle(0,15,6,fill='white',w=1.8);F.dot(0,15,2.4)
def wing(F,x,y,k=1):
    with F.at(x,y,k):
        F.path('M-8 -46 C-8 -60 8 -60 8 -46 L5 44 L-5 44 Z',fill='mblue');F.polygon([(-7,-24),(-78,-6),(-78,8),(-6,2)],fill='lblue');F.polygon([(7,-24),(78,-6),(78,8),(6,2)],fill='lblue')
        F.polygon([(-5,30),(-26,42),(-26,50),(-4,44)],fill='lblue');F.polygon([(5,30),(26,42),(26,50),(4,44)],fill='lblue');F.ellipse(0,-60,20,3.5,fill='lgrey',w=1.5);F.path('M-8 -46 C-8 -60 8 -60 8 -46',w=2)
def heli(F,x,y,k=1):
    with F.at(x,y,k):
        F.polygon([(14,-8),(74,-14),(74,-8),(14,8)],fill='lblue');F.ellipse(-8,0,30,18,fill='mblue');F.line(-8,-18,-8,-32,w=3);F.ellipse(-8,-34,70,4,fill='lgrey',w=1.6);F.ellipse(76,-12,3,14,fill='lgrey',w=1.4)
        F.line(-22,16,-26,30,w=2.4);F.line(6,16,10,30,w=2.4);F.line(-40,30,26,30,w=3)
def tree(F,x,y,k=1):F.icon('tree',x,y,70*k)
def draw(S,I):
    # water
    F=Figure()
    up=[(2,74),(80,92),(160,84),(240,104),(320,98),(396,112)];lo=[(x,y+38) for x,y in up]
    F.polygon([(2,20),(40,34),(80,92),(2,74)],fill='lgreen',w=1.6);F.curve(up,w=2);F.curve(lo,w=2)
    for x in range(14,390,1):
        pass
    F.path('M0 74 L0 74',w=.01)
    for i in range(5):F.arrow(30+i*76,(98,110,108,121,122)[i],62+i*76,(106,108,114,119,127)[i],stroke='blue',w=2.4)
    F.text(30,14,'hill',bold=True);F.text(372,92,'sea',bold=True)
    X=(58,150,236,318)
    for x,l in zip(X,'ABCD'):F.circle(x,184,13,fill='lblue');F.text(x,184,l,bold=True,halo=False)
    for x,tt in zip(X,('nobody\nuses it','washing\nclothes','cattle\ndrink','refuse\nis thrown')):F.text(x,218,tt)
    F.icon('bucket',58,154,1) if 0 else None
    for x,y in zip(X,(128,130,142,146)):F.arrow(x,170,x,y+0,w=1.4,size=8)
    F.text(210,40,'The river flows from the hill to the sea.')
    S.add(I+'1-05',1,F,'A river and its users','A river flows from the hill on the left to the sea on the right. Along it lie four places: A where nobody uses the river, B washing clothes, C cattle drink, D refuse is thrown.')
    # soil
    F=Figure();r=random.Random(2)
    for x0,l in((40,'A'),(230,'B')):
        F.polygon([(x0,40),(x0+130,40),(x0+120,180),(x0+10,180)],fill='white')
        F.polygon([(x0+2,66),(x0+128,66),(x0+120,180),(x0+10,180)],fill='lred')
        for k in range(46):F.dot(x0+16+r.random()*98,74+r.random()*100,1.6,'red')
        if l=='B':
            F.line(x0+5,120,x0+125,120,w=6);F.line(x0+5,120,x0+125,120,w=2.6,stroke='white')
            F.polygon([(x0+1.2,54),(x0+128.8,54),(x0+128,66),(x0+2,66)],fill='mblue',w=1.2)
            for x in(35,65,95):F.arrow(x0+x,72,x0+x,112,stroke='blue',w=2.6)
        else:
            for x in(35,65,95):
                F.arrow(x0+x,72,x0+x,172,stroke='blue',w=2.6)
                for y in(190,204):F.path(f'M{x0+x} {y-6} C{x0+x+6} {y+2} {x0+x+4} {y+6} {x0+x} {y+6} C{x0+x-4} {y+6} {x0+x-6} {y+2} {x0+x} {y-6} Z',fill='mblue',w=1)
        F.path(f'M{x0-4} 206 L{x0+4} 224 L{x0+126} 224 L{x0+134} 206',w=2)
        F.text(x0+65,18,'tin '+l,bold=True)
    F.text(105,244,'water sinks and drips');F.text(295,244,'plastic stops the water');F.text(200,122,'plastic');F.arrow(222,122,234,120,w=1.4,size=7)
    S.add(I+'1-06',1,F,'The plastic test','Two tins with soil and holes in the bottom. Tin A: water sinks through the soil and drips out. Tin B: a sheet of plastic lies in the soil; the water stays above it and nothing drips out.')
    # noise
    F=Figure();DB=[('whisper',30),('talking',60),('busy road',80),('loudspeaker\nnear us',110)];x0,y0,k=56,232,1.65
    for v in range(0,121,20):F.line(x0,y0-v*k,388,y0-v*k,w=.7,stroke='grey');F.text(x0-8,y0-v*k,str(v),anchor='end')
    F.line(x0,y0,388,y0,w=2);F.line(x0,y0,x0,y0-124*k,w=2);F.text(x0-6,14,'dB (about)',anchor='start')
    for i,(n,v) in enumerate(DB):
        x=x0+22+i*81;F.rect(x,y0-v*k,46,v*k,fill='mred' if v>85 else 'mblue');F.text(x+23,y0-v*k-10,str(v),bold=True);F.text(x+23,y0+(18 if i<3 else 26),n)
    F.line(x0,y0-85*k,388,y0-85*k,w=2.4,stroke='red',dash='8 5');F.text(x0+8,y0-85*k-12,'85: danger begins',anchor='start',bold=True)
    S.add(I+'1-07',1,F,'How loud is it?','A bar chart in decibels, about: whisper 30, talking 60, busy road 80, loudspeaker near us 110. A broken line at 85 shows where danger for the ears begins; only the loudspeaker is above it.')
    # plant
    F=Figure();F.plant(['flower','fruit','leaf','stem','root'],x=120,y=0)
    S.add(I+'2-02',1,F,'The parts of a plant','A whole plant with the labels flower, fruit, leaf, stem and root.')
    F=Figure()
    F.path('M30 190 C90 170 130 150 230 104',w=5,stroke='green')
    for x,y,a in((130,152,60),(160,138,-20),(180,130,75),(204,116,-15),(230,104,25)):
        with F.at(x,y,1.5,-a):F.path('M0 0 C6 -9 18 -9 26 0 C18 9 6 9 0 0 Z',fill='mgreen',w=1.2)
    F.path('M88 176 C96 100 130 40 220 34 C300 34 316 110 276 160 C230 200 140 196 88 176 Z',w=2.4);F.line(80,160,94,186,w=4,stroke='red')
    for x,y in((150,74),(186,52),(226,50),(266,64),(290,100),(278,136),(236,170),(190,178),(150,176)):F.path(f'M{x} {y-7} C{x+7} {y+2} {x+5} {y+7} {x} {y+7} C{x-5} {y+7} {x-7} {y+2} {x} {y-7} Z',fill='mblue',w=1)
    F.label('string',88,176,70,222);F.label('drops of water',288,102,330,60,anchor='middle') if 0 else F.label('drops\nof water',292,100,346,70,anchor='start') if 0 else F.text(350,84,'drops of\nwater');F.line(300,96,318,90,w=1.2)
    F.label('clear plastic bag',279,155,330,190,anchor='middle')
    S.add(I+'2-02',2,F,'Leaves give off water','A twig with leaves is tied into a clear plastic bag with a string. Drops of water hang inside the bag.')
    # magnets
    F=Figure()
    def mag(x,y,l,r):
        F.rect(x,y,52,30,fill='mred' if l=='N' else 'mblue');F.rect(x+52,y,52,30,fill='mred' if r=='N' else 'mblue');F.text(x+26,y+15,l,bold=True,size=17,halo=False);F.text(x+78,y+15,r,bold=True,size=17,halo=False)
    for y,A,B,tt in((28,'SN','SN','unlike poles attract'),(104,'SN','NS','like poles repel'),(180,'NS','SN','like poles repel')):
        a='attract' in tt;mag(58,y,*A);mag(238,y,*B);F.text(200,y-13,tt,bold=True)
        if a:F.arrow(170,y+15,192,y+15,stroke='red',w=3);F.arrow(230,y+15,208,y+15,stroke='red',w=3)
        else:F.arrow(50,y+15,16,y+15,stroke='red',w=3);F.arrow(350,y+15,384,y+15,stroke='red',w=3)
    S.add(I+'2-10',3,F,'Like and unlike poles','Three pairs of bar magnets. N beside S: they attract each other. N beside N: they repel. S beside S: they repel.')
    # compasses
    F=Figure();u=40;rx,ry=40,232;F.rect(rx-10,ry,8*u+20,38,fill=YEL)
    for i in range(81):F.line(rx+i*u/10,ry,rx+i*u/10,ry+(15 if i%10==0 else 10 if i%5==0 else 6),w=1.5 if i%10==0 else .8)
    for i in range(9):F.text(rx+i*u,ry+27,str(i),halo=False)
    K=compasses(F,rx,ry-1,4*u,176,8)
    F.labels([('knob: hold here',K[0],K[1]-18),('leg',K[0]+34,K[1]+72),('pencil',rx+4*u-6,ry-32)],'right',256);F.label('steel point',rx,ry-7,74,208)
    F.dim((rx,ry+38),(rx+4*u,ry+38),'radius 4 cm',off=16)
    S.add(I+'3-01',3,F,'Opening the compasses to 4 cm','Compasses stand on a ruler. The steel point is at 0 and the pencil at 4, so the radius is 4 cm. A label shows the knob where the hand holds.')
    # levers
    F=Figure()
    for i,(o,tt,ex) in enumerate((('LTE','first class: T in the middle','pliers, scissors, seesaw'),('TLE','second class: L in the middle','bottle opener, wheelbarrow'),('TEL','third class: E in the middle','tongs, fishing rod, broom'))):
        y=66+i*104;F.rect(20,y,186,8,fill='lred',sw=1.8);xs=(38,113,188)
        for c,x in zip(o,xs):
            if c=='T':F.polygon([(x,y+9),(x-13,y+31),(x+13,y+31)],fill='mgrey');F.text(x+(22 if x<100 else 24),y+22,'T',bold=True)
            if c=='L':F.rect(x-14,y-26,28,25,fill='mblue');F.text(x,y-13,'L',bold=True,halo=False)
            if c=='E':
                if i==0:F.arrow(x,y-34,x,y-2,stroke='red',w=3);F.text(x-14,y-24,'E',bold=True)
                else:F.arrow(x,y+38,x,y+11,stroke='red',w=3);F.text(x+14,y+30,'E',bold=True)
        F.text(222,y-4,tt.replace(': ',':\n'),anchor='start',bold=True);F.text(222,y+32,ex.replace(', ',',\n',1) if len(ex)>27 else ex,anchor='start',size=13)
    F.text(200,338,'T turning point, L load, E effort')
    S.add(I+'3-02',1,F,'Three classes of levers','Three bars. First class: turning point T in the middle between load L and effort E. Second class: load in the middle. Third class: effort in the middle, between turning point and load.')
    F=Figure();cx,y,k=200,92,12;F.polygon([(cx,y+9),(cx-14,y+34),(cx+14,y+34)],fill='mgrey');F.rect(cx-14*k,y,28*k,8,fill=YEL,sw=1.8)
    assert 5*6==3*10
    for n,d in((5,-6),(3,10)):
        for j in range(n):F.rect(cx+d*k-11,y-9-j*9,22,8,r=2,fill='mblue' if d<0 else 'mred',sw=1.3)
        F.line(cx+d*k,y+10,cx+d*k,y+56,w=1,dash='3 3')
        F.text(cx+d*k,y-9*n-14,f'{n} tops',bold=True)
    F.dim((cx-6*k,y+46),(cx,y+46),'6 cm',off=-12) if 0 else None
    for d,l in((-6,'6 cm'),(10,'10 cm')):
        F.arrow(cx,y+52,cx+d*k,y+52,both=True,w=1.4,size=8) if 0 else (F.arrow(cx+d*k/2,y+52,cx+d*k,y+52,w=1.4,size=8),F.arrow(cx+d*k/2,y+52,cx,y+52,w=1.4,size=8));F.text(cx+d*k/2,y+68,l)
    F.line(cx,y+36,cx,y+56,w=1,dash='3 3');F.text(120,y+98,'5 × 6 = 30',bold=True);F.text(280,y+98,'3 × 10 = 30',bold=True)
    S.add(I+'3-02',2,F,'The balanced ruler','A ruler lies with its middle on a pencil. Five bottle tops lie 6 cm to the left of the middle, three tops 10 cm to the right. 5 times 6 is 30 and 3 times 10 is 30, so it is balanced.')
    # kinds
    F=Figure();quad(F,68,86,.5);wing(F,202,92,.72);heli(F,322,92,.62)
    for x,l,a in((68,'A','several\npropellers'),(202,'B','wings'),(322,'C','one large\npropeller')):F.text(x,164,l,bold=True,size=17);F.text(x,186 if '\n' not in a else 194,a)
    F.text(68,2,'from above',size=13);F.text(202,2,'from above',size=13);F.text(322,2,'from the side',size=13)
    S.add(I+'3-05',1,F,'Three kinds of drones','A: a drone with four propellers, seen from above. B: a drone with wings like a small aeroplane, seen from above. C: a drone with one large propeller on top like a helicopter, seen from the side.')
    F=Figure();F.rect(92,60,216,120,r=24,fill='lgrey',sw=2.4);F.line(200,60,200,26,w=5);F.circle(200,22,5,fill='ink')
    for g in(12,22,32):F.path(f'M{200+g*.7:.1f} {22-g*.7:.1f} Q{200+g*1.4:.1f} 22 {200+g*.7:.1f} {22+g*.7:.1f}',w=1.6,stroke='blue')
    for x in(146,254):
        F.circle(x,120,34,fill='white');
        for a in(0,90,180,270):F.arrow(*pol(x,120,17,a),*pol(x,120,32,a),w=2.2,stroke='red',size=8)
        F.circle(x,120,13,fill='mblue')
    F.text(146,200,'left stick',bold=True);F.text(254,200,'right stick',bold=True)
    F.text(76,86,'up',anchor='end');F.text(76,156,'down',anchor='end');F.text(76,121,'turn round',anchor='end') if 0 else F.text(80,121,'turn\nround',anchor='end')
    F.line(80,87,140,92,w=1);F.line(80,155,140,150,w=1);F.line(84,121,112,120,w=1)
    F.text(324,86,'forward',anchor='start');F.text(324,121,'left, right',anchor='start');F.text(324,156,'back',anchor='start')
    F.line(320,87,260,92,w=1);F.line(320,121,288,120,w=1);F.line(320,155,260,150,w=1);F.text(246,14,'radio waves',anchor='start')
    S.add(I+'3-05',2,F,'A remote control','A box with an aerial that sends radio waves and two sticks. Left stick: up, down, turn round. Right stick: forward, back, left, right.')
    # parts
    F=Figure();side(F,196,96,1.95,True)
    F.label('propeller',95,63,70,20);F.label('motor',297,80,330,20);F.label('frame\n(arm)',140,88,52,132);F.label('cover: many\nparts are inside',230,92,314,140);F.label('camera',196,128,196,184);F.label('landing leg',229,138,296,184)
    S.add(I+'3-06',1,F,'A drone from the side','A drone with body and arms seen from the side. Labels: propeller, motor, frame (arm), cover with parts inside, camera below the body and landing leg.')
    F=Figure()
    def bx(x,y,w,h,tx,f):F.rect(x,y,w,h,r=7,fill=f);F.text(x+w/2,y+h/2,tx,halo=False)
    bx(10,14,104,44,'receiver','lblue');bx(10,92,104,44,'sensors','lblue');bx(156,46,96,60,'control\nboard','mred');bx(294,52,96,48,'4 motors','lblue');bx(130,150,148,40,'battery','mgreen')
    F.arrow(114,38,154,62,w=2.4);F.arrow(114,112,154,90,w=2.4);F.arrow(252,76,292,76,w=2.4)
    F.path('M204 150 L204 118',stroke='green',w=0.1);F.arrow(204,149,204,108,stroke='green',w=2.6,dash='6 4');F.path('M130 170 L62 170',stroke='green',w=2.6,dash='6 4');F.arrow(62,170,62,138,stroke='green',w=2.6,dash='6 4');F.path('M278 170 L342 170',stroke='green',w=2.6,dash='6 4');F.arrow(342,170,342,102,stroke='green',w=2.6,dash='6 4')
    F.text(200,212,'full arrow: message    broken arrow: electricity (for all parts)',size=13)
    S.add(I+'3-06',2,F,'What works inside','Receiver and sensors send messages to the control board, and the control board sends messages to the four motors. The battery gives electricity to all; these arrows are broken lines.')
    F=Figure();cx,cy,k=150,132,8
    for a in(45,-45):
        with F.at(cx,cy,1,a):F.rect(-12*k,-1.5*k,24*k,3*k,fill='lred')
    for a in(45,135,225,315):
        p=pol(cx,cy,10.4*k,a)
        with F.at(*p,1,-(a+62)):F.path('M-32 -7 C-20 -10 -8 -3 0 -4 C10 -4 20 -10 32 -7 L32 7 C20 4 8 8 0 4 C-10 8 -20 4 -32 7 Z',fill='lblue',w=1.5)
        F.circle(*p,11,fill='mgrey');F.dot(*p,2)
    F.rect(cx-3*k,cy-3*k,6*k,6*k,fill='mred');F.rect(cx-16,cy-9,32,22,fill='mgreen');F.arrow(cx,cy-12,cx,cy-46,stroke='red',w=3)
    F.text(cx,cy-60,'front',bold=True)
    F.labels([('paper propeller',cx+74,cy-86),('bottle top (motor)',cx+66,cy-52),('matchbox (battery)',cx+17,cy+2),('body 6 cm by 6 cm',cx+24,cy+18),('arm 24 cm',cx+50,cy+42)],'right',262)
    S.add(I+'3-06',3,F,'Our paper model from above','Two strips of carton of 24 cm lie across each other like an X. In the middle a square of 6 cm by 6 cm with a matchbox as battery. On each end a bottle top as motor and a paper propeller. A red arrow shows the front.')
    # forces
    F=Figure()
    for x,tt,l,w,m in((70,'climbs',64,38,'lift larger\nthan weight'),(200,'hovers',50,50,'lift equal\nto weight'),(330,'comes down',34,58,'lift smaller\nthan weight')):
        side(F,x,104,.72);F.arrow(x,88,x,88-l,stroke='blue',w=4);F.arrow(x,122,x,122+w,stroke='red',w=4)
        F.text(x+10,88-l+6,'lift',anchor='start');F.text(x+10,122+w-8,'weight',anchor='start')
        F.text(x,204,tt,bold=True);F.text(x,230,m)
    S.add(I+'3-07',1,F,'Lift and weight','Three drones from the side. First: the lift arrow is longer than the weight arrow; it climbs. Second: both arrows are equal; it hovers. Third: the lift arrow is shorter than the weight arrow; it comes down.')
    F=Figure()
    F.path('M60 74 C80 26 180 26 200 74 C180 62 160 62 153 72 C140 62 120 62 107 72 C100 62 80 62 60 74 Z',fill='lblue')
    for x in(60,107,153,200):F.line(x,73,130,150,w=1.4)
    F.circle(130,160,12,fill='mgrey');F.circle(300,160,12,fill='mgrey')
    F.arrow(130,176,130,204,stroke='red',w=3);F.arrow(300,176,300,234,stroke='red',w=5)
    for x in(84,130,176):F.arrow(x,112 if x!=130 else 106,x,80,stroke='blue',w=2.4)
    F.text(40,118,'air\npushes');F.text(130,222,'falls slowly',bold=True);F.text(300,252,'falls quickly',bold=True)
    S.add(I+'3-07',2,F,'The paper parachute','Left: a stone hangs by threads on a square of paper; air pushes up against the paper and it falls slowly. Right: the same stone without paper falls quickly.')
    # tech
    F=Figure();F.table([['Sensor','What it tells'],['satellite receiver (GPS)','the place on the earth'],['compass','the direction: where is north?'],['height sensor','how high the drone is'],['distance sensor','what is near: wall, tree']],widths=[1,1.15],w=376,align='start')
    S.add(I+'3-08',1,F,'Four sensors of a drone','A table. Satellite receiver (GPS): the place on the earth. Compass: the direction. Height sensor: how high the drone is. Distance sensor: what is near.')
    F=Figure();u=52;x0,y0=52,286;c=lambda s:(x0+('ABCDEF'.index(s[0])+.5)*u,y0-(int(s[1])-.5)*u)
    for i in range(7):F.line(x0+i*u,y0,x0+i*u,y0-5*u,w=1.2,stroke='grey')
    for i in range(6):F.line(x0,y0-i*u,x0+6*u,y0-i*u,w=1.2,stroke='grey')
    for i,l in enumerate('ABCDEF'):F.text(x0+(i+.5)*u,y0+16,l,bold=True)
    for i in range(5):F.text(x0-16,y0-(i+.5)*u,str(i+1),bold=True)
    b,m,e=c('B1'),c('B4'),c('E4');F.path(f'M{b[0]} {b[1]-14} L{m[0]} {m[1]} L{e[0]-28} {e[1]}',stroke='red',w=3);F.arrow(e[0]-40,e[1],e[0]-20,e[1],stroke='red',w=3);F.arrow(b[0],b[1]-60,b[0],b[1]-80,stroke='red',w=3)
    for s,tt,f in(('B1','home','lblue'),('B4','clinic','lred'),('E4','field','lgreen')):
        p=c(s);F.rect(p[0]-23,p[1]-13,46,26,r=5,fill=f,sw=1.4);F.text(*p,tt,halo=False,size=13)
    F.icon('tree',*c('D2'),46)
    S.add(I+'3-08',2,F,'The way on the grid','A grid with letters A to F to the right and numbers 1 to 5 upwards. Home is at B1, the clinic at B4, the field at E4 and a tree at D2. The red way goes from B1 up to B4 and then right to E4.')
    # benefits
    F=Figure()
    for i,(x,y,tt) in enumerate(((102,8,'health'),(298,8,'farm'),(102,164,'rescue'),(298,164,'maps and buildings'))):
        F.rect(x-92,y,184,146,r=8,stroke='grey',sw=1.4);F.text(x,y+133,tt,bold=True);side(F,x-(36 if i in(0,3) else 0),y+32,.62,i in(2,3))
        with F.at(x,y):
            if i==0:
                F.line(-36,44,-36,52,w=1.4);F.rect(-48,52,24,18,fill='white',sw=1.6);F.line(-36,55,-36,67,w=3,stroke='red');F.line(-42,61,-30,61,w=3,stroke='red')
                F.rect(20,72,58,42,fill='lred');F.polygon([(14,72),(49,46),(84,72)],fill='mred');F.rect(43,92,13,22,fill='white',sw=1.4);F.line(49,58,49,70,w=3,stroke='white');F.line(43,64,55,64,w=3,stroke='white');F.arrow(-22,64,10,84,w=2,dash='4 3')
            elif i==1:
                for k in range(7):
                    X=-72+k*24;F.path(f'M{X} 114 L{X} 90 M{X} 104 C{X-10} 98 {X-10} 92 {X-10} 90 M{X} 98 C{X+10} 92 {X+10} 88 {X+10} 84',stroke='green',w=2.6)
                for k in range(-3,4):F.line(k*6,50,k*13,78,stroke='blue',w=1.6,dash='3 4')
                F.line(-80,114,80,114,w=2)
            elif i==2:
                F.polygon([(-4,46),(4,46),(52,114),(-20,114)],fill='lblue',stroke='none');F.icon('tree',-60,88,52);F.icon('tree',66,88,46);F.icon('person',18,94,38);F.line(-86,114,86,114,w=2)
            else:
                F.path('M40 114 L54 34 L68 114 M34 48 L74 48 M46 82 L62 82 M50 58 L64 82 M58 58 L46 82',w=2.2);F.curve([(34,48),(20,56),(4,60)],w=1.4) if 0 else None
                F.line(-24,42,32,46,stroke='red',w=1.8,dash='4 3');F.rect(-78,84,56,30,fill='lgrey');F.polygon([(-84,84),(-50,64),(-16,84)],fill='mgrey');F.line(-40,46,-48,62,stroke='red',w=1.8,dash='4 3');F.line(-88,114,88,114,w=2)
    S.add(I+'3-09',1,F,'Four helpers in the air','Four pictures. Health: a drone carries a small parcel to a clinic. Farm: a drone sprays plants. Rescue: a drone looks for a person between trees. Maps and buildings: a drone looks at a roof and a mast of a power line.')
    # hand
    F=Figure()
    # left hand, palm to us: thumb on the right
    P=[(116,250),(104,190),(74,140)]
    F.path('M150 268 L146 226 C128 206 112 184 106 160 L96 112 C94 98 112 94 116 108 L126 146 L124 74 C124 60 144 60 145 74 L150 140 L156 56 C157 42 177 43 177 57 L176 142 L190 70 C193 57 212 61 210 75 L202 152 C204 168 206 172 210 176 L236 152 C248 142 262 156 252 168 L222 206 C214 220 212 226 212 268 Z',fill='lred',w=2.4)
    F.label('1 permission',246,158,304,206);F.label('2 place',204,68,300,60);F.label('3 weather',168,46,206,14) if 0 else F.label('3 weather',168,48,250,16);F.label('4 battery',133,66,96,24);F.label('5 parts',102,106,44,84)
    S.add(I+'3-10',1,F,'Five fingers, five checks','A hand with five labels. Thumb: 1 permission. Pointing finger: 2 place. Middle finger: 3 weather. Ring finger: 4 battery. Little finger: 5 parts.')
    # places
    F=Figure()
    for i,(x,y,l,ok) in enumerate(((102,8,'A',0),(298,8,'B',0),(102,164,'C',0),(298,164,'D',1))):
        F.rect(x-92,y,184,146,r=8,stroke='grey',sw=1.4);F.circle(x-76,y+17,12,fill='lblue');F.text(x-76,y+17,l,bold=True,halo=False);side(F,x+(0 if i!=1 else -36),y+(34 if i!=1 else 60),.6)
        F.line(x-86,y+114,x+86,y+114,w=2);F.text(x,y+131,('over people','near an airport','near power lines','over an open field')[i],bold=True)
        with F.at(x,y):
            if i==0:
                for k in range(6):F.icon('person',-65+k*26,92,40)
            elif i==1:
                with F.at(50,30,1,-14):
                    F.path('M-36 0 C-30 -9 26 -9 34 -2 C36 2 30 6 24 6 L-34 6 Z',fill='lgrey');F.polygon([(-34,0),(-44,-18),(-36,-18),(-24,-6)],fill='mgrey');F.polygon([(-6,2),(-22,20),(-12,20),(10,3)],fill='mgrey')
                F.rect(20,86,50,28,fill='lblue');F.rect(56,66,14,48,fill='lgrey');F.rect(50,56,26,12,fill='mblue')
            elif i==2:
                for X in(-66,66):F.path(f'M{X-9} 114 L{X} 48 L{X+9} 114 M{X-15} 62 L{X+15} 62',w=2.2)
                for s in(-14,14):F.curve([(-66+s,62),(s,76),(66+s,62)],w=1.6)
            else:
                for k in range(9):[F.line(-72+k*18,113,-72+k*18+g,103,stroke='green',w=1.8) for g in(-4,0,4)]
    S.add(I+'3-11',1,F,'Where may a drone fly?','Four pictures with a drone. A: over many people. B: near an airport with an aeroplane and a tower. C: near power lines between two masts. D: over an open field without people.')
