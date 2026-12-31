# ---- 1-01 stepped block, first angle
def capt(b,P,t,**k):b.text(P,t,bold=True,size=13.4,**k)
F=Figure();I=Iso(F,190,196,1.75)
# front face x-z (a to the right, c up); b depth 50
I.poly([(40,0,20),(90,0,20),(90,50,20),(40,50,20)],'lgrey');hole(I,(68,25,20),6,20,'top');I.poly([(0,0,50),(40,0,50),(40,50,50),(0,50,50)],'lgrey')
I.poly([(0,0,0),(90,0,0),(90,0,20),(40,0,20),(40,0,50),(0,0,50)],'lblue');I.poly([(0,0,0),(0,50,0),(0,50,50),(0,0,50)],'white')
I.poly([(40,0,20),(40,50,20),(40,50,50),(40,0,50)],'white') if 0 else None
hole(I,(20,25,50),10,25,'top')
I.dim((0,0,0),(90,0,0),'90',(0,-12,0),);I.dim((0,0,0),(0,50,0),'50',(-12,0,0));I.dim((0,50,0),(0,50,50),'50',(-0,12,0));I.dim((90,0,0),(90,0,20),'20',(12,0,0));I.dim((0,50,50),(40,50,50),'40',(0,12,0))
F.label('Ø20\n25 deep',*I.p((20,25,50)),I.p((20,25,50))[0]-104,I.p((20,25,50))[1]-22);F.label('Ø12 through',*I.p((68,25,20)),I.p((68,25,20))[0]+92,I.p((68,25,20))[1]-30)
F.arrow(*I.p((60,-52,18)),*I.p((60,-32,18)),stroke='red',w=2.6);F.text(I.p((60,-52,18))[0]+30,I.p((60,-52,18))[1]+4,'front',color='red')
fig('1-01',F,'The stepped block','Isometric picture of a block: base 90 by 50 by 20 mm, on the left a raised part 40 mm long, 50 mm high in all. A blind hole of 20 mm goes 25 mm down into the raised part, a hole of 12 mm goes through the base.')
cone=10*tan(radians(30));eq(cone,5.77,.01);eq(50-25-cone,19.2,.05)
F=Figure();b=D(F,40,150,1.9)
def vline(b,x,y0,y1,t='h'):b.line((x,y0),(x,y1),t)
b.poly([(0,0),(90,0),(90,20),(40,20),(40,50),(0,50)],fill='lblue')
for x in(10,30):vline(b,x,25,50)
b.line((10,25),(30,25),'h');b.line((10,25),(20,25-cone),'h');b.line((30,25),(20,25-cone),'h')
for x in(62,74):vline(b,x,0,20)
b.line((20,14),(20,55),'l');b.line((68,-4),(68,25),'l')
S=20;y0=-S-50
b.poly([(0,y0),(90,y0),(90,y0+50),(0,y0+50)],fill='lblue');b.line((40,y0),(40,y0+50));b.circ((20,y0+25),10,'o','white');b.circ((68,y0+25),6,'o','white');b.cross((20,y0+25),10);b.cross((68,y0+25),6)
x0=90+S;b.poly([(x0,0),(x0+50,0),(x0+50,50),(x0,50)],fill='lblue');b.line((x0,20),(x0+50,20),'h')
for x in(15,35):vline(b,x0+x,25,50)
b.line((x0+15,25),(x0+35,25),'h');b.line((x0+15,25),(x0+25,25-cone),'h');b.line((x0+35,25),(x0+25,25-cone),'h')
for x in(19,31):vline(b,x0+x,0,20)
b.line((x0+25,-4),(x0+25,55),'l')
capt(b,(66,32),'front view');capt(b,(52,y0+38),'plan',halo=False);capt(b,(x0+25,-7),'view from the left')
b.dim((0,y0),(90,y0),'90',14);b.dim((0,50),(0,0),'50',14);b.dim((90,0),(90,20),'20',10);b.dim((90,y0),(90,y0+50),'50',14);b.dim((0,50),(40,50),'40',-14)
F.text(300,196,'broken: hidden edges\nred: centre lines',size=13);first(F,300,252)
fig('1-01',F,'Three views of the block in first angle projection','Front view, plan below it and view from the left on its right. Hidden edges are broken lines: both holes with the cone of the blind hole, and in the view from the left the top of the base at 20 mm. Beside the plan stands the sign of first angle projection.',2)
# ---- 1-02 third angle, sloping face
eq(hypot(30,25),39.05,.02);eq(hypot(30,40),50)
Fp=[(0,0),(80,0),(80,20),(50,45),(0,45)]
def two(b,num=True):
    b.poly(Fp,fill='lblue');b.line((0,12),(80,12),'h');Y=45+18
    b.poly([(0,Y),(80,Y),(80,Y+50),(0,Y+50)],fill='lblue');b.line((50,Y),(50,Y+50))
    for d in(15,35):b.line((0,Y+d),(80,Y+d),'h')
    return Y
F=Figure();b=D(F,90,300,2.4);Y=two(b)
b.line((50,45),(80,20),'r');
for P,n,a in(((50,45),'1(2)',70),((80,20),'4(3)',10),((50,Y),'1',-50),((50,Y+50),'2',-45),((80,Y+50),'3',-20),((80,Y),'4',20)):b.pt(P,n,a,14 if '(' not in n else 20,color='red')
b.dim((0,0),(80,0),'80',18);b.dim((0,45),(0,0),'45',18);b.dim((0,Y+50),(0,Y),'50',18);b.dim((80,0),(80,20),'20',26);b.dim((0,Y+50),(50,Y+50),'50',-14);capt(b,(25,28),'front view');capt(b,(25,Y+25),'plan')
F.text(350,150,'third angle:\nplan above',size=13.4)
fig('1-02',F,'Two views: what is the solid?','Plan above, front view below. The front view is 80 mm long and 45 mm high with a sloping line from 1(2) down to 4(3), 20 mm above the ground, and a broken line 12 mm above the ground. In the plan the slope is the rectangle 1, 2, 3, 4; two broken lines run along the block.')
F=Figure();b=D(F,24,268,1.8);Y=two(b);x0=80+22
b.poly([(x0,0),(x0+15,0),(x0+15,12),(x0+35,12),(x0+35,0),(x0+50,0),(x0+50,45),(x0,45)],fill='lblue');b.line((x0,20),(x0+50,20),'r');b.line((x0,45),(x0+50,45),'r')
# transfer of depths by a 45 degree line: plan depth d (front low) -> x0+d
for d in(0,15,35,50):
    b.line((80 if d in(0,50) else 80,Y+d),(x0+d,Y+d),'p');b.line((x0+d,Y+d),(x0+d,45),'p')
b.line((x0-4,Y-4),(x0+54,Y+54),'b')
for h in(20,45):b.line((80 if h==20 else 50,h),(x0,h),'p')
b.line((80,12),(x0+15,12),'p')
for P,n,a in(((50,45),'1(2)',70),((80,20),'4(3)',-20),((x0,45),'1',150),((x0+50,45),'2',20),((x0+50,20),'3',0),((x0,20),'4',150)):b.pt(P,n,a,12 if '(' not in n else 19,color='red')
capt(b,(x0+25,-23),'view from the right');capt(b,(40,-9),'front view');F.text(*b.p((x0+36,Y+26)),'45°',size=13,anchor='start');F.text(*b.p((x0+25,32)),'slope',size=13,halo=False)
b.dim((x0,0),(x0+50,0),'50',16);third(F,64,322,.9)
fig('1-02',F,'The missing view from the right','Heights go level from the front view, depths come from the plan over a line at 45 degrees. The view from the right is 50 mm wide and 45 mm high; the slope appears as the rectangle 1, 2, 3, 4 between 20 and 45 mm, the channel is open at the bottom.',2)
# ---- 1-06 one-point
F=Figure();gy=206;ey=66;ex=56;px=166
F.line(20,gy,392,gy,w=2);F.line(px,30,px,gy,w=2.4,stroke='blue');F.line(ex,ey,392,ey,**ST['l'])
H=106;q=[]
for x in(px+70,px+190):
    F.line(x,gy,x,gy-H,w=5)
    for yy in(gy,gy-H):
        F.line(ex,ey,x,yy,w=1.1,stroke='grey');t=(px-ex)/(x-ex);q.append(ey+(yy-ey)*t)
n_,f_=q[0]-q[1],q[2]-q[3];eq(n_,H*110/180);eq(f_,H*110/300)
F.line(px-5,q[0],px-5,q[1],w=4,stroke='red');F.line(px+5,q[2],px+5,q[3],w=4,stroke='red')
F.circle(ex,ey-0,4,fill='ink');F.line(ex,ey+18,ex,gy-44,w=2.4);F.circle(ex-4,ey+3,13,w=2);F.line(ex,gy-44,ex-12,gy,w=2.4);F.line(ex,gy-44,ex+10,gy,w=2.4);F.line(ex,ey+34,ex+16,ey+62,w=2.2);F.line(ex,ey+34,ex-14,ey+62,w=2.2)
F.text(ex-4,ey-28,'station point SP',size=13.4,bold=True) ;F.text(px,20,'picture plane PP',size=13.4,color='blue',bold=True);F.text(348,ey-13,'eye level',color='red',size=13.4)
F.dim((ex,gy),(px,gy),'d',16);F.dim((px,gy),(px+190,gy),'t',30);F.text(px+70,gy-H/2,'near\npost',size=13,anchor='start') if 0 else F.text(px+78,gy-84,'near post',size=13,anchor='start');F.text(px+190,gy-H-13,'far post',size=13)
F.label('picture of\nthe near post',px-5,(q[0]+q[1])/2+14,px-62,gy-22) if 0 else None
fig('1-06',F,'Why far things look smaller','View from the side. Lines run from the eye, the station point, to the top and the foot of two equally high posts. On the upright picture plane the near post takes a long red piece, the far post a shorter one. d is the distance from the eye to the picture, t the distance from the picture to the post.')
def P1(x,h,t,VP,d=100):return (VP[0]+(x-VP[0])*d/(d+t),VP[1]+(h-VP[1])*d/(d+t))
F=Figure();VP=(110,70);DP=(10,70);b=D(F,72,196,2.0);f=lambda x,h,t:P1(x,h,t,VP)
b.line((-30,0),(150,0));b.line((-30,70),(150,70),'l')
fr=[(0,0),(60,0),(60,40),(0,40)];b.poly([f(0,40,0),f(60,40,0),f(60,40,50),f(0,40,50)],fill='lgrey');b.poly([f(60,0,0),f(60,40,0),f(60,40,50),f(60,0,50)],fill='white');b.poly(fr,fill='lblue')
for P in[(0,40),(60,40),(60,0)]:b.line(P,VP,'c')
M=(110,0);b.line(M,DP,'r') ;b.line(M,DP,'r');X=f(60,0,50);t_=(M[0]-X[0])/(M[0]-DP[0]);eq(M[1]+(70)*t_,X[1],1e-6);eq(f(60,40,50)[1]-X[1],26.667,.01);eq(f(60,40,50)[0]-f(0,40,50)[0],40,.01)
F.circle(*b.p(X),3.4,fill='red',stroke='red')
b.pt(VP,'VP',-50,15);b.pt(DP,'DP',-120,15);b.pt(M,'M',-60,15);b.dim((0,0),(60,0),'60',16);b.dim((60,0),M,'50',16);b.dim((0,40),(0,0),'40',14);b.dim(DP,VP,'100',-28);F.text(*b.p((136,76)),'eye level',color='red',size=13);F.text(*b.p((140,-7)),'ground line',size=13)
fig('1-06',F,'A kiosk with measured depth','The front, 60 by 40 mm, is true. Guide lines run to the vanishing point VP on the eye level, 70 mm above the ground line. The depth of 50 mm is set off on the ground line to M; the line from M to the distance point DP, 100 mm from VP, cuts the guide line where the box ends.',2)
# ---- 1-07 two-point
eq(90/tan(radians(30)),155.88,.02);eq(90/tan(radians(60)),51.96,.02);eq(52*90/120,39,.05)
A=(0,0);Bp=(60*cos(radians(30)),30);Dp=(-40*cos(radians(60)),40*sin(radians(60)));Cp=(Bp[0]+Dp[0],Bp[1]+Dp[1]);SP=(0,-90);VR=(90/tan(radians(30)),0);VL=(-90/tan(radians(60)),0)
pr=lambda P:P[0]*90/(90+P[1]);xb,xd=pr(Bp),pr(Dp);eq(xb,39,.05);eq(xd,-14.4,.05)
F=Figure();b=D(F,120,150,1.62)
b.line((-64,0),(166,0),'l');b.poly([A,Bp,Cp,Dp],fill='lblue');b.line(SP,VR,'c');b.line(SP,VL,'c');b.line(SP,Bp,'p');b.line(SP,Dp,'p')
for x in(xb,xd):F.circle(*b.p((x,0)),3.6,fill='red',stroke='red')
for P,n,a in((A,'A',-55),(Bp,'B',20),(Cp,'C',90),(Dp,'D',170),(SP,'SP',-90),(VR,'VR',90),(VL,'VL',90)):b.pt(P,n,a,14)
b.dim(SP,A,'90',10) if 0 else F.text(*b.p((-7,-38)),'90',size=13);b.line(SP,A,'t');F.text(*b.p((26,24)),'60',size=13,halo=False);F.text(*b.p((-20,16)),'40',size=13);b.ang(Bp,A,(60,0),'30°',30);F.text(*b.p((120,8)),'PP',color='red',bold=True,size=13.4)
F.parallel(b.p(A),b.p(Bp)) ;F.parallel(b.p(SP),b.p(VR));F.parallel(b.p(A),b.p(Dp),2);F.parallel(b.p(SP),b.p(VL),2)
F.text(*b.p((110,-79)),'SP to VR is parallel to AB\nSP to VL is parallel to AD\nred dots: places of the uprights',size=13)
fig('1-07',F,'Work in the plan','The house is a rectangle of 60 by 40 mm; its corner A touches the picture plane PP, AB leans 30 degrees. From SP, 90 mm in front of A, parallels to the sides meet PP at VR and VL. Lines from SP to B and D cut PP at the red dots.')
F=Figure();b=D(F,110,170,1.38);e=60;q2=lambda P,h:(P[0]*90/(90+P[1]),e+(h-e)*90/(90+P[1]))
eq(q2(Bp,35)[1]-q2(Bp,0)[1],26.25,.02)
TA,TB,TC,TD=[q2(P,35) for P in(A,Bp,Cp,Dp)];GA,GB,GD=[q2(P,0) for P in(A,Bp,Dp)];vr=(VR[0],e);vl=(VL[0],e)
b.line((-64,e),(166,e),'l');b.line((-64,0),(166,0),'n')
for P in(TA,GA,TD):b.line(P,vr,'c')
for P in(TA,GA,TB):b.line(P,vl,'c')
b.poly([TA,TB,TC,TD],fill='lgrey');b.poly([GA,GB,TB,TA],fill='lblue');b.poly([GA,GD,TD,TA],fill='white');b.line(GA,TA,'r')
u=lambda s,h:q2((Bp[0]*s,Bp[1]*s),h);b.poly([u(.35,0),u(.55,0),u(.55,21),u(.35,21)],'n','white');b.line(TA,u(.0,21),'t') if 0 else None;b.line((0,21),u(.35,21),'c')
for s in(xb,xd):F.circle(*b.p((s,0)),3.4,fill='red',stroke='red')
b.pt(vr,'VR',90,14);b.pt(vl,'VL',90,14);b.pt(GA,'A',-90,15);F.text(*b.p((xb,-8)),'39',size=13);F.text(*b.p((xd,-8)),'14.4',size=13);F.text(*b.p((120,66)),'eye level',color='red',size=13);F.label('true height 35',*b.p((0,30)),*b.p((-40,40)),color='red');F.text(*b.p((140,-7)),'ground line',size=13);b.dim((166,0),(166,e),'60',8)
fig('1-07',F,'The house in two-point perspective','On the ground line stand A and the two marks at 39 and 14.4 mm. The upright at A is the only edge with its true height of 35 mm. The upper and lower edges run to VR on the right and VL on the left, on the eye level 60 mm above the ground line. A door stands in the long side.',2)
