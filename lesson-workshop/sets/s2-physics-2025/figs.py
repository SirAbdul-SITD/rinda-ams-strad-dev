def mv(i,n,o,k):
    N_,f_,_=old(o);g=N_['figures'][k-1];assert g['n']==k;add(i,n,f_[f'{o}-{k}'],g['title'],g['alt'])
def ray(F,P,Q,t=.55,**k):
    k.setdefault('w',2);F.line(*P,*Q,**k);d=dist(P,Q);u=((Q[0]-P[0])/d,(Q[1]-P[1])/d);M=(P[0]+(Q[0]-P[0])*t,P[1]+(Q[1]-P[1])*t)
    k.pop('dash',None);F.arrow(M[0]-u[0]*4,M[1]-u[1]*4,M[0]+u[0]*5,M[1]+u[1]*5,size=9,**k)
# 1-01
F=Figure()
F.path('M184 236 L182 306 L198 306 L200 246 L202 306 L218 306 L216 236 Z',fill='mblue')
F.path('M180 302 L199 302 L199 320 L168 320 C167 311 174 306 180 302 Z',fill='#8a6a4a');F.path('M220 302 L201 302 L201 320 L232 320 C233 311 226 306 220 302 Z',fill='#8a6a4a')
for s in(0,1):
    with F.at(400 if s else 0,0,1,0,bool(s)):
        F.path('M174 116 C158 120 154 134 150 156 L142 200 L158 204 L172 156 Z',fill='white');F.path('M141 196 L160 200 L157 216 C158 230 146 236 140 230 C132 226 134 212 141 196 Z',fill='#e8b45a')
F.path('M176 114 L224 114 L230 160 L232 262 L168 262 L170 160 Z',fill='white');F.line(200,120,200,262,w=1.4)
for y in(140,170,200,230):F.circle(206,y,2.4,fill='ink')
F.rect(192,98,16,18,fill='#a9774f');F.circle(200,76,25,fill='#a9774f');F.path('M173 78 C168 36 232 36 227 78 C222 60 214 54 200 54 C186 54 178 60 173 78 Z',fill='#333')
F.rect(179,68,19,14,r=5,fill='lblue');F.rect(202,68,19,14,r=5,fill='lblue');F.line(174,73,179,73);F.line(221,73,226,73);F.arc(200,86,8,200,340,w=1.6)
F.labels([('goggles:\nsplashes, wire',181,76),('heat-proof gloves:\nhot vessels',138,214)],'left',x=122)
F.labels([('hair tied back:\nflame, machine',224,58),('cotton coat:\nhot water, sparks',231,180),('closed shoes:\nmasses, glass',226,312)],'right',x=272)
add('1-01',1,F,'Protective wear and the danger it stops','A student from the front. Goggles against splashes and broken wire, tied hair against flames and machines, a cotton coat against hot water and sparks, heat-proof gloves against hot vessels, closed shoes against falling masses and glass.')
F=Figure()
for r in range(3):
    for c in range(3):
        v=(3-r)*(c+1);F.rect(118+c*84,20+r*56,84,56,fill='lgreen' if v<3 else 'lblue' if v<6 else 'mred');F.text(160+c*84,40+r*56,str(v),bold=True,size=18,halo=False);F.text(160+c*84,60+r*56,'go on' if v<3 else 'change' if v<6 else 'stop',size=13,halo=False)
for r,t in enumerate(('3 likely','2 possible','1 unlikely')):F.text(110,48+r*56,t,anchor='end')
for c,t in enumerate(('1 small','2 clinic','3 lasting')):F.text(160+c*84,204,t)
F.text(244,226,'Harm',bold=True);F.text(22,104,'Chance',bold=True,rot=-90)
add('1-01',2,F,'Risk score = chance × harm','A square of nine fields. Chance goes up from 1 to 3, harm to the right from 1 to 3. Scores 1 and 2: go on. Scores 3 and 4: change something. Scores 6 and 9: stop.')
# 1-02
mv('1-02',2,'s2-physics-1-01',1);mv('1-02',3,'s2-physics-1-01',2)
F=Figure();A=F.axes((-2,13),(-2,13),1,1,h=330,x=44,w=320,xlabel='x',ylabel='y',edge='xy')
p=A.p;F.line(*p(0,0),*p(5,12),stroke='red',w=2.4);F.arrow(*p(4.6,11.04),*p(5,12),stroke='red',w=2.4);F.line(*p(5,0),*p(5,12),dash=True,w=1.6);F.dot(*p(5,12));F.text(*p(3.9,12.4),'P (5, 12)',bold=True);F.text(*p(1.3,6.4),'13 km',color='red')
F.arrow(*p(1,2),*p(9,8),stroke='blue',w=2.4);F.line(*p(1,2),*p(9,2),stroke='blue',dash=True,w=1.6);F.line(*p(9,2),*p(9,8),stroke='blue',dash=True,w=1.6);F.dot(*p(1,2));F.dot(*p(9,8))
F.text(*p(2.3,1.35),'A (1, 2)',bold=True);F.text(*p(10.4,8.5),'B (9, 8)',bold=True);F.text(*p(7,1.45),'8',color='blue');F.text(*p(9.6,5),'6',color='blue');F.text(*p(7.1,7.4),'10 km',color='blue')
add('1-02',1,F,'Points and displacements on a map','A grid with x- and y-axis. The point P (5, 12) is 13 km from the origin. A second arrow goes from A (1, 2) to B (9, 8): 8 to the right, 6 up, 10 km long.')
# 1-03
F=Figure();A=F.axes((0,.5),(0,6),.1,1,h=210,xlabel='Time (s)',ylabel='Length of piece (cm)');p=A.p
for i,l in enumerate(sp):
    a,b=p(i*.1,l),p((i+1)*.1,0);F.rect(a[0]+4,a[1],b[0]-a[0]-8,b[1]-a[1],fill='lblue')
    for k in range(6):F.dot(a[0]+(b[0]-a[0])/2,b[1]-(b[1]-a[1])*(k*(l-.5)/5+k*k/25*.5)/l)
F.line(*p(.05,2),*p(.45,6),stroke='red',w=2.4);F.text(*p(.16,5.2),'one step more\nevery 0.1 s',color='red')
add('1-03',1,F,'Pieces of ticker tape side by side','Five pieces of tape, each made in 0.1 s, stand side by side like stairs: 2, 3, 4, 5 and 6 cm long. A straight line joins the middles of their upper ends.')
F=Figure();A=F.axes((0,20),(0,14),2,2,h=230,xlabel='Time (s)',ylabel='Velocity (m/s)');p=A.p
F.polygon([p(0,0),p(6,12),p(6,0)],fill='lblue',stroke='none');F.polygon([p(6,0),p(6,12),p(16,12),p(16,0)],fill='lgreen',stroke='none');F.polygon([p(16,0),p(16,12),p(20,0)],fill='lred',stroke='none')
A.join([(0,0),(6,12),(16,12),(20,0)]);F.line(*p(6,0),*p(6,12),dash=True,w=1.4);F.line(*p(16,0),*p(16,12),dash=True,w=1.4)
F.text(*p(4.1,3),'36 m',halo=False);F.text(*p(11,5),'120 m',halo=False);F.text(*p(17.3,3),'24 m',halo=False);F.text(*p(1.9,8.6),'2 m/s²');F.text(*p(11,13),'constant velocity');F.text(*p(18.9,9),'−3 m/s²')
add('1-03',2,F,'Velocity-time graph of a keke','The velocity rises to 12 m/s in 6 s, stays for 10 s and falls to zero in 4 s. The areas below are 36 m, 120 m and 24 m.')
# 1-04
mv('1-04',2,'s1-physics-1-08',1)
F=Figure();x0,x1,y0,yu,yv=90,300,230,160,50
F.polygon([(x0,y0),(x0,yu),(x1,yu),(x1,y0)],fill='lblue',stroke='none');F.polygon([(x0,yu),(x1,yv),(x1,yu)],fill='lred',stroke='none')
F.arrow(x0,y0,350,y0);F.arrow(x0,y0,x0,20);F.line(x0,yu,x1,yv,stroke='red',w=3);F.line(x0,yu,x1,yu,dash=True,w=1.6);F.line(x1,yv,x1,y0,dash=True,w=1.6);F.line(x0,yv,x1,yv,dash=True,w=1.2)
F.text(78,yu,'u',bold=True);F.text(78,yv,'v',bold=True);F.text(x1,y0+16,'t',bold=True);F.text(x0,y0+16,'0');F.text(195,195,'area ut',halo=False);F.text(252,138,'½at²',halo=False);F.dim((x1,yv),(x1,yu),'v − u = at',off=-14) if 0 else (F.arrow(x1+12,yv,x1+12,yu,both=True,w=1.6),F.text(x1+20,105,'v − u = at',anchor='start'))
F.text(372,y0+16,'time');F.text(x0,8,'velocity')
add('1-04',1,F,'Velocity-time graph for constant acceleration','A straight line rises from u at the time 0 to v at the time t. Below it lie a rectangle with the area ut and a triangle with the area ½at². The rise is v − u = at.')
# 2-01
S.remove(K+'2-01',1);S.remove(K+'2-01',2)
F=Figure()
def bal(x,t):
    F.line(x-26,12,x+26,12,w=3);F.line(x,12,x,20,w=2);F.rect(x-13,20,26,62,r=4,fill='white')
    for i in range(6):F.line(x-13,30+i*8,x-5,30+i*8,w=1.2)
    F.line(x,82,x,92,w=2);F.text(x+22,52,t,anchor='start',bold=True)
bal(70,'8.4 N');bal(220,'5.4 N')
st='M%d 132 C%d 116 %d 114 %d 118 C%d 122 %d 138 %d 148 C%d 158 %d 156 %d 148 C%d 144 %d 138 %d 132 Z'
def stone(x,y):F.path(f'M{x-16} {y} C{x-16} {y-16} {x+4} {y-18} {x+12} {y-10} C{x+22} {y-2} {x+18} {y+14} {x+4} {y+14} C{x-10} {y+15} {x-16} {y+10} {x-16} {y} Z',fill='mgrey')
F.line(70,92,70,116,w=2);stone(70,130);F.text(70,170,'in air')
wl=130
F.polygon([(172,wl),(268,wl),(268,230),(172,230)],fill='lblue',stroke='none');F.line(172,wl,268,wl,stroke='blue',w=1.6)
F.line(220,92,220,166,w=2);stone(220,180);F.arrow(196,214,196,186,stroke='red',w=2.6) if 0 else None;F.arrow(220,226,220,198,stroke='red',w=2.6)
F.path('M172 104 L172 230 L268 230 L268 134 L302 152 M268 126 L306 146 M268 126 L268 104',w=2.6)
F.rect(152,230,136,20,fill='mgrey');F.text(220,266,'in water')
F.polygon([(294,212),(346,212),(346,250),(294,250)],fill='lblue',stroke='none');F.path('M294 186 L294 250 L346 250 L346 186',w=2.6);F.line(294,212,346,212,stroke='blue',w=1.6);F.path('M304 152 C312 160 314 180 314 208',stroke='blue',w=4);F.text(322,266,'3.0 N of water');F.line(40,250,392,250,w=2.6) if 0 else F.line(140,251,372,251,w=2.6)
F.text(70,216,'upthrust\n8.4 − 5.4 = 3.0 N',color='red')
add('2-01',1,F,'The upthrust equals the weight of the water pushed out','A stone weighs 8.4 N in air and 5.4 N in a full vessel of water. The water that runs over is caught in a small vessel and weighs 3.0 N, as much as the upthrust.')
F=Figure();a_,b_=62,42
hull=[(a_*cos(radians(t)),-b_*sin(radians(t))) for t in range(180,361,4)]   # y down, deck at y=0
ph=radians(18)
def rot(P):return (P[0]*cos(ph)-P[1]*sin(ph),P[0]*sin(ph)+P[1]*cos(ph))
R_=[rot(P) for P in hull]
def clipb(P,y):
    o=[]
    for i in range(len(P)):
        A1,B1=P[i],P[(i+1)%len(P)]
        if A1[1]>=y:o.append(A1)
        if (A1[1]>=y)!=(B1[1]>=y):t=(y-A1[1])/(B1[1]-A1[1]);o.append((A1[0]+t*(B1[0]-A1[0]),y))
    return o
def cen(P):
    s=cx=cy=0
    for i in range(len(P)):
        (x1_,y1_),(x2_,y2_)=P[i],P[(i+1)%len(P)];q=x1_*y2_-x2_*y1_;s+=q;cx+=(x1_+x2_)*q;cy+=(y1_+y2_)*q
    return abs(s/2),cx/3/s,cy/3/s
up=cen(clipb(hull,16))[0];lo_,hi_=-30,45
for _ in range(50):
    m_=(lo_+hi_)/2
    if cen(clipb(R_,m_))[0]>up:lo_=m_
    else:hi_=m_
wy=lo_;_,bx,by=cen(clipb(R_,wy))
for x,g,t,e in((100,-2,'sitting: G is low','turns back upright'),(300,-66,'standing: G is high','turns over')):
    y=120;gx,gy=rot((0,g));ly=y+wy
    F.polygon([(x-92,ly),(x+92,ly),(x+92,ly+56),(x-92,ly+56)],fill='lblue',stroke='none')
    F.polygon([(x+P[0],y+P[1]) for P in R_],fill='#c99a62',w=2.4);F.line(x-92,ly,x+92,ly,stroke='blue',w=1.6)
    d=rot((0,-6));h=26 if g>-10 else 84
    u0,u1=rot((0,2)),rot((0,-h));F.line(x+u0[0],y+u0[1],x+u1[0],y+u1[1],w=11,stroke='mgreen');hd=rot((0,-h-10));F.circle(x+hd[0],y+hd[1],10,fill='#a9774f')
    F.dot(x+gx,y+gy);F.text(x+gx+(-14 if g<-10 else -14),y+gy-4,'G',bold=True);F.dot(x+bx,y+by);F.text(x+bx+(14),y+by+4,'B',bold=True)
    F.arrow(x+gx,y+gy,x+gx,ly+50,stroke='red',w=2.6);F.arrow(x+bx,y+by,x+bx,y+by-62,stroke='blue',w=2.6)
    F.text(x,212,t,bold=True);F.text(x,230,e)
    if g>-10:assert bx>gx+4
    else:assert gx>bx+4
F.text(200,252,'red: weight at G, blue: upthrust at B')
add('2-01',2,F,'Two tilted canoes','Both canoes tilt to the right by the same angle. When the person sits, the upthrust acts to the right of the centre of gravity G and turns the canoe back. When the person stands, G is high and lies to the right of the upthrust: the canoe turns over.')
# 2-02
F=Figure();k=7;g0=190
def H(x):   # height in m along the track
    pts=[(40,20),(170,5),(280,12),(360,2)]
    for (a,ha),(b,hb) in zip(pts,pts[1:]):
        if a<=x<=b:return ha+(hb-ha)*(1-cos(pi*(x-a)/(b-a)))/2
P=[(x,g0-k*H(x)) for x in range(40,361,4)]
F.polygon(P+[(360,g0),(40,g0)],fill='lgrey',stroke='none');F.polyline(P,w=3);F.line(20,g0,385,g0,w=2.6)
for x,h in((40,20),(170,5),(280,12)):F.arrow(x,g0-h*k+3,x,g0-1,both=True,w=1.4,stroke='blue');F.text(x+8,g0-h*k/2,f'{h} m',anchor='start',color='blue')
for x in(40,170,280):y=g0-H(x)*k;F.rect(x-15,y-21,30,14,r=3,fill='mred');F.circle(x-8,y-5,4,fill='grey');F.circle(x+8,y-5,4,fill='grey')
F.line(56,g0-140,384,g0-140,dash=True,w=1.4,stroke='green');F.text(250,g0-152,'height of the start: 20,000 J',color='green')
F.text(40,g0+18,'v = 0');F.text(170,g0+18,'17.3 m/s');F.text(280,g0+18,'12.6 m/s')
add('2-02',1,F,'A wagon on a track without friction','A track starts at a height of 20 m, dips to 5 m and rises to a hill of 12 m. The wagon has the speeds 0, 17.3 m/s and 12.6 m/s at these places. A broken line marks the height of the start.')
# 2-04
F=Figure();F.table([['Thermometer','Property','Range (about)','Use'],['alcohol\nin glass','volume of\na liquid','−110 to 75 °C','room, cold\nstore'],['mercury\nin glass','volume of\na liquid','−39 to 350 °C','old laboratory\nsets'],['gas, constant\nvolume','pressure\nof a gas','−260 to 1,500 °C','checking other\nthermometers'],['platinum\nresistance','resistance\nof a wire','−200 to 1,000 °C','exact\nmeasurement'],['thermocouple','voltage of two\nmetals joined','−200 to 1,600 °C','furnace,\nengine'],['thermistor','resistance\nof an oxide','−50 to 150 °C','fever,\nrefrigerator']],widths=[1,1.05,1.15,1],size=13) if 0 else None
rows=[['Kind','What changes','Range (°C), about','Use'],['alcohol','volume','−110 to 75','room'],['mercury','volume','−39 to 350','old laboratory'],['gas','pressure','−260 to 1,500','checking others'],['platinum','resistance','−200 to 1,000','exact work'],['thermocouple','voltage','−200 to 1,600','furnace'],['thermistor','resistance','−50 to 150','fever, cold box']]
F.table(rows,widths=[1.15,1,1.2,1.15])
add('2-04',1,F,'Six thermometers','A table with alcohol, mercury, gas, platinum, thermocouple and thermistor thermometer: what changes with the temperature, the range and the use.')
F=Figure();A=F.axes((-300,100),(0,140),100,20,h=230,xlabel='Temperature (°C)',ylabel='Pressure (kPa)',edge='y');p=A.p
A.plot(lambda x:90+.33*x,-200,100,stroke='red') if 0 else F.line(*p(-100,57),*p(100,123),stroke='red',w=2.6);F.line(*p(-272.7,0),*p(-100,57),stroke='red',w=2.2,dash=True)
for a,b in((0,90),(100,123)):F.dot(*p(a,b))
F.text(*p(-34,98),'90 kPa');F.text(*p(62,130),'123 kPa');F.dot(*p(-272.7,0));F.text(*p(-216,64),'line drawn back');F.label('absolute zero: −273 °C',*p(-272.7,0),*p(-200,104)) if 0 else (F.text(*p(-205,36),'−273 °C'),F.line(*p(-232,31),*p(-270,3),w=1.2))
add('2-04',2,F,'Pressure of a gas and temperature','A straight line passes through 90 kPa at 0 °C and 123 kPa at 100 °C. Drawn back as a broken line it reaches the pressure zero at about −273 °C.')
# 2-07, 2-08
mv('2-07',1,'s2-physics-2-04',1);mv('2-07',2,'s2-physics-2-03',2);mv('2-08',1,'s2-physics-2-05',2);mv('2-08',2,'s2-physics-2-06',1)
# 2-11
F=Figure();th=40;r_=r40;l1,l2=40,24;s1=l1/sin(radians(th));assert abs(s1-l2/sin(radians(r_)))<.01
F.rect(20,10,360,104,fill='lblue',stroke='none',sw=0);F.rect(20,114,360,104,fill='mblue',stroke='none',sw=0);F.line(20,114,380,114,w=2)
def ln(P,Q,**k):
    (x1,y1),(x2,y2)=P,Q
    if x1>x2:x1,y1,x2,y2=x2,y2,x1,y1
    if x2<=20 or x1>=380:return
    if x1<20:y1+=(y2-y1)*(20-x1)/(x2-x1);x1=20
    if x2>380:y2=y1+(y2-y1)*(380-x1)/(x2-x1);x2=380
    F.line(x1,y1,x2,y2,**k)
for j in range(-5,12):
    x=0+j*s1;ln((x,114),(x+104/tan(radians(th)),10),w=1.8,stroke='blue');ln((x,114),(x-104/tan(radians(r_)),218),w=1.8)
P=(200,114);a=pol(*P,96,90+th);b=pol(*P,98,270+r_)
F.line(200,20,200,208,dash=True,w=1.3);F.arrow(*a,*P,stroke='red',w=2.8);F.arrow(*P,*b,stroke='red',w=2.8);F.angle((200,20),P,a,'',r=30);F.angle(b,P,(200,208),'',r=40);F.text(184,64,'40°');F.text(216,190,'23°')
F.text(108,26,'deep: 20 cm/s, λ = 2.5 cm');F.text(116,202,'shallow: 12 cm/s, λ = 1.5 cm')
add('2-11',1,F,'Refraction of water waves','Straight waves cross a border at a slant from deep to shallow water. There they lie closer together, 1.5 cm in place of 2.5 cm, and the ray is turned towards the normal, from 40 degrees to about 23 degrees.')
F=Figure()
for y0,g,t in((60,70,'wide gap'),(210,18,'gap about\nas wide as λ')):
    for i in range(1,5):F.line(150-i*18,y0-48,150-i*18,y0+48,stroke='blue',w=1.8)
    F.rect(147,y0-60,8,60-g/2,fill='grey');F.rect(147,y0+g/2,8,60-g/2,fill='grey');F.arrow(46,y0,72,y0,stroke='red',w=2.4)
    for i in range(1,7):
        R=i*18
        if g>40:
            F.line(155+R,y0-g/2,155+R,y0+g/2,stroke='blue',w=1.8);F.arc(155,y0-g/2,R,0,20,stroke='blue',w=1.8);F.arc(155,y0+g/2,R,-20,0,stroke='blue',w=1.8)
        elif R<72:F.arc(155,y0,R,-80,80,stroke='blue',w=1.8)
    F.text(330,y0,t)
add('2-11',2,F,'Diffraction at two gaps','Straight waves come from the left. Behind a wide gap they run nearly straight on. Behind a gap about as wide as the wavelength they spread as half circles.')
F=Figure();L=20;s1_,s2_=(150,214),(250,214);yt=74
# points: calm where path difference = (n+1/2) L
for s in(s1_,s2_):
    for i in range(1,9):
        R=i*L;top=degrees(asin(min(1,(214-yt)/R)));F.arc(*s,R,0,180,stroke='blue',w=1.3) if R<=140 else None
def hyp(d):  # upper branch of points with r1-r2=d
    a=d/2;c=50;bb=sqrt(c*c-a*a);o=[]
    for i in range(0,60):
        y=i*3.4;o.append((200+a*sqrt(1+(y/bb)**2),214-y))
    return [q for q in o if q[1]>=yt and 12<=q[0]<=388]
for d in(0,L,-L,2*L,-2*L):F.polyline(hyp(d),stroke='red',w=2.4)
for d in(L/2,-L/2,1.5*L,-1.5*L):F.polyline(hyp(d),w=1.8,dash=True)
for s in(s1_,s2_):F.circle(*s,6,fill='#e8b45a')
F.text(200,232,'two pencils on one stick');F.line(16,254,46,254,stroke='red',w=2.4);F.text(52,254,'strong: 0, λ, 2λ',anchor='start');F.line(196,254,226,254,w=1.8,dash=True);F.text(232,254,'calm: ½λ, 1½λ',anchor='start')
add('2-11',3,F,'Interference of two round waves','Circles spread from two points. Full lines show where the water moves strongly, broken lines between them show where it stays calm.')
# 3-01, 3-02
mv('3-01',1,'s2-physics-2-09',1);mv('3-01',2,'s2-physics-2-10',1);mv('3-01',3,'s2-physics-2-10',2);mv('3-02',3,'s2-physics-3-02',1)
# 3-07
mv('3-07',2,'s2-physics-3-09',1);mv('3-07',3,'s2-physics-3-09',2)
# 3-09
F=Figure();X=lambda x:30+x*1;y0=110
F.line(20,y0,352,y0,w=1.6);F.arrow(346,y0,388,y0,w=2)
E_=[(30+x,y0-58*sin(2*pi*x/150)) for x in range(0,301,5)];F.polyline(E_,stroke='red',w=2.6)
M_=[(30+x+.55*30*sin(2*pi*x/150),y0+.55*40*sin(2*pi*x/150)) for x in range(0,301,5)];F.polyline(M_,stroke='blue',w=2.6)
for x in range(0,301,15):
    s_=sin(2*pi*x/150)
    if abs(s_)>.2:F.line(30+x,y0,30+x,y0-58*s_,stroke='red',w=1.1);F.line(30+x,y0,30+x+16.5*s_,y0+22*s_,stroke='blue',w=1.1)
F.text(68,38,'electric field',color='red');F.text(296,70,'magnetic field',color='blue');F.text(362,92,'direction\nof travel');F.arrow(217.5,186,367.5-150+150,186,both=True,w=1.4) if 0 else (F.line(67.5,46,67.5,20,w=1) if 0 else None)
F.arrow(67.5+30-30,196,217.5,196,both=True,w=1.5);F.line(67.5,112,67.5,200,dash=True,w=1);F.line(217.5,112,217.5,200,dash=True,w=1);F.text(142,184,'one wavelength λ')
add('3-09',1,F,'An electromagnetic wave','A red wave goes up and down, the electric field. A blue wave goes slantwise to the front and to the back, the magnetic field. Both have their peaks at the same places and move to the right.')
F=Figure();names=[('radio','mgrey'),('micro-\nwaves','lgrey'),('infra-\nred','mred'),('visible','#fff2a8'),('ultra-\nviolet','#d9c8ec'),('X-rays','lblue'),('gamma\nrays','mblue')]
for i,(n_,c_) in enumerate(names):F.rect(11+i*54,52,54,46,fill=c_);F.text(38+i*54,75,n_,halo=False,size=13)
for i,t_ in enumerate(('1','10⁻³','7 × 10⁻⁷','4 × 10⁻⁷','10⁻⁸','10⁻¹¹')):F.line(65+i*54,98,65+i*54,106,w=1.6);F.text(65+i*54,(118 if i%2==0 else 136),t_,size=13);(F.line(65+i*54,106,65+i*54,126,w=1) if i%2 else None)
F.text(200,158,'borders: wavelength in metres, rounded; widths not to scale',size=13)
F.arrow(20,34,380,34,stroke='red',w=2.6);F.text(200,18,'frequency and photon energy grow',color='red')
xs=[];ph_=0;x=14.
while x<386:
    xs.append((x,186+12*sin(ph_)));lam=70*(6/70)**((x-14)/372);ph_+=2*pi/lam;x+=1
F.polyline(xs,stroke='blue',w=1.8);F.text(200,216,'the wavelength becomes shorter',color='blue')
add('3-09',2,F,'The electromagnetic spectrum','Seven fields in a row: radio, microwaves, infrared, visible, ultraviolet, X-rays, gamma rays, with the wavelengths at the borders from 1 metre to 10 to the power of minus 11 metres. Frequency grows to the right.')
# 3-10
F=Figure()
F.rect(10,8,380,150,fill='none',stroke='none',sw=0) if 0 else None
for i in range(4):
    x=44+i*98;y=70
    F.circle(x,y,15,fill='mred');F.text(x,y,'U',halo=False,bold=True,size=13)
    if i<3:F.arrow(x+17,y,x+80,y,stroke='blue',w=2.2)
    F.arrow(x+12,y-12,x+27,y-32,stroke='blue',w=2);F.rect(x+27,y-62,9,36,fill='#444')
    F.arrow(x+12,y+12,x+27,y+34,stroke='blue',w=2,dash=False);F.text(x+22,y+46,'lost',size=13)
F.arrow(2,70,26,70,stroke='blue',w=2.2);F.arrow(355,70,392,70,stroke='blue',w=2.2) if 0 else F.arrow(355,70,382,70,stroke='blue',w=2.2)
F.text(200,142,'U: uranium-235 nucleus   dark: control rod');F.text(200,162,'blue arrows: neutrons. Of three, one splits the next nucleus.')
add('3-10',1,F,'A controlled chain reaction','Four uranium nuclei in a row. At each fission three neutrons fly out: one is caught by a control rod, one is lost, one splits the next nucleus. The number of fissions stays the same.')
F=Figure()
F.path('M14 208 L14 74 C14 14 150 14 150 74 L150 208 Z',fill='mgrey',w=2.4);F.path('M28 196 L28 80 C28 36 136 36 136 80 L136 196 Z',fill='white',w=1.6)
F.rect(38,92,46,96,r=8,fill='lblue',sw=2.6)
for x in(45,57,69):F.rect(x,128,7,48,fill='red',sw=1)
for x in(53,65):F.rect(x-.5,70,4,86,fill='#333',sw=.6)
F.line(84,112,104,112,stroke='red',w=4);F.rect(100,88,28,92,r=6,fill='lblue',sw=2);F.path('M84 112 L112 112 L112 164 L84 164',stroke='red',w=3.4)
F.path('M114 88 L114 62 L206 62',w=3);F.arrow(160,62,186,62,w=3,size=11);F.text(182,46,'steam')
F.polygon([(206,48),(250,30),(250,98),(206,80)],fill='mblue');F.line(250,64,270,64,w=4);F.circle(292,64,22,fill='#ffd95e');F.text(292,64,'G',halo=False,bold=True)
F.path('M314 60 L346 60 M314 68 L346 68',w=2);F.text(350,64,'to the\ngrid',anchor='start')
F.path('M236 93 L236 118',w=3);F.rect(196,118,80,40,r=5,fill='white');F.path('M290 128 L210 128 L210 148 L290 148',stroke='blue',w=3);F.text(296,138,'cooling\nwater',anchor='start')
F.path('M214 158 L214 176 L128 176',w=3);F.arrow(190,176,170,176,w=3,size=11);F.text(182,192,'water');F.line(6,209,394,209,w=2.6)
F.text(228,64,'turbine',halo=False,size=13) if 0 else F.label('turbine',228,40,228,14);F.text(292,28,'generator')
F.label('control rods',67,72,66,8) if 0 else None
F.labels([],'left') if 0 else None
F.text(8,232,'1',bold=True,anchor='start') if 0 else None
def num(x,y,n):F.circle(x,y,9,fill='white',w=1.4);F.text(x,y,n,halo=False,bold=True,size=13)
num(60,60,'1');num(61,184,'2') if 0 else None
F.line(60,69,60,72,w=1);num(20,140,'4') if 0 else None
F.line(48,150,30,150,w=1.2) if 0 else None
num(44,118,'3') if 0 else None
F.text(200,230,'grey shell: concrete shield, inside it the reactor vessel');F.text(200,250,'1 control rods   red: fuel rods   light blue: water');F.text(200,270,'(moderator and coolant), which heats a second circuit')
add('3-10',2,F,'A nuclear power station, simplified','Inside a concrete shield stands a vessel with fuel rods, control rods and water. Hot water heats a second circuit whose steam drives a turbine and a generator. A condenser with cooling water turns the steam back to water.')
# 3-11
F=Figure()
F.rect(10,30,176,170,r=14,fill='lgreen',stroke='green',sw=2.4,dash=True);F.text(98,16,'intranet of one school',bold=True,color='green')
def pc(x,y,t):F.rect(x-20,y-15,40,26,r=3,fill='white');F.line(x-12,y+17,x+12,y+17,w=3);F.line(x,y+11,x,y+17,w=2);F.text(x,y+30,t,size=13)
F.rect(80,88,36,44,fill='mgrey');F.line(86,98,110,98,w=1.4);F.line(86,106,110,106,w=1.4);F.text(98,146,'server',size=13)
for x,y,t,q in((44,62,'class',(80,98)),(152,62,'library',(116,98)),(44,152,'laboratory',(80,124)),(152,152,'office',(116,124))):
    F.line(x+(22 if x<98 else -22),y+(6 if y<100 else -6),*q,w=1.8);pc(x,y,t)
F.path('M264 160 C240 160 238 126 262 124 C262 92 306 84 318 108 C346 96 366 118 354 136 C376 146 366 172 346 170 L268 170 C262 170 258 166 264 160 Z',fill='lblue',w=2.4);F.text(308,138,'internet',halo=False,bold=True)
F.line(116,110,206,110,w=1.8);F.line(230,122,246,130,w=1.8);F.rect(206,94,24,32,fill='red');F.text(214,154,'guard:\nlogin and\nfirewall',size=13)
for x,y,t in((330,50,'other schools'),(270,206,'libraries'),(356,206,'home')):pc(x,y,t)
F.line(328,82,324,104,w=1.8) if 0 else F.line(330,86,326,104,w=1.8);F.line(272,190,282,170,w=1.8);F.line(352,190,342,170,w=1.8)
add('3-11',1,F,'Intranet and internet','Inside a frame the computers of one school, class, library, laboratory and office, are joined to a server. One line leads through a guard with password and firewall to the internet, a cloud that joins other schools, libraries and homes.')
F=Figure();A=F.axes((0,2),(0,12),.5,2,h=230,xlabel='Time (s)',ylabel='Velocity (m/s)');p=A.p
F.line(*p(0,0),*p(1.2,12),dash=True,w=2,stroke='grey');F.line(*p(0,5),*p(2,5),dash=True,w=1.6,stroke='red')
F.polyline([p(i*.1,v) for i,v in enumerate(V)],stroke='blue',w=2)
for i,v in enumerate(V):F.dot(*p(i*.1,v))
F.text(*p(.46,9.4),'without air:\nv = gt');F.text(*p(1.56,6),'terminal velocity 5 m/s',color='red');F.text(*p(1.42,3.2),'simulation with air',color='blue')
add('3-11',2,F,'A simulated fall with air resistance','Points at every tenth of a second rise steeply at first and then flatly towards 5 m/s. A broken straight line shows the fall without air, which goes far above.')
