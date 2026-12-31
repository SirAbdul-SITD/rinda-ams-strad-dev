import sys,math,random,json;sys.path.insert(0,'/work/ln')
from fig import *
S=Set('s2-biology-2025')
def add(i,n,F,t,a):S.add('s2-biology-2025-'+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def box(F,x,y,w,h,t,fill='lblue',**k):F.rect(x-w/2,y-h/2,w,h,r=6,fill=fill);T(F,x,y,t,halo=False,**k)
def copy(i,n,old,m):
    k=old.rsplit('-',2)[0];g=json.load(open(f'/work/ln/out/{k}.figures.json'))[f'{old}-{m}'];nn=[x for x in json.load(open(f'/work/ln/out/{k}.json'))['notes'] if x['id']==old][0]
    f=[x for x in nn['figures'] if x['n']==m][0];S.add('s2-biology-2025-'+i,n,g,f['title'],f['alt'])
copy('2-09',3,'s3-biology-1-05',1);copy('3-03',1,'s2-biology-3-09',2);copy('3-03',2,'s2-biology-3-10',1);copy('3-03',3,'s2-biology-3-10',2);copy('3-04',3,'s3-biology-2-04',2);copy('3-06',2,'s2-biology-3-06',1)
# 3-04 pollen tube: the old drawing without the third dot, which nobody names
_g=json.load(open('/work/ln/out/s3-biology.figures.json'))['s3-biology-2-03-1'];_d='<circle cx="255" cy="190" r="2.6" fill="#222" stroke="none"/>';assert _g.count(_d)==1
_f=[x for n in json.load(open('/work/ln/out/s3-biology.json'))['notes'] if n['id']=='s3-biology-2-03' for x in n['figures'] if x['n']==1][0];S.add('s2-biology-2025-3-04',1,_g.replace(_d,''),_f['title'],_f['alt'])
# 1-01
F=Figure();F.seed('bean');add('1-01',1,F,'A bean seed from outside and opened','Left, the outside of the seed with testa, hilum and micropyle. Right, the opened seed with cotyledon, radicle and plumule.')
# 1-02 microscope
F=Figure()
F.path('M130 300 L270 300 L262 278 L138 278 Z',fill='mgrey')            # base
F.path('M246 280 C300 236 296 120 232 92 L222 112 C266 136 268 220 224 280 Z',fill='lgrey')   # arm
F.rect(136,206,122,10,fill='mgrey')                                       # stage
with F.at(190,60):
    F.rect(-13,-32,26,92,fill='white');F.rect(-10,-46,20,16,fill='mgrey')
F.rect(202,96,26,16,fill='lgrey')
F.polygon([(166,120),(214,120),(208,134),(172,134)],fill='mgrey')
F.rect(182,134,16,46,fill='white');F.rect(185,180,10,8,fill='lblue')
with F.at(172,132,1,35):F.rect(-7,0,14,26,fill='white')
with F.at(208,132,1,-35):F.rect(-7,0,14,20,fill='white')
F.rect(160,199,60,6,fill='lblue',sw=1.6);F.path('M150 206 L156 196 L172 199 M230 206 L224 196 L210 199',w=2.4)
F.ellipse(190,222,20,5,fill='white')
F.line(190,266,190,278,w=4);F.ellipse(190,254,22,8,rot=20,fill='lblue')
F.circle(268,150,14,fill='white');F.circle(272,196,8,fill='white')
for sd,xx,L in(('left',100,[('eyepiece',180,22),('body tube',177,64),('nosepiece',170,127),('objective',182,160),('clip',156,197),('slide',166,202),('stage',138,213),('diaphragm',172,223),('mirror',170,252)]),('right',306,[('arm',262,120),('coarse knob',281,148),('fine knob',279,196),('base',262,290)])):F.labels(L,side=sd,x=xx)
add('1-02',1,F,'Parts of a light microscope','A microscope from the side. Left labels: eyepiece, body tube, nosepiece, objective, slide, stage, diaphragm, mirror. Right labels: arm, coarse knob, clip, fine knob, base.')
F=Figure();x,y,R=200,120,102;F.circle(x,y,R,fill='white',w=3);w=2*R/6
for r in(-1,0,1):
    h=40;yy=y+r*h;half=math.sqrt(R*R-max(abs(yy-h/2-y),abs(yy+h/2-y))**2) if r else R
    for i in range(6):
        a=x-R+i*w
        if r and (a<x-half-1 or a+w>x+half+1):continue
        F.rect(a+1.5,yy-h/2+1.5,w-3,h-3,r=5,fill='lgreen',sw=1.5);F.circle(a+w*.62,yy+4,4.5,fill='mgrey',w=1.2)
F.circle(x,y,R,w=3);F.dim((x-R,y),(x+R,y),'field of view 1.8 mm at × 100',off=124)
for i in range(6):T(F,x-R+(i+.5)*w,y-10,str(i+1),size=13,bold=True,halo=False)
add('1-02',2,F,'Six cells fit across the field','A round field of view, 1.8 mm wide at a magnification of 100. Six cells with numbers 1 to 6 lie side by side across the middle.')
# 1-03 board
F=Figure()
F.polygon([(14,34),(112,18),(112,206),(14,222)],fill='white');F.rect(112,18,176,188,fill='white');F.polygon([(288,18),(386,34),(386,222),(288,206)],fill='white')
T(F,200,36,'Rice water or',bold=True);T(F,200,53,'plain water?',bold=True)
F.line(140,180,266,180);F.line(140,180,140,76)
for a,v,t in((172,23,'rice'),(230,19,'plain')):F.rect(a-18,180-v*4,36,v*4,fill='mblue' if v==23 else 'lgrey');T(F,a,180-v*4-9,f'{v} cm',size=13,bold=True);T(F,a,192,t,size=13)
T(F,63,62,'Question',bold=True,size=13);T(F,63,92,'Hypothesis',bold=True,size=13);T(F,63,122,'Plan and\ncontrol',bold=True,size=13);T(F,63,166,'Materials',bold=True,size=13)
T(F,337,62,'Discussion',bold=True,size=13);T(F,337,98,'Conclusion',bold=True,size=13);T(F,337,134,'Next step',bold=True,size=13);T(F,337,170,'Names,\nthanks',bold=True,size=13)
F.rect(150,232,62,34,fill='lblue');F.line(181,232,181,266);T(F,181,280,'logbook',size=13)
for a in(248,278):F.polygon([(a-10,246),(a+10,246),(a+7,266),(a-7,266)],fill='mred');F.line(a,246,a,226,stroke='green');F.ellipse(a-7,230,7,4,fill='mgreen',w=1.2);F.ellipse(a+7,226,7,4,fill='mgreen',w=1.2)
T(F,263,280,'plants',size=13);F.line(10,268,390,268,w=2.4) if 0 else None
add('1-03',1,F,'A project board with three parts','Left: question, hypothesis, plan and control, materials. Middle: the title and a bar chart, rice water 23 cm, plain water 19 cm. Right: discussion, conclusion, next step, names. In front lie the logbook and two plants.')
# 1-04
raw=[13,12,14,13,11,15,13,12,14,13,10,14,13,16,12,13,11,14,15,12];C={k:raw.count(k) for k in range(10,17)};assert list(C.values())==[1,2,4,6,4,2,1] and sum(raw)==260 and len(raw)==20
F=Figure();F.barchart({str(k):v for k,v in C.items()},ylabel='number of pods',xlabel='seeds in a pod',step=1,top=7);add('1-04',1,F,'Seeds in 20 cowpea pods','Bar chart. 10 seeds: 1 pod; 11: 2; 12: 4; 13: 6; 14: 4; 15: 2; 16: 1 pod. The highest bar is in the middle.')
F=Figure();A=F.axes((0,5),(0,40),1,10,h=220,xlabel='round',ylabel='ill people of 40');P=[1,3,8,19,32,38];Q=[1,2,3,5,6,7]
F.polyline([A.p(i,v) for i,v in enumerate(P)],stroke='red',w=2.8);F.polyline([A.p(i,v) for i,v in enumerate(Q)],stroke='blue',w=2.8,dash=True)
for i,v in enumerate(P):F.dot(*A.p(i,v),4,'red')
for i,v in enumerate(Q):a,b=A.p(i,v);F.rect(a-4,b-4,8,8,fill='blue',stroke='blue',sw=1)
T(F,A.X(2.75),A.Y(30),'without vaccine',color='red',bold=True,anchor='end');T(F,A.X(3.9),A.Y(11.5),'24 of 40 vaccinated',color='blue',bold=True)
assert all(b<=3*a for a,b in zip(P,P[1:])) and P[3]-Q[3]==14
add('1-04',2,F,'The infection game: two examples','Two lines over five rounds. Without vaccine 1, 3, 8, 19, 32 and 38 people are ill. With 24 of 40 vaccinated only 1, 2, 3, 5, 6 and 7.')
# 1-05
F=Figure();F.rect(24,44,352,176,r=40,fill='lgreen',stroke='green',sw=2.5)
box(F,122,134,130,72,'LIGHT STAGE\nin the grana','mgreen',bold=True);box(F,284,134,130,72,'DARK STAGE\nin the stroma','white',bold=True)
F.arrow(100,8,100,94,stroke='red',w=3);T(F,92,20,'light',anchor='end',bold=True,color='red');F.arrow(150,8,150,94,stroke='blue',w=2.6);T(F,158,20,'water',anchor='start',bold=True,color='blue')
F.arrow(284,8,284,94,w=2.6);T(F,292,20,'carbon dioxide',anchor='start',bold=True)
F.arrow(122,172,122,250,w=2.6);T(F,122,264,'oxygen',bold=True);F.arrow(284,172,284,250,w=2.6);T(F,284,264,'sugar',bold=True)
F.path('M190 118 L212 118',w=2.4);F.arrow(190,134,216,134,w=2.6) if 0 else None
F=Figure();F.rect(12,46,376,190,r=44,fill='lgreen',stroke='green',sw=2.5);T(F,200,62,'chloroplast',color='green',bold=True)
box(F,88,142,118,60,'LIGHT STAGE\nin the grana','mgreen',bold=True);box(F,312,142,118,60,'DARK STAGE\nin the stroma','white',bold=True)
F.arrow(62,6,62,109,stroke='red',w=3);T(F,54,18,'light',anchor='end',bold=True,color='red');F.arrow(112,6,112,109,stroke='blue',w=2.6);T(F,120,18,'water',anchor='start',bold=True,color='blue')
F.arrow(312,6,312,109,w=2.6);T(F,304,18,'carbon dioxide',anchor='end',bold=True)
F.arrow(88,174,88,262,w=2.6);T(F,88,276,'oxygen',bold=True);F.arrow(312,174,312,262,w=2.6);T(F,312,276,'sugar',bold=True)
F.arrow(150,142,250,142,w=3);T(F,200,118,'hydrogen\nand ATP',bold=True)
add('1-05',1,F,'Light stage and dark stage of photosynthesis','A chloroplast. Light and water go into the light stage in the grana; oxygen comes out. Hydrogen and ATP go from it to the dark stage in the stroma. Carbon dioxide goes in there, and sugar comes out.')
F=Figure();Y='#f3e08a'
def lf(x,y,base,veins='green',edge=None,spots=False,k=1):
    P=[(x,y-46*k),(x+24*k,y-22*k),(x+27*k,y+8*k),(x,y+44*k),(x-27*k,y+8*k),(x-24*k,y-22*k)]
    F.curve(P,closed=True,fill=edge or base,w=1.8)
    if edge:F.curve([(x+(a-x)*.74,y+(b-y)*.8) for a,b in P],closed=True,fill=base,stroke='none',w=0)
    if veins=='broad':
        for d in(-20,-4,12):
            for s in(-1,1):F.line(x,y+(d+12)*k,x+s*17*k,y+(d-2)*k,stroke='#93c08b',w=6)
        F.line(x,y-40*k,x,y+42*k,stroke='#93c08b',w=8)
    F.line(x,y-40*k,x,y+58*k,w=1.6)
    for d in(-20,-4,12):
        for s in(-1,1):F.line(x,y+(d+12)*k,x+s*18*k,y+(d-3)*k,w=1.1)
G='mgreen'
for x,t,u,a in((50,'healthy','green',(G,)),(150,'nitrogen','old leaf\nyellow all over',(Y,)),(250,'magnesium','old leaf yellow\nbetween veins',(Y,'broad')),(350,'potassium','old leaf with\nbrown edge',(G,'green','#a8703c'))):
    lf(x,54,*a);T(F,x,130,t,bold=True);T(F,x,152,u,size=13) if '\n' in u else T(F,x,147,u,size=13)
x=110;y=236
F.line(x,y+44,x,y-34,stroke='green',w=3)
for s,yy,c in((-1,y+26,G),(1,y+12,G),(-1,y-12,Y),(1,y-24,Y)):F.ellipse(x+s*21,yy-4,20,8,rot=s*18,fill=c,w=1.6)
F.ellipse(x,y-42,7,12,fill=Y,w=1.6)
T(F,170,y-30,'iron: young leaves yellow,',anchor='start',bold=True);T(F,170,y-12,'old leaves stay green',anchor='start');F.line(146,y-30,166,y-30,w=1.2)
T(F,170,y+24,'old leaves',anchor='start',size=13);F.line(144,y+12,166,y+22,w=1.2)
add('1-05',2,F,'What leaves show when an element is missing','A healthy green leaf. Nitrogen: an old leaf yellow all over. Magnesium: yellow between green veins. Potassium: brown edge. Iron: a small plant whose young top leaves are yellow while the old leaves stay green.')
# 1-06
F=Figure()
def tube(x,y,c,t,u):
    F.path(f'M{x-13} {y} L{x-13} {y+70} C{x-13} {y+88} {x+13} {y+88} {x+13} {y+70} L{x+13} {y}',fill='white');F.path(f'M{x-13} {y+30} L{x-13} {y+70} C{x-13} {y+88} {x+13} {y+88} {x+13} {y+70} L{x+13} {y+30} Z',fill=c,w=1.6);F.line(x-17,y,x+17,y)
for i,(t,r,a,b,ca,cb) in enumerate((('Starch','iodine solution','brown','blue-black','#c98a3a','#26304f'),('Reducing sugar',"Benedict's, heat",'blue','brick-red','#7db4e6','#b5472c'),('Protein','sodium hydroxide,\ncopper sulphate','pale blue','violet','#d6e6f5','#9a6fb5'))):
    x=66+i*134;T(F,x,8,t,bold=True);T(F,x,34 if '\n' in r else 26,r,size=13);tube(x-28,60,ca,'','');tube(x+28,60,cb,'','');F.arrow(x-11,104,x+11,104,w=2,size=7);T(F,x-30,160,a,size=13);T(F,x+32,160,b,size=13,bold=True)
T(F,66,206,'Fat',bold=True);F.rect(120,190,110,70,fill='#d8b98a');F.ellipse(175,226,24,18,fill='#fbf3df',w=1.4);F.label('spot lets light through',196,222,250,214);T(F,66,226,'brown paper,\nlet it dry',size=13) if 0 else T(F,62,232,'brown paper',size=13)
add('1-06',1,F,'Four food tests','Starch: iodine solution changes from brown to blue-black. Reducing sugar: Benedict\'s solution, heated, from blue to brick-red. Protein: sodium hydroxide and copper sulphate, violet. Fat: a spot on brown paper that lets light through.')
# 1-08 ruminant stomach
F=Figure()
F.curve([(120,60),(180,34),(250,44),(286,90),(280,160),(230,206),(150,206),(98,160),(94,100)],closed=True,fill='lgreen',w=2.4)
F.curve([(112,86),(80,96),(58,126),(66,160),(96,166),(116,140)],closed=True,fill='lblue',w=2.4)
F.curve([(120,186),(96,182),(78,200),(88,228),(118,232),(134,210)],closed=True,fill='lgrey',w=2.4)
F.curve([(132,214),(170,222),(230,226),(268,244),(262,268),(210,272),(150,262),(122,236)],closed=True,fill='lred',w=2.4)
F.path('M18 36 C50 40 76 62 98 88',w=9,stroke='ink');F.path('M18 36 C50 40 76 62 98 88',w=5,stroke='white')
F.path('M264 256 C300 262 330 250 350 268',w=9);F.path('M262 256 C300 262 330 250 350 268',w=5,stroke='white')
T(F,192,118,'1  RUMEN',bold=True);T(F,192,138,'bacteria break\ndown cellulose',size=13) if 0 else T(F,192,146,'bacteria break\ndown cellulose',size=13)
T(F,88,130,'2',bold=True,size=16);T(F,106,208,'3',bold=True,size=16);T(F,196,248,'4',bold=True,size=16)
F.arrow(100,62,56,29,stroke='red',w=2.6);T(F,96,18,'cud back to the mouth',anchor='start',color='red',size=13)
T(F,0,80,'oesophagus',anchor='start',size=13)
T(F,346,290,'to the small intestine',size=13,anchor='end')
T(F,300,50,'2  reticulum:\nmakes the cud',anchor='start',size=13);T(F,300,96,'3  omasum:\ntakes back water',anchor='start',size=13);T(F,300,142,'4  abomasum:\nacid and pepsin',anchor='start',size=13)
add('1-08',3,F,'The stomach of a goat','Four chambers. The oesophagus leads to 1, the large rumen with bacteria that break down cellulose, and 2, the reticulum, which sends the cud back to the mouth. Then 3, the omasum, takes back water, and 4, the abomasum, has acid and pepsin and leads to the small intestine.')
# 1-10 respiration
F=Figure();box(F,120,24,150,30,'glucose (6 C)','lgrey',bold=True);F.arrow(120,40,120,74,w=2.4);T(F,134,57,'glycolysis: 2 ATP',anchor='start');box(F,120,92,190,32,'2 pyruvic acid (3 C each)','lgrey',bold=True)
T(F,392,24,'CYTOPLASM',anchor='end',color='blue',bold=True)
F.rect(10,132,380,188,r=44,fill='lred',sw=2.6);T(F,378,118,'MITOCHONDRION',anchor='end',color='red',bold=True)
F.arrow(100,108,100,168,w=2.4);T(F,110,146,'2 CO₂ leave',anchor='start',size=13)
F.circle(100,226,54,fill='white',w=2.4);T(F,100,226,'Krebs cycle\nin the matrix',bold=True);F.arrow(140,264,166,290,w=2);T(F,172,298,'4 CO₂ leave',anchor='start',size=13)
F.arrow(156,226,226,226,w=2.6);T(F,190,212,'hydrogen',size=13)
box(F,302,226,148,60,'electron transport\nchain on the cristae','white',bold=True,size=13)
F.arrow(276,150,276,194,stroke='blue',w=2.4);T(F,284,162,'oxygen',anchor='start',color='blue',bold=True)
F.arrow(276,258,276,288,stroke='blue',w=2.4);T(F,284,276,'water',anchor='start',color='blue',bold=True);T(F,326,300,'most ATP',bold=True)
add('1-10',1,F,'The way of glucose in aerobic respiration','In the cytoplasm glycolysis splits glucose with 6 carbon atoms into two pyruvic acid with 3 each and gives 2 ATP. In the mitochondrion 2 carbon dioxide leave, the Krebs cycle gives off 4 more and hydrogen; in the electron transport chain hydrogen and oxygen form water, and most ATP is made.')
# 3-05 quadrats
F=Figure();random.seed(8);F.rect(10,10,380,230,fill='lgreen',sw=2.4);N=[2,5,0,3,6,1,4,3];assert sum(N)==24
Q=[(28,26),(120,60),(214,22),(320,40),(50,120),(150,160),(246,110),(326,170)];s=46
for (x,y),n in zip(Q,N):
    F.rect(x,y,s,s,fill='white',stroke='red',sw=2.4);pts=[]
    while len(pts)<n:
        p=(random.uniform(x+8,x+s-8),random.uniform(y+8,y+s-8))
        if all(math.dist(p,q)>9 for q in pts):pts.append(p)
    for p in pts:F.dot(*p,3.4,'green')
    T(F,x+s/2,y+s+11,str(n),bold=True,color='red')
c=0
while c<70:
    p=(random.uniform(18,382),random.uniform(18,232))
    if all(not(x-7<p[0]<x+s+7 and y-7<p[1]<y+s+22) for x,y in Q):F.dot(*p,3,'green');c+=1
T(F,200,258,'red: frames of 1 m²; dots: plants; not to scale')
add('3-05',1,F,'Counting plants with frames','A field seen from above with dots for plants. Eight square frames lie at random places and hold 2, 5, 0, 3, 6, 1, 4 and 3 plants.')
# 3-07 village
F=Figure();F.rect(6,6,388,232,fill='white',sw=1.4)
F.path('M6 130 C120 118 280 142 394 126 L394 142 C280 158 120 134 6 146 Z',fill='lgrey',w=1.2);T(F,200,138,'road to the market',size=13,halo=False)
random.seed(5);H=[(40,40),(40,86),(96,30),(150,54),(150,96),(210,44),(60,176),(120,196),(270,44),(320,84),(360,44),(280,176),(340,176),(364,216),(230,200)]
A,B=(98,82),(318,130)
ill={(40,40):4,(40,86):5,(96,30):4,(150,54):4,(150,96):4,(60,176):3,(210,44):2,(120,196):0}
B=(316,206)
for h in H:
    x,y=h;F.rect(x-11,y-4,22,16,fill='lgrey',sw=1.4);F.polygon([(x-14,y-4),(x,y-15),(x+14,y-4)],fill='mgrey',w=1.4)
    for i in range(ill.get(h,0)):F.dot(x-12+i*6,y+19,2.8,'red')
for (x,y),t in((A,'well A'),(B,'well B')):F.circle(x,y,9,fill='mblue',w=2.4);T(F,x+13,y+1,t,anchor='start',bold=True,color='blue',size=13) if 0 else T(F,x-(0 if t=='well A' else 34),y-(17 if t=='well A' else 0),t,bold=True,color='blue',size=13)
F.rect(116,64,11,12,fill='red',sw=1.4) if 0 else None
F.rect(112,92,10,12,fill='white',sw=1.8);T(F,117,115,'toilet',size=13)
T(F,200,256,'red dots: people who fell ill; blue: wells; not to scale')
assert sum(ill.values())==26
add('3-07',1,F,'Where the sick people of an invented village live','A map with 15 houses, a road, well A on the left with a toilet close to it and well B on the right. The red dots for 26 sick people stand at the houses round well A.')
# 3-08
F=Figure();D={'85':8,'88':4,'91':2,'94':1,'97':.5,'100':.25};F.barchart(D,ylabel='hours allowed in a day',xlabel='loudness (decibels)',step=2,top=8,values=False)
F2=F;add('3-08',1,F,'The louder, the shorter','Bar chart of the time allowed in a day. 85 decibels: 8 hours; 88: 4 hours; 91: 2 hours; 94: 1 hour; 97: half an hour; 100: a quarter of an hour.')
F=Figure();x0,y0,w,h=110,14,86,48
for i in range(3):
    for j in range(3):
        v=(i+1)*(3-j);F.rect(x0+i*w,y0+j*h,w,h,fill='mred' if v>=6 else('lred' if v>=3 else 'white'));T(F,x0+i*w+w/2,y0+j*h+h/2,str(v),bold=True,size=18,halo=False)
for j,t in enumerate(('3 often','2 sometimes','1 seldom')):T(F,x0-8,y0+j*h+h/2,t,anchor='end',size=13)
for i,t in enumerate(('1 small','2 injury','3 death')):T(F,x0+i*w+w/2,y0+3*h+14,t,size=13)
T(F,x0+1.5*w,y0+3*h+34,'harm',bold=True);T(F,14,y0-4,'chance',bold=True,anchor='start');T(F,x0+1.5*w,y0+3*h+56,'6 and 9: act today    3 and 4: act soon    1 and 2: watch',size=13)
add('3-08',2,F,'Risk points: harm times chance','A square with nine fields. Harm from 1 small to 3 death, chance from 1 seldom to 3 often. The product in each field goes from 1 to 9. 6 and 9: act today; 3 and 4: act soon; 1 and 2: watch.')
# 3-10
F=Figure();Q=[('Who?','An expert in this field?'),('What evidence?','A story or a fair test?'),('How many?','One person or thousands?'),('What do others say?','A clinic? A second source?'),('Who earns by it?','Is something for sale?'),('When?','Old? From another place?')]
for i,(a,b) in enumerate(Q):
    x,y=12+(i%2)*192,10+(i//2)*62;F.rect(x,y,184,52,r=7,fill='lblue' if (i//2+i)%2==0 else 'white');T(F,x+92,y+17,f'{i+1}  {a}',bold=True,halo=False);T(F,x+92,y+37,b,size=13 if len(b)<28 else 13,halo=False)
F.arrow(200,192,200,212,w=2.4);box(F,200,232,330,36,'Two answers missing?  Do not pass it on.','lred',bold=True)
add('3-10',1,F,'Six questions for a message','Six boxes: who says it; what evidence; how many; what do others say; who earns by it; when. Below: two answers missing? Do not pass it on.')
F=Figure()
for x0,lo,hi,st in((52,48,53,1),(252,0,60,10)):
    H=150;y0=180;f=lambda v:y0-(v-lo)/(hi-lo)*H
    F.line(x0,y0,x0+130,y0);F.arrow(x0,y0,x0,18,w=2)
    for v in range(lo,hi+1,st):F.line(x0-4,f(v),x0,f(v),w=1.4);T(F,x0-9,f(v),str(v),anchor='end',size=13)
    for a,v,t in((36,50,'field A'),(94,52,'field B')):F.rect(x0+a-19,f(v),38,y0-f(v),fill='lgrey' if a==36 else 'mblue');T(F,x0+a,f(v)-9,str(v),bold=True);T(F,x0+a,y0+13,t,size=13)
T(F,116,216,'axis begins at 48:\nlooks twice as much',size=13,bold=True);T(F,316,216,'axis begins at 0:\n4% more',size=13,bold=True);T(F,200,4,'bags of maize in a year',size=13)
assert 2/50*100==4
add('3-10',2,F,'The same two numbers drawn in two ways','Two bar charts of 50 and 52 bags of maize. Left the axis begins at 48, and the second bar is twice as high. Right the axis begins at 0, and the bars are nearly equal.')
# 3-11
F=Figure()
for k,(p,m) in enumerate((('AS','AA'),('AS','AS'),('AS','SS'))):
    x0,y0,s=30+k*130,64,44
    T(F,x0+s,8,f'{p} and {m}',bold=True);
    for i,g in enumerate(p):T(F,x0+i*s+s/2,y0-14,g,bold=True,color='blue')
    for j,g in enumerate(m):T(F,x0-13,y0+j*s+s/2,g,bold=True,color='red')
    R={}
    for i,g in enumerate(p):
        for j,h in enumerate(m):q=''.join(sorted(g+h));R[q]=R.get(q,0)+1;F.rect(x0+i*s,y0+j*s,s,s,fill={'AA':'white','AS':'lgrey','SS':'mgrey'}[q]);T(F,x0+i*s+s/2,y0+j*s+s/2,q,bold=True,halo=False,size=15)
    for n,(q,c) in enumerate(sorted(R.items())):T(F,x0+s,y0+2*s+18+n*18,f"{q}  {c} in 4",size=14)
T(F,200,226,'blue: gametes of the father; red: gametes of the mother',size=13)
add('3-11',1,F,'Three couples and the genotypes of their children','Three crosses with four fields each. AS and AA: AA 2 in 4, AS 2 in 4. AS and AS: AA 1 in 4, AS 2 in 4, SS 1 in 4. AS and SS: AS 2 in 4, SS 2 in 4.')
k='s2-biology-2025-2-11-1';assert S.figs[k].count('gut (ileum)')==1  # bile enters the duodenum, not the ileum
S.figs[k]=S.figs[k].replace('gut (ileum)','small intestine')
S.save()
