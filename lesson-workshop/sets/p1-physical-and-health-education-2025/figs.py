from common import *
def run(fig):
    F=Figure()
    cell(F,4,4,192,132,'behind a tree',True);ground(F,14,186,112);kid(F,112,112,.62,flip=True,torso=75,arm=(-50,20),leg=(-40,-125),leg2=(-60,-130),shirt=OR);F.icon('tree',82,60,104)
    cell(F,204,4,192,132,'behind a wall',True);ground(F,214,386,112);kid(F,292,112,.62,arm=(-60,10),leg=(-40,-125),leg2=(-60,-130),shirt='mgreen');F.brick=0
    F.rect(296,60,76,52,fill=OR)
    for i in range(1,4):F.line(296,60+13*i,372,60+13*i,w=1.4)
    for i in range(4):
        for j in range(3):F.line(306+24*j+12*(i%2),60+13*i,306+24*j+12*(i%2),73+13*i,w=1.4)
    cell(F,4,142,192,132,'in a fridge or a box',False);F.rect(44,160,48,88,r=4,fill='grey');F.line(44,188,92,188);F.line(86,170,86,182,w=3);F.line(86,196,86,214,w=3)
    F.polygon([(112,212),(172,212),(172,248),(112,248)],fill=OR);F.polygon([(112,212),(172,212),(182,198),(122,198)],fill=OR);F.line(112,230,172,230,w=1.2)
    cell(F,204,142,192,132,'in or under a car',False);F.icon('car',296,208,120)
    fig('2-06',1,F,'Where may I hide?','Four pictures. With a green tick: a child behind a tree, a child behind a wall. With a red cross: a fridge and a box with a lid, a car.')
    F=Figure();cx,cy,R=200,128,112
    F.circle(cx,cy,R,dash=True,w=1.6);F.icon('fire',cx,cy-6,46);F.text(cx,cy+30,'the ring')
    pts=[(90,2),(210,3),(330,4)]
    for a,n in pts:
        x,y=pol(cx,cy,R,a)
        F.circle(x,y,34,fill='white',w=1.4)
        for i in range(n):
            p=pol(x,y,15,90+360*i/n);q=pol(x,y,15,90+360*(i+1)/n);F.line(*p,*q,w=3)
        for i in range(n):topman(F,*pol(x,y,17,90+360*i/n),rot=-(90+360*i/n)+180,s=.62,fill=['mblue',OR,'mgreen',PK][i])
    F.text(242,16,'TWO',bold=True,anchor='start');F.text(8,cy+R/2+44+10,'THREE',bold=True,anchor='start');F.text(392,cy+R/2+54,'FOUR',bold=True,anchor='end')
    fig('2-07',1,F,'Groups of two, three and four','A big ring from above with a small picture of a fire in the middle. On the ring stand three groups that hold hands: two children, three children, four children, with the words TWO, THREE, FOUR.')
    F=Figure()
    cell(F,4,4,192,156,'wet hands on the face',num=1);x,y=100,74
    F.circle(x,y,44,fill=SKIN);F.path(f'M{x-43} {y-10} C{x-40} {y-60} {x+40} {y-60} {x+43} {y-10} C{x+20} {y-34} {x-20} {y-34} {x-43} {y-10} Z',fill='ink')
    for s in(-1,1):
        F.curve([(x+s*22,y-6),(x+s*15,y-2),(x+s*8,y-6)],w=2.4)
        F.path(f'M{x+s*46} {y+56} C{x+s*52} {y+30} {x+s*50} {y+16} {x+s*40} {y+2} C{x+s*32} {y-6} {x+s*24} {y+4} {x+s*28} {y+16} C{x+s*30} {y+30} {x+s*30} {y+40} {x+s*30} {y+56}',fill=SKIN,w=2)
    F.curve([(x-9,y+26),(x,y+30),(x+9,y+26)],w=2.4)
    for a,b in((62,24),(140,22),(58,112),(146,110),(168,60),(30,62)):F.icon('drop',a,b,15)
    cell(F,204,4,192,156,'blow: blub, blub!',num=2);x,y=262,66
    F.circle(x,y,36,fill=SKIN);F.path(f'M{x+22} {y-28} C{x-8} {y-52} {x-48} {y-30} {x-34} {y+12} C{x-26} {y-10} {x-6} {y-24} {x+22} {y-28} Z',fill='ink');F.circle(x+18,y-6,2.6,fill='ink');F.path(f'M{x+35} {y-4} C{x+44} {y+2} {x+42} {y+6} {x+34} {y+6}',fill=SKIN)
    F.path('M326 88 L332 134 L372 134 L378 88',w=2.2);F.path('M328.2 104 L332 133 L372 133 L375.8 104 Z',fill='lblue',w=1.2);F.line(294,84,350,124,w=5,stroke='ink');F.line(294,84,350,124,w=2.4,stroke=OR)
    for a,b,r in((352,116,4),(360,108,5),(345,104,4),(356,96,5),(366,99,3.5),(349,92,3)):F.circle(a,b,r,fill='white',w=1.4)
    fig('2-09',1,F,'Water on the face, bubbles in the cup','Picture 1: a child with closed eyes and mouth lays wet hands on the cheeks, water drops around. Picture 2: a child blows through a straw into a cup that is one third full; bubbles rise.')
    F=Figure();x=190;R=front(F,x,262,1.75,arm=(-55,-62),arm2=(235,242),leg=(-80,-86),leg2=(260,266),shirt='white',shorts='mblue')
    for n,t,px,py,sx in((1,'head and face',x+18,R['head'][1],1),(2,'neck, behind the ears',R['neck'][0]-9,R['neck'][1]-4,-1),(3,'arms, under the arms',*R['elbow'],1),(4,'tummy and back',x-14,(R['hip'][1]+R['neck'][1])/2+4,-1),(5,'between the legs',x+1,R['hip'][1]+16,1),(6,'legs and feet',*R['ankle2'],-1)):
        ty=py if n!=5 else py+8
        ex=x+sx*66
        F.line(px,py,ex,ty,w=1.4,dash=True);F.circle(ex+sx*11,ty,11,fill='mgreen');F.text(ex+sx*11,ty,str(n),bold=True,halo=False)
        F.text(ex+sx*27,ty,t if len(t)<16 else t.replace(', ',',\n'),anchor='start' if sx>0 else 'end')
    fig('3-02',1,F,'From head to toe','A child in shorts from the front with six numbers from top to bottom: 1 head and face, 2 neck and behind the ears, 3 arms and under the arms, 4 tummy and back, 5 between the legs, 6 legs and feet.')
    F=Figure()
    for i,(kd,ic,t) in enumerate((('stop',None,'Stop and look'),('warning','child','Children are near'),('warning','cow','Animals are near'),('no','bike','No bicycles'))):
        x=52+99*i;F.sign(kd,x,52,s=84,icon='cow' if ic=='cow' else None);F.line(x,98,x,136,w=4,stroke='grey')
        if ic=='child':kid(F,x-7,79,.34,**WALK);kid(F,x+9,79,.27,**WALK,shirt=OR)
        if ic=='bike':
            for a in(-15,15):F.circle(x+a,58,10,w=2)
            F.polyline([(x-15,58),(x-7,42),(x+9,42),(x+1,58),(x-15,58)],w=2);F.polyline([(x+1,58),(x-9,37)],w=2);F.polyline([(x+15,58),(x+7,36),(x+13,34)],w=2);F.line(x-13,37,x-5,37,w=3)
            F.line(x-27,25,x+27,79,w=5,stroke='red')
        a,b=t.rsplit(' ',1);F.text(x,150,a,bold=True);F.text(x,167,b,bold=True)
    fig('3-06',1,F,'Four signs that talk without words','STOP: a red shape with eight corners. A white triangle with a red edge and two children. A white triangle with a red edge and a cow. A red ring with a bicycle and a red line through it.')
    F=Figure()
    for i,t in enumerate(('First aid','The way out','Water','Danger!')):
        x=52+99*i;F.text(x,104,t,bold=True);F.text(x-30,12,str(i+1),bold=True)
        if i<3:F.rect(x-36,24,72,66,r=6,fill=('green','green','blue')[i])
        if i==0:F.rect(x-7,34,14,46,fill='white',stroke='none');F.rect(x-23,50,46,14,fill='white',stroke='none')
        if i==1:
            F.rect(x+4,32,24,50,fill='white',stroke='none')
            for P in ([(x-13,50),(x-15,64),(x-6,72),(x-9,82)],[(x-15,64),(x-20,74),(x-29,74)],[(x-13,52),(x-3,58),(x+4,54)],[(x-13,52),(x-23,56),(x-26,64)]):F.polyline(P,w=5,stroke='white')
            F.circle(x-10,41,5.5,fill='white',stroke='none')
        if i==2:
            F.path(f'M{x-26} {46} L{x+8} {46} C{x+18} {46} {x+20} {52} {x+20} {62}',w=9,stroke='white');F.line(x-6,46,x-6,34,w=5,stroke='white');F.line(x-15,34,x+3,34,w=5,stroke='white');F.path(f'M{x+20} 67 C{x+27} 76 {x+25} 83 {x+20} 83 C{x+15} 83 {x+13} 76 {x+20} 67 Z',fill='white',stroke='none')
        if i==3:F.polygon([(x,22),(x+40,90),(x-40,90)],fill=YE,w=4);F.polygon([(x+6,40),(x-12,66),(x-1,66),(x-6,85),(x+13,58),(x+2,58)],fill='ink',w=1)
    fig('3-07',1,F,'Four symbols at school','1 a white cross on green: first aid. 2 a white person who runs to a door on green: the way out. 3 a white tap with a drop on blue: water. 4 a black flash in a yellow triangle: danger, electricity.')
    F=Figure()
    def st(i,t):
        x=4+(i in(1,2))*200;y=4+(i//2)*122;cell(F,x,y,176,104,'',num=i+1);F.text(x+32,y+15,t,bold=True,anchor='start');return x,y
    x,y=st(0,'Run')
    for j in range(4):F.line(x+12,y+36+20*j,x+164,y+36+20*j,w=1.8)
    F.icon('flag',x+148,y+44,36);kid(F,x+50,y+94,.5,**RUN)
    x,y=st(1,'Jump');F.polygon([(x+76,y+34),(x+112,y+34),(x+104,y+94),(x+68,y+94)],fill='mblue');kid(F,x+92,y+76,.5,torso=78,arm=(40,40),leg=(-5,-60),leg2=(-150,-170),shirt=OR)
    x,y=st(2,'Throw');F.line(x+44,y+30,x+44,y+96,w=2.4,stroke='red');kid(F,x+28,y+94,.55,arm=(60,80),arm2=(-30,-20),leg=(-75,-90),leg2=(-105,-100),shirt='mgreen')
    for j in range(3):F.icon('bucket',x+92+30*j,y+80,30)
    F.curvearrow([(x+42,y+40),(x+70,y+28),(x+92,y+58)],dash=True)
    x,y=st(3,'Balance');F.line(x+14,y+94,x+164,y+94,w=5,stroke=OR);R=kid(F,x+112,y+92,.6,arm=(10,15),arm2=(170,165),leg=(-75,-88),leg2=(-103,-105),shirt=PK);hx,hy=R['head'];F.path(f'M{hx-12} {hy-7} L{hx-9} {hy-13} L{hx+9} {hy-13} L{hx+12} {hy-7} Z',fill='mblue')
    F.arrow(181,56,203,56,w=3);F.arrow(292,109,292,125,w=3);F.arrow(203,178,181,178,w=3)
    F.arrow(92,125,92,109,w=3)
    fig('2-11',1,F,'The four stations of our sports day','Four boxes. 1 Run: three lanes with a flag at the end. 2 Jump: a child jumps over a river. 3 Throw: a child behind a line and three buckets. 4 Balance: a child with a cloth on the head walks along a line. Arrows show the way 1, 2, 3, 4 and back to 1.')
