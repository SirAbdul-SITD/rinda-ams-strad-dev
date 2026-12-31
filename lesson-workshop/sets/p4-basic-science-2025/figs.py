from fig import *
import random
from math import asin,atan
def branches(F,x,y,L,a,n,ends):
    q=pol(x,y,L,a);F.line(x,y,*q,w=1+n*1.7)
    if n==0:ends.append(q);return
    for d in(-28,4,30):branches(F,*q,L*(.62 if d!=4 else .7),a+d,n-1,ends)
def tree(F,x,y,leaves):
    e=[];branches(F,x,y,46,90,3,e)
    return e
def lf(F,x,y,a,k=1,fill='lgreen',w=1.3):
    with F.at(x,y,k,a):F.path('M0 0 C6 -9 18 -9 26 0 C18 9 6 9 0 0 Z',fill=fill,w=w);F.line(0,0,22,0,w=.8)
def draw(S,I):
    r=random.Random(4)
    F=Figure();F.line(12,200,388,200,w=2.4)
    for x,on in((104,1),(296,0)):
        e=tree(F,x,200,on)
        if on:
            for q in e:
                for k in range(3):lf(F,q[0]+r.uniform(-5,5),q[1]+r.uniform(-4,4),r.uniform(0,360),.62,'mgreen',1)
        else:
            for k in range(13):lf(F,x-66+k*10+r.uniform(-2,2),r.uniform(192,198),r.choice([0,180])+r.uniform(-20,20),.55,'mred',1)
            for k in range(4):lf(F,x+[-66,-58,56,66][k],[132,166,150,176][k],r.uniform(200,330),.55,'mred',1)
    F.text(104,222,'rainy season',bold=True);F.text(104,240,'many leaves');F.text(296,222,'dry season',bold=True);F.text(296,240,'bare: it saves water')
    F.text(200,84,'the same\ntree')
    S.add(I+'1-05',1,F,'One tree in two seasons','Left: a tree in the rainy season with many green leaves. Right: the same tree in the dry season; the branches are bare and the brown leaves lie on the ground.')
    F=Figure();X=(52,150,248,346)
    for i,x in enumerate(X):
        F.path(f'M{x} 178 C{x-2} 150 {x+2} 130 {x} 104',w=4,stroke='green');lf(F,x+1,160,24,1.15)
        with F.at(x,100):
            if i==0:F.ellipse(0,-12,10,17,fill='mgreen');F.path('M0 4 C-4 -6 -3 -18 0 -28',w=1.2)
            elif i==1:
                F.path('M-9 -22 C-12 -42 12 -42 9 -22 Z',fill='mred');F.path('M0 4 C-20 -4 -18 -22 -9 -34 C-6 -26 -3 -24 0 -36 C3 -24 6 -26 9 -34 C18 -22 20 -4 0 4 Z',fill='mgreen')
            else:
                if i==2:
                    for a in(18,54,90,126,162):F.ellipse(*pol(0,-6,25,a),23,11,rot=a,fill='lred')
                    for a in(66,90,114):F.line(0,-8,*pol(0,-8,20,a),w=1.4);F.circle(*pol(0,-8,22,a),3.2,fill='red')
                F.path('M0 4 C-14 0 -20 -10 -24 -20 C-12 -18 -8 -14 0 -8 C8 -14 12 -18 24 -20 C20 -10 14 0 0 4 Z',fill='mgreen')
                if i==3:F.circle(0,-10,6,fill='green')
        if i==3:
            for a,b,c in((-24,172,20),(20,176,-15),(30,150,60),(-30,140,120)):F.ellipse(x+a,b,14,7,rot=c,fill='lred',w=1.4)
        F.text(x,204,['1','2','3','4'][i],bold=True);F.text(x,231,['closed\nbud','swelling\nbud','open\nflower','petals\nfall'][i])
        if i<3:F.arrow(x+38,112,x+60,112,w=2.2)
    F.text(200,22,'(larger than in nature)',size=13) if 0 else None
    S.add(I+'1-05',2,F,'From the bud to the open flower','Four stages from left to right: 1 a small closed green bud, 2 a swelling bud with some colour at the top, 3 an open flower, 4 the petals fall.')
    # fruit
    F=Figure()
    for i,x in enumerate(X):
        F.path(f'M{x-26} 44 C{x-14} 40 {x-2} 42 {x} 60',w=4,stroke='green')
        if i<2:lf(F,x-24,44,200,.9)
        with F.at(x,62,1,180):
            if i==0:
                for a in(10,50,90,130,170):F.ellipse(*pol(0,-4,17,a),13,7,rot=a,fill='white')
                F.circle(0,-6,6,fill='mgreen')
            elif i==1:F.path('M-7 0 C-10 -14 -6 -24 0 -28 C6 -24 10 -14 7 0 Z',fill='mgreen')
            else:F.path('M-15 0 C-22 -26 -12 -66 2 -92 C10 -66 22 -30 15 0 C6 6 -6 6 -15 0 Z',fill='mgreen' if i==2 else 'red')
            if i:F.path('M-12 1 C-6 6 6 6 12 1 L8 -5 L0 -2 L-8 -5 Z' if i>1 else 'M-8 2 L8 2 L5 -4 L-5 -4 Z',fill='green',w=1.4)
        if i==1:F.ellipse(x-20,120,15,7,rot=30,fill='white',w=1.4);F.ellipse(x+18,134,15,7,rot=-20,fill='white',w=1.4)
        F.text(x,176,str(i+1),bold=True);F.text(x,203,['white\nflower','petals fall,\nyoung fruit','green fruit,\nstill hard','ripe fruit:\nred, soft'][i])
        if i<3:F.arrow(x+34,84,x+58,84,w=2.2)
    S.add(I+'1-06',1,F,'A pepper from flower to ripe fruit','Four stages from left to right: 1 a white pepper flower, 2 the petals fall and a small green fruit appears, 3 a large green fruit, 4 a ripe red fruit.')
    # rocks
    F=Figure();F.table([['Stone','Colour','Feel','Grains or layers','Scratched by the nail?'],['1','grey, black and white','rough','large grains','no'],['2','brown','like sand','small grains come off','yes'],['3','white','smooth','very fine','yes'],['4','light yellow','smooth, round','none seen','no']],widths=[.75,1.1,1,1.25,1.25],w=384,size=13)
    S.add(I+'2-08',1,F,'Record of the stones of one group','A table with four stones. 1 grey, black and white, rough, large grains, not scratched by the nail. 2 brown, feels like sand, grains come off, scratched. 3 white, smooth, very fine, scratched. 4 light yellow, smooth and round, no grains seen, not scratched.')
    F=Figure();F.table([['Rock','What we use it for'],['granite','roads, grinding stones'],['limestone','cement (burnt with clay)'],['sandstone','blocks for walls'],['marble','smooth, shiny floors'],['slate','thin flat plates']],widths=[1,1.7],w=340,align='start')
    S.add(I+'2-09',2,F,'Rocks and their uses','A table. Granite: roads and grinding stones. Limestone: cement, burnt with clay. Sandstone: blocks for walls. Marble: smooth, shiny floors. Slate: thin flat plates.')
    # light 1
    F=Figure()
    def eye(x,y):F.icon('eye',x,y,46)
    def lamp(x,y):F.icon('bulb',x,y,50)
    lamp(40,56);F.rect(88,46,220,22,fill='lgrey');F.arrow(64,57,336,57,stroke='red',w=2.6);eye(364,57);F.text(198,92,'straight tube: we see the lamp')
    lamp(40,160);P=lambda o:[(88,150+o),(200,150+o),(300,200+o)]
    F.polygon([(88,150),(204,150),(306,201),(296,221),(199,172),(88,172)],fill='lgrey');F.line(64,161,226,161,stroke='red',w=2.6)
    F.line(219,154,233,168,stroke='red',w=3);F.line(233,154,219,168,stroke='red',w=3);eye(340,232);F.text(176,206,'bent tube: the light\nhits the wall',anchor='middle')
    S.add(I+'2-10',1,F,'Light travels in straight lines','Above: light from a lamp goes through a straight tube to an eye. Below: the tube is bent; the light goes straight on, hits the wall of the tube and does not reach the eye.')
    F=Figure()
    for y0,xb in((62,250),(212,120)):
        x0,xw,rr=36,372,18;ang=asin(rr/(xb-x0));h=(xw-x0)*tan(ang)
        F.line(xw,y0-62 if h<60 else y0-88,xw,y0+62 if h<60 else y0+88,w=3)
        F.line(x0,y0,xw,y0-h,stroke='red',w=1.4);F.line(x0,y0,xw,y0+h,stroke='red',w=1.4)
        F.line(xw,y0-h,xw,y0+h,w=9);F.circle(xb,y0,rr,fill='mred');F.lab('spirit lamp',x0,y0+24,.01) if 0 else F.circle(x0,y0,7,fill='white')
        F.text(x0,y0+26,'lamp');F.text(xb,y0+34,'ball')
        F.text(xw-14,y0-h-12 if h<60 else y0-h-10,'small shadow' if h<60 else 'large shadow',anchor='end')
    S.add(I+'2-10',2,F,'When is the shadow large?','A lamp, a ball and a wall, two times. Above: the ball is near the wall and its shadow is small. Below: the ball is near the lamp and its shadow is large.')
    # light 2
    F=Figure()
    for x0,a,tt in((92,90,'straight'),(290,45,'slanting')):
        F.rect(x0-72,150,144,10,fill='mblue')
        for k in range(9):F.line(x0-68+k*17,160,x0-76+k*17,168,w=1.2)
        if a==90:
            F.arrow(x0-6,40,x0-6,148,stroke='red',w=2.6);F.arrow(x0+6,148,x0+6,40,stroke='blue',w=2.6,dash=True)
        else:
            p=pol(x0,150,120,135);q=pol(x0,150,120,45);F.arrow(*p,x0,150,stroke='red',w=2.6);F.arrow(x0,150,*q,stroke='blue',w=2.6,dash=True);F.line(x0,150,x0,70,w=1.2,dash='4 4')
        F.text(x0,190,tt,bold=True)
    F.text(74,30,'light comes',size=13) if 0 else None
    F.text(24,86,'light\ncomes');F.text(140,86,'light\ngoes');F.text(200,40,'light\ncomes');F.text(378,40,'light\ngoes');F.label('mirror',188,155,200,206,anchor='middle') if 0 else F.text(92,210,'on the mirror');F.text(290,210,'on the mirror')
    S.add(I+'2-11',1,F,'How a mirror sends light back','Left: light falls straight on a mirror and comes straight back. Right: light falls slanting on a mirror and leaves it just as slanting on the other side. The way back is a broken line.')
    F=Figure()
    F.rect(14,150,164,9,fill='mblue')
    for k in range(4):
        x=52+k*26;F.arrow(x-52,150-78,x,149,stroke='red',w=2);F.arrow(x,149,x+48,149-72,stroke='blue',w=2,dash='5 4')
    zz=[(216,156)]
    for tl,wd in((-27,34),(25,30),(-4,34),(-20,32),(13,36)):zz.append((zz[-1][0]+wd,zz[-1][1]+wd*tan(radians(tl))))
    F.polygon(zz+[(zz[-1][0],166),(216,166)],fill='mblue')
    for i,tl in((0,-27),(2,-4),(3,-20),(4,13)):
        m=mid(zz[i],zz[i+1]);g=atan(.75/.66);o=g+2*radians(tl)
        F.arrow(m[0]-sin(g)*58,m[1]-cos(g)*58,m[0],m[1]-1,stroke='red',w=2);k=62 if i<4 else 34;F.arrow(m[0],m[1]-1,m[0]+sin(o)*k,m[1]-cos(o)*k,stroke='blue',w=2,dash='5 4')
    F.text(96,184,'smooth foil',bold=True);F.text(96,212,'all light goes one way:\nwe see a picture');F.text(304,184,'rough foil',bold=True);F.text(304,212,'light goes many ways:\nno picture')
    S.add(I+'2-11',2,F,'Smooth and rough surfaces','Left: four rays of light fall on a smooth foil and all leave it in the same direction. Right: rays fall on a rough foil and leave it in many directions.')
    # static
    F=Figure()
    for x0,sp in((88,0),(290,1)):
        F.rect(x0-26,30,52,16,r=8,fill='lred')
        for g in(-1,1):
            if sp:F.path(f'M{x0+g*5} 44 C{x0+g*8} 90 {x0+g*30} 120 {x0+g*52} 176',w=9);F.path(f'M{x0+g*5} 44 C{x0+g*8} 90 {x0+g*30} 120 {x0+g*52} 176',w=6,stroke='lblue')
            else:F.path(f'M{x0+g*7} 44 L{x0+g*7} 184',w=9);F.path(f'M{x0+g*7} 44 L{x0+g*7} 184',w=6,stroke='lblue')
        F.rect(x0-26,24,52,22,r=8,fill='lred')
        F.text(x0,14,'fingers',size=13)
    F.arrow(280,150,250,150,stroke='red',w=3);F.arrow(300,150,330,150,stroke='red',w=3)
    F.text(88,208,'before rubbing',bold=True);F.text(88,226,'the strips hang down');F.text(290,208,'after rubbing',bold=True);F.text(290,226,'they push each other away')
    S.add(I+'3-01',1,F,'Two plastic strips','Left: before rubbing, two thin plastic strips hang down side by side from the fingers. Right: after rubbing, the two strips push each other away and hang apart.')
    # sources
    F=Figure()
    for i,(x,y,tt) in enumerate(((102,10,'cells (batteries)'),(298,10,'power station and wires'),(102,170,'generator'),(298,170,'solar panel'))):
        F.rect(x-92,y,184,150,r=8,stroke='grey',sw=1.4);F.text(x,y+136,tt,bold=True,size=13)
        with F.at(x,y+66):
            if i==0:
                for k,yy in((0,-22),(1,18)):F.rect(-48,yy-14,86,28,r=4,fill='lblue');F.rect(38,yy-6,9,12,fill='mgrey');F.text(28,yy,'+',bold=True,halo=False);F.text(-38,yy,'−',bold=True,halo=False)
            elif i==1:
                F.rect(-82,0,40,42,fill='lgrey');F.path('M-76 0 L-72 -36 L-62 -36 L-58 0 Z',fill='mgrey')
                for x1 in(-10,34):
                    F.path(f'M{x1-12} 42 L{x1} -40 L{x1+12} 42 M{x1-16} -24 L{x1+16} -24 M{x1-8} 14 L{x1+8} 14',w=2)
                F.curve([(-52,2),(-34,-16),(-24,-24)],w=1.6);F.curve([(-2,-24),(12,-14),(20,-24)],w=1.6);F.curve([(48,-24),(58,-8),(66,6)],w=1.6)
                F.rect(54,18,30,24,fill='lred');F.polygon([(50,18),(69,2),(88,18)],fill='mred')
            elif i==2:
                F.rect(-56,-26,112,60,r=5,sw=3);F.rect(-46,-18,50,16,r=4,fill='mred');F.rect(-46,2,44,26,r=3,fill='lgrey');F.circle(-24,15,8,fill='mgrey');F.rect(6,-14,42,42,r=3,fill='lblue')
                for yy in(0,14):F.circle(20,yy,4,fill='white',w=1.4);F.circle(36,yy,4,fill='white',w=1.4)
                F.line(-56,38,-40,38,w=4);F.line(40,38,56,38,w=4)
            else:
                F.icon('sun',-56,-34,44)
                F.polygon([(-30,26),(48,26),(70,-22),(-6,-22)],fill='mblue')
                for k in range(1,4):F.line(-30+k*19.5,26,-6+k*19,-22,stroke='white',w=1.4)
                F.line(-18,2,59,2,stroke='white',w=1.4);F.line(8,26,8,46,w=3);F.line(-10,46,26,46,w=3)
                for a in(0,12):F.arrow(-34+a,-22+a*-.8,-8+a,-6+a*-.8,stroke='red',w=1.8,size=8)
    S.add(I+'3-02',1,F,'Four sources of electricity','Four pictures: two cells with plus and minus; a power station with wires on pylons to a house; a generator with fuel tank, engine and sockets; a solar panel in the light of the sun.')
    # lever
    F=Figure()
    for y0,px,tt in((92,118,'turning point near the load: easy'),(222,284,'turning point far from the load: hard')):
        F.line(12,y0+28,388,y0+28,stroke='grey',w=1.6);F.polygon([(px,y0+2),(px-16,y0+28),(px+16,y0+28)],fill='mgrey')
        F.rect(50,y0-6,300,8,fill='lred',sw=1.8);F.rect(56,y0-40,44,34,fill='mblue');F.text(78,y0-23,'load',halo=False,size=13)
        if px<200:F.arrow(338,y0-40,338,y0-8,stroke='red',w=2.6)
        else:F.arrow(338,y0-58,338,y0-8,stroke='red',w=8,size=22)
        F.text(338,y0-(50 if px<200 else 70),'effort');F.text(px+24,y0+15,'turning point',anchor='start',size=13) if px<200 else F.text(px-24,y0+15,'turning point',anchor='end',size=13)
        F.text(200,y0+46,tt,bold=True)
    S.add(I+'3-07',1,F,'Where must the turning point be?','Two levers with a load on the left end and the effort on the right end. Above, the turning point is near the load and a small effort is enough: easy. Below, the turning point is far from the load and a large effort is needed: hard.')
    F=Figure()
    # seesaw, opener, hammer, wheelbarrow
    F.rect(8,8,186,132,r=8,stroke='grey',sw=1.3);F.rect(206,8,186,132,r=8,stroke='grey',sw=1.3);F.rect(8,152,186,132,r=8,stroke='grey',sw=1.3);F.rect(206,152,186,132,r=8,stroke='grey',sw=1.3)
    F.polygon([(101,78),(90,106),(112,106)],fill='mgrey')
    with F.at(101,76,1,9):F.rect(-72,-4,144,7,fill='lred');F.stick(-56,-4,.42,mouth='smile');F.stick(56,-4,.42,mouth='smile')
    F.text(101,126,'seesaw',bold=True)
    F.tool('wheelbarrow',299,62,96);F.text(299,126,'wheelbarrow',bold=True)
    F.tool('scissors',101,206,88);F.text(101,270,'scissors',bold=True)
    # claw hammer pulls nail
    F.line(222,250,376,250,w=3);F.line(258,232,258,250,w=3);F.line(252,232,264,232,w=3)
    F.path('M256 236 C270 222 282 226 290 232 L290 250 C280 246 268 240 256 240 Z',fill='mgrey') if 0 else None
    F.path('M246 238 C262 232 270 222 286 218 L308 214 L311 230 L294 234 C290 244 282 250 276 249 C268 248 262 240 246 242 Z',fill='mgrey')
    F.path('M290 218 L300 216 L322 166 L313 162 Z',fill='lred')
    F.text(299,270,'claw hammer',bold=True)
    F.arrow(328,178,360,178,stroke='blue',w=2.4)
    for (x,y) in((101,78),(276,249),(330,88),(101,196)):F.dot(x,y,5,fill='red')
    F.dot(140,302,5,fill='red');F.text(152,302,'= turning point',anchor='start')
    S.add(I+'3-07',2,F,'Four levers of daily life','Four pictures: a seesaw with two children, a wheelbarrow, a pair of scissors and a claw hammer that pulls out a nail.')
