import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025','/work/ln/tmp/p4-french']
from fk import *
from f25 import bubble
S=Set('j1-french-2025');N='j1-french-2025'
def fig(w,F,t,a,n=1):S.add(f'{N}-{w}',n,F,fr(t),fr(a))
def L(F,x,y,a,b,dx=92):F.text(x,y,a,anchor='start',halo=False,size=14);F.text(x+dx,y,b,anchor='start',halo=False,size=15,bold=True)
# 1-10
F=Figure()
for i,(h,rows,g) in enumerate((('Mon ami',(('Nom :','Kelechi'),('Âge :','12 ans'),('Pays :','le Nigeria'),('Ville :','Owerri')),False),('Mon amie',(('Nom :','Hauwa'),('Âge :','12 ans'),('Pays :','le Niger'),('Ville :','Maradi')),True))):
    x=4+i*199;F.rect(x,4,193,216,r=8,fill='white',sw=2);F.rect(x,4,193,28,r=8,fill='lred' if g else 'lblue',sw=2);tx(F,x+96,19,h,16);kid(F,x+96,122,.78,g,'mred' if g else 'mblue')
    for j,(a_,b) in enumerate(rows):L(F,x+26,142+j*22,a_,b,62)
fig('1-10',F,'Mes amis Kelechi et Hauwa','Two cards. Mon ami: Kelechi, 12 ans, le Nigeria, Owerri. Mon amie: Hauwa, 12 ans, le Niger, Maradi.')
# 2-06
F=Figure();F.rect(4,4,392,214,r=10,fill='lblue',sw=2.4);tx(F,200,22,"CARTE D'IDENTITÉ",17);F.line(16,38,384,38,w=1.6)
F.rect(18,52,96,112,fill='white',sw=2);kid(F,66,162,.96,False,'mred');
for j,(a_,b) in enumerate((('Nom :','MENSAH'),('Prénom :','Kodjo'),('Né le :','05/05/2014'),('à :','Lomé'),('Sexe :','M'),('Nationalité :','togolaise'),('Taille :','1,58 m'))):L(F,132,58+j*22,a_,b,96)
F.text(66,182,'Signature',halo=False,size=14);F.curve([(34,202),(44,192),(52,206),(62,194),(72,204),(84,196),(98,202)],w=1.8,stroke='blue');tx(F,300,208,'(carte inventée)',14,False)
fig('2-06',F,"Une carte d'identité (inventée)","An invented identity card: Nom Mensah, Prénom Kodjo, Né le 05/05/2014 à Lomé, Sexe M, Nationalité togolaise, Taille 1,58 m, and a signature.")
F=Figure();F.rect(4,4,392,262,fill='white',sw=2.4);F.rect(9,9,382,252,fill='none',sw=1.2);tx(F,200,28,'ACTE DE NAISSANCE',17);F.line(60,42,340,42,w=1.6)
for j,(a_,b) in enumerate((('Nom :','MENSAH'),('Prénom :','Afi'),('Sexe :','féminin'),('Née le :','11 août 2017, à 6 h 20'),('à :','Lomé'),('Fille de :','Koffi MENSAH'),('et de :','Akossiwa AMEGAN'))):L(F,36,62+j*23,a_,b,86)
F.text(36,236,'Fait à Lomé, le 14 août 2017',anchor='start',halo=False,size=14);F.circle(336,214,32,fill='lgrey',w=2);F.circle(336,214,25,fill='none',w=1.2);tx(F,336,214,'(modèle)',14,False) if 0 else None;F.curve([(312,222),(326,206),(336,220),(348,206),(360,220)],w=1.8,stroke='blue')
fig('2-06',F,'Un acte de naissance (inventé)','An invented birth certificate: Nom Mensah, Prénom Afi, Sexe féminin, Née le 11 août 2017 à 6 h 20 à Lomé, Fille de Koffi Mensah et de Akossiwa Amegan, made in Lomé on 14 août 2017, with a stamp and a signature.',2)
# 2-07
F=Figure();F.rect(4,4,392,232,r=10,fill='lred',sw=2.4);F.rect(14,14,372,212,r=6,fill='white',sw=1.4)
tx(F,200,34,'Viens à ma fête !',18)
for j,t in enumerate(('Chère Uche,',"Je t'invite à mon anniversaire.","C'est le vendredi 20 mars,","à quatre heures de l'après-midi,","chez moi, 5 rue de l'Église, à Makurdi.",'Il y a de la musique et un gâteau !','Réponds avant le 15 mars. À bientôt !')):F.text(28,60+j*22,t,anchor='start',halo=False,size=15)
tx(F,330,214,'Terver',16)
F.path('M318 88 L368 88 L364 122 L322 122 Z',fill='lred',w=2);F.path('M318 88 Q343 76 368 88',fill='white',w=2)
for x in(331,343,355):F.line(x,82,x,68,w=2.6);F.circle(x,64,2.8,fill='red',w=.8)
fig('2-07',F,"Une carte d'invitation","An invitation card from Terver to Uche: birthday on vendredi 20 mars at four in the afternoon, at his home, 5 rue de l'Église, Makurdi; music and a cake; answer before 15 mars.")
# 2-10
F=Figure();Q=cells(F,['']*8,cols=2,h=122,ph=40)
T=['Stop','Cédez le passage','Sens interdit','Vitesse limitée à 50','Attention, enfants !','Virage à droite','Passage pour piétons','Hôpital']
def tri(x,y,r,down=False):
    s=1 if down else -1;F.polygon([(x-r,y-s*r*.8),(x+r,y-s*r*.8),(x,y+s*r*.9)],fill='red',w=1.8);q=r*.64;yy=y-s*r*.05;F.polygon([(x-q,yy-s*q*.72),(x+q,yy-s*q*.72),(x,yy+s*q*.86)],fill='white',w=1)
for i,(x,y) in enumerate(Q):
    c=y-42;F.circle(x-82,y-66,11,fill='white',w=1.5);tx(F,x-82,y-66,str(i+1),14);tx(F,x,y+20,T[i],15)
    if i==0:F.polygon([pol(x,c,37,22.5+45*j) for j in range(8)],fill='red',w=2);F.text(x,c,'STOP',size=18,bold=True,color='white',halo=False)
    if i==1:tri(x,c,42,True)
    if i==2:F.circle(x,c,36,fill='red',w=2);F.rect(x-25,c-7,50,14,fill='white',sw=1)
    if i==3:F.circle(x,c,36,fill='red',w=2);F.circle(x,c,26,fill='white',w=1);tx(F,x,c,'50',22)
    if i==4:tri(x,c,44);kid(F,x-8,c+29,.3,False,'ink');kid(F,x+10,c+29,.3,True,'ink')
    if i==5:tri(x,c,44);F.path(f'M{x-6} {c+29} L{x-6} {c+14} Q{x-6} {c+4} {x+5} {c+2}',w=4.4);F.polygon([(x+3,c-5),(x+3,c+9),(x+15,c+1)],fill='ink',w=1)
    if i==6:
        F.rect(x-34,c-34,68,68,fill='blue',sw=2);F.polygon([(x,c-28),(x-29,c+26),(x+29,c+26)],fill='white',w=1);F.circle(x,c-10,4,fill='ink',w=1);F.line(x,c-6,x-1,c+8,w=4);F.line(x-1,c+8,x-8,c+19,w=3);F.line(x-1,c+8,x+7,c+19,w=3);F.line(x,c-3,x+8,c+4,w=2.4);F.line(x,c-3,x-7,c+4,w=2.4)
        for a_ in(-18,-9,0,9,18):F.line(x+a_-2,c+23,x+a_+3,c+23,w=3)
    if i==7:F.rect(x-34,c-34,68,68,fill='blue',sw=2);F.text(x,c+1,'H',size=46,bold=True,color='white',halo=False)
fig('2-10',F,'Huit panneaux','Eight road signs. 1: a red sign with eight sides, Stop. 2: a triangle with its point down, Cédez le passage. 3: a red circle with a white bar, Sens interdit. 4: a circle with red border and 50, Vitesse limitée. 5: a triangle with two children. 6: a triangle with a bend to the right. 7: a blue square with a person who crosses. 8: a blue square with H, Hôpital.')
# 3-05
F=Figure();F.rect(4,4,392,130,r=6,fill='lred',sw=2.2);F.circle(20,20,12,fill='white',w=1.6);tx(F,20,20,'A',15)
for j,(t,s) in enumerate((('GRAND MATCH DE FOOTBALL',19),('JSS 1 contre JSS 2',18),('Samedi 9 mai, à 10 h',16),("Stade de l'école",16),('Entrée gratuite !',16))):tx(F,206,26+j*23,t,s)
F.icon('ball',356,102,44)
y0=148;F.circle(20,y0+12,12,fill='white',w=1.6);tx(F,20,y0+12,'B',15);tx(F,210,y0+12,'Emploi du temps',16)
D=[['','lundi','mardi','mercredi'],['8 h','maths','sciences','français'],['9 h','anglais','français','maths'],['10 h','récréation','récréation','récréation'],['11 h','français','anglais','sport']]
for r,R in enumerate(D):
    for c,t in enumerate(R):
        x=4+(0 if c==0 else 62+(c-1)*110);w=62 if c==0 else 110;F.rect(x,y0+28+r*25,w,25,fill='lblue' if r==0 or c==0 else ('lgrey' if r==3 else 'white'),sw=1.5);t and tx(F,x+w/2,y0+41+r*25,t,15,r==0 or c==0)
y=318;F.rect(70,y,256,134,r=8,fill='lgreen',sw=2.2);F.circle(50,y+12,12,fill='white',w=1.6);tx(F,50,y+12,'C',15)
for j,(t,s,b) in enumerate((("JUS D'ANANAS",18,True),('50 cl',15,True),('Ingrédients : ananas, eau, sucre',14,False),('À boire frais.',14,False),('À consommer avant le 30/11',14,True),('Prix : 600 nairas',15,True))):tx(F,198,y+17+j*20.5,t,s,b)
pic(F,'ananas',298,y+30,42)
fig('3-05',F,'Trois papiers (inventés)',"Three invented papers. A, a poster: Grand match de football, JSS 1 contre JSS 2, samedi 9 mai à 10 h, stade de l'école, entrée gratuite. B, a timetable for lundi, mardi, mercredi: 8 h maths, sciences, français; 9 h anglais, français, maths; 10 h récréation; 11 h français, anglais, sport. C, a label: Jus d'ananas, 50 cl, ananas, eau, sucre, à consommer avant le 30/11, 600 nairas.")
# 3-08
F=Figure();Q=cellb(F,['la pluie','la famille','le football','le riz'],cols=2,h=130,ph=32,size=16)
for i,(x,y) in enumerate(Q):
    if i==0:F.icon('rain',x,y-48,84)
    if i==1:who(F,x-52,y-3,.82,hat='cap');who(F,x-16,y-3,.8,dress='lred',hat='tie');kid(F,x+20,y-3,.62,True,'mred');kid(F,x+50,y-3,.56,False,'mblue')
    if i==2:kid(F,x-22,y-3,.8,False,'mblue',legs=((-9,0),(20,-10)));F.icon('ball',x+26,y-18,30)
    if i==3:F.icon('rice',x,y-44,80)
fig('3-08',F,"Avant d'écouter",'Four pictures to guess from before listening: la pluie, la famille, le football, le riz.')
# 3-09
F=Figure();Q=cells(F,['']*4,cols=1,h=132,ph=8)
def busx(x,y,k=1):F.icon('bus',x,y-26*k,74*k)
for i,(x,y) in enumerate(Q):
    F.circle(18,y-110,11,fill='white',w=1.5);tx(F,18,y-110,str(i+1),14);F.line(10,y-4,390,y-4,w=1.5)
    if i==0:F.icon('bus',318,y-44,96);who(F,196,y-4,.86,dress='lred',hat='tie');kid(F,82,y-4,.72,False,'mblue',mouth='sad');F.rect(224,y-30,26,26,r=4,fill='mgreen',sw=2);F.path(f'M230 {y-30} Q237 {y-42} 244 {y-30}',w=2.4)
    if i==1:kid(F,74,y-4,.72,False,'mblue',arms=((-20,-34),(26,-58)));who(F,320,y-4,.86,dress='lred',hat='tie',arms=((-26,-60),(20,-34)));bubble(F,62,y-122,238,42,'Excusez-moi, Madame ! Où est\nle bus pour Abeokuta ?'.replace(' ?','\u00a0?').replace(' !','\u00a0!'),84,y-58)
    if i==2:kid(F,74,y-4,.72,False,'mblue');who(F,320,y-4,.86,dress='lred',hat='tie',arms=((-26,-74),(20,-34)));bubble(F,76,y-122,228,46,'Il est trois heures moins cinq.\nVite\u00a0!',304,y-70);F.circle(200,y-36,24,fill='white',w=2);F.seg((200,y-36),pol(200,y-36,12,2),w=3.4);F.seg((200,y-36),pol(200,y-36,19,120),w=2.2)
    if i==3:kid(F,110,y-4,.72,False,'mblue',arms=((-20,-34),(28,-50)));who(F,210,y-4,.86,dress='lred',hat='tie',arms=((-32,-46),(20,-34)));F.rect(150,y-44,26,26,r=4,fill='mgreen',sw=2);F.path(f'M156 {y-44} Q163 {y-56} 170 {y-44}',w=2.4);bubble(F,234,y-122,150,46,'Le voici\u00a0!\nBon voyage\u00a0!',226,y-70);F.icon('bus',334,y-32,66)
fig('3-09',F,'Un film en quatre images',"Four pictures. 1: a boy, a woman, a bag and a bus at the motor park. 2: the boy asks, Excusez-moi, Madame ! Où est le bus pour Abeokuta ? 3: a clock shows five to three, the woman says, Il est trois heures moins cinq. Vite ! 4: the woman gives him the bag, Le voici ! Bon voyage !")
S.save()
