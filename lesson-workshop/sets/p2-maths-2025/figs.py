import sys;sys.path.insert(0,'/work/ln/tmp/p1-maths')
from kids import *
N='p2-maths-2025';S=Set(N)
def fig(i,n,F,t,a):S.add(f'{N}-{i}',n,F,t,a)
def big(F,x,y):
    "ten bundles tied together: one hundred"
    for i in range(10):bundle(F,x+8+i%5*17,y+i//5*42,38,15)
    F.rect(x-4,y+33,92,12,r=3,fill='red',sw=1.6)
F=Figure()
def row(y,h,t,u,n,op=''):
    F.rect(4,y,300,96,r=6,fill='white',sw=1.6)
    if h:big(F,16,y+7)
    for i in range(t):bundle(F,126+i*17,y+12,72,15)
    for i in range(u):loose(F,250+i*7.4,y+12,72)
    F.text(362,y+48,n,size=28,bold=True);F.text(318,y+48,op,size=26,bold=True)
row(4,1,1,2,'112');row(106,0,6,5,'65','+');F.line(310,210,396,210,w=2.6);row(218,1,7,7,'177','=')
for x,t in((56,'hundreds'),(178,'tens'),(272,'units')):F.text(x,330,t,size=16)
assert 112+65==177
fig('1-10',1,F,'112 + 65 with sticks','Three rows. 112 is one big bundle of a hundred, one ten and two units. 65 is six tens and five units. Together one hundred, seven tens and seven units: 177.')
F=Figure()
def houses(x,a,b,ans,ask=0):
    assert a+b==ans
    for i,(h,w) in enumerate((('H','hund-\nreds'),('T','tens'),('U','units'))):
        X=x+i*52;F.polygon([(X-2,34),(X+50,34),(X+24,4)],fill='lred');F.text(X+24,23,h,bold=True,halo=False);F.rect(X,34,48,150,fill='white',sw=1.8)
        for v,Y in((a,62),(b,98),(ans,156)):F.text(X+24,Y,str(v).rjust(3)[i].strip(),size=26,bold=v==ans)
        F.line(X+4,126,X+44,126,w=2.4)
        F.text(X+24,212,('3.','2.','1.')[i],color='red',bold=True);F.arrow(X+24,204,X+24,188,stroke='red',w=2,size=8)
    F.text(x-13,98,'+',size=24)
houses(32,112,65,177);houses(236,104,83,187)
F.text(200,236,'1. units   2. tens   3. hundreds',color='red')
fig('1-10',2,F,'The sums in three houses','Two sums in houses for hundreds, tens and units: 112 + 65 = 177 and 104 + 83 = 187. Red numbers show the order: 1 units, 2 tens, 3 hundreds.')
F=Figure()
def sector(cx,cy,r,a,b,fill):
    P=[(cx,cy)]+[pol(cx,cy,r,a+(b-a)*i/30) for i in range(31)];F.polygon(P,fill=fill,w=2.4)
for a,b,c in((90,210,'mred'),(210,330,'white'),(-30,90,'white')):sector(100,76,66,a,b,c)
F.text(*pol(100,76,38,150),'1/3',size=20,bold=True,halo=False);F.text(100,160,'A: 3 equal parts',bold=True)
F.circle(300,76,66,fill='white',w=2.4)
import math
for sx in(-1,1):
    x=300+sx*34;h=math.sqrt(66**2-34**2);F.line(x,76-h,x,76+h,w=2.4)
F.text(300,160,'B: 3 parts, not equal',bold=True)
fig('2-03',1,F,'Thirds or not?','Circle A is cut into three equal parts and one part is shaded, one third. Circle B is cut by two lines into three parts that are not equal: the middle part is bigger.')
F=Figure()
for r,(n,c,t) in enumerate(((1,'white','one whole'),(2,'mred','1/2'),(3,'mblue','1/3'),(4,'mgreen','1/4'))):
    y=4+r*62;w=390/n
    for i in range(n):F.rect(5+i*w,y,w,50,fill=c if i==0 else 'white',sw=2);F.text(5+i*w+w/2,y+25,t,size=20 if i==0 else 18,bold=i==0,halo=False)
fig('2-03',2,F,'One half, one third, one quarter','Four strips of the same length: one whole, two halves, three thirds, four quarters. The first part of each is shaded. One half is the longest part, one quarter the shortest.')
F=Figure()
for i,(h,l) in enumerate(((4,'A'),(8,'B'),(11,'C'))):F.clock(h,0,x=66+i*134,y=66,r=58,words=l)
fig('3-03',1,F,'Three clocks at the exact hour','Three clock faces. The long hand points to 12 on each. The short hand points to 4 on clock A, to 8 on clock B and to 11 on clock C.')
S.save()
