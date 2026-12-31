from common import *
def num(F,x,y,n,fill='white'):F.circle(x,y,10,fill=fill,w=1.8);F.text(x,y,str(n),bold=True,halo=False)
def bat(F,x,y,a,s=1,fill='mred'):
    "bat or racket: handle at x,y, pointing to angle a"
    p=pol(x,y,13*s,a);q=pol(x,y,24*s,a);F.line(*pol(x,y,-3*s,a),*p,w=5);F.circle(*q,10*s,fill=fill,w=1.8)
def racket(F,x,y,a,s=1):
    p=pol(x,y,16*s,a);q=pol(x,y,27*s,a);F.line(*pol(x,y,-4*s,a),*p,w=4.5)
    with F.at(*q,1,a):F.ellipse(0,0,12*s,9*s,fill='white',w=2.2);[F.line(i*s,-7*s,i*s,7*s,w=.8) for i in(-5,0,5)];[F.line(-10*s,i*s,10*s,i*s,w=.8) for i in(-3,3)]
def oval(F,cx,cy,S,r,**k):
    "track: straights 2S long, bends of radius r; gives p(share of the round from the finish line, counter-clockwise, off = outwards)"
    import math
    F.polygon([(cx+S+r*cos(radians(q)),cy-r*sin(radians(q))) for q in range(-90,91,6)]+[(cx-S+r*cos(radians(q)),cy-r*sin(radians(q))) for q in range(90,271,6)],**k) if k.get('w') else None
    L1=2*S;L2=math.pi*r;T=2*L1+2*L2
    def p(q,off=0):
        d=(q%1)*T;R=r+off
        if d<L2:a=-90+180*d/L2;return (cx+S+R*cos(radians(a)),cy-R*sin(radians(a)))
        d-=L2
        if d<L1:return (cx+S-d,cy-R)
        d-=L1
        if d<L2:a=90+180*d/L2;return (cx-S+R*cos(radians(a)),cy-R*sin(radians(a)))
        d-=L2;return (cx-S+d,cy+R)
    return p
def run(fig):
    F=Figure();cx,cy,R=130,132,92
    parts=[('sleep',20,30,'lblue'),('get ready',6,8,'white'),('school',8,14,YE),('home duties\nand homework',14,16,'white'),('movement',16,17,'mgreen'),('rest, meal,\nfamily',17,20,PK)]
    assert sum(b-a for _,a,b,_ in parts)==24
    A=lambda h:90-15*h
    for t,a,b,c in parts:
        P=[(cx,cy)]+[pol(cx,cy,R,A(a+(b-a)*i/24)) for i in range(25)];F.polygon(P,fill=c,w=1.6)
    for h,t in((0,'12 midnight'),(6,'6 a.m.'),(12,'12 noon'),(18,'6 p.m.')):
        x,y=pol(cx,cy,R+(14 if h in(0,12) else 26),A(h));F.text(x,y,t)
    F.text(*pol(cx,cy,56,A(25)),'sleep\n10 hours',bold=True,halo=False);F.text(*pol(cx,cy,60,A(11)),'school',bold=True,halo=False);num(F,*pol(cx,cy,78,A(16.5)),1);num(F,*pol(cx,cy,66,A(18.5)),2);num(F,*pol(cx,cy,66,A(15)),3);num(F,*pol(cx,cy,66,A(7)),4)
    for i,t in enumerate(('movement:\n60 minutes','rest, meal,\nfamily','homework,\nhome duties','wash, eat,\nway to school')):num(F,290,62+46*i,i+1);F.text(306,62+46*i,t,anchor='start',size=13.5)
    fig('1-05',1,F,'One day of Amina: 24 hours','A circle of 24 hours. Sleep from 8 in the evening to 6 in the morning, 10 hours. Then getting ready, school from 8 to 2 o\'clock, homework and home duties, one hour of movement, rest and meal with the family.')
    F=Figure();x=150;R=front(F,x,262,1.6,arm=(-52,-60),arm2=(232,240),leg=(-80,-86),leg2=(260,266),shirt='mgreen',shorts='mblue')
    hx,hy=R['head']
    for t,px,py,lx,ly in(('hair tied back,\nno pins',hx+15,hy-6,250,hy-2),('no chain,\nno earrings',R['neck'][0]+4,R['neck'][1]-2,250,hy+30),('light shirt',x+16,(R['hip'][1]+R['neck'][1])/2+8,250,(R['hip'][1]+R['neck'][1])/2+9),('no ring, no watch,\nshort nails',*R['hand'],250,R['hand'][1]+17),('shorts that\nlet me run',x+18,R['hip'][1]+14,250,R['hip'][1]+58),('laces tied',*R['toe'],250,R['toe'][1]-4)):
        F.line(px,py,lx-6,ly,w=1.4);F.text(lx,ly,t,anchor='start')
    x0=36
    for i,t in enumerate(('chain','ring','watch')):
        y=40+72*i;F.circle(x0+12,y,25,fill='white',w=1.6)
        if i==0:F.ellipse(x0+12,y,11,14,w=3,stroke=OR)
        if i==1:F.circle(x0+12,y+3,9,w=4,stroke=OR);F.polygon([(x0+12,y-15),(x0+18,y-9),(x0+12,y-3),(x0+6,y-9)],fill='mblue',w=1.4)
        if i==2:F.rect(x0+7,y-18,10,36,fill='grey',sw=1.2);F.circle(x0+12,y,10,fill='white',w=2);F.polyline([(x0+12,y-6),(x0+12,y),(x0+16,y+2)],w=1.5)
        F.line(x0-6,y+18,x0+30,y-18,w=4,stroke='red');F.text(x0+12,y+36,t)
    fig('1-07',1,F,'Dressed for a safe game','A pupil from the front. Labels: hair tied back, no pins; no chain, no earrings; light shirt; no ring, no watch, short nails; shorts that let me run; laces tied. At the left a chain, a ring and a watch are crossed out.')
    F=Figure();cx,cy=200,112
    oval(F,cx,cy,100,84,fill='lred',w=2);oval(F,cx,cy,100,56,fill='lgreen',w=2);p=oval(F,cx,cy,100,70,w=0,stroke='none')
    names=['1','2','3','4']
    X,Y=p(0);F.line(X,cy+56,X,cy+84,w=4,stroke='red');F.text(X-10,cy+100,'start and finish',anchor='middle')
    for i in range(4):
        P=p(.25*i+.012);topman(F,*P,rot=[0,150,180,-20][i],s=.9,fill=['mblue',OR,'mgreen',PK][i]);q=p(.25*i+.012,-28 if i!=9 else 0);num(F,*q,i+1)
    for a in(.10,.36,.62,.88):F.arrow(*p(a),*p(a+.05),w=3)
    F.text(cx,cy-8,'1 round = 400 m',bold=True,halo=False);F.text(cx,cy+12,'4 × 100 m',bold=True,halo=False)
    fig('1-09',1,F,'Where the four runners stand in 4 × 100 m','A running track from above. Runner 1 stands at the start and finish line, runners 2, 3 and 4 after each quarter of the round. Arrows show that all run in the same direction, against the hands of a clock.')
    F=Figure();y=130;ground(F,10,390,y);F.rect(86,y+2,220,8,fill=YE,sw=1.4)
    A=man(F,140,y,1.05,torso=76,arm=(-15,12),arm2=(-150,-70),leg=(-15,-100),leg2=(-118,-165),shirt=OR);B=man(F,240,y,1.05,torso=78,arm=(188,186),arm2=(-20,60),leg=(-10,-95),leg2=(-116,-160),shirt='mblue')
    hx,hy=A['hand'];gx,gy=B['hand'];F.line(hx-4,hy+3,gx+3,gy+1,w=8);F.line(hx-3,hy+3,gx+2,gy+1,w=4.6,stroke='mred')
    F.text(84,52,'"Hand!"',bold=True);F.arrow(300,70,352,70,w=3);F.text(196,y+26,'the zone');F.text(110,y+48,'coming runner',bold=True);F.text(286,y+48,'waiting runner jogs',bold=True)
    fig('1-09',2,F,'The change from behind','Two runners from the side run to the right. The one behind calls "Hand!" and puts the baton into the open hand, which the one in front holds back. A coloured strip on the ground marks the zone.')
    F=Figure()
    for i,(t,n,ext) in enumerate((('800 m',2,0),('1,500 m',3,.75))):
        cx,cy=101+198*i,100;oval(F,cx,cy,36,60,fill='lred',w=1.8);oval(F,cx,cy,36,24,fill='lgreen',w=1.8)
        F.text(cx,14,t,bold=True,size=17);p=oval(F,cx,cy,36,42,w=0,stroke='none')
        X,Y=p(0);F.line(X,cy+24,X,cy+60,w=4,stroke='red');F.text(X-26,cy+74,'finish',halo=False)
        for a in(.12,.62):F.arrow(*p(a),*p(a+.07),w=3)
        if ext:
            X,Y=p(1-ext);F.line(X,cy-24,X,cy-60,w=4,stroke='blue');F.text(X+4,cy-72,'start',anchor='middle')
        else:F.text(X+26,cy+74,'start',halo=False);
        F.text(cx,cy+102,('2 rounds' if not ext else '300 m and 3 rounds'),bold=True);F.text(cx,cy+122,('2 × 400 = 800' if not ext else '300 + 3 × 400 = 1,500'))
    F.text(100,cy+74,'and',halo=False) if False else None
    fig('1-10',1,F,'Rounds of a 400 m track','Two running tracks from above. 800 m: start and finish at the red line, 2 rounds, 2 × 400 = 800. 1,500 m: the start is at the blue line, first 300 m to the finish line and then 3 rounds, 300 + 3 × 400 = 1,500.')
    F=Figure();k=300/42.195
    for i,(t,km,s,c) in enumerate((('5,000 m',5,'track, 12 and a half rounds','mgreen'),('10,000 m',10,'track, 25 rounds',OR),('marathon',42.195,'road, 42.195 km','mblue'))):
        y=20+58*i;F.text(82,y+12,t,anchor='end',bold=True);F.rect(92,y,km*k,24,fill=c);F.text(92+km*k+8 if i<2 else 242,y+12,s,anchor='start' if i<2 else 'middle',halo=False)
    F.line(92,186,392,186);
    for q in(0,10,20,30,40):F.line(92+q*k,186,92+q*k,192);F.text(92+q*k,204,str(q))
    F.text(242,224,'kilometres')
    fig('1-11',1,F,'How long are the long races?','Three bars to scale in kilometres: 5,000 m on the track, 12 and a half rounds; 10,000 m on the track, 25 rounds; marathon on the road, 42.195 km.')
    F=Figure();y=118;ground(F,4,236,y);F.path(f'M236 {y} L236 {y+16} L396 {y+16} L396 {y}',fill=YE,w=1.8);F.rect(168,y+1,40,7,fill='white',sw=1.4)
    man(F,44,y,.8,**dict(RUN,torso=72));man(F,108,y,.8,**RUN);man(F,186,y,.8,torso=90,arm=(35,55),arm2=(-150,-140),leg=(-97,-100),leg2=(8,-95));man(F,264,y-32,.8,torso=92,arm=(65,65),arm2=(40,50),leg=(-20,-55),leg2=(-45,-85));man(F,346,y+3,.8,torso=58,arm=(-5,0),leg=(28,-62),leg2=(28,-62),foot=35,foot2=35)
    F.curvearrow([(200,54),(262,6),(338,44)],stroke='red',dash=True,w=2.2)
    for x,n,t in((78,1,'run-up'),(188,2,'take-off'),(270,3,'flight'),(350,4,'landing')):num(F,x,y+34,n);F.text(x,y+56,t,bold=True)
    F.text(188,y+75,'one foot in the zone')
    fig('2-02',1,F,'The four parts of the running long jump','From left to right: 1 run-up, faster and faster. 2 take-off, one foot pushes in the white zone, the other knee swings up. 3 flight, the legs come forward. 4 landing, both heels in the sand, knees bent, arms forward.')
    F=Figure();cols=[8,92,140,188,236,284,332,394];H=['name','30','35','40','45','50','result'];rows=[('Emeka',['t','t','ct','ccc','']),('Bola',['t','t','t','t','ccc']),('Hauwa',['t','ct','t','cct','ccc'])];res=['40 cm','45 cm','45 cm']
    for j in range(5):F.line(cols[0],10+36*j,cols[-1],10+36*j,w=1.8)
    for x in cols:F.line(x,10,x,154,w=1.8)
    for i,h in enumerate(H):F.text((cols[i]+cols[i+1])/2,28,h,bold=True)
    for j,(n,L) in enumerate(rows):
        y=64+36*j;F.text(50,y,n);F.text(363,y,res[j],bold=True)
        for i,s in enumerate(L):
            X=(cols[i+1]+cols[i+2])/2
            for m,ch in enumerate(s):
                xx=X+(m-(len(s)-1)/2)*14
                if ch=='t':F.path(f'M{xx-5} {y} L{xx-1} {y+5} L{xx+6} {y-6}',w=2.6,stroke='green')
                else:F.line(xx-4,y-5,xx+4,y+5,w=2.4,stroke='red');F.line(xx-4,y+5,xx+4,y-5,w=2.4,stroke='red')
    F.text(200,174,'Heights in cm. Bola is in front: one try at 45 cm. Hauwa: three tries.',size=13)
    fig('2-04',1,F,'Result sheet of three jumpers','A table with the heights 30, 35, 40, 45 and 50 cm. Emeka: clears 30 and 35, clears 40 in the second try, misses 45 three times, result 40 cm. Bola: clears 30 to 45 in the first try, misses 50 three times, result 45 cm. Hauwa: clears 45 in the third try, misses 50 three times, result 45 cm.')
    F=Figure();y=140;ground(F,6,394,y);man(F,70,y,1.05,torso=78,head=66,arm=(-150,-120),arm2=(10,25),leg=(-58,-66),leg2=(-86,-100),foot=-36,shirt='mblue');sport_ball(F,122,y-12,11,'foot')
    F.arrow(136,y-16,262,y-22,dash=True,stroke='red',w=2.4);F.text(66,y+18,'knee over the ball',bold=True)
    x0,x1,t=272,390,y-76;F.path(f'M{x0} {y} L{x0} {t} L{x1} {t} L{x1} {y}',w=5)
    for i in range(1,8):F.line(x0+i*14.7,t+4,x0+i*14.7,y,w=.7,stroke='grey')
    for i in range(1,5):F.line(x0+3,t+i*15,x1-3,t+i*15,w=.7,stroke='grey')
    for x in(x0+22,x1-22):F.line(x,t+3,x,y-2,w=3,stroke='red',dash=True)
    for x in(x0+11.5,x1-11.5):F.text(x,y-18,'2',bold=True)
    F.text((x0+x1)/2,y-18,'1',bold=True);F.text((x0+x1)/2,y+18,'points',bold=True)
    fig('2-07',1,F,'A low shot to the corners','A pupil kicks a ball with the body and the knee over it; it flies low to a goal. The goal is divided by two strips of cloth: the two corners give 2 points, the middle gives 1 point.')
    F=Figure()
    def hand(x,y,m):
        with F.at(x,y,1,0,m):
            F.path('M-4 52 C-8 30 -10 16 -8 6 C-12 -4 -24 -10 -30 -14 C-34 -20 -26 -26 -20 -22 L-2 -10 L-2 -46 C-1 -54 10 -54 11 -46 L13 -14 L18 -50 C20 -58 30 -56 30 -48 L28 -12 L36 -42 C39 -49 48 -46 47 -39 L41 -6 L50 -26 C54 -32 62 -28 60 -21 L48 16 C44 30 38 36 38 52 Z',fill=SKIN,w=2)
    sport_ball(F,100,66,52,'foot');hand(132,96,False);hand(68,96,True)
    F.path('M42 34 L78 86 L100 62 L122 86 L158 34',stroke='red',w=4,dash=True);F.text(100,172,'high ball: the hands form a W',bold=True)
    y=152;ground(F,214,394,y);R=man(F,300,y,1.1,flip=True,torso=62,head=48,arm=(-70,-50),arm2=(-60,-45),leg=(-12,-100),leg2=(-92,-178),shirt=OR);sport_ball(F,R['hand'][0]-9,y-13,11,'foot');F.text(304,172,'low ball: one knee down',bold=True)
    fig('2-07',2,F,'The hands and the knee of the goalkeeper','Left: two open hands behind a ball; a red line shows the letter W between thumbs and first fingers. Right: a goalkeeper with one knee down holds both hands behind a low ball.')
    F=Figure();F.text(120,12,'half a court from above',bold=True);k=13.6;x0,y0=18,28;W,L=15*k,14*k
    F.rect(x0,y0,W,L,fill='lgreen',sw=2.4);cx=x0+W/2
    F.rect(cx-2.45*k,y0,4.9*k,5.8*k,fill='white',sw=2);import math
    th=math.degrees(math.acos((W/2-.9*k)/(6.75*k)));by=y0+1.575*k;yl=by+6.75*k*math.sin(radians(th))
    F.line(x0+.9*k,y0,x0+.9*k,yl);F.line(x0+W-.9*k,y0,x0+W-.9*k,yl);F.arc(cx,by,6.75*k,180+th,360-th)
    F.line(cx-.9*k,y0+1.2*k,cx+.9*k,y0+1.2*k,w=3);F.circle(cx,by,4,w=2.4,stroke='red')
    F.text(cx+3.7*k,y0+4*k,'2',bold=True,size=22,halo=False);F.text(x0+2.2*k,y0+11*k,'3',bold=True,size=22,halo=False);num(F,cx,y0+5.8*k,1,YE)
    F.text(cx+12,y0+11.2*k,'3 points from\nbehind the curve',halo=False)
    gx=262;y=218;ground(F,240,396,y);F.line(388,y,388,96,w=5,stroke='grey');F.line(388,104,366,104,w=4,stroke='grey');F.line(366,72,366,116,w=4);F.ellipse(352,108,12,3.5,w=3,stroke='red');F.path('M341 110 L346 128 L358 128 L363 110',w=1.4)
    R=man(F,276,y,.92,torso=88,arm=(58,78),arm2=(52,74),leg=(-82,-97),leg2=(-90,-100),shirt='mblue');ball(F,R['hand'][0]+3,R['hand'][1]-10,9);F.curvearrow([(300,96),(328,58),(350,98)],stroke='red',dash=True,w=2.2);F.dim(328,108,328,y,'3.05 m') if False else None
    F.arrow(340,118,340,y-2,w=1.8);F.arrow(340,y-2,340,118,w=1.8);F.text(337,176,'3.05 m',anchor='end' if False else 'middle',bold=True);F.text(312,30,'the ring',bold=True)
    fig('2-08',1,F,'The court, the ring and the points','Left: half a basketball court from above with the free-throw line (1 point), the area inside the curved line (2 points) and outside it (3 points). Right: a player throws a ball in a curve to a ring that hangs 3.05 m above the ground.')
    F=Figure()
    for i,(t) in enumerate(('chest pass','bounce pass')):
        y=106+136*i;ground(F,10,390,y);A=man(F,70,y,.92,torso=80,arm=(2,2) if i==0 else (-20,-22),arm2=(-4,-2) if i==0 else (-26,-24),leg=(-58,-88),leg2=(-112,-122),shirt='mblue');B=man(F,340,y,.92,flip=True,arm=(-8,20) if i==0 else (-50,-5),arm2=(2,24) if i==0 else (-46,0),leg=(-78,-94),leg2=(-104,-102),shirt=OR)
        a,b=A['hand'],B['hand']
        if i==0:ball(F,a[0]+11,a[1],9);F.arrow(a[0]+24,a[1],b[0]-8,b[1]+4,stroke='red',w=2.4,dash=True)
        else:
            xb=90+(320-90)*2/3;ball(F,a[0]+11,a[1]+2,9);F.line(a[0]+22,a[1]+8,xb,y-6,stroke='red',w=2.4,dash=True);F.arrow(xb,y-6,b[0]-8,b[1]+3,stroke='red',w=2.4,dash=True);F.path(f'M{xb-8} {y+10} L{xb} {y+2} L{xb+8} {y+10}',w=2.4,stroke='red')
            F.text((90+xb)/2,y+16,'two thirds');F.text(xb+38,y+16,'one third')
        F.text(205,y-(76 if i==0 else 82),t,bold=True)
    fig('2-09',1,F,'Chest pass and bounce pass','Above: a player pushes the ball straight from the chest to the chest of the partner. Below: the ball goes down, touches the ground at two thirds of the way and comes up to the hip of the partner.')
    F=Figure();y=162;ground(F,10,390,y);man(F,96,y,1.15,torso=70,head=82,arm=(-35,25),arm2=(-45,20),leg=(-48,-112),leg2=(-70,-128),shirt='mgreen');F.text(100,y+18,'ready',bold=True);F.text(100,y+36,'knees bent, hands in front')
    R=man(F,290,y,1.15,torso=88,head=106,arm=(48,112),arm2=(38,108),leg=(-68,-104),leg2=(-84,-108),shirt=OR);hx,hy=R['head'];F.circle(hx+4,hy-46,20,fill='white',w=2);F.curve([(hx-14,hy-54),(hx+4,hy-46),(hx+23,hy-52)],w=1.4);F.arrow(hx+40,hy-26,hx+40,hy-60,stroke='red',w=2.8);F.text(296,y+18,'finger tap',bold=True);F.text(296,y+36,'over the forehead')
    fig('2-11',1,F,'Ready position and finger tap','Left: a player with bent knees and hands in front of the body. Right: a player looks up and touches a light ball over the forehead with the finger tips of both hands; an arrow shows it going up.')
    F=Figure();F.rect(90,16,220,150,fill='lgreen',sw=2.2);F.line(74,16,326,16,w=5);F.text(332,18,'rope',anchor='start')
    P={1:(200,136),2:(134,56),3:(266,56)}
    for n,(x,y) in P.items():topman(F,x,y,rot=90,s=1.05,fill=['mblue',OR,'mgreen'][n-1]);num(F,x+(26 if n!=2 else -26),y+4,n)
    F.arrow(182,116,148,80,w=3.4,stroke='red');F.arrow(164,46,232,46,w=3.4,stroke='red');F.arrow(256,82,220,120,w=3.4,stroke='red')
    fig('2-11',2,F,'We change places like the clock','A small court from above with the rope at the top. Player 1 stands at the back, 2 at the rope on the left, 3 at the rope on the right. Red arrows: 1 goes to 2, 2 goes to 3, 3 goes to 1.')
    F=Figure();P=[(110,40),(300,40),(372,120),(38,120)];F.polygon(P,fill='mgreen',w=2.4);F.line(205,40,205,120,w=1.4,stroke='white')
    m1,m2=(74,80),(336,80);F.polygon([(74,80),(336,80),(336,60),(74,60)],fill='white',w=2);[F.line(74+i*18.7,60,74+i*18.7,80,w=.7) for i in range(1,14)];F.line(74,70,336,70,w=.7)
    for x,y0,h in((44,120,66),(366,120,66)):F.line(x,y0,x,y0+h,w=4)
    for x in(116,294):F.line(x,120,x,158,w=3,stroke='grey')
    F.polygon(P,w=2.4);F.polygon([(74,80),(336,80),(336,60),(74,60)],fill='white',w=2);[F.line(74+i*18.7,60,74+i*18.7,80,w=.7) for i in range(1,14)];F.line(74,70,336,70,w=.7)
    F.dim(38,120,372,120,'') if False else None
    F.arrow(200,136,46,136,w=1.8);F.arrow(200,136,364,136,w=1.8);F.text(205,152,'1.525 m wide',bold=True);F.arrow(344,84,382,118,w=1.8) if False else None
    F.text(262,26,'2.74 m from end to end',bold=True);F.text(70,46,'net 15.25 cm',anchor='middle',bold=True) if False else F.label('net 15.25 cm',78,64,52,40,anchor='middle')
    F.arrow(30,150,30,124,w=1.8);F.arrow(30,150,30,184,w=1.8);F.text(52,178,'76 cm high',bold=True,anchor='start')
    ball(F,250,100,6,'white')
    fig('3-05',1,F,'The table and the net','A table for table tennis seen from one end: 2.74 m from end to end, 1.525 m wide, 76 cm high, with a net of 15.25 cm across the middle.')
    F=Figure();x,y=140,74
    F.circle(x,y,56,fill='mred',w=2.4);F.path(f'M{x-17} {y+50} L{x+17} {y+50} L{x+13} {y+132} L{x-13} {y+132} Z',fill=OR,w=2.2)
    F.path(f'M{x+16} {y+136} C{x+44} {y+138} {x+52} {y+116} {x+46} {y+92} C{x+44} {y+72} {x+36} {y+62} {x+26} {y+62} L{x+14} {y+66} L{x+14} {y+136} Z',fill=SKIN,w=2)
    for i in range(3):F.rect(x-22,y+66+i*22,46,20,r=9,fill=SKIN,sw=2)
    F.path(f'M{x+34} {y+66} C{x+26} {y+58} {x+8} {y+46} {x-8} {y+34} C{x-16} {y+30} {x-22} {y+38} {x-14} {y+44} C{x} {y+56} {x+8} {y+64} {x+16} {y+72} Z',fill=SKIN,w=2)
    F.path(f'M{x+38} {y+70} C{x+48} {y+46} {x+56} {y+26} {x+50} {y+20}',w=9);F.path(f'M{x+38} {y+70} C{x+48} {y+46} {x+56} {y+26} {x+50} {y+20}',w=6,stroke='#c79a78')
    F.label('thumb on this side',x-6,y+38,64,150-18,anchor='middle') if False else None
    for t,px,py,ly in(('first finger along the\nedge of the other side',x+54,y+34,70),('thumb on this side',x+20,y+58,116),('three fingers\nround the handle',x+22,y+98,166)):F.line(px,py,232,ly,w=1.4);F.text(238,ly,t,anchor='start')
    fig('3-05',2,F,'Shake hands with the bat','A hand holds a table tennis bat: three fingers go round the handle, the thumb lies on this side of the bat, the first finger along the edge of the other side.')
    F=Figure();y=118;F.rect(92,y,216,8,fill='mgreen',sw=2);F.line(200,y-18,200,y,w=4);F.line(112,y+8,112,y+58,w=4);F.line(288,y+8,288,y+58,w=4);ground(F,6,394,y+58)
    R=man(F,40,y+58,1.0,torso=78,arm=(-40,10),arm2=(-10,20),leg=(-72,-104),leg2=(-98,-110),shirt='mblue');bat(F,*R['hand'],60,.9);L=man(F,360,y+58,1.0,flip=True,torso=78,arm=(-40,10),arm2=(-60,-10),leg=(-72,-104),leg2=(-98,-110),shirt=OR);bat(F,L['hand'][0],L['hand'][1],120,.9)
    F.curvearrow([(104,86),(124,98),(142,y-3)],stroke='red',dash=True,w=2.2);F.curvearrow([(142,y-4),(196,70),(256,y-3)],stroke='red',dash=True,w=2.2);F.curvearrow([(256,y-4),(280,92),(312,82)],stroke='red',dash=True,w=2.2)
    num(F,142,y+24,1);num(F,256,y+24,2);F.text(200,18,'1 my side, 2 your side',bold=True);F.text(200,y+76,'net between the two sides') if False else None
    fig('3-06',1,F,'The way of the ball in the service','Two players at a table with a net. A dashed red line shows the ball: from the bat of the left player to place 1 on the own side of the table, over the net to place 2 on the other side.'.replace('the own side','his side'))
    F=Figure();k=300/23.77;x0,y0=34,16;H=8.23*k
    F.rect(x0,y0,300,H,fill='lgreen',sw=2.6);mx=x0+150
    for s in(-1,1):F.line(mx+s*6.4*k,y0,mx+s*6.4*k,y0+H,w=2)
    F.line(mx-6.4*k,y0+H/2,mx+6.4*k,y0+H/2,w=2);F.line(mx,y0-8,mx,y0+H+8,w=5);F.dim((x0,y0+H),(x0+300,y0+H),'23.77 m',off=22);F.dim((x0+300,y0+H),(x0+300,y0),'8.23 m',off=16)
    F.text(mx,y0+H*.25,'net',bold=True);topman(F,x0+12,y0+H*.62,0,1,'mblue');topman(F,x0+288,y0+H*.3,180,1,OR)
    fig('3-07',1,F,'The tennis court for two players','A tennis court from above, 23.77 m long and 8.23 m wide, with the net across the middle and one player at each end.')
    F=Figure();y=130;ground(F,16,390,y);ps=[(62,dict(torso=88,arm=(-150,-168),arm2=(-10,10),leg=(-72,-98),leg2=(-104,-104)),200,'turn, racket\nback low'),(142,dict(torso=82,arm=(-125,-140),arm2=(-10,20),leg=(-56,-84),leg2=(-116,-118)),210,'step\nforward'),(222,dict(torso=80,arm=(-30,-2),arm2=(-130,-80),leg=(-60,-90),leg2=(-116,-124)),8,'hit beside\nthe body'),(340,dict(torso=84,arm=(40,128),arm2=(-120,-60),leg=(-64,-92),leg2=(-112,-128)),125,'swing up to\nthe shoulder')]
    for i,(x,p,a,t) in enumerate(ps):
        R=man(F,x,y,.98,**p,shirt='mblue');racket(F,*R['hand'],a,.95);num(F,x,y+20,i+1);F.text(x,y+48,t)
        if i==2:ball(F,R['hand'][0]+44,R['hand'][1]-2,6,YE)
    fig('3-07',2,F,'The forehand in four parts','Four pictures of a player from the side: 1 turned, the racket low behind. 2 a step forward. 3 the racket hits the ball beside and in front of the body. 4 the racket goes up to the other shoulder.')
    F=Figure();y=130;ground(F,6,394,y);ps=[(66,dict(torso=86,arm=(-128,-150),arm2=(-112,-162),leg=(-68,-96),leg2=(-106,-106)),205,'two hands, turn,\nracket back low'),(194,dict(torso=80,arm=(-42,-8),arm2=(-60,8),leg=(-56,-88),leg2=(-116,-124)),2,'step, hit in\nfront of the hip'),(324,dict(torso=86,arm=(28,70),arm2=(18,80),leg=(-62,-92),leg2=(-112,-128)),70,'swing up')]
    for i,(x,p,a,t) in enumerate(ps):
        R=man(F,x,y,.98,**p,shirt=OR);racket(F,*R['hand'],a,.95);num(F,x,y+20,i+1);F.text(x,y+48,t)
        if i==1:ball(F,R['hand'][0]+44,R['hand'][1]-2,6,YE)
    fig('3-08',1,F,'The backhand with two hands','Three pictures of a player from the side who holds the racket with both hands: 1 turned, racket low behind. 2 the racket hits the ball in front of the hip. 3 the racket swings up.')
    F=Figure()
    for i,t in enumerate(('0','15','30','40','game')):
        x=10+76*i;h=28+24*i;F.rect(x,160-h,76,h,fill=['white','lblue','lgreen','lred',YE][i],sw=2);F.text(x+38,160-h+15,t,bold=True,size=18,halo=False)
        if i:F.curvearrow([(x-30,160-h+16),(x-8,160-h-10),(x+20,160-h-2)],stroke='red',w=2.2)
    F.text(200,178,'every point is one stair up')
    fig('3-08',2,F,'The stairs of a tennis game','Five stairs with the numbers 0, 15, 30, 40 and the word game. A red arrow goes from each stair to the next one.')
    F=Figure();x=200
    F.path(f'M176 120 C160 116 158 92 172 86 C168 68 190 58 200 68 C210 58 232 68 228 86 C242 92 240 116 224 120 C216 130 184 130 176 120 Z',fill=PK,w=2)
    for P in ([(200,70),(200,124)],[(176,90),(186,96),(188,86)],[(224,90),(214,96),(212,86)],[(172,108),(184,108),(190,116)],[(228,108),(216,108),(210,116)]):F.curve(P,w=1.6)
    F.arrow(236,84,268,58,w=6,stroke='red',size=20) if False else F.arrow(240,82,272,54,w=5,stroke='red');F.arrow(160,106,128,134,w=5,stroke='blue')
    F.rect(276,6,118,150,r=8,fill='lred',sw=2);F.text(335,22,'Stimulant',bold=True,halo=False);F.text(335,42,'faster',bold=True,halo=False);F.text(335,96,'caffeine\nnicotine\ncocaine',halo=False);F.polyline([(286,142)]+[(286+i*7,142+(-14 if i%2 else 0)) for i in range(1,14)]+[(384,142)],w=2.4,stroke='red')
    F.rect(6,38,118,150,r=8,fill='lblue',sw=2);F.text(65,54,'Depressant',bold=True,halo=False);F.text(65,74,'slower',bold=True,halo=False);F.text(65,124,'alcohol\nsleeping tablets\nwithout a doctor',halo=False,size=13.5);F.polyline([(16,174),(36,174),(42,162),(48,174),(82,174),(88,162),(94,174),(114,174)],w=2.4,stroke='blue')
    F.text(200,150,'brain and body',bold=True)
    fig('3-10',1,F,'Two directions: faster and slower','A brain in the middle. A red arrow goes up to a box "Stimulant, faster: caffeine, nicotine, cocaine" with a quick zigzag line. A blue arrow goes down to a box "Depressant, slower: alcohol, sleeping tablets without a doctor" with a slow line.')
    F=Figure()
    for i,(t,c) in enumerate((('Active: the body moves','lgreen'),('Quiet: the body rests','lblue'))):
        x=4+200*i;F.rect(x,4,192,244,r=8,fill=c,sw=2);F.text(x+96,20,t,bold=True,halo=False)
    ground(F,14,186,116);man(F,54,116,.62,torso=78,arm=(-150,-120),arm2=(10,25),leg=(-40,-50),leg2=(-88,-100),shirt='mblue');sport_ball(F,94,104,8,'foot');F.text(56,131,'football',halo=False)
    man(F,146,113,.6,front=True,arm=(20,60),arm2=(160,120),leg=(-70,-100),leg2=(250,280),shirt=OR);F.text(146,131,'dancing',halo=False)
    ground(F,14,186,220);R=man(F,56,214,.56,front=True,arm=(-30,20),arm2=(210,160),leg=(-86,-90),leg2=(266,270));a,b=R['hand2'],R['hand'];F.path(f'M{a[0]} {a[1]} C{a[0]-26} {228} {b[0]+26} {228} {b[0]} {b[1]}',w=2,stroke='red');F.text(56,235,'rope',halo=False)
    for q,r in ((112,192),(128,192),(144,184),(144,200),(160,192),(176,192)):F.rect(q-8,r-8,16,16,sw=1.6,fill='white')
    F.text(146,235,'suwe',halo=False)
    F.rect(216,66,76,34,r=16,fill=OR,sw=2)
    for a in range(6):
        for b in range(2):F.circle(224+a*12,77+b*13,4.4,fill='white',w=1.2)
    F.text(254,131,'ayo',halo=False);F.icon('book',346,84,54);F.text(346,131,'reading',halo=False)
    F.icon('drum',254,186,50);F.text(254,235,'music',halo=False);F.icon('pencil',346,186,50);F.text(346,235,'drawing',halo=False)
    fig('3-11',1,F,'Active and quiet recreation','Two boxes. Active, the body moves: football, dancing, rope, suwe. Quiet, the body rests: ayo, reading, music, drawing.')
