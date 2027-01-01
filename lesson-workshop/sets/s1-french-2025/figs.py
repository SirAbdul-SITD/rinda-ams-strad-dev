import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025','/work/ln/tmp/p4-french']
from fk import *
from f25 import bubble
S=Set('s1-french-2025');N='s1-french-2025'
def fig(w,F,t,a,n=1):S.add(f'{N}-{w}',n,F,fr(t),fr(a))
def L(F,x,y,t,s=15,b=False):F.text(x,y,t,anchor='start',halo=False,size=s,bold=b)
def num_(F,x,y,t):F.circle(x,y,12,fill='white',w=1.6);tx(F,x,y,t,14)
def clock(F,x,y,r,h,m):
    F.circle(x,y,r,fill='white',w=2.6)
    for k in range(12):F.seg(pol(x,y,r-3,30*k),pol(x,y,r-(9 if k%3 else 13),30*k),w=1.8)
    F.seg((x,y),pol(x,y,r*.5,90-30*(h%12+m/60)),w=4.4);F.seg((x,y),pol(x,y,r*.78,90-6*m),w=2.6);F.dot(x,y,3)
# 1-02
F=Figure()
def box(x,y,w,h,a,b,c='white'):F.rect(x,y,w,h,r=6,fill=c,sw=1.8);tx(F,x+w/2,y+h*.36,a,24);tx(F,x+w/2,y+h*.78,b,14,False)
tx(F,200,14,'Attention, lettres !',16)
for i,(a_,b) in enumerate((('G','gé'),('J','ji'),('E','e (le)'),('I','i'),('H','ache'),('W','double vé'),('Y','i grec'),('Z','zède'))):box(4+(i%4)*99,28+(i//4)*72,95,66,a_,b,('lblue','lblue','lgreen','lgreen')[i%4] if i<4 else 'white')
tx(F,200,188,'Les signes',16)
for i,(a_,b) in enumerate((('é','accent aigu'),('è','accent grave'),('ê','circonflexe'),('ç','c cédille'),('-','tiret'),('@','arobase'),('.','point'),('_','tiret bas'))):box(4+(i%4)*99,202+(i//4)*72,95,66,a_,b,'lred' if i<4 else 'lgrey')
fig('1-02',F,'Les lettres et les signes à dicter',"Boxes. Letters with their French names: G gé, J ji, E e, I i, H ache, W double vé, Y i grec, Z zède. Signs: é accent aigu, è accent grave, ê circonflexe, ç c cédille, - tiret, @ arobase, . point, _ tiret bas.")
# 1-06
F=Figure()
for i,(t,l,c,x) in enumerate((('formel',("Bonjour, Madame la Directrice.","Mes respects, Madame."),'lred',124),('courant',("Bonjour ! Bonsoir !","Comment vas-tu ? / Comment allez-vous ?"),'lblue',64),('familier',("Salut ! Coucou !","Quoi de neuf ?"),'lgreen',4))):
    y=6+i*84;F.rect(x,y,396-x,78,fill=c,sw=2.2);tx(F,(x+396)/2,y+15,t,16);[tx(F,(x+396)/2,y+37+j*21,fr(q),15,False) for j,q in enumerate(l)]
F.arrow(28,160,92,30,w=4,stroke='red');F.text(8,20,'plus de respect',anchor='start',halo=False,size=14)
fig('1-06',F,'Une échelle des salutations',"Three stairs, from bottom to top. Familier: Salut ! Coucou ! Quoi de neuf ? Courant: Bonjour ! Bonsoir ! Comment vas-tu ? Comment allez-vous ? Formel: Bonjour, Madame la Directrice. Mes respects, Madame. An arrow goes up: more respect.")
# 1-10
F=Figure()
for i,(h,m,a_,b) in enumerate(((2,30,'14 h 30','deux heures\net demie'),(8,45,'20 h 45','neuf heures\nmoins le quart'),(6,15,'6 h 15','six heures\net quart'))):
    x=68+i*132;clock(F,x,52,46,h,m);F.rect(x-46,106,92,28,r=4,fill='lblue',sw=1.8);tx(F,x,120,a_,17);[tx(F,x,148+j*17,q,14,False) for j,q in enumerate(b.split('\n'))]
F.rect(30,188,340,166,r=8,fill='white',sw=2.2);F.rect(30,188,340,28,r=8,fill='lgreen',sw=2.2);tx(F,200,202,'Radio Savane : le programme',16)
for j,(a_,b) in enumerate((('14 h 30 - 15 h 15','Le théâtre'),('15 h 15 - 16 h 45','La musique'),('16 h 45 - 17 h 00','La météo'),('17 h 00 - 17 h 20','Les informations'),('17 h 20 - 18 h 00','Le sport'))):L(F,44,232+j*26,a_,15,True);L(F,206,232+j*26,b)
fig('1-10',F,"Deux façons de dire l'heure","Three clocks: 14 h 30, deux heures et demie; 20 h 45, neuf heures moins le quart; 6 h 15, six heures et quart. Below the programme of the invented Radio Savane: 14 h 30 to 15 h 15 le théâtre, to 16 h 45 la musique, to 17 h la météo, to 17 h 20 les informations, to 18 h le sport.")
# 2-01
F=Figure();J=['lundi','mardi','mercredi','jeudi','vendredi']
for n,(who_,D,c) in enumerate((("L'agenda d'Itse",[['libre','magasin','libre','libre','chorale'],['libre','libre','dentiste','libre','chorale']],'lblue'),("L'agenda de Yakubu",[['entraînement','libre','mosquée','libre','libre'],['entraînement','cours','libre','libre','famille']],'lgreen'))):
    y0=4+n*178;F.rect(4,y0,392,26,fill=c,sw=2);tx(F,200,y0+13,who_,16);tx(F,164,y0+38,'16 h - 17 h',14);tx(F,310,y0+38,'17 h - 18 h',14)
    for r,j in enumerate(J):
        y=y0+50+r*24;F.rect(4,y,86,24,fill='lgrey',sw=1.5);tx(F,47,y+12,j,15)
        for k in(0,1):F.rect(90+k*153,y,153,24,fill='white',sw=1.5);t=D[k][r];tx(F,166+k*153,y+12,t,15,t!='libre')
fig('2-01',F,'Deux agendas',"Two diaries for the hours 16 h to 17 h and 17 h to 18 h. Itse: lundi libre, libre; mardi magasin, libre; mercredi libre, dentiste; jeudi libre, libre; vendredi chorale, chorale. Yakubu: lundi entraînement, entraînement; mardi libre, cours; mercredi mosquée, libre; jeudi libre, libre; vendredi libre, famille.")
# 2-05
F=Figure();F.polygon([(40,92),(200,10),(360,92)],fill='lred',w=2.4);tx(F,200,64,'ÊTRE',26);F.rect(60,92,280,200,fill='white',sw=2.4);F.line(60,188,340,188,w=2.4)
F.rect(84,218,46,74,fill='#d9b38c',sw=2);F.dot(122,256,3);F.rect(262,112,56,44,fill='lblue',sw=2);F.line(290,112,290,156,w=1.6)
F.path('M176 292 L176 276 L190 276 L190 260 L204 260 L204 244 L218 244 L218 228 L232 228 L232 212 L246 212 L246 196 L254 196',w=2.4)
F.arrow(8,262,78,262,w=2.6,stroke='green');F.arrow(78,284,8,284,w=2.6,stroke='red');tx(F,32,242,'entrer',15);tx(F,30,304,'sortir',15)
F.arrow(184,250,232,192,w=2.6,stroke='green') if 0 else None;F.text(172,236,'monter',size=15,bold=True,halo=False);F.text(284,262,'descendre',size=15,bold=True,halo=False)
F.arrow(188,224,222,206,w=2.4,stroke='green') if 0 else None
tx(F,160,130,'rester',17);tx(F,160,156,'naître, mourir',15)
F.curvearrow([(350,98),(374,140),(376,268)],stroke='red',w=2.6);F.text(352,284,'tomber',anchor='start',halo=False,size=15,bold=True)
F.line(4,312,396,312,w=3) if 0 else None
for x,t,d,c in((60,'aller',1,'blue'),(200,'passer',1,'blue'),(340,'venir',-1,'blue')):
    a_,b=(x-46,x+46) if d>0 else (x+46,x-46);F.arrow(a_,350,b,350,w=2.6,stroke=c);tx(F,x,334,t,16)
for x,t in((60,'partir'),(200,'retourner'),(340,'arriver')):tx(F,x,370,t,16)
fig('2-05',F,"La maison d'être","A house with the word ÊTRE on its roof. At the door arrows in and out: entrer, sortir. On the stairs: monter, descendre. In the upper room: rester, naître, mourir. An arrow falls from the roof: tomber. On the road below: aller, partir, passer, retourner, venir, arriver.")
# 2-07
F=Figure();Q=cells(F,['']*6,cols=2,h=150,ph=12)
def boat(x,y,water=False):
    F.path(f'M{x-62} {y-26} Q{x} {y-12} {x+62} {y-26} Q{x+46} {y} {x} {y} Q{x-46} {y} {x-62} {y-26} Z',fill='#d9b38c',w=2)
    if water:F.path(f'M{x-46} {y-21} Q{x} {y-10} {x+46} {y-21} Q{x} {y-16} {x-46} {y-21} Z',fill='mblue',w=1.2)
def river(x,y):F.path(f'M{x-90} {y} Q{x-67} {y-8} {x-45} {y} Q{x-22} {y+8} {x} {y} Q{x+22} {y-8} {x+45} {y} Q{x+67} {y+8} {x+90} {y}',stroke='blue',w=2.6)
def hut(x,y):F.rect(x-20,y-28,40,28,fill='#e8cfa8',sw=1.8);F.polygon([(x-28,y-28),(x,y-54),(x+28,y-28)],fill='#d9b38c',w=1.8);F.rect(x-6,y-18,12,18,fill='ink',sw=1)
for i,(x,y) in enumerate(Q):
    y-=6
    if i in(0,2,3,5):
        rescued=i==0;kid(F,x-22,y-12,.56,False,'mblue',mouth='sad' if i in(2,5) else 'happy');kid(F,x+18,y-12,.56,True,'mred',mouth='sad' if i in(2,5) else 'happy')
    if i==0:boat(x,y-2);hut(x+66,y-50);kid(F,x-52,y-14,.66,False,'mgreen');river(x,y+2)
    if i==1:
        kid(F,x-50,y-2,.86,False,'mblue');kid(F,x+50,y-2,.86,True,'mred');F.rect(x-84,y-38,168,9,fill='#d9b38c',sw=1.8);F.line(x-74,y-29,x-74,y+2,w=3);F.line(x+74,y-29,x+74,y+2,w=3)
        F.polygon([(x-22,y-38),(x+2,y-38),(x-10,y-58)],fill='#f0d9a8',w=1.8);F.line(x-17,y-44,x-3,y-44,w=2.4,stroke='green');F.polygon([(x+4,y-38),(x+28,y-38),(x+16,y-58)],fill='#f0d9a8',w=1.8);F.line(x+9,y-44,x+23,y-44,w=2.4,stroke='green')
    if i==2:boat(x,y-2,True);river(x,y+2);tx(F,x+62,y-82,'!',34);[F.path(f'M{x+d} {y-40} L{x+d} {y-30}',stroke='blue',w=3) for d in(-4,2,40)]
    if i==3:boat(x,y-2);river(x,y+2)
    if i==4:
        kid(F,x-60,y-6,.66,False,'mblue',legs=((-14,0),(14,0)));kid(F,x-20,y-6,.66,True,'mred',legs=((-14,0),(14,0)));F.arrow(x+6,y-36,x+36,y-36,w=2.6)
        for d in(0,12):F.curve([(x+44,y-22+d),(x+55,y-27+d),(x+66,y-22+d),(x+77,y-17+d),(x+88,y-22+d)],stroke='blue',w=2.6)
    if i==5:boat(x-24,y-2,True) if 0 else boat(x,y-2,True);river(x,y+2);kid(F,x+72,y-4,.66,False,'mgreen',arms=((-24,-60),(20,-34)))
    num_(F,x-82,y-122,'ABCDEF'[i])
fig('2-07',F,'Six images en désordre',"Six pictures in mixed order. A: a fisherman brings two children back to the village in his boat. B: the children make sandwiches at a table. C: water comes into the canoe. D: the children sit in the canoe. E: the children walk to the river. F: a fisherman arrives beside the canoe.")
# 2-08
F=Figure();F.rect(30,4,340,330,fill='white',sw=2.4)
L(F,186,26,'Ikom, le 14 février 2027',14);num_(F,166,26,'1');L(F,74,58,'Chère Mariam,',15,True);num_(F,52,58,'2')
L(F,74,88,"Merci pour ta lettre ! J'espère que tu vas bien.",13);num_(F,52,88,'3')
def lines(y,n,l=338):
    for k in range(n):F.line(74,y+k*17,(l if k<n-1 else 230),y+k*17,w=1.4,stroke='#888888')
num_(F,52,122,'4');L(F,74,122,fr("Samedi dernier, ... D'abord, ... Ensuite, ..."),14);lines(142,5)
num_(F,52,240,'5');L(F,74,240,fr("Et toi, quoi de neuf ? Écris-moi vite !"),14);num_(F,206,286,'6');L(F,226,286,"Je t'embrasse,",15);L(F,256,312,'Ekaette',16,True)
fig('2-08',F,"Le plan d'une lettre amicale","A letter with six numbered places. 1 top right: place and date, Ikom, le 14 février 2027. 2: Chère Mariam. 3: the opening, Merci pour ta lettre. 4: the news with D'abord, Ensuite. 5: questions and wishes, Et toi, quoi de neuf ? 6: Je t'embrasse, Ekaette.")
# 3-01
F=Figure();F.rect(4,4,392,190,r=8,fill='ink',sw=2);F.text(200,24,'DÉPARTS',size=18,bold=True,color='white',halo=False)
W=[('Destination',14,'start'),('Départ',136,'start'),('Arrivée',204,'start'),('Quai',272,'start'),('Remarque',318,'start')]
for t,x,_ in W:F.text(x,50,t,size=14,color='#f2d16b',anchor='start',halo=False,bold=True)
F.line(12,64,388,64,stroke='white',w=1.2)
for j,R in enumerate((('Cotonou','7 h 15','10 h 45','2',"à l'heure"),('Accra','8 h 30','18 h 00','1','+ 40 min'),('Lomé','9 h 00','14 h 30','3',"à l'heure"),('Niamey','10 h 20','22 h 00','4','complet'))):
    for t,(_,x,_2) in zip(R,W):F.text(x,82+j*28,t,size=15,color='white',anchor='start',halo=False)
fig('3-01',F,'Le tableau des départs (inventé)',"An invented departure board. Cotonou: départ 7 h 15, arrivée 10 h 45, quai 2, à l'heure. Accra: 8 h 30, 18 h, quai 1, 40 minutes late. Lomé: 9 h, 14 h 30, quai 3, à l'heure. Niamey: 10 h 20, 22 h, quai 4, complet, which means full.")
# 3-02
F=Figure();F.rect(70,92,226,214,fill='#f4ead2',sw=1.6);tx(F,118,290,'la place',14,False)
def B(x,y,w,h,t,c='white'):
    F.rect(x,y,w,h,fill=c,sw=2.2);l=t.split('\n');[tx(F,x+w/2,y+h/2+(j-(len(l)-1)/2)*17,q,15) for j,q in enumerate(l)]
B(90,4,186,30,'le parking','lgrey');B(90,40,186,46,'le marché','lgreen');B(90,312,186,46,'la mosquée','lred')
F.circle(183,196,34,fill='lblue',w=2.4);tx(F,183,196,'le puits',14);
B(4,92,60,66,'la\nmairie');B(4,166,60,66,"l'hôtel");B(4,240,60,66,'la\nposte')
for k,(t,c) in enumerate((('la\npharmacie','white'),('la banque','lblue'),('la librairie','white'),("l'école",'lred'))):B(302,92+k*54,94,50,t,c)
F.rect(256,266,36,24,fill='mblue',sw=1.8);F.text(274,278,'BUS',size=13,bold=True,halo=False)
fig('3-02',F,'La place du village (inventée)',"An invented square with a well in the middle. Above it the market and behind the market the car park; below it, opposite the market, the mosque. On the right from top to bottom: the chemist's, the bank, the bookshop, the school with a bus stop in front of it. On the left: the town hall, the hotel, the post office.")
S.save()
