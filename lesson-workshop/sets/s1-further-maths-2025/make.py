"""s1-further-maths-2025: python3 make.py (can run again). Texts t1..t4.txt, figures below."""
import sys;D='/work/ln/tmp/s1-further-maths-2025/';sys.path[:0]=['/work/ln',D]
from y25 import Year,old
from txt import load
from fig import *
from math import *
Y=Year('s1-further-maths');K='s1-further-maths-2025-';O='s1-further-maths-'
Y.official('Indices; Logarithm; Surds; Trigonometry; Sets; Binary Operations; Logic; Sequence and Series; Functions; Inequalities; Equations; Binomial Expansion; Introduction to Operations Research I; Problem-Solving and Algorithms; Statistics I: Data Presentation; Statistics II: Central Tendency; Statistics III: Dispersion; Vectors; Kinematics; Flowcharts'.split('; '))
for o,t,w,c in [('1-01',1,1,'Sets'),('1-02',1,2,'Sets'),('1-03',1,3,'Binary Operations'),('1-04',1,4,'Binary Operations'),('1-05',1,5,'Indices'),('1-06',1,6,'Logarithm'),('1-07',1,7,'Surds'),('1-09',1,10,'Functions'),('1-10',1,11,'Functions'),
 ('2-01',2,1,'Functions'),('2-02',2,6,'Sequence and Series'),('2-03',2,7,'Sequence and Series'),('2-09',2,10,'Logic'),('2-08',3,6,'Trigonometry'),('3-03',3,7,'Vectors'),('3-05',3,8,'Vectors'),('3-06',3,3,'Statistics II: Central Tendency'),('3-07',3,4,'Statistics III: Dispersion')]:
    Y.keep(O+o,t,w,[c])
Y.keep(O+'2-06',2,3,['Inequalities','Introduction to Operations Research I'])
Y.adapt(O+'2-05',2,2,['Inequalities'],{'topic':'Inequalities','subtopic':'Inequalities with a modulus, quadratic inequalities and an unknown in the denominator',
 'objectives':[('3. solve an inequality with x in the denominator with a sign table\n4. avoid','3. solve a quadratic inequality and an inequality with x in the denominator with a sign table\n4. avoid')],
 'previous_knowledge':[('use intervals and know the modulus as a distance','use intervals, solve quadratic equations and know the modulus as a distance')],
 'presentation':[('''Common mistake: forgetting to turn the sign when dividing by a negative number.
''',''),('''In a workshop a rod must be 25 mm long; an error up to 0.2 mm is allowed: |x − 25| ≤ 0.2, so 24.8 ≤ x ≤ 25.2.
End of the first period.

Step 4: Unknown below. Example 6: (x + 1)/(x − 2) < 0. A fraction is negative when its two parts have different signs. The signs change at x = −1 and x = 2. Sign table:
part | x < −1 | −1 < x < 2 | x > 2
x + 1 | − | + | +
x − 2 | − | − | +
fraction | + | − | +
Solution: −1 < x < 2. Test x = 0: 1/(−2) is negative. Correct.
''','''End of the first period.

Step 4: Quadratic inequalities. Example 6: x² − 3x − 10 < 0. Factorise: (x + 2)(x − 5) < 0. A product is negative when its two factors have different signs. The signs change at x = −2 and x = 5. Sign table:
part | x < −2 | −2 < x < 5 | x > 5
x + 2 | − | + | +
x − 5 | − | − | +
product | + | − | +
Solution: −2 < x < 5. Test x = 0: −10 < 0, true.
Common mistake: x² > 9 answered by x > 3 only. It is x < −3 or x > 3.
'''),(' Test x = 0: −1 ≥ 3, false.',''),('|x + 1| > 4: x < −5 or x > 3\n',''),('Step 5: Bring all to one side. Example 7:','Step 5: Unknown below. A fraction has the same signs as a product. Bring all to one side. Example 7:'),
 ('Step 6: Pair work. Solve |3 − x| < 2 and (x − 3)/(x + 2) > 0. (1 < x < 5; x < −2 or x > 3.)','Step 6: Pair work. Solve |3 − x| < 2, x² + x − 6 ≥ 0 and (x − 3)/(x + 2) > 0. (1 < x < 5; x ≤ −3 or x ≥ 2; x < −2 or x > 3.)'),
 ('Common mistake: writing 3 < x < −5. No number is greater than 3 and less than −5.\n',''),('Signs change at 4 and at 1. Between them both parts are positive. Outside, one is negative.\n',''),
 ('Fraction: bring all to one side','Quadratic: bring all to one side, factorise, make a sign table.\nx² − 3x − 10 < 0: (x + 2)(x − 5) < 0, so −2 < x < 5\nFraction: bring all to one side')],
 'evaluation':[('6. Solve (x − 5)/(x + 3) < 0.','6. Solve x² − 2x − 15 < 0.'),('6. −3 < x < 5','6. (x + 3)(x − 5) < 0, so −3 < x < 5')],
 'assignment':[('4. A loaf of bread','4. Solve 2x² + 5x − 3 ≥ 0.\n5. A loaf of bread'),('4. 485 ≤ m ≤ 515; 490 and 515','4. (2x − 1)(x + 3) ≥ 0: x ≤ −3 or x ≥ 1/2\n5. 485 ≤ m ≤ 515; 490 and 515')]})
Y.adapt(O+'2-07',3,5,['Trigonometry'],{'topic':'Trigonometry','subtopic':'A short history; radians; exact values from 0° to 360°; secant, cosecant and cotangent',
 'presentation':[('Step 2: Exact values, quickly. Draw','''Step 2: Exact values, quickly. Trigonometry means measuring triangles. More than 2,000 years ago Greek astronomers made tables of chords to calculate the places of stars; scholars in India turned the chord into the sine; scholars of the Islamic world worked with all six ratios. Some values need no table at all, only Pythagoras. Draw'''),
 ('Common mistake: measuring the related angle from the y-axis.\n',''),('\nsin 120° = √3/2; cos 225° = −1/√2; tan 330° = −1/√3',''),
 ('Step 6: Calling game. You call an angle in radians; one half of the class gives the degrees, the other the sine. (π/6, 3π/2, 5π/4, π.)','Step 6: Calling game. You call an angle in radians, the class gives the degrees and the sine. (π/6, 3π/2, 5π/4, π.)')]})
for m in '1234':load(Y,D+f't{m}.txt')
# figures of the joined lesson: steps of a study from 3-09, break-even graph from 3-10 as figure 2
_,f9,_=old(O+'3-09');n9=old(O+'3-09')[0]['figures'][0];n10=old(O+'3-10')[0]['figures'][0]
Y.save()
S=Set('s1-further-maths-2025')
def add(i,n,F,t,a):S.add(K+i,n,F,t,a)
add('2-04',2,f9[O+'3-10-1'],n10['title'],n10['alt']);add('2-04',1,f9[O+'3-09-1'],n9['title'],n9['alt'])
# 1-09 line and curve
F=Figure();A=F.axes((-1,5),(-2,8),1,1,h=330,edge='xy')
A.plot(lambda x:x*x-4*x+5,-.6,4.6,name='y = x² − 4x + 5',at=4.35) if 0 else A.plot(lambda x:x*x-4*x+5,-.64,4.64)
A.plot(lambda x:x+1,-1,5,stroke='blue');A.plot(lambda x:x-1.25,-.7,5,stroke='red',dash=True)
A.point(1,2,'(1, 2)','w');A.point(4,5,'(4, 5)','w');A.point(2.5,1.25,'(5/2, 5/4)','se')
A.text(1.95,7.45,'y = x² − 4x + 5');A.text(2.6,4.5,'y = x + 1',color='blue');A.text(3.6,.55-1.2,'y = x − 5/4',color='red')
add('1-09',1,F,'Two points, one point, no point','The curve y = x² − 4x + 5. The line y = x + 1 cuts it at (1, 2) and (4, 5). The broken line y = x − 5/4 lies lower and touches it at one point, (5/2, 5/4).')
# 2-06 Pascal
F=Figure();from math import comb
for n in range(7):
    for r in range(n+1):
        x=200+(2*r-n)*27;y=22+n*40
        if n<6:
            for dx in(-27,27):F.line(x,y,x+dx,y+40,stroke='grey',w=1.4)
for n in range(7):
    F.text(18,22+n*40,'n = %d'%n,anchor='start',size=13) if 0 else None
    for r in range(n+1):
        x=200+(2*r-n)*27;y=22+n*40;hot=(n,r) in((3,1),(3,2),(4,2))
        F.circle(x,y,14,fill='lblue' if hot else 'white',w=2.4 if hot else 1.4);F.text(x,y,str(comb(n,r)),halo=False,size=14)
    if n:F.text(6,22+n*40,'row %d'%n,anchor='start',size=13) if n<5 else F.text(6,22+n*40-0,'%d'%n,anchor='start',size=13)
add('2-08',1,F,"Streets and Pascal's triangle",'A net of streets that widens downwards. At each corner stands the number of ways that lead there, rows 1; 1 1; 1 2 1; 1 3 3 1; 1 4 6 4 1; 1 5 10 10 5 1; 1 6 15 20 15 6 1. The two 3s and the 6 below them are marked.')
# 2-07 series
F=Figure();A=F.axes((-1,1),(0,6),.5,1,h=290,edge='xy',xlabel='x',ylabel='y')
A.plot(lambda x:1/(1-x),-1,.833);A.plot(lambda x:1+x+x*x,-1,1,stroke='red',dash=True);A.point(0,1,'(0, 1)','se')
A.text(.42,4.6,'y = 1/(1 − x)');A.text(.5,.9,'broken:\ny = 1 + x + x²',color='red')
add('2-09',1,F,'A curve and three terms of its series','The curve y = 1/(1 − x) and the broken parabola y = 1 + x + x². They run together near x = 0. Towards x = 1 the curve climbs beyond every bound while the parabola only reaches 3.')
# 2-09 truth table
I=lambda a,b:(not a) or b
R=[['p','q','r','p ⇒ q','q ⇒ r','both','p ⇒ r','whole']]
for p in(1,0):
    for q in(1,0):
        for r in(1,0):
            v=[p,q,r,I(p,q),I(q,r),I(p,q) and I(q,r),I(p,r)];v.append(I(v[5],v[6]));R.append(['T' if z else 'F' for z in v])
assert all(z[7]=='T' for z in R[1:])
F=Figure();F.table(R,widths=[1,1,1,1.7,1.7,1.5,1.7,1.7],size=14,fills={(i,7):'lblue' for i in range(1,9)})
add('2-11',1,F,'Truth table with three statements','Table with eight lines for p, q, r. Columns p ⇒ q, q ⇒ r, both together, p ⇒ r and the whole statement. The last column has T in all eight lines.')
# 3-03 cross product
F=Figure();O0=(130,220);a=(150,24);b=(62,-60);P=O0;Q=(P[0]+a[0],P[1]+a[1]);R_=(P[0]+b[0],P[1]+b[1]);T=(Q[0]+b[0],Q[1]+b[1])
F.polygon([P,Q,T,R_],fill='lblue',w=1.4);F.arrow(*P,*Q,w=3);F.arrow(*P,*R_,w=3);F.arrow(*P,130,50,w=3,stroke='red');F.arrow(*P,130,345,w=2.2,stroke='red',dash=True)
F.text(206,250,'a',bold=True);F.text(150,176,'b',bold=True);F.text(100,60,'a × b',color='red',bold=True);F.text(166,338,'b × a',color='red')
F.text(246,196,'area\n= |a × b|',halo=False);F.arc(130,220,40,-9,44,w=1.6);F.text(182,212,'θ')
F.polyline([(130,200),(144,186.5),(144,206.5)],w=1.4);F.polyline([(130,200),(150,203.2),(150,223.2)],w=1.4)
add('3-09',1,F,'The cross product stands on the plane of a and b','A parallelogram with the sides a and b lies flat. From the common corner the arrow a × b points straight up, perpendicular to both; b × a points straight down. The area of the parallelogram is the length of a × b.')
# 3-04 bus graph
F=Figure();A=F.axes((0,90),(0,20),10,4,h=210,edge='xy',xlabel='Time (s)',ylabel='Velocity (m/s)')
A.poly([(0,0),(20,16),(20,0)],fill='lgrey');A.poly([(20,0),(20,16),(80,16),(80,0)],fill='lblue');A.poly([(80,0),(80,16),(90,0)],fill='lgrey')
A.join([(0,0),(20,16),(80,16),(90,0)]);A.text(13,4,'160 m');A.text(50,8,'960 m');A.text(83.5,3.2,'80 m',)
add('3-10',1,F,'Velocity-time graph between two bus stops','The velocity rises from 0 to 16 m/s at 20 s, stays at 16 m/s until 80 s and falls to 0 at 90 s. The three areas are 160 m, 960 m and 80 m.')
# 3-05 river
F=Figure();F.rect(20,60,360,190,fill='lblue',sw=0,stroke='none');F.line(20,60,380,60,w=3);F.line(20,250,380,250,w=3)
k=44;P=(210,250);U=(210-3*k,250-4*k);F.arrow(*P,*U,w=3);F.arrow(*U,210,74,w=3,stroke='blue');F.arrow(210,250,210,76,w=3,stroke='red')
F.text(118,186,'canoe\n5 km/h');F.text(150,90,'river 3 km/h',color='blue');F.text(256,170,'path of the\ncanoe\n4 km/h',color='red');F.arc(210,250,52,90,126.87,w=1.6);F.text(186,184,'θ')
F.text(200,40,'opposite bank');F.text(210,268,'start');F.arrow(300,226,350,226,stroke='blue');F.text(325,208,'current',color='blue',size=13)
add('3-11',1,F,'Straight across the river','Seen from above. The canoe points upstream, 36.9° away from the straight line, with 5 km/h. The river carries it 3 km/h to the side. Together it moves straight across with 4 km/h.')
F=Figure();s=190;x0=60;y0=40
F.rect(10,y0,50,s*1.25,fill='lgrey');F.line(10,y0+s*1.25,390,y0+s*1.25,w=3);t=[i*.1 for i in range(6)]
F.curve([(x0+s*3*i*.05,y0+s*5*(i*.05)**2) for i in range(11)],stroke='grey',w=1.4)
for u in t:
    y=y0+s*5*u*u-0;F.circle(x0+s*3*u,y,6,fill='mblue');F.circle(x0,y,6,fill='white')
    if u:F.line(x0+7,y,x0+s*3*u-7,y,dash=True,w=1,stroke='grey')
F.dim((x0,y0+s*1.25+4),(x0+s*1.5,y0+s*1.25+4),'1.5 m',off=16);F.text(35,150,'1.25 m',rot=90,halo=False)
F.text(262,70,'a picture every\n0.1 s');F.text(110,20,'3 m/s');F.arrow(140,20,176,20)
add('3-11',2,F,'Two coins fall equally fast','A table 1.25 m high. One coin drops beside it, the other flies off at 3 m/s. Six pictures, one every 0.1 s, show both at the same height each time. The second lands 1.5 m from the table.')
# 3-06 histogram, ogive
F=Figure();A=F.axes((0,80),(0,2),10,.2,h=250,edge='xy',xlabel='Waiting time (minutes)',ylabel='Patients per minute')
B=[(0,10,6),(10,20,14),(20,30,18),(30,50,16),(50,80,6)]
for l,u,f in B:
    h=f/(u-l);A.poly([(l,0),(l,h),(u,h),(u,0)],fill='lblue');A.text((l+u)/2,h/2,str(f))
add('3-02',1,F,'Histogram with unequal classes','Bars from 0 to 10, 10 to 20, 20 to 30, 30 to 50 and 50 to 80 minutes with the heights 0.6, 1.4, 1.8, 0.8 and 0.2 patients per minute. The number of patients, 6, 14, 18, 16, 6, stands in each bar.')
F=Figure();A=F.axes((0,80),(0,60),10,10,h=250,edge='xy',xlabel='Waiting time (minutes)',ylabel='Patients so far')
A.join([(0,0),(10,6),(20,20),(30,38),(50,54),(80,60)]);med=20+100/18
for x,y in((med,30),(40,46)):
    A.line((0,y),(x,y),dash=True,stroke='red');A.line((x,y),(x,0),dash=True,stroke='red')
A.text(33,14,'median\n25.6',color='red');A.text(48,42,'46 at 40',color='red')
add('3-02',2,F,'Ogive of the waiting times','Points (0, 0), (10, 6), (20, 20), (30, 38), (50, 54), (80, 60) joined by lines. Broken lines lead from 30 patients to 25.6 minutes and from 40 minutes to 46 patients.')
# 3-09 flow charts
F=Figure();F.flowchart({'s':('oval','Start',0,0),'i':('io','Input a, b, c',0,1),'d':('box','D = b² − 4ac',0,2),'q':('diamond','D > 0?',0,3),'t':('io','two different\nreal roots',1,3),'z':('diamond','D = 0?',0,4),'e':('io','equal roots',1,4),'n':('io','no real roots',0,5),'x':('oval','Stop',0,6)},['s i','i d','d q','q t Yes','q z No','z e Yes','z n No','n x','e x','t x right'])
add('3-01',1,F,'Flow chart: what kind of roots?','Start, input a, b, c, work out D. First question D > 0: yes leads to the output two different real roots. No leads to the question D = 0: yes, equal roots; no, no real roots. All ways end at stop.')
F=Figure();F.flowchart({'s':('oval','Start',0,0),'i':('box','P = 50,000\nn = 0',0,1),'q':('diamond','P < 80,000?',0,2),'w':('box','P = P × 1.1\nn = n + 1',0,3),'o':('io','Output n',1,2),'x':('oval','Stop',1,3)},['s i','i q','q w Yes','w q left','q o No','o x'])
add('3-01',2,F,'Flow chart with a loop: savings','Start, P = 50,000 and n = 0, then the question P < 80,000. Yes: P is multiplied by 1.1, n grows by 1, and an arrow leads back to the question. No: output n, stop.')
# 3-11 networks
F=Figure();N={'A':(40,150),'B':(130,60),'C':(130,240),'D':(260,60),'E':(260,240),'F':(360,150)}
E=[('A','B',4),('A','C',2),('C','B',1),('B','D',5),('C','D',8),('C','E',10),('D','E',2),('D','F',6),('E','F',3)];best={('A','C'),('C','B'),('B','D'),('D','E'),('E','F')}
for a,b,w in E:
    F.line(*N[a],*N[b],w=4.6 if (a,b) in best else 1.8,stroke='blue' if (a,b) in best else 'ink')
for a,b,w in E:
    P,Q=N[a],N[b];t=.38 if (a,b)==('C','D') else .5;m=mid(P,Q,t);d=dist(P,Q);F.circle(m[0],m[1],11,fill='white',stroke='none',w=0);F.text(m[0],m[1],str(w),halo=False,bold=True)
for a,(x,y) in N.items():F.circle(x,y,16,fill='lgrey');F.text(x,y,a,halo=False,bold=True)
F.text(200,284,'thick: shortest route from A to F')
add('2-05',1,F,'Six villages and the roads in km','Nodes A to F. Roads: A to B 4, A to C 2, C to B 1, B to D 5, C to D 8, C to E 10, D to E 2, D to F 6, E to F 3. The route A, C, B, D, E, F is thick.')
F=Figure();X={'A':(20,40),'C':(118,40),'D':(216,40),'B':(118,150),'E':(314,95)};L={'A':(3,3),'B':(6,6),'C':(2,5),'D':(4,9),'E':(1,10)}
def bx(k):x,y=X[k];return x,y,66,56
for a,b,c in(('A','C',1),('C','D',1),('D','E',1),('B','E',0)):
    x,y,w,h=bx(a);u,v,_,_=bx(b);F.arrow(x+w,y+h/2,u-1,v+h/2+(0 if v==y else (-10 if a=='D' else 10)),w=4 if c else 2,stroke='red' if c else 'ink')
for k in X:
    x,y,w,h=bx(k);F.rect(x,y,w,h,fill='lgrey' if k!='B' else 'white');F.text(x+w/2,y+15,k,bold=True,halo=False);F.text(x+w/2,y+38,'%d d | %d'%L[k],halo=False,size=14)
F.text(200,16,'in each box: own time | earliest finish');F.text(200,232,'thick arrows: the critical path A, C, D, E')
add('2-05',2,F,'Network of the sports day','Five boxes with own time and earliest finish: A 3 days, day 3; C 2, day 5; D 4, day 9; B 6, day 6; E 1, day 10. Thick arrows join A, C, D and E; a thin arrow leads from B to E.')
S.save()
