from fig import *
K='p5-maths-2025-';S=Set('p5-maths-2025')
# 1-02 balances
F=Figure()
def bal(cx,l,r,t):
    a=radians(t);dx,dy=58*cos(a),58*sin(a);y=50
    F.line(cx,20,cx,y,w=3);F.line(cx,150,cx,y,w=3) if 0 else None
    L=(cx-dx,y+dy);R=(cx+dx,y-dy);F.line(*L,*R,w=4);F.dot(cx,y)
    for P,w,f in((L,l,'lblue'),(R,r,'lred')):
        F.line(P[0],P[1],P[0]-27,P[1]+44);F.line(P[0],P[1],P[0]+27,P[1]+44)
        F.rect(P[0]-30,P[1]+44,60,26,r=4,fill=f);F.text(P[0],P[1]+57,w,halo=False)
bal(100,'6 × 9','50 + 4',0);bal(302,'7 × 8','54',9)
F.text(100,150,'54 and 54: level');F.text(300,150,'56 and 54: not level')
F.text(100,174,'6 × 9 = 50 + 4',bold=True);F.text(300,174,'7 × 8 ≠ 54',bold=True)
S.add(K+'1-02',1,F,'Equal and not equal on a balance','Two balances. Left: 6 times 9 and 50 plus 4 weigh the same, the beam is level, 6 × 9 = 50 + 4. Right: 7 times 8 is heavier than 54, the beam hangs down on the left, 7 × 8 ≠ 54.')
F=Figure();f=F.numberline(480,520,10,y=70,minor=5)
F.rect(f(490),58,f(510)-f(490),24,fill='mblue',sw=2);F.line(f(500),52,f(500),88,w=3)
F.text(f(500),40,'good: 490 g to 510 g',bold=True);F.text(f(484),44,'too light');F.text(f(516),44,'too heavy')
F.arrow(f(500),116,f(490),116);F.arrow(f(500),116,f(510),116);F.line(f(500),108,f(500),124);F.text(f(495),130,'− 10');F.text(f(505),130,'+ 10');F.text(200,152,'500 g ± 10 g')
S.add(K+'1-02',2,F,'500 g ± 10 g on a number line','A number line from 480 to 520. The part from 490 to 510 is marked as good; on the left of it is too light, on the right too heavy. Arrows from 500 show minus 10 and plus 10.')
# 1-03 sieve to 100
F=Figure();c=36;PR=[n for n in range(2,101) if all(n%d for d in range(2,n))];assert len(PR)==25
for k in range(100):
    n=k+1;a,b_=20+(k%10)*c,10+(k//10)*30;F.rect(a,b_,c,30,fill='lblue' if n in PR else 'none',sw=1.1)
    F.text(a+c/2,b_+15,str(n),bold=n in PR,halo=False)
    if n in PR:F.circle(a+c/2,b_+15,13.5,stroke='red',w=2.2)
    else:F.line(a+5,b_+26,a+c-5,b_+4,w=1.2,stroke='grey')
F.text(200,328,'ring: prime number        line: crossed out')
S.add(K+'1-03',1,F,'The sieve up to 100','The numbers 1 to 100 in ten rows. The twenty-five prime numbers have a ring, all other numbers are crossed out.')
# 1-11
F=Figure();cw=46;x0=16
G=[('millions',2,'mgreen'),('thousands',3,'mblue'),('ones',3,'mred')];dg='27405316';hd=['TM','M','HTh','TTh','Th','H','T','U'];x=x0;k=0
for t,n,f in G:
    F.rect(x,12,n*cw,28,fill=f);F.text(x+n*cw/2,26,t,bold=True,halo=False)
    for j in range(n):
        F.rect(x+j*cw,40,cw,28,fill='lgrey');F.text(x+(j+.5)*cw,54,hd[k],halo=False);F.rect(x+j*cw,68,cw,38);F.text(x+(j+.5)*cw,87,dg[k],size=20,bold=True);k+=1
    if x>x0:F.line(x,8,x,110,w=4)
    x+=n*cw
F.text(x0+cw,122,'27 million');F.text(x0+3.5*cw,122,'405 thousand');F.text(x0+6.5*cw,122,'316');F.text(200,150,'27,405,316',size=20,bold=True)
S.add(K+'1-11',1,F,'27,405,316 in three groups','A place value chart. Under millions stand 2 and 7, under thousands 4, 0 and 5, under ones 3, 1 and 6. Thick lines mark the places of the commas.')
F=Figure();f=F.numberline(3,4,1,labels=['3 million','4 million'],minor=10,y=70,x=38,w=322)
F.arrow(f(3.4),26,f(3.4),62,stroke='red',w=3);F.text(f(3.4),14,'3.4 million = 3,400,000',bold=True)
F.brace(f(3.7),f(3.8),56,'one step: 100,000',up=True)
S.add(K+'1-11',2,F,'3.4 million on a number line','A line from 3 million to 4 million in ten steps of 100,000. An arrow points to the fourth step, 3.4 million, 3,400,000.')
# 2-06
F=Figure();F.text(200,14,'Account of Mrs Etim (made up)',bold=True)
F.table([['What?','In (₦)','Out (₦)','Balance (₦)'],['at the start','','','52,000'],['deposit','16,500','','68,500'],['transfer','','9,000','59,500'],['charge','','50','59,450'],['card payment','','7,450','52,000']],y=28,widths=[1.4,1,1,1.3])
S.add(K+'2-06',1,F,'The record of an account','A table with money in, money out and balance. Start 52,000 naira; deposit 16,500 in, balance 68,500; transfer 9,000 out, 59,500; charge 50 out, 59,450; card payment 7,450 out, 52,000.')
F=Figure()
# terminal
F.rect(40,60,110,150,r=10,fill='lgrey');F.rect(54,74,82,34,fill='white');F.text(95,91,'₦8,450',halo=False,bold=True)
for r in range(4):
    for q in range(3):F.rect(57+q*28,118+r*20,20,14,r=3,fill='white',sw=1.4)
F.rect(62,204,66,40,r=5,fill='mblue');F.text(95,228,'card',halo=False);F.path('M62 40 L62 60 L128 60 L128 40',w=2)
F.text(95,20,'POS terminal',bold=True)
F.rect(196,30,190,196,fill='white');F.text(291,48,'RECEIPT',bold=True)
for y,a,b_ in((78,'2 × ₦2,350','4,700'),(104,'3 × ₦850','2,550'),(130,'1 × ₦1,200','1,200')):F.text(208,y,a,anchor='start');F.text(374,y,b_,anchor='end')
F.line(208,146,374,146);F.text(208,166,'Total (₦)',anchor='start',bold=True);F.text(374,166,'8,450',anchor='end',bold=True)
F.text(291,200,'paid by card');F.text(291,16,'what comes out of it')
S.add(K+'2-06',2,F,'A card machine and its receipt','Left a POS terminal with the amount 8,450 naira, keys and a card in the slot. Right the receipt: 2 times 2,350 is 4,700; 3 times 850 is 2,550; 1 times 1,200 is 1,200; total 8,450, paid by card.')
# 2-07 double scale
F=Figure();x=lambda v:40+v*64
F.line(x(0),70,x(5),70,w=3)
for v in range(6):
    F.line(x(v),60,x(v),80);F.text(x(v),44,str(v),bold=True);F.text(x(v),96,num(v*1400))
F.text(200,20,'dollars',color='blue',bold=True);F.text(200,120,'naira',color='red',bold=True)
F.text(200,146,'to naira: × 1,400        to dollars: ÷ 1,400')
S.add(K+'2-07',1,F,'A line with two scales','One line. Above it the dollars 0 to 5, below it the naira: 0, 1,400, 2,800, 4,200, 5,600 and 7,000. The rate of 1,400 naira for a dollar is invented.')
# 3-02
F=Figure();s=62
def reg(n,cx,base,name):
    r=s/2/sin(pi/n);cy=base-r*cos(pi/n);P=[pol(cx,cy,r,-90+180/n+360*k/n) for k in range(n)]
    F.polygon(P,fill='lblue')
    for k in range(n):F.equal(P[k],P[(k+1)%n])
    F.text(cx,base+14,'6 cm');F.text(cx,base+42,name)
reg(3,95,84,'equilateral triangle\n3 sides');reg(4,300,84,'square\n4 sides');reg(5,95,272,'regular pentagon\n5 sides');reg(6,300,272,'regular hexagon\n6 sides')
S.add(K+'3-02',1,F,'Four regular shapes','An equilateral triangle, a square, a regular pentagon and a regular hexagon. All sides are 6 cm long and have a small stroke.')
F=Figure();C=(200,124);r=100;F.circle(*C,r,w=2.6);P=[pol(*C,r,60*k) for k in range(6)];F.polygon(P,fill='lblue')
F.line(*P[3],*P[0],dash=True);F.dot(*C);F.line(*C,*P[1],w=2.4,stroke='red')
F.text(232,74,'7 cm',color='red') if 0 else F.side(C,P[1],'14 cm')
F.text(200,140,'diameter 28 cm');F.text(200,26,'7 cm') if 0 else F.text(200,52,'14 cm');F.text(346,40,'way along the\ncircle: 88 cm');F.text(52,214,'round the\nhexagon: 84 cm')
S.add(K+'3-02',2,F,'A hexagon in a circle','A circle with a radius of 14 cm and a regular hexagon inside with sides of 14 cm. The way round the hexagon is 84 cm, the way along the circle is a little longer, 88 cm.')
F=Figure();F.path('M80 150 L320 150',w=3);F.arc(200,150,120,0,180,w=3);F.line(200,150,*pol(200,150,120,90));F.line(200,150,*pol(200,150,120,45));F.line(200,150,*pol(200,150,120,135))
F.dim((80,150),(320,150),'140 cm',off=18);F.text(342,60,'curved part:\n220 cm')
S.add(K+'3-02',3,F,'A window in the form of a half circle','A half circle with a straight side of 140 cm. The curved part is 220 cm long.')
# 3-09
F=Figure();x=lambda h:30+h*136
F.arrow(x(0),80,x(2.62),80,w=3)
for h,a,b_ in((0,'0 h','0 km'),(.5,'1/2 h','15 km'),(1,'1 h','30 km'),(1.5,'1 1/2 h','45 km'),(2,'2 h','60 km'),(2.5,'2 1/2 h','75 km')):
    F.line(x(h),70,x(h),90);F.text(x(h),56,a);F.text(x(h),106,b_,bold=True)
F.text(200,22,'keke, 30 km/h');F.text(60,134,'time above, distance below',anchor='start')
S.add(K+'3-09',1,F,'Two and a half hours at 30 km/h','A line with time above and distance below: half an hour 15 km, 1 hour 30 km, one and a half hours 45 km, 2 hours 60 km, two and a half hours 75 km.')
# 3-11 ball in tin
F=Figure();cx,cy,r=200,128,80;e=16
F.path(f'M{cx-r} {cy-r} L{cx-r} {cy+r}');F.path(f'M{cx+r} {cy-r} L{cx+r} {cy+r}')
F.ellipse(cx,cy-r,r,e);F.path(f'M{cx-r} {cy+r} C{cx-r} {cy+r+e*1.33} {cx+r} {cy+r+e*1.33} {cx+r} {cy+r}');F.path(f'M{cx-r} {cy+r} C{cx-r} {cy+r-e*1.33} {cx+r} {cy+r-e*1.33} {cx+r} {cy+r}',dash=True)
F.circle(cx,cy,r-1,fill='lblue');F.ellipse(cx,cy,r-1,e,dash=True);F.dot(cx,cy);F.line(cx,cy,cx+r-1,cy,w=2.4,stroke='red');F.text(cx+40,cy+30,'r',bold=True);F.line(cx+40,cy+22,cx+40,cy+3,w=1)
F.dim((cx+r,cy+r),(cx+r,cy-r),'2 × r',off=20);F.label('ball: 2/3\nof the space',cx-50,cy+20,64,cy+10);F.text(200,240,'The tin is as wide and as high as the ball.')
S.add(K+'3-11',3,F,'A ball in a tin','A ball with radius r stands in a tin that is as wide and as high as the ball, 2 times r. The ball takes up two thirds of the space.')
S.save()
