import sys,math;sys.path.insert(0,'/work/ln/tmp/s1-marketing-2025')
from mk import *
S=Set('s1-visual-art-2025');I='s1-visual-art-2025-'
F=Figure()  # risk
t(F,232,18,'How bad?','middle',True)
for j,s in enumerate(('1 scratch','2 doctor','3 lasting')):t(F,150+92*j+0,42,s,'middle',z=14)
for i,s in enumerate(('3 likely','2 possible','1 seldom')):
    t(F,96,86+62*i,s,'end')
    for j in range(3):
        v=(3-i)*(j+1);F.rect(104+92*j,56+62*i,92,62,fill='lgreen' if v<3 else 'white' if v<5 else 'lred');t(F,150+92*j,87+62*i,str(v),'middle',True,20)
t(F,8,56,'How',b=True);t(F,8,72,'likely?',b=True)
for i,(c,a) in enumerate((('lgreen','1 to 2: go on with care'),('white','3 to 4: change something first'),('lred','6 to 9: stop'))):
    F.rect(104,256+26*i,20,18,fill=c);t(F,132,265+26*i,a)
S.add(I+'1-03',1,F,'Points for a risk','A table of nine fields. The points for how likely, 1 to 3, are multiplied by the points for how bad, 1 to 3. 1 to 2: go on with care; 3 to 4: change something first; 6 to 9: stop.')
F=Figure()  # folder
k=4.2;x0=30;y0=70
F.rect(x0,y0,36*k,48*k,fill='lblue');F.rect(x0+38*k,y0,36*k,48*k,fill='lblue')
F.rect(x0+33*k,y0,8*k,48*k,fill='lgrey')
gx=x0+38*k
F.polygon([(gx+20,y0),(gx+34,y0-40),(gx+36*k-14,y0-40),(gx+36*k,y0)],fill='white');F.polygon([(gx+20,y0+48*k),(gx+34,y0+48*k+40),(gx+36*k-14,y0+48*k+40),(gx+36*k,y0+48*k)],fill='white')
F.polygon([(gx+36*k,y0+6),(gx+36*k+38,y0+20),(gx+36*k+38,y0+48*k-20),(gx+36*k,y0+48*k-6)],fill='white')
t(F,x0+16*k,y0+96,'front','middle',True);t(F,x0+16*k,y0+114,'cover','middle',True);t(F,gx+21*k,y0+96,'back','middle',True);t(F,gx+21*k,y0+114,'cover','middle',True)
t(F,gx+90,y0-20,'flap','middle');t(F,gx+90,y0+48*k+20,'flap','middle');t(F,gx+36*k+19,y0+100,'flap','middle')
t(F,x0+37*k,y0+70,'cloth','middle',z=13)
for y in(y0+60,y0+140):F.circle(x0+8,y,3,fill='ink' if 0 else 'white');F.path(f'M{x0+5} {y} Q{x0-14} {y+8} {x0-20} {y+26}',fill='none')
yb=y0+48*k+62
F.dim((x0,yb-14),(x0+36*k,yb-14),'36 cm',14);F.dim((x0+38*k,yb-14),(x0+74*k,yb-14),'36 cm',14);t(F,x0+37*k,yb+16,'2 cm','middle',z=13)
t(F,x0+20,y0-20,'48 cm high',b=False)
S.add(I+'1-04',1,F,'The open folder seen from inside','Two covers, each 36 cm wide and 48 cm high, lie side by side with a gap of 2 cm. A strip of cloth joins them. The back cover has three flaps, top, bottom and side; the front cover has two strings.')
F=Figure()  # improvisation
def cell(i,a,b):
    x=6+132*(i%3);y=6+150*(i//3);F.rect(x,y,124,142,r=6,fill='none',sw=1);t(F,x+62,y+110,a,'middle',True);t(F,x+62,y+128,b,'middle',z=13);return x,y
x,y=cell(0,'chewing stick','brush');F.line(x+22,y+80,x+80,y+38,w=8);[F.line(x+80,y+38,x+80+18*math.cos(a),y+38-18*math.sin(a),w=1.5) for a in(.1,.3,.5,.7,.9,1.1)]
x,y=cell(1,'raffia bundle','broad brush');F.line(x+62,y+12,x+62,y+52,w=6);F.rect(x+50,y+46,24,10,fill='lgrey');[F.line(x+52+3.3*q,y+56,x+44+6*q,y+92,w=1.4) for q in range(7)]
x,y=cell(2,'sharp bamboo','pen');F.path(f'M{x+20} {y+34} L{x+80} {y+34} L{x+106} {y+58} L{x+20} {y+58} Z',fill='lgreen');F.line(x+44,y+34,x+44,y+58);F.line(x+92,y+53,x+106,y+58,w=1.5)
x,y=cell(3,'tin lid, plate','palette');F.ellipse(x+62,y+56,46,26,fill='white');[F.circle(x+62+dx,y+56+dy,8,fill=c) for dx,dy,c in((-22,-4,'mred'),(2,-10,'mblue'),(24,0,'lgrey'))]
x,y=cell(4,'comb, spoon','clay tools');F.rect(x+14,y+24,42,12,fill='lgrey');[F.line(x+17+6*q,y+36,x+17+6*q,y+58,w=2) for q in range(7)];F.ellipse(x+92,y+32,13,18,fill='lgrey');F.line(x+92,y+50,x+92,y+92,w=4)
x,y=cell(5,'turned chair','easel');F.line(x+36,y+14,x+36,y+94,w=4);F.line(x+88,y+14,x+88,y+94,w=4);F.rect(x+26,y+10,72,48,fill='white');F.line(x+30,y+70,x+94,y+70,w=5);F.circle(x+52,y+32,8,fill='lred');F.line(x+30,y+48,x+94,y+48)
S.add(I+'1-05',1,F,'Six safe substitutes','Six drawings: a chewing stick as brush, a raffia bundle as broad brush, sharp bamboo as pen, a tin lid as palette, comb and spoon as clay tools, a chair turned round as easel.')
F=Figure()  # room 24x16
k=15.6;X=lambda a:12+k*a;Y=lambda b:10+k*(16-b);v=(12,7);r=3/8
P=lambda a,b,s:(v[0]+(a-v[0])*s,v[1]+(b-v[1])*s)
def q(*pts,**kw):F.polygon([(X(a),Y(b)) for a,b in pts],**kw)
q((0,0),(24,0),(24,16),(0,16),fill='white')
q((0,0),(24,0),P(24,0,r),P(0,0,r),fill='lgrey')
q(P(0,0,r),P(24,0,r),P(24,16,r),P(0,16,r),fill='lblue')
L=lambda a,b,c,d,**k2:F.line(X(a),Y(b),X(c),Y(d),**k2)
for i in range(1,8):
    e=P(3*i,0,r);L(3*i,0,*e,w=1.3)
# rows: floor point at front parameter a, scale s ; diagonal from (0,front) to (24,r): crossing with depth line 3i
for i in range(1,8):
    # squares: depth z proportional so that 1/s linear
    s=1/(1+(1/r-1)*i/8);a,b=P(0,0,s);c,_=P(24,0,s);L(a,b,c,b,w=1.3)
e=P(24,0,r);L(0,0,*e,w=2.5,stroke='red')
for c in((0,0),(24,0),(0,16),(24,16)):L(*c,*P(*c,r),w=2)
L(0,7,24,7,w=1.2,dash='5 4');F.circle(X(12),Y(7),4,fill='red');t(F,X(12)+8,Y(7)-12,'VP',b=True,halo=True);t(F,X(.4),Y(7)-10,'eye level',halo=True)
# door on right wall x=24, between s1,s2
s1,s2=.72,.55;A=P(24,0,s1);B=P(24,0,s2);C=P(24,12.4,s2);D=P(24,12.4,s1);q(A,B,C,D,fill='white')
s1,s2=.8,.55;q(P(0,6,s1) if 0 else P(0,9,s1),P(0,9,s2),P(0,13,s2),P(0,13,s1),fill='white')
S.add(I+'1-11',1,F,'A tiled room in one-point perspective','A room 24 cm wide and 16 cm high. All depth lines run to the vanishing point VP on the eye level, 7 cm above the bottom. A red diagonal across the floor gives the level lines of the tiles. A door on the right wall and a window on the left lie between depth lines.')
F=Figure()  # motifs
def ce(i,a,b):
    x=6+132*(i%3);y=6+160*(i//3)
    if i>2:x+=66
    F.rect(x,y,124,152,r=6,fill='none',sw=1);t(F,x+62,y+122,a,'middle',True);t(F,x+62,y+139,b,'middle',z=13);return x+62,y+58
x,y=ce(0,'Uli','curves and space');pts=[(x+a*3.1*math.cos(a),y+a*3.1*math.sin(a)) for a in[i*.25 for i in range(4,40)]];F.polyline(pts,w=4);F.path(f'M{pts[-1][0]} {pts[-1][1]} Q{x+36} {y-52} {x+52} {y-40}',fill='none',w=2.5) if 0 else None;[F.circle(x+a,y+b,3,fill='ink' if 0 else 'ink') for a,b in((-48,-40),(-40,-48),(46,44))]
x,y=ce(1,'Nsibidi','message signs');F.path(f'M{x-24} {y-38} Q{x+12} {y} {x-24} {y+38}',fill='none',w=4);F.path(f'M{x+24} {y-38} Q{x-12} {y} {x+24} {y+38}',fill='none',w=4);F.line(x-46,y-20,x-46,y+20,w=4);F.circle(x+44,y,7,fill='none',w=3) if 0 else F.circle(x+44,y,7,fill='none')
x,y=ce(2,'Adire','bird in a square');F.rect(x-42,y-42,84,84,fill='mblue');F.path(f'M{x-28} {y+6} Q{x-6} {y-26} {x+12} {y-8} Q{x+16} {y-26} {x+26} {y-18} L{x+36} {y-14} L{x+26} {y-10} Q{x+22} {y+20} {x-6} {y+20} Z',fill='white');F.line(x-2,y+20,x-6,y+34,w=2,stroke='white');F.line(x+6,y+19,x+6,y+34,w=2,stroke='white');[F.circle(x+a,y+b,3,fill='white') for a,b in((-34,-34),(-20,-34),(-6,-34),(8,-34),(22,-34),(34,-34))]
x,y=ce(3,'Arewa','interlaced knot');
for r1 in(0,45):
    P1=[(x+44*math.cos(math.radians(r1+45+90*i)),y+44*math.sin(math.radians(r1+45+90*i))) for i in range(4)];F.polygon(P1,fill='none',w=9);
for r1 in(0,45):
    P1=[(x+44*math.cos(math.radians(r1+45+90*i)),y+44*math.sin(math.radians(r1+45+90*i))) for i in range(4)];F.polygon(P1,fill='none',w=5,stroke='lgreen')
x,y=ce(4,'Benin','bands that cross')
for ph,c in((0,'lred'),(math.pi,'mred')):
    U=[(x-48+2*i,y-9+16*math.sin(ph+i*.262)) for i in range(49)];D=[(a,b+18) for a,b in U];F.polygon(U+D[::-1],fill=c)
S.add(I+'2-08',1,F,'Five old sources of motifs (our own designs in their spirit)','Five small designs: uli with a spiral and dots, nsibidi with two curves, a line and a ring, adire with a white bird in a blue square, Arewa with an interlaced star knot, Benin with two crossing bands.')
F=Figure()  # goat abstract
def fr(i,s):
    x=6+198*(i%2);y=6+150*(i//2);F.rect(x,y,190,142,r=4,fill='none',sw=1);t(F,x+95,y+129,s,'middle',True);return x,y
x,y=fr(0,'1 natural')
F.path(f'M{x+52} {y+48} C{x+70} {y+40} {x+110} {y+44} {x+130} {y+42} C{x+146} {y+46} {x+146} {y+74} {x+134} {y+80} C{x+110} {y+88} {x+76} {y+88} {x+60} {y+80} C{x+48} {y+74} {x+46} {y+56} {x+52} {y+48} Z',fill='lgrey')
for a in(62,74,122,134):F.path(f'M{x+a-4} {y+78} L{x+a-3} {y+114} L{x+a+4} {y+114} L{x+a+5} {y+78} Z',fill='lgrey')
F.path(f'M{x+54} {y+66} L{x+40} {y+44} L{x+22} {y+48} L{x+16} {y+40} L{x+30} {y+24} L{x+46} {y+22} L{x+66} {y+46} Z',fill='lgrey');F.path(f'M{x+42} {y+22} Q{x+50} {y+6} {x+64} {y+8}',fill='none');F.path(f'M{x+38} {y+23} Q{x+44} {y+8} {x+56} {y+4}',fill='none')
F.path(f'M{x+46} {y+28} Q{x+60} {y+28} {x+58} {y+36} Z',fill='white');F.circle(x+34,y+32,2,fill='ink');F.line(x+24,y+48,x+26,y+60);F.line(x+28,y+48,x+30,y+58);F.path(f'M{x+138} {y+46} Q{x+152} {y+36} {x+150} {y+30}',fill='none')
for a,b in((70,56),(84,64),(98,54),(112,66),(124,56),(78,74),(104,76)):F.line(x+a,y+b,x+a+7,y+b+3,w=1)
x,y=fr(1,'2 simplified');F.path(f'M{x+20} {y+40} L{x+44} {y+22} L{x+66} {y+46} L{x+140} {y+44} L{x+142} {y+114} L{x+130} {y+114} L{x+126} {y+84} L{x+76} {y+84} L{x+74} {y+114} L{x+62} {y+114} L{x+56} {y+72} L{x+40} {y+46} L{x+24} {y+50} Z',fill='lgrey');F.path(f'M{x+44} {y+22} Q{x+50} {y+8} {x+62} {y+8}',fill='none',w=3) if 0 else F.path(f'M{x+44} {y+22} Q{x+50} {y+8} {x+62} {y+8}',fill='none')
x,y=fr(2,'3 geometric');F.ellipse(x+100,y+62,42,22,fill='lblue');F.polygon([(x+18,y+44),(x+58,y+20),(x+62,y+52)],fill='lred');F.line(x+54,y+22,x+72,y+6,w=4)
for a in(74,88,114,128):F.line(x+a,y+78,x+a,y+114,w=4)
x,y=fr(3,'4 abstract');F.path(f'M{x+66} {y+84} Q{x+104} {y+4} {x+150} {y+84} Z',fill='lblue');F.polygon([(x+24,y+60),(x+70,y+26),(x+62,y+68)],fill='mred');F.line(x+66,y+24,x+98,y+8,w=6);F.rect(x+66,y+94,84,8,fill='ink')
S.add(I+'2-09',1,F,'A goat on the way to abstraction','Four fields: 1 a natural goat with hair and eye; 2 a clear outline without detail; 3 an oval, a triangle and lines; 4 four shapes that hold only the movement.')
F=Figure()  # pixel vector
pix=['00111100','01111110','11011011','11111111','10111101','11000011','01111110','00111100']
for j,r_ in enumerate(pix):
    for i,c in enumerate(r_):F.rect(12+21*i,34+21*j,21,21,fill='mblue' if c=='1' else 'white',sw=1)
t(F,96,18,'Pixel picture','middle',True,15);t(F,300,18,'Vector picture','middle',True,15)
F.circle(300,118,84,fill='lgreen');F.circle(272,94,9,fill='white');F.circle(328,94,9,fill='white');F.path('M262 142 Q300 180 338 142',fill='none')
F.circle(300,118,3,fill='red');F.line(300,118,384,118,w=1.5,dash='4 3');t(F,342,129,'radius','middle',z=13)
t(F,96,222,'a net of small squares','middle');t(F,96,240,'steps when enlarged','middle');t(F,300,222,'points and curves','middle');t(F,300,240,'sharp at any size','middle')
t(F,96,262,'row 1: 2W 4B 2W','middle',True);t(F,300,262,'circle, middle, radius','middle',True)
S.add(I+'2-10',1,F,'One face, stored in two ways','Left a face built of 8 by 8 squares, with the code of the first row: 2W 4B 2W. Right the same face built of circles and a curve with a middle point and a radius.')
F=tab([['Family','Terms'],['Drawing','contour, hatching, crosshatching, tone, proportion, foreshortening'],['Painting','hue, tint, value, intensity, wash, pigment, binder'],['Print, textile','block, edition, registration, resist, motif, repeat'],['Sculpture, clay','relief, in the round, armature, maquette, slip, terracotta, kiln'],['Composition','format, focal point, balance, contrast, rhythm, negative shape, thumbnail'],['Kinds of pictures','portrait, landscape, still life, mural, collage, mosaic, abstract']],[1,2.2])
S.add(I+'2-11',1,F,'Six families of terms','A table of the families drawing, painting, print and textile, sculpture and clay, composition and kinds of pictures with their terms.')
F=Figure()  # star
def sq(x,y,R,o,**k):F.polygon([(x+R*math.cos(math.radians(o+90*i)),y+R*math.sin(math.radians(o+90*i))) for i in range(4)],**k)
for i,(x,s) in enumerate(((68,'1 circle, square'),(200,'2 turned by 45°'),(332,'3 the star'))):
    if i<2:F.circle(x,72,58,fill='none',w=1);F.line(x-58,72,x+58,72,w=1,dash='4 3');F.line(x,14,x,130,w=1,dash='4 3')
    if i<2:sq(x,72,58,45,fill='none',w=2.5)
    if i==1:sq(x,72,58,0,fill='none',w=2.5,stroke='red')
    if i==2:
        r_=58*math.cos(math.radians(45))/math.cos(math.radians(22.5));F.polygon([p for j in range(8) for p in((x+58*math.cos(math.radians(45*j)),72+58*math.sin(math.radians(45*j))),(x+r_*math.cos(math.radians(45*j+22.5)),72+r_*math.sin(math.radians(45*j+22.5))))],fill='mblue')
    t(F,x,148,s,'middle')
for a in range(5):
    for b in range(2):
        x=48+76*a;y=204+76*b;r0=38;r_=r0*math.cos(math.radians(45))/math.cos(math.radians(22.5));F.polygon([p for j in range(8) for p in((x+r0*math.cos(math.radians(45*j)),y+r0*math.sin(math.radians(45*j))),(x+r_*math.cos(math.radians(45*j+22.5)),y+r_*math.sin(math.radians(45*j+22.5))))],fill='mblue' if (a+b)%2==0 else 'lgreen')
t(F,200,336,'4 repeated, tip to tip, it can grow for ever','middle')
S.add(I+'3-06',1,F,'An eight-pointed star and its pattern','Stage 1: a circle with a square. Stage 2: a second square turned by 45 degrees. Stage 3: the star with eight points. Stage 4: ten stars, tip to tip, make a pattern.')
F=tab([['Maker','Place','Known for'],['Workshops of Nok','central Nigeria','hollow terracotta, pierced eyes'],['Igun Eronmwon','Benin City','brass casting by lost wax'],['Weavers of Akwete','Abia State','patterned cotton, upright loom'],['Adire dyers','Abeokuta, Ibadan, Osogbo','indigo cloth with resist'],['Leonardo','Italy','Mona Lisa, notebooks'],['Michelangelo','Italy','David, Sistine ceiling'],['Dürer','Germany','hare, woodcuts'],['Hokusai','Japan','The Great Wave']],[1.25,1.2,1.7])
S.add(I+'3-07',1,F,'Eight masters: four workshops, four persons','A table with maker, place and what they are known for: Nok, Igun Eronmwon, Akwete, adire dyers, Leonardo, Michelangelo, Dürer and Hokusai.')
F=tab([['Artist','Material and way','Question'],['Nike Davies-Okundaye','indigo, cloth, resist','How does an old craft stay alive?'],['Bruce Onobrakpeya','prints in deep relief','How can a print tell our stories?'],['Peju Alatise','sculpture, story','What does a child dream of?'],['Victor Ehikhamenor','signs over whole surfaces','Who writes our history?'],['El Anatsui','metal caps, copper wire','What can waste become?'],['Pablo Picasso','many sides at once','How do I see a thing whole?'],['Yayoi Kusama','dots, mirrors','Where do I end?']],[1.4,1.25,1.5])
S.add(I+'3-08',1,F,'Seven artists, their material and a question','A table of seven artists with material and way of working and a question that their art lets us ask.')
F=Figure();E=[(200,36,'1 Look','who needs what?'),(322,92,'2 Idea','own style'),(346,184,'3 Trial','three pieces'),(280,274,'4 Count','cost, price'),(120,274,'5 Make','small number'),(54,184,'6 Offer, sell','stall, order'),(78,92,'7 Care','ask, thank')]
for x,y,a,b in E:box(F,x-(66 if x==200 else 50),y-25,132 if x==200 else 100,50,a+'\n'+b,'lgreen' if a[0]=='1' else 'lblue')
for q_ in((268,46,300,65),(334,119,340,157),(330,211,308,247),(228,274,172,274),(92,247,70,211),(60,157,66,119),(100,65,132,46)):F.arrow(*q_)
t(F,200,150,'Whoever begins','middle');t(F,200,168,'with step 5','middle',True);t(F,200,186,'fills a box','middle');t(F,200,204,'under the bed.','middle')
S.add(I+'3-11',1,F,'Seven steps from idea to customer','Seven boxes in a ring: look, idea, trial, count, make, offer and sell, care, and again look.')
S.save()
