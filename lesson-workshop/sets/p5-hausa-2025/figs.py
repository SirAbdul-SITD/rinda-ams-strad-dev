import sys;sys.path[:0]=['/work/ln/tmp/p1-hausa-2025']
from art import *
from fig import _arcd
N='p5-hausa-2025';S=Set(N)
def fig(i,F,t,a,n=1):S.add(f'{N}-{i}',n,F,t,a)
def mfan(F,x,y,k=1):
    with F.at(x,y,k):
        F.path('M0 34 L-34 -8 C-22 -32 22 -32 34 -8 Z',fill=YE);[F.line(0,34,a,b,w=1.4) for a,b in((-20,-20),(-7,-26),(7,-26),(20,-20))];F.line(0,34,0,48,w=5,stroke=BR)
def efan(F,x,y,k=1):
    with F.at(x,y,k):
        F.line(0,18,0,46,w=5,stroke='grey');F.rect(-20,44,40,7,fill='grey');F.circle(0,-6,28,fill='white')
        for r in(0,120,240):
            with F.at(0,-6,1,r):F.path('M0 0 C-16 -10 -10 -26 0 -25 C10 -24 8 -10 0 0 Z',fill='lblue',w=1.6)
        F.circle(0,-6,5,fill='grey',w=1.5)
def lamp(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-20 28 C-20 12 20 12 20 28 Z',fill='mred');F.path('M-14 14 C-24 -8 -10 -18 -9 -32 L9 -32 C10 -18 24 -8 14 14 Z',fill='white');flame(F,0,12,.42)
def bulb(F,x,y,k=1):
    with F.at(x,y,k):
        F.circle(0,-4,18,fill=YE);F.rect(-8,-32,16,12,fill='grey');F.line(0,-32,0,-44,w=3)
        for a in((-28,-10,-38,-14),(28,-10,38,-14),(-20,16,-28,24),(20,16,28,24),(0,22,0,34)):F.line(*a,w=2.6,stroke='#e0a020')
def grindstone(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-40 28 C-40 12 -20 14 0 16 C22 18 40 8 40 28 Z',fill='lgrey');F.ellipse(-2,8,17,8,fill='grey');[F.circle(a,b,2,fill=YE,w=1) for a,b in((20,8),(26,10),(-26,10),(30,5))]
def mill(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-30 -34 L14 -34 L0 -10 L-16 -10 Z',fill=YE);F.rect(-26,-10,38,30,fill='mblue');F.circle(26,6,14,fill='grey');F.circle(26,6,4,fill='white',w=1.4);F.line(-20,20,-20,32,w=4);F.line(8,20,8,32,w=4);F.path('M-26 6 L-42 14 L-42 24',w=4)
def oranges(F,x,y,k=1):
    with F.at(x,y,k):[F.circle(a,b,9,fill='#f0a030',w=1.8) for a,b in((-18,0),(0,0),(18,0),(-9,-15),(9,-15),(0,-29))];F.path('M-34 4 L34 4 L26 24 L-26 24 Z',fill='#d9a35e')
def book(F,x,y,k=1):
    with F.at(x,y,k):F.rect(-15,-20,30,40,r=3,fill='mblue');F.line(-9,-20,-9,20,w=1.6);F.rect(-3,-12,13,9,fill='white',sw=1.2)
# 1-02
F=Figure();T(F,102,14,'A da (in the past)',bold=True,size=16);T(F,298,14,'Yanzu (now)',bold=True,size=16)
R=(('dutsen niƙa','inji',grindstone,mill),('jaki','mota',None,None),('mafici','fanka',mfan,efan),('fitila','lantarki',lamp,bulb))
for i,(a,b,fa,fb) in enumerate(R):
    y=28+i*86;F.rect(4,y,392,80,r=6,fill='white',sw=1.6);T(F,150,y+40,a,bold=True,size=16)
    if fa:fa(F,58,y+(42 if i!=2 else 34),.82);fb(F,342,y+(42 if i!=2 else 36),.82)
    else:donkey(F,58,y+42,.66);pic(F,'car',342,y+42,70)
    F.arrow(206,y+40,230,y+40,w=2.8,stroke='red');T(F,268,y+40,b,bold=True,size=16)
fig('1-02',F,'A da da yanzu (in the past and now)','Four rows with an old thing, an arrow and a new thing: grinding stone and machine; donkey and car; hand fan and electric fan; oil lamp and electric bulb.')
# 1-05
F=Figure()
F.rect(110,14,150,100,r=6,fill='grey');F.rect(119,22,132,82,fill='white');T(F,185,44,'Sunana Bala.',size=15);F.path('M212 70 L212 88 L217 84 L221 92 L225 90 L221 82 L228 82 Z',fill='ink',w=1);F.rect(178,114,14,12,fill='grey');F.rect(156,125,58,7,fill='grey')
F.rect(292,20,50,112,r=4,fill='lgrey');F.rect(300,30,34,8,fill='white',sw=1.4);F.circle(317,54,5,fill='green',w=1.5);[F.line(302,90+j*8,332,90+j*8,w=1.6) for j in range(4)]
F.rect(98,150,178,48,r=5,fill='lgrey')
for r in range(3):
    for c in range(10):F.rect(104+c*16.8,155+r*12,14,9.4,r=2,fill='white',sw=1)
F.rect(150,190.6,74,5.6,r=2,fill='white',sw=1)
F.path('M300 176 C298 152 334 152 332 176 C332 204 300 204 300 176 Z',fill='white');F.line(316,159,316,174,w=1.8);F.line(301,174,331,174,w=1.8);F.path('M316 158 C316 146 300 150 290 140',w=2)
T(F,54,58,'allon\nkwamfuta',bold=True,size=15);F.arrow(90,58,117,58,w=2);T(F,46,174,'madannai',bold=True,size=15);F.arrow(82,174,97,174,w=2);T(F,366,194,'linzami',bold=True,size=15);T(F,352,8,'akwatin kwamfuta',bold=True,size=15) if 0 else T(F,322,6,'akwatin kwamfuta',bold=True,size=15)
for i,t in enumerate(('Kunna\nkwamfuta.','Buɗe shafi.','Rubuta\nsunanka.','Adana\naikinka.','Rufe\nshafin.','Kashe\nkwamfuta.')):
    x=4+i%3*133;y=216+i//3*58;F.rect(x,y,122,50,r=6,fill='lblue' if i<3 else 'lgreen',sw=1.6);num(F,x+15,y+25,i+1);T(F,x+72,y+25,t,bold=True,size=15)
    if i%3<2:F.arrow(x+122,y+25,x+132,y+25,w=2)
fig('1-05',F,'Sassan kwamfuta da matakan aiki (parts of a computer and the steps of work)','Above: a computer with names: allon kwamfuta, the screen; akwatin kwamfuta, the box; madannai, the keyboard; linzami, the mouse. Below six numbered steps: switch on, open a page, write your name, save your work, close the page, switch off.')
# 1-09
F=Figure()
for i,x,y,m,g in cells(F,('Tsaya a wurin.','Kada ka bi baƙo.','Nemi mai taimako.','Faɗi sunanka da\nlambar waya.'),2,192,118,38,n=True,size=15.5):
    ground(F,x+4,x+188,g)
    if i==0:
        kid(F,x+72,g,.84,True,'mred',mouth='sad');pic(F,'market',x+148,g-36,68)
    if i==1:
        kid(F,x+56,g,.8,True,'mred',mouth='o',arms=((-14,-36),(26,-58)));kid(F,x+128,g,1.06,False,'mgrey',arms=((-26,-46),(14,-36)));cross(F,x+92,y+26)
    if i==2:
        pic(F,'market',x+136,g-36,72);kid(F,x+84,g,.94,True,'mgreen',arms=((-22,-46),(14,-36)));kid(F,x+38,g,.72,True,'mred',arms=((-14,-36),(24,-48)))
    if i==3:
        kid(F,x+42,g,.76,True,'mred',mouth='open');F.rect(x+68,y+16,116,42,r=10,fill='white',sw=1.6);F.path(f'M{x+76} {y+56} L{x+60} {y+68} L{x+90} {y+57}',fill='white',w=1.6);T(F,x+126,y+37,'Sunana Hadiza.\n0800 000 1234',size=14)
fig('1-09',F,'Idan na ɓace (if I am lost)','Four numbered pictures. 1 A girl stands still near a market stall: Tsaya a wurin. 2 She holds up her hand to a stranger: Kada ka bi baƙo. 3 She speaks to a woman at a stall: Nemi mai taimako. 4 She says her name and a phone number: Faɗi sunanka da lambar waya.')
# 1-10
F=Figure()
for i,x,y,m,g in cells(F,('','','',''),2,192,124,8,n=True):
    ground(F,x+4,x+188,g);tree(F,x+142,g,.84)
    if i==0:kid(F,x+34,g,.76,True,'mred',arms=((-14,-36),(22,-56)));kid(F,x+88,g,.76,False,'mblue',arms=((-20,-56),(14,-36)));pic(F,'ball',x+62,y+52,22)
    if i==1:kid(F,x+34,g,.76,True,'mred',mouth='sad',arms=((-22,-86),(14,-36)));kid(F,x+84,g,.76,False,'mblue',mouth='o',arms=((-14,-36),(20,-86)));pic(F,'ball',x+136,g-76,22)
    if i==2:kid(F,x+28,g,.76,True,'mred');kid(F,x+76,g,.76,False,'mblue',arms=((-14,-36),(18,-62)));F.line(x+72,g-30,x+127,g-71,w=4,stroke=BR);pic(F,'ball',x+136,g-80,22)
    if i==3:kid(F,x+30,g,.76,True,'mred',mouth='laugh',arms=((-22,-86),(22,-86)));kid(F,x+76,g,.76,False,'mblue',mouth='laugh',arms=((-22,-86),(22,-86)));pic(F,'ball',x+112,g-12,22)
fig('1-10',F,'Labarin ƙwallo a hotuna huɗu (the story of the ball in four pictures)','Four numbered pictures without words. 1 A girl and a boy throw a ball beside a tree. 2 The ball sits high in the tree; the children look sad. 3 The boy pushes at it with a long stick. 4 The ball lies on the ground and both children lift their arms with joy.')
# 2-01
F=Figure()
def bub(x,y,w,h,t,tx,ty,c='white'):
    a=min(max(tx,x+20),x+w-20);F.path(f'M{a-8} {y+h-2} L{tx} {ty} L{a+8} {y+h-2} Z',fill=c,w=1.6);F.rect(x,y,w,h,r=10,fill=c,sw=1.6);F.line(a-6,y+h,a+6,y+h,w=3,stroke=c);T(F,x+w/2,y+h/2,t,size=15)
bub(4,4,176,46,'Sannu. Rahma ce\nke magana.',66,64,'lred');bub(220,4,176,46,'Sannu, Rahma.\nIna wuni?',334,64,'lblue')
kid(F,60,176,1.1,True,'mred',mouth='open',arms=((-14,-36),((24,-62),(16,-80))));kid(F,340,176,1.1,False,'mblue',arms=(((-24,-62),(-16,-80)),(14,-36)));F.rect(75,79,7,17,r=2,fill='grey',sw=1.4);F.rect(318,79,7,17,r=2,fill='grey',sw=1.4)
ground(F,6,120,177);ground(F,280,394,177);
for j,(a,b) in enumerate((('1','gaisuwa (greeting)'),('2','suna (name)'),('3','saƙo (message)'),('4','godiya (thanks)'),('5','sai an jima (goodbye)'))):T(F,130,74+j*23,a+'  '+b,anchor='start',bold=True)
fig('2-01',F,'Kira cikin ladabi (a polite call)','A girl and a boy with telephones. She says: Sannu. Rahma ce ke magana. He says: Sannu, Rahma. Ina wuni? Between them the five parts of a call: greeting, name, message, thanks, goodbye.')
# 2-02
F=Figure()
for i,x,y,m,g in cells(F,('gaskiya: Ina faɗin\ngaskiya. (truth)','haƙuri: Ina jiran layi.\n(patience)','ladabi: Ina gaishe da\nmanya. (respect)','taimako: Ina taimakon\nƙarami. (help)'),2,192,114,42,size=15):
    ground(F,x+4,x+188,g)
    if i==0:kid(F,x+56,g,.8,False,'mblue',mouth='open',arms=((-14,-36),(26,-46)));F.rect(x+78,g-50,20,24,fill='white',sw=1.5);T(F,x+88,g-38,'9?',size=14);kid(F,x+134,g,1,True,'mgreen',arms=((-24,-44),(14,-36)))
    if i==1:[kid(F,x+22+j*34,g,.72,j%2==0,('mred','mblue','mgreen','mgrey')[j]) for j in range(4)];F.rect(x+154,g-46,10,46,fill='grey');F.path(f'M{x+156} {g-40} L{x+144} {g-40} L{x+144} {g-32}',w=4,stroke='grey');pic(F,'bucket',x+146,g-12,24)
    if i==2:kid(F,x+62,g,.8,True,'mred',lean=8,arms=((-10,-36),(16,-36)));oldman(F,x+130,g,.9,arms=((-20,-58),(16,-34)))
    if i==3:kid(F,x+62,g,.94,True,'mred',arms=((-14,-36),(24,-34)));kid(F,x+110,g,.6,False,'mblue',arms=((-24,-50),(12,-34)));pic(F,'bag',x+36,g-32,24)
fig('2-02',F,'Kyawawan halaye huɗu (four good habits)','Four pictures. Gaskiya, truth: a boy shows his paper to the teacher. Haƙuri, patience: four children wait in a queue at a tap. Ladabi, respect: a girl greets an old man. Taimako, help: a girl holds the hand of a small child and carries the bag.')
# 2-04
F=Figure()
def sap(F,x,g,k=1):
    with F.at(x,g,k):F.path('M0 0 C2 -16 -2 -28 0 -44',w=3.4,stroke=BR);[F.path(p,fill='mgreen',w=1.5) for p in('M0 -44 C-8 -54 -4 -62 2 -66 C8 -58 8 -50 0 -44 Z','M0 -26 C-16 -26 -20 -36 -22 -42 C-10 -44 -2 -38 0 -26 Z','M0 -32 C14 -32 20 -42 22 -48 C10 -50 2 -44 0 -32 Z')]
def pit(F,x,y,w,g,f):
    F.path(f'M{x+2} {g} L{x+w/2-26} {g} L{x+w/2-20} {g+30} L{x+w/2+20} {g+30} L{x+w/2+26} {g} L{x+w-2} {g} L{x+w-2} {y+106} L{x+2} {y+106} Z',fill=TAN,w=1.8)
    if f:F.path(f'M{x+w/2-26} {g} L{x+w/2-20} {g+30} L{x+w/2+20} {g+30} L{x+w/2+26} {g} Q{x+w/2} {g-8} {x+w/2-26} {g} Z',fill='#b98a5e',w=1.8)
def roots(F,x,g):F.path(f'M{x} {g} L{x} {g+18} M{x} {g+4} L{x-10} {g+16} M{x} {g+4} L{x+10} {g+16}',w=2.4,stroke=BR)
L5=('Haƙa rami.','Sa ɗan itace.','Rufe saiwar\nda ƙasa.','Zuba ruwa.','Yi masa shinge.')
for i in range(5):
    x=(4,137,270,70,204)[i];y=4 if i<3 else 164;F.rect(x,y,126,108,r=6,fill='white',sw=1.6);g=y+72;m=x+63;pit(F,x,y,126,g,i>1);num(F,x+15,y+15,i+1);T(F,m,y+126,L5[i],bold=True,size=15.5)
    if i==0:F.path(f'M{x+92} {g} Q{x+106} {g-18} {x+121} {g} Z',fill='#b98a5e',w=1.8);F.line(m+6,g+20,m+34,g-50,w=4,stroke=BR);F.path(f'M{m+8} {g+24} L{m-12} {g+14} L{m+2} {g+12} Z',fill='grey',w=1.8)
    if i==1:sap(F,m,g+6);roots(F,m,g+6);F.arrow(m+34,g-52,m+34,g-14,w=2.6,stroke='red')
    if i>1:sap(F,m,g-3)
    if i==3:
        with F.at(m+36,g-50,1,-28):F.path('M-16 -12 L16 -12 L12 14 L-12 14 Z',fill='mblue')
        for q in(0,6,12):F.line(m+14+q,g-36,m+8+q,g-8,w=1.8,stroke='blue',dash=True)
    if i==4:
        for q in(-40,-24,24,40,-8,8):F.line(m+q,g+2,m+q,g-34,w=4,stroke=BR)
        F.line(m-44,g-26,m+44,g-26,w=2.6,stroke=BR);F.line(m-44,g-12,m+44,g-12,w=2.6,stroke=BR)
fig('2-04',F,'Yadda ake shuka bishiya (how a tree is planted)','Five numbered pictures: 1 a hole is dug with a hoe; 2 a young tree with roots goes into the hole; 3 the hole is filled with soil; 4 water is poured from a bucket; 5 a fence of sticks stands round the little tree.')
# 2-07
F=Figure();F.circle(200,74,42,fill='lblue');F.ellipse(200,74,18,42,fill='none',w=1.4);F.path('M164 52 Q200 62 236 52 M164 96 Q200 86 236 96',w=1.4);T(F,200,74,'intanet',bold=True,size=17)
for x,y,t,k in((48,36,'waya\nKano','p'),(48,118,'kwamfuta\nLagos','l'),(352,36,'kwamfuta\nAbuja','l'),(352,118,'waya\nwata ƙasa','p')):
    F.arrow(x+(34 if x<200 else -34),y-6,200+(-44 if x<200 else 44),74+(-16 if y<70 else 14),both=True,w=2.4,stroke='red')
    if k=='p':F.rect(x-9,y-32,18,32,r=3,fill='grey');F.rect(x-6,y-27,12,20,fill='white',sw=1)
    else:F.rect(x-20,y-32,40,25,r=2,fill='grey');F.rect(x-16,y-29,32,19,fill='white',sw=1);F.path(f'M{x-26} {y} L{x-20} {y-7} L{x+20} {y-7} L{x+26} {y} Z',fill='lgrey',w=1.6)
    T(F,x,y+18,t,bold=True)
for i,t in enumerate(('Rubuta kalmomi kaɗan. (Write a few words.)','Karanta amsa biyu ko uku. (Read answers.)','Kwatanta su. (Compare them.)','Tambayi babba. (Ask a grown-up.)')):
    y=164+i*42;F.rect(14,y,372,34,r=8,fill=('lgreen',YE)[i==3],sw=1.6);num(F,34,y+17,i+1);T(F,212,y+17,t,bold=True,size=15)
    if i:F.arrow(200,y-8,200,y-.5,w=2)
fig('2-07',F,'Intanet da neman bayani (the internet and the search for information)','Above: a globe with the word intanet, joined by arrows with a phone in Kano, a computer in Lagos, a computer in Abuja and a phone in another country. Below four steps: write a few words, read two or three answers, compare them, ask a grown-up.')
# 2-08
F=Figure()
for i,(a,e,s,c) in enumerate((('Ra\'ayi','opinion','Rediyo ya fi amfani.','lblue'),('Dalili','reason',"Domin ana jin sa ko'ina.",YE),('Misali','example','Kakata tana jin\nlabarai a gona.','lgreen'))):
    x=4+i*96;y=148-i*60;F.rect(x,y,396-x,60,fill=c,sw=1.8)
    T(F,x+48,y+21,a,bold=True,size=17);T(F,x+48,y+42,'('+e+')');T(F,(x+88+396)/2+(4 if i==2 else 0),y+30,s,size=15 if i<2 else 13.6,bold=True)
kid(F,50,146,.9,False,'mblue',arms=((-14,-36),(24,-62)),mouth='open')
fig('2-08',F,'Matakai uku na magana mai ƙarfi (three steps of a strong speech)','Three stairs. Lowest: ra\'ayi, opinion, Rediyo ya fi amfani. Middle: dalili, reason, Domin ana jin sa ko\'ina. Top: misali, example, Kakata tana jin labarai a gona. A boy stands on the first stair and points at the next one.')
# 2-10
F=Figure()
for i,(t,e,ws,c) in enumerate((('bikin addini','of a religion',('Sallah','Kirsimeti'),'lblue'),('bikin gargajiya','traditional',('Argungu','sabuwar doya'),YE),('bikin ƙasa','of the country',("Ranar\n'Yancin Kai",),'lgreen'))):
    x=4+i*133;F.rect(x,4,126,262,r=6,fill='white',sw=1.6);F.rect(x,4,126,46,r=6,fill=c,sw=1.6);T(F,x+63,18,t,bold=True,size=15.5);T(F,x+63,37,'('+e+')')
    for j,w in enumerate(ws):
        y=58+j*104;T(F,x+63,y+86 if len(ws)>1 else 228,w,bold=True,size=16)
    if i==0:
        with F.at(x+63,92,.62):PIC['moon'](F)
        with F.at(x+63,196,.6):PIC['star'](F)
    if i==1:
        pic(F,'fish',x+40,94,56);hnet(F,x+94,92,.7);[F.path(f'M{x+36+q} 176 C{x+30+q} 200 {x+34+q} 222 {x+44+q} 224 C{x+56+q} 220 {x+54+q} 196 {x+48+q} 176 C{x+46+q} 170 {x+38+q} 170 {x+36+q} 176 Z',fill='#b98a5e',w=1.9) for q in(0,28)]
    if i==2:flag(F,x+24,70,72,44,120);kid(F,x+88,196,.7,True,'mgreen',arms=((-14,-36),(16,-60)));
fig('2-10',F,'Bukukuwa iri uku (three kinds of feasts)',"Three columns. Bikin addini, of a religion: Sallah with the moon and Kirsimeti with a star. Bikin gargajiya, traditional: Argungu with fish and net, and the new yam feast with yams. Bikin ƙasa, of the country: Ranar 'Yancin Kai with the flag and a child.")
# 3-03
F=Figure()
for i,(t,e,n,c) in enumerate((('jari','starting money','2,000','lblue'),('ciniki','trade','3,000',YE),('riba','profit','1,000','lgreen'))):
    x=4+i*137;F.rect(x,4,118,146,r=6,fill='white',sw=1.6);F.rect(x,4,118,42,r=6,fill=c,sw=1.6);T(F,x+59,17,t,bold=True,size=17);T(F,x+59,35,'('+e+')')
    if i<2:oranges(F,x+59,96,.92) if i==0 else kid(F,x+30,120,.66,True,'mred',arms=((-14,-36),(22,-46)))
    if i==1:kid(F,x+88,120,.66,False,'mblue',arms=((-22,-46),(14,-36)));F.circle(x+59,84,7,fill='#f0a030',w=1.6)
    if i==2:[money(F,x+59,70+j*32,'500',w=66,h=28) for j in range(2)]
    T(F,x+59,136,'naira '+n,bold=True,size=16)
    if i:F.arrow(x-18,78,x-2,78,w=2.8,stroke='red')
T(F,200,170,'3,000 - 2,000 = 1,000',bold=True,size=17)
F.arrow(150,184,112,204,w=2.6,stroke='red');F.arrow(250,184,288,204,w=2.6,stroke='red')
for x,t in((40,'ajiya (savings)\nnaira 500'),(218,'littafi (a book)\nnaira 500')):F.rect(x,208,142,84,r=6,fill='white',sw=1.6);T(F,x+71,270,t,bold=True)
F.rect(92,218,38,34,r=3,fill='grey');F.rect(102,223,18,4,fill='ink',sw=1);book(F,289,235,.78)
fig('3-03',F,'Jari, ciniki, riba da ajiya (starting money, trade, profit and savings)','Three boxes with arrows: jari, oranges for 2,000 naira; ciniki, a girl sells them for 3,000 naira; riba, 1,000 naira. Below, 3,000 - 2,000 = 1,000. Two arrows lead to ajiya, a savings tin with 500 naira, and to a book for 500 naira.')
# 3-07
F=Figure()
for x,t,c in((4,'DAMINA (rainy season)','lblue'),(204,'RANI (dry season)',YE)):
    F.rect(x,4,192,264,r=6,fill='white',sw=1.6);F.rect(x,4,192,28,r=6,fill=c,sw=1.6);T(F,x+96,18,t,bold=True,size=15.5);g=164
    if x<9:
        F.path(f'M{x+46} 72 C{x+28} 72 {x+30} 50 {x+48} 52 C{x+52} 38 {x+80} 36 {x+86} 48 C{x+104} 40 {x+118} 54 {x+110} 64 C{x+116} 72 {x+108} 74 {x+102} 72 Z',fill='lgrey');[F.line(x+42+j*12,80+j%2*8,x+36+j*12,98+j%2*8,w=2.2,stroke='blue') for j in range(6)]
        F.rect(x+2,g,188,12,fill='#b98a5e',sw=.1);ground(F,x+2,x+190,g);[F.path(f'M{x+16+j*14} {g} L{x+16+j*14} {g-20} M{x+16+j*14} {g-8} Q{x+24+j*14} {g-20} {x+27+j*14} {g-12}',stroke='green',w=2.4) for j in range(7)];kid(F,x+148,g,.86,False,'mgreen',arms=((-28,-34),(12,-36)));F.line(x+124,g-30,x+122,g-2,w=3.6,stroke=BR)
    else:
        sun(F,x+44,72,17);F.rect(x+2,g,188,12,fill=TAN,sw=.1);ground(F,x+2,x+190,g);[F.path(f'M{x+20+j*18} {g} L{x+20+j*18} {g-42} M{x+20+j*18} {g-20} Q{x+30+j*18} {g-32} {x+33+j*18} {g-20}',stroke='#c09030',w=2.6) for j in range(4)];kid(F,x+122,g,.86,False,'mblue',arms=((-22,-46),(18,-40)));pic(F,'basket',x+162,g-17,38) if 'basket' in PIC else F.path(f'M{x+144} {g-26} L{x+182} {g-26} L{x+176} {g} L{x+150} {g} Z',fill='#d9a35e')
    for j,w in enumerate(('Ana ruwan sama.','Manoma suna shuka.','Ciyawa kore ce.') if x<9 else ('Ba a ruwan sama.','Rana tana da zafi.','Manoma suna girbi.')):T(F,x+96,194+j*26,w,bold=True,size=15.5)
fig('3-07',F,'Damina da rani (rainy season and dry season)','Two pictures. Damina: a cloud with rain, a farmer and young green plants; it rains, farmers plant, the grass is green. Rani: the sun, a farmer, dry stalks and a basket; it does not rain, the sun is hot, farmers harvest.')
# 3-10
F=Figure();P6=((70,40),(200,40),(330,40),(330,150),(200,150),(70,150))
F.polyline([(70,40),(330,40),(330,150),(70,150)],w=16,stroke='mgrey')
for i,((x,y),a,b) in enumerate(zip(P6,('Ƙidaya','Jimloli','Kalmomi',"Al'adu",'Adon\nmagana','Rubutu'),('numbers, money','sentences','words','culture','beautiful speech','writing'))):
    F.rect(x-58,y-32,116,64,r=10,fill=('lblue','lred')[i%2]);num(F,x-42,y-17,i+1);T(F,x+8,y-5,a,bold=True,size=15);T(F,x,y+21,b)
fig('3-10',F,'Tashoshi shida (the six stations)',"A road with six numbered stations: 1 ƙidaya, numbers and money, 2 jimloli, sentences, 3 kalmomi, words, 4 al'adu, culture, 5 adon magana, beautiful speech, 6 rubutu, writing.")
S.save()
