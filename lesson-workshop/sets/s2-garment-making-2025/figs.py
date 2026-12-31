import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s3-garment-making']
from gm import *
import pants as PT
from draft import *
from draft import d as dd
def B(F,x,y,t,**k):F.text(x,y,t,bold=True,**k)
I='s2-garment-making-2025-';S_=Set('s2-garment-making-2025')
def fig(i,F,t,a,n=1):S_.add(I+i,n,F,t,a)
K_=PT.skirt(L=54);LEN=54
src=open('/work/ln/tmp/s3-garment-making/figs1.py').read().split('\n')
exec('\n'.join(src[1:12]),globals())                      # at, yon, dart
exec('\n'.join(src[34:40]),globals())                     # skirtpc
eq(K_.q,24.5);eq(K_.w,18);eq(K_.dart,2)
# ---- skirt block front and back
F=Figure();p,W=skirtpc(F,100,40,6)
p.dot(0,0,'A',-12,-8);p.dot(0,20,'B',-12,-2);p.dot(0,LEN,'C',-12,4);p.dot(24.5,20,'D',12,0);p.dot(24.5,LEN,'E',12,4);p.dot(22,-1,'F',10,-8)
fold(F,p(0,0)[0],p(0,28)[1],p(0,47)[1]);grain(F,p(14,0)[0],p(0,31)[1],p(0,49)[1])
p.dim((0,0),(0,20),'20 cm',28);p.dim((0,20),(0,LEN),'34 cm',28);p.dim((0,LEN),(24.5,LEN),'24.5 cm',18)
F.text(*p(12.2,22.3),'hip line',size=13);B(F,p(9.5,0)[0],p(0,26.5)[1],'front, cut 1');p.dim((0,0),(22,0),'22 cm',-26)
F.label('2 darts, each 2 cm\nwide and 10 cm long',*p(16,3.6),272,62);F.label('hip curve',*p(24.1,12),272,112)
fig('1-11',F,'The front of the skirt block','Skirt front in scale with the points A, B and C on the centre front fold, D and E on the side, F at the raised side point. Hip line 20 cm below the waist, length 54 cm, width 24.5 cm, two darts of 2 cm width and 10 cm length.')
F=Figure();p,W=skirtpc(F,264,40,6,True,True)
grain(F,p(14,0)[0],p(0,31)[1],p(0,49)[1]);F.text(p(0,0)[0]+14,p(0,41)[1],'centre back: seam',rot=90,size=13);F.text(*p(12.2,22.3),'hip line',size=13);B(F,p(11,0)[0],p(0,26.5)[1],'back, cut 2')
p.line((0,0),(5,0),dash=True,w=1.3);F.label('1 cm lower',*p(0,.6),318,34);F.label('zip to here',*p(0,20),318,160);F.label('darts 12 cm\nlong',*p(15,7),84,64);F.label('side seam as\nlong as in front',*p(24.5,34),82,250)
p.dim((0,LEN),(24.5,LEN),'24.5 cm',-18)
fig('1-11',F,'The back of the skirt block','Skirt back in scale. The centre back on the right is a seam and is lowered 1 cm at the waist. Two darts are 12 cm long. The hip line, the length of 54 cm and the width of 24.5 cm are as in the front.',2)
# ---- flare
F=Figure();B(F,86,10,'before');B(F,280,10,'after');k=4.3;p=Pat(F,34,46,k);p.shape([(0,0)]+K_.wf[1:],K_.sidecurve,[(K_.q,LEN),(0,LEN)],fill='lblue')
for x in(8,15):dart(p,K_.wf,x,2,10);p.line((x,yon(K_.wf,x)+10),(x,LEN),stroke='red',w=2,dash=True)
F.text(*p(12,LEN+6),'cut on the lines',size=13.4)
body='\n'.join(src[63:76]).replace('60','LEN');exec(body,globals())
op=2*44/10;assert op==8.8 and abs(dis(eA,eB)-op)<.5 and abs(dis(eB2,eC)-op)<.6,(dis(eA,eB),dis(eB2,eC))
p=Pat(F,196,46,k)
for Z in(A,B2,C2_):p.shape(Z,fill='lblue')
endc=C2_[-3];hem=bz((0,LEN),(17,LEN+1),(31,LEN-3),endc);p.line(*hem,stroke='red',w=2.6);p.line(tp1,eA,w=1.6)
F.text(*p(11.9,48.5),'8.8',size=13);F.text(*p(27.6,44.6),'8.8',size=13);F.text(*p(17,LEN+12),'darts closed, hem open:\n8.8 cm at each dart',size=13.4);F.arrow(148,150,184,150,w=3)
fig('2-09',F,'From straight to flared','Left: skirt front with two darts and lines from the dart points to the hem. Right: the darts are closed, the three parts have swung apart and the hem is open by 8.8 cm at each line; a red curve is the new hem.')
# ---- four-gore panel
F=Figure();p=Pat(F,196,34,5);eq(72/4,18);eq(98/4,24.5);eq(4*40,160)
sd=bz((9,0),(9.9,7),(11.4,14),(12.25,20))+[(20,LEN-.6)]
p.shape(sd,bz((20,LEN-.6),(9,LEN+.3),(-9,LEN+.3),(-20,LEN-.6)),[(-x,y) for x,y in reversed(sd)],fill='lgreen');F.arrow(*p(0,24),*p(0,48),both=True,w=1.6);F.text(p(0,0)[0]-10,p(0,36)[1],'grain',rot=90,size=13)
p.line((-12.25,20),(12.25,20),dash=True,w=1.4);p.dim((-9,0),(9,0),'18 cm',-14);F.text(*p(0,17),'24.5 cm',size=13);p.dim((-20,LEN-.3),(20,LEN-.3),'40 cm',18);p.dim((-21.5,0),(-21.5,20),'20 cm',14);p.dim((-21.5,20),(-21.5,LEN),'34 cm',14)
F.label('waist',*p(9.1,2),330,44);F.label('hip line',*p(12.2,20),340,128);B(F,330,190,'cut 4')
fig('2-09',F,'One panel of a four-gore skirt','A gore 54 cm long in scale: 18 cm wide at the waist, 24.5 cm at the hip line 20 cm lower and 40 cm at the hem, with the grain arrow in the middle.',2)
# ---- kimono and dolman
r=bodice();b,f=r.b,r.f;c14=((b.S[0]-6.5),3);l=hypot(*c14);u=(c14[0]/l,c14[1]/l)
def wing(p,add,hw,low,ctrl,fillc):
    T=(6.5+u[0]*(12.5+add),u[1]*(12.5+add));P=(T[0]-u[1]*hw,T[1]+u[0]*hw);E,Wp=b.U,(b.W[0]-3,b.L)
    q=(E[0]+(Wp[0]-E[0])*low/(b.L-E[1]),E[1]+low);und=bz(q,(q[0]+.4,q[1]-ctrl[0]),(P[0]-ctrl[1]*u[0]-u[1]*0,P[1]-ctrl[1]*u[1]),P)
    p.shape([(0,b.nd)]+b.neck[::-1][1:] if b.neck[0][0]>1 else [(0,b.nd)]+b.neck[1:],[T,P],und[::-1],[Wp,(0,b.L)],fill=fillc)
    p.line(b.S,*b.arm,*[],dash=True,w=1.4);p.line((6.5,0),b.S,dash=True,w=1.2);return T,P,q,ln(und)
F=Figure();k=5.4;p=Pat(F,30,40,k);T,P,q,lu=wing(p,22,17,5,(2.5,7),'lblue');xk=T[0]
fold(F,p(0,0)[0],p(0,20)[1],p(0,36)[1]);p.dot(6.5,0,'N',-2,-11);p.dot(*b.S,'S',6,12);p.dot(*T,'T',12,-6);p.dot(*q)
B(F,*p(12,30),'1 kimono');F.label('1 cm\nhigher',*p(b.S[0],3),p(20,0)[0],p(0,-4)[1]);p.dim((6.5,-.9),(T[0]+.2,T[1]-.9),'12.5 + 22 = 34.5 cm',-14) if 0 else F.text(*p(30,2.2),'34.5 cm from N',rot=-14,size=13)
F.text(*p(35.3,16.6),'17',size=13);F.label('5 cm below E',*p(*q),p(31,0)[0],p(0,33)[1]);F.label('old armhole',*p(17.1,14),p(10,0)[0],p(0,12)[1])
y2=40+46*k+20;p=Pat(F,30,y2,k);T2,P2,q2,lu2=wing(p,38,13,12,(6,18),'lgreen');xd=T2[0]
B(F,*p(12,30),'2 dolman');fold(F,p(0,0)[0],p(0,20)[1],p(0,36)[1]);F.text(*p(39,5.4),'50.5 cm from N',rot=-14,size=13);p.dot(*T2);p.dot(*q2);F.label('12 cm below E',*p(*q2),p(34,0)[0],p(0,38)[1]);F.text(*p(51,18.4),'13',size=13)
print('kimono x',xk,'P',P,'under',lu,'dolman x',xd,'under',lu2)
fig('2-08',F,'Kimono and dolman sleeve on the bodice','Two half backs with the sleeve cut in one piece, over the broken line of the old armhole. 1 kimono: the shoulder line is raised 1 cm and runs on to 34.5 cm from N; the curve under the arm begins 5 cm below E. 2 dolman: 50.5 cm from N, narrow hem, the wide curve begins 12 cm below E.')
# ---- raglan
F=Figure();s=sleevecap(r.AF,r.AB,15);k=3.9
def bodypiece(p,q,fillc):
    R=cut(q.neck,4);H=q.A;lo=[z for z in q.arm if z[1]>=H[1]-1e-9];up=[z for z in q.arm if z[1]<=H[1]+1e-9];L=0;nk=[]
    acc=0
    for a,b_ in zip(q.neck,q.neck[1:]):
        if acc<4:nk.append(a)
        acc+=dd(a,b_)
    rest=[z for z in q.neck if z[1]>R[1]+1e-6]
    p.shape([(0,q.nd)],rest[::-1],[R,H],lo[1:],[(q.W[0]-q.dart,q.L),(0,q.L)],fill=fillc)
    piece=nk+[R,H]+up[::-1][1:]
    p.shape(piece,fill='lred');p.dot(*R,'R',-9,8);p.dot(*H,'H',11,2);return R,H,piece,ln(lo)
pb=Pat(F,16,30,k);Rb,Hb,Pb,Lb=bodypiece(pb,b,'lblue');B(F,*pb(11,34),'back')
pf=Pat(F,16,30+50*k,k);Rf,Hf,Pf,Lf=bodypiece(pf,f,'lblue');B(F,*pf(11,36),'front')
k2=4.6;ps=Pat(F,268,92,k2)
capb,capf=s.b,s.f
if capb[0][1]>1:capb=capb[::-1]
ps.shape(capb[::-1]+capf[1:],[(13,34),(-13,34)],fill='lgreen')
def place(piece,H,Sp,Hc,flip):
    m=-1 if flip else 1;v=((Sp[0]-H[0])*m,Sp[1]-H[1]);w=(0-Hc[0],0-Hc[1]);a=atan2(w[1],w[0])-atan2(v[1],v[0])
    return [(Hc[0]+(x-H[0])*m*cos(a)-(y-H[1])*sin(a),Hc[1]+(x-H[0])*m*sin(a)+(y-H[1])*cos(a)) for x,y in piece]
Qb=place(Pb,Hb,b.S,cut(capb[::-1],Lb),False);Qf=place(Pf,Hf,f.S,cut(capf[::-1],Lf),True)
for Q in(Qb,Qf):ps.shape(Q,fill='lred')
Nb,Nf=Qb[0],Qf[0];print('gap at N',dd(Nb,Nf),'R-H',dd(Rb,Hb),dd(Rf,Hf),'top',Nb,Nf,Qb[-1],Qf[-1])
hb,hf=cut(capb[::-1],Lb),cut(capf[::-1],Lf)
ps.dot(*hb,'H',-12,4);ps.dot(*hf,'H',12,4);ps.line(Nb,(-.9,-1),(0,5),stroke='blue',w=3);ps.line(Nf,(.9,-1),(0,5),stroke='blue',w=3)
ps.line((0,5),(0,34),dash=True,w=1.3);F.label('N',*ps(*Nb),ps(*Nb)[0]-6,ps(*Nb)[1]-16);F.label('N',*ps(*Nf),ps(*Nf)[0]+8,ps(*Nf)[1]-16);F.label('shoulder dart',*ps(0,3),332,282) if 0 else None
F.text(*ps(-8,16),'back',size=13);F.text(*ps(8,16),'front',size=13);B(F,*ps(0,24),'raglan sleeve');F.text(268,276,'blue: shoulder dart,\nfrom N to 5 cm below T',size=13.4)
F.arrow(120,60,176,82,w=2.6);F.arrow(120,60+50*k-6,186,168,w=2.6)
F.text(268,340,'red parts leave the body\nand join the sleeve',size=13.4)
fig('2-08',F,'From the block to the raglan sleeve','Left: back and front bodice; a line from R on the neck to H on the armhole cuts off a red shoulder part. Right: the short sleeve with both red parts placed on its cap, H on H; the two shoulder edges form a dart that ends 5 cm below the top.',2)
# ---- pattern symbols
F=Figure();L=[('cutting line','cut here'),('seam line','sew here, 1.5 cm inside'),('grain arrow','lies along the selvedge'),('place on fold','no seam at this edge'),('notches','meet the same notch'),('dart','sew to the point'),('lengthen or shorten','cut or fold here'),('buttonhole, button','sew at the mark'),('centre line','CF front, CB back')]
for i,(a,c) in enumerate(L):
    y=24+36*i;F.line(8,y+18,388,y+18,stroke='grey',w=1);t0=lambda s,x,**q:F.text(x,y,s,anchor='start',**q);t0(a,96,bold=True);t0(c,234)
    if i==0:F.line(14,y,82,y,w=2.6)
    if i==1:F.line(14,y,82,y,dash=True)
    if i==2:F.arrow(14,y,82,y,both=True)
    if i==3:F.line(18,y+8,78,y+8,w=1.6);F.arrow(18,y+8,18,y-8,w=1.6,size=7);F.arrow(78,y+8,78,y-8,w=1.6,size=7)
    if i==4:F.line(14,y+6,82,y+6);F.polygon([(28,y+6),(36,y+6),(32,y-4)],fill='ink');F.polygon([(56,y+6),(64,y+6),(60,y-4)],fill='ink');F.polygon([(65,y+6),(73,y+6),(69,y-4)],fill='ink')
    if i==5:F.polyline([(18,y-10),(78,y),(18,y+10)],dash=True);F.line(18,y,78,y,w=1.2);F.circle(78,y,2.4,fill='ink')
    if i==6:F.line(14,y-4,82,y-4);F.line(14,y+4,82,y+4)
    if i==7:F.line(18,y,42,y);F.line(18,y-5,18,y+5);F.line(42,y-5,42,y+5);F.line(60,y-6,72,y+6);F.line(60,y+6,72,y-6)
    if i==8:F.line(14,y,82,y,dash='14 4 3 4')
fig('1-05',F,'Signs on a bought pattern','A list of nine signs: solid cutting line, broken seam line, grain arrow, bent arrow for place on fold, notches, dart, double line for lengthening or shortening, buttonhole and button marks, centre line.')
S_.save()
