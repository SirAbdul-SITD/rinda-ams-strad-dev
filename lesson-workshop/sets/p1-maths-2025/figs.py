import sys;sys.path.insert(0,'/work/ln/tmp/p1-maths')
from kids import *
from kids import ev as _ev
N='p1-maths-2025';S=Set(N)
def fig(i,n,F,t,a):S.add(f'{N}-{i}',n,F,t,a)
F=Figure()
def row(y,t,u,n,op=''):
    F.rect(4,y,280,92,r=6,fill='white',sw=1.6)
    for i in range(t):bundle(F,40+i*44,y+8,76)
    for i in range(u):loose(F,170+i*20,y+8,76)
    F.text(356,y+46,n,size=34,bold=True);F.text(308,y+46,op,size=30,bold=True)
row(4,1,2,'12');row(102,1,3,'13','+');F.line(292,202,392,202,w=2.6);row(212,2,5,'25','=')
F.text(62,320,'tens',size=17);F.text(210,320,'units',size=17)
fig('2-09',1,F,'12 + 13 with sticks','Three rows. 12 is one bundle and two loose sticks, 13 is one bundle and three loose sticks, together two bundles and five loose sticks: 25.')
F=Figure()
def houses(F,x,a,b,ans):
    for i,(h,w) in enumerate((('T','tens'),('U','units'))):
        X=x+i*66;F.polygon([(X-3,34),(X+63,34),(X+30,4)],fill='lred');F.text(X+30,23,h,bold=True,halo=False);F.rect(X,34,60,142,fill='white',sw=1.8);F.text(X+30,46,w,size=14)
        for v,Y in((a,76),(b,108),(ans,154)):
            s=str(v).rjust(2);F.text(X+30,Y,s[i].strip(),size=26,bold=v==ans)
        F.line(X+4,132,X+56,132,w=2.4)
    F.text(x-14,108,'+',size=26)
    assert a+b==ans
houses(F,32,12,13,25);houses(F,236,24,3,27)
F.arrow(128,204,128,180,stroke='red');F.arrow(332,204,332,180,stroke='red');F.text(110,216,'Begin with the units.',color='red')
F.text(332,216,'3 is only units.',color='red')
fig('2-09',2,F,'The sum in two houses','Two sums in houses for tens and units: 12 + 13 = 25 and 24 + 3 = 27. In the second sum the 3 stands under the 4. An arrow points to the units.')
# hen signs
def corn(F,n,x,y):
    for i in range(n):F.ellipse(x+(i%3)*22,y+i//3*22,7,9,fill='#f7d978',w=1.8)
def beak(F,x,y,d):
    "d=1 open to the left (greater than), -1 open to the right"
    F.circle(x+d*46,y,24,fill='lred');F.circle(x+d*50,y-8,3.4,fill='ink');F.path(f'M{x+d*44} {y-23} C{x+d*36} {y-40} {x+d*52} {y-40} {x+d*50} {y-24} C{x+d*56} {y-40} {x+d*68} {y-32} {x+d*58} {y-20}',fill='mred',w=1.8)
    F.polyline([(x-d*22,y-24),(x+d*24,y),(x-d*22,y+24)],w=8,stroke='red')
F=Figure()
for r,(a,b) in enumerate(((7,3),(3,7))):
    y=52+r*146;d=1 if a>b else -1
    F.rect(4,y-46,392,134,r=6,fill='white',sw=1.6)
    corn(F,a,(36 if a>b else 60),y-22);corn(F,b,(300 if a>b else 316),y-22);beak(F,192 if d>0 else 208,y,d)
    F.text(200,y+64,f'{a} {">" if d>0 else "<"} {b}',size=26,bold=True);F.text(70,y+64,str(a),size=18) if 0 else None
    F.text(322,y+64,'greater than' if d>0 else 'less than',size=15,color='red')
fig('3-03',1,F,'The hen opens her beak to the bigger number','Two pictures of a hen between grains of corn. The beak is open to 7 grains and its point is at 3 grains: 7 > 3, greater than, and 3 < 7, less than.')
F=Figure()
for r,(V,h,t) in enumerate((((46,47,48,49,50),(2,4),'+ 1'),((71,70,69,68,67),(1,3),'− 1'),((15,25,35,45,55),(2,4),'+ 10'))):
    y=22+r*88;s=int(t.replace('− ','-').replace('+ ',''));assert all(b-a==s for a,b in zip(V,V[1:]))
    F.path(f'M6 {y+44} L6 {y+14} L22 {y+14} L22 {y-6} L46 {y-6} L46 {y+44} Z',fill='mblue');F.rect(9,y-10,9,24,fill='grey',sw=1.6);F.rect(27,y,13,14,fill='white',sw=1.4)
    for i,v in enumerate(V):
        x=56+i*68;F.line(x-10,y+36,x,y+36,w=2.4);F.rect(x,y,58,44,r=4,fill='lred' if i in h else 'lblue',sw=1.8);F.text(x+29,y+22,'?' if i in h else str(v),size=20,bold=True,halo=False)
        F.circle(x+14,y+48,7,fill='grey',w=1.6);F.circle(x+44,y+48,7,fill='grey',w=1.6)
    F.circle(16,y+48,7,fill='grey',w=1.6);F.circle(37,y+48,7,fill='grey',w=1.6)
fig('3-03',2,F,'Three number trains','Three trains with five coaches and two empty places each. First: 46, 47, empty, 49, empty. Second: 71, empty, 69, empty, 67. Third: 15, 25, empty, 45, empty.')
F=Figure();F.text(74,14,'at first');F.text(212,14,'gone');F.text(334,14,'left')
def nut(x,y,ghost=False):
    a={'dash':True} if ghost else {}
    F.curve([(x-15,y),(x-9,y-9),(x,y-5),(x+9,y-9),(x+15,y),(x+9,y+9),(x,y+5),(x-9,y+9)],closed=True,fill='#f7d978',w=1.8);[F.dot(x+a,y+b,1.2) for a,b in((-8,-2),(-7,3),(7,-3),(8,2))]
for i in range(9):nut(38+i%3*36,48+i//3*32)
F.path('M176 122 C164 84 178 58 190 50 L234 50 C246 58 260 84 248 122 Z',fill='mred');F.path('M188 50 L184 34 L240 34 L236 50 Z',fill='lred');F.text(212,88,'?',size=34,bold=True,halo=False)
for i in range(5):nut(300+i%3*36,48+i//3*32)
F.text(74,160,'9',size=30,bold=True);F.text(143,160,'−',size=30,bold=True);F.rect(192,140,40,40,fill='white',w=None) if 0 else F.rect(192,140,40,40,fill='white',sw=2.4);F.text(272,160,'=',size=30,bold=True);F.text(334,160,'5',size=30,bold=True)
fig('3-04',1,F,'How many are gone?','Nine groundnuts at first, a bag with a question mark, five groundnuts left. Below: 9 minus an empty box equals 5.')
F=Figure()
F.path('M176 206 C184 170 182 150 178 122 L222 122 C218 150 216 170 224 206 Z',fill='#c98a6c')
F.path('M70 98 C40 60 90 26 126 44 C146 8 224 4 244 38 C286 18 344 56 322 96 C318 134 250 138 222 124 C190 142 110 142 70 98 Z',fill='mgreen')
for i,(x,y) in enumerate(((104,82),(146,58),(192,80),(238,60),(282,82),(160,106))):F.icon('bird',x,y,38)
for x,y in((346,22),(374,62),(356,108)):F.icon('bird',x,y,34)
F.arrow(322,60,346,46,stroke='red',w=2.2)
F.text(48,170,'6 are still there',size=15);F.text(338,138,'3 fly away',size=15);ground(F,120,280,206) if 'ground' in globals() else F.line(120,206,280,206,w=1.6,stroke='grey')
F.rect(98,222,40,40,fill='white',sw=2.4);F.text(168,242,'−',size=30,bold=True);F.text(204,242,'3',size=30,bold=True);F.text(242,242,'=',size=30,bold=True);F.text(280,242,'6',size=30,bold=True)
fig('3-04',2,F,'How many were there at first?','Six birds sit on a tree and three birds fly away. Below: an empty box minus 3 equals 6.')
F=Figure()
for r,(a,t,b) in enumerate(((7,'+ 2',9),(10,'− 3',7))):
    y=10+r*130;assert ev(f'{a}{t}')==b
    F.rect(128,y,144,96,r=8,fill='mblue');F.rect(156,y+22,88,50,r=6,fill='white');F.text(200,y+47,t,size=28,bold=True,halo=False)
    for x in(116,272):F.rect(x,y+34,12,30,fill='grey',sw=1.6)
    for x,v,w in((48,a,'in'),(352,b,'out')):F.rect(x-26,y+22,52,52,r=5,fill='#f7d978',sw=1.8);F.text(x,y+48,str(v),size=26,bold=True,halo=False);F.text(x,y+90,w)
    F.arrow(80,y+48,112,y+48);F.arrow(290,y+48,322,y+48)
fig('3-05',1,F,'Two number machines','Two machines. 7 goes into the machine plus 2 and 9 comes out. 10 goes into the machine minus 3 and 7 comes out.')
F=Figure()
for i,(t,a,b) in enumerate(((10,6,4),(13,8,'?'),('?',7,7))):
    x=66+i*134;F.polygon([(x,16),(x-44,112),(x+44,112)],fill='lblue')
    for (X,Y),v in zip(((x,24),(x-40,112),(x+40,112)),(t,a,b)):F.circle(X,Y,21,fill='lred' if v=='?' else 'white',w=2.4);F.text(X,Y,str(v),size=22,bold=True,halo=False)
    F.text(x,86,'+',size=20,bold=True,halo=False)
fig('3-05',2,F,'Number triangles','Three triangles with a number at each corner. First: 10 at the top, 6 and 4 below. Second: 13 at the top, 8 and an empty corner below. Third: an empty top, 7 and 7 below.')
F=Figure();F.line(100,4,100,190,w=2.4)
for r,(t,n) in enumerate((('5 years',2),('6 years',5),('7 years',1))):
    y=36+r*60;F.text(90,y,t,anchor='end',bold=True)
    for i in range(n):F.circle(130+i*52,y,20,fill=('mblue','mred','mgreen')[r]);F.circle(130+i*52,y,14,w=1)
fig('3-11',2,F,'How old are eight pupils?','A chart with three rows of bottle tops: 5 years 2, 6 years 5, 7 years 1.')
S.save()
