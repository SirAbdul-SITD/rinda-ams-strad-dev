import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025','/work/ln/tmp/p4-french']
from fk import *
from f25 import bubble
S=Set('p4-french-2025');N='p4-french-2025'
def fig(w,F,t,a,n=1):S.add(f'{N}-{w}',n,F,fr(t),fr(a))
YE='#f7d978'
def tab(F,x,y,w,h):F.line(x-w/2,y-h,x+w/2,y-h,w=5);F.line(x-w/2+6,y-h,x-w/2+6,y,w=3.4);F.line(x+w/2-6,y-h,x+w/2-6,y,w=3.4)
# 2-08
F=Figure();Q=cellb(F,['un grand livre','un petit livre','une grande table','une petite table','une grande bouteille','une petite bouteille'],cols=2,h=128,ph=30,size=16)
for i,(x,y) in enumerate(Q):
    b=i%2==0
    if i<2:any_(F,'book',x,y-(46 if b else 24),88 if b else 38)
    elif i<4:tab(F,x,y-6,130 if b else 54,76 if b else 32)
    else:any_(F,'bottle',x,y-(49 if b else 24),92 if b else 42)
fig('2-08',F,'Grand ou petit ?','Three pairs, big on the left and small on the right: un grand livre, un petit livre; une grande table, une petite table; une grande bouteille, une petite bouteille.')
# 2-09
F=Figure();F.polygon([(200,6),(236,58),(164,58)],fill='lgreen',w=2.4);F.rect(166,58,68,68,fill='lblue',sw=2.4)
for x in(184,216):F.circle(x,86,9,fill='white',w=2.2)
F.line(186,110,214,110,w=2.6);F.rect(138,126,124,124,fill='lblue',sw=2.4)
for x in(58,262):F.rect(x,148,80,24,fill='lred',sw=2.4)
for x in(168,232):F.circle(x,272,22,fill='lgrey',w=2.4)
F.label('un triangle',224,40,300,26);F.label('un carré',234,100,312,94);F.label('un rectangle',90,160,64,118);F.label('un cercle',254,276,326,268)
fig('2-09',F,'Le robot','A robot made of shapes: a triangle as hat, a square head and a big square body, two small circles as eyes, two rectangles as arms, two circles as wheels.')
# 2-10
F=Figure();kid(F,64,228,1.55,True,'mblue',arms=((-20,-34),(30,-52)));tx(F,64,246,'Titi',16);F.line(8,230,392,230,w=1.5)
F.path('M180 92 C180 52 320 52 320 92',w=6);F.path('M150 92 L350 92 L364 230 L136 230 Z',fill='lred',w=3)
for x,c in((166,'lblue'),(200,'lgreen')):F.rect(x,126,28,92,fill=c,sw=2)
F.rect(234,140,24,78,fill='white',sw=2);F.line(239,150,239,210,w=1.3)
F.rect(264,112,9,106,fill=YE,sw=1.8);[F.line(264,120+i*12,268,120+i*12,w=1.2) for i in range(8)]
for x in(281,292,303):F.polygon([(x-4,140),(x,130),(x+4,140)],fill='white',w=1.4);F.rect(x-4,140,8,78,fill='mred',sw=1.5)
any_(F,'bottle',332,194,52)
tx(F,197,112,'2 livres',14);tx(F,246,246,'1 cahier',14);tx(F,300,104,'3 crayons',14);tx(F,340,246,'1 bouteille',14);tx(F,164,246,'1 règle',14);F.line(186,238,266,214,w=1.3) if 0 else None
fig('2-10',F,'Le sac de Titi','Titi stands beside her big open bag. In it: two books, one exercise book, one ruler, three pencils and a small bottle.')
# 3-01
F=Figure();D=['lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche'];C=['lblue','lblue','lblue','lblue','lblue','lgreen','lgreen']
def wagon(x,y,w,t,c,n):
    F.rect(x,y,w,48,r=5,fill=c,sw=2.2);tx(F,x+w/2,y+28,t,16);tx(F,x+w/2,y+10,str(n),14,False)
    for a in(20,w-20):F.circle(x+a,y+54,8,fill='white',w=2.4)
with F.at(44,56,.84):P['train'](F)
xs=[96,196,296]
for i,x in enumerate(xs):wagon(x,34,92,D[i],C[i],i+1);F.line(x-8,76,x,76,w=3)
for i in range(4):x=4+i*100;wagon(x,142,92,D[3+i],C[3+i],4+i);(F.line(x-8,184,x,184,w=3) if i else None)
F.line(2,98,396,98,w=2);F.line(2,206,396,206,w=2);F.arrow(40,112,40,138,w=2.2)
tx(F,250,226,'samedi, dimanche : le week-end',14,False)
fig('3-01',F,'Le train de la semaine','A train in two rows. Seven wagons with numbers and names: 1 lundi, 2 mardi, 3 mercredi, 4 jeudi, 5 vendredi, 6 samedi, 7 dimanche. The last two, the weekend, have another colour.')
# 3-02
F=Figure();L=[('le lundi',"Je vais à l'école."),('le mercredi','Je lis.'),('le vendredi','Je danse.'),('le samedi',"J'aide Papa."),('le dimanche','Je joue.')]
tx(F,200,14,'La semaine de Musa',16)
for i,(d,t) in enumerate(L):
    y=28+i*64;F.rect(4,y,112,58,fill='lgreen' if i>2 else 'lblue',sw=1.8);tx(F,60,y+30,d,16);F.rect(116,y,280,58,fill='white',sw=1.8);tx(F,206,y+30,t,16);X=336;b=y+54
    if i==0:F.icon('school',X+24,y+28,50);kid(F,X-28,b,.44,False,'mred')
    if i==1:kid(F,X,b,.44,False,'mred',arms=((-8,-48),(16,-48)));F.icon('book',X+22,y+32,26)
    if i==2:kid(F,X,b,.44,False,'mred',arms=((-26,-82),(26,-82)),legs=((-14,0),(16,-8)))
    if i==3:kid(F,X+4,b,.44,False,'mred',arms=((-26,-50),(20,-40)));F.icon('broom',X-20,y+32,44);who(F,X+38,b,.5,hat='cap')
    if i==4:kid(F,X,b,.44,False,'mred',legs=((-9,0),(18,-10)));F.icon('ball',X+34,y+44,20)
fig('3-02',F,'La semaine de Musa',"A plan of the week with pictures. Le lundi: Je vais à l'école. Le mercredi: Je lis. Le vendredi: Je danse. Le samedi: J'aide Papa. Le dimanche: Je joue.")
# 3-04
F=Figure()
for i,(t,x,y) in enumerate((('Je suis Emeka.',2,2),('Tu es Zainab.',202,2),("Il est à l'école.",2,176),('Elle est à la maison.',202,176))):
    F.rect(x,y,196,168,r=6,fill='white',sw=1.8);b=y+162
    if i==0:kid(F,x+98,b,.95,False,'mblue',arms=((-20,-34),(4,-50)));bubble(F,x+18,y+8,160,34,t,x+98,y+58)
    if i==1:kid(F,x+52,b,.95,False,'mblue',arms=((-20,-34),(34,-52)));kid(F,x+142,b,.95,True,'mred');bubble(F,x+10,y+8,150,34,t,x+54,y+58)
    if i==2:kid(F,x+40,b,.8,True,'mred',arms=((-20,-34),(34,-56)));F.icon('school',x+146,b-34,76);kid(F,x+92,b,.5,False,'mblue');bubble(F,x+6,y+8,160,34,t,x+40,y+68)
    if i==3:kid(F,x+40,b,.8,False,'mblue',arms=((-20,-34),(34,-56)));F.icon('house',x+146,b-34,76);kid(F,x+92,b,.5,True,'mred');bubble(F,x+4,y+8,184,34,t,x+40,y+68)
fig('3-04',F,'Je suis, tu es, il est, elle est',"Four pictures with balloons. A boy points to himself: Je suis Emeka. A boy shows a girl: Tu es Zainab. A girl shows a boy at a school: Il est à l'école. A boy shows a girl at a house: Elle est à la maison.")
# 3-05
F=Figure()
for i,(t,g,ic,s) in enumerate((('Ils sont au marché.',(0,0),'market','ils : 2 garçons'),("Elles sont à l'école.",(1,1),'school','elles : 2 filles'),('Ils sont à la maison.',(0,1,1),'house','ils : 1 garçon, 2 filles'))):
    y=4+i*112;F.rect(4,y,392,106,r=6,fill='white',sw=1.8)
    for j,q in enumerate(g):kid(F,36+j*44+(22 if len(g)==2 else 0),y+100,.78,bool(q),'mred' if q else 'mblue')
    F.icon(ic,186,y+62,74);tx(F,308,y+44,t,16);tx(F,308,y+70,s,14,False)
fig('3-05',F,'Ils sont, elles sont',"Three groups. Two boys at a market: Ils sont au marché. Two girls at a school: Elles sont à l'école. A boy and two girls at a house: Ils sont à la maison.")
# 3-06
F=Figure();Q=cellb(F,['Bayo est grand.\nBisi est grande.','Ali est petit.\nRose est petite.','Il est content.\nElle est contente.','Musa est nigérian.\nHalima est nigériane.'],cols=2,h=178,ph=50,size=15)
for i,(x,y) in enumerate(Q):
    floor(F,x,y-4,150);k={0:1.12,1:.62}.get(i,.95)
    for s,g in((-36,False),(36,True)):
        a={2:((-26,-82),(26,-82)),3:(((-20,-34),(28,-60)) if s>0 else ((-20,-34),(20,-34)))}.get(i,((-20,-34),(20,-34)));kid(F,x+s,y-4,k,g,'mred' if g else 'mblue',arms=a)
    if i==3:
        F.line(x-70,y-4,x-70,y-112,w=3)
        for j,c in enumerate(('mgreen','white','mgreen')):F.rect(x-70+j*12,y-112,12,20,fill=c,sw=1.3)
    if i<2:F.line(x-84,y-4,x-84,y-116,w=2.4);[F.line(x-88,y-4-q*28,x-80,y-4-q*28,w=2) for q in range(5)]
fig('3-06',F,'Il est, elle est','Four pairs, a boy and a girl. Bayo est grand, Bisi est grande. Ali est petit, Rose est petite. Il est content, elle est contente. Musa est nigérian, Halima est nigériane, with the flag of Nigeria.')
# 3-09
F=Figure();Q=cellb(F,["J'ai chaud.","J'ai froid.",'Je suis malade.',"J'ai besoin d'aide."],cols=2,h=160,ph=32,size=16)
for i,(x,y) in enumerate(Q):
    floor(F,x,y-2,150)
    if i==0:F.icon('sun',x+62,y-96,44);kid(F,x-10,y-2,1.05,True,'mred',arms=((-20,-34),(26,-76)));any_(F,'handfan',x+22,y-88,34)
    if i==1:
        kid(F,x,y-2,1.05,False,'mblue',arms=((14,-46),(-14,-46)),mouth='sad')
        for s in(-1,1):[F.curve([(x+s*(38+j*12),y-90),(x+s*(43+j*12),y-80),(x+s*(38+j*12),y-70),(x+s*(33+j*12),y-60),(x+s*(38+j*12),y-50)],w=2) for j in(0,1)]
    if i==2:
        F.line(x-74,y-64,x-74,y-2,w=5);F.line(x+74,y-44,x+74,y-2,w=5);F.rect(x-72,y-32,144,16,fill='mblue',sw=2);F.rect(x-70,y-42,36,11,r=5,fill='white',sw=1.8);F.circle(x-46,y-56,15,fill='white',w=2.4);F.path(f'M{x-15+4} {y-32} C{x-20} {y-58} {x+40} {y-54} {x+68} {y-32} Z',fill='lred',w=2.2);F.line(x-34,y-34,x-12,y-34,w=4)
        F.dot(x-50,y-60,1.9);F.dot(x-41,y-60,1.9);F.path(f'M{x-51} {y-47} Q{x-45} {y-53} {x-39} {y-47}',w=2);F.line(x-36,y-51,x-20,y-64,w=2.6)
    if i==3:
        kid(F,x,y-2,.95,False,'mred',arms=((28,-52),(30,-44)))
        for j in range(6):F.rect(x+20+(j%2)*3,y-60-j*12,38,11,fill=('lblue','lgreen','white')[j%3],sw=1.8)
fig('3-09',F,"J'ai besoin d'aide",'Four pictures. A girl fans herself in the sun: J\'ai chaud. A boy holds his arms and shivers: J\'ai froid. A child lies in bed with a thermometer: Je suis malade. A boy carries a high pile of books: J\'ai besoin d\'aide.')
# 3-10
F=Figure();T=['Bonjour !','Compte de\n0 à 10.','Ça va ?','Dis ton nom.','Quel âge\nas-tu ?','Quel jour\nsommes-nous ?','Où\nhabites-tu ?','Un aliment ?',"Qu'est-ce que\nc'est ?","C'est de quelle\ncouleur ?",'Compte de\n11 à 20.','Dis au revoir.']
w=122;h=88;C=[];tx(F,8,10,'Départ',16,anchor='start')
for i,t in enumerate(T):
    r,c=divmod(i,3);c=2-c if r%2 else c;x=4+c*(w+13);y=24+r*(h+16);C.append((x,y));F.rect(x,y,w,h,r=8,fill=('lblue','lred','lgreen')[i%3],sw=1.8);F.circle(x+15,y+15,11,fill='white',w=1.5);tx(F,x+15,y+15,str(i+1),14)
    L=t.split('\n');b=i in(8,9)
    for j,q in enumerate(L):tx(F,x+w/2,y+(h-12-(len(L)-1-j)*17 if b else h/2+6+(j-(len(L)-1)/2)*18),q,14.5)
x,y=C[8];F.icon('book',x+68,y+28,40);x,y=C[9];pic(F,'tomato',x+68,y+28,38)
for i in range(11):
    (a,b),(c,d)=C[i],C[i+1]
    if b==d:F.arrow(a+w+1,b+h/2,a+w+12,b+h/2,w=2.4,size=8) if c>a else F.arrow(a-1,b+h/2,a-12,b+h/2,w=2.4,size=8)
    else:F.arrow(a+w/2,b+h+1,a+w/2,b+h+15,w=2.4,size=8)
x,y=C[11];tx(F,x+w/2,y+h+14,'Arrivée',16)
fig('3-10',F,'Le jeu du français',"A path of twelve numbered fields from Départ to Arrivée. 1 Bonjour. 2 Compte de 0 à 10. 3 Ça va ? 4 Dis ton nom. 5 Quel âge as-tu ? 6 Quel jour sommes-nous ? 7 Où habites-tu ? 8 Un aliment ? 9 Qu'est-ce que c'est ? with a book. 10 C'est de quelle couleur ? with a tomato. 11 Compte de 11 à 20. 12 Dis au revoir.")
S.save()
