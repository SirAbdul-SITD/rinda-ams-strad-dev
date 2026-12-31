"""p2-english-2025: writes out/p2-english-2025.json and figures. Can run again and again."""
from texts import *
from kit25 import *
from fig import *
from letters import *
from pics import *
O='p2-english-';Y=Year('p2-english')
FL,CO,RI,VO,RE,OC,IN,VS,AA,PL,SP,AP,CT,SF,PM,HW=OFF=['Fluency','Comprehension','Reading comprehension (informational texts)','Vocabulary development','Registers','Oral comprehension','Introducing individuals','Vowel sounds: aural discrimination','Adjectives and adverbs','Regular and irregular plurals','Simple present and past','Apostrophe in possessives','Present and past continuous','Sentence formation','Punctuation marks','Handwriting']
for o,t,w,c in [('1-01',1,1,[SF]),('1-02',1,2,[IN]),('1-03',1,3,[VS]),('1-04',1,4,[HW]),('1-05',1,5,[AA]),('1-07',1,6,[CO,OC]),('1-08',1,7,[SP]),('1-10',1,9,[VS]),
 ('2-01',2,1,[PL]),('2-03',2,2,[VS]),('2-04',2,3,[SP]),('2-06',2,5,[VS]),('2-07',2,6,[AP,PM]),('2-08',2,7,[VO]),('2-09',2,9,[FL,PM]),
 ('3-01',3,1,[CT]),('3-02',3,3,[RI]),('3-03',3,4,[VS]),('3-04',3,5,[SP]),('3-05',3,6,[AA]),('3-06',3,7,[CO]),('3-10',3,11,[SF])]:Y.keep(O+o,t,w,c)
Y.adapt(O+'3-07',3,8,[OC],{'previous_knowledge':'Pupils hear in, on and under every day and can follow one command.'})
Y.new(1,8,[RE],REG1)
Y.new(1,10,[CO],ROAD,care='Play the crossing only in the classroom or the yard. On a real road a child crosses with a grown-up. Pupils do not pick up glass, metal, needles or dirty things, and they wash their hands with soap after picking up rubbish.')
Y.adapt(O+'2-05',2,4,[AP],{'previous_knowledge':'Pupils have heard and used my, your, his and her when they speak in class.'})
Y.new(2,8,[VO],SYN)
Y.new(2,10,[RE],REG2,care='Use a carton, a cloth and an empty spoon in the play, no real tablets, syrup or needles. Say clearly: medicine comes only from a grown-up, and it is not a sweet.')
Y.adapt(O+'2-10',2,11,[OC],{'previous_knowledge':'Pupils have listened to stories and can answer who, where, what and why. They have told a story again in Primary 1.'})
Y.new(3,2,[CT],WAS)
Y.new(3,9,[CO,RI],TAX)
Y.adapt(O+'3-09',3,10,[PM,FL],{
 'objectives':[('4. answer questions about the talk','4. show the comma and the colon and say what they do\n5. answer questions about the talk')],
 'materials':[('Figure 1, fruits','Figures 1 and 2, fruits')],
 'presentation':[('We do not read the name aloud when we play the talk.','Behind the name stand two dots, one above the other. This mark is a colon. It says: now come the words. We do not read the name aloud when we play the talk. Then draw Figure 2 and show the comma. It is a small mark with a tail. We make a very short stop there. It stands between the things in a list and before "please": "I want mangoes, bananas and oranges, please."'),
  ('! exclamation mark: I call out or I am surprised.','! exclamation mark: I call out or I am surprised.\n, comma: a very short stop\n: colon: now come the words or a list')],
 'evaluation':[('\nAnswers:\n1. A','\n7. Which mark stands behind the name of the speaker in our talk?\nAnswers:\n1. A'),('6. What is your name?','6. What is your name?\n7. A colon')],
 'assignment':[('3. Write one question','3. Put in the commas: I need a pen a book and a ruler please.\n4. Write one question'),('(c) .','(c) .\n3. I need a pen, a book and a ruler, please.')]})
Y.official(OFF);check(Y);Y.save()
# ---- figures
N='p2-english-2025';S=Set(N);YE='#f7d978';BR='#c98a6c'
def fig(i,n,F,t,a):S.add(f'{N}-{i}',n,F,t,a)
def grow(F,x,y,s,name):
    "extra small pictures, centre x,y"
    if name=='chalk':
        for i,c in enumerate(('white','lblue',YE)):F.rect(x-22,y-14+i*13,44,9,r=3,fill=c,sw=1.6)
    elif name=='price':F.path(f'M{x-28} {y-14} L{x+12} {y-14} L{x+28} {y} L{x+12} {y+14} L{x-28} {y+14} Z',fill=YE);F.circle(x+15,y,3,fill='white',w=1.4);F.text(x-8,y,'₦50',size=15,bold=True,halo=False)
    elif name=='trader':kid(F,x-10,y+28,.56,True,'mred',arms=((-15,-36),(26,-46)));F.rect(x+2,y+4,30,6,fill=BR,sw=1.6);F.line(x+6,y+10,x+6,y+28,w=2.4);F.line(x+28,y+10,x+28,y+28,w=2.4);[F.circle(x+q,y-1,4.6,fill='mred',w=1.3) for q in(9,19)]
    elif name=='nurse':kid(F,x,y+28,.58,True,'white');F.rect(x-9,y-34,18,8,r=2,fill='white',sw=1.6);F.path(f'M{x} {y-33} L{x} {y-27} M{x-3} {y-30} L{x+3} {y-30}',w=1.8,stroke='red')
    elif name=='patient':
        F.line(x-32,y+4,x-32,y+26,w=3);F.line(x+32,y+8,x+32,y+26,w=3);F.rect(x-32,y+10,64,8,fill='mblue',sw=1.6);F.circle(x-20,y-1,9,fill='white');F.path(f'M{x-23} {y-2} L{x-21} {y-2} M{x-18} {y-2} L{x-16} {y-2}',w=1.6);F.path(f'M{x-10} {y+10} C{x-4} {y-6} {x+20} {y-4} {x+30} {y+10} Z',fill='lblue',w=1.8)
    elif name=='bandage':F.path(f'M{x-34} {y+8} L{x+18} {y-8} L{x+22} {y+4} L{x-30} {y+20} Z',fill=BR,w=1.8);F.path(f'M{x-16} {y+1} L{x+2} {y-4.5} L{x+7} {y+10} L{x-11} {y+15.5} Z',fill='white',w=1.8);F.path(f'M{x-10} {y-1} L{x-5} {y+14} M{x-4} {y-3} L{x+1} {y+12}',w=1);F.circle(x+25,y-4,8,fill=BR,w=1.8)
    elif name=='card':F.rect(x-28,y-18,56,38,r=3,fill='white');F.circle(x-16,y-6,6,fill='lred',w=1.4);F.line(x-4,y-6,x+20,y-6,w=1.8);[F.line(x-20,y+q,x+20,y+q,w=1.2) for q in(5,12)]
    elif name=='farmer':kid(F,x-6,y+28,.58,False,'mgreen',arms=((-15,-36),(20,-50)));F.line(x+6,y-10,x+16,y+28,w=3,stroke=BR);F.path(f'M{x-22} {y-22} L{x+4} {y-22} L{x-2} {y-32} L{x-16} {y-32} Z',fill=YE,w=1.6)
    elif name=='barn':
        F.rect(x-24,y-4,48,30,fill=BR,sw=1.8);F.path(f'M{x-32} {y-4} L{x} {y-30} L{x+32} {y-4} Z',fill=YE);[pic(F,'yam',x+q,y+15,18) for q in(-13,0,13)]
    elif name=='harvest':[pic(F,'yam',x+a,y+b,30) for a,b in((-16,12),(14,12),(0,-8))]
    elif name=='seed':
        pic(F,'seed',x-14,y+4,38);F.line(x+18,y+22,x+18,y-2,w=2.4,stroke='green');F.path(f'M{x+18} {y+2} C{x+8} {y-12} {x+2} {y-8} {x+2} {y-6} C{x+6} {y+2} {x+12} {y+4} {x+18} {y+2} C{x+24} {y-14} {x+34} {y-10} {x+34} {y-8} C{x+32} {y} {x+26} {y+4} {x+18} {y+2} Z',fill='mgreen',w=1.4);F.line(x+6,y+22,x+34,y+22,w=2)
    else:pic(F,name,x,y,s)
def groups(F,G,h):
    w=392/len(G)
    for i,(t,L) in enumerate(G):
        x=4+i*w;F.rect(x+2,2,w-4,h,r=6,fill='white',sw=1.6);F.rect(x+2,2,w-4,28,r=6,fill='lblue',sw=1.6);F.text(x+w/2,17,t,bold=True,size=17,halo=False)
        yield x+w/2,L
F=Figure()
for x,L_ in groups(F,(('home',(('bed','bed'),('pot','pot'),('spoon','spoon'),('broom','broom'))),('school',(('chalk','chalk'),('table','desk'),('book','book'),('bell','bell'))),('market',(('market','stall'),('basket','basket'),('price','price'),('trader','trader')))),376):
    for j,(p,t) in enumerate(L_):grow(F,x,64+j*86,54,p);F.text(x,104+j*86,t,size=16)
fig('1-08',1,F,'Three places and their words','Three groups of pictures. Home: bed, pot, spoon, broom. School: chalk, desk, book, bell. Market: stall, basket, price, trader.')
F=Figure()
for i,t in enumerate(('They walk on the left side.','They stop and look.','They cross.','The sachet goes into the bin.')):
    x,y=4+i%2*199,2+i//2*196;F.rect(x,y,193,186,r=6,fill='white',sw=1.6);F.circle(x+16,y+16,11,fill='lred',w=1.6);F.text(x+16,y+16,str(i+1),bold=True,size=15,halo=False);F.text(x+96,y+172,t,size=13.5)
    def two(a,b,g,**k):kid(F,a,g,.62,True,'mred',**k);kid(F,b,g,.8,False,'mblue',arms=((-15,-36),(15,-36)))
    if i==0:
        F.path(f'M{x+3} {y+158} L{x+44} {y+30} L{x+92} {y+30} L{x+118} {y+158} Z',fill='mgrey',w=1.6);F.line(x+67,y+40,x+61,y+150,w=2.4,stroke='white',dash='12 9');two(x+136,x+166,y+146)
        a,b=x+88,y+126;F.rect(a-13,b+12,7,9,fill='ink',sw=1);F.rect(a+6,b+12,7,9,fill='ink',sw=1);F.rect(a-16,b-4,32,18,r=4,fill='mblue',sw=1.8);F.path(f'M{a-13} {b-4} L{a-9} {b-17} L{a+9} {b-17} L{a+13} {b-4} Z',fill='lblue',w=1.8);F.rect(a-14,b+1,6,5,fill='red',sw=1);F.rect(a+8,b+1,6,5,fill='red',sw=1);F.arrow(a-3,b-24,a-6,b-46,w=2.2,size=9,stroke='red')
    if i==1:
        F.rect(x+2,y+112,189,42,fill='mgrey',sw=1.4)
        for q in range(4):F.rect(x+102+q*16,y+114,9,38,fill='white',sw=0)
        two(x+44,x+72,y+110);F.curvearrow([(x+80,y+34),(x+92,y+26),(x+104,y+34)],both=False,stroke='red',w=2.2,size=9);F.curvearrow([(x+60,y+34),(x+48,y+22),(x+36,y+34)],stroke='red',w=2.2,size=9);balloon(F,x+118,y+12,66,28,'Stop!',x+92,y+60,15)
    if i==2:
        F.rect(x+2,y+96,189,58,fill='mgrey',sw=1.4)
        for q in range(5):F.rect(x+22+q*17,y+98,10,54,fill='white',sw=0)
        two(x+42,x+74,y+146);pic(F,'bus',x+148,y+104,66)
    if i==3:
        F.line(x+4,y+154,x+189,y+154,w=1.6,stroke='grey');kid(F,x+50,y+154,.8,True,'mred',arms=((-15,-36),(34,-56)));pic(F,'refuse bin',x+140,y+122,64)
        F.rect(x+100,y+62,15,19,r=3,fill='lblue',sw=1.6);F.arrow(x+112,y+84,x+124,y+100,stroke='red',w=2,size=8)
fig('1-10',1,F,'Bisi walks to school','Four pictures. 1: Bisi and Tunde walk on the left side of the road and a car comes. 2: They stop at the white stripes and look to both sides. 3: They cross while a bus waits. 4: Bisi puts the empty sachet into the bin.')
F=Figure()
for i,(a,b) in enumerate((('big','large'),('small','little'),('happy','glad'),('begin','start'),('shut','close'),('quick','fast'))):
    x,y=4+i%2*199,2+i//2*112;F.rect(x,y,193,104,r=6,fill='white',sw=1.6);cx,cy=x+96,y+40
    if i==0:pic(F,'elephant',cx,cy+2,78)
    if i==1:pic(F,'ant',cx,cy+8,26);F.arrow(cx+42,cy-16,cx+20,cy+2,w=1.8,size=8,stroke='red')
    if i==2:F.circle(cx,cy+2,30,fill=YE);F.dot(cx-10,cy-6,3.4);F.dot(cx+10,cy-6,3.4);F.path(f'M{cx-15} {cy+8} Q{cx} {cy+27} {cx+15} {cy+8}',w=2.6)
    if i==3:F.line(cx-50,cy-26,cx-50,cy+32,w=4,stroke='red');kid(F,cx-26,cy+34,.62,False,'mblue',legs=((-15,0),(16,0)),arms=((-18,-40),(18,-46)));F.arrow(cx,cy+6,cx+52,cy+6,w=2.6);F.line(cx-60,cy+34,cx+60,cy+34,w=1.6,stroke='grey')
    if i==4:pic(F,'door',cx,cy+2,70)
    if i==5:pic(F,'car',cx+14,cy+6,66);[F.line(cx-62,cy+q,cx-28,cy+q,w=2) for q in(-8,2,12)]
    F.text(x+48,y+90,a,bold=True,size=17);F.text(cx,y+90,'=',bold=True,size=17);F.text(x+145,y+90,b,bold=True,size=17)
fig('2-08',1,F,'Twins of words','Six pictures with two words of the same meaning: big and large (elephant), small and little (ant), happy and glad (face), begin and start (a child runs from a line), shut and close (door), quick and fast (car).')
F=Figure()
for x,L_ in groups(F,(('clinic',(('nurse','nurse'),('patient','patient'),('medicine','medicine'),('bandage','bandage'),('card','card'))),('farm',(('farmer','farmer'),('hoe','hoe'),('seed','seed'),('harvest','harvest'),('barn','barn')))),454):
    for j,(p,t) in enumerate(L_):grow(F,x-44,68+j*85,54,p);F.text(x+12,68+j*85,t,size=17,anchor='start')
fig('2-10',1,F,'Words of the clinic and the farm','Two groups of pictures. Clinic: nurse, patient, medicine, bandage, card. Farm: farmer, hoe, seed, harvest, barn.')
F=Figure();F.rect(4,2,392,262,r=6,fill='white',sw=1.6);ground(F,8,392,136);ground(F,8,392,252)
pic(F,'cloud',330,30,62);pic(F,'cloud',62,28,56)
for x,y in((40,56),(58,62),(76,56),(310,60),(328,66),(346,60)):F.line(x,y,x-4,y+10,stroke='blue',w=2)
kid(F,120,136,.9,True,'mred',arms=((-15,-36),(26,-72)));F.line(146,72,146,136,w=3);F.line(252,72,252,136,w=3);F.line(146,74,252,74,w=1.8);F.path('M160 74 L188 74 L188 104 L160 104 Z',fill='mblue',w=1.6);F.path('M202 74 L238 74 L234 110 L206 110 Z',fill='mgreen',w=1.6)
kid(F,30,136,.6,True,'mgreen',arms=((-20,-52),(20,-52))) if 0 else None
F.circle(298,120,14,w=2.6);F.circle(344,120,14,w=2.6);F.path('M298 120 L312 98 L336 98 L344 120 M312 98 L322 120 L336 98 M322 120 L298 120 M344 120 L333 88 L340 86',w=2.2,stroke='red');kid(F,376,136,.76,False,'mblue',arms=((-34,-44),(-30,-36)));pic(F,'sponge',345,97,18)
for x in(48,92):pic(F,'hen',x,226,46)
F.path('M66 248 L72 248 M106 249 L112 249 M112 246 L116 246 M28 249 L33 249 M118 250 L123 250',w=3,stroke='#d99a1c')
for x,c in((214,'mred'),(322,'mgreen')):
    kid(F,x,238,.78,True,c,arms=((-28,-46),(28,-46)));F.path(f'M{x-22} {238-36} C{x-46} 264 {x+46} 264 {x+22} {238-36}',w=2.4,stroke='blue')
F.text(120,148,'Mama',size=15);F.text(370,148,'Kunle',size=15);F.text(268,166,'two girls',size=15) if 0 else None
fig('3-02',1,F,'What were they doing when the rain came?','A yard with rain clouds. Mama is hanging up clothes on a line. Kunle is washing his bicycle. Two hens are eating corn. Two girls are skipping with ropes.')
F=Figure()
def flow(x,y,w,h,t):F.rect(x,y,w,h,r=8,fill='lblue',sw=1.6);F.text(x+w/2,y+h/2,t,bold=True,size=16,halo=False)
for i,(g,c) in enumerate(((1,'mred'),(0,'mblue'),(1,'mgreen'),(0,YE))):kid(F,56+i*96,74,.7,bool(g),c);F.circle(76+i*96,38,8,fill=YE,w=1.8);F.arrow(60+i*96,84,150+i*33,112,w=2)
flow(66,116,268,34,'tax: many small parts');F.arrow(200,152,200,174,w=2.6);flow(66,178,268,34,'the government')
for i,p in enumerate(('road','school','clinic','tap')):x=52+i*99;F.arrow(140+i*40,214,x,238,w=2);pic(F,p,x,272,60);F.text(x,316,('roads','schools','clinics','clean water')[i],size=15)
F.text(200,340,'They belong to all of us.',bold=True,size=16)
fig('3-09',1,F,'From many hands to all of us','Four people with a coin each. Arrows go to a box, tax: many small parts, then to the government, and from there to roads, schools, clinics and clean water. They belong to all of us.')
F=Figure()
for r,(m,n,a,b) in enumerate(((',','comma','a very short stop',(('I want mangoes, bananas',),('and oranges, please.',))),(':','colon','now come the words',(('Ngozi: Good morning, ma.',),)))):
    y=4+r*104;F.rect(4,y,392,96,r=6,fill='white',sw=1.6);F.line(20,y+62,66,y+62,w=1.4)
    if m==',':F.circle(43,y+57,6,fill='red',stroke='none');F.path(f'M47 {y+58} Q48 {y+70} 37 {y+78}',stroke='red',w=4.5)
    else:F.circle(43,y+57,6.5,fill='red',stroke='none');F.circle(43,y+33,6.5,fill='red',stroke='none')
    F.text(82,y+20,n+': '+a,anchor='start',bold=True,size=16)
    for q,(t,) in enumerate(b):F.text(82,y+(48 if len(b)>1 else 58)+q*24,t,anchor='start',size=19)
fig('3-10',2,F,'Comma and colon','Two rows with a big mark, its name and a sentence. Comma, a very short stop: I want mangoes, bananas and oranges, please. Colon, now come the words: Ngozi: Good morning, ma.')
S.save()
