import sys,math;sys.path.insert(0,'/work/ln')
from fig import *
ID='s2-catering-craft-practice-2025-';S=Set('s2-catering-craft-practice-2025')
def add(i,F,t,a,n=1):S.add(ID+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def box(F,x,y,w,h,t,fill='lblue',**k):F.rect(x,y,w,h,r=6,fill=fill,sw=1.8);T(F,x+w/2,y+h/2,t,halo=False,**k)
YE='#f8e7b0';BR='#f1e3cb'
# 1-01
F=Figure();st=[('1 Choose','fresh, sound goods'),('2 Weigh','exact amount'),('3 Prepare','clean, equal pieces'),('4 Cook','right heat and time'),('5 Finish','taste, season, thicken'),('6 Serve or hold','hot above 60 °C, or cold')]
for k,(a,b) in enumerate(st):
    x=6+k*24;y=6+k*46;F.rect(x,y,264,38,r=6,fill=['lgreen','lblue'][k%2],sw=1.8);T(F,x+10,y+19,a,anchor='start',bold=True,halo=False);T(F,x+254,y+19,b,anchor='end',halo=False,size=13.4 if k==5 else 14) if k<5 else T(F,x+254,y+19,'above 60 °C, or cold',anchor='end',halo=False,size=13)
    if k<5:F.arrow(x+12,y+38,x+22 if 0 else x+12,y+46,w=2) if 0 else None
F.arrow(330,20,384,150,w=2.4,stroke='red');T(F,336,66 if 0 else 14,'mistake\nhere',anchor='start',color='red',size=13.4)
T(F,60,270,'costs more\nto put right\nthe later it is\nfound',color='red',size=13.4)
add('1-01',F,'Six stages of meal preparation','A staircase of six stages: 1 choose fresh, sound goods; 2 weigh the exact amount; 3 prepare clean and in equal pieces; 4 cook with the right heat and time; 5 finish: taste, season, thicken; 6 serve or hold above 60 °C or cold. A mistake costs more to put right the later it is found.')
# 1-04
F=Figure();M='JFMAMJJASOND';x0=100;w=24
T(F,200,10,'best and cheapest months (example)',bold=True)
for k,m in enumerate(M):T(F,x0+k*w+w/2,36,m,bold=True)
R=[('mango',[3,4,5,6],'#f0a030'),('fresh maize',[6,7,8,9],YE),('new yam',[8,9,10,11],BR),('orange',[10,11,12,1],'#f0a030'),('tomato',[12,1,2,3],'mred')]
for r,(n,ms,f) in enumerate(R):
    y=50+r*34;T(F,92,y+14,n,anchor='end')
    for k in range(12):F.rect(x0+k*w,y,w,28,fill=f if k+1 in ms else 'white',sw=1.2)
    for m in ms:F.line(x0+(m-1)*w+5,y+23,x0+(m-1)*w+19,y+5,w=1.4)
T(F,200,238,'J = January ... D = December. Ask your own market.')
add('1-04',F,'Season chart for the buyer','A chart with twelve months. Example of best months: mango March to June, fresh maize June to September, new yam August to November, orange October to January, tomato December to March.')
# 1-05
F=Figure()
def scale(x,y,t):F.path(f'M{x-34} {y} L{x+34} {y} L{x+42} {y+34} L{x-42} {y+34} Z',fill='lgrey',w=2);F.rect(x-26,y+9,52,18,r=2,fill='white',sw=1.4);T(F,x,y+18,t,halo=False,size=13,bold=True);F.line(x-38,y,x+38,y,w=3)
def tin(x,y,f=None,heap=False):
    if heap:F.path(f'M{x-22} {y-56} C{x-10} {y-80} {x+10} {y-80} {x+22} {y-56} Z',fill=BR,w=1.6)
    F.rect(x-22,y-56,44,55,fill=f or 'white',sw=2);F.line(x-22,y-40,x+22,y-40,w=1);F.line(x-22,y-18,x+22,y-18,w=1)
for x,t,g,f,h in((56,'1 zero with\nempty tin','0 g',None,0),(152,'2 fill, stroke\nflat, weigh','850 g',BR,0),(248,'3 fill heaped,\nweigh','986 g',BR,1)):
    scale(x,120,g);tin(x,119,f,h);T(F,x,180,t,size=13.4)
F.line(118,60,190,60,w=5,stroke='#b07a40');F.arrow(160,44,190,44,w=2);T(F,140,44,'stick',size=13.4)
F.rect(322,74,48,80,r=3,fill='white',sw=2);F.rect(323,98,46,55,fill='mblue',stroke='none',sw=0)
for y in(86,98,110,122,134):F.line(322,y,334,y,w=1.4)
F.path('M370 88 C392 88 392 130 370 130',w=2.4);T(F,346,180,'4 water in the\njug: volume',size=13.4)
T(F,200,216,'heaped 986 - 850 = 136 g more'.replace(' - ',' − '),bold=True)
add('1-05',F,'Testing a market tin','Four pictures. 1: the scale is set to 0 g with the empty tin. 2: the tin is filled, stroked flat with a stick and weighed: 850 g. 3: heaped: 986 g. 4: water from the tin in a measuring jug shows the volume. Heaped is 136 g more.')
# 1-06
F=Figure();F.rect(50,40,300,196,fill='white',sw=3);F.line(20,236,384,236,w=2)
F.rect(300,110,50,118,fill='#d8b483',sw=2);F.circle(308,170,3,fill='ink');F.rect(301,229,48,6,fill='mred',stroke='none',sw=0)
F.rect(80,66,70,54,fill='lblue',sw=2);F.line(115,66,115,120,w=2);F.line(80,93,150,93,w=2)
F.rect(66,176,86,14,fill='lgrey',sw=2);F.path('M108 190 L108 206 C108 218 80 208 80 220 L80 236',w=5,stroke='grey');F.path('M92 176 L92 156 C92 144 110 144 110 156 L110 162',w=3)
F.circle(80,238,8,fill='mred',w=1.6)
F.rect(188,186,60,48,fill=BR,sw=2);F.line(188,200,248,200,w=1.4);F.line(218,186,218,200,w=1.4)
def roach(x,y):
    F.ellipse(x,y,9,5,fill='#a0622d',w=1.4)
    for d in(-5,0,5):F.line(x+d,y-4,x+d-2,y-9,w=1.2);F.line(x+d,y+4,x+d-2,y+9,w=1.2)
    F.line(x+8,y-2,x+17,y-7,w=1.2);F.line(x+8,y+2,x+17,y+5,w=1.2)
roach(212,172)
F.arrow(388,232,356,232,w=2.4,stroke='red');F.arrow(20,80,74,88,w=2.4,stroke='red');F.arrow(42,266,72,246,w=2.4,stroke='red');F.arrow(218,268,218,240,w=2.4,stroke='red')
T(F,115,54,'1 window without net',size=13.4);T(F,112,282,'2 drain, pipe holes',size=13.4);T(F,232,282,'3 cartons',size=13.4);T(F,340,256,'4 gap under door',size=13.4)
T(F,200,14,'Four ways into the kitchen',bold=True)
add('1-06',F,'Where pests come in','A kitchen from the side with four red arrows: 1 the window without netting, 2 the drain and pipe holes under the sink, 3 cartons from the delivery with a cockroach on top, 4 the gap under the door.')
# 1-11
assert abs(180/.9-200)<1e-9 and abs(180/.8-225)<1e-9 and abs(180/.75-240)<1e-9
F=Figure();y0=210;F.line(20,y0,392,y0,w=2)
for k,(n,r,c) in enumerate((('steamed',200,800),('grilled',225,900),('fried',240,960))):
    x=40+k*122;h=r*.7;F.rect(x,y0-126,80,126,fill='mgreen',sw=1.8);F.rect(x,y0-h,80,h-126,fill='mred',sw=1.8);T(F,x+40,y0-63,'cooked\n180 g',halo=False);T(F,x+40,y0-h-12,f'raw {r} g',bold=True);T(F,x+40,y0+16,n,bold=True);T(F,x+40,y0+36,f'₦{c}')
    F.hatch([(x,y0-h),(x+80,y0-h),(x+80,y0-126),(x,y0-126)],gap=7)
F.rect(100,264,20,14,fill='mred',sw=1.6);F.hatch([(100,264),(120,264),(120,278),(100,278)],gap=7);T(F,128,271,'lost in cooking',anchor='start')
add('1-11',F,'Raw fish for one cooked portion of 180 g','Three bars. Steamed: 200 g raw fish, 800 naira. Grilled: 225 g, 900 naira. Fried: 240 g, 960 naira. The green part of 180 g is the cooked portion, the hatched part is lost in cooking.')
# 2-02 card
import re
def tx(F,x,y,t,a='start',b=False,size=13.4,**k):F.text(x,y,t,anchor=a,bold=b,halo=False,size=size,**k)
def paper(F,title,left,right,rows,widths,foot,x=8,w=384,signs=()):
    "business document: title, lines left and right, table, foot lines, signatures; frame drawn last to the right height"
    n=len(F.items);F.items.append('');tx(F,x+w/2,24,title,'middle',True,18);y=48
    for i in range(max(len(left),len(right))):
        if i<len(left):tx(F,x+12,y,left[i],b=i==0 or left[i].endswith(':'))
        if i<len(right):tx(F,x+w-12,y,right[i],'end')
        y+=18
    if rows:
        ws=[q/sum(widths)*(w-20) for q in widths];X0=x+10
        for i,r in enumerate(rows):
            h=8+17*max(str(c).count('\n')+1 for c in r);X=X0
            for j,c in enumerate(r):
                F.rect(X,y,ws[j],h,fill='lblue' if i==0 else 'none',sw=1.4)
                num=i>0 and j>0 and re.fullmatch(r'[\d,.−-]+',str(c).strip() or 'x')
                if i==0:tx(F,X+ws[j]/2,y+h/2,c,'middle',True,13)
                elif num:tx(F,X+ws[j]-6,y+h/2,c,'end',size=13)
                else:tx(F,X+6,y+h/2,c,size=13)
                assert max(textwidth(q,13,i==0) for q in str(c).split('\n'))<ws[j]-6,(title,c,ws[j])
                X+=ws[j]
            y+=h
        y+=16
    for f in foot:tx(F,x+12,y,f);assert textwidth(f,13.4)<w-20,f;y+=19
    for a,b in signs:F.line(x+a,y+20,x+a+110,y+20,w=1);sign(F,x+a+20,y+16);tx(F,x+a+55,y+33,b,'middle',size=13)
    if signs:y+=44
    F.rect(x,6,w,y-4,fill='white',sw=2.2);F.items[n]=F.items.pop()
f=42/12;assert f==3.5 and 900*f==3150 and 480*f==1680 and 240*f==840 and 120*f==420 and abs(3.6*f-12.6)<1e-9 and 18*f==63 and 12*f==42
F=Figure();paper(F,'STANDARD RECIPE  No. 12',['Bean pottage'],['12 portions of 250 g'],[['Ingredient','12 guests','42 guests'],['Dry beans, soaked','900 g','3.15 kg'],['Tomato, pepper purée','480 g','1.68 kg'],['Onions','240 g','840 g'],['Palm oil','120 ml','420 ml'],['Water','3.6 litres','12.6 litres'],['Salt','18 g','63 g, taste first'],['Spices','12 g','42 g, taste first']],[1.5,.85,1.25],['Method: 1 boil beans with onion until soft','2 add purée and oil  3 simmer 20 minutes','4 season, taste  5 let it stand 5 minutes','Serve: two level ladles of 125 g','Allergens: check the spices'])
add('2-02',F,'A standard recipe card','A card for bean pottage, 12 portions of 250 g, with the amounts for 12 and for 42 guests, the method in five steps, the ladle for serving and a line for allergens.')
# 2-03
F=Figure();assert 880+600+390+330==2200 and 880/2200==.4;x=8
for a,t,c in((880,'food\n₦880\n40%','lgreen'),(600,'labour\n₦600','lblue'),(390,'over-\nheads\n₦390','lgrey'),(330,'profit\n₦330\n15%','lred')):w=a*384/2200;F.rect(x,30,w,76,fill=c);F.text(x+w/2,68,t,halo=False,size=13);x+=w
F.dim((8,30),(392,30),'selling price ₦2,200',off=-14);a=8+880*384/2200;F.dim((a,106),(392,106),'gross profit ₦1,320',off=16);F.text(8+440*384/2200,122,'food cost')
add('2-03',F,'Where the ₦2,200 for one plate goes','A bar for the selling price of 2,200 naira, divided to scale: food 880 naira or 40 per cent, labour 600, overheads 390, profit 330 or 15 per cent. All except the food is the gross profit of 1,320 naira.')
# 2-04
F=Figure();F.table([['Region','Dishes','Main foods'],['Far north','masa; tuwo masara, miyan kuka; kilishi','grain, beef, milk, groundnut'],['Middle belt','gwote; yam, beniseed soup; roasted yam','yam, acha, beniseed'],['South-west','ikokore; ewa agoyin; efo riro','beans, yam, pepper, palm oil'],['South-east','ofe oha; okpa; nkwobi','cocoyam, cassava, ugba, utazi'],['South-south','afang; ekpang nkukwo; owo, starch','fish, periwinkle, leaves, banga']],w=392,x=4,widths=[1,1.7,1.5],size=13.6,align='start')
add('2-04',F,'Five regions, five kitchens','A table. Far north: masa, tuwo masara with miyan kuka, kilishi; grain, beef, milk, groundnut. Middle belt: gwote, yam with beniseed soup, roasted yam; yam, acha, beniseed. South-west: ikokore, ewa agoyin, efo riro. South-east: ofe oha, okpa, nkwobi. South-south: afang, ekpang nkukwo, owo with starch.')
# 2-06
F=Figure();F.table([['Dish','Country','What it is'],['Goulash','Hungary','beef, onions, paprika'],['Paella','Spain','rice, saffron, seafood or chicken'],['Quiche','France','open pastry, egg, cheese'],['Moussaka','Greece, Turkey','eggplant, minced meat'],["Shepherd's pie",'Britain','minced lamb, mashed potato'],['Risotto','Italy','rice stirred with stock'],['Tagine','Morocco','stew in a clay pot'],['Tacos','Mexico','maize flat bread, filling']],w=392,x=4,widths=[1.1,1,1.8],size=13.6,align='start')
add('2-06',F,'Eight dishes of the world','A table with dish, country and what it is: goulash, Hungary; paella, Spain; quiche, France; moussaka, Greece and Turkey; shepherd\'s pie, Britain; risotto, Italy; tagine, Morocco; tacos, Mexico.')
# 2-07
F=Figure();X=lambda m:112+m*5.8
R=[('onions',0,'white'),('garden eggs',5,'#d9c8ea'),('pumpkin, peppers',12,'#f0a030'),('tomatoes, thyme',20,'mred')]
for k,(n,t,f) in enumerate(R):
    y=30+k*38;T(F,X(t)-6,y+13,n if k!=2 else n,anchor='end',size=13.4);F.rect(X(t),y,X(45)-X(t),26,fill=f,sw=1.8);T(F,X(t)+22,y+13,f'{45-t} min',halo=False,anchor='start',size=13.4)
F.line(X(0),194,X(45),194,w=2)
for m in(0,5,12,20,35,40,45):F.line(X(m),188,X(m),200,w=2);T(F,X(m),212,str(m))
T(F,240,234,'minutes on the fire')
F.arrow(X(40),266,X(40),226,w=2,stroke='red') if 0 else None
T(F,200,262,'35: pour boiling water over couscous\n40: lid off, reduce, taste    45: ready')
T(F,240,12,'hard first, juicy last',bold=True)
add('2-07',F,'When each vegetable goes into the pot','Bars over a time line of 45 minutes. Onions from 0, garden eggs from 5, pumpkin and peppers from 12, tomatoes and thyme from 20 minutes. At 35 boiling water is poured over the couscous, at 40 the lid comes off, at 45 the dish is ready.')
# 2-09
F=Figure()
def cell(k,t):
    x=8+(k%4)*98;y=8+(k//4)*132;F.rect(x,y,90,124,r=6,fill='white',sw=1.6);T(F,x+45,y+109,t,halo=False,size=13.4);return x+45,y+48
x,y=cell(0,'jigger');F.path(f'M{x-18} {y-34} L{x+18} {y-34} L{x+5} {y+2} L{x+14} {y+30} L{x-14} {y+30} L{x-5} {y+2} Z',fill='lgrey',w=2);T(F,x,y-20,'50',halo=False,size=13);T(F,x,y+20,'25',halo=False,size=13)
x,y=cell(1,'shaker');F.path(f'M{x-20} {y-10} L{x+20} {y-10} L{x+13} {y+42} L{x-13} {y+42} Z',fill='lgrey',w=2);F.path(f'M{x-20} {y-10} C{x-16} {y-28} {x-10} {y-28} {x-9} {y-30} L{x+9} {y-30} C{x+10} {y-28} {x+16} {y-28} {x+20} {y-10} Z',fill='mgrey',w=2);F.rect(x-8,y-42,16,12,r=2,fill='lgrey',sw=2)
x,y=cell(2,'strainer');F.circle(x,y+8,22,fill='lgrey',w=2.4);F.hatch([pol(x,y+8,20,a) for a in range(0,360,30)],gap=6,deg=45);F.hatch([pol(x,y+8,20,a) for a in range(0,360,30)],gap=6,deg=135);F.line(x+14,y-9,x+30,y-34,w=5,stroke='grey')
x,y=cell(3,'bar spoon');F.line(x+8,y-40,x-6,y+26,w=3,stroke='grey');F.ellipse(x-8,y+36,7,11,rot=-10,fill='lgrey',w=2)
x,y=cell(4,'corkscrew');F.rect(x-26,y-36,52,12,r=5,fill='#b07a40',sw=2);F.line(x,y-24,x,y-10,w=3);F.curve([(x,y-10),(x+9,y-4),(x-9,y+4),(x+9,y+12),(x-9,y+20),(x+7,y+27),(x,y+38)],w=2.6)
x,y=cell(5,'opener');F.circle(x,y-18,18,fill='lgrey',w=2.4);F.path(f'M{x-9} {y-12} L{x+9} {y-12} C{x+9} {y-30} {x-9} {y-30} {x-9} {y-12} Z',fill='white',w=2);F.rect(x-6,y,12,42,r=5,fill='lgrey',sw=2.4)
x,y=cell(6,'ice bucket');F.path(f'M{x-28} {y-10} L{x+28} {y-10} L{x+20} {y+40} L{x-20} {y+40} Z',fill='lblue',w=2)
for a,b in((-18,-22),(-3,-26),(10,-22)):F.rect(x+a,y+b,12,12,fill='white',sw=1.6)
F.path(f'M{x-28} {y-6} C{x-38} {y-2} {x-38} {y+12} {x-25} {y+12}',w=2)
x,y=cell(7,'tongs');F.path(f'M{x-14} {y+38} L{x-10} {y-20} C{x-8} {y-42} {x+8} {y-42} {x+10} {y-20} L{x+14} {y+38}',w=4,stroke='grey');F.rect(x-7,y+26,14,14,fill='white',sw=1.6)
add('2-09',F,'Tools of a bar','Eight drawings: jigger with a side of 50 ml and a side of 25 ml, shaker, strainer, long bar spoon, corkscrew, opener, ice bucket, tongs with an ice cube.')
# 3-04
F=Figure();F.table([['Guest','Soup','Rice, bean stew, fish, leaves'],['Basic menu','vegetable stock, no flour','all, normal portion'],['Child','the same, little','half, mild, no bones'],['Older person','warm, less salt','soft pieces, water offered'],['Vegetarian','the same','no fish, double bean stew'],['No wheat','the same, clean spoon','the same, clean spoon'],['Sports person','the same','more rice and stew'],['Fasting guest','after sunset, first water, dates','freshly cooked later']],w=392,x=4,widths=[1,1.4,1.5],size=13.6,align='start',fills={(1,0):'lgreen',(1,1):'lgreen',(1,2):'lgreen'})
add('3-04',F,'One menu, small changes','A table with the basic menu and seven lines: child half, mild, no bones; older person soft, less salt; vegetarian no fish, double bean stew; no wheat with a clean spoon; sports person more rice and stew; fasting guest after sunset, freshly cooked.')
# 3-05
F=Figure();st=['1 Listen','2 Visit','3 Offer','4 Agree','5 Plan','6 Do','7 Look back'];su=['purpose, date,\nnumber, money','water, power,\nshade, way','menu, service,\nprice, written','signature,\ndeposit','food, staff,\ntransport, plan B','set up, serve,\nwatch','clean, return,\nthank, learn']
P=[(8,30),(140,30),(272,30),(272,126),(140,126),(8,126),(8,222)]
for (x,y),a,b,k in zip(P,st,su,range(7)):F.rect(x,y,120,72,r=6,fill=['lblue','lgreen'][k>3] if k<6 else YE,sw=1.8);T(F,x+60,y+16,a,bold=True,halo=False);T(F,x+60,y+45,b,halo=False,size=13.2)
F.arrow(128,66,139,66,w=2.4);F.arrow(260,66,271,66,w=2.4);F.arrow(332,102,332,125,w=2.4);F.arrow(272,162,261,162,w=2.4);F.arrow(140,162,129,162,w=2.4);F.arrow(68,198,68,221,w=2.4)
F.path('M128 258 L300 258',w=2,dash='6 5');T(F,264,246,'better at the next event');F.arrow(300,258,316,258,w=2)
T(F,200,12,'Seven steps of an event',bold=True)
add('3-05',F,'Seven steps of event planning','Seven boxes joined by arrows: 1 listen, 2 visit, 3 offer, 4 agree, 5 plan, 6 do, 7 look back. From the last box a broken arrow leads to the next event.')
# 3-06
F=Figure();F.rect(4,24,392,300,fill='#eef6e6',sw=1.6);T(F,200,10,'Site plan (not to scale)',bold=True)
F.rect(150,44,200,124,fill='white',sw=2.4)
for r in range(2):
    for c in range(4):F.rect(166+c*44,60+r*38,32,20,fill=BR,sw=1.6)
F.rect(196,136,92,20,fill='lgreen',sw=1.8);T(F,242,146,'food',halo=False)
F.arrow(350,70,380,70,w=2.6);F.arrow(150,70,120,70,w=2.6);T(F,366,54,'exit',bold=True);T(F,132,54,'exit',bold=True)
box(F,62,120,72,40,'wash\nhands','lblue',size=13.4);F.arrow(134,146,194,146,w=2)
F.rect(18,46,30,30,r=4,fill='lblue',sw=1.8);T(F,33,90,'water',size=13.4)
box(F,296,186,76,30,'dirty side','lgrey',size=13.4)
box(F,176,244,110,40,'kitchen','mred',bold=True)
F.dim((160,170),(160,244),'10 m',off=20) if 0 else (F.arrow(230,170,230,242,w=1.8,both=True),T(F,252,226,'10 m'))
for x in(312,334):F.rect(x,250,16,32,r=5,fill='mgrey',sw=1.8);F.rect(x+5,244,6,6,fill='mgrey',sw=1.4)
T(F,366,268,'gas',size=13.4);box(F,24,248,84,34,'generator','lgrey',size=13.4)
box(F,24,190,60,28,'bins','lgrey',size=13.4)
F.rect(4,300,392,24,fill='mgrey',sw=1.4);T(F,200,312,'way for cars and ambulance',halo=False)
add('3-06',F,'Site plan for 45 guests','A plan from above. A tent with eight tables, food table and two exits; hand washing before the food table; water; dirty side and bins apart; the kitchen 10 m from the tent, gas and generator beside it outside; a way for cars and ambulance.')
# 3-07
F=Figure();Q=['Occasion: what do people expect?','Guests: how many, age, faith, allergies?','Time: hour and length?','Place: tables, kitchen, distance?','Season and weather?','Money for each guest?','Staff and equipment?','Service: buffet, plates, boxes?']
F.line(30,4,30,304,w=5,stroke='#b07a40');F.line(370,4,370,304,w=5,stroke='#b07a40')
for k,q in enumerate(Q):y=262-k*36;box(F,26,y,348,28,f'{k+1}  {q}',['lblue','lgreen'][k%2])
add('3-07',F,'Eight questions before the event menu','A ladder with eight steps from below: occasion, guests, time, place, season and weather, money for each guest, staff and equipment, service.')
# 3-08
F=Figure();D=[('14 days\nbefore','agree, deposit,\nbook tent, chairs'),('7 days','final number,\norders, staff list'),('3 days','dry goods, gas,\nlabels'),('1 day','fresh goods, zobo,\nchicken cold'),('the day','cook, load, set up,\nserve, clean'),('1 day\nafter','return, pay,\nthank, write')]
T(F,200,10,'Read it from the feast backwards',bold=True)
for r in range(2):
    y=40+r*132;F.curve([(4,y),(200,y+10),(396,y)],w=2.4,stroke='#b07a40')
    for c in range(3):
        k=r*3+c;x=6+c*132;a,b=D[k];yy=y+18;F.rect(x,yy,124,92,r=4,fill='mgreen' if k==4 else YE if k==5 else 'lblue',sw=1.8);F.rect(x+57,yy-20,10,26,r=2,fill='#d8b483',sw=1.6);T(F,x+62,yy+26,a,bold=True,halo=False);T(F,x+62,yy+66,b,halo=False,size=13.2)
add('3-08',F,'Cards on the string','Six cards pegged on a string. 14 days before: agree, deposit, book tent and chairs. 7 days: final number, orders, staff list. 3 days: dry goods, gas, labels. 1 day: fresh goods, zobo, chicken in the cold. The day: cook, load, set up, serve, clean. 1 day after: return, pay, thank, write.')
# 3-09
F=Figure();box(F,130,4,140,32,'ideas','#f8e7b0',bold=True)
for k,q in enumerate(['Do people want it?','Can we make it well and safely?','Does it pay?','Is it allowed and right?']):
    y=50+k*58;w=300-k*44;x=170-w/2+30;F.path(f'M{x} {y} L{x+w} {y} L{x+w-18} {y+34} L{x+18} {y+34} Z',fill=['lblue','lgreen'][k%2],w=1.8);T(F,x+w/2,y+17,q,halo=False,size=13.4 if k==3 else 14);F.arrow(200,y+34,200,y+56,w=2.2)
    F.bend(x+w-6,y+20,384,y+36 if 0 else y+30,k=-.15,stroke='grey',w=1.8) if 0 else None
box(F,120,284,160,34,'small test','mgreen',bold=True)
F.polyline([(300,241),(384,241),(384,20)],w=2,stroke='red',dash='6 5');F.arrow(384,20,274,20,w=2,stroke='red');T(F,338,262,'no: think again',color='red')
add('3-09',F,'Four filters for a business idea','Ideas fall through four filters: Do people want it? Can we make it well and safely? Does it pay? Is it allowed and right? Below stands the small test. A red broken arrow leads back to the ideas: no, think again.')
# 3-10
assert 150*900==54000+150*540==135000
F=Figure();A=F.axes((0,300),(0,300),50,50,h=230,xlabel='boxes in a month',ylabel='thousand naira',edge='xy')
A.line((0,0),(300,270),stroke='green',w=2.8);A.line((0,54),(300,216),stroke='red',w=2.8,dash=True);A.point(150,135,'','nw',fill='blue')
x,y=A.p(150,135);F.label('150 boxes,\n₦135,000',x,y,x-58,y-46)
x,y=A.p(205,165);T(F,x+4,y+30,'costs',color='red',bold=True);x,y=A.p(236,212);T(F,x-26,y-14,'income',color='green',bold=True);x,y=A.p(50,62);u,v=A.p(100,22);F.label('loss',x,y,u,v);x,y=A.p(280,228);u,v=A.p(272,118);F.label('profit',x,y,u,v)
add('3-10',F,'Break-even point of the breakfast box','A graph. The green line of income begins at 0 and rises by 900 naira a box. The broken red line of costs begins at 54,000 naira and rises by 540 naira a box. They meet at 150 boxes and 135,000 naira; left of it is loss, right of it profit.')
S.save()
