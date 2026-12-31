import sys,math;sys.path.insert(0,'/work/ln')
from fig import *
ID='s1-catering-craft-practice-2025-';S=Set('s1-catering-craft-practice-2025')
def add(i,n,F,t,a):S.add(ID+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def box(F,x,y,w,h,t,fill='lblue',**k):F.rect(x,y,w,h,r=6,fill=fill,sw=1.8);T(F,x+w/2,y+h/2,t,halo=False,**k)
# 1-11 box
F=Figure()
F.rect(86,8,228,74,r=8,fill='mgreen',sw=2.4);F.rect(194,22,12,46,fill='white',stroke='white');F.rect(177,39,46,12,fill='white',stroke='white')
F.rect(86,82,228,176,r=6,fill='lgreen',sw=2.4);F.line(200,82,200,258,w=1.6);F.line(86,140,314,140,w=1.6);F.line(86,200,314,200,w=1.6)
# gloves
F.path('M128 132 L128 112 L120 104 L124 100 L132 106 L132 92 L137 92 L138 104 L140 90 L145 90 L145 104 L149 93 L153 94 L152 106 L157 99 L161 102 L154 118 L154 132 Z',fill='mblue',w=1.6)
F.rect(232,94,50,34,r=2,fill='white',sw=1.6)
for k in range(1,6):F.line(232+k*8.3,94,232+k*8.3,128,w=.7)
for k in range(1,4):F.line(232,94+k*8.5,282,94+k*8.5,w=.7)
F.circle(130,170,17,fill='white',w=1.8);F.circle(130,170,6,fill='lgrey',w=1.4);F.path('M130 187 L172 187 L172 179 L146 178',fill='white',w=1.6)
with F.at(256,170,1,-20):F.rect(-28,-9,56,18,r=9,fill='mblue',sw=1.6);F.rect(-9,-9,18,18,fill='white',sw=1.2)
F.tool('scissors',126,230,40);F.line(158,212,170,248,w=2.4);F.line(164,210,170,248,w=2.4)
F.path('M224 248 L286 248 L255 212 Z',fill='white',w=1.8)
F.label('gloves',122,116,68,112);F.label('gauze',280,110,330,108);F.label('bandage',114,170,68,170);F.label('blue plaster',282,164,328,168);F.label('scissors,\ntweezers',112,232,68,230);F.label('triangular\ncloth',282,240,328,230)
F.rect(100,276,40,52,r=5,fill='lblue',sw=1.8);F.rect(112,266,16,12,fill='grey',sw=1.4);T(F,176,304,'water for\nthe eyes',anchor='middle')
F.rect(222,270,120,64,r=3,fill='white',sw=1.8);T(F,282,285,'112',bold=True,halo=False);T(F,282,303,'clinic, driver',halo=False);T(F,282,321,'pencil',halo=False)
add('1-11',1,F,'A first aid box for the kitchen','An open green box with a white cross. In its fields lie gloves, gauze, a bandage, a blue plaster, scissors with tweezers and a triangular cloth. Beside it a bottle of water for the eyes and a card with the number 112, clinic and driver.')
# 2-09 three ways
F=Figure()
G=[('By place in the meal','starter, main dish,\nside dish, sweet, snack','side dish','lblue','mblue'),('By main part','grain, tuber, soup, stew, meat,\nfish, egg, bean, pasta, salad','bean dish','lgreen','mgreen'),('By origin','local or foreign','local dish','lred','mred')]
T(F,122,14,'Way of grouping',bold=True);T(F,322,14,'Example: moin-moin',bold=True)
for k,(a,b,c,f,m) in enumerate(G):
    y=30+k*78;F.rect(6,y,238,66,r=6,fill=f,sw=1.8);T(F,125,y+14,a,bold=True,halo=False);T(F,125,y+43,b,halo=False)
    F.arrow(244,y+33,274,y+33,w=2.2);box(F,276,y+13,116,40,c,m,bold=True)
add('2-09',1,F,'Three ways to group dishes','Three boxes: by place in the meal (starter, main dish, side dish, sweet, snack), by main part (grain, tuber, soup, stew, meat, fish, egg, bean, pasta, salad), by origin (local or foreign). Arrows show where moin-moin belongs: side dish, bean dish, local dish.')
# 2-10 plate as clock
F=Figure();cx,cy=200,158
F.circle(cx,cy,128,fill='white',w=2.6);F.circle(cx,cy,96,fill='none',w=1.4,stroke='grey')
for h in range(1,13):
    a=math.radians(90-h*30);T(F,cx+112*math.cos(a),cy-112*math.sin(a),str(h),bold=h in(6,),color='ink' if h%3==0 else 'grey')
# staple at 10-11, vegetable at 2, fish at 6
F.path('M140 140 C132 104 160 84 186 92 C202 102 200 132 188 148 C170 156 150 154 140 140 Z',fill='#f3ead0',w=1.8)
for x,y in((156,112),(172,104),(170,126),(154,132),(184,120),(184,138)):F.ellipse(x,y,5,2.4,fill='white',rot=x,w=1)
F.path('M212 140 C206 108 228 88 250 98 C272 112 268 140 248 150 C232 156 218 152 212 140 Z',fill='mgreen',w=1.8);F.line(222,136,248,108,w=1.2);F.line(236,146,258,120,w=1.2)
F.path('M132 176 C160 156 240 156 262 178 C240 170 168 172 132 176 Z',fill='mred',w=1.6)
F.path('M136 206 C160 176 222 176 246 204 L270 188 L268 226 L246 212 C222 240 160 240 136 206 Z',fill='mgrey',w=2);F.circle(154,202,3,fill='ink');F.path('M172 190 C178 200 178 212 172 222',w=1.4)
F.circle(214,206,11,fill='#f4d66a',w=1.6)
for k in range(6):
    a=math.radians(k*60);F.line(214,206,214+10*math.cos(a),206+10*math.sin(a),w=1)
F.label('staple',146,112,54,34);F.label('vegetable',258,112,340,34);F.label('sauce',136,175,50,250);F.label('centre: fish',262,214,328,300);F.label('garnish: lime',210,214,96,306)
T(F,200,322,'6 = side of the guest')
add('2-10',1,F,'A plate read like a clock','A round plate with the numbers of a clock. The fish, the centre of the dish, lies towards six o’clock at the side of the guest with a slice of lime on it. Rice lies at ten, green vegetable at two, a band of sauce between them. The rim is free.'.replace('’','\''))
# 3-05
F=Figure();cx,cy=200,176
Q=['Who eats?','What for?','Season,\nmarket?','How many\ncooks?','Which stove\nand oven?','How much\nmoney?','How much\ntime?','How is it\nserved?']
P=[(66,30),(200,30),(334,30),(334,176),(334,322),(200,322),(66,322),(66,176)]
for (x,y),q in zip(P,Q):
    d=math.hypot(cx-x,cy-y);ux,uy=(cx-x)/d,(cy-y)/d
    F.arrow(x+ux*(62 if y==176 else 34 if x==200 else 46),y+uy*(62 if y==176 else 34 if x==200 else 46),cx-ux*(62 if y==176 else 40 if x==200 else 62),cy-uy*(62 if y==176 else 40 if x==200 else 62),w=2.2)
    box(F,x-58,y-24,116,48,q,'lblue')
F.rect(142,140,116,72,r=8,fill='mred',sw=2.2);T(F,200,176,'MENU\nof the week',bold=True,halo=False)
add('3-05',1,F,'Eight questions before the menu is written','The menu of the week in the middle; eight boxes with arrows to it: who eats, what for, season and market, how many cooks, which stove and oven, how much money, how much time, how is it served.')
# 3-09 way of an order
F=Figure()
R=[('1','Waiter types the order','table 6: 2 abacha','lblue'),('2','Kitchen screen','order 12:14, one without fish','lred'),('3','Stock list','cassava and oil for 2 taken off','lgreen'),('4','Bill','adds up by itself','lblue'),('5','Office','sales of the day at night','lgrey')]
for k,(n,a,b,f) in enumerate(R):
    y=6+k*62;F.rect(50,y,300,46,r=6,fill=f,sw=1.8);T(F,72,y+23,n,bold=True,size=20,halo=False);T(F,214,y+14,a,bold=True,halo=False);T(F,214,y+33,b,halo=False)
    if k<4:F.arrow(200,y+46,200,y+61,w=2.2)
add('3-09',1,F,'The way of an order through a linked system','Five boxes joined by arrows: the waiter types the order for table 6, the kitchen screen shows it with the time, the stock list takes away the goods, the bill adds up, the office sees the sales at night.')
D=[('Rice, kg',50,18,20),('Beans, kg',30,12,15),('Oil, litres',20,14,8)]
F=Figure();rows=[['','A','B','C','D','E'],['1','Goods','In','Used','Left','Order below']]
for k,(g,i,u,o) in enumerate(D):rows.append([str(k+2),g,str(i),str(u),str(i-u)+(' !' if i-u<o else ''),str(o)])
assert [i-u for _,i,u,_ in D]==[32,18,6]
F.table(rows,x=4,w=392,size=14,firstcol=True,widths=[.4,1.5,.8,.8,.8,1.1],fills={(4,4):'mred'})
y=F.b[3]+20;T(F,200,y,'D2: =B2-C2      D3: =B3-C3      D4: =B4-C4');T(F,200,y+24,'! = less than the limit in column E: order')
add('3-09',2,F,'A small stock sheet','A sheet with columns A to E and rows 1 to 4. Rice: in 50, used 18, left 32, order below 20. Beans: 30, 12, 18, limit 15. Oil: 20, 14, 6, limit 8, so the 6 is marked red. Below stand the three formulas.')
# 3-10 balance
F=Figure()
F.path('M176 296 L224 296 L206 60 L194 60 Z',fill='mgrey',w=2);F.rect(140,296,120,14,r=3,fill='mgrey',sw=2);F.line(70,66,330,66,w=5);F.circle(200,62,8,fill='white',w=2.4)
for x,h,l,f in((80,'good',['fast, exact orders','correct bills','stock known','guests find us','records, learning'],'lgreen'),(320,'bad',['price and repair','no current, no net','fraud, stolen data','less talk','training needed'],'lred')):
    F.line(x,66,x-62,112,w=1.8);F.line(x,66,x+62,112,w=1.8);F.rect(x-74,112,148,150,r=6,fill=f,sw=2);T(F,x,128,h,bold=True,halo=False)
    for k,t in enumerate(l):T(F,x,152+k*23,t,halo=False)
T(F,200,330,'Good for which kitchen, and with which rules?',bold=True)
add('3-10',1,F,'ICT on the balance','A balance with two pans. Good: fast and exact orders, correct bills, stock known, guests find us, records and learning. Bad: price and repair, no current or network, fraud and stolen data, less talk, training needed.')
S.save()
