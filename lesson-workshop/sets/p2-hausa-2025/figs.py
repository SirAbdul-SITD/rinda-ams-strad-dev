import sys;sys.path[:0]=['/work/ln/tmp/p1-hausa-2025']
from art import *
from fig import _arcd
N='p2-hausa-2025';S=Set(N)
def fig(i,F,t,a,n=1):S.add(f'{N}-{i}',n,F,t,a)
# 1-02
F=Figure()
for i,x,y,m,g in cells(F,('Mu zo da wuri.','Mu saurari juna.','Mu tsaftace aji.','Mu taimaki juna.'),2,192,116,36,size=16):
    ground(F,x+3,x+189,g)
    if i==0:
        F.path(f'M{x+118} {y+44} L{x+152} {y+22} L{x+186} {y+44} Z',fill='mred');F.rect(x+122,y+44,60,g-y-44,fill='lblue');F.rect(x+142,g-34,20,34,fill='white');sun(F,x+24,y+28,9)
        kid(F,x+48,g,.74,False,'mblue',lean=4,legs=((-10,-2),(14,-4)),arms=((-16,-36),(18,-44)));kid(F,x+92,g,.74,True,'mred',lean=4,legs=((-10,-2),(14,-4)),arms=((-16,-36),(18,-44)))
    if i==1:kid(F,x+52,g,.86,True,'mred',mouth='open',arms=((-16,-36),(24,-50)));kid(F,x+136,g,.86,False,'mblue',arms=(((-30,-62),(-15,-82)),(16,-34)))
    if i==2:
        kid(F,x+62,g,.86,False,'mgreen',arms=((8,-40),(26,-46)));F.line(x+98,g-62,x+78,g-10,w=3.4,stroke=BR);F.path(f'M{x+74} {g-14} L{x+84} {g-11} L{x+86} {g} L{x+60} {g-1} Z',fill=YE,w=1.8);[F.dot(x+q,g-3,2) for q in(44,50,55)];bin_(F,x+150,g,1)
    if i==3:kid(F,x+56,g,.86,True,'lgreen',arms=((-16,-36),(28,-34)));kid(F,x+138,g,.86,False,'mblue',arms=((-28,-34),(16,-36)));F.icon('bag',x+97,g-32,36)
fig('1-02',F,'Dokokin ajinmu','Four pictures of rules. Mu zo da wuri: two children walk to school early in the morning. Mu saurari juna: a girl speaks and a boy listens with his hand at his ear. Mu tsaftace aji: a boy sweeps, a bin stands beside him. Mu taimaki juna: two children carry a bag together.')
# 1-07
F=Figure();W=("50 hamsin","60 sittin","70 saba'in","80 tamanin","90 casa'in","100 ɗari")
for i,t in enumerate(W):
    x=4+i*66;h=44+i*32;F.rect(x,236-h,66,h,fill=('lgrey','lblue','lred','lgreen','lblue',YE)[i],sw=1.8);a,b=t.split();T(F,x+33,236-h+13,a,bold=True,size=17);T(F,x+33,236-h+31,b,size=14)
kid(F,301,64,.62,True,'mred',arms=((-16,-52),(18,-58)));F.line(367,32,367,-14,w=3);F.path('M368 -14 L392 -6 L368 2 Z',fill='red')
fig('1-07',F,'Tsaunin lambobi (the hill of numbers)',"Six steps that go up like a hill: 50 hamsin, 60 sittin, 70 saba'in, 80 tamanin, 90 casa'in and 100 ɗari with a flag on top. A child climbs.")
# 2-02
F=Figure()
def bust(F):F.circle(0,0,34,fill=YE);F.path(_arcd(0,0,34,34,25,155)+' Q0 -26 30.8 -14.4 Z',fill='ink',w=1);F.dot(-11,-2,3);F.dot(11,-2,3);F.path('M-12 13 Q0 24 12 13',w=2.4)
PIC['kai_']=bust
PIC['aiki_']=lambda F:(kid(F,-10,48,.94,False,'mgreen',lean=6,arms=((20,-34),(28,-40))),F.line(22,-26,34,30,w=4,stroke=BR),F.path('M34 28 L18 34 L20 40 L38 34 Z',fill='mgrey',w=1.8))
PIC['zauna_']=lambda F:(F.rect(-20,8,40,6,fill=TAN,sw=1.8),F.line(-16,14,-16,46,w=3),F.line(16,14,16,46,w=3),F.line(-20,8,-20,-30,w=4),F.circle(-2,-34,13,fill='white'),F.path('M-10 -20 L8 -20 L10 8 L-12 8 Z',fill='mblue'),F.polyline([(8,6),(28,6),(28,44)],w=4),F.dot(3,-36,2),F.path('M0 -28 Q5 -25 8 -29',w=1.6))
for r,(p,parts,c) in enumerate((('kai_',['kai'],0),('aiki_',['ai','ki'],0),('zauna_',['zau','na'],0),('hand',['han','nu'],0),('kank',['kan','ka','na'],0))):
    if p=='kank':PIC['kank']=lambda F:(kankana(F,0,0,1.3))
    y=38+r*74;pic(F,p,42,y,66);x=92
    for i,t in enumerate(parts):
        long=len(t)==3 or t=='ai';F.rect(x+i*62,y-21,56,42,r=5,fill='lred' if t in('kai','ai','zau') else 'lgreen' if len(t)==3 else 'white',sw=1.8);T(F,x+i*62+28,y,t,bold=True,size=23)
    e=x+len(parts)*62;F.arrow(e+2,y,e+24,y,w=2.2);T(F,e+30,y,''.join(parts),bold=True,size=21,anchor='start')
fig('2-02',F,'kai, aiki, zauna, hannu, kankana','Five rows with a picture, boxes with the beats and the word: kai, a head; ai, ki: aiki, work; zau, na: zauna, sit; han, nu: hannu, a hand; kan, ka, na: kankana, a watermelon.')
# 2-04
F=Figure()
for r,(n,w) in enumerate((('120','ɗari da ashirin'),('134','ɗari da talatin da huɗu'),('158','ɗari da hamsin da takwas'))):
    y=4+r*122;F.rect(4,y,392,114,r=6,fill='white',sw=1.6);F.rect(16,y+14,54,54,fill='lblue',sw=2);F.path(' '.join(f'M{16+5.4*i} {y+14} L{16+5.4*i} {y+68} M16 {y+14+5.4*i} L70 {y+14+5.4*i}' for i in range(1,10)),w=.8)
    T(F,43,y+82,'100');a,b=int(n[1]),int(n[2])
    for i in range(a):sticks(F,106+i*38,y+68,10,48)
    T(F,106+(a-1)*19,y+82,str(a*10))
    for i in range(b):F.line(312+i*9,y+68,312+i*9,y+20,w=2.4)
    if b:T(F,312+(b-1)*4.5,y+82,str(b))
    T(F,200,y+101,f'{n}  {w}',bold=True,size=17)
fig('2-04',F,'Ɗari, goma-goma da ɗaya-ɗaya','Three rows with a square of one hundred, bundles of ten and single sticks. 120: ɗari da ashirin. 134: ɗari da talatin da huɗu. 158: ɗari da hamsin da takwas.')
# 2-06
F=Figure();RD,YL,BL='#d7261e','#f5d21f','#2f6fb5'
for r,(c1,n1,c2,n2,c3,n3) in enumerate(((YL,'rawaya',BL,'shuɗi','#3a9a48','kore'),(RD,'ja',YL,'rawaya','#f08a24','ruwan lemo'),(RD,'ja','white','fari','#f3a0b4','ruwan hoda'))):
    y=36+r*92
    for x,c,t in((60,c1,n1),(180,c2,n2),(320,c3,n3)):F.circle(x,y,29,fill=c);T(F,x,y+44,t,bold=True,size=16)
    T(F,120,y,'+',bold=True,size=28);T(F,240,y,'=',bold=True,size=28)
fig('2-06',F,'Mu haɗa launuka (we mix colours)','Three rows of coloured spots. Rawaya, yellow, and shuɗi, blue, make kore, green. Ja, red, and rawaya, yellow, make ruwan lemo, orange. Ja, red, and fari, white, make ruwan hoda, pink.')
# 2-08
F=Figure()
F.rect(4,4,108,218,r=6,fill='white',sw=1.6);F.rect(18,16,40,150,r=8,fill='grey')
for y,c,t in((42,RD,'Tsaya!'),(91,YL,'Shirya!'),(140,'#3a9a48','Tafi!')):F.circle(38,y,16,fill=c);T(F,86,y,t,bold=True,size=14)
F.line(38,166,38,208,w=6);T(F,58,243,'fitilar\nba da hannu',bold=True)
F.rect(120,4,134,132,r=6,fill='white',sw=1.6);F.polygon([pol(187,68,48,22.5+45*i) for i in range(8)],fill=RD);T(F,187,68,'TSAYA',bold=True,size=22,color='white');T(F,187,150,'Tsaya',bold=True,size=16)
F.rect(262,4,134,132,r=6,fill='white',sw=1.6);F.polygon([(329,10),(267,122),(391,122)],fill=RD);F.polygon([(329,28),(283,113),(375,113)],fill='white',w=1.4)
kid(F,314,110,.52,True,'ink');kid(F,342,110,.52,False,'ink');T(F,329,150,'Yara a hanya',bold=True,size=16)
F.rect(120,164,276,96,r=6,fill='mgrey',sw=1.6);zebra(F,196,168,120,88,6);kid(F,236,250,.6,True,'mred',arms=((-14,-34),(20,-36)));kid(F,268,250,.78,True,'mblue',arms=((-14,-32),(16,-36)));pic(F,'car',158,214,58)
T(F,258,274,'Wurin tsallakawa',bold=True,size=16)
fig('2-08',F,'Alamomin hanya','A traffic light with red, Tsaya; yellow, Shirya; green, Tafi. A red sign with eight sides: Tsaya. A red triangle with two children: Yara a hanya. A road with white stripes where a woman and a child cross and a car waits: Wurin tsallakawa.')
# 3-01
F=Figure();M='Janairu Fabrairu Maris Afrilu Mayu Yuni Yuli Agusta Satumba Oktoba Nuwamba Disamba'.split()
import math as _m
for i,t in enumerate(M):
    a=90-30*i;x=200+157*_m.cos(_m.radians(a));y=172-150*_m.sin(_m.radians(a));F.rect(x-38.5,y-19,77,38,r=8,fill=('lblue','lred','lgreen',YE)[i//3],sw=1.7);T(F,x,y-7,str(i+1),bold=True,size=14);T(F,x,y+9,t,bold=True,size=14)
F.arc(200,172,72,110,435,w=3,stroke='red');p=pol(200,172,72,112);q=pol(200,172,72,105);F.arrow(p[0],p[1],q[0]+4,q[1]-1,w=3,stroke='red')
T(F,200,162,'Shekara ɗaya',bold=True,size=16);T(F,200,184,'watanni 12',bold=True,size=16)
fig('3-01',F,'Watannin shekara','Twelve boxes in a ring, from 1 to 12: Janairu, Fabrairu, Maris, Afrilu, Mayu, Yuni, Yuli, Agusta, Satumba, Oktoba, Nuwamba, Disamba. A red arrow goes round from January to December and back.')
# 3-03
F=Figure()
def house(x,g,st):
    F.rect(x-36,g-60,72,60,fill='white')
    if st>1:F.polygon([(x-46,g-60),(x,g-100),(x+46,g-60)],fill='mred')
    if st>2:F.rect(x-26,g-38,20,38,fill=TAN);F.rect(x+8,g-44,20,20,fill='lblue');F.line(x+18,g-44,x+18,g-24,w=1.6);F.line(x+8,g-34,x+28,g-34,w=1.6)
    if st>3:tree(F,x+68,g,.62);sun(F,x+78,g-100,8)
for i,x,y,m,g in cells(F,('bango (wall)','rufi (roof)','ƙofa (door)\ntaga (window)','bishiya (tree)\nrana (sun)'),2,192,126,46,n=True,size=16):ground(F,x+3,x+189,g);house(m-(10 if i==3 else 0),g,i+1)
fig('3-03',F,'Zanen gida, mataki huɗu (a house in four steps)','Four pictures. 1 a square: bango, the wall. 2 with a triangle on top: rufi, the roof. 3 with a door, ƙofa, and a window, taga. 4 with a tree, bishiya, and the sun, rana.')
# 3-05
F=Figure()
for i,x,y,m,g in cells(F,('Yana ɗinki\nda hannu.','Yau Baba ya sayi\nkeken ɗinki.','Audu yana\nmurna.'),3,126,126,46,gap=7,n=True,size=15):
    ground(F,x+3,x+123,g)
    if i==0:
        bench(F,x+48,g,40,26);kid(F,x+48,g,.9,False,'mblue',legs=((-6,-6),(20,-4)),arms=((12,-40),(26,-48)));cloth(F,x+86,g-40,.55,'lred');F.line(x+74,g-46,x+90,g-62,w=1.8)
    if i==1:sewm(F,x+82,g,.74);kid(F,x+28,g,.92,False,'mblue',arms=((-10,-36),(24,-50)))
    if i==2:kid(F,x+66,g,.8,False,'mred',arms=((-24,-64),(24,-64)))
fig('3-05',F,'Keken ɗinki na Baba','Three pictures. 1 A man sews a red cloth by hand: Yana ɗinki da hannu. 2 He stands at a sewing machine: Yau Baba ya sayi keken ɗinki. 3 A boy in a new red shirt lifts his arms: Audu yana murna.')
# 3-07
F=Figure()
for i,x,y,m,g in cells(F,('rediyo','talabijin','kwamfuta','waya'),2,192,112,34,size=18):
    if i==0:radio(F,m,y+66,.95)
    if i==1:tv(F,m,y+56,1.1)
    if i==2:desktop(F,m-6,y+56,.94)
    if i==3:phone2(F,m,y+56,1.05)
fig('3-07',F,"Na'urorin zamani",'Four pictures with names: rediyo, a radio; talabijin, a television; kwamfuta, a computer; waya, a phone. They are not drawn to the same size.')
# 3-09
F=Figure();g=176
for x,p,t,c in((4,'hen','Kaza ta fi amfani!','lred'),(204,'goat','Akuya ta fi amfani!','lblue')):
    F.rect(x,4,192,226,r=6,fill='white',sw=1.6);F.rect(x+10,14,172,32,r=14,fill=c,sw=1.6);T(F,x+96,30,t,bold=True,size=16);F.rect(x+10,54,78,62,fill='white',sw=1.4);pic(F,p,x+49,86,54)
    for j,(q,gi) in enumerate(((112,True),(158,False)) if x<9 else ((112,False),(158,True))):kid(F,x+q,g,.74,gi,'mred' if x<9 else 'mblue',arms=((-14,-34),(20,-54)) if j==0 else ((-14,-34),(14,-34)),mouth='open' if j==0 else 'smile')
    ground(F,x+4,x+188,g)
    if x<9:[pic(F,'egg',x+26+q,146,26) for q in(0,24,48)];T(F,x+96,200,'saboda tana\nba mu ƙwai',bold=True,size=15)
    else:pic(F,'milk',x+34,146,34);pic(F,'meat',x+70,148,36);T(F,x+96,200,'saboda tana ba mu\nnama da madara',bold=True,size=15)
fig('3-09',F,'Kaza ko akuya?','Two sides of a debate. Left two pupils with a picture of a hen and eggs: Kaza ta fi amfani, saboda tana ba mu ƙwai. Right two pupils with a picture of a goat, milk and meat: Akuya ta fi amfani, saboda tana ba mu nama da madara.')
S.save()
