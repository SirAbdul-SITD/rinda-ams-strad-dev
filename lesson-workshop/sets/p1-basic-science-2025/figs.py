from picsc import *
N='p1-basic-science-2025';S=Set(N)
def fig(i,n,F,t,a):S.add(f'{N}-{i}',n,F,t,a)
# ---- 1-07 shapes
F=Figure()
for i,(t,th) in enumerate((('circle','wheel'),('square','window'),('rectangle','door'),('triangle','roof'))):
    x=52+i*99;F.rect(x-47,2,94,214,r=6,fill='white',sw=1.4);y=44
    if i==0:F.circle(x,y,29,fill='lred',w=2.6)
    if i==1:F.rect(x-28,y-28,56,56,fill='lred',sw=2.6)
    if i==2:F.rect(x-21,y-35,42,70,fill='lred',sw=2.6)
    if i==3:F.polygon([(x-36,y+28),(x+36,y+28),(x,y-31)],fill='lred',w=2.6)
    T(F,x,96,t,bold=True);F.line(x-40,110,x+40,110,w=1,stroke='grey');Y0=154
    if i==0:
        F.circle(x,Y0,31,w=5);F.circle(x,Y0,5,fill='ink')
        [F.line(*pol(x,Y0,5,a),*pol(x,Y0,29,a),w=1.3) for a in range(0,360,30)]
    if i==1:F.rect(x-30,Y0-30,60,60,fill='lblue',sw=3.4);F.line(x,Y0-30,x,Y0+30,w=2.4);F.line(x-30,Y0,x+30,Y0,w=2.4)
    if i==2:F.rect(x-19,Y0-36,38,70,fill='mred',sw=2.6);F.circle(x+12,Y0+1,2.6,fill='ink')
    if i==3:F.rect(x-25,Y0-2,50,36,fill='white',sw=2);F.rect(x-7,Y0+12,14,22,fill='grey',sw=1.4);F.polygon([(x-38,Y0),(x+38,Y0),(x,Y0-36)],fill='mblue',w=2.6)
    T(F,x,204,th)
fig('1-07',1,F,'Four shapes and four things','Above: a circle, a square, a rectangle and a triangle. Below each shape a thing that has this shape: a wheel, a window, a door and the roof of a house.')
F=Figure()
def heads(P):
    for a,b in P:F.circle(a,b,12,fill=SK,w=2);F.path(f'M{a-12} {b-1} C{a-12} {b-16} {a+12} {b-16} {a+12} {b-1} C{a+6} {b-7} {a-6} {b-7} {a-12} {b-1} Z',fill='ink',w=1)
c=(66,72);P=[pol(*c,50,a) for a in(90,210,330)];F.polygon(P,w=3.4,stroke='red');heads(P)
Q=[(166,36),(238,36),(238,108),(166,108)];F.polygon(Q,w=3.4,stroke='red');heads(Q)
c=(335,72);F.circle(*c,48,w=3.4,stroke='red');heads([pol(*c,48,a) for a in range(0,360,36)])
for x,a,b in((66,'3 pupils','triangle'),(202,'4 pupils','square'),(335,'the whole group','circle')):T(F,x,146,a);T(F,x,165,b,bold=True)
fig('1-07',2,F,'Shapes with a rope, seen from above','Three pictures from above. Three pupils hold the rope: a triangle. Four pupils hold it: a square. Ten pupils hold it: a circle.')
# ---- 1-08 roads
F=Figure();R=grid(F,('footpath','earth road','tarred road','highway'),2,193,138)
def band(x,y,h,c):F.path(f'M{x+3} {y} L{x+190} {y} L{x+190} {y+h} L{x+3} {y+h} Z',fill=c,stroke='none');F.line(x+3,y,x+190,y,w=1.8);F.line(x+3,y+h,x+190,y+h,w=1.8)
def grass(x,y,n=5,d=34):[F.path(f'M{x+a*d} {y} L{x+a*d-4} {y-10} M{x+a*d} {y} L{x+a*d} {y-13} M{x+a*d} {y} L{x+a*d+5} {y-10}',stroke='green',w=1.8) for a in range(n)]
(_,_,x,y)=R[0];band(x,y+84,14,BROWN);grass(x+20,y+80,2);grass(x+130,y+80,2);grass(x+22,y+112,5,36);who(F,x+92,y+92,.72,dress='lred',hat='tie',arms=((-18,-38),(18,-40)),legs=((-12,0),(12,0)))
(_,_,x,y)=R[1];band(x,y+62,44,BROWN);[F.circle(x+a,y+b,2.2,fill='grey',w=1) for a,b in((20,72),(52,98),(150,70),(170,96),(118,100),(34,86))];F.ellipse(x+152,y+88,19,6,fill='lblue',w=1.6);grass(x+18,y+58,2,24);grass(x+140,y+58,2,24);bt.bike(F,x+58,y+94,.33,8)
(_,_,x,y)=R[2];band(x,y+26,82,'mgrey');[F.rect(x+10+a*38,y+64,22,5,fill='white',sw=1) for a in range(5)];F.icon('car',x+128,y+86,60)
with F.at(x+58,y+45,1,0,True):F.icon('car',0,0,56)
(_,_,x,y)=R[3];band(x,y+18,34,'mgrey');band(x,y+66,42,'mgrey');grass(x+16,y+64,5,38);[F.rect(x+10+a*38,y+33,20,3.6,fill='white',sw=.9) for a in range(5)];[F.rect(x+10+a*38,y+85,20,3.6,fill='white',sw=.9) for a in range(5)]
F.icon('bus',x+132,y+86,58);F.icon('car',x+48,y+90,46)
for a,b in((52,30),(134,34)):
    with F.at(x+a,y+b,1,0,True):F.icon('car',0,0,40)
fig('1-08',1,F,'Four kinds of roads','Four pictures. A woman walks on a narrow footpath. A bicycle stands on a brown earth road with stones and a puddle. Cars drive on a tarred road with white lines. A highway has two wide sides with many cars and a bus.')
# ---- 1-09
F=Figure()
F.rect(150,2,64,178,r=12,fill='grey',sw=2.6);F.rect(174,180,16,34,fill='grey')
for y,c,a,b in((34,'#d7261e','red','stop'),(91,YEL,'yellow','wait'),(148,'#3a9a4b','green','go, if the road is clear')):
    F.circle(182,y,24,fill=c,w=2.4);T(F,134,y,a,anchor='end',bold=True,size=17);F.arrow(222,y,240,y);T(F,246,y,b if len(b)<9 else 'go, if the road\nis clear',anchor='start',bold=True,size=17)
fig('1-09',1,F,'The traffic light','A traffic light with three round lights. Red on top: stop. Yellow in the middle: wait. Green below: go, if the road is clear.')
F=Figure();x0=4
F.path('M4 60 L396 60 L396 172 L4 172 Z',fill='grey',stroke='none');F.line(4,60,396,60,w=2.6);F.line(4,172,396,172,w=2.6)
for i in range(6):F.path(f'M150 {66+i*18} L236 {66+i*18} L236 {76+i*18} L150 {76+i*18} Z',fill='white',w=1)
[F.rect(a,114,24,4,fill='white',sw=.8) for a in(12,56,100,252,296,340)]
F.icon('car',74,146,84)
with F.at(318,88,1,0,True):F.icon('car',0,0,84)
who(F,180,250,.72,dress='lred',hat='tie',arms=((-18,-40),(18,-34)));who(F,206,250,.5,shirt='lblue',hat='hair',arms=((-14,-46),(18,-34)))
F.arrow(236,190,236,30,stroke='red',w=3,dash=True) if 0 else F.arrow(193,170,193,34,stroke='red',w=3.4,dash=True)
T(F,193,18,'walk straight across',bold=True)
F.arrow(164,214,130,214,w=2.6);T(F,62,206,'1. look left');T(F,62,224,'3. look left again');F.arrow(232,214,266,214,w=2.6);T(F,322,214,'2. look right')
fig('1-09',2,F,'Crossing at the zebra crossing','A dark road with white stripes, the zebra crossing. A woman and a child stand at the edge and hold hands. They look left, right and left again. A broken arrow shows the way straight across.')
# ---- 3-02
F=Figure();R=grid(F,('light: torch','heat: fire','sound: radio','moving: car'),2,193,122)
x,g,l,t=R[0];bt.torch(F,x-22,t+52,1.15)
x,g,l,t=R[1];logs(F,x,g-2);F.icon('fire',x,g-38,58);[F.path(f'M{x+s*48} {g-20} Q{x+s*56} {g-32} {x+s*48} {g-44} Q{x+s*40} {g-56} {x+s*48} {g-68}',stroke='red',w=2.6) for s in(-1,1)]
x,g,l,t=R[2];radio(F,x-6,t+58,1.05);soundw(F,x+42,t+58);soundw(F,x-54,t+58,flip=-1)
x,g,l,t=R[3];F.line(l+16,g-4,l+177,g-4);F.icon('car',x+12,g-26,84);[F.line(x-72+q%2*8,g-46+q*11,x-42,g-46+q*11,w=2.4,stroke='blue') for q in range(4)]
fig('3-02',1,F,'What energy gives us','Four pictures. A torch gives light. A fire gives heat. A radio gives sound. A car moves.')
# ---- 3-04
F=Figure();R=grid(F,('wash and dry the cup','hang up the broom','cover the bucket','switch off the torch'),2,193,122)
x,g,l,t=R[0];F.icon('cup',x-34,t+52,58);F.path(f'M{x+20} {t+28} C{x+36} {t+18} {x+62} {t+34} {x+72} {t+26} L{x+70} {t+72} C{x+54} {t+80} {x+38} {t+64} {x+22} {t+74} Z',fill='lred');T(F,x+46,t+50,'cloth',halo=False);[F.icon('drop',x-a,t+b,15) for a,b in((74,34),(66,62))]
x,g,l,t=R[1];F.line(l+20,t+10,l+173,t+10,w=2) if 0 else None;F.circle(x,t+12,4,fill='ink');F.line(x,t+12,x,t+24,w=2.4);F.icon('broom',x,t+56,64)
x,g,l,t=R[2];F.icon('bucket',x,t+60,62);F.path(f'M{x-26} {t+44} C{x-20} {t+36} {x+20} {t+36} {x+26} {t+44} Z',fill='mgrey');F.circle(x,t+35,4,fill='mgrey',w=1.8)
x,g,l,t=R[3];bt.torch(F,x,t+52,1.15,on=False);T(F,x-14,t+20,'off',bold=True,color='red')
fig('3-04',2,F,'We care for our things','Four pictures: a clean cup and a cloth, a broom that hangs on a nail, a bucket with a cover and a torch that is switched off.')
# ---- 3-05
F=Figure();g=186;H=140
def kidw(x,arms):who(F,x,g,H/100,dress='lred',hat='',arms=arms);x0=x;F.path(f'M{x-15*1.4} {g-87*1.4} C{x-23} {g-138} {x+23} {g-138} {x+21} {g-87*1.4} C{x+12} {g-92*1.4} {x-12} {g-92*1.4} {x-21} {g-87*1.4} Z',fill='ink',w=1.4)
top=g-138
F.line(4,g,396,g,w=2.4);kidw(84,((-18,-36),(18,-36)))
F.line(136,top+2,136,g,stroke='blue',w=5);F.line(96,top+2,130,top+2,dash=True,w=1.4);T(F,146,g-66,'string:\nhead\nto floor',anchor='start')
L=g-top-2
cx=304;kidw(cx,((-L/2/1.4,-64),(L/2/1.4,-64)));F.line(cx-L/2,g-64*1.4-20,cx+L/2,g-64*1.4-20,stroke='blue',w=5) if 0 else None
F.line(cx-L/2,g-64*1.4+14,cx-23,g-64*1.4+14,stroke='blue',w=5);F.line(cx-23,g-64*1.4+14,cx+23,g-64*1.4+14,stroke='blue',w=5);F.line(cx+23,g-64*1.4+14,cx+L/2,g-64*1.4+14,stroke='blue',w=5)
T(F,84,g+16,'how tall',bold=True);T(F,cx,g+16,'the same string: arms wide',bold=True)
fig('3-05',1,F,'A string as long as Hauwa is tall','Left: Hauwa stands on the floor; a string goes from the top of her head down to the floor. Right: she stretches her arms wide; the same string goes from finger tip to finger tip.')
F=Figure();F.rect(14,14,372,96,r=3,fill='lred',sw=2.4);[F.line(14+q,14,14+q,110,w=1,stroke='red') for q in range(12,372,24)];T(F,200,32,'mat',bold=True)
w=372/5
for i in range(5):F.rect(14+i*w,46,w,48,fill='lblue',sw=2);F.line(14+i*w+7,46,14+i*w+7,94,w=1.2);T(F,14+(i+.5)*w,70,str(i+1),size=22,bold=True,halo=False)
T(F,200,128,'The mat is 5 books long.',bold=True)
fig('3-05',2,F,'How many books long is the mat?','Five exercise books of the same size lie end to end along a mat, from one end to the other. They are counted 1, 2, 3, 4, 5.')
# ---- 3-07
F=Figure()
for x,h,t in((68,9,"9 o'clock"),(200,1,"1 o'clock"),(332,6,"6 o'clock")):F.clock(h,0,x=x,y=66,r=60);T(F,x,144,t,bold=True,size=16)
fig('3-07',1,F,'Three clocks at the exact hour','Three clock faces. The long hand points to 12 on each. The short hand points to 9, to 1 and to 6.')
F=Figure();R=grid(F,('wall clock','watch','phone'),3,127,128)
x,g,l,t=R[0];y=t+53;F.circle(x,y,45,fill='white',w=4);[T(F,*pol(x,y,33,a),n,bold=True,size=16) for a,n in((90,'12'),(0,'3'),(270,'6'),(180,'9'))];[F.line(*pol(x,y,42,a),*pol(x,y,37,a),w=2) for a in range(0,360,30) if a%90];F.line(x,y,x,y-23,w=2.4);F.line(x,y,x-20,y,w=4);F.circle(x,y,3,fill='ink')
x,g,l,t=R[1];F.path(f'M{x-13} {t+4} L{x+13} {t+4} L{x+16} {t+32} L{x-16} {t+32} Z M{x-16} {t+72} L{x+16} {t+72} L{x+13} {t+101} L{x-13} {t+101} Z',fill='mred');F.circle(x,t+52,25,fill='white',w=3.4);[F.line(*pol(x,t+52,21,a),*pol(x,t+52,17,a),w=1.8) for a in range(0,360,30)];F.line(x,t+52,x,t+37,w=2);F.line(x,t+52,x-10,t+52,w=3)
x,g,l,t=R[2];F.rect(x-25,t+6,50,92,r=8,fill='grey');F.rect(x-20,t+15,40,70,fill='lblue',sw=1.6);T(F,x,t+46,'9:00',bold=True,halo=False,size=16);F.circle(x,t+91,2.6,fill='white',w=1.2)
fig('3-07',2,F,'Things that tell us the time',"A wall clock, a watch and a phone. All three show 9 o'clock.")
S.save()
