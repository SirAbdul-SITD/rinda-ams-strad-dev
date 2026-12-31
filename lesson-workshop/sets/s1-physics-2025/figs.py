def ray(F,P,Q,t=.55,**k):
    k.setdefault('w',1.9);F.line(*P,*Q,**k);d=dist(P,Q);M=mid(P,Q,t);u=((Q[0]-P[0])/d,(Q[1]-P[1])/d)
    k.pop('dash',None);F.arrow(M[0]-u[0]*4,M[1]-u[1]*4,M[0]+u[0]*5,M[1]+u[1]*5,size=9,**k)
def water(F,x0,x1,y0,y1,c='lblue'):F.polygon([(x0,y0),(x1,y0),(x1,y1),(x0,y1)],fill=c,stroke='none')
# 1-02
F=Figure();F.table([['Hazard','What can happen','How we prevent it'],['torn cable','electric shock, fire','use dry cells; put the cable away'],['hot tin, candle','burn, fire','tongs, tied hair, water ready'],['cracked glass','cut','check before use, brush up pieces'],['wet floor, bags','fall','wipe at once, bags under the bench'],['heavy mass','crushed foot','low over the bench, box below'],['laser, sun','damage to the eye','never look into them']],widths=[1,1.1,1.5],align='start')
add('1-02',1,F,'Hazards in a physics room','A table with six hazards, what can happen and how it is prevented: torn cable, hot tin or candle, cracked glass, wet floor and bags, heavy mass, laser and sun.')
F=Figure();F.flow(['Am I safe myself?','Warn the others, call the teacher','Switch off or move away','Help the injured person','Write it in the accident book'],w=250)
add('1-02',2,F,'What to do first in an emergency','Five boxes from top to bottom: am I safe myself, warn the others and call the teacher, switch off or move away, help the injured person, write it in the accident book.')
# 1-03
F=Figure();F.rect(40,20,320,230,sw=4)
for x in(130,270):F.line(x-22,250,x+22,250,w=7,stroke='white');F.line(x-22,250,x-22,272,w=2.4);F.arc(x-22,250,44,270,360,w=1,dash=True) if 0 else None
F.text(130,288,'exit 1');F.text(270,288,'exit 2')
F.rect(150,30,100,20,fill='lgrey');F.text(200,40,'teacher',halo=False,size=13)
for x in(100,200,300):
    for y in(92,152):F.rect(x-34,y-13,68,26,fill='lblue');F.text(x,y,'bench',halo=False,size=13)
for y in(70,130,190):F.line(40,y-18,40,y+18,w=7,stroke='#8fc7ea');F.line(360,y-18,360,y+18,w=7,stroke='#8fc7ea')
F.rect(46,24,70,20,fill='mgrey');F.text(81,34,'cupboard',halo=False,size=13);F.rect(300,24,54,20,fill='mgrey');F.text(327,34,'store',halo=False,size=13)
F.rect(180,222,18,18,fill='white');F.line(189,225,189,237,stroke='green',w=4);F.line(183,231,195,231,stroke='green',w=4)
F.circle(212,231,9,fill='#e2c58a');F.circle(231,231,9,fill='mblue');F.text(200,206,'first-aid box, sand, water',size=13);F.text(20,130,'window',rot=90,size=13);F.text(380,130,'window',rot=90,size=13)
add('1-03',1,F,'Plan of a small physics laboratory','A room from above. Six benches with free ways, the table of the teacher in front, cupboard and store in the corners, windows on both sides, two exits at the back, and between them a first-aid box, sand and water.')
F=Figure()
def sbal(x,z,t):
    F.rect(x-24,30,48,140,r=6,fill='white');F.line(x,30,x,16,w=2);F.circle(x,11,5)
    for i in range(-1,6):
        y=70+i*16;F.line(x-24,y,x-(8 if i%5 else 4),y,w=2.4 if i==0 else 1.4)
    F.text(x-34,70,'0',anchor='end',size=14,bold=True);y=70+z*16;F.arrow(x+22,y,x-6,y,stroke='red',w=2.6,size=9);F.line(x,170,x,184);F.arc(x,190,6,-180,90,w=2);F.text(x,214,t)
sbal(66,0,'reads 0:\ngood');sbal(200,2,'reads 0.2 N:\nsubtract 0.2 N');sbal(334,-1,'0.1 N below zero:\nadd 0.1 N')
F.text(200,254,'Nothing hangs on the hook. One mark is 0.1 N.')
add('1-03',2,F,'Zero error of a spring balance','Three empty spring balances. The first pointer stands at 0. The second stands two marks past zero, at 0.2 N. The third stands one mark before zero, at minus 0.1 N.')
# 2-05: water graph of the old second lesson as Figure 2
N_,f_,_=old('s1-physics-2-07');add('2-05',2,f_['s1-physics-2-07-1'],N_['figures'][0]['title'],N_['figures'][0]['alt'])
# 2-08
F=Figure();G0=100
F.rect(0,G0,396,150,fill='#ead9b8',stroke='none',sw=0)
F.path('M110 112 C110 60 270 60 270 112 L270 225 L110 225 Z',fill='white',w=3.4)
F.polygon([(112,150),(268,150),(268,223),(112,223)],fill='#a98a5b',stroke='none');F.text(190,186,'slurry',halo=False);F.text(190,104,'gas',halo=False)
for x,y in((140,172),(232,168),(160,208),(226,206)):F.circle(x,y,4,fill='white',w=1.2)
F.polygon([(46,72),(82,72),(128,196),(112,205)],fill='#a98a5b',w=2.4);F.polygon([(268,196),(292,97),(316,97),(268,216)],fill='#a98a5b',w=2.4)
F.line(0,G0,56,G0,w=2);F.line(93,G0,114,G0,w=2);F.line(266,G0,292,G0,w=2);F.line(316,G0,396,G0,w=2)
F.line(190,73,190,34,w=3);F.line(190,34,340,34,w=3);F.rect(236,27,16,14,fill='red');F.line(340,34,340,89,w=3);F.line(340,89,348,89,w=3);F.rect(348,78,40,22,fill='grey');F.path('M359 78 C355 68 365 64 368 56 C373 64 381 68 377 78 Z',fill='#ffb84d',w=1.4)
F.arrow(64,40,64,66,stroke='red',w=2.6);F.text(62,18,'dung and\nwater in');F.text(244,14,'valve');F.text(368,114,'stove');F.arrow(309,92,309,70,stroke='red',w=2.6);F.text(298,54,'manure out',size=13);F.label('soil keeps\nit warm',88,214,46,234) if 0 else F.text(50,226,'soil keeps\nthe warmth');F.text(190,130,'dome',halo=False) if 0 else None
add('2-08',1,F,'A biogas plant cut open','A closed tank in the ground. Dung and water go in on the left through a slanting pipe. Gas bubbles rise from the slurry and collect under the dome. A pipe with a valve leads the gas to a stove. Used slurry leaves on the right as manure.')
F=Figure();F.cycle(['grass and\nmaize','cow','dung','biogas and\nslurry','flame and\nmanure'])
add('2-08',2,F,'The way of the carbon goes round','A circle of five stations: grass and maize, cow, dung, biogas and slurry, flame and manure. From the flame and the manure the way leads back to the plants.')
# 2-09 photon
F=Figure()
for y0,col,n,r,t in((60,'red',7,5,'strong red light: many small packets, no electron leaves'),(180,'blue',3,9,'weak blue light: few large packets, electrons leave')):
    F.rect(290,y0-36,22,72,fill='grey');F.text(334,y0-24 if col=='red' else y0+26,'metal',anchor='start',size=13)
    for i in range(n):
        x=60+i*(200/(n-1)) if n>1 else 60;y=y0+(-16 if i%2 else 12);F.circle(x,y,r,fill=col,w=1);F.arrow(x+r+2,y,x+r+14,y,stroke=col,w=1.6,size=7)
    if col=='blue':
        for dy in(-14,2):F.circle(286,y0+dy,4,fill='white',w=1.6);F.arrow(281,y0+dy,250,y0+dy-26,w=1.8,size=8)
        F.text(236,y0-44,'electrons',size=13)
    F.text(200,y0+52,t,size=13)
add('2-09',3,F,'Photons on a metal','Above: many small red packets of light reach a metal plate and no electron leaves. Below: three large blue packets reach the same metal and electrons fly out.')
# 2-11 flow
F=Figure();T='M20 60 C120 60 130 60 160 60 C190 60 190 97.5 220 97.5 L380 97.5';b='L380 142.5 L220 142.5 C190 142.5 190 180 160 180 C130 180 120 180 20 180 Z'
F.path(T+b.replace('L380 142.5','L380 142.5',1),fill='lblue',stroke='none');F.path(T,w=3);F.path('M20 180 C120 180 130 180 160 180 C190 180 190 142.5 220 142.5 L380 142.5',w=3)
for k in(-.66,-.22,.22,.66):
    y1,y2=120+60*k,120+22.5*k;F.path(f'M20 {y1:.1f} L160 {y1:.1f} C190 {y1:.1f} 190 {y2:.1f} 220 {y2:.1f} L380 {y2:.1f}',stroke='blue',w=1.4)
    F.arrow(70,y1,84,y1,stroke='blue',size=8,w=1.4);F.arrow(300,y2,314,y2,stroke='blue',size=7,w=1.4)
F.arrow(76,200,106,200,stroke='red',w=3);F.text(90,222,'50 cm/s');F.arrow(240,162,360,162,stroke='red',w=3);F.text(300,184,'200 cm/s');F.text(90,40,'wide: 4 cm²');F.text(300,76,'narrow: 1 cm²');F.text(200,248,'200 cm³ pass every part in each second')
add('2-11',3,F,'Flow through a wide and a narrow pipe','Water flows from a wide pipe of 4 square centimetres into a narrow one of 1 square centimetre. The flow lines come closer together. The speed is 50 cm/s in the wide part and 200 cm/s in the narrow part.')
# 3-01 electrophorus
F=Figure()
for i,(x,t) in enumerate(((66,'1  put the lid on'),(200,'2  touch the lid'),(334,'3  lift it'))):
    up=52 if i==2 else 0;F.rect(x-50,150,100,14,fill='mblue')
    for k in range(5):F.text(x-40+k*20,157,'−',bold=True,halo=False)
    y=138-up;F.rect(x-44,y,88,10,fill='lgrey');F.rect(x-7,y-50,14,50,fill='#f3c27a')
    if i!=2:F.line(x-44,149,x+44,149,w=1)
    for k in range(4):F.text(x-33+k*22,y+(-9 if i==2 and 0 else 5),'+',color='red',bold=True,halo=False,size=14)
    if i==0:
        for k in(-32,-16,16,32):F.text(x+k,y-9,'−',color='blue',bold=True)
    if i==1:F.path(f'M{x+70} {y-26} L{x+48} {y-10} C{x+38} {y-3} {x+32} {y-12} {x+42} {y-19} L{x+62} {y-40}',fill='lred',w=1.6);F.arrow(x+36,y-24,x+58,y-52,stroke='blue',w=2,size=8);F.text(x+34,y-72,'electrons leave',size=13,color='blue')
    if i==2:F.arrow(x+26,y-14,x+26,y-44,stroke='red',w=2.6)
    F.text(x,188,t)
F.label('plastic\nhandle',59,98,28,54) if 0 else F.text(32,102,'plastic\nhandle',size=13);F.text(200,214,'below: rubbed plastic plate')
add('3-01',3,F,'The electrophorus','Three pictures of a metal lid with a plastic handle and a negative plastic plate. 1: the lid lies on the plate, plus below, minus above. 2: a finger touches the lid and electrons leave. 3: the lid is lifted and is positive.')
# 3-02
F=Figure();F.table([['Field','Made by','Acts on','Force'],['gravitational','every mass','every mass','only attracts'],['electric','charges','charges','attracts or repels'],['magnetic','magnets, currents','magnets, currents','attracts or repels']],widths=[1.2,1.1,1.1,1.1])
add('3-02',1,F,'Three force fields','A table. Gravitational field: made by every mass, acts on every mass, only attracts. Electric field: made by charges, acts on charges, attracts or repels. Magnetic field: made by magnets and currents, acts on them, attracts or repels.')
F=Figure();S0=(24,120);dx=100;u=22
F.dot(*S0,6);F.text(24,146,'source',size=13)
for k in(1,2,3):
    x=S0[0]+dx*k;h=u*k;sk=.45*h;y=S0[1]-h/2
    P=[(x-sk/2,y+sk*.25),(x+sk/2,y-sk*.25),(x+sk/2,y-sk*.25+h),(x-sk/2,y+sk*.25+h)];F.polygon(P,fill='lblue' if k>1 else 'mblue',w=1.8)
    for j in range(1,k):F.line(*mid(P[0],P[3],j/k),*mid(P[1],P[2],j/k),w=1.2);F.line(*mid(P[0],P[1],j/k),*mid(P[3],P[2],j/k),w=1.2)
    F.text(x,186,f'{k} m');F.text(x,206,('1 square','4 squares','9 squares')[k-1]);F.text(x,226,('strength 1','strength 1/4','strength 1/9')[k-1],size=13)
    if k==3:F.items[0:0]=[] ; F.line(*S0,*P[1],w=1,dash=True);F.line(*S0,*P[2],w=1,dash=True)
add('3-02',2,F,'Twice the distance, a quarter of the strength','From a small source two lines spread out. At 1 m they pass 1 square, at 2 m 4 equal squares, at 3 m 9 squares. The strength is 1, one quarter and one ninth.')
# 3-07
F=Figure();F.field([(-55,0,1,'N'),(55,0,-1,'S')],bar=True)
add('3-07',1,F,'Field of a bar magnet','Curved lines leave the north pole of a bar magnet, run round through the space outside and enter the south pole. They are closest together at the poles.')
F=Figure();c=(200,130)
F.line(200,232,200,152,w=5,stroke='#b06a2a')
for r in(50,92):
    F.ellipse(*c,r*1.5,r*.55,stroke='blue',w=1.8);
    for s in(-1,1):
        y=c[1]+r*.55 if s>0 else c[1]-r*.55;F.arrow(200-6*(-s)+(40 if s>0 else -40),y-(1 if 0 else 0)+( -2 if s>0 else 2)*(r==50)*1.2,200+6*s*1+(40 if s>0 else -40)+4*s,y-(.0)+(-2 if s>0 else 2)*(r==50)*1.8,stroke='blue',w=1.8,size=9) if 0 else None
    for a in(300,120):
        P=(c[0]+r*1.5*cos(radians(a)),c[1]-r*.55*sin(radians(a)));Q=(c[0]+r*1.5*cos(radians(a+8)),c[1]-r*.55*sin(radians(a+8)));F.arrow(*P,*Q,stroke='blue',w=1.8,size=10)
F.line(200,152,200,26,w=5,stroke='#b06a2a');F.arrow(222,64,222,28,stroke='red',w=3);F.text(234,40,'current up',anchor='start',color='red')
for r_,a in((92,180),(92,0)):
    x=c[0]+r_*1.5*cos(radians(a));y=c[1];F.circle(x,y,17,fill='white',w=1.6);s=1 if a==180 else -1
    F.polygon([(x-4,y),(x+4,y),(x,y+13*s)],fill='red',stroke='red',w=1);F.polygon([(x-4,y),(x+4,y),(x,y-13*s)],fill='white',w=1)
F.text(62,164,'compass');F.text(338,164,'compass');F.text(200,252,'Lines run round the wire. Red: north end of the needle.',size=13)
add('3-07',2,F,'Field of a straight current','A wire stands upright and its current flows up. Two rings round the wire show the field; seen from above they run anticlockwise. Two compasses point along the ring.')
F=Figure();F.rect(110,80,190,16,fill='grey');F.rect(300,72,10,32,fill='grey');F.polygon([(110,80),(110,96),(94,88)],fill='grey')
xs=[130+i*14 for i in range(11)]
for x in xs:F.path(f'M{x} 100 C{x-6} 94 {x+2} 80 {x+8} 76',stroke='#b06a2a',w=3)
F.path(f'M{xs[0]} 100 L{xs[0]} 190',stroke='#b06a2a',w=2.4);F.path(f'M{xs[-1]+8} 76 L{xs[-1]+8} 60 L340 60 L340 190',stroke='#b06a2a',w=2.4)
F.component('closed',(xs[0],190),(230,190),'switch closed');F.component('cell',(230,190),(340,190),'cell')
for i,(x,y) in enumerate(((83,91),(102,98),(72,108))):F.path(f'M{x} {y} L{x} {y+18} C{x} {y+26} {x+10} {y+26} {x+10} {y+18} L{x+10} {y+4} C{x+10} {y-1} {x+3} {y-1} {x+3} {y+4} L{x+3} {y+16}',w=1.6)
F.text(60,166,'paper clips');F.label('iron nail',116,88,70,50);F.label('coil',200,76,200,40)
add('3-07',3,F,'An electromagnet from a nail','Insulated wire is wound round an iron nail and joined to a closed switch and a cell. The point of the nail holds three paper clips.')
# 3-08
F=Figure();F.rect(20,60,86,90,fill='mred');F.text(63,105,'N',halo=False,bold=True,size=24);F.rect(294,60,86,90,fill='mblue');F.text(337,105,'S',halo=False,bold=True,size=24)
for y in(74,136):F.arrow(110,y,290,y,stroke='grey',w=1.6)
F.circle(200,105,12,fill='#f0b98d',w=2);F.line(193,98,207,112,w=2);F.line(193,112,207,98,w=2);F.arrow(200,120,200,190,stroke='red',w=3.4);F.text(212,178,'force F',anchor='start',color='red');F.text(248,60,'field B',color='ink');F.text(200,30,'wire, seen from its end:\ncurrent away from you')
F.text(200,212,'Second finger away from you, first finger to the right:\nthe thumb points down.',size=13)
# check: F = I x B ; current into page (-z), B to +x ; (-z) x (x) = -y : down
add('3-08',1,F,'Force on a wire between two poles','A wire between a north pole on the left and a south pole on the right, seen from its end. The current flows away from you, the field runs from left to right, and the force on the wire points down.')
F=Figure()
for i,(t,ang) in enumerate((('moves in',35),('rests inside',0),('moves out',-35))):
    x=70+i*130
    for k in range(6):F.ellipse(x,86+k*9,30,8,stroke='#b06a2a',w=2.4)
    my=(22,60,22)[i];F.rect(x-9,my,18,34,fill='mblue',sw=1.6);F.rect(x-9,my+34,18,34,fill='mred',sw=1.6);F.text(x,my+17,'S',halo=False,bold=True,size=13);F.text(x,my+51,'N',halo=False,bold=True,size=13)
    if i==0:F.arrow(x+22,30,x+22,62,stroke='red',w=3)
    if i==2:F.arrow(x+22,62,x+22,30,stroke='red',w=3)
    F.line(x-30,131,x-30,176);F.line(x+30,131,x+30,176);F.circle(x,176,26,fill='white');F.line(x-30,176,x-26,176);F.line(x+30,176,x+26,176)
    p=pol(x,190,32,90-ang);F.arrow(x,190,*p,stroke='red',w=2.4,size=8);F.text(x,220,t);F.text(x,240,('to the right','zero','to the left')[i],size=13)
add('3-08',2,F,'A magnet and a coil','Three pictures of a coil with a meter. The magnet moves in: the needle goes to the right. The magnet rests inside: the needle stands at zero. The magnet moves out: the needle goes to the left.')
# 3-09
F=Figure();F.line(90,60,90,160) if 0 else None
F.component('cells',(90,160),(90,60),'3 V',side=-1);F.component('bulb',(90,60),(310,60),'bulb');F.line(90,160,150,160,stroke='red',w=2.4);F.line(310,60,310,160);F.line(310,160,250,160,stroke='red',w=2.4)
F.arrow(150,160,166,160,stroke='red',w=2.4,size=9) if 0 else F.dot(150,160,4,'red');F.dot(250,160,4,'red');F.rect(160,149,80,22,r=8,fill='lgrey');F.text(200,160,'key',halo=False);F.text(130,184,'probe',color='red');F.text(270,184,'probe',color='red');F.text(200,212,'Light: the path through the key is whole.')
add('3-09',1,F,'Circuit of a continuity tester','Two cells and a bulb are joined in series. Two free wires, the probes, touch both ends of a key. The bulb lights when the path is unbroken.')
F=Figure();F.polygon([(110,80),(290,80),(290,170),(110,170)],fill='#f6e3bd',w=2.2)
for i in range(7):x=176+i*8;F.line(x,72,x,178,stroke='#b06a2a',w=2.2)
F.circle(200,125,36,fill='white',w=2)
for a in range(0,360,30):F.line(*pol(200,125,36,a),*pol(200,125,30,a),w=1.4)
th=32;F.polygon([pol(200,125,28,90-th),pol(200,125,5,-th),pol(200,125,5,180-th)],fill='red',stroke='red',w=1);F.polygon([pol(200,125,28,270-th),pol(200,125,5,-th),pol(200,125,5,180-th)],fill='white',w=1.2)
F.line(200,125,200,92,dash=True,w=1.4);F.text(188,102,'0',size=13)
F.path('M176 178 L176 210 L60 210',stroke='#b06a2a',w=2.4);F.path('M224 178 L224 210 L340 210',stroke='#b06a2a',w=2.4);F.text(100,226,'to the circuit');F.text(304,226,'to the circuit');F.label('coil',224,76,290,46);F.label('compass',168,140,54,136);F.label('match box',286,100,322,116)
add('3-09',2,F,'A current detector','A match box from above with a coil of wire round it. A compass lies in the box below the coil. Its needle has turned away from the zero direction, which runs along the wires.')
F=Figure();A=F.axes((0,20),(0,50),5,10,h=200,xlabel='Current (mA)',ylabel='Angle (°)');k=tan(radians(40))/20;A.plot(lambda x:degrees(atan(x*k)),0,20)
for m,q in((0,0),(5,12),(10,23),(15,32),(20,40)):A.point(m,q,'')
i28=tan(radians(28))/k;A.line((0,28),(i28,28));A.line((i28,28),(i28,0));A.text(3.8,31.5,'28°');A.text(16,6,'about 12.5 mA')
add('3-09',3,F,'Calibration curve of the detector','Angle against current. The curve passes through 0 and 0, 5 mA and 12°, 10 mA and 23°, 15 mA and 32°, 20 mA and 40°, and gets flatter. An angle of 28° belongs to about 12.5 mA.')
# 3-10
F=Figure();rows=[['','A','B','C'],['1','I (A)','V (V)','R (Ω)']]+[[str(i+2),f'{I_[i]:.2f}',f'{V_[i]:.1f}',f'{R_[i]:.1f}'] for i in range(5)]+[['7','','mean','12.1']]
F.table(rows,widths=[.4,1,1,1],w=300,y=44,fills={(2,3):'lred',(7,3):'lgreen'},firstcol=True);F.text(200,14,'cell C2 holds  =B2/A2',bold=True,color='red');F.text(200,32,'cell C7 holds  =AVERAGE(C2:C6)',bold=True,color='green')
add('3-10',1,F,'The measurements in a spreadsheet','Columns A, B and C hold current, p.d. and resistance in rows 2 to 6: 0.10 and 1.2 give 12.0; 0.20 and 2.5 give 12.5; 0.31 and 3.6 give 11.6; 0.40 and 4.9 give 12.3; 0.50 and 6.0 give 12.0. The mean in C7 is 12.1.')
F=Figure();A=F.axes((0,.6),(0,8),.1,2,h=210,xlabel='I (A)',ylabel='V (V)');A.plot(lambda x:12*x,0,.6)
for i,v in zip(I_,V_):A.point(i,v,'')
A.point(.13,3.6,'typed wrongly','n');A.text(.43,2.2,'slope = 6.0 ÷ 0.50\n= 12 Ω')
add('3-10',2,F,'Graph of the measurements','p.d. against current. Five points lie close to a straight line through the origin with the slope 12 ohms. One point at 0.13 A and 3.6 V lies far from the line: a typing error.')
# 3-11
F=Figure();F.line(120,30,120,40);F.component('ldr',(120,40),(120,110),'LDR',side=-1) ;F.component('resistor',(120,110),(120,190),'10,000 Ω',side=-1);F.line(120,190,120,200)
F.dot(120,30,4);F.dot(120,200,4);F.text(120,16,'+5 V');F.text(120,216,'0 V');F.dot(120,112,4);F.line(120,112,210,112);F.text(232,112,'output V',anchor='middle',color='red',bold=True) if 0 else F.text(166,98,'output V',color='red',bold=True)
F.table([['','LDR','V'],['light','2,500 Ω','4 V'],['dark','40,000 Ω','1 V']],x=214,y=88,w=180)
add('3-11',1,F,'A light sensor','A light-dependent resistor and a fixed resistor of 10,000 ohms stand in series between plus 5 V and 0 V. The output is taken between them. In light the LDR has 2,500 ohms and the output is 4 V, in the dark 40,000 ohms and 1 V.')
F=Figure();A=F.axes((30,90),(0,10),10,2,h=220,xlabel='Temperature (°C)',ylabel='Vibration (mm/s)')
H=[(40,1.5),(43,2.6),(45,1.4),(47,2.5),(50,2)];Wn=[(66,6.6),(69,7.9),(70,6.3),(72,7.4),(73,6.8)];assert abs(sum(a for a,_ in H)/5-45)<.01 and abs(sum(b for _,b in H)/5-2)<.01 and abs(sum(a for a,_ in Wn)/5-70)<.01 and abs(sum(b for _,b in Wn)/5-7)<.01
for q in H:A.point(*q,'')
for q in Wn:x,y=A.p(*q);F.line(x-5,y-5,x+5,y+5,stroke='red',w=2.6);F.line(x-5,y+5,x+5,y-5,stroke='red',w=2.6)
x,y=A.p(62,6);F.circle(x,y,8,fill='white',w=2);F.text(x,y,'?',bold=True,halo=False);A.text(46,3.8,'healthy (dots)');A.text(74,9,'worn (crosses)');A.text(51,7.2,'new pump')
add('3-11',2,F,'Two groups of pumps','Vibration against temperature. Five dots of healthy pumps lie near 45 °C and 2 mm/s, five crosses of worn pumps near 70 °C and 7 mm/s. A new pump at 62 °C and 6 mm/s lies nearer to the worn group.')
