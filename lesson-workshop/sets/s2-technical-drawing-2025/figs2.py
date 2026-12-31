def balloon(F,n,px,py,x,y):F.line(px,py,x,y,w=1);F.dot(px,py,2.2);F.circle(x,y,10.5,fill='white',w=1.6);F.text(x,y+.5,str(n),bold=True,halo=False,size=13.4)
# ---- 1-10 six signs
F=Figure()
cells=[(4,6),(204,6),(4,112),(204,112),(4,218),(204,218)]
for i,((x,y),t) in enumerate(zip(cells,['outside thread','spring','spur gear','rolling bearing','knurl','broken length'])):
    F.rect(x,y,192,98,sw=1.2,stroke='grey');step(F,i+1,x+14,y+14);F.text(x+108,y+86,t,size=13.4,bold=True)
# 1 thread: shaft 24 dia, thread to right
x,y=34,48;F.rect(x-6,y-18,140,36,sw=2.6,fill='lblue');F.line(x+60,y-18,x+60,y+18,w=2.6)
for q in(-13,13):F.line(x+60,y+q,x+134,y+q,w=1.1)
F.line(x-14,y,x+144,y,**ST['l'])
# 2 spring
x,y=232,48;p=15;r=20
F.line(x-12,y,x+146,y,**ST['l'])
def coil(x0):
    F.line(x0,y+r,x0+p/2,y-r,w=3.4);F.line(x0+p/2,y-r,x0+p,y+r,w=1.6)
for j in(0,1,2):coil(x+4+j*p)
for j in(0,1,2):coil(x+88+j*p)
F.line(x+4,y+r,x+4,y-r,w=3.4);F.line(x+133,y+r,x+133,y-r,w=3.4)
for q in(-r,r):F.line(x+51,y+q,x+88,y+q,**ST['l'])
# 3 gear front + side section
x,y=70,154;F.circle(x,y,34,w=2.6,fill='lblue');F.circle(x,y,30,**ST['l']);F.circle(x,y,8,w=2.6,fill='white');F.line(x-40,y,x+40,y,**ST['l']);F.line(x,y-38,x,y+38,**ST['l'])
x=150;F.rect(x-8,y-34,16,68,sw=2.6,fill='white')
for a_,b_ in((-26,-8),(8,26)):F.hatch([(x-8,y+a_),(x+8,y+a_),(x+8,y+b_),(x-8,y+b_)],gap=5)
for q in(-26,26,-8,8):F.line(x-8,y+q,x+8,y+q,w=1.8)
for q in(-30,30,0):F.line(x-14,y+q,x+14,y+q,**ST['l'])
# 4 bearing on shaft
x,y=300,154;F.rect(x-62,y-12,124,24,sw=2.6,fill='lblue')
for q in(-1,1):
    X=[(x-11,y+q*12),(x+11,y+q*12),(x+11,y+q*34),(x-11,y+q*34)];F.polygon(X,w=2.6,fill='white');F.line(*X[0],*X[2],w=1.3);F.line(*X[1],*X[3],w=1.3)
F.line(x-72,y,x+72,y,**ST['l'])
# 5 knurl
x,y=100,260;F.rect(x-64,y-17,128,34,sw=2.6,fill='white');Kn=[(x-20,y-17),(x+30,y-17),(x+30,y+17),(x-20,y+17)];F.hatch(Kn,gap=6,deg=30);F.hatch(Kn,gap=6,deg=-30);F.line(x-74,y,x+74,y,**ST['l'])
# 6 broken length
x,y=300,250;zz=lambda c:[(c,y-15),(c-3,y-5),(c+3,y+5),(c,y+15)]
F.polygon([(x-70,y-15)]+zz(x-8)+[(x-70,y+15)],w=0.1,stroke='none',fill='lblue');F.polygon([(x+70,y-15)]+zz(x+8)+[(x+70,y+15)],w=.1,stroke='none',fill='lblue')
F.polyline([(x-8,y-15),(x-70,y-15),(x-70,y+15),(x-8,y+15)],w=2.6);F.polyline([(x+8,y-15),(x+70,y-15),(x+70,y+15),(x+8,y+15)],w=2.6);F.polyline(zz(x-8),w=1.2);F.polyline(zz(x+8),w=1.2);F.line(x-78,y,x+78,y,**ST['l']);F.dim((x-70,y+15),(x+70,y+15),'900',12)
fig('1-10',F,'Six conventional signs','Six boxes: 1 outside thread with thick and thin lines, 2 spring with only its end turns, 3 spur gear with a chain line for the pitch circle, beside it cut open, 4 rolling bearing with crosses on a shaft, 5 knurl as crossed thin lines, 6 a rod shortened with break lines and its full length of 900.')
m_=3;z1,z2=24,40;eq(m_*(z1+z2)/2,96)
F=Figure();b=D(F,112,150,1.35);O1=(0,0);O2=(96,0)
b.circ(O1,39,'o','lblue');b.circ(O2,63,'o','none');b.circ(O1,36,'l');b.circ(O2,60,'l');b.circ(O1,39,'o');b.circ(O1,10,'o','white');b.circ(O2,15);b.line((-46,0),(166,0),'l');b.line((0,-46),(0,46),'l');b.line((96,-69),(96,69),'l');F.dot(*b.p((36,0)),3.6)
b.line((0,-10),(0,-78),'t');b.line((96,-15),(96,-78),'t');F.dim(b.p((0,-76)),b.p((96,-76)),'96',4)
F.label('pitch circles\ntouch here',*b.p((36,0)),*b.p((34,76)));F.text(*b.p((-22,-52)),'z = 24',size=13.4,bold=True);F.text(*b.p((130,-72)),'z = 40',size=13.4,bold=True)
F.label('tip circle Ø78',*b.p(pt(O1,39,140)),*b.p((-34,48)));F.label('tip circle Ø126',*b.p(pt(O2,63,60)),*b.p((140,72)))
fig('1-10',F,'Two gears in mesh','Two gears with the shafts 96 mm apart. The pitch circles of 72 and 120 mm are chain lines and touch in one point. The tip circles of 78 and 126 mm are thick and cross a little.',2)
# ---- 1-11 fits
F=Figure();sc=1.6;y0=112;Yy=lambda u:y0-u*sc
F.line(56,y0,392,y0,w=2);F.text(30,y0,'50.000',size=13)
def bar(x,lo,hi,t,f,h=None):
    F.rect(x-22,Yy(hi),44,(hi-lo)*sc,sw=1.8,fill=f)
    if h:F.hatch([(x-22,Yy(hi)),(x+22,Yy(hi)),(x+22,Yy(lo)),(x-22,Yy(lo))],gap=7,deg=h)
for x,lo,hi,n,w in((178,-50,-25,'f7','clearance'),(260,2,18,'k6','transition'),(342,26,42,'p6','interference')):
    bar(x,lo,hi,'','lred',45);F.text(x,Yy(hi)-9,f'{50+hi/1000:.3f}',size=13);F.text(x,Yy(lo)+(9 if lo!=2 else 12),f'{50+lo/1000:.3f}',size=13);F.text(x,226,f'shaft {n}\n{w}',size=13.4,bold=True)
bar(96,0,25,'','lblue');F.text(96,Yy(25)-9,'50.025',size=13);F.text(96,220,'hole H7',size=13.4,bold=True);F.line(118,Yy(25),386,Yy(25),w=1.1,stroke='blue',dash='5 4')
F.text(96,Yy(12.5),'hole',halo=False,size=13);F.text(200,20,'sizes in mm, differences much enlarged',size=13)
fig('1-11',F,'Three shafts for one hole','Bars for the limits: hole H7 from 50.000 to 50.025 mm; shaft f7 from 49.950 to 49.975 lies below the hole, k6 from 50.002 to 50.018 overlaps it, p6 from 50.026 to 50.042 lies above it.')
F=Figure();b=D(F,200,120,1.5)
for s_ in(1,-1):
    H=[(-26,s_*32),(26,s_*32),(26,s_*56),(-26,s_*56)];B_=[(-26,s_*25),(26,s_*25),(26,s_*32),(-26,s_*32)];b.poly(H,fill='white');hat(b,H,9,45);b.poly(B_,fill='lred');hat(b,B_,5,-45)
b.poly([(-62,-24.6),(62,-24.6),(62,24.6),(-62,24.6)],fill='lblue');b.line((-70,0),(70,0),'l')
F.label('housing',*b.p((20,45)),*b.p((58,52)));F.label('bush, bronze',*b.p((22,28.5)),*b.p((72,36)))
F.dim(b.p((-26,25)),b.p((-26,-25)),'',0) if 0 else None
b.dim((-62,24.6),(-62,-24.6),'Ø50 H7/f7',44) if 0 else None
F.line(*b.p((-26,32)),*b.p((-80,32)),w=1);F.line(*b.p((-26,-32)),*b.p((-80,-32)),w=1);F.arrow(*b.p((-76,-32)),*b.p((-76,32)),both=True,w=1,size=8);F.text(*b.p((-101,0)),'Ø64\nH7/p6',size=13.4)
F.arrow(*b.p((48,-24.6)),*b.p((48,24.6)),both=True,w=1,size=8);F.text(*b.p((94,0)),'Ø50\nH7/f7',size=13.4);F.line(*b.p((48,10)),*b.p((78,2)),w=1);F.text(*b.p((-44,12)),'shaft',size=13,halo=False)
fig('1-11',F,'Where the fits stand on the drawing','A shaft of 50 mm turns in a bronze bush that is pressed into a housing. The fit between bush and housing is Ø64 H7/p6, the fit between shaft and bush Ø50 H7/f7. Housing and bush are hatched in opposite directions, the shaft is not hatched.',2)
# ---- 2-02 threads
F=Figure();b=D(F,40,64,2.6);d=16;d1=.85*d;eq(d1,13.6)
b.poly([(0,-8),(56,-8),(56,8),(0,8)],fill='lblue');b.line((18,-8),(18,8))
for q in(-1,1):b.line((18,q*d1/2),(56,q*d1/2),'n')
b.line((-5,0),(62,0),'l');C=(92,0);b.circ(C,8,'o','lblue');b.arc(C,d1/2,-10,260,'n');b.cross(C,8)
F.label('major diameter: thick',*b.p((42,8)),190,18) ;F.label('minor diameter: thin',*b.p((36,-d1/2)),130,112);F.label('end of thread',*b.p((18,-3)),60,130) if 0 else None;F.text(*b.p((92,-14)),'end view',size=13)
F.text(4,16,'outside thread M16',anchor='start',bold=True,size=13.4)
b=D(F,40,222,2.6);R=[(0,-20),(56,-20),(56,20),(0,20)]
F.text(4,150,'inside thread M16',anchor='start',bold=True,size=13.4)
for s_ in(1,-1):
    H=[(0,s_*d1/2),(56,s_*d1/2),(56,s_*20),(0,s_*20)];b.poly(H,'n','white');hat(b,H,8,45)
b.poly(R);b.line((0,d1/2),(56,d1/2));b.line((0,-d1/2),(56,-d1/2))
for q in(-1,1):b.line((0,q*8),(56,q*8),'n')
b.line((-5,0),(62,0),'l')
C=(92,0);b.poly([(72,-20),(112,-20),(112,20),(72,20)],fill='white');b.circ(C,d1/2);b.arc(C,8,-10,260,'n');b.cross(C,8)
F.label('thin line',*b.p((50,8)),*b.p((64,27)));F.text(*b.p((92,-27)),'end view',size=13)
fig('2-02',F,'The sign for threads','Above an outside thread: outer line thick, inner line thin, in the end view three quarters of a thin circle inside the thick one. Below an inside thread in section: the drilled hole thick, the major diameter thin outside it; the hatching runs up to the thick line.')
eq(1.5*d,24);eq(24/cos(radians(30)),27.71,.01);eq(12+15+2.4+12.8+8,50.2,1e-9)
F=Figure();b=D(F,200,208,2.5);T1,T2=12,15;hd,nt,ws=11.2,12.8,2.4;hw=17.6/2;cw=27.71/2;tot=T1+T2
# vertical axis, head below, nut above; plates z 0..27
for s_ in(1,-1):
    A_=[(s_*hw,0),(s_*46,0),(s_*46,T1),(s_*hw,T1)];B_=[(s_*hw,T1),(s_*46,T1),(s_*46,tot),(s_*hw,tot)];b.poly(A_,fill='lblue');hat(b,A_,9,45);b.poly(B_,fill='white');hat(b,B_,9,-45)
for z in(0,T1,tot):b.line((-hw,z),(hw,z),'n')
top=tot+ws+nt+8;eq(top,50.2,1e-9)
b.poly([(-8,0),(8,0),(8,top-1.2),(6.8,top),(-6.8,top),(-8,top-1.2)],fill='white')
b.poly([(-cw,-hd),(cw,-hd),(cw,0),(-cw,0)],fill='white')
b.poly([(-16,tot),(16,tot),(16,tot+ws),(-16,tot+ws)],fill='white');b.poly([(-cw,tot+ws),(cw,tot+ws),(cw,tot+ws+nt),(-cw,tot+ws+nt)],fill='white')
for q in(-cw/2,cw/2):b.line((q,-hd),(q,0),'n');b.line((q,tot+ws),(q,tot+ws+nt),'n')
z0=22;b.line((-8,z0),(8,z0))
for q in(-d1/2,d1/2):b.line((q,z0),(q,tot),'n');b.line((q,tot+ws+nt),(q,top-.4),'n')
b.line((0,-hd-5),(0,top+5),'l')
b.dim((-46,T1),(-46,0),'12',12);b.dim((-46,tot),(-46,T1),'15',12);b.dim((-cw,-hd),(-cw,0),'11.2',-22) if 0 else None
F.label('nut 12.8',*b.p((cw,36)),*b.p((38,42)));F.label('washer 2.4',*b.p((16,28.2)),*b.p((44,33)));F.label('head 11.2',*b.p((cw,-6)),*b.p((38,-9)));F.label('gap',*b.p((-8.4,6)),*b.p((-30,-8)));F.label('M16',*b.p((-3,top-3)),*b.p((-24,49)))
b.dim((8,0),(8,top),'50.2',150) if 0 else None
fig('2-02',F,'Bolted joint in section','A bolt of 16 mm holds two plates of 12 and 15 mm. The plates are hatched in opposite directions; bolt, nut and washer are not hatched. The hole is a little wider than the bolt, and the bolt stands out above the nut.',2)
# ---- 2-03 key, rivets
F=Figure();b=D(F,96,112,2.5);O=(0,0);R1,R2=16,30;kw,kt=8,16/3;yk=16-kt/2
ks=[(-4,yk),(4,yk),(4,yk+kt),(-4,yk+kt)]
hub=[pt(O,R2,a) for a in range(0,361,6)];x4=degrees(asin(4/16))
b.circ(O,R2,'o','white');b.F.hatch([b.p(pt(O,R2,a)) for a in range(0,360,4)],gap=8,deg=45);b.circ(O,R1,'o','lblue');b.F.hatch([b.p(pt(O,R1,a)) for a in range(0,360,6)],gap=8,deg=-45);b.poly(ks,'o','lred');b.cross(O,R2,5)
F.label('key 8 × 5.3',*b.p((-2,17)),*b.p((-10,40)));b.dim((-16,0),(16,0),'Ø32',88) ;F.text(*b.p((0,-38)),'',size=13) if 0 else None
b=D(F,292,112,2.4);L=22
for s_ in(1,-1):
    lo=16 if s_<0 else yk+kt;H=[(-L,s_*lo),(L,s_*lo),(L,s_*R2),(-L,s_*R2)];b.poly(H,fill='white');hat(b,H,8,45)
b.poly([(-36,-16),(36,-16),(36,16),(-36,16)],fill='lblue');b.poly([(-19,yk),(19,yk),(19,yk+kt),(-19,yk+kt)],fill='lred');b.line((-42,0),(42,0),'l');F.text(*b.p((0,-7)),'shaft, not hatched',size=13,halo=False);F.label('hub',*b.p((10,24)),*b.p((34,36)));F.label('key',*b.p((-14,16)),*b.p((-34,34)))
F.text(96,228,'cut across',bold=True,size=13.4) ;F.text(300,228,'cut along',bold=True,size=13.4)
fig('2-03',F,'A key between shaft and hub','Left the cut across: hub and shaft are hatched in opposite directions, the key of 8 by 5.3 mm lies half in each. Right the cut along the axis: only the hub is hatched, shaft and key are not.')
F=Figure();b=D(F,200,90,2.9)
for s_ in(1,-1):
    A_=[(0,0),(s_*48,0),(s_*48,6),(0,6)];b.poly(A_,fill='lblue');hat(b,A_,7,45*s_)
S_=[(-30,6),(30,6),(30,12),(-30,12)];b.poly(S_,fill='white');hat(b,S_,7,60)
def cap(cx,z,s_):
    h,w=7,8;rr=(w*w+h*h)/(2*h);c=(cx,z+s_*(h-rr));a=degrees(asin(w/rr)) ;P=[pt(c,rr,(90 if s_>0 else -90)+t) for t in[ -a+2*a*i/16 for i in range(17)]];return P
for cx in(-15,15):
    b.poly([(cx-5,0),(cx+5,0),(cx+5,12),(cx-5,12)],fill='lgrey');b.poly(cap(cx,12,1),fill='lgrey');b.poly(cap(cx,0,-1),fill='lgrey');b.line((cx,-11),(cx,23),'l')
F.label('strap',*b.p((0,9)),*b.p((0,24)));b.dim((0,0),(15,0),'15',44) if 0 else None
y1=-34
b.poly([(-48,y1-60),(48,y1-60),(48,y1+0),(-48,y1+0)],fill='lblue');b.poly([(-30,y1-60),(30,y1-60),(30,y1),(-30,y1)],fill='white');b.line((0,y1-60),(0,y1),'h')
for cx in(-15,15):
    for cy in(-15,-45):b.circ((cx,y1+cy),8,'o','lgrey');b.cross((cx,y1+cy),8,2)
b.dim((-30,y1),(30,y1),'60',-14);b.dim((15,y1-60),(30,y1-60),'15',14);b.dim((-48,y1-45),(-48,y1-15),'30',-14);b.line((-48,y1-15),(-25,y1-15),'t');b.line((-48,y1-45),(-25,y1-45),'t');F.label('d = 10',*b.p((20,3)),*b.p((40,20)));b.dim((-48,6),(-48,0),'6',12)
fig('2-03',F,'Butt joint with one strap','Section above, plan below. Two plates of 6 mm lie end to end, a strap of 60 mm width covers the joint. Four rivets of 10 mm: 15 mm from the edges, 30 mm apart along the joint. In the plan the hidden edges of the joint are broken lines.',2)
# ---- 2-04 coupling
eq(12+12+1.5+8+5,38.5);hc=15/cos(radians(30))/2;eq(hc,8.66,.01);eq(46-30-hc,7.34,.01)
F=Figure();b=D(F,196,168,2.1)
for s_ in(-1,1):   # left/right
    for v in(-1,1):
        top_=16+(16/3)/2
        y_in=top_ if v>0 else 16
        # flange section with bolt hole 11
        H1=[(s_*36,v*y_in),(s_*36,v*30),(s_*12,v*30),(s_*12,v*40.5),(0,v*40.5),(0,v*y_in)];H2=[(0,v*51.5),(s_*12,v*51.5),(s_*12,v*60),(0,v*60)]
        for H in(H1,H2):b.poly(H,'o','lblue' if s_<0 else 'white');hat(b,H,8,45 if s_<0 else -45)
        b.line((s_*12,v*40.5),(s_*12,v*51.5),'n')
    b.poly([(s_*1,-16),(s_*66,-16),(s_*66,16),(s_*1,16)],fill='lgrey');b.poly([(s_*1.5,16-8/3),(s_*35.5,16-8/3),(s_*35.5,16+8/3),(s_*1.5,16+8/3)],fill='lred')
for v in(-1,1):
    c=v*46;w=17.32/2;b.poly([(-12-7,c-w),(-12,c-w),(-12,c+w),(-19,c+w)],fill='white');b.poly([(12,c-10),(13.5,c-10),(13.5,c+10),(12,c+10)],fill='white');b.poly([(-12,c-5),(28,c-5),(28,c+5),(-12,c+5)],fill='white')
    b.poly([(13.5,c-w),(21.5,c-w),(21.5,c+w),(13.5,c+w)],fill='white')
    for q in(-w/2,w/2):b.line((-19,c+q),(-12,c+q),'n');b.line((13.5,c+q),(21.5,c+q),'n')
    for q in(-4.25,4.25):b.line((21.5,c+q),(28,c+q),'n')
    b.line((-24,c),(33,c),'l')
b.line((-74,0),(74,0),'l')
def bal(n,P,Q):balloon(F,n,*b.p(P),*b.p(Q))
bal(1,(-52,6),(-78,34));bal(2,(-24,24),(-62,48));bal(3,(20,16),(48,42));bal(4,(18,46),(48,64));bal(5,(12.8,38),(62,20)) if 0 else bal(5,(12.8,-37.5),(50,-32))
b.dim((-66,-16),(-66,16),'Ø32',-12);b.dim((-36,-30),(36,-30),'72',88);b.line((-36,-30),(-36,-72),'t') if 0 else None
F.arrow(*b.p((82,-60)),*b.p((82,60)),both=True,w=1,size=8);b.line((12,60),(86,60),'t');b.line((12,-60),(86,-60),'t');F.text(*b.p((82,-5)),'Ø120',size=13.4)
fig('2-04',F,'Flange coupling in section','Two shafts of 32 mm meet with a small gap. On each sits a flange with a key; four bolts, two of them seen here, hold the flanges together. The flanges are hatched in opposite directions, shafts, keys, bolts, washers and nuts are not hatched. Balloons 1 to 5 name shaft, flange, key, bolt with nut, washer.')
F=Figure();rows=[('5','Washer','4','steel'),('4','Bolt M10 with nut','4','steel'),('3','Key 8 × 5.3 × 34','2','steel'),('2','Flange','2','cast iron'),('1','Shaft Ø32','2','mild steel'),('No.','Name','Quantity','Material')]
X=[10,56,206,286,390];h=26
for i,r_ in enumerate(rows):
    F.rect(10,10+i*h,380,h,sw=1.4,fill='lgrey' if i==5 else 'none')
    for j,t in enumerate(r_):F.text((X[j]+X[j+1])/2,10+i*h+h/2,t,size=13.4,bold=i==5,halo=False)
for x in X[1:-1]:F.line(x,10,x,10+6*h,w=1.4)
y=10+6*h;F.rect(10,y,380,64,sw=2.6);F.line(206,y,206,y+64,w=1.4);F.line(10,y+32,390,y+32,w=1.4);F.line(286,y+32,286,y+64,w=1.4)
F.text(108,y+16,'FLANGE COUPLING',size=13.4,bold=True);F.text(298,y+16,'School, class, name',size=13);F.text(108,y+48,'Scale 1:1   date',size=13);F.text(246,y+48,'sheet 4',size=13);third(F,336,y+48,.75)
F.arrow(4,140,4,24,stroke='red',w=2);F.text(200,y+80,'The list grows upwards.',size=13,color='red')
fig('2-04',F,'Parts list above the title block','The headings stand at the bottom of the list, number 1 above them: shaft, flange, key, bolt with nut, washer, each with quantity and material. Below lies the title block with name of the drawing, school, scale, sheet and the sign of third angle projection.',2)
