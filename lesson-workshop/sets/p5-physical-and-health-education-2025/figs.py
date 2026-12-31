from common import *
from math import hypot
def num(F,x,y,n,fill='white',r=10):F.circle(x,y,r,fill=fill,w=1.8);F.text(x,y,str(n),bold=True,halo=False)
def stick(F,x0,y0,x1,y1,k=1,c='#8a5a2b',w=4.5):
    "hockey stick from the grip x0,y0 to the heel x1,y1, toe turned up to side k"
    d=hypot(x1-x0,y1-y0);ux,uy=(x1-x0)/d,(y1-y0)/d;nx,ny=(-uy*k,ux*k)
    Q=[(x0,y0),(x1-ux*5,y1-uy*5),(x1+ux*2,y1+uy*2),(x1+nx*9+ux*5,y1+ny*9+uy*5),(x1+nx*13-ux*6,y1+ny*13-uy*6)]
    for ww,cc in((w+2.4,'ink'),(w,c)):F.path('M%f %f L%f %f C%f %f %f %f %f %f'%sum(Q,()),w=ww,stroke=cc)
def limb(F,P,w,c):
    for ww,cc in((w+3,'ink'),(w,c)):F.polyline(P,w=ww,stroke=cc)
def foot(F,x,y,left,rot=90,k=.8):
    with F.at(x,y,k,rot,not left):F.path('M-6 14 C-9 8 -5 2 -6 -4 C-8 -14 -2 -18 3 -17 C9 -15 8 -4 5 2 C4 8 6 12 3 15 C0 18 -4 18 -6 14 Z',fill='white' if left else 'mblue',w=1.6)
def run(fig):
    F=Figure();F.rect(70,18,240,150,fill='lgreen',sw=2.2);F.line(54,18,326,18,w=5);F.text(332,20,'rope',anchor='start')
    P=[(130,128),(250,128),(196,46),(280,70)]
    for i,(x,y) in enumerate(P):topman(F,x,y,rot=90,s=1,fill=['mblue',OR,'mgreen',PK][i])
    F.text(158,46,'setter',bold=True,halo=False);F.text(190,182,'back players: two steps in front of the end line')
    F.arrow(228,4,140,106,stroke='red',dash=True,w=2.4) if False else None
    F.curvearrow([(142,112),(156,84),(184,62)],stroke='red',w=2.8);F.curvearrow([(212,38),(246,30),(272,52)],stroke='red',w=2.8);F.curvearrow([(290,56),(304,36),(300,4)],stroke='red',w=2.8)
    num(F,140,84,1);num(F,238,46,2);num(F,322,48,3)
    F.text(60,92,'1 receive\n2 set\n3 send',anchor='end',bold=True) if False else None
    for i,t in enumerate(('1 receive','2 set','3 send')):F.text(8+[0,0,0][i],58+24*i,t,anchor='start',halo=False,size=13.5)
    fig('2-02',1,F,'Three touches in our half of the court','Half a court from above with the rope at the top. Two players at the back, a setter in front at the rope, a fourth player at the right. Red arrows: 1 receive goes from a back player to the setter, 2 set goes along the rope to the fourth player, 3 send goes over the rope.')
    F=Figure();y=150;ground(F,6,394,y);R=man(F,52,y,.88,torso=80,arm=(-40,15),arm2=(-50,10),leg=(-15,-95),leg2=(-118,-160));ball(F,R['hand'][0]+7,R['hand'][1]-2,9)
    R=man(F,150,y,.88,torso=84,arm=(-20,40),arm2=(-30,35),leg=(-112,-165),leg2=(-20,-98));ball(F,R['hand'][0]+5,R['hand'][1]-6,9)
    R=man(F,258,y-30,.88,torso=88,arm=(62,80),arm2=(-40,-10),leg=(-5,-95),leg2=(-96,-104),foot2=-60);ball(F,R['hand'][0]+4,R['hand'][1]-9,9)
    F.line(378,y,378,24,w=5,stroke='grey');F.line(378,34,350,34,w=4,stroke='grey');F.line(350,2,350,52,w=4);F.ellipse(334,46,14,3.6,w=3,stroke='red');F.path('M321 48 L327 66 L341 66 L347 48',w=1.4)
    F.curvearrow([(290,18),(318,4),(342,16)],stroke='red',dash=True,w=2.2) if False else F.arrow(294,22,334,34,stroke='red',dash=True,w=2.2)
    foot(F,68,y+20,False);foot(F,168,y+34,True);F.text(68,y+54,'right foot,\nlong',bold=True);F.text(168,y+66,'left foot,\nshort',bold=True);F.text(262,y+22,'up with the\nright knee',bold=True)
    fig('2-04',1,F,'The lay-up of a right-handed player','Three pictures from left to right: a long step on the right foot with the ball in the hands, a short step on the left foot, then the player jumps with the right knee up and lays the ball towards the board above the ring.')
    F=Figure();F.field_of('hockey')
    fig('2-05',1,F,'The hockey field','A hockey field from above, 91.4 m long and 55 m wide, with a middle line, two further lines across, and a half round shooting circle in front of each goal.')
    F=Figure();y=136;ground(F,6,394,y)
    for i,(x,p,g,t) in enumerate(((62,dict(torso=48,head=30,arm=(-75,-50),arm2=(-70,-55),leg=(-58,-100),leg2=(-96,-128)),2,'stick at the ball'),(186,dict(torso=46,head=28,arm=(-62,-38),arm2=(-60,-45),leg=(-38,-92),leg2=(-122,-138)),8,'weight to the front'),(312,dict(torso=48,head=34,arm=(-45,-25),arm2=(-50,-30),leg=(-36,-94),leg2=(-126,-146)),12,'push, no swing'))):
        R=man(F,x,y,.86,**p,shirt=['mblue','mblue','mblue'][i]);hx,hy=R['hand'];d=R['hand2'];hxx=hx+g;stick(F,(R['hand2'][0]+hx)/2-8,hy-14,hxx,y-7,-1);bx=hxx+16+(8 if i==2 else 0);ball(F,bx,y-7,6)
        num(F,x-6,y+18,i+1);F.text(x+2,y+40,t)
        if i==2:F.arrow(bx+7,y-7,bx+20,y-7,stroke='red',w=2.4)
    fig('2-05',2,F,'The push pass','Three pictures of a player with a low back: 1 the stick touches the ball. 2 the weight goes to the front foot. 3 the stick pushes the ball away along the ground, without a swing.')
    F=Figure()
    for i,x in enumerate((60,140,220,300)):
        F.circle(x,96,9,fill='mgreen',w=1.8)
    P=[(20,96)]+[(60+40*i,(56 if i%4==0 else 136 if i%4==2 else 96)) for i in range(7)]+[(340,96)]
    F.curvearrow([(20,118),(60,56),(100,96),(140,136),(180,96),(220,56),(260,96),(300,136),(352,86)],stroke='red',dash=True,w=2.6)
    F.text(60,120,'bottle') ;ball(F,20,118,7)
    F.text(300,54,'from above',halo=False)
    for x0,t,kk in((110,'tap: flat side at the ball',1),(290,'turn the stick, tap back',-1)):
        ball(F,x0,212,9);bx=x0+kk*18;stick(F,bx+kk*24,172,bx,216,kk) ;F.arrow(x0-kk*14,212,x0-kk*50,212,stroke='red',w=2.8);F.text(x0,246,t,bold=True)
    fig('2-06',1,F,'Left and right with the stick','Above: a dashed red line shows the way of the ball in and out round four bottles. Below: the stick on the right side of the ball taps it to the left; then the stick is turned over and taps it to the right.')
    F=Figure();F.field_of('handball')
    fig('2-07',1,F,'The handball court','A handball court from above, 40 m long and 20 m wide, with a middle line. Before each goal is the 6 m line of the goal area and the broken 9 m line.')
    F=Figure();F.rect(150,2,100,12,fill='white',sw=2.4);F.text(276,9,'goal',anchor='start');F.line(20,14,380,14,w=2)
    F.arc(200,14,96,180,360,w=3)
    F.text(162,70,'goal area',halo=False);topman(F,200,34,rot=-90,s=.95,fill=YE);F.text(182,36,'goalkeeper',halo=False,anchor='end')
    for x,y in((128,112),(166,128),(272,112)):topman(F,x,y,rot=-90,s=.95,fill='mred',arms=[25,-25])
    F.text(66,136,'the fence',bold=True)
    X=234
    for x,y,l in((226,206,True),(250,176,False),(226,146,True)):foot(F,x,y,l,rot=0,k=.85)
    F.text(272,206,'left',anchor='start');F.text(272,176,'right',anchor='start');F.text(272,150,'left, stop,\nthrow',anchor='start')
    F.arrow(232,126,240,22,stroke='red',dash=True,w=2.4);F.text(120,206,'steps of a right-\nhanded player',bold=True)
    fig('2-08',1,F,'Three steps, a shot and the fence of defenders','A goal and its goal area from above. A goalkeeper stands in front of the goal, three defenders with open arms outside the line. Footprints left, right, left stop before the line; a dashed red arrow leads to a corner of the goal.')
    F=Figure();F.field_of('tennis',labels=False)
    x0,y0,w=16,14,322;kk=w/23.77;q=1.37*kk;H=10.97*kk
    F.rect(x0,y0,w,q,fill='lgrey',sw=2);F.rect(x0,y0+H-q,w,q,fill='lgrey',sw=2);F.line(x0+w/2,y0-8,x0+w/2,y0+H+8,w=5)
    F.text(x0+w/2,y0+H*.36,'net',bold=True);F.text(x0+w/2+44,y0+H*.68,'service\nbox',halo=False,size=13);F.text(x0+w/2-44,y0+H*.68,'service\nbox',halo=False,size=13)
    F.text(x0+7,y0+H*.3,'baseline',anchor='start',halo=False);F.label('service\nline',x0+w/2+6.4*kk,y0+H*.3,x0+w/2+6.4*kk+22,y0+H*.3,anchor='start')
    F.text(x0+w/2,y0+H+62,'grey strips: only for doubles, 1.37 m each',bold=True)
    fig('2-09',1,F,'Lines and parts of the tennis court','A tennis court from above, 23.77 m by 10.97 m: baseline, service line, service boxes and net. The grey strips along the sides belong to the court only in doubles.')
    F=Figure()
    def bx(x,y,w,t,c):F.rect(x-w/2,y-18,w,36,r=6,fill=c,sw=2);F.text(x,y,t,bold=True,halo=False)
    bx(70,90,112,'deuce 40 : 40',YE);bx(222,40,116,'advantage A','lblue');bx(222,140,116,'advantage B','lred');bx(346,40,84,'game A','mblue');bx(346,140,84,'game B','mred')
    F.arrow(112,71,163,50,w=2.6);F.arrow(112,109,163,130,w=2.6);F.arrow(281,40,303,40,w=2.6);F.arrow(281,140,303,140,w=2.6)
    F.curvearrow([(222,60),(196,86),(128,86)],stroke='red',dash=True,w=2.4);F.curvearrow([(222,120),(196,96),(128,96)],stroke='red',dash=True,w=2.4)
    F.text(236,92,'point lost: back to deuce',anchor='start',color='ink')
    fig('2-09',2,F,'From deuce to game','From deuce, 40 to 40, an arrow goes to advantage A or to advantage B. From advantage an arrow goes to game; a dashed red arrow leads back to deuce when the point is lost.')
    F=Figure()
    for i,(t,c) in enumerate((('on the plate','lgreen'),('for keeping clean','lblue'))):F.rect(4+200*i,4,192,218,r=8,fill=c,sw=2);F.text(100+200*i,20,t,bold=True,halo=False)
    F.path('M50 88 C24 78 24 48 50 36 C76 48 76 78 50 88 Z',fill='green',w=1.8);F.line(50,40,50,100,w=1.8,stroke='ink');[F.line(50,60+k*10,50+s*13,52+k*10,w=1.2) for k in(0,1,2) for s in(-1,1)];F.text(50,114,'dark leaves',halo=False)
    F.icon('orange',146,68,56);F.text(146,114,'fruits',halo=False);F.icon('beans',50,162,56);F.text(50,206,'beans',halo=False)
    F.circle(140,168,18,fill='#c98aa8',w=1.8);F.curve([(130,154),(126,168),(130,182)],w=1.2);F.curve([(150,154),(154,168),(150,182)],w=1.2);F.polyline([(140,150),(136,138)],w=2);F.polyline([(140,150),(145,137)],w=2);F.text(146,206,'onion',halo=False)
    F.icon('chewing stick',250,68,56);F.text(250,114,'chewing stick',halo=False)
    F.path('M328 86 C322 60 328 40 346 38 C364 40 370 60 364 86 C356 96 336 96 328 86 Z',fill=YE,w=1.8);[F.line(330+j*8,46,333+j*7,90,w=.9) for j in range(5)];[F.line(327,54+j*10,366,54+j*10,w=.9) for j in range(4)];F.text(346,114,'sponge gourd',halo=False)
    F.path('M224 176 C222 160 232 148 250 148 C268 148 278 160 276 176 C270 188 230 188 224 176 Z',fill='#5b5048',w=1.8);F.text(250,206,'black soap',halo=False)
    F.path('M322 158 L370 158 L364 188 L328 188 Z',fill='#8a5a2b',w=1.8);F.ellipse(346,158,24,7,fill='#f5ecc4',w=1.8);F.text(346,206,'shea butter',halo=False)
    fig('3-02',1,F,'Plants on the plate and plants for keeping clean','Two boxes. On the plate: dark leaves, fruits, beans, onion. For keeping clean: chewing stick, sponge gourd, black soap, shea butter.')
    F=Figure()
    for i,(t,r,c) in enumerate((('the way is open',26,'mgreen'),('asthma: the way is narrow',9,'mred'))):
        x=100+200*i;F.circle(x,62,44,fill='#e6a9a0',w=2.2);F.circle(x,62,r,fill='white',w=2.2);F.text(x,124,t,bold=True)
        F.arrow(x,62-r+3,x,62+r-3,w=1.6,both=True,stroke='blue') if i==0 else None
    F.line(309,62,340,18,w=1.3);F.text(352,10,'little air',anchor='middle');F.text(100,14-4,'much air') if False else F.label('much air',120,55,166,18)
    F.text(200,146,'a small tube of the lungs, cut across, much enlarged')
    fig('3-06',1,F,'A small tube of the lungs','Two small tubes of the lungs cut across. Left the way of the air is wide open. Right, in asthma, the wall is thick and the way is narrow.')
    F=Figure()
    def cellr(x,y,r=13):F.ellipse(x,y,r,r*.8,fill='mred',w=1.7);F.ellipse(x,y,r*.45,r*.3,fill='lred',w=1)
    def sick(x,y,a):
        with F.at(x,y,1,a):F.path('M-17 6 C-10 -12 10 -12 17 6 C8 -2 -8 -2 -17 6 Z',fill='mred',w=1.7)
    for j,t in enumerate(('round and soft: the blood flows','stiff and curved: the cells get stuck')):
        y=40+104*j;F.path(f'M20 {y-28} L380 {y-28} L380 {y+28} L20 {y+28} Z',fill='white',stroke='none',w=0);F.line(20,y-28,380,y-28,w=3.4);F.line(20,y+28,380,y+28,w=3.4);F.text(200,y+44,t,bold=True)
    for x,y in((46,30),(92,50),(140,32),(190,48),(238,30)):cellr(x,y)
    F.arrow(280,40,360,40,stroke='red',w=3)
    for x,y,a in((60,130,10),(150,154,-20),(268,138,40),(286,158,-35),(300,143,95),(322,144,15),(268,156,-70),(346,138,60),(344,158,-10)):sick(x,y,a)
    fig('3-06',2,F,'Red blood cells in a small vessel','Above: round red blood cells flow through a small blood vessel. Below: in sickle cell disease the cells are curved like a sickle and get stuck in the vessel.')
    F=Figure();W=126
    def c(i):return 4+(i%3)*133,4+(i//3)*140
    for i,t in enumerate(('away from heat','cool: 20 minutes','rings off','cover loosely','get help')):
        x,y=c(i) if i<3 else (70+(i-3)*133,144);cell(F,x,y,W,130,t,num=i+1)
        if i==0:F.icon('fire',x+36,y+62,56);man(F,x+88,y+104,.62,**RUN)
        if i in(1,2,3):
            limb(F,[(x+12,y+88),(x+44,y+82),(x+78,y+80)],15,SKIN);[limb(F,[(x+76,y+76+4*k),(x+100-(6 if k==2 else 0),y+70+7*k)],5,SKIN) for k in range(3)]
        if i==1:F.circle(x+79,y+79,6,fill='mred',w=1.2);F.path(f'M{x+40} {y+18} L{x+66} {y+18} C{x+76} {y+18} {x+76} {y+24} {x+76} {y+32}',w=9) if False else None;F.icon('tap',x+62,y+34,40);F.path(f'M{x+75} {y+42} L{x+75} {y+73} L{x+83} {y+73} L{x+83} {y+42} Z',fill='lblue',stroke='blue',w=1.2);F.path(f'M{x+26} {y+96} L{x+100} {y+96} L{x+92} {y+106} L{x+34} {y+106} Z',fill='mgrey',w=1.5)
        if i==2:F.circle(x+88,y+36,9,w=4,stroke=OR);F.arrow(x+92,y+66,x+89,y+50,stroke='red',w=2.4)
        if i==3:F.path(f'M{x+36} {y+66} C{x+50} {y+58} {x+66} {y+60} {x+76} {y+66} L{x+76} {y+94} C{x+60} {y+100} {x+46} {y+98} {x+36} {y+96} Z',fill='white',w=1.8);F.text(x+58,y+46,'clean cloth',size=13)
        if i==4:
            F.rect(x+46,y+18,38,70,r=6,fill='grey');F.rect(x+50,y+25,30,50,r=2,fill='white');F.text(x+65,y+48,'112',bold=True,halo=False,size=14)
    fig('3-07',1,F,'First help for a burn in five steps','Five pictures: 1 a person runs away from a fire. 2 water from a tap runs over a burnt arm for 20 minutes. 3 a ring is taken off the finger. 4 a clean cloth lies loosely over the burn. 5 a phone with 112.')
    F=Figure();y=130;ground(F,10,390,y)
    man(F,206,y-12,1.25,torso=180,head=180,arm=(-4,-2),leg=(48,-4),leg2=(44,-4),at='hip',foot=80,foot2=80,shirt='mgreen',shorts='mblue');F.rect(252,y-42,62,40,r=10,fill=OR,sw=2);F.text(283,y-21,'bag',halo=False)
    F.arrow(350,y-2,350,y-46,w=2,both=True);F.text(354,y-60,'30 cm',bold=True);F.text(110,y+20,'flat on the back');F.text(284,y+20,'legs up');F.text(140,44,'loosen tight clothes, let air come',bold=True)
    fig('3-08',1,F,'Help for a person who has fainted','A person lies flat on the back. The lower legs lie on a bag, about 30 cm high. Text: loosen tight clothes, let air come.')
    F=Figure()
    with F.at(258,92,1,90):man(F,0,0,1.35,torso=90,head=98,arm=(-28,118),arm2=(4,-2),leg=(-6,-90),leg2=(-93,-91),at='hip',flip=True,shirt='mgreen',shorts='mblue')
    F.text(200,14,'on the side, seen from above',bold=True);F.label('hand under the cheek,\nhead a little back',190,104,92,50,anchor='middle');F.label('mouth low',176,104,70,122);F.label('upper knee\nbent',258,128,292,164)
    fig('3-08',2,F,'On the side: the way of the air stays open','A person lies on the side, seen from above. The head is a little back, the mouth is low, one hand is under the cheek and the upper knee is bent.')
    F=Figure();y=176;ground(F,60,340,y)
    R=man(F,222,y,1.2,torso=40,head=36,arm=(-70,-60),leg=(-86,-96),leg2=(-78,-92),shirt=OR);m_=mid(R['hip'],R['neck'],.62)
    man(F,182,y-72,1.2,torso=82,arm=('to',m_[0]-2,m_[1]-11,1),arm2=('to',m_[0]+4,m_[1]+14,-1),leg=('to',168,y-7,1),leg2=('to',190,y-7,1),at='hip',foot=0,foot2=0)
    F.label('between the\nshoulder blades',m_[0],m_[1]-10,300,44,anchor='start');F.text(200,y+22,'up to 5 blows with the heel of the hand; look after each one',size=13.5)
    fig('3-09',1,F,'Blows on the back in severe choking','A helper stands at the side of a person who leans well forward, holds the chest with one hand and gives blows between the shoulder blades with the other hand.')
    F=Figure();y=176;ground(F,40,240,y)
    h_=(150,y-72);man(F,*h_,1.2,torso=72,head=60,arm=(-100,-60),leg=('to',144,y-7,1),leg2=('to',160,y-7,1),at='hip',foot=0,foot2=0,shirt=OR)
    man(F,118,y-70,1.25,torso=78,head=84,arm=('to',172,y-94,-1),leg=('to',110,y-7,1),leg2=('to',126,y-7,1),at='hip',foot=0,foot2=0)
    F.arrow(204,y-86,182,y-100,stroke='red',w=3)
    for i,t in enumerate(('fist above the navel,','below the ribs','quickly inwards and','upwards, up to 5 times')):F.text(226,52+20*i+(8 if i>1 else 0),t,anchor='start',bold=i<2)
    F.text(140,y+22,'only an adult or trained helper',bold=True);F.text(330,150,'never for practice\non a person',bold=True)
    fig('3-09',2,F,'The pull above the navel','A helper stands behind a person and holds both hands above the navel. A red arrow shows the pull inwards and upwards. Text: only an adult or trained helper, never for practice on a person.')
