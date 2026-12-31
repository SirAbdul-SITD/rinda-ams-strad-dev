import sys,math,random,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-agricultural-science','/work/ln/tmp/s1-horticulture-and-crop-production','/work/ln/tmp/s1-livestock-farming']
from fig import *
import an,hd
from sslib import ground,maize,tree,tuft,num,person
SOIL='#d9b48c';WOOD='#8a5a38'
S=Set('s1-agricultural-science-2025');ID='s1-agricultural-science-2025-'
def add(i,n,F,t,a):S.add(ID+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def box(F,x,y,w,h,t,fill='lblue',**k):F.rect(x,y,w,h,r=6,fill=fill,sw=1.8);T(F,x+w/2,y+h/2,t,halo=False,**k)
def raw(i):return json.load(open('/work/ln/out/%s.figures.json'%i.rsplit('-',3)[0]))[i]
S.remove(ID+'2-02',2)
# 1-02 six stages
F=Figure()
R=[('1 Hunting and gathering','stone, stick, bone','stone'),('2 First farming','digging stick, tamed goats','goat'),('3 Iron','hoe, axe, cutlass','hoe'),('4 Shifting cultivation, herding','trade in kola, salt, livestock','cow'),('5 Farming for export','cocoa, palm oil, groundnut','boat'),('6 Science and machines','improved seed, tractor, phone','tractor')]
for k,(a,b,p) in enumerate(R):
    y=6+k*66;F.rect(8,y,384,54,r=6,fill='lgreen' if k%2 else 'white',sw=1.8)
    if p=='hoe':F.tool('hoe',46,y+27,46)
    elif p=='tractor':
        F.rect(38,y+18,34,16,r=3,fill='mred',sw=1.6);F.rect(24,y+8,16,18,fill='white',sw=1.6);F.circle(32,y+36,11,fill='mgrey',w=2.4);F.circle(66,y+40,7,fill='mgrey',w=2.4);F.line(60,y+18,60,y+8,w=2.4)
    else:F.icon(p,46,y+27,46 if p!='boat' else 52)
    T(F,92,y+17,a,anchor='start',bold=True,halo=False);T(F,92,y+38,b,anchor='start',halo=False)
    if k<5:F.arrow(200,y+54,200,y+65,w=2)
add('1-02',1,F,'Six stages of agricultural development','Six boxes from top to bottom with a small picture each: hunting and gathering, first farming, iron tools, shifting cultivation and herding, farming for export, science and machines.')
# 1-04
A=(3*300000,3*80000);B=(2*300000+8*30000,2*80000+8*30000);assert A==(900000,240000) and B==(840000,400000)
F=Figure();F.barchart({'Good year':[A[0]/1000,B[0]/1000],'Dry year':[A[1]/1000,B[1]/1000]},series=['A: all maize','B: maize and goats'],ylabel='income in thousand naira',step=200,top=1000,values=True)
add('1-04',1,F,'Income of an arable and a mixed farm (example)','Bars. In the good year farm A with maize only earns 900 thousand naira, farm B with maize and goats 840 thousand. In the dry year A earns 240 thousand, B 400 thousand.')
# 1-10
F=Figure();F.table([['Body','Its work','Look for'],['NAFDAC','registers foods, pesticides, animal medicines','number on the package'],['Agricultural Quarantine Service','inspects plants and animals at borders and ports','inspection paper'],['National Agricultural Seeds Council','controls and certifies seed','seed label'],['Agricultural Insurance Corporation','insures crops and animals','written policy']],w=392,x=4,widths=[1.35,1.5,1],size=13.4,align='start')
add('1-10',1,F,'Four more national bodies','A table: NAFDAC registers foods, pesticides and animal medicines; the Quarantine Service inspects plants and animals; the Seeds Council certifies seed; the Insurance Corporation insures crops and animals.')
# 2-01
F=Figure()
F.ellipse(200,40,60,22,fill='#f2dc7a')
for i in range(-5,6):
    for j in(-1,0,1):
        if (i/5.6)**2+(j/2.2)**2<.95:F.circle(200+i*10,40+j*11,4.2,fill='mgrey' if i>1 else 'white',w=1.2)
F.path('M142 36 C110 20 90 30 78 46 C100 48 120 52 146 48 Z',fill='mgreen',w=1.6)
T(F,330,38,'mould can\nmake a poison:\naflatoxin',anchor='middle')
for x,h,b,f in((68,'FAO','on the farm:\ndry quickly,\nclean stores','lgreen'),(200,'WHO','health:\nwhat amount\nis safe?','lblue'),(332,'UNICEF','children:\nother food,\nadvice for\nfamilies','lred')):
    F.arrow(200+(x-200)*.35,66,x,102,w=2.4);F.rect(x-60,106,120,100,r=6,fill=f,sw=1.8);T(F,x,120,h,bold=True,halo=False);T(F,x,164,b,halo=False)
    F.arrow(x,206,x,234,w=2)
box(F,8,238,384,50,'in Nigeria: ministries, NAFDAC, extension officers\nbring it to the village','white')
add('2-01',1,F,'One mouldy cob, three bodies','A maize cob with mould. Three arrows lead to FAO, which works on drying and stores, WHO, which asks what amount is safe, and UNICEF, which helps families to feed children. Below: Nigerian ministries, NAFDAC and extension officers bring it to the village.')
# 2-03
S.add(ID+'2-03',1,raw('s1-agricultural-science-2-09-2'),'Five steps of tool care','Five boxes under each other: clean and dry, sharpen by the teacher, tighten handle and screws, thin film of oil, hang up dry and count. Beside the arrows stand the things that are used.')
F=Figure()
F.path('M10 46 L200 8 L390 46 Z',fill='mred',w=2);F.rect(20,46,360,196,fill='white',sw=2.4)
F.path('M4 262 L20 242 L380 242 L396 262 Z',fill=SOIL,w=1.6)
F.line(30,72,214,72,w=4,stroke=WOOD)
for x,t in((62,'hoe'),(126,'rake'),(188,'spade')):
    F.line(x,72,x,86,w=1.6);F.tool(t,x,124,62)
T(F,122,196,'long tools hang\non the wall, not on the floor',size=13.4)
F.rect(232,62,136,104,fill='lgrey',sw=1.8)
F.tool('scissors',260,92,42);F.tool('hammer',306,92,46)
F.path('M344 76 L352 76 L352 96 C360 100 360 116 348 124 C336 116 336 100 344 96 Z',fill='none',w=1.8,dash='4 3')
F.tool('pliers',268,140,42)
T(F,326,142,'gap: one\nis missing!',size=13,color='red')
T(F,300,178,'board with outlines',size=13.4)
F.rect(236,196,62,34,fill='lblue',sw=1.8);T(F,267,213,'tool\nbook',size=13,halo=False);F.rect(320,190,44,52,fill=WOOD,sw=1.8);F.circle(356,218,3,fill='white');T(F,342,180,'')
T(F,342,254,'lock',size=13.4);T(F,110,254,'dry raised floor',size=13.4)
add('2-03',2,F,'A simple tool store','A small store cut open. Long tools hang on the wall. Small tools hang on a board with painted outlines; one outline is empty, so a tool is missing. There are a tool book, a dry raised floor and a door with a lock.')
# 2-04
C=['sorghum','groundnut','cotton','mucuna'];col={'sorghum':'#f2dc7a','groundnut':'lgreen','cotton':'white','mucuna':'mgreen'}
rows=[['','Plot A','Plot B','Plot C','Plot D']]+[[f'Year {y+1}']+[C[(y+p)%4] for p in range(4)] for y in range(4)]
for r in rows[1:]:assert sorted(r[1:])==sorted(C)
F=Figure();F.table(rows,w=392,x=4,size=13.6,firstcol=True,fills={(y+1,p+1):col[rows[y+1][p+1]] for y in range(4) for p in range(4)})
y=F.b[3]+20
for k,(a,b) in enumerate((('sorghum','cereal, takes much nitrogen'),('groundnut','legume, leaves some nitrogen'),('cotton','deep taproot'),('mucuna','legume, cover and green manure'))):
    F.rect(30,y+k*24-9,20,18,fill=col[a],sw=1.6);T(F,60,y+k*24,f'{a}: {b}',anchor='start')
add('2-04',1,F,'A rotation of four years for the savanna','A table of four years and four plots. On each plot sorghum, groundnut, cotton and mucuna follow each other, so every crop stands once in each year. Below: what each crop does for the soil.')
# 2-05
F=Figure();random.seed(4)
def M(x,y):F.circle(x,y,5.4,fill='#f2dc7a',w=1.8)
def B(x,y):F.polygon([(x,y-5),(x+5,y+4),(x-5,y+4)],fill='green',w=1)
for k,(x0,y0,t) in enumerate(((8,24,'mixed cropping'),(208,24,'row intercropping'),(8,190,'strip cropping'),(208,190,'relay cropping'))):
    T(F,x0+92,y0-10,t,bold=True);F.rect(x0,y0,184,118,fill='white',sw=1.8)
P=[]
while len(P)<34:
    q=(random.uniform(18,182),random.uniform(34,132))
    if all(dist(q,p)>16 for p in P):P.append(q)
for i,q in enumerate(P):(M if i%2 else B)(*q)
for r in range(4):
    for c in range(9):M(218+c*20.5,36+r*28)
    if r<4:
        for c in range(9):B(218+c*20.5,50+r*28)
for r in range(8):
    for c in range(9):(M if r in(0,1,2,6,7) else B)(18+c*20.5,200+r*14)
Y=lambda m:216+(m-3)*28
for m,l in zip(range(4,10),'AMJJAS'):T(F,216+(m-4)*28+14,204,l)
F.rect(216,220,28*4,24,fill='#f2dc7a',sw=1.8);T(F,272,232,'maize',halo=False)
F.rect(216+28*3,254,28*3,24,fill='mgreen',sw=1.8);T(F,216+28*4.5,266,'cowpea',halo=False)
F.line(300,214,300,290,w=1.4,dash=True);F.line(328,214,328,290,w=1.4,dash=True);T(F,255,294,'both together:',size=13);T(F,322,298,'July',size=13)
M(70,330);T(F,82,330,'maize',anchor='start');B(180,330);T(F,192,330,'cowpea',anchor='start')
add('2-05',1,F,'Four ways of growing two crops together','Fields from above. Mixed cropping: maize and cowpea without a pattern. Row intercropping: rows of maize and cowpea in turn. Strip cropping: strips of several rows. Relay cropping as a calendar: maize from April to July, cowpea from July to September, together in July.')
# 2-07
F=Figure()
def pan(x,y,t,n):
    num(F,n,x+14,y+126);T(F,x+30,y+126,t,anchor='start',bold=True)
pan(6,0,'splash',1);pan(206,0,'sheet',2);pan(6,150,'rill',3);pan(206,150,'gully',4)
F.path('M10 74 L186 74 L186 110 L10 110 Z',fill=SOIL)
for x in(50,130):
    F.icon('drop',x,34,22);F.path(f'M{x-10} 74 C{x-8} 84 {x+8} 84 {x+10} 74',w=2)
    for a in(35,60,120,145):
        q=pol(x,72,30,a);F.line(*pol(x,72,14,a),*q,stroke='red',w=1.6);F.dot(*q)
F.path('M210 40 L386 78 L386 110 L210 110 Z',fill=SOIL);F.line(210,26,386,64,dash=True,w=1.8)
for x in(240,300,350):F.arrow(x-20,26+(x-20-210)*.216-6,x+14,26+(x+14-210)*.216-6,stroke='blue',w=2.2)
T(F,290,94,'thin even layer gone',size=13,halo=False)
F.path('M10 200 L30 200 L36 212 L42 200 L66 200 L73 214 L80 200 L104 200 L110 211 L116 200 L138 200 L145 213 L152 200 L186 200 L186 260 L10 260 Z',fill=SOIL)
T(F,98,238,'small channels',size=13,halo=False)
F.path('M210 192 L252 192 L262 222 L280 250 L306 250 L326 220 L336 192 L386 192 L386 262 L210 262 Z',fill=SOIL)
F.path('M282 246 L304 246 L302 250 L284 250 Z',fill='mblue',w=1.4);person(F,232,192,.42);T(F,294,206,'deep\nchannel',size=13)
add('2-07',1,F,'Four forms of erosion by water','Four cuts through soil. 1 splash: drops throw grains up. 2 sheet: a thin even layer has gone from a slope. 3 rill: many small channels. 4 gully: a channel deeper than a person stands beside it.')
F=Figure()
for x0,t,top in((10,'at the beginning',90),(210,'after the rains',106)):
    F.rect(x0,top,180,190-top,fill=SOIL,stroke='none',sw=0);F.line(x0,top,x0+180,top,w=2.4)
    F.line(x0+80,40,x0+80,168,w=5,stroke='grey');F.line(x0+72,40,x0+88,40,w=4)
    T(F,x0+90,18,t,bold=True)
F.line(210,90,390,90,dash=True,w=1.6,stroke='red')
F.dim((112,40),(112,90),'100 mm',off=0) if 0 else None
for x,b,t in((118,90,'100 mm'),(318,106,'104 mm')):F.arrow(x,42,x,b-1,w=1.8,both=True);T(F,x+8,63,t,anchor='start')
T(F,232,76,'old level',size=13,color='red');T(F,248,124,'4 mm gone',size=13,halo=False)
for x in(30,150):tuft(F,x,90,14,3)
T(F,200,206,'not to scale: the loss is drawn larger',size=13)
add('2-07',2,F,'An erosion pin','Left a pin in the soil that shows 100 millimetres above the ground. Right the same pin after the rains shows 104 millimetres; a broken line marks the old level. 4 millimetres of soil have gone.')
# 2-08
S.add(ID+'2-08',1,raw('s2-horticulture-and-crop-production-1-08-2').replace('yellow = mark','yellow = level mark'),'The A-frame finds the level line','Two A-shaped frames with a stone on a string. Left the string hangs at the level mark of the bar: both feet are level. Right on sloping ground the string hangs beside the mark: one foot stands lower.')
F=Figure()
c=lambda y,x:y+14*math.sin((x-20)/360*2*math.pi)
xs=[20+i*18 for i in range(21)]
F.polygon([(20,30),(380,30),(380,330),(20,330)],fill='white')
sc=58/18
for k in range(5):
    y=30+sc*18*(k+1)-8
    band=[(x,c(y-4,x)) for x in xs]+[(x,c(y+4,x)) for x in reversed(xs)]
    F.polygon(band,fill='mgreen',w=1.4)
    for j in range(1,4):
        yy=y-j*12-2
        for x in xs[1:-1]:
            if c(yy,x)>35:F.circle(x,c(yy,x),3.2,fill='#f2dc7a',w=1.2)
F.rect(20,30,360,300,sw=2.4)
F.arrow(394,40,394,322,stroke='blue',w=2.6);T(F,200,14,'top of the slope');T(F,200,346,'foot of the slope')
F.rect(30,362,24,10,fill='mgreen',sw=1.4);T(F,62,367,'grass strip, 1 m wide',anchor='start');F.circle(236,367,4,fill='#f2dc7a',w=1.4);T(F,248,367,'crop rows on the contour',anchor='start',size=13.4)
T(F,200,386,'blue arrow: way down the slope, 90 m (widths not to scale)',size=13)
add('2-08',2,F,'A field with strips on the contour, seen from above','A field from above with the top of the slope at the upper edge. Wavy crop rows run across the slope. Five green grass strips follow the same lines, one every 18 metres.')
# 2-09
F=Figure();cx,cy,r=200,170,112
N=[('soil\nwith humus',270,SOIL),('crops',0,'lgreen'),('people\nand animals',90,'lblue'),('compost\nand dung',180,'lgrey')]
Pn=[pol(cx,cy,r,a) for _,a,_ in N]
for i in range(4):
    a0=N[i][1]+(29 if i%2==0 else 15);a1=N[i][1]+(75 if i%2==0 else 61)
    q=[pol(cx,cy,r,a0+(a1-a0)*j/6) for j in range(7)];F.curvearrow(q,w=3,stroke='green')
for (t,a,f),p in zip(N,Pn):box(F,p[0]-52,p[1]-22,104,44,t,f,bold=True)
T(F,cx,cy,'closed circle:\nnothing is burnt\nor thrown away')
F.arrow(256,48,330,28,w=2.4,stroke='red');T(F,344,14,'sold: leaves the farm',color='red',anchor='middle',size=13)
F.arrow(60,322,140,300,w=2.4,stroke='blue');T(F,76,338,'legumes, leaves\nand dung from outside',color='blue',size=13)
add('2-09',1,F,'The circle of an organic farm','A ring of four boxes: soil with humus, crops, people and animals, compost and dung, and back to the soil. A red arrow shows what is sold and leaves the farm; a blue arrow brings legumes, leaves and dung in.')
# 2-10
F=Figure();y=300;k=1.95
lay=[('brown, 20 cm','#e8dca0',20),('green, 10 cm','mgreen',10),('dung, 5 cm','mred',5),('soil and ash','mgrey',2)]
hw=lambda yy:100-(300-yy)*.16
for i in range(11):F.circle(66+i*18,y-7,7,fill=WOOD,w=1.4)
y-=14;tot=0;L=[('sticks for air',240,y+7)]
for rep in range(3):
    for (t,f,h) in lay:
        y1=y-h*k;F.path(f'M{156-hw(y)} {y} L{156+hw(y)} {y} L{156+hw(y1)} {y1} L{156-hw(y1)} {y1} Z',fill=f,w=1.6)
        if rep==0:L.append((t,156+hw((y+y1)/2)-10,(y+y1)/2))
        y=y1;tot+=h
assert 105<=tot<=125
F.path(f'M58 {y+4} C100 {y-26} 212 {y-26} 254 {y+4} C210 {y-12} 100 {y-12} 58 {y+4} Z',fill='mgreen',w=1.8)
F.line(156,y-50,156,220,w=4,stroke=WOOD);L.append(('stick to test heat',156,y-40));L.append(('cover of leaves',232,y-8))
F.labels(L,side='right',x=276);F.line(20,300,268,300,w=2.6)
F.arrow(30,300,30,y+2,w=1.8,both=True);T(F,30,y-14,'1.2 m')
add('2-10',1,F,'A compost heap cut open','A heap about 1.2 metres high on thick sticks. Three times the same layers: brown material 20 centimetres, green material 10, dung 5, a little soil and ash. A cover of leaves on top and a long stick in the middle to test the heat.')
F=Figure();A_=F.axes((0,14),(20,80),xlabel='weeks',ylabel='°C inside',xstep=2,ystep=10,edge='xy') if 0 else None
X=lambda w:50+w*24;Yy=lambda t:220-(t-20)*3.2
for t in range(20,71,10):F.line(50,Yy(t),386,Yy(t),stroke='mgrey',w=1);T(F,44,Yy(t),str(t),anchor='end',size=13)
for w in range(0,15,2):F.line(X(w),220,X(w),225,w=1.6);T(F,X(w),236,str(w),size=13)
F.rect(50,Yy(65),336,Yy(55)-Yy(65),fill='lred',stroke='none',sw=0)
pts=[(0,30),(.45,58),(.8,62),(1.4,60),(2.2,50),(3,40)]
F.curve([(X(a),Yy(b)) for a,b in pts],w=3,stroke='red')
F.curve([(X(a),Yy(b)) for a,b in [(3,40),(3.5,54),(4,57),(4.8,51),(6,39)]],w=3,stroke='red')
F.curve([(X(a),Yy(b)) for a,b in [(6,39),(6.6,47),(7.1,49),(8,43),(9,36)]],w=3,stroke='red')
F.curve([(X(a),Yy(b)) for a,b in [(9,36),(9.6,38),(10.4,35),(12,31),(14,30)]],w=3,stroke='red')
F.arrow(50,220,50,34,w=2);F.line(50,220,388,220,w=2);T(F,54,24,'heat inside, °C',anchor='start')
for w in(3,6,9):F.arrow(X(w),200,X(w),Yy(33 if w==9 else 36),w=2.4,stroke='blue');T(F,X(w),210,'turn',color='blue',halo=True)
T(F,306,Yy(60),'kills germs and seeds',size=13);T(F,336,Yy(41),'ripens',size=13.4);T(F,218,254,'weeks after building')
add('2-10',2,F,'Heat in a compost heap (example)','A curve of the heat inside the heap over 14 weeks. It rises quickly to about 62 degrees and falls. After each turning, in weeks 3, 6 and 9, it rises again, each time less. Then it stays near 30 degrees while the compost ripens.')
# 3-04
F=Figure();T(F,200,12,'from above: one bed',bold=True)
s=56;x0=32;F.rect(x0,36,6*s,1.2*s,fill=SOIL)
for r in range(2):
    for c_ in range(12):
        x=x0+(.25+c_*.5)*s;y=36+(.3+r*.6)*s;F.circle(x,y,8,fill='mgreen',w=1.6);F.dot(x,y)
F.dim((x0,36+1.2*s),(x0+6*s,36+1.2*s),'6 m',off=-14 if 0 else 16);T(F,384,70,'1.2\nm',size=13.4)
F.arrow(x0+.25*s,26,x0+.75*s,26,both=True,w=1.6);T(F,x0+.8*s+4,26,'50 cm',anchor='start',size=13)
xx=x0+6*s-.25*s
T(F,280,26,'rows 60 cm apart',size=13)
g=300;F.path(f'M30 {g+34} L30 {g+12} L70 {g+12} L90 {g} L310 {g} L330 {g+12} L370 {g+12} L370 {g+34} Z',fill=SOIL)
for x in(130,200,270):
    F.line(x+7,g+12,x+7,g-104,w=3.6,stroke=WOOD);hd.tomato(F,x,g,90)
for i in range(34):
    x=94+i*6.4;F.line(x,g-1,x+6,g-7,w=1.6,stroke='#a8862c')
F.label('stake',277,g-98,350,g-104);F.label('mulch',302,g-4,356,g-26);F.label('fruit',118,g-68 if 0 else g-54,50,g-70)
T(F,200,160,'from the side',bold=True)
add('3-04',1,F,'A tomato bed','Above: a bed 6 metres by 1.2 metres from above with two rows of 12 plants, 50 centimetres apart in the row. Below: three tomato plants on a raised bed, each tied to a stake, with mulch on the soil.')
# 3-05
F=Figure()
F.path('M20 262 L350 282 L350 306 L20 306 Z',fill='mgrey')
F.path('M350 282 L356 282 L356 296 L376 296 L376 282 L394 282 L394 306 L350 306 Z',fill='mgrey')
F.line(34,262,34,96,w=6,stroke=WOOD);F.line(330,280,330,120,w=6,stroke=WOOD)
F.path('M10 84 L364 124 L364 114 L10 74 Z',fill='mred')
F.path('M44 264 L44 232 L52 232 L52 250 L84 250 L84 236 L92 236 L92 266 Z',fill='lgrey');tuft(F,68,250,24,5)
an.zebu(F,130,272,.75)
F.icon('bucket',300,254,30)
F.arrow(240,292,336,298,stroke='blue',w=2.4);T(F,180,294,'floor slopes',size=13,halo=False)
F.label('high roof',150,96,150,60);F.label('trough',60,246,66,206);F.label('water',300,250,372,210);F.label('gutter',366,290,376,256)
F.arrow(4,150,28,150,stroke='blue',w=2.4) if 0 else None
F.dim((14,262),(14,84),'',off=0) if 0 else None
T(F,200,322,'open sides let air pass; the dung heap lies outside')
add('3-05',1,F,'A simple cattle shed','A shed cut open from the side. A high sloping roof stands on posts. A cow stands on a firm floor that slopes gently to a gutter. A trough with grass stands on the high side, water near the low side.')
# 3-06
F=Figure();s=80;x0,y0=40,40
F.rect(x0,y0,4*s,3*s,fill='white',sw=5);F.rect(x0+3,y0+3,1.7*s,3*s-6,fill='#f2dc7a',stroke='none',sw=0);F.line(x0+1.7*s,y0,x0+1.7*s,y0+3*s,dash=True,w=1.8)
T(F,x0+.85*s,y0+.8*s,'dry bed\nunder the roof',halo=False)
F.rect(x0+1.75*s,y0+3*s-34,1.25*s,24,r=4,fill='lgrey');T(F,x0+2.37*s,y0+3*s-22,'trough',halo=False)
F.circle(x0+3.6*s,y0+.45*s,13,fill='mblue');T(F,x0+3.0*s,y0+.45*s,'drinker')
T(F,x0+2.9*s,y0+1.35*s,'wet end:\ndung place')
F.rect(x0+4*s+4,y0,16,3*s,fill='mblue',sw=1.6);T(F,x0+4*s+12,y0+3*s+16,'gutter',size=13.4)
F.arrow(x0+1.95*s,y0+2.1*s,x0+3.75*s,y0+2.1*s,stroke='blue',w=2.4);T(F,x0+2.85*s,y0+2.1*s-13,'floor slopes',size=13,color='blue')
F.line(x0+.9*s,y0+3*s,x0+1.5*s,y0+3*s,stroke='white',w=8);F.line(x0+.9*s,y0+3*s,x0+1.3*s,y0+3*s+22,w=3);T(F,x0+.55*s,y0+3*s+16,'gate',size=13.4)
F.rect(x0+1.42*s,y0+3*s+14,60,26,fill='lblue');T(F,x0+1.42*s+68,y0+3*s+27,'foot bath',anchor='start',size=13.4)
F.dim((x0,y0),(x0+4*s,y0),'4 m',off=-18 if 0 else 18);T(F,20,y0+1.5*s,'3 m')
add('3-06',1,F,'Plan of a pen for ten finishers','A pen 4 metres by 3 metres from above. The dry roofed bed is on the left. The trough stands at the front wall. The drinker and the dung place are at the wet end on the right; the floor slopes to a gutter outside. A foot bath lies at the gate.')
F=Figure();X=lambda d:16+d*1.82
P=[(0,42,'suckling','lred'),(42,60,'growing','lgreen')]
W=[(0,6,'suckling','lred'),(6,26,'growing and finishing','lgreen')]
X=lambda w:20+w*13.6
for a,b,t,f in W:F.rect(X(a),96,X(b)-X(a),34,fill=f);T(F,(X(a)+X(b))/2,113,t,halo=False,size=13.4)
an.pigb(F,X(1.6),84,.14,coat=an.PINK);an.pigb(F,X(9),84,.26,coat=an.PINK);an.pigb(F,X(20.5),84,.48,coat=an.PINK)
for w in range(0,27,2):
    F.line(X(w),130,X(w),136,w=1.6)
    if w%4==0 or w==26:T(F,X(w),146,str(w),size=13) if w!=24 else 0
T(F,220,164,'age in weeks')
for w,t,ty,an_ in((0,'birth: warmth, first milk',246,'start'),(2,'from week 2: rich piglet feed',220,'start'),(6,'weaning, about 15 kg',192,'start'),(26,'sale, about 85 kg',192,'end')):
    F.line(X(w),154 if w in(0,26) else 136,X(w),ty+4 if w<26 else ty-10,w=1.4,dash='4 3');T(F,X(w)+(5 if w<26 else 4),ty+2,t,anchor=an_)
add('3-06',2,F,'From the piglet to the market','A line of 26 weeks. Birth with warmth and first milk; rich piglet feed from week 2; weaning at 6 weeks with about 15 kilograms; growing and finishing until sale at 26 weeks with about 85 kilograms.')
# 3-07
F=Figure();L=[('1 Inputs','seed, tools, credit','bag'),('2 Production','paddy on the field','rice'),('3 After harvest','thresh, dry, store','sun'),('4 Processing','parboil, mill, bag','house'),('5 Trade','transport, shops','car'),('6 Consumers','homes, food sellers','pot')]
for k,(a,b,p) in enumerate(L):
    y=8+k*58;F.rect(70,y,250,44,r=6,fill='lgreen' if k<3 else 'lblue',sw=1.8);F.icon(p,98,y+22,32);T(F,128,y+14,a,anchor='start',bold=True,halo=False);T(F,128,y+32,b,anchor='start',halo=False,size=13.4)
    if k<5:F.arrow(195,y+44,195,y+57,w=2.6)
F.arrow(44,8,44,342,w=4,stroke='green');T(F,24,175,'product goes forward',rot=90 if 0 else 90,color='green')
F.arrow(346,342,346,8,w=4,stroke='red');T(F,332,175,'',rot=90);T(F,364,175,'money comes back',rot=90,color='red')
F.arrow(386,8,386,342,both=True,w=2.4,stroke='blue');T(F,200,362,'blue: information goes both ways',color='blue')
add('3-07',1,F,'The value chain of rice','Six boxes from top to bottom: inputs, production, after harvest, processing, trade, consumers. A green arrow leads down: the product. A red arrow leads up: money. A blue arrow with two heads: information.')
# 3-08
F=Figure();F.rect(4,4,392,250,r=12,fill='lgrey',sw=1.8);T(F,200,20,'enabling environment: laws, standards, roads, power',bold=True,size=13.4,halo=False)
F.rect(18,38,364,204,r=10,fill='lblue',sw=1.8);T(F,200,54,'service providers',bold=True,halo=False);T(F,200,74,'transport, repair, banks, insurance, extension, vets',halo=False,size=13.4)
F.rect(32,92,336,138,r=8,fill='white',sw=1.8);T(F,200,108,'direct actors: own the product for a time',bold=True,size=13.4)
A5=['input\ndealer','farmer','aggre-\ngator','proces-\nsor','whole-\nsaler','retailer']
for k,t in enumerate(A5):
    x=40+(k%3)*112;y=124+(k//3)*54
    box(F,x,y,88,38,t.replace('-\n',''),'lgreen',size=13.4) if '-' in t else box(F,x,y,88,38,t,'lgreen',size=13.4)
    if k%3<2:F.arrow(x+88,y+19,x+111,y+19,w=2.4)
F.polyline([(308,162),(308,170),(84,170)],w=2.2);F.arrow(84,169,84,178,w=2.4)
add('3-08',1,F,'Three circles round a product','Three boxes inside each other. Inside: the direct actors input dealer, farmer, aggregator, processor, wholesaler and retailer, joined by arrows. Round them the service providers, and outside the enabling environment.')
D=[('farmer',22000,10000),('miller',6500,5500),('wholesaler',2500,2500),('retailer',1500,3500)];assert sum(b+c for _,b,c in D)==54000
F=Figure();sc=300/54000;y=316;tot=0
for t,b,c in D:
    y1=y-b*sc;y2=y1-c*sc
    F.rect(120,y1,90,b*sc,fill='lgrey',sw=1.6)
    F.rect(120,y2,90,c*sc,fill='mgreen',sw=1.6);F.hatch([(120,y1),(210,y1),(210,y2),(120,y2)],gap=9)
    tot+=b+c
    m=(y+y2)/2;F.line(214,y2+1,214,y-1,w=1.6);T(F,222,m,f'{t}: {num_(b)} + {num_(c)}' if 0 else f'{t}: {b:,} + {c:,}',anchor='start',size=13.4)
    T(F,112,y2+(8 if t!='retailer' else 0),f'{tot:,}',anchor='end',size=13)
    y=y2
T(F,60,y-18,'price so far (naira)',size=13);F.line(110,316,300,316,w=2)
F.rect(60,334,20,14,fill='lgrey',sw=1.6);T(F,88,341,'own costs',anchor='start');F.rect(210,334,20,14,fill='mgreen',sw=1.6);F.hatch([(210,334),(230,334),(230,348),(210,348)],gap=6);T(F,238,341,'margin',anchor='start')
add('3-08',2,F,'Who gets the 54,000 naira for a bag of rice (example)','A standing bar of 54,000 naira cut into own costs and margins: farmer 22,000 and 10,000; miller 6,500 and 5,500; wholesaler 2,500 and 2,500; retailer 1,500 and 3,500. The price rises from 32,000 to 44,000, 49,000 and 54,000.')
# 3-10
F=Figure();F.table([['Challenge','Solution'],['goods spoil','drying, crates, shared cold room'],['bad roads','group transport, processing near the farm'],['no steady power','solar dryers and pumps, repair'],['little capital','savings group, cooperative, start small'],['uneven quality','grading, training, standards'],['jumping prices','contracts, storage, second product'],['little market knowledge','ask buyers first, extension, price messages'],['insecurity, theft','group stores, day transport, good neighbours']],w=392,x=4,widths=[1,1.75],size=13.4,align='start')
add('3-10',1,F,'Challenges and solutions in the value chain','A table with eight challenges, from goods that spoil to insecurity, and a solution beside each, such as drying, group transport, solar power, cooperatives, standards, contracts and group stores.')
S.save()
