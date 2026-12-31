import sys;sys.path.insert(0,'/work/ln')
import fig
from fig import *
from math import *
P='j2-cultural-and-creative-arts-2025-';S=fig.Set(P[:-1])
WD='#d9b588';DC='#8a4f2d';BR='#e3c260'
def A(i,n,F,t,a):S.add(P+i,n,F,t,a)
# 1-08
F=Figure()
def cell(i,t,s):
    x=66+(i%3)*134+(67 if i>2 else 0);y=(i//3)*178
    F.text(x,y+136,t,bold=True);F.text(x,y+154,s,size=13);return x,y
x,y=cell(0,'Africa','drum and gong')
F.path(f'M{x-44} {y+30} L{x+2} {y+30} C{x-4} {y+60} {x-10} {y+80} {x-8} {y+118} L{x-34} {y+118} C{x-32} {y+80} {x-38} {y+60} {x-44} {y+30} Z',fill=WD);F.ellipse(x-21,y+30,23,7,fill='white')
for a in(-38,-28,-16,-6):F.line(x+a,y+37,x-21+(a+21)*.6,y+76,w=1.3)
F.path(f'M{x+32} {y+36} C{x+20} {y+70} {x+14} {y+90} {x+12} {y+114} C{x+24} {y+122} {x+44} {y+122} {x+56} {y+114} C{x+54} {y+90} {x+46} {y+70} {x+40} {y+36} Z',fill='mgrey');F.line(x+36,y+36,x+36,y+16,w=6,stroke=DC)
x,y=cell(1,'Egypt','harp and sistrum')
F.path(f'M{x-50} {y+112} C{x-20} {y+122} {x+6} {y+108} {x+4} {y+78}',w=9,stroke=DC);F.path(f'M{x-48} {y+112} C{x-62} {y+70} {x-52} {y+34} {x-34} {y+18}',w=5,stroke=DC)
for j in range(6):
    t=.3+j*.12;bz=lambda a,b,c,d:(1-t)**3*a+3*(1-t)**2*t*b+3*(1-t)*t*t*c+t**3*d;F.line(x+bz(-48,-62,-52,-34),y+bz(112,70,34,18),x-36+j*7,y+112-j*2.2,w=1.2)
F.path(f'M{x+26} {y+78} C{x+12} {y+30} {x+20} {y+16} {x+36} {y+16} C{x+52} {y+16} {x+60} {y+30} {x+46} {y+78} Z',fill='none',stroke='#b08b1e',w=4);F.line(x+36,y+80,x+36,y+118,w=7,stroke='#b08b1e')
for j,d in enumerate((36,48,60)):F.line(x+12,y+d,x+60,y+d,w=1.8);F.dot(x+12,y+d,2.4);F.dot(x+60,y+d,2.4)
x,y=cell(2,'Greece','lyre and aulos')
F.ellipse(x-22,y+98,24,20,fill=WD);F.path(f'M{x-38} {y+86} C{x-58} {y+60} {x-46} {y+40} {x-42} {y+22}',w=4,stroke=DC);F.path(f'M{x-6} {y+86} C{x+14} {y+60} {x+2} {y+40} {x-2} {y+22}',w=4,stroke=DC);F.line(x-50,y+30,x+6,y+30,w=5,stroke=DC)
for a in range(5):F.line(x-34+a*6,y+30,x-30+a*4,y+104,w=1.2)
for s in(0,1):
    F.line(x+42,y+18,x+28+s*28,y+116,w=6,stroke=DC)
    for j in range(4):t=.45+j*.12;F.dot(x+42+(s*28-14)*t,y+18+98*t,1.6,color='white') if 0 else F.circle(x+42+(s*28-14)*t,y+18+98*t,1.8,fill='white',stroke='none')
x,y=cell(3,'Rome','cornu and tuba')
F.path(f'M{x-20} {y+20} C{x-66} {y+30} {x-66} {y+104} {x-20} {y+110} C{x+4} {y+110} {x+12} {y+96} {x+10} {y+84}',w=7,stroke='#b08b1e');F.path(f'M{x-22} {y+15} C{x-10} {y+14} {x-4} {y+8} {x} {y+2} L{x+8} {y+34} C{x} {y+28} {x-8} {y+25} {x-20} {y+26} Z',fill=BR);F.line(x-50,y+42,x+4,y+94,w=4,stroke=DC)
F.line(x+36,y+116,x+36,y+34,w=5,stroke='#b08b1e');F.path(f'M{x+33} {y+40} L{x+24} {y+14} L{x+48} {y+14} L{x+39} {y+40} Z',fill=BR)
x,y=cell(4,'Arab world','oud')
F.path(f'M{x} {y+44} C{x+20} {y+50} {x+36} {y+76} {x+30} {y+98} C{x+22} {y+122} {x-22} {y+122} {x-30} {y+98} C{x-36} {y+76} {x-20} {y+50} {x} {y+44} Z',fill=WD);F.rect(x-5,y+14,10,36,fill=DC);F.path(f'M{x-5} {y+14} L{x+5} {y+14} L{x+30} {y+2} L{x+26} {y-4} Z',fill=DC)
F.circle(x,y+78,8,fill='ink');F.rect(x-14,y+104,28,5,fill=DC)
for a in(-3,-1,1,3):F.line(x+a,y+14,x+a*2.6,y+104,w=1)
A('1-08',1,F,'Instruments of five early worlds','Five pictures. Africa: a tall drum and an iron gong. Egypt: a bow-shaped harp and the sistrum, a metal rattle. Greece: a lyre and the double pipe aulos. Rome: the curved cornu and the straight tuba. Arab world: the oud, a lute with a round body and a bent head.')
# 2-02
F=Figure()
F.text(6,8,'A brush from a green stick',anchor='start',bold=True)
for i,t in enumerate(('1 beat the end','2 wash and cut','3 dip and paint')):
    x=70+i*132;F.text(x,110,t)
    if i==0:F.line(x-50,86,x+34,86,w=9,stroke='#7da05a');[F.line(x+30,86+d*1.2,x+50,84+d*4,w=1.6,stroke=DC) for d in(-3,-1,1,3)];F.ellipse(x+36,54,17,13,fill='mgrey');F.arrow(x+36,28,x+36,40,stroke='blue') ;F.rect(x-56,93,114,5,fill=WD,sw=1.2)
    if i==1:F.line(x-50,60,x+26,60,w=9,stroke='#7da05a');[F.line(x+26,60+d*1.1,x+46,60+d*2.6,w=1.8,stroke=DC) for d in(-3,-2,-1,0,1,2,3)];F.line(x+47,40,x+47,82,w=1.6,dash=True,stroke='red')
    if i==2:F.path(f'M{x-50} 90 C{x-20} 76 {x+6} 96 {x+30} 84',w=10,stroke='#8c2f3c');F.line(x+58,24,x+38,70,w=9,stroke='#7da05a');F.path(f'M{x+33} 69 L{x+43} 73 L{x+34} 90 L{x+27} 87 Z',fill='#8c2f3c',w=1.2)
F.text(6,146,'More substitutes',anchor='start',bold=True)
x=70;F.circle(x,206,42,fill='#d7dbe0');F.circle(x,206,36,w=1.2);[F.circle(x+a,206+b,9,fill=c,w=1.2) for a,b,c in((-16,-10,'#8c2f3c'),(12,-16,BR),(18,10,'#444'),(-10,16,'#7da05a'))];F.text(x,266,'tin lid: palette')
x=200;F.rect(x-46,166,92,84,fill=WD);F.rect(x-36,174,72,68,fill='white',sw=1.2);[F.rect(x+a-5,160,10,18,fill='mgrey',sw=1.4) for a in(-24,24)];F.text(x,266,'carton: board')
x=332;F.path(f'M{x-20} 178 L{x+20} 178 L{x+25} 204 '+' '.join(f'L{x+25-5*j} {204+(5 if j%2 else 0)}' for j in range(1,11))+f' L{x-20} 178 Z',fill='mblue')
for a in range(3):
    cx=x-40+a*40;F.circle(cx,234,13,w=3,stroke='blue')
F.text(x,266,'bottle top: stamp')
A('2-02',1,F,'Improvised tools for the art room','Above: a brush is made. 1 the end of a green stick is beaten with a stone until the fibres open; 2 it is washed and cut even; 3 it paints a red line. Below: a tin lid with four colours as a palette, a carton with two clips as a drawing board, a bottle top that prints circles as a stamp.')
# 2-03 great staff
F=Figure();X0=22;W=370
F.staff('C4 4 D4 4 E4 4 F4 4 G4 4 A4 4 B4 4 C5 4 ||',x=X0,y=30,w=W);F.staff('',clef='bass',x=X0,y=112,w=W)
F.line(X0,30,X0,152,w=2.4);F.line(X0+W-1,30,X0+W-1,152,w=4)
F.path(f'M{X0-5} 30 C{X0-17} 40 {X0-4} 80 {X0-15} 91 C{X0-4} 102 {X0-17} 142 {X0-5} 152',w=3)
st=(X0+W-(X0+46)-6+0)/8.7;st=(X0+W-(X0+40)-6)/8.7;xs=[X0+46+st*(i+.5) for i in range(8)]
for x,a,b in zip(xs,'CDEFGABC',['d','r','m','f','s','l','t',"d'"]):F.text(x,174,a,bold=True);F.text(x,196,b)
for i in(2,6):F.path(f'M{xs[i]+4} 208 C{xs[i]+10} 218 {xs[i+1]-10} 218 {xs[i+1]-4} 208',w=1.8,stroke='red');F.text((xs[i]+xs[i+1])/2,228,'semitone',size=13,color='red')
F.label('middle C',xs[0]-11,80,98,112,anchor='middle') if 0 else F.text(xs[0]+4,98,'middle C')
A('2-03',1,F,'The great staff with the scale of C','A treble staff above a bass staff, joined by a line and a brace. The scale climbs from middle C, on a short line between the staffs, to the next C. Below stand the letters C D E F G A B C and the solfa d r m f s l t d. Semitones lie between E and F and between B and C.')
F=Figure()
def note(x,y,L,dot=False):
    F.ellipse(x,y,7,5,rot=20,fill='ink' if L==4 else 'white',w=2);F.line(x+6,y,x+6,y-34,w=1.8)
    if L==8:F.path(f'M{x+6} {y-34} C{x+8} {y-26} {x+17} {y-24} {x+13} {y-12}',w=2.2)
    if dot:F.dot(x+14,y-2,2.4)
for i,(L,l2,t) in enumerate(((2,4,'2 + 1 = 3 beats'),(4,8,'1 + 1/2 = 1 1/2 beats'))):
    x=20+i*200;note(x,52,L,True)
    if L==4:F.ellipse(x,52,7,5,rot=20,fill='ink',w=2)
    F.text(x+36,40,'=',size=18);note(x+62,52,L);F.text(x+88,40,'+',size=18);note(x+112,52,l2)
    if l2==8:F.ellipse(x+112,52,7,5,rot=20,fill='ink',w=2)
    F.text(x+66,80,t)
F.staff('C4 4 D4 4 E4 4 | G4 2. | F4 4 E4 4 D4 4 | C4 2. ||',time='3/4',x=10,y=122,names=True)
A('2-03',2,F,'Dotted notes and a tune with dotted minims','Above: a dotted minim is a minim and a crotchet, 3 beats; a dotted crotchet is a crotchet and a quaver, one and a half beats. Below a tune in 3/4: C D E, G held for three beats, F E D, C held for three beats.')
# 2-06 plait, coil
F=Figure();CO=['mblue','mred','lgreen']
F.text(6,8,'1 plait',anchor='start',bold=True);F.text(210,8,'2 coil and sew',anchor='start',bold=True)
F.rect(28,20,130,10,fill=WD)
import itertools
# plait: three strands x=93+28*sin(t+phase), over/under by drawing pieces in order of depth
H=170;N=72
def sx(k,t):return 93+27*sin(2*pi*(t*2+k/3))
def dz(k,t):return sin(4*pi*(t*2+k/3))
seg=[]
for i in range(N):
    t=i/N
    for k in sorted(range(3),key=lambda k:dz(k,t)):seg.append((t,k))
for i in range(0,N,3):
    for k in sorted(range(3),key=lambda k:dz(k,(i+1.5)/N)):
        pts=[(sx(k,j/N),30+H*j/N) for j in range(i,i+5)]
        F.polyline(pts,w=17,stroke='ink');F.polyline(pts,w=13.5,stroke=CO[k])
F.text(93,232,'right over middle,\nleft over middle')
cx,cy=300,112;pts=[]
for i in range(0,361,3):
    a=i/360*2*pi*4;rr=8+i/360*66;pts.append((cx+rr*cos(a),cy+rr*sin(a)))
F.polyline(pts,w=17,stroke='ink');F.polyline(pts,w=14.5,stroke='mblue')
for i in ():
    a=i/360*2*pi*4;rr=8+i/360*66;F.dot(cx+rr*cos(a),cy+rr*sin(a),2.6,fill='red' if (i//9)%2 else 'white') if 0 else F.circle(cx+rr*cos(a),cy+rr*sin(a),2.8,fill=('mred' if (i//9)%2 else 'white'),stroke='none')
for i in range(100,361,12):
    a=i/360*2*pi*4;r1=8+i/360*66-8.2;F.line(cx+(r1-4)*cos(a),cy+(r1-4)*sin(a),cx+(r1+4)*cos(a),cy+(r1+4)*sin(a),w=2)
F.dim((cx-83,214),(cx+83,214),'12 cm',off=0) if 0 else (F.arrow(cx-83,206,cx+83,206,both=True),F.text(cx,222,'12 cm'))
A('2-06',1,F,'Plaiting and coiling a coaster','Left: three strips fixed at the top are plaited; right over middle, left over middle. Right: the plait is coiled in rounds, short stitches join each round to the one before; the coaster is 12 cm across.')
# 2-07 theatre plan
F=Figure();Q=lambda x,y,w,h,n,c:(F.rect(x,y,w,h,fill=c),F.text(x+w/2,y+h/2+1,n,bold=True,halo=False))
F.rect(50,4,300,372,sw=4)
Q(56,10,70,44,'7','lgreen');Q(132,10,64,44,'7','lgreen');Q(202,10,62,44,'8','lgreen');Q(270,10,74,44,'9','lgreen')
Q(110,66,180,70,'4','lred');Q(56,66,50,70,'5','lgrey');Q(294,66,50,70,'5','lgrey');F.line(110,136,290,136,w=5)
for r in range(5):
    for j in range(9):
        if j!=4:F.rect(84+j*26,156+r*22,16,12,r=3,fill='lblue',sw=1.1)
F.text(200,206,'3',bold=True)
Q(160,272,80,28,'6','lgrey');Q(56,306,70,64,'1','lblue');F.rect(130,306,214,64,fill='white',stroke='none');F.text(230,336,'2',bold=True);F.line(56,302,156,302,w=3);F.line(244,302,344,302,w=3)
F.rect(210,370,46,12,fill='white',stroke='white',sw=0);F.arrow(233,404,233,378,stroke='blue');F.text(290,398,'way in')
F.text(20,120,'back\nstage',size=13) if 0 else None
F.text(6,428,'1 box office  2 foyer  3 auditorium  4 stage  5 wings',anchor='start');F.text(6,450,'6 control booth  7 dressing rooms  8 green room  9 store',anchor='start')
A('2-07',1,F,'Plan of a theatre (example)','A theatre from above. The way in leads to the box office and the foyer. Behind them lie the control booth and the auditorium with rows of seats. The seats face the stage with a wing on each side. Behind the stage are two dressing rooms, the green room and the store.')
# 3-01
F=Figure();C=[('travelling theatre','lred',['leader has a story','actors try it out,\nfind words and songs','show in many towns','a little new each time']),('literary play','lblue',['writer has an idea','writes every line','script is printed','others act it\nfar away'])]
for i,(t,c,L) in enumerate(C):
    x=100+i*200;F.rect(x-88,6,176,32,r=6,fill=c);F.text(x,23,t,bold=True,halo=False)
    for j,q in enumerate(L):
        y=56+j*62;F.arrow(x,y-17 if j==0 else y-20,x,y-1);F.rect(x-84,y,168,42,r=4,sw=1.4);F.text(x,y+22,q)
A('3-01',1,F,'Two ways of making a play','Two columns. Travelling theatre: the leader has a story, actors try it out and find words and songs, show in many towns, a little new each time. Literary play: the writer has an idea, writes every line, the script is printed, others act it far away.')
# 3-03
F=Figure();C=[('pre-production','lblue',['play, permission','money, date, place','audition','design, publicity','rehearsals']),('production','lred',['check props','open the doors','the shows','final bow','notes']),('post-production','lgreen',['strike the set','return and clean','count the money','report','say thank you'])]
for i,(t,c,L) in enumerate(C):
    x=66+i*134;F.rect(x-62,6,124,32,r=6,fill=c);F.text(x,23,t,bold=True,halo=False);F.rect(x-62,44,124,142,r=4,sw=1.4)
    for j,q in enumerate(L):F.text(x,62+j*27,q,halo=False)
    if i<2:F.arrow(x+62,22,x+72,22)
F.arrow(6,206,394,206);F.text(66,224,'longest stage');F.text(200,224,'day of the show');F.text(334,224,'after the show')
A('3-03',1,F,'The three stages of a production','Three columns in the order of time. Pre-production: play and permission, money, date and place, audition, design and publicity, rehearsals. Production: check props, open the doors, the shows, final bow, notes. Post-production: strike the set, return and clean, count the money, report, say thank you.')
# 3-06
F=Figure();Pd=[('Medieval',500,1400,'lgrey'),('Renaissance',1400,1600,'lgreen'),('Baroque',1600,1750,'lred'),('Classical',1750,1820,'lblue'),('Romantic',1820,1900,'lgreen'),('Modern',1900,2000,'lgrey')]
F.text(6,8,'The six periods (years rounded)',anchor='start',bold=True)
Y=20
for n,a,b,c in Pd:
    x=lambda y:14+(y-500)*.24
    F.rect(x(a),Y,x(b)-x(a),18,fill=c)
    s=f'{n}, {"from " if n=="Modern" else ""}{a}'+('' if n=='Modern' else f' to {b}')
    if n=='Medieval':F.text(x(950),Y+10,s,halo=False)
    else:F.text(x(a)-6,Y+10,s,anchor='end')
    Y+=24
F.text(6,Y+20,'Six composers',anchor='start',bold=True);Y+=34
x=lambda y:20+(y-1680)*1.47
for y in(1700,1750,1800,1850,1900):F.line(x(y),Y,x(y),Y+166,w=1,stroke='grey');F.text(x(y),Y+178,str(y),size=13)
for i,(n,a,b,e) in enumerate((('Bach',1685,1750,0),('Handel',1685,1759,0),('Mozart',1756,1791,0),('Beethoven',1770,1827,0),('Clara Schumann',1819,1896,1),('Coleridge-Taylor',1875,1912,1))):
    y=Y+6+i*27;F.rect(x(a),y,x(b)-x(a),16,fill='mblue' if i%2 else 'lblue')
    if e:F.text(x(a)-6,y+9,f'{n}, {a} to {b}',anchor='end')
    else:F.text(x(b)+6,y+9,f'{n}, {a} to {b}',anchor='start')
A('3-06',1,F,'Time line of Western art music','Above: bars for six periods, Medieval 500 to 1400, Renaissance 1400 to 1600, Baroque 1600 to 1750, Classical 1750 to 1820, Romantic 1820 to 1900, Modern from 1900. Below: the lives of Bach 1685 to 1750, Handel 1685 to 1759, Mozart 1756 to 1791, Beethoven 1770 to 1827, Clara Schumann 1819 to 1896, Coleridge-Taylor 1875 to 1912.')
# 3-07 feet
def foot(x,y,ang,c='lblue',k=1):
    # heel at x,y; toe in direction ang (deg, ccw, y up)
    a=radians(ang);L=52*k
    p=lambda u,v:(x+(u*cos(a)-v*sin(a))*k,y-(u*sin(a)+v*cos(a))*k)
    q=lambda *z:' '.join(f'{p(*w)[0]:.1f} {p(*w)[1]:.1f}' for w in z)
    F.path(f'M{q((0,0))} C{q((0,-9),(10,-9),(18,-6))} C{q((28,-5),(34,-11),(42,-9))} C{q((54,-6),(54,6),(42,9))} C{q((34,11),(28,5),(18,6))} C{q((10,9),(0,9),(0,0))} Z',fill=c)
F=Figure()
def cap(i,t):
    x=[66,200,334,130,270][i];y=[30,30,30,140,140][i];F.text(x,y+46,t,bold=True);return x,y
x,y=cap(0,'1 heels together');foot(x-1,y,180);foot(x+1,y,0,'lred')
x,y=cap(1,'2 feet apart');foot(x-13,y,180);foot(x+13,y,0,'lred')
x,y=cap(2,'3 heel to middle');foot(x+22,y-9,180);foot(x-4,y+10,0,'lred')
x,y=cap(3,'4 one in front');foot(x+25,y-22,180);foot(x-25,y+20,0,'lred')
x,y=cap(4,'5 close');foot(x+25,y-9,180);foot(x-25,y+10,0,'lred')
F.text(200,212,'seen from above; the audience is below');F.text(200,232,'blue: right foot, red: left foot')
A('3-07',1,F,'The five positions of the feet in ballet','Footprints seen from above with toes turned outwards. First: heels touch. Second: heels apart. Third: the heel of the front foot is at the middle of the back foot. Fourth: one foot in front of the other with a space. Fifth: the front foot close before the back foot, heel to toe.')
F=Figure()
def sf(x,y,c,dash=False):
    F.path(f'M{x-8} {y-12} C{x-10} {y-28} {x+10} {y-28} {x+8} {y-12} C{x+7} {y-2} {x+6} {y+4} {x+6} {y+12} C{x+6} {y+24} {x-6} {y+24} {x-6} {y+12} C{x-6} {y+4} {x-7} {y-2} {x-8} {y-12} Z',fill=c,**({'dash':True} if dash else {}))
for i,(t,sub) in enumerate((('1 2 3, wait on 4','left foot forward and back'),('5 6 7, wait on 8','right foot back and to the middle'))):
    X=100+i*204;F.line(X-84,120,X+84,120,w=1,dash=True,stroke='grey');F.text(X-88,132,'middle',size=13,anchor='start')
    if i==0:
        sf(X-14,120,'white',True);sf(X-14,54,'lred');sf(X+18,120,'lblue');F.arrow(X-32,98,X-32,56,stroke='red');F.arrow(X-46,56,X-46,98,stroke='red')
        F.text(X-32,40,'1',bold=True,color='red');F.text(X-60,78,'3',bold=True,color='red');F.text(X+42,120,'2',bold=True,color='blue')
    else:
        sf(X+18,120,'white',True);sf(X+18,186,'lblue');sf(X-14,120,'lred');F.arrow(X+36,142,X+36,184,stroke='blue');F.arrow(X+50,184,X+50,142,stroke='blue')
        F.text(X+36,200,'5',bold=True,color='blue');F.text(X+64,162,'7',bold=True,color='blue');F.text(X-36,108,'6',bold=True,color='red')
    F.text(X,238,t,bold=True);F.text(X,258,sub,size=13)
F.text(200,8,'forward is up; red: left foot, blue: right foot')
A('3-07',2,F,'The basic step of salsa','Footprints seen from above. Counts 1 to 3: the left foot steps forward, the weight goes back on the right foot, the left foot returns to the middle; wait on 4. Counts 5 to 7: the right foot steps back, the weight goes on the left foot, the right foot returns to the middle; wait on 8.')
# 3-09
F=Figure();D=[('I like to draw\nand plan','lblue',['architect','graphic designer','cartoonist']),('I like to build\nand shape','lred',['sculptor','potter','set designer']),('I like cloth,\ncolour and style','lgreen',['fashion designer','textile designer','interior decorator']),('I like to explain\nand care','lgrey',['art teacher','museum curator','art writer'])]
for i,(t,c,L) in enumerate(D):
    x=100+(i%2)*200;y=6+(i//2)*166
    F.rect(x-88,y,176,150,fill='white',sw=2.6);F.rect(x-88,y,176,46,fill=c);F.text(x,y+24,t,bold=True,halo=False);F.dot(x+76,y+100,4)
    for j,q in enumerate(L):F.text(x,y+66+j*28,q)
A('3-09',1,F,'Four doors to careers in art','Four doors. Draw and plan: architect, graphic designer, cartoonist. Build and shape: sculptor, potter, set designer. Cloth, colour and style: fashion designer, textile designer, interior decorator. Explain and care: art teacher, museum curator, art writer.')
# 3-10 map
F=Figure();PL=[('Sukur',13.57,10.74),('Osogbo',4.56,7.76),('Argungu',4.52,12.74),('Yankari',10.5,9.75),('Obudu',9.37,6.38),('Abeokuta',3.35,7.16),('Badagry',2.88,6.42),('Ogbunike',6.90,6.19)]
m=F.map_nigeria(mark={'Adamawa':'lblue','Osun':'lred','Kebbi':'lblue','Bauchi':'lgreen','Cross River':'lgreen','Ogun':'lgrey','Lagos':'lred','Anambra':'lgreen'})
pt=m.p
for i,(n,a,b) in enumerate(PL,1):
    x,y=pt(a,b) if callable(pt) else (0,0)
    F.circle(x,y,10,fill='white');F.text(x,y+1,str(i),bold=True,size=13,halo=False)
yb=352
for i,t in enumerate(('1 Sukur','2 Osun-Osogbo','3 Argungu','4 Yankari','5 Obudu Plateau','6 Olumo Rock','7 Badagry','8 Ogbunike Caves')):F.text([14,142,262][i%3],yb+(i//3)*20,t,anchor='start')
A('3-10',1,F,'Eight attractions of Nigeria','A map of Nigeria with numbers. 1 Sukur in Adamawa in the north-east, 2 Osun-Osogbo in Osun, 3 Argungu in Kebbi in the north-west, 4 Yankari in Bauchi, 5 Obudu Plateau in Cross River, 6 Olumo Rock at Abeokuta in Ogun, 7 Badagry in Lagos on the coast, 8 Ogbunike Caves in Anambra.')
S.save()
