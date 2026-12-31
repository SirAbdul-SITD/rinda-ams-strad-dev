import sys;sys.path[:0]=['/work/ln/tmp/p1-hausa-2025']
from art import *
N='p4-hausa-2025';S=Set(N)
def fig(i,F,t,a,n=1):S.add(f'{N}-{i}',n,F,t,a)
# 1-02
F=Figure()
for i,x,y,m,g in cells(F,('malami, yarinya, Bala','kasuwa, makaranta, Kano','saniya, jaki, agwagwa','hula, tebur, ruwa'),2,192,122,34,size=15):
    F.rect(x,y,192,26,r=5,fill=('lblue','lred','lgreen',YE)[i],sw=1.6);T(F,m,y+13,('mutum (person)','wuri (place)','dabba (animal)','abu (thing)')[i],bold=True)
    if i==0:kid(F,x+48,g,.84,False,'mblue');kid(F,x+100,g,.74,True,'mred');kid(F,x+148,g,.74,False,'mgreen');ground(F,x+4,x+188,g)
    if i==1:pic(F,'market',x+50,y+74,72);pic(F,'school',x+138,y+74,76)
    if i==2:pic(F,'cow',x+38,y+72,58);donkey(F,x+100,y+70,.62);pic(F,'agwagwa',x+158,y+76,48)
    if i==3:pic(F,'hula',x+38,y+74,44);pic(F,'table',x+98,y+76,56);pic(F,'bucket',x+156,y+76,46)
fig('1-02',F,'Suna: kalmomi masu ambato (nouns: words that name)','Four boxes with pictures. Mutum, person: malami, yarinya, Bala. Wuri, place: kasuwa, makaranta, Kano. Dabba, animal: saniya, jaki, agwagwa. Abu, thing: hula, tebur, ruwa.')
# 1-05
F=Figure()
for i,x,y,m,g in cells(F,('Muna gaishe\nda kowa.','Muna\nsaurare.','Muna\ntaimako.'),3,126,126,46,gap=7,size=15):
    ground(F,x+3,x+123,g)
    if i==0:
        kid(F,x+36,g,.82,True,'mred',arms=((-14,-36),(22,-62)));oldman(F,x+90,g,.94,arms=((-16,-60),(16,-34)))
    if i==1:kid(F,x+38,g,.82,False,'mblue',mouth='open',arms=((-14,-36),(22,-50)));kid(F,x+90,g,.82,True,'lgreen',arms=(((-28,-62),(-15,-82)),(14,-34)))
    if i==2:
        kid(F,x+36,g,.82,True,'mred',arms=((-14,-36),(28,-48)));kid(F,x+88,g,.82,False,'mblue',arms=((-24,-46),(24,-38)));F.line(x+107,g-36,x+110,g,w=3.6,stroke=BR)
fig('1-05',F,'Mutunci a aikace (respect in action)','Three pictures. Muna gaishe da kowa: a girl greets an old man. Muna saurare: a boy speaks, a girl listens with a hand at her ear. Muna taimako: a girl gives her hand to a boy who walks with a stick.')
# 1-08
F=Figure()
def food(F,x,y):F.ellipse(x,y,26,7,fill='white',w=1.8);F.path(f'M{x-17} {y-3} C{x-12} {y-18} {x+12} {y-18} {x+17} {y-3} Z',fill=YE,w=1.6)
for i,x,y,m,g in cells(F,('Sallah','Kirsimeti','bikin aure (wedding)','Sabuwar Shekara\n(New Year)'),2,192,120,44,size=16):
    ground(F,x+4,x+188,g)
    if i==0:
        for a,gi,c in((44,False,'white'),(80,True,'mblue')):kid(F,x+a,g,.86,gi,c,arms=((-14,-36),(20,-50)))
        with F.at(x+44,g-88,.5):F.path('M-28 12 L-24 -14 L24 -14 L28 12 Z',fill='white',w=2)
        with F.at(x+158,y+28,.4):PIC['moon'](F)
        bench(F,x+140,g,70,30);food(F,x+140,g-36)
    if i==1:
        for a,gi,c in((40,True,'mred'),(76,False,'mgreen')):kid(F,x+a,g,.8,gi,c,arms=((-14,-36),(20,-50)))
        with F.at(x+138,y+26,.26):PIC['star'](F)
        bench(F,x+138,g,76,30);food(F,x+122,g-36);F.rect(x+146,g-50,22,20,fill='mred',sw=1.6);F.line(x+157,g-50,x+157,g-30,w=2.4,stroke='green');F.line(x+146,g-40,x+168,g-40,w=2.4,stroke='green')
    if i==2:
        kid(F,x+62,g,.98,True,'mred',arms=((-14,-36),(16,-40)));kid(F,x+100,g,.98,False,'white',arms=((-16,-40),(14,-36)));[F.circle(x+81+q,g-92+r,3,fill='mred',w=1) for q,r in((-8,0),(0,-5),(8,0))];ganga(F,x+156,g-32,.62)
    if i==3:F.rect(x+20,y+16,74,84,fill='white');F.rect(x+20,y+16,74,22,fill='mred');T(F,x+57,y+27,'Janairu',bold=True,size=14);T(F,x+57,y+70,'1',bold=True,size=40);kid(F,x+142,g,.86,False,'mblue',arms=((-24,-64),(24,-64)))
fig('1-08',F,'Bukukuwa huɗu (four celebrations)','Four pictures. Sallah: two children in new clothes, food on a table and the moon. Kirsimeti: two children, food, a gift and a star. Bikin aure: bride and bridegroom and a drum. Sabuwar Shekara: a calendar leaf with 1 January and a happy child.')
# 1-09
F=Figure();W=[('ni','I'),('kai','you (boy)'),('ke','you (girl)'),('shi','he'),('ita','she'),('mu','we'),('ku','you (many)'),('su','they')]
for i,(a,b) in enumerate(W):
    x=4+i%4*99.5;y=4+i//4*122;F.rect(x,y,94,114,r=6,fill='white',sw=1.6);g=y+66;mk=lambda q,gi,k=.52,c=None:kid(F,x+q,g,k,gi,c or ('mred' if gi else 'mblue'))
    if a=='ni':kid(F,x+47,g,.6,False,'mblue',arms=((-14,-36),((16,-46),(2,-52))))
    if a=='kai':mk(30,True,.46);F.arrow(x+42,y+34,x+56,y+34,w=2.2,stroke='red');mk(70,False,.58)
    if a=='ke':mk(30,False,.46);F.arrow(x+42,y+34,x+56,y+34,w=2.2,stroke='red');mk(70,True,.58)
    if a=='shi':mk(47,False,.58)
    if a=='ita':mk(47,True,.58)
    if a=='mu':mk(26,True);mk(47,False);mk(68,True);F.path(f'M{x+10} {y+72} Q{x+47} {y+82} {x+84} {y+72}',w=2.2,stroke='red')
    if a=='ku':mk(20,False,.42);F.arrow(x+30,y+36,x+42,y+36,w=2.2,stroke='red');mk(54,False);mk(76,True)
    if a=='su':mk(30,False);mk(64,True)
    T(F,x+47,y+88,a,bold=True,size=20);T(F,x+47,y+105,b,size=14)
fig('1-09',F,'Wakilan suna (pronouns)','Eight boxes with pictures: ni, I; kai, you, a boy; ke, you, a girl; shi, he; ita, she; mu, we; ku, you, many; su, they.')
# 2-02
F=Figure()
def purse(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-22 -10 L22 -10 L26 16 L-26 16 Z',fill='mred');F.path('M-22 -10 C-12 4 12 4 22 -10',w=2);F.circle(0,0,3,fill=YE,w=1.4)
def napep(F,x,g,k=1):
    with F.at(x,g,k):
        F.path('M-46 -12 L-46 -62 C-30 -72 14 -72 26 -60 L42 -30 L46 -12 Z',fill=YE);F.path('M-36 -54 L-10 -54 L-10 -32 L-36 -32 Z M0 -54 L20 -54 L32 -32 L0 -32 Z',fill='white',w=1.8)
        for q in(-28,30):F.circle(q,-9,10,fill='grey');F.circle(q,-9,3.4,fill='white',w=1.4)
for i,x,y,m,g in cells(F,('Ya ga jakar\nkuɗi.','Ya kira mai\njakar.','Ya mayar da\nita.'),3,126,132,46,gap=7,n=True,size=15):
    ground(F,x+3,x+123,g)
    if i==0:napep(F,x+72,g,.96);kid(F,x+22,g,.84,False,'mblue',arms=((-10,-36),(18,-44)));purse(F,x+60,g-40,.42)
    if i==1:kid(F,x+58,g,.96,False,'mblue',arms=((-24,-44),((22,-62),(15,-80))));purse(F,x+28,g-42,.5);F.rect(x+70,g-88,6,14,r=2,fill='grey',sw=1.4)
    if i==2:kid(F,x+34,g,.92,False,'mblue',arms=((-12,-36),(24,-46)));kid(F,x+94,g,.92,True,'mred',arms=((-22,-46),(12,-36)));purse(F,x+64,g-46,.5)
fig('2-02',F,'Riƙon amana a cikin labari (honesty in the story)','Three pictures. 1 A driver sees a purse in his yellow tricycle: Ya ga jakar kuɗi. 2 He holds the purse and telephones: Ya kira mai jakar. 3 He gives it back to a woman: Ya mayar da ita.')
# 2-05
F=Figure();y=10
P=(('Sabon','sifa','adjective','lgreen'),('malami','suna','noun','lblue'),('ya',None,None,'white'),('zo','aikatau','verb','lred'),('jiya.','bayanau','adverb',YE))
x=4;W=(84,92,40,76,92)
for (w,a,b,c),ww in zip(P,W):
    F.rect(x,10,ww,50,r=6,fill=c,sw=1.8);T(F,x+ww/2,35,w,bold=True,size=20)
    if a:F.arrow(x+ww/2,92,x+ww/2,63,w=2.2);T(F,x+ww/2,104,a,bold=True,size=16);T(F,x+ww/2,122,'('+b+')',size=14)
    x+=ww+2
T(F,200,150,'A new teacher came yesterday.')
F.rect(64,176,72,46,r=6,fill='#d9c7ea',sw=1.8);T(F,100,199,'Shi',bold=True,size=20);T(F,146,199,'ya zo jiya.',bold=True,size=20,anchor='start');F.arrow(100,254,100,225,w=2.2);T(F,100,266,'wakilin suna',bold=True,size=16);T(F,100,284,'(pronoun)',size=14)
fig('2-05',F,'Azuzuwan kalmomi biyar (five word classes)','The sentence Sabon malami ya zo jiya in boxes with arrows: sabon, sifa, adjective; malami, suna, noun; zo, aikatau, verb; jiya, bayanau, adverb. Below: Shi ya zo jiya, with shi, wakilin suna, pronoun.')
# 2-06
F=Figure();flow(F,('1  Zaɓi batu. (Choose a topic.)',"2  Tara ra'ayoyi. (Collect ideas.)",'3  Jera su. (Put them in order.)','4  Yi rubutun farko. (Write a first text.)','5  Duba, ka gyara. (Look and correct.)','6  Rubuta da kyau. (Write it neatly.)'),cols=['lblue','lblue','lblue','lred','lred','lgreen'])
fig('2-06',F,'Matakan rubutu (steps of writing)',"Six boxes joined by arrows from top to bottom: zaɓi batu, tara ra'ayoyi, jera su, yi rubutun farko, duba ka gyara, rubuta da kyau.")
# 2-07
F=Figure();y=4
for t,e,l,h,c in (('Gabatarwa','introduction',"Sunan makaranta, inda take\n(name of the school, where it is)",62,'lblue'),('Jiki','body',"Me muke da shi? Me muke yi?\najujuwa, bishiya, malamai, wasa\n(what we have, what we do)",92,'lred'),('Kammalawa','ending','Ina son makarantata saboda ...\n(I like my school because ...)',62,'lgreen')):
    F.rect(4,y,112,h,r=6,fill=c,sw=1.8);T(F,60,y+h/2-9,t,bold=True,size=16);T(F,60,y+h/2+10,'('+e+')');F.rect(122,y,274,h,r=6,fill='white',sw=1.6);T(F,259,y+h/2,l,size=15);y+=h+10
fig('2-07',F,"Sassan insha'i uku (three parts of a composition)",'Three rows. Gabatarwa, introduction: name and place of the school. Jiki, body: what we have and what we do. Kammalawa, ending: I like my school because.')
# 2-08
F=Figure();D=(('ganga','ana buga ta',ganga,.86,0),('kalangu','ana buga shi',kalangu,.86,-6),('garaya','ana kaɗa ta',garaya,.96,0),('goge','ana goga shi',goge,.92,0),('sarewa','ana busa ta',sarewa,.92,0),('algaita','ana busa ta',algaita,.92,0))
for i,(n,u,f,k,dx) in enumerate(D):
    x=4+i%3*133;y=4+i//3*158;F.rect(x,y,126,104,r=6,fill='white',sw=1.6);f(F,x+63+dx,y+(54 if n!='ganga' else 58),k);T(F,x+63,y+118,n,bold=True,size=17);T(F,x+63,y+138,u,size=15)
fig('2-08',F,'Kayan kiɗa shida (six instruments)','Six instruments with their names and the way of playing: ganga, a drum, is beaten; kalangu, an hourglass drum, is beaten with a stick; garaya, a lute with two strings, is plucked; goge, a fiddle, is bowed; sarewa, a flute, is blown; algaita, with a wide end, is blown. Not to scale.')
# 2-09
F=Figure()
for i,(t,e) in enumerate((('iyaye','parents'),('malamai','teachers'),('mai gadi','watchman'),("'yan sanda",'police'),("'yan kwana-kwana",'fire fighters'))):
    x=(4,137,270,70,204)[i];y=4 if i<3 else 172;F.rect(x,y,126,112,r=6,fill='white',sw=1.6);g=y+104;m=x+63;ground(F,x+4,x+122,g);T(F,m,y+126,t,bold=True,size=15);T(F,m,y+145,'('+e+')')
    if i==0:kid(F,x+32,g,.86,False,'mblue');kid(F,x+94,g,.86,True,'mred');kid(F,x+63,g,.56,False,'mgreen')
    if i==1:F.rect(x+56,y+16,62,42,fill='mgreen');T(F,x+87,y+37,'a e i',color='white',size=16);kid(F,x+34,g,.9,True,'lred',arms=((-14,-36),(24,-58)))
    if i==2:F.rect(x+66,y+30,8,74,fill='grey');F.rect(x+112,y+30,8,74,fill='grey');[F.line(x+q,y+40,x+q,y+104,w=2) for q in(80,88,96,104)];F.line(x+74,y+46,x+112,y+46,w=2.4);kid(F,x+36,g,.92,False,'mgrey',arms=((-14,-36),(20,-42)));F.line(x+55,g-60,x+55,g,w=3.4,stroke=BR)
    if i==3:
        kid(F,m,g,.94,False,'ink',arms=((-24,-44),(20,-36)));F.path(f'M{m-16} {g-86} L{m+16} {g-86} L{m+13} {g-98} L{m-13} {g-98} Z',fill='mblue',w=1.8);F.line(m-18,g-85,m+20,g-85,w=4)
    if i==4:
        kid(F,x+40,g,.9,False,'red',arms=((-12,-40),(28,-44)));F.path(f'M{x+26} {g-80} C{x+28} {g-100} {x+52} {g-100} {x+54} {g-80} Z',fill=YE,w=1.8);F.path(f'M{x+66} {g-42} Q{x+80} {g-56} {x+96} {g-34}',stroke='blue',w=3);flame(F,x+102,g,.56)
fig('2-09',F,'Masu kula da tsaro (people who keep us safe)',"Five pictures: iyaye, parents with a child; malamai, a teacher at the board; mai gadi, a watchman at a gate; 'yan sanda, a police officer; 'yan kwana-kwana, a fire fighter who sprays water on a fire.")
# 2-10
F=Figure();F.rect(150,22,100,40,r=6,fill=YE);T(F,200,42,'shugaba',bold=True,size=16);T(F,200,74,'(chair)')
F.rect(294,22,100,40,r=6,fill='white');T(F,344,42,'mai kula da\nlokaci',bold=True);T(F,344,74,'(time keeper)')
for x,c,t,e in((14,'lblue','ɓangare na ɗaya','(side one)'),(236,'lred','ɓangare na biyu','(side two)')):
    g=190
    for j in range(3):kid(F,x+34+j*42,g,.68,j==1,'mblue' if x<100 else 'mred',mouth='open' if j==(2 if x<100 else 0) else 'smile',arms=((-12,-34),(12,-34)))
    F.rect(x,g-30,152,34,r=4,fill=c);T(F,x+76,g-13,t,bold=True,size=16);T(F,x+76,g+16,e)
F.arrow(172,140,228,140,both=True,w=2.6,stroke='red')
F.rect(14,222,374,34,r=6,fill='lgreen');T(F,200,239,'alƙalai da masu sauraro (judges and listeners)',bold=True)
fig('2-10',F,'Wurin mahawara (the place of a debate)','A plan. Behind sits the chair, shugaba, beside him the time keeper. Left stands side one, right side two; a red arrow goes to and fro between them. In front sit the judges, alƙalai, and the listeners.')
# 3-02
F=Figure()
for i,x,y,m,g in cells(F,('sata\n(theft)','faɗa\n(fighting)','gobara\n(fire)','haɗarin mota\n(road accident)','ambaliya\n(flood)','jita-jita\n(rumours)'),3,126,104,46,gap=7,size=15):
    if i==0:F.rect(x+56,y+18,54,g-y-18,fill='white');F.rect(x+60,y+22,14,g-y-22,fill='mred');pic(F,'bag',x+92,g-18,28);kid(F,x+30,g,.74,False,'ink',lean=-4,mouth='',legs=((-14,-2),(10,-4)),arms=((-16,-36),(18,-40)));ground(F,x+4,x+122,g)
    if i==1:kid(F,x+36,g,.8,False,'mblue',lean=4,mouth='sad',arms=((-14,-46),(24,-56)));kid(F,x+88,g,.8,False,'mgreen',lean=-4,mouth='sad',arms=((-24,-56),(14,-46)));[F.line(m+a,y+20,m+b,y+28,w=2.4,stroke='red') for a,b in((-10,-4),(0,0),(10,4))];ground(F,x+4,x+122,g)
    if i==2:hut(F,m,g,.86);flame(F,m-20,g-32,.6);flame(F,m+14,g-38,.66);ground(F,x+4,x+122,g)
    if i==3:F.rect(x+2,g-10,122,17,fill='mgrey',sw=0.1);pic(F,'car',x+56,g-22,62);F.rect(x+90,y+14,8,g-y-14,fill='mgreen');F.path(f'M{x+80} {g-46} L{x+72} {g-56} M{x+85} {g-50} L{x+82} {g-62} M{x+102} {g-46} L{x+112} {g-54}',w=2.4,stroke='red')
    if i==4:hut(F,x+42,g-4,.9);tree(F,x+94,g-4,.46);river(F,x+2,g-22,122,28)
    if i==5:
        for j,q in enumerate((24,63,102)):kid(F,x+q,g,.66,j==1,('mblue','mred','mgreen')[j],mouth='o' if j<2 else 'smile',arms=((-12,-34),((18,-58),(12,-74)) if j<2 else (12,-34)))
        T(F,x+44,y+18,'...',bold=True,size=18);T(F,x+84,y+18,'?!',bold=True,size=17);ground(F,x+4,x+122,g)
fig('3-02',F,'Matsalolin tsaro (problems of security)','Six pictures: sata, a person beside an open door and a bag; faɗa, two boys who quarrel; gobara, a house on fire; haɗarin mota, a car that has hit a post; ambaliya, a house and a tree in the water; jita-jita, three children who whisper.')
# 3-04
F=Figure();y=4
for a,e,b,c,ic in (('sata','theft','rufe ƙofa, a sa ido','close the door, keep watch','l'),('faɗa','fighting','yi magana, a nemi sulhu','talk, seek peace','p'),('gobara','fire','kashe wuta, a ajiye ruwa','put out the fire, keep water ready','b'),('ambaliya','flood','share magudanar ruwa','clean the drains','r'),('jita-jita','rumours','tambaya kafin ka yarda','ask before you believe','q')):
    F.rect(4,y,92,46,r=6,fill='lred',sw=1.7);T(F,50,y+15,a,bold=True,size=16);T(F,50,y+34,'('+e+')');F.arrow(98,y+23,118,y+23,w=2.4);F.rect(121,y,275,46,r=6,fill='lgreen',sw=1.7);T(F,281,y+15,b,bold=True,size=16);T(F,281,y+34,'('+c+')')
    q=144;h=y+24
    if ic=='l':lock(F,q,h+4,.66)
    if ic=='p':
        for d in(-9,9):F.circle(q+d,h-6,7,fill='white',w=1.8);F.path(f'M{q+d-8} {h+16} C{q+d-8} {h} {q+d+8} {h} {q+d+8} {h+16} Z',fill='mblue',w=1.8)
    if ic=='b':pic(F,'bucket',q,h,32)
    if ic=='r':pic(F,'broom',q,h,36)
    if ic=='q':T(F,q,h,'?',bold=True,size=30,color='red')
    y+=54
fig('3-04',F,'Matsala da maganinta (a problem and its remedy)','Five rows with a problem and a remedy: theft, close the door and keep watch; fighting, talk and seek peace; fire, put it out and keep water ready; flood, clean the drains; rumours, ask before you believe.')
# 3-06
F=Figure()
def kettle(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-20 28 C-32 10 -24 -16 -10 -18 L10 -18 C24 -16 32 10 20 28 Z',fill='mblue');F.rect(-8,-28,16,10,fill='lblue');F.path('M22 4 C34 2 34 -10 44 -14',w=5);F.path('M-14 -20 C-10 -46 10 -46 14 -20',w=3)
for i,x,y,m,g in cells(F,('zaure','tabarma','buta','ƙwarya','fura','goro'),3,126,100,32,gap=7,size=17):
    if i==0:F.rect(x+22,y+34,82,g-y-34,fill=TAN);F.path(f'M{x+14} {y+34} L{m} {y+8} L{x+112} {y+34} Z',fill=YE);F.path(f'M{m-14} {g} L{m-14} {y+58} Q{m} {y+44} {m+14} {y+58} L{m+14} {g} Z',fill='ink');ground(F,x+6,x+120,g)
    if i==1:
        F.polygon([(x+26,y+34),(x+114,y+34),(x+98,y+76),(x+10,y+76)],fill=YE);[F.line(x+26+j*11-j*0,y+34,x+10+j*11,y+76,w=1.4,stroke='red' if j%2 else 'green') for j in range(1,8)]
    if i==2:kettle(F,m-4,y+54,1)
    if i==3:F.path(f'M{m-40} {y+42} C{m-36} {y+92} {m+36} {y+92} {m+40} {y+42} Z',fill='#e0a566');F.ellipse(m,y+42,40,11,fill='#f0dfc0');F.path(f'M{m-32} {y+62} L{m-22} {y+54} L{m-12} {y+66} L{m} {y+57} L{m+12} {y+66} L{m+22} {y+54} L{m+32} {y+62}',w=1.8)
    if i==4:
        for a,b in((-24,20),(0,24),(24,20),(-12,2),(12,2)):F.circle(m+a,y+50+b,13,fill='#e9e0cc',w=1.9)
    if i==5:
        for a,b,r in((-20,56,-12),(20,56,14)):
            with F.at(m+a,y+b,1,r):F.path('M0 -22 C22 -22 22 20 0 22 C-22 20 -22 -22 0 -22 Z',fill='mred');F.path('M0 -22 C6 -6 -6 6 0 22',w=2)
fig('3-06',F,'Kalmomin gida da baƙo (words of the house and the guest)','Six pictures with Hausa names: zaure, an entrance room; tabarma, a mat; buta, a kettle; ƙwarya, a calabash; fura, balls of millet; goro, two kola nuts.')
# 3-07
F=Figure()
for i,(t,x,y,w) in enumerate((('Da farko masunta suna taruwa.',4,4,392),('Sannan su shiga ruwa.',4,150,192),('A ƙarshe ana auna kifi.',204,150,192))):
    h=108;F.rect(x,y,w,h,r=5,fill='white',sw=1.6);T(F,x+w/2,y+h+16,t,bold=True,size=15);num(F,x+15,y+15,i+1)
    if i==0:
        river(F,x+1,y+84,390,23);F.path(f'M{x+2} {y+80} L{x+300} {y+80}',w=2,stroke='green')
        for j,q in enumerate((52,110,168,226,282)):
            kid(F,x+q,y+80,.68,False,('mblue','mred','mgreen','mgrey','mblue')[j],arms=((-20,-40),(20,-40)));hnet(F,x+q-20,y+46,.4);F.circle(x+q+19,y+50,9,fill='#e0a566',w=1.8);F.circle(x+q+19,y+43,3,fill='white',w=1.2)
        with F.at(x+346,y+86,.8):boat(F,0,0,1)
        kid(F,x+338,y+80,.5,False,'mred',arms=((-14,-40),(16,-40)));ganga(F,x+360,y+66,.36)
    if i==1:
        kid(F,x+84,y+94,.84,False,'mblue',arms=((-26,-62),(24,-58)),mouth='open');river(F,x+1,y+74,190,33);hnet(F,x+48,y+44,.6);F.circle(x+140,y+72,17,fill='#e0a566');F.ellipse(x+140,y+58,7,3.4,fill='white',w=1.4);pic(F,'fish',x+44,y+92,34)
    if i==2:
        g=y+100;ground(F,x+4,x+188,g);kid(F,x+38,g,.8,False,'mblue',arms=((-14,-36),(20,-58)));F.line(x+70,y+16,x+160,y+16,w=4,stroke=BR);F.line(x+72,y+16,x+72,g,w=4,stroke=BR);F.line(x+158,y+16,x+158,g,w=4,stroke=BR);F.line(x+115,y+16,x+115,y+26,w=2.4);F.circle(x+115,y+36,10,fill='white');F.line(x+115,y+36,x+120,y+30,w=2);F.line(x+115,y+46,x+115,y+56,w=2.4)
        with F.at(x+115,y+72,1,0):pic(F,'fish',0,0,62)
fig('3-07',F,'Bikin kamun kifi na Argungu','Three pictures. 1 Five fishermen with hand nets and gourds stand at the river, a drummer sits in a boat: Da farko masunta suna taruwa. 2 A fisherman in the water with a net and a floating gourd: Sannan su shiga ruwa. 3 A big fish hangs on a scale: A ƙarshe ana auna kifi.')
# 3-09
F=Figure()
for x,t,c in((4,'BIRNI (city)','lblue'),(204,'ƘAUYE (village)','lgreen')):
    F.rect(x,4,192,236,r=6,fill='white',sw=1.6);F.rect(x,4,192,28,r=6,fill=c,sw=1.6);T(F,x+96,18,t,bold=True,size=16);g=136;ground(F,x+4,x+188,g)
    if x<9:
        for a,w,h,cc in((14,38,86,'lgrey'),(58,44,64,'lblue'),(108,34,92,'lred')):
            F.rect(x+a,g-h,w,h,fill=cc);[F.rect(x+a+6+p*13,g-h+8+q*17,8,9,fill='white',sw=1.2) for p in range(int((w-8)//13)) for q in range(int((h-14)//17))]
        F.rect(x+61,g-61,38,21,fill='white',sw=1.2);F.line(x+80,g-58,x+80,g-43,w=4,stroke='red');F.line(x+72,g-50.5,x+88,g-50.5,w=4,stroke='red');pic(F,'car',x+164,g-14,42)
    else:
        hut(F,x+44,g,.86,TAN);tree(F,x+100,g,.72);pic(F,'hen',x+76,g-12,24);[F.line(x+136+j*12,g,x+136+j*12,g-30,w=2.4,stroke='green') for j in range(4)];[F.path(f'M{x+136+j*12} {g-14} Q{x+144+j*12} {g-26} {x+147+j*12} {g-18} M{x+136+j*12} {g-20} Q{x+129+j*12} {g-32} {x+126+j*12} {g-24}',stroke='green',w=1.8) for j in range(4)];sun(F,x+164,60,9)
    for j,(p,q) in enumerate(((('asibitoci','(hospitals)'),('ayyuka','(work)'),('lantarki','(electricity)')) if x<9 else (('iska mai tsabta','(clean air)'),('sabon abinci','(fresh food)'),('maƙwabta','(neighbours)')))):T(F,x+96,160+j*28,p+'  '+q,bold=True,size=14)
fig('3-09',F,'Birni ko ƙauye?','Two pictures. The city with tall houses, a hospital and a car: hospitals, work, electricity. The village with a hut, a tree, a hen and a field: clean air, fresh food, neighbours.')
# 3-10
F=Figure();F.table([['','Shirin Rediyon Aji\n(programme of the class radio)'],['1','Labarai (news)'],['2','Kalmomi (words and their classes)'],['3','Waƙa (poem)'],['4','Kiɗa (music)'],['5','Mahawara (debate)']],firstcol=True,widths=[.4,3],w=350)
fig('3-10',F,'Shirin Rediyon Aji (programme of the class radio)','A table with five numbered parts of the programme: labarai, news; kalmomi, words and their classes; waƙa, poem; kiɗa, music; mahawara, debate.')
S.save()
