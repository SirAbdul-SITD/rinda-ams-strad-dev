"""p1-yoruba-2025: can run again and again"""
from yy import *
s=Yset('p1-yoruba');k=s.keep;H='/work/ln/tmp/p1-yoruba-2025/'
k('p1-yoruba-1-01',1,1,15);k('p1-yoruba-1-02',1,2,11,12);k('p1-yoruba-1-03',1,3,0);k('p1-yoruba-1-04',1,5,12);k('p1-yoruba-2-01',1,7,15);k('p1-yoruba-1-09',1,8,1);k('p1-yoruba-1-10',1,9,2)
k('p1-yoruba-2-10',2,1,15);k('p1-yoruba-2-02',2,2,5);k('p1-yoruba-2-03',2,3,5);k('p1-yoruba-2-05',2,5,5);k('p1-yoruba-2-07',2,6,5);k('p1-yoruba-2-08',2,7,12);k('p1-yoruba-2-09',2,8,5)
k('p1-yoruba-3-02',3,1,5);k('p1-yoruba-3-04',3,2,5);k('p1-yoruba-3-06',3,3,5);k('p1-yoruba-3-08',3,5,5);k('p2-yoruba-1-08',3,7,7)
s.adapt('p1-yoruba-3-01',2,9,(4,),{'previous_knowledge':'Pupils know the days of the week in English and have heard the number words from ọ̀kan to mẹ́rin.',
 'introduction':[('Pupils count with you: "Ọ̀kan, méjì, mẹ́ta, mẹ́rin, márùn-ún, mẹ́fà, méje!"','Pupils count seven in English. Then count the carriages in Yoruba, with one finger for each word, and let pupils repeat it two times: "Ọ̀kan, méjì, mẹ́ta, mẹ́rin, márùn-ún, mẹ́fà, méje!"')]})
s.adapt('p2-yoruba-1-02',3,6,(6,),{'topic':'Fáwẹ́lì àti kọ́ńsónáǹtì','subtopic':'The seven vowels and the consonants','previous_knowledge':'Pupils chanted all 25 letters last week and can write them.',
 'objectives':'By the end of the lesson, pupils should be able to:\n1. name the seven vowels\n2. tell if a letter is a vowel or a consonant\n3. tell which letter comes before and after another letter\n4. find the first letter of a word',
 'introduction':[('y, a, m, b.','s, e, k, d.')],
 'presentation':[('After d comes e. Before b comes a. After g comes gb. Before ṣ comes s.','After f comes g. Before t comes ṣ. After o comes ọ. Before w comes u.'),('Say a word: "Ẹja!"','Say a word: "Ẹsẹ̀!"'),('Go on with adé, ilé, owó, ọmọ, ewé, ẹyin.','Go on with àga, igi, ojú, ọwọ́, ewúrẹ́, ẹyẹ.')],
 'evaluation':'1. Chant the alphabet with your row.\n2. Lẹ́tà mélòó ni? (How many letters are there?)\n3. Say the seven vowels.\n4. Which letter comes after ṣ?\n5. Is m a vowel?\n6. What is the first letter of ẹyẹ?\nAnswers:\n1. The 25 letters as on the board\n2. Márùndínlọ́gbọ̀n (25)\n3. a, e, ẹ, i, o, ọ, u\n4. t\n5. No, it is a consonant.\n6. ẹ',
 'assignment':'1. Write the seven vowels and draw one thing beside each of three vowels.\n2. Write the letter that comes after: a, k, r.\n3. Write the first letter of ojú, igi and ẹsẹ̀.\nAnswers:\n2. b, l, s\n3. o, i, ẹ'})
s.text(H+'t.txt')
def three(caps,h=150,w=128):
    F=Figure();o=[]
    for i,t in enumerate(caps):
        x=2+i*133;F.rect(x,2,130,h,r=6,fill='white',sw=1.6);F.line(x+8,h-6,x+122,h-6,w=1.4);tx(F,x+65,h+18,t,16);o.append((x+65,h-6))
    return F,o
def bell(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-34 26 C-22 14 -24 -34 0 -38 C24 -34 22 14 34 26 Z',fill=Y_);F.circle(0,32,7,fill='mgrey');F.path('M-7 -38 C-7 -54 7 -54 7 -38',w=4);F.path('M-44 -10 C-50 0 -50 10 -44 20 M44 -10 C50 0 50 10 44 20',w=2.2)
F,o=three(['Aago dún.','Ẹ tò.','Fọ ọwọ́ rẹ.'])
bell(F,o[0][0],o[0][1]-68,1.15)
for i,c in enumerate(('mblue','mred','mgreen')):kid(F,o[1][0]-42+i*42,o[1][1],.86,i==1,c)
x,y=o[2];tapp(F,x+18,y,1.25);kid(F,x-34,y,.95,True,'mred',arms=((26,-44),(28,-50)));F.line(x+55,y-52,x+55,y-6,stroke='blue',w=3)
s.fig('1-04',1,F,'The bell, the line and clean hands','Three pictures: a bell rings, Aago dún; three children stand in a line, Ẹ tò; a girl washes her hands under a tap, Fọ ọwọ́ rẹ.')
F=Figure();F.path('M200 60 C160 40 110 40 70 52 L70 190 C110 178 160 180 200 200 C240 180 290 178 330 190 L330 52 C290 40 240 40 200 60 Z',fill='white');F.line(200,60,200,200,w=2)
F.path('M62 58 L62 200 C110 190 160 192 200 212 C240 192 290 190 338 200 L338 58',w=3)
[F.line(222,y,312,y-4+abs(0),w=1.5,stroke='grey') for y in range(80,176,16)]
F.rect(86,72,96,92,fill='lblue',sw=1.6);F.icon('tree',134,120,78)
F.label('àwòrán\n(picture)',134,76,60,14);F.label('ojú ìwé\n(page)',300,64,330,14)
F.rect(70,236,92,120,r=3,fill='mred');tx(F,116,266,'ÌWÉ',19);tx(F,116,288,'MI',19);F.icon('sun',116,326,40);F.rect(234,236,92,120,r=3,fill='mred');F.line(78,236,78,356,w=1.6);F.line(318,236,318,356,w=1.6)
tx(F,116,374,'èèpo ìwé',16);tx(F,116,394,'(cover)',14,False);tx(F,280,374,'ẹ̀yìn ìwé',16);tx(F,280,394,'(back)',14,False)
s.fig('1-06',1,F,'The parts of a book','Above, an open book with a picture, àwòrán, on the left page and lines of words on the right page, ojú ìwé. Below, the closed book from the front, èèpo ìwé, and from behind, ẹ̀yìn ìwé.')
F=Figure()
for P_,c,n,e,x in (([(12,100),(108,100),(60,17)],'lblue','onígun mẹ́ta','triangle',60),([(158,17),(241,17),(241,100),(158,100)],'lred','onígun mẹ́rin','square',200),([(284,35),(396,35),(396,100),(284,100)],'lgreen','onígun mẹ́rin\ngígùn','rectangle',340)):
    F.polygon(P_,fill=c,w=2.6);[F.circle(*p,5,fill='red',w=1.2) for p in P_];tx(F,x,122+(9 if '\n' in n else 0),n,15);tx(F,x,142+(18 if '\n' in n else 0),e,14,False)
F.line(20,350,380,350,w=2);F.rect(70,240,170,110,fill='white');F.polygon([(55,240),(255,240),(155,166)],fill='lblue',w=2.6);F.rect(92,276,40,74,fill='lgreen');F.dot(125,315,3);F.rect(166,266,46,46,fill='lred');F.line(189,266,189,312,w=1.4);F.line(166,289,212,289,w=1.4)
F.rect(300,308,60,42,fill='lgreen');F.line(308,308,308,350,w=1.6);tx(F,332,330,'ìwé',15);F.label('roof',190,196,290,186);F.label('window',210,275,302,240);F.label('door',94,290,36,276)
s.fig('1-10',1,F,'Three shapes and where we see them','Above: a triangle, onígun mẹ́ta; a square, onígun mẹ́rin; a rectangle, onígun mẹ́rin gígùn. Each corner has a dot. Below: a house with a triangular roof, a square window and a rectangular door, and a book.')
F=Figure();Q=cells(F,['fìlà pupa\nred','bàtà dúdú\nblack','ẹyin funfun\nwhite','ewé: àwọ̀ ewé\ngreen'],cols=2,h=140,ph=46,size=17)
x,y=Q[0];fila(F,x,y-14,2.6,'red')
x,y=Q[1];F.path(f'M{x-46} {y-10} L{x-44} {y-50} C{x-30} {y-42} {x-20} {y-44} {x-12} {y-52} C{x+4} {y-32} {x+30} {y-34} {x+46} {y-20} L{x+46} {y-10} Z',fill='ink');F.rect(x-46,y-10,92,6,fill='mgrey',sw=1.4)
x,y=Q[2];F.ellipse(x,y-46,28,37,fill='white',w=2.6)
x,y=Q[3];F.path(f'M{x-52} {y-14} C{x-40} {y-76} {x+20} {y-86} {x+52} {y-70} C{x+40} {y-14} {x-14} {y-2} {x-52} {y-14} Z',fill='green');F.path(f'M{x-62} {y-6} C{x-30} {y-26} {x+10} {y-50} {x+44} {y-66}',w=2.4,stroke='white')
s.fig('2-04',1,F,'Four colours','Four pictures: a red cap, fìlà pupa; a black shoe, bàtà dúdú; a white egg, ẹyin funfun; a green leaf, ewé, with the colour àwọ̀ ewé.')
F,o=three(['Ẹ káàárọ̀, mà.','Ẹ kú ọdún!','O kú ọjọ́ ìbí!'],h=170)
x,y=o[0];kneel(F,x-34,y,1.0);who(F,x+36,y,1.2,dress='mgreen',hat='tie')
x,y=o[1];who(F,x-32,y,1.2,shirt='mblue',hat='cap',arms=((-20,-34),(26,-54)));who(F,x+32,y,1.2,dress='mred',hat='tie',arms=((-26,-54),(20,-34)))
x,y=o[2];kid(F,x-2,y,1.15,True,'mred',mouth='laugh',arms=((-26,-84),(26,-84)));F.polygon([(x-19,y-110),(x-22,y-134),(x-10,y-122),(x-2,y-138),(x+6,y-122),(x+18,y-134),(x+15,y-110)],fill=Y_,w=2)
s.fig('2-10',1,F,'Greetings at home and on happy days','Three pictures. 1: a girl kneels before her mother, Ẹ káàárọ̀, mà. 2: a man and a woman give each other the hand on a feast day, Ẹ kú ọdún! 3: a child with a paper crown lifts her arms, O kú ọjọ́ ìbí!')
F=Figure();panel(F,2,2,396,220);F.line(10,204,390,204,w=1.6)
for x,g,c,n,t,a in ((72,False,'mblue','Adé','Mo fẹ́ràn\nbọ́ọ̀lù.',0),(200,True,'mred','Bísí','Mo fẹ́ràn\nìwé.',0),(328,False,'mgreen','Musa','Mo fẹ́ràn\norin.',0)):
    kid(F,x,204,.98,g,c,mouth='laugh');say(F,x-55,12,110,52,t,(x+2,98),bold=True);tx(F,x,236,n,16)
F.icon('ball',118,192,24);F.rect(232,176,26,22,fill='white');F.line(245,176,245,198,w=1.6);F.path('M366 150 L366 126 L380 122 L380 146',w=2.4);F.ellipse(362,151,5,4,fill='ink');F.ellipse(376,147,5,4,fill='ink')
s.fig('3-04',1,F,'What three children like','Three children speak. Adé, with a ball: Mo fẹ́ràn bọ́ọ̀lù. Bísí, with a book: Mo fẹ́ràn ìwé. Musa, with music notes: Mo fẹ́ràn orin.')
F=Figure()
def leg(x,y):F.path(f'M{x-14} {y-40} L{x+10} {y-40} C{x+8} {y-10} {x+8} {y+6} {x+14} {y+14} C{x+30} {y+18} {x+42} {y+22} {x+42} {y+34} L{x-16} {y+34} C{x-20} {y+10} {x-12} {y-10} {x-14} {y-40} Z',fill='#f0d3bd');[F.line(x+q,y+28,x+q-2,y+34,w=1.4) for q in(26,32,38)]
def headp(x,y):
    F.circle(x-34,y+4,8,fill='#f0d3bd');F.circle(x+34,y+4,8,fill='#f0d3bd');F.circle(x,y,34,fill='#f0d3bd');F.path(f'M{x-33} {y-6} C{x-36} {y-46} {x+36} {y-46} {x+33} {y-6} C{x+20} {y-22} {x-20} {y-22} {x-33} {y-6} Z',fill='ink');F.dot(x-12,y-2,3);F.dot(x+12,y-2,3);F.path(f'M{x-3} {y+8} L{x+4} {y+8}',w=2);F.path(f'M{x-12} {y+16} Q{x} {y+26} {x+12} {y+16}',w=2.2)
for i,(a,b,e) in enumerate((('o','rí','head'),('e','tí','ear'),('i','mú','nose'),('ọ','wọ́','hand'),('ẹ','sẹ̀','leg, foot'))):
    x=(68,200,332,134,266)[i];y=44 if i<3 else 206
    if i==0:headp(x,y)
    elif i==4:leg(x-10,y)
    else:pic(F,('','ear','nose','hand')[i],x,y,76)
    for q,t,c in((-1,a,'lblue'),(1,b,'lred')):F.rect(x-46 if q<0 else x+1,y+46,45,36,r=4,fill=c,sw=2);tx(F,x+q*23,y+64,t,20)
    tx(F,x,y+97,e,14,False)
s.fig('3-08',1,F,'Two pieces for each word','Five pictures with a word in two boxes: o and rí, head; e and tí, ear; i and mú, nose; ọ and wọ́, hand; ẹ and sẹ̀, leg or foot.')
F=Figure()
def train(y,W,E_):
    n=len(W);x=6;w=(388-34-10*(n-1))/n
    F.path(f'M{x} {y+44} L{x} {y+12} L{x+12} {y+12} L{x+12} {y} L{x+22} {y} L{x+22} {y+12} L{x+28} {y+12} L{x+28} {y+44} Z',fill='mgrey');x=38
    for i,(a,e) in enumerate(zip(W,E_)):
        F.line(x-9,y+38,x,y+38,w=3);F.rect(x,y,w,44,r=5,fill=('lblue','lred','lgreen','white')[i]);tx(F,x+w/2,y+22,a,20);tx(F,x+w/2,y+72,e,14,False);[F.circle(x+w*q,y+49,7,fill='white') for q in(.25,.75)];x+=w+10
    F.circle(15,y+49,7,fill='white')
tx(F,88,14,'who?',14,False);tx(F,212,14,'does what?',14,False);tx(F,336,14,'what?',14,False)
train(28,['Adé','ra','ẹja.'],['Adé','bought','fish']);train(134,['Adé','ra','fìlà','pupa.'],['Adé','bought','a cap','red'])
s.fig('3-09',1,F,'The sentence train','Two trains. The first has three wagons: Adé, ra, ẹja: who, does what, what. The second has four wagons: Adé, ra, fìlà, pupa: Adé bought a red cap.')
F=Figure();Q=cells(F,['Bísí lọ sí oko.','Ó rí ehoro kan.','Bísí pàtẹ́wọ́.','Ehoro sáré lọ.'],cols=2,h=150,ph=28,num=True,size=16)
def corn(x,y):F.icon('maize',x,y-28,56)
x,y=Q[0];floor(F,x,y,180);kid(F,x-20,y,.92,True,'mred',legs=((-14,0),(14,0)));F.path(f'M{x-6} {y-34} C{x-4} {y-20} {x+16} {y-20} {x+18} {y-34} Z',fill=Y_);corn(x+42,y);corn(x+72,y)
x,y=Q[1];floor(F,x,y,180);kid(F,x-58,y,.92,True,'mred',mouth='open');pic(F,'hare',x+34,y-28,66);F.icon('grass',x+80,y-11,28)
x,y=Q[2];floor(F,x,y,180);kid(F,x,y,.98,True,'mred',arms=(((-20,-40),(-2,-56)),((20,-40),(2,-56))),mouth='laugh');[F.line(x+a,y-62,x+a*1.5,y-70,w=2) for a in(-20,20)]
x,y=Q[3];floor(F,x,y,180);kid(F,x-66,y,.86,True,'mred')
with F.at(x+44,y-32,.62,14):pic(F,'hare',0,0,100)
[F.line(x-26,y-q,x-6,y-q,w=1.8) for q in(14,26,38)]
s.fig('3-10',1,F,'Bísí and the hare','Four pictures. 1: Bísí goes to the farm with a basket. 2: she sees a hare. 3: she claps her hands. 4: the hare runs away.')
s.save()
