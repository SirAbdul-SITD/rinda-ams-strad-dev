from common import *
def foot(F,x,y,right,fill='white',k=.9):
    with F.at(x,y,k,90,right):F.path('M-6 14 C-9 8 -5 2 -6 -4 C-8 -14 -2 -18 3 -17 C9 -15 8 -4 5 2 C4 8 6 12 3 15 C0 18 -4 18 -6 14 Z',fill=fill,w=1.6)
def limb(F,P,w,c):
    for ww,cc in((w+3,'ink'),(w,c)):F.polyline(P,w=ww,stroke=cc)
def curl(F,x,y,m=1,ears=False,shirt='mblue'):
    "small round child on the back, knees at the chest; m=1 head at the left. ears: hands beside the ears, palms on the mat"
    M=lambda a,b:(x+m*a,y+b)
    limb(F,[M(24,-10),M(2,-32),M(20,-46)],6,SKIN);limb(F,[M(20,-46),M(27,-51)],4,'grey')
    for ww,cc in((15,'ink'),(12,shirt)):F.curve([M(-18,-18),M(-9,-10),M(6,-8),M(22,-11)],w=ww,stroke=cc)
    limb(F,[M(24,-10),M(13,-22)],8,'mgrey')
    F.circle(*M(-25,-31),11,fill=SKIN,w=1.8);F.path('M%f %f Q%f %f %f %f Q%f %f %f %f Z'%(*M(-35,-27),*M(-37,-46),*M(-19,-41),*M(-29,-38),*M(-35,-27)),fill='ink',w=1);F.dot(*M(-19,-33),1.3)
    if ears:limb(F,[M(-12,-20),M(-22,-46),M(-40,-6)],4.6,SKIN);limb(F,[M(-40,-5),M(-46,-4)],3.6,SKIN)
    else:limb(F,[M(-12,-18),M(-2,-26),M(9,-36)],4.6,SKIN)
def phone(F,x,y,s=1,t=''):
    F.rect(x-17*s,y-30*s,34*s,60*s,r=6*s,fill='grey');F.rect(x-13*s,y-24*s,26*s,44*s,r=2,fill='white');F.circle(x,y+25*s,2.5*s,fill='white')
    if t:F.text(x,y-2*s,t,bold=True,halo=False,size=15*max(1,s*.85))
def run(fig):
    F=Figure();B='mblue'
    for i,(x,p) in enumerate(((44,dict(torso=86,arm=(-20,60),arm2=(-140,-100),leg=(-92,-92),leg2=(5,-95))),(148,dict(torso=86,arm=(-20,60),arm2=(-140,-100),leg=(-92,-92),leg2=(10,-90))))):
        kid(F,x,120 if i==0 else 108,.8,**p)
    ground(F,10,186,122);F.arrow(76,84,112,84,w=2.4);F.text(96,142,'skip: step, hop',bold=True)
    ground(F,214,392,122);kid(F,300,86,.8,torso=80,arm=(35,35),arm2=(-160,-150),leg=(6,-14),leg2=(-170,-178),shirt=OR);F.text(303,142,'leap: I fly',bold=True)
    F.path('M284 122 L290 134 L322 134 L328 122',fill='mblue')
    rows=[('skip',[(96,1),(130,1),(190,0),(224,0),(284,1),(318,1)]),('leap',[(120,1),(280,0)])]
    for j,(t,L) in enumerate(rows):
        y=182+j*50;F.text(36,y,t,bold=True);F.line(66,y+24,390,y+24,w=.8,stroke='grey') if j<1 else None
        for x,q in L:foot(F,x,y+(8 if q else -8),q,B if q else 'white')
    F.arrow(146,232,250,226,dash=True);F.text(200,250,'both feet in the air');foot(F,330,262,1,B,.75);F.text(346,262,'right',anchor='start')
    fig('1-05',1,F,'The skip and the leap','Above: a child does a skip, a step and a hop with one knee up; a child leaps over a gutter with one leg in front and one behind. Below: footprints. Skip: right, right, left, left, right, right. Leap: from the right foot far to the left foot. The right foot is blue.')
    F=Figure();y=120;F.rect(6,y,388,8,fill='lblue',sw=1.6);F.b[1]=min(F.b[1],10);k=.86
    kid(F,44,y-24,k,torso=28,head=16,arm=('to',84,y-4,-1),leg=('to',42,y-6,1),foot=0,at='hip')
    kid(F,140,y-52,k,torso=-46,head=-125,arm=('to',174,y-4,1),leg=('to',118,y-8,1),foot=-55,at='hip')
    curl(F,240,y);kid(F,338,y,k,torso=60,arm=(0,5),leg=(-10,-112))
    for i,(x,t) in enumerate(((50,'hands\non the mat'),(146,'chin on chest,\nhips up'),(242,'roll on a\nround back'),(342,'arms to the\nfront, stand up'))):F.circle(x,y+24,10,fill='white');F.text(x,y+24,str(i+1),bold=True,halo=False);F.text(x,y+53,t)
    for x in(84,186,284):F.arrow(x,34,x+24,34,stroke='red',w=2.6)
    fig('1-09',1,F,'The forward roll','Four pictures from left to right on a mat. 1 the child squats with the hands on the mat. 2 the hips go up, the chin is on the chest. 3 the child rolls on the round back. 4 the arms go to the front and the child stands up.')
    F=Figure();y=116;F.rect(76,y,186,8,fill='lblue',sw=1.6);F.b[1]=min(F.b[1],8)
    ground(F,8,78,y+8);R=kid(F,50,y+7,.86,flip=True,torso=62,head=58,arm=(20,30),leg=(14,-128))
    curl(F,170,y,-1,True);F.curvearrow([(150,42),(176,30),(206,42)],stroke='red',w=2.6,both=True)
    # over one shoulder, from above
    F.rect(290,8,96,116,r=4,fill='lblue',sw=1.6);x=338
    F.rect(x-13,56,26,42,r=9,fill='mblue',sw=1.7);F.circle(x,43,11,fill=SKIN,w=1.7);F.path(f'M{x-11} 42 Q{x} 24 {x+11} 42 Q{x} 36 {x-11} 42 Z',fill='ink',w=1)
    limb(F,[(x-12,62),(x-25,56),(x-21,38)],4.6,SKIN);limb(F,[(x+12,62),(x+27,58),(x+24,38)],4.6,SKIN);F.rect(x-12,86,24,14,r=5,fill='mgrey',sw=1.6)
    F.curvearrow([(x+4,108),(x+34,92),(x+38,60),(x+34,18)],stroke='red',w=2.8)
    for x,n,t in((56,1,'squat, back\nto the mat'),(178,2,'hands beside the ears,\nrock up again'),(338,3,'knees go over\none shoulder')):F.circle(x,y+24,10,fill='white');F.text(x,y+24,str(n),bold=True,halo=False);F.text(x,y+53,t)
    F.text(338,y+88,'(from above)')
    fig('1-10',1,F,'Rocking back and over one shoulder','1 a child squats with the back to the mat. 2 the child lies on the round back, knees at the chest, hands beside the ears with the palms on the mat; an arrow shows to and fro. 3 from above: an arrow shows that both knees go to one side past the head, over one shoulder.')
    F=Figure();y=104;X=lambda m:26+m*4.3;ground(F,6,394,y)
    for m in(0,25,50,75):F.icon('flag',X(m)+6,y-68,28);F.line(X(m)-4,y-82,X(m)-4,y,w=2);F.text(X(m)-4 if m else X(m)-2,y+18,f'{m} m',bold=True)
    F.line(X(85)-4,y-30,X(85)-4,y,dash=True,w=2);F.text(X(85)-6,y+18,'stop')
    for m,p,c in((10,dict(RUN,torso=62),'mblue'),(36,RUN,OR),(61,dict(RUN,torso=84),'mgreen')):kid(F,X(m)+4,y,.66,**p,shirt=c)
    for m,t in((12.5,'quick short\nsteps'),(37.5,'long light\nsteps'),(62.5,'arms swing,\nI go on')):F.text(X(m)-4,y+50,t)
    for m in(0,25,50):F.dim(X(m)-2,y+30,X(m+25)-6,y+30,'') if False else F.line(X(m),y+32,X(m+25)-8,y+32,w=1.4)
    fig('2-03',1,F,'The three parts of the 75 metre run','A straight way with flags at 0, 25, 50 and 75 metres and a stop line after the finish. 0 to 25: quick short steps. 25 to 50: long light steps. 50 to 75: arms swing, I go on.')
    F=Figure();y=112;ground(F,6,250,y);F.path(f'M250 {y} L250 {y+16} L394 {y+16} L394 {y}',fill=YE,w=1.8);F.rect(180,y+1,34,7,fill='white',sw=1.4)
    kid(F,44,y,.76,**RUN);kid(F,112,y,.76,**dict(RUN,torso=84),shirt='mblue');kid(F,196,y,.76,torso=88,arm=(40,60),arm2=(-150,-140),leg=(-100,-104),leg2=(5,-100),shirt='mblue');kid(F,272,y-28,.76,torso=78,arm=(45,45),leg=(-5,-30),leg2=(-60,-80),shirt='mblue');kid(F,342,y+3,.76,torso=62,arm=(0,0),leg=(5,-110),foot=10)
    F.curvearrow([(214,60),(262,14),(318,48)],stroke='red',dash=True,w=2.2)
    F.text(76,y+34,'run-up',bold=True);F.text(196,y+34,'take-off',bold=True);F.text(196,y+51,'one foot');F.text(322,y+34,'landing',bold=True);F.text(322,y+51,'two feet, soft sand');F.text(76,y+51,'5 to 7 steps')
    fig('2-05',1,F,'Run-up, take-off, landing','From left to right: a child runs, pushes off with one foot in a white zone, flies and lands with two feet and bent knees in the sand. A red dashed arrow shows the flight.')
    F=Figure();y=150;ground(F,10,190,y);R=kid(F,66,y,1.15,torso=78,head=84,arm=(-55,2),arm2=(-120,-90),leg=(-68,-104),leg2=(-100,-112))
    hx,hy=R['hand'];bx=hx+2;F.line(bx,hy+22,bx,y-12,dash=True,stroke='red',w=2);F.arrow(bx+22,hy+20,bx+22,y-14,stroke='red',w=2.4);F.arrow(bx+30,y-14,bx+30,hy+20,stroke='red',w=2.4);ball(F,bx,hy+16,12);F.text(100,y+18,'bounce',bold=True)
    x=300;F.circle(x,96,44,fill=OR);F.curve([(x-42,84),(x,96),(x+42,84)],w=1.6);F.line(x,52,x,140,w=1.6)
    F.path(f'M{x+58} 26 C{x+40} 24 {x+26} 28 {x+10} 38 L{x-22} 42 C{x-30} 44 {x-30} 52 {x-22} 52 L{x-4} 50 L{x-32} 60 C{x-38} 64 {x-34} 70 {x-28} 68 L{x+2} 58 L{x-20} 74 C{x-24} 80 {x-18} 84 {x-12} 80 L{x+14} 62 L{x+4} 78 C{x+4} 84 {x+10} 86 {x+14} 80 L{x+28} 60 C{x+40} 54 {x+50} 48 {x+62} 48 Z',fill=SKIN,w=2)
    F.text(x,y+18,'open fingers on top',bold=True)
    fig('2-08',1,F,'The hand on top of the ball','Left: a child with bent knees bounces a ball beside the foot and looks up; red arrows go down and up. Right: a large hand with open fingers lies on top of a ball.')
    F=Figure();y=128;ground(F,6,394,y)
    R=kid(F,62,y,.98,torso=96,arm=(170,65),arm2=(10,20),leg=(-118,-100),leg2=(-60,-82));ball(F,R['hand'][0]+2,R['hand'][1]-8,8);kid(F,196,y,.98,torso=74,arm=(8,4),arm2=(-120,-60),leg=(-112,-122),leg2=(-50,-92),shirt='mblue');ball(F,254,48,8)
    R=kid(F,352,y,.98,flip=True,arm=(-20,32),arm2=(-5,38),leg=(-80,-92),leg2=(-104,-100),shirt=OR);F.arrow(268,46,300,52,stroke='red',dash=True,w=2.2)
    for x,n,t in((66,1,'elbow up,\nother foot in front'),(204,2,'turn and\nthrow'),(346,3,'two hands\ncatch')):F.circle(x,y+20,10,fill='white');F.text(x,y+20,str(n),bold=True,halo=False);F.text(x,y+48,t)
    fig('2-09',1,F,'Throw with one hand, catch with two','1 a child stands with the other foot in front, the elbow is as high as the shoulder and the ball is beside the head. 2 the child has thrown; the ball flies. 3 a friend holds two hands ready to catch.')
    F=Figure()
    F.path('M176 96 C160 92 158 68 172 62 C168 44 190 34 200 44 C210 34 232 44 228 62 C242 68 240 92 224 96 C216 106 184 106 176 96 Z',fill=PK,w=2)
    for P in ([(200,46),(200,100)],[(176,66),(186,72),(188,62)],[(224,66),(214,72),(212,62)],[(172,84),(184,84),(190,92)],[(228,84),(216,84),(210,92)]):F.curve(P,w=1.6)
    F.text(200,24,'my brain',bold=True)
    for x,t,L in((66,'Power',(('yam',-30,0),('bread',30,2))),(200,'Building',(('egg',-32,0),('beans',4,2),('fish',36,2))),(334,'Protecting',(('orange',-30,0),('carrot',24,2)))):
        F.ellipse(x,186,60,32,fill='white',w=1.8);F.ellipse(x,186,50,24,w=1);F.text(x,236,t,bold=True)
        for n,dx,dy in L:
            if n=='bread':F.path(f'M{x+dx-20} {196} L{x+dx-20} 180 C{x+dx-26} 170 {x+dx+24} 168 {x+dx+18} 180 L{x+dx+18} 196 Z',fill=OR,w=1.8);F.line(x+dx-8,176,x+dx-6,184,w=1.4);F.line(x+dx+4,175,x+dx+6,183,w=1.4)
            elif n=='carrot':F.polygon([(x+dx-22,192),(x+dx+16,176),(x+dx+16,192)],fill=OR,w=1.8);F.polyline([(x+dx+16,184),(x+dx+28,176)],w=3,stroke='green');F.polyline([(x+dx+16,184),(x+dx+29,186)],w=3,stroke='green')
            else:F.icon(n,x+dx,186,34)
    F.arrow(90,150,158,104,w=2.6);F.arrow(200,150,200,110,w=2.6);F.arrow(310,150,242,104,w=2.6)
    F.icon('cup',356,62,50);F.text(356,102,'water');F.arrow(328,66,246,70,w=2.6);F.icon('sun',44,50,56);F.text(48,92,'breakfast')
    fig('3-04',1,F,'What my brain needs','A brain in the middle. Arrows come from three plates: power with yam and bread, building with egg, beans and fish, protecting with orange and carrot; and from a cup of water. A morning sun stands for breakfast.')
    F=Figure();phone(F,54,72,1.75);F.text(54,58,'112',bold=True,size=22,halo=False);F.text(54,90,'or 122',halo=False)
    for i,(q,a) in enumerate((('Who?','My name is Musa Bello.'),('Where?','I am at Unity School in Bida.'),('What?','A boy fell. He does not wake up.'))):
        y=12+i*46;F.rect(104,y,290,38,r=6,fill=('lblue','white','lgreen')[i],sw=1.6);F.text(114,y+19,q,bold=True,anchor='start',halo=False);F.text(172,y+19,a,anchor='start',halo=False)
    F.text(249,168,'Speak slowly. Stay on the phone. Listen.',bold=True)
    fig('3-06',1,F,'Who? Where? What?','A phone with the number 112 or 122. Beside it three boxes. Who? My name is Musa Bello. Where? I am at Unity School in Bida. What? A boy fell. He does not wake up. Below: Speak slowly. Stay on the phone. Listen.')
    F=Figure()
    cell(F,4,4,126,150,'Burn:\ncool water',num=1);limb(F,[(20,98),(44,93),(84,90)],13,SKIN);limb(F,[(84,90),(98,86)],5,SKIN);limb(F,[(84,92),(100,95)],5,SKIN);F.circle(66,89,5,fill='mred',w=1.2)
    F.path('M66 24 L90 24 L96 44 L62 44 Z',fill='mblue',w=1.8);F.path('M70 44 C68 60 70 70 68 82 L76 82 C78 70 76 60 78 44 Z',fill='lblue',stroke='blue',w=1.4);F.path('M44 104 L112 104 L104 114 L52 114 Z',fill='mgrey',w=1.6)
    cell(F,137,4,126,150,'Poison: take\nthe bottle along',num=2);F.icon('bottle',186,66,76);F.sign('warning',228,76,s=44,words='!')
    cell(F,270,4,126,150,'No answer:\nadult and 112',num=3);ground(F,278,390,104)
    F.circle(290,93,10,fill=SKIN,w=1.8);limb(F,[(303,97),(332,97)],13,'mgreen');limb(F,[(338,98),(358,98),(380,98)],7,SKIN);kid(F,330,86,.0001) if False else None
    F.text(306,72,'?',bold=True,size=24);phone(F,360,56,1.15,'112')
    fig('3-08',1,F,'Three emergencies at home','1 burn: water from a jug runs over an arm with a red place. 2 poison: a bottle with a warning sign; take the bottle along. 3 a person lies on the ground and does not answer: a phone with 112.')
    F=Figure();F.rect(4,60,392,86,fill='mgrey',sw=0,stroke='none');F.line(4,60,396,60,w=2);F.line(4,146,396,146,w=2)
    for x in range(12,390,40):F.line(x,103,x+20,103,w=3,stroke='white')
    def moto(x,y,rot,c):
        with F.at(x,y,1,rot):
            F.circle(-20,0,10,fill='grey',w=2.4);F.circle(20,0,10,fill='grey',w=2.4);F.polygon([(-20,0),(-10,-16),(12,-16),(20,0),(0,2)],fill=c,w=1.8);F.line(12,-14,8,-28,w=3);F.line(2,-28,12,-28,w=3);F.line(-14,-19,2,-19,w=5)
    moto(170,120,-24,'mred');moto(228,112,28,'mblue');F.sign('warning',200,28,s=44,words='!')
    F.line(4,162,396,162,dash=True,w=2,stroke='green');y=268;ground(F,150,392,y)
    man(F,232,y,.76,front=False,arm=(-60,70),arm2=(-85,-80),shirt='mgreen',shorts='mblue',flip=True);kid(F,282,y,.68,flip=True);kid(F,322,y,.64,flip=True,shirt=OR)
    F.text(8,190,'I stay behind the line.',bold=True,anchor='start');F.text(8,214,'The adult calls',anchor='start');F.text(8,234,'122 or 112.',bold=True,anchor='start')
    F.text(352,80,'cars still drive',anchor='end',halo=False,color='ink') if False else None
    fig('3-09',1,F,'An accident on the road','Two motorcycles have crashed on a road; a warning sign stands beside them. Far from the edge, behind a dashed line, an adult holds a phone and two children stand beside him.')
    F=Figure();sx=SKIN
    F.path('M150 262 C140 230 132 212 112 190 C96 172 76 160 82 148 C92 136 116 150 136 168 L128 80 C126 62 146 60 150 78 L160 142 L164 52 C166 34 186 34 187 52 L190 140 L206 60 C210 44 228 48 226 66 L216 148 L242 92 C250 78 266 86 260 102 L238 190 C234 220 232 240 234 262 Z',fill=sx,w=2.2)
    for n,x,y,lx,ly,a,t in((1,92,152,70,120,'end','at home'),(2,139,76,118,52,'end','in the family'),(3,176,48,176,20,'middle','at school'),(4,217,62,240,42,'start','a neighbour'),(5,254,96,276,86,'start','clinic, police')):
        F.circle(x,y+10,10,fill='white',w=1.6);F.text(x,y+10,str(n),bold=True,halo=False);F.text(lx,ly,t,anchor=a)
    F.text(188,206,'I trust',bold=True,halo=False);F.text(188,226,'them',bold=True,halo=False);F.text(330,176,'No!',bold=True,size=17);F.text(330,200,'Go away.',bold=True,size=17);F.text(330,224,'Tell.',bold=True,size=17)
    fig('3-10',1,F,'My hand of trust','An open hand with five numbered fingers: 1 at home, 2 in the family, 3 at school, 4 a neighbour, 5 clinic or police. Beside it the words No! Go away. Tell.')
