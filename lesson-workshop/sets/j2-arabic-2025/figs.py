"figures of j2-arabic-2025. People and small helpers: the first parts of ../p4-arabic-2025/figs.py and ../j1-arabic-2025/figs.py"
_h=open('/work/ln/tmp/p4-arabic-2025/figs.py',encoding='utf-8').read()
exec(_h.split('# 1-02\n')[0].replace("Set('p4-arabic-2025')","Set('j2-arabic-2025')").replace("'p4-arabic-2025-'","'j2-arabic-2025-'"))
_j=open('/work/ln/tmp/j1-arabic-2025/figs.py',encoding='utf-8').read()
for x in ('mob',):exec(next(l for l in _h.split('\n') if l.startswith(f'def {x}(F)')),globals())
def part(a,b):exec(_j[_j.index(a):_j.index(b)],globals())
part('def A(F,x,y,t','# 1-01');part('def medal(F)','def rings');part('def bridge(F','bridge(F,28,[(284');part('def coach(F','F=Figure();gl(F,4,396,72)');part('def verb(F','# 2-10')
part('def door(F','F=Figure();h=138')
def case(F,x,y,k=1,c='mred'):
    with F.at(x,y,k):F.path('M-10 -44 L-10 -54 L10 -54 L10 -44',w=3);F.rect(-24,-44,48,44,r=4,fill=c,sw=2.2);F.line(-12,-44,-12,0,w=1.6);F.line(12,-44,12,0,w=1.6)
def woman(F,x,y,k=1,col='mred',**a):
    kid(F,x,y,k,False,col,**a)
    with F.at(x,y,k):F.path('M-13 -62 L13 -62 L23 -6 L-23 -6 Z',fill=col,w=2);F.path('M-20 -62 C-30 -106 30 -106 20 -62 L12 -66 C18 -96 -18 -96 -12 -66 Z',fill='lblue',w=2)
def house(F,x,y,k=1):
    with F.at(x,y,k):F.rect(-28,-44,56,44,fill='white',sw=2.2);F.path('M-36 -44 L0 -76 L36 -44 Z',fill='mred',w=2.2);F.rect(-8,-26,16,26,fill=BR,sw=1.8)
def flame(F):F.icon('fire',0,0,92)
def walk(F):kid(F,8,44,.84,arms=((-26,-46),(20,-30)),legs=((-16,0),(12,0)));F.arrow(-16,40,-44,40,w=3)
# 1-05
F=Figure();h=146
x,y=panel(F,0,h=h);gl(F,x-88,x+88,y+108);house(F,x+50,y+108,.9);donkey(F,x-34,y+108,.72);A(F,x,y+129,'أَمَامَ الْبَابِ',22)
x,y=panel(F,1,h=h);gl(F,x-88,x+88,y+108);house(F,x+50,y+108,.9);man(F,x-30,y+108,.8,'lblue','o',arms=((-34,-54),(34,-54)),cap='white');F.text(x-66,y+40,'?',size=30,bold=True);A(F,x,y+129,'ضَاعَ الْحِمَارُ.',22)
x,y=panel(F,2,h=h);gl(F,x-88,x+88,y+108);man(F,x+40,y+108,.8,'lblue','sad',arms=((-34,-50),(22,-34)),cap='white')
F.rect(x-64,y+78,56,30,fill='mgrey',sw=2.2);F.ellipse(x-36,y+78,28,8,fill='grey',w=2);[F.line(x+a,y+78,x+a,y+34,w=3) for a in(-64,-8)];F.line(x-68,y+34,x-4,y+34,w=3.4);F.line(x-36,y+34,x-36,y+62,w=1.8);F.rect(x-43,y+58,14,12,fill=BR,sw=1.6);A(F,x,y+129,'عِنْدَ الْبِئْرِ',22)
x,y=panel(F,3,h=h);gl(F,x-88,x+88,y+108);house(F,x-52,y+108,.9);man(F,x+32,y+108,.8,'lblue',arms=((-30,-66),(30,-66)),cap='white');A(F,x,y+129,'هُوَ يَضْحَكُ.',22)
fig('1-05',F,'The man and his donkey','Four pictures, read from right to left. 1 A donkey stands in front of a house. 2 The man stands there alone with a question mark: the donkey got lost. 3 He looks beside a well. 4 He comes back to his house and laughs.')
# 1-07
F=Figure();F.rect(70,6,260,268,r=4,fill='white',sw=2.6);[F.circle(a,18,4,fill='red',w=1.4) for a in(84,316)]
A(F,200,40,'ضَاعَ حِمَارٌ أَسْوَدُ.',28);donkey(F,206,156,.86)
for i,t in enumerate(('كَانَ أَمَامَ بَيْتِي يَوْمَ الثُّلَاثَاءِ.','هَلْ رَأَيْتَهُ؟','مِنْ فَضْلِكَ اِتَّصِلْ بِسَالِمٍ.')):A(F,200,182+i*33,t,22)
for y,t in((40,'what'),(182,'where,\nwhen'),(248,'whom\nto call')):F.text(34,y,t,size=14,bold=True,halo=False);F.line(58,y,74,y,w=1.6)
fig('1-07',F,'A notice for the lost donkey','A sheet of paper with a small drawing of a donkey and Arabic lines: a black donkey got lost. It was in front of my house on Tuesday. Did you see it? Please call Salim. English words at the side show what, where and when, and whom to call.')
# 1-08
F=Figure();gl(F,8,392,256)
F.rect(150,206,100,50,fill=Y,sw=2.2);F.text(200,232,'1',size=26,bold=True,halo=False)
kid(F,200,206,1.05,True,'mred',arms=((-28,-82),(28,-82)));pic(F,medal,200,162,34)
kid(F,330,256,1.05,True,'mgreen',arms=((-34,-60),(22,-34)));kid(F,70,256,1.05,False,'mblue',arms=((-22,-34),(34,-60)))
bub(F,308,54,172,50,'أَلْفُ مُبَارَكٍ!',326,146,27);bub(F,98,54,186,50,'نَحْنُ فَخُورُونَ بِكِ.',74,146,23)
for x,t in((330,'هُدَى'),(200,'زَيْنَبُ'),(70,'إِبْرَاهِيمُ')):A(F,x,274,t,22)
fig('1-08',F,'After the competition','Zaynab stands on a box with the number 1, a medal on her chest and both arms up. Huda at the right says in Arabic: a thousand congratulations! Ibrahim at the left says: we are proud of you.')
# 1-09
F=Figure();gl(F,4,396,72);gl(F,4,396,196)
coach(F,216,29,110,'الْبَيْتُ','lblue');coach(F,84,29,120,'كَبِيرٌ','lgreen');F.line(146,40,160,40,w=3)
engine(F,338,153,'إِنَّ');coach(F,216,153,110,'الْبَيْتَ','lred');coach(F,84,153,120,'كَبِيرٌ','lgreen');F.line(146,164,160,164,w=3);F.line(272,164,289,164,w=3)
F.text(216,92,'-u',size=17,bold=True);F.text(84,92,'-un',size=17,bold=True);F.text(216,216,'-a',size=18,bold=True,color='red');F.text(84,216,'-un (no change)',size=15,bold=True);F.text(338,216,'indeed',size=17,bold=True)
fig('1-09',F,'The engine inna','Two trains with Arabic words. The first has two coaches: the house, big, with the endings -u and -un. In the second train the engine inna, indeed, pulls them: the first coach now ends in -a, the last one does not change.')
# 1-10
F=Figure();verb(F,[('إِنَّنِي','indeed I','the speaker'),('إِنَّكَ','indeed you','to a boy'),('إِنَّكِ','indeed you','to a girl'),('إِنَّهُ','indeed he','a boy, a book'),('إِنَّهَا','indeed she','a girl, a bag'),('إِنَّنَا','indeed we','the speakers'),('إِنَّهُمْ','indeed they','others')])
fig('1-10',F,'Inna with seven pronouns','A table. Arabic form, English meaning and person: indeed I, indeed you (to a boy), indeed you (to a girl), indeed he, indeed she, indeed we, indeed they.')
# 2-01
F=Figure();gl(F,8,392,262);door(F,36,262,True)
man(F,112,262,1.08,'white',arms=((-24,-36),(30,-46)),cap='white');case(F,160,262,.8)
kid(F,240,262,1.05,False,'mblue',arms=((-32,-50),(22,-34)));man(F,348,262,1.08,'lgreen',arms=((-32,-50),(24,-34)),beard=False)
bub(F,216,92,228,46,'حَجًّا مَبْرُورًا وَسَعْيًا مَشْكُورًا!',240,148,20);bub(F,292,30,208,42,'الْحَمْدُ لِلَّهِ عَلَى السَّلَامَةِ!',350,144,20)
bub(F,82,30,148,42,'بَارَكَ اللهُ فِيكَ.',84,158,21)
for x,t in((112,'الْعَمُّ'),(240,'يُوسُفُ'),(348,'الْجَارُ')):A(F,x,279,t,21)
fig('2-01',F,'Welcome home','The uncle stands with his bag beside the open door. Yusuf greets him in Arabic with the words for a pilgrim. The neighbour says: praise be to God for the safe arrival. The uncle answers: may God bless you.')
# 2-03
F=Figure()
def desk1(F):kid(F,6,26,.72,False,'mblue',arms=((-26,-40),(18,-36)));F.rect(-36,4,76,34,fill=BR,sw=2.2);F.rect(-30,-8,16,12,fill='mgreen',sw=1.8)
def belt(F):F.path('M-44 14 L44 14 L44 28 L-44 28 Z',fill='grey',w=2.2);[F.circle(q,36,6,fill='mgrey',w=2) for q in(-32,0,32)];case(F,-22,14,.66,'mblue');case(F,22,14,.66)
def cust(F):F.rect(-44,12,88,12,fill=BR,sw=2.2);F.line(-36,24,-36,42,w=3.4);F.line(36,24,36,42,w=3.4);F.rect(-26,-10,52,22,fill='mred',sw=2.2);F.path('M-26 -10 L-20 -38 L32 -38 L26 -10 Z',fill='lred',w=2.2);F.path('M-14 -10 Q-6 -20 2 -10 Q10 -20 18 -10',fill='white',w=1.8)
def gate(F):F.rect(-40,-36,80,78,fill='white',sw=2.4);F.rect(-28,-14,26,56,fill='lblue',sw=1.8);F.rect(2,-14,26,56,fill='lblue',sw=1.8);F.icon('sun',0,-25,20)
for i,(p,t,s) in enumerate(((lambda F:V.plane(F,0,0,.5),'الطَّائِرَةُ',23),(desk1,'مُوَظَّفُ الْجَوَازَاتِ',21),(belt,'قَاعَةُ الْحَقَائِبِ',22),(cust,'الْجَمَارِكُ',23),(gate,'بَابُ الْمَطَارِ',23))):
    x,y=((332,6),(200,6),(68,6),(68,180),(200,180))[i]
    F.rect(x-58,y,116,148,r=6,fill='white',sw=1.7);F.mark(x+43,y+14,i+1)
    with F.at(x-2,y+44,.8):p(F)
    w=t.split()
    for q,u in enumerate(w if len(w)==2 else ['',w[0]]):
        if u:A(F,x,y+97+q*31 if len(w)==2 else y+112,u,22)
F.arrow(272,62,260,62,w=3);F.arrow(140,62,128,62,w=3);F.arrow(68,156,68,178,w=3);F.arrow(128,252,140,252,w=3)
kid(F,300,316,.9,False,'mblue',arms=((-22,-34),(28,-62)));kid(F,350,316,.9,True,'mred',arms=((-28,-62),(22,-34)));F.arrow(260,272,276,272,w=3)
fig('2-03',F,'The way of those who arrive','Five numbered stations joined by arrows, starting at the upper right, each with its Arabic name: 1 the aeroplane, 2 the passport officer at his desk, 3 the hall of the bags with a belt, 4 the customs with an open bag, 5 the gate of the airport. Behind the gate two children wave.')
# 2-05
F=Figure()
def inn(F):F.rect(-34,-38,40,76,fill='white',sw=2.4);F.arrow(44,0,-12,0,w=5)
def out(F):F.rect(-4,-38,40,76,fill='white',sw=2.4);F.arrow(16,0,-44,0,w=5)
def info(F):F.circle(0,0,34,fill='mblue',w=2.4);F.text(0,1,'i',size=40,bold=True,halo=False,color='white')
def waith(F):
    F.circle(-2,-28,15,fill='white',w=2.2);F.line(-2,-28,-2,-38,w=2);F.line(-2,-28,6,-26,w=2)
    for a in(-28,14):F.path(f'M{a-6} -2 L{a-6} 22 L{a+16} 22 M{a-4} 22 L{a-4} 40 M{a+14} 22 L{a+14} 40',w=4)
def stop(F):F.polygon([pol(0,0,38,22.5+q*45) for q in range(8)],fill='red',w=2.4);F.rect(-22,-5,44,10,fill='white',sw=0.1,stroke='none')
def queue(F):[kid(F,a,42,.6,bool(q%2),('mblue','mred','mgreen')[q],arms=((-14,-34),(14,-34))) for q,a in enumerate((-32,0,32))]
grid(F,[('الدُّخُولُ',inn),('الْخُرُوجُ',out),('الِاسْتِعْلَامَاتُ',info),('قَاعَةُ الِانْتِظَارِ',waith),('قِفْ!',stop),('قِفْ فِي الصَّفِّ',queue)],3,130,76,20)
fig('2-05',F,'Six signs of public places','Six signs, read from the right, with Arabic words: entrance, exit, information; below: waiting hall with seats and a clock, stop, stand in the queue with three people.')
# 2-06
F=Figure();house(F,312,120,.8);gl(F,216,392,120);gl(F,8,184,120);F.icon('tree',54,76,88);F.icon('tree',142,76,88);[F.icon('flower',a,104,30) for a in(78,98,118)]
F.text(200,70,'but',size=22,bold=True);F.arrow(224,92,176,92,w=3)
A(F,312,146,'الْبَيْتُ صَغِيرٌ،',24);A(F,108,146,'لٰكِنَّ الْحَدِيقَةَ كَبِيرَةٌ.',23)
for i,(t,e,w) in enumerate((('إِنَّ','indeed','at the beginning'),('أَنَّ','that','in the middle'),('لٰكِنَّ','but','between opposites'))):
    x=332-i*132;F.rect(x-62,178,124,94,r=6,fill='lblue',sw=1.7);A(F,x,204,t,32);F.text(x,236,e,size=17,bold=True,halo=False);F.text(x,258,w,size=14,halo=False)
fig('2-06',F,'But: two sides of one thing','At the right a small house, at the left a big garden with trees and flowers; an arrow with the word but leads from one to the other. Arabic: the house is small, but the garden is big. Below three boxes: inna, indeed, at the beginning; anna, that, in the middle; lakinna, but, between opposites.')
# 2-08
F=Figure()
bridge(F,28,[(334,104,'لَعِبَ','lred'),(208,120,'يُوسُفُ','lblue'),(74,136,'كُرَةَ الْقَدَمِ','lgreen')],[(66,100,'Yusuf','lblue'),(182,100,'played','lred'),(316,130,'football.','lgreen')],[(0,1),(1,0),(2,2)],0)
bridge(F,188,[(330,126,'فِي مَدِينَتِنَا','lgreen'),(200,110,'مَلْعَبٌ','lblue'),(74,110,'وَاسِعٌ','lred')],[(41,74,'There is','white'),(112,60,'a wide','lred'),(198,104,'playground','lblue'),(318,128,'in our town.','lgreen')],[(0,3),(1,2),(2,1)],0)
fig('2-08',F,'The words change places','Two Arabic sentences above, read from the right, and their English translation below, read from the left. Lines join the partners. Yusuf played football: in Arabic the verb stands first. There is a wide playground in our town: the English words there is have no partner.')
# 2-09
F=Figure()
for i,(e,a,r) in enumerate((('The market is big.','السُّوقُ كَبِيرٌ.','no "is"'),('I have a brother.','عِنْدِي أَخٌ.','"have": with me'),('a new shirt','قَمِيصٌ جَدِيدٌ','new goes behind'),('The girl went.','ذَهَبَتِ الْبِنْتُ.','verb with -at'),("my mother's bag",'حَقِيبَةُ أُمِّي','first the thing'))):
    y=rows(F,i,5,52);F.mark(22,y+26,i+1);F.text(112,y+18,e,size=16,bold=True,halo=False);F.text(112,y+38,r,size=14,halo=False,color='red');F.arrow(200,y+26,226,y+26,w=2.6);A(F,310,y+25,a,27)
fig('2-09',F,'Five holes on the way into Arabic','Five rows, English at the left, Arabic at the right. 1 The market is big: no word for is. 2 I have a brother: have becomes with me. 3 A new shirt: new goes behind. 4 The girl went: the verb ends in -at. 5 My mother\'s bag: first the thing, then the owner.')
# 2-10
F=Figure()
def outh(F):house(F,26,42,.72);F.icon('fire',26,-18,40);kid(F,-26,42,.6,arms=((-18,-44),(18,-44)),legs=((-12,0),(10,0)));F.arrow(-36,-30,-58,-30,w=3)
def far(F):house(F,38,42,.5);F.icon('fire',38,2,26);kid(F,-38,42,.62);kid(F,-62,42,.46,True,'mred');F.path('M-20 34 L16 34 M-20 34 L-13 29 M-20 34 L-13 39 M16 34 L9 29 M16 34 L9 39',w=2.2)
def callf(F):kid(F,-14,44,.9,True,'mgreen',arms=((-20,-34),((26,-54),(17,-74))));F.rect(0,-32,7,15,r=2,fill='ink',sw=1);F.rect(18,-34,48,30,r=6,fill='white',sw=2);F.text(42,-19,'112',size=18,bold=True,halo=False)
def noback(F):house(F,30,42,.72);F.icon('fire',30,-18,40);kid(F,-38,42,.6,arms=((-18,-34),(20,-44)));F.arrow(-22,-26,4,-26,w=3);F.path('M-44 -40 L44 40 M44 -40 L-44 40',w=4,stroke='red')
for i,(p,t) in enumerate(((outh,'اُخْرُجْ مِنَ الْبَيْتِ!'),(far,'قِفْ بَعِيدًا!'),(callf,'اِتَّصِلْ بِرِجَالِ الْإِطْفَاءِ!'),(noback,'لَا تَرْجِعْ إِلَى الْبَيْتِ!'))):
    x,y=panel(F,i,h=142)
    with F.at(x-4,y+58,1.02):p(F)
    A(F,x,y+124,t,21)
fig('2-10',F,'Four steps in a fire','Four pictures, read from right to left, with Arabic commands. 1 A child runs out of a burning house: go out. 2 Two children stand far from the house: stand far away. 3 A girl telephones, 112: call the firefighters. 4 The way back into the house is crossed out: do not go back.')
# 3-01
F=Figure()
def lamp(F):F.line(0,-44,0,-28,w=3);F.path('M-26 0 C-26 -36 26 -36 26 0 Z',fill=Y,w=2.4);F.circle(0,6,9,fill='white',w=2);[F.line(a,22,a*1.5,38,w=2.2) for a in(-20,0,20)]
def rug(F):F.path('M-34 -22 L34 -22 L44 26 L-44 26 Z',fill='mgreen',w=2.4);F.path('M-24 -12 L24 -12 L30 16 L-30 16 Z',fill='none',w=2);[F.line(a,26,a,34,w=1.8) for a in range(-40,41,10)]
def grass(F):F.icon('grass',0,4,92)
def lion(F):F.polygon([pol(0,-2,42 if q%2==0 else 33,q*15) for q in range(24)],fill='#c98a3c',w=2);F.circle(0,-2,25,fill=Y,w=2.2);[F.dot(a,-8,2.8) for a in(-9,9)];F.path('M-6 2 L6 2 L0 9 Z',fill='ink',w=1);F.path('M0 9 L0 13 M-9 12 Q-4 18 0 13 Q4 18 9 12',w=2)
def hero(F):kid(F,0,46,.92,False,'mblue',arms=(((-28,-44),(-14,-32)),((28,-44),(14,-32))))
for i,(p,a,q,b,t) in enumerate((('moon','الْقَمَرُ',lamp,'مِصْبَاحٌ','كَأَنَّ الْقَمَرَ مِصْبَاحٌ.'),(grass,'الْعُشْبُ',rug,'بِسَاطٌ','كَأَنَّ الْعُشْبَ بِسَاطٌ.'),(hero,'الْوَلَدُ',lion,'أَسَدٌ','كَأَنَّ الْوَلَدَ أَسَدٌ.'))):
    y=rows(F,i,3,100);pic(F,p,352,y+38,62);A(F,352,y+84,a,22);pic(F,q,48,y+38,62);A(F,48,y+84,b,22);A(F,200,y+40,t,25);F.text(200,y+72,('as if','as if','as if')[i],size=15,halo=False);F.path(f'M312 {y+62} L88 {y+62}',w=1.4,dash=True,stroke='grey')
fig('3-01',F,'As if','Three rows, each with two pictures and an Arabic sentence between them. The moon and a lamp: as if the moon were a lamp. The grass and a carpet: as if the grass were a carpet. A boy and a lion: as if the boy were a lion.')
# 3-02
F=Figure()
F.path('M224 104 C196 104 196 68 222 66 C222 34 262 26 276 46 C292 18 340 24 342 52 C376 46 392 74 378 94 C372 106 360 106 350 106 Z',fill='lblue',w=2.4)
A(F,292,76,'لَيْتَ',40);F.rect(54,8,84,100,fill='#fff3c2',sw=2.4);F.path('M138 8 L160 0 L160 116 L138 108 Z',fill=BR,w=2.4);A(F,96,56,'لَعَلَّ',38)
F.text(292,126,'if only: hardly possible',size=14,bold=True);F.text(100,126,'perhaps: possible',size=14,bold=True)
for i,(a,b) in enumerate((('لَيْتَ الْقَمَرَ قَرِيبٌ!','لَعَلَّ الطَّرِيقَ قَصِيرٌ.'),('لَيْتَنِي طَائِرٌ!','لَعَلَّكَ بِخَيْرٍ.'))):
    for x,t,f in((300,a,'lblue'),(100,b,'#fff3c2')):box(F,x,164+i*52,190,44,t,23,fill=f)
fig('3-02',F,'The cloud of wishes and the door of hopes','At the right a cloud with the Arabic word layta, if only, for things that are hardly possible: if only the moon were near, if only I were a bird. At the left an open door with laalla, perhaps, for possible things: I hope the road is short, I hope you are well.')
# 3-03
F=Figure()
def hw(F):F.icon('tap',-16,-20,52);F.path('M-20 20 C-6 8 16 8 30 16 C36 24 28 32 16 32 L-16 36 Z',fill=BR,w=2.2);F.path('M-6 32 C8 22 28 24 40 30 C42 38 32 42 24 42 L-4 44 Z',fill=BR,w=2.2);[F.circle(a,b,r,fill='white',w=1.5) for a,b,r in((0,14,6),(12,10,5),(22,18,6))]
def face2(F):F.circle(0,-4,32,fill=BR,w=2.4);F.path('M-32 -8 C-32 -46 32 -46 32 -8 C18 -24 -18 -24 -32 -8 Z',fill='ink',w=1);F.dot(-11,-7,2.8);F.dot(11,-7,2.8)
def cov(F):F.circle(0,-4,32,fill=BR,w=2.4);F.path('M-32 -8 C-32 -46 32 -46 32 -8 C18 -24 -18 -24 -32 -8 Z',fill='ink',w=1);F.path('M-13 -9 L-6 -6 M13 -9 L6 -6',w=2.4);F.path('M46 44 L12 24 L-16 16 C-20 10 -16 4 -8 4 L18 2 L50 20 Z',fill='mblue',w=2.4)
def drink(F):pic(F,'water',0,0,92);V.tick(F,26,-26,12)
def mask(F):face2(F);F.path('M-22 2 C-8 -3 8 -3 22 2 L18 22 C8 28 -8 28 -18 22 Z',fill='lblue',w=2.2);F.line(-22,4,-31,-4,w=1.8);F.line(22,4,31,-4,w=1.8);F.line(-15,11,15,11,w=1.4)
def homeb(F):F.path('M-44 -4 L0 -42 L44 -4 L36 -4 L36 42 L-36 42 L-36 -4 Z',fill='white',w=2.4);kid(F,0,40,.5)
def clin(F):F.rect(-38,-18,76,58,fill='white',sw=2.4);F.rect(-44,-28,88,12,fill='mgreen',sw=2.2);F.rect(-10,12,20,28,fill=BR,sw=2);F.path('M-5 -12 L5 -12 L5 -6 L11 -6 L11 3 L5 3 L5 9 L-5 9 L-5 3 L-11 3 L-11 -6 L-5 -6 Z',fill='red',w=1.4)
grid(F,[('اِغْسِلْ يَدَيْكَ',hw),('غَطِّ فَمَكَ',cov),('اِشْرَبْ مَاءً نَظِيفًا',drink),('اِلْبَسْ كِمَامَةً',mask),('اِبْقَ فِي الْبَيْتِ',homeb),('اِذْهَبْ إِلَى الْعِيَادَةِ',clin)],2,118,72,23)
fig('3-03',F,'Six pieces of advice','Six boxes in three rows, read from the right, with Arabic commands: wash your hands under a tap, cover your mouth with the arm; drink clean water, wear a mask; stay at home, go to the clinic.')
# 3-04
F=Figure()
def wav(F):mob(F);[F.path(f'M{s*28} -{a} Q{s*(28+a*.5)} 0 {s*28} {a}',w=2.6) for s in(-1,1) for a in(12,22)]
def msg(F):F.rect(-40,-34,80,50,r=10,fill='lgreen',sw=2.4);F.path('M-20 16 L-30 36 L-2 16',fill='lgreen',w=2.4);[F.line(-26,q,26-(q+20),q,w=3) for q in(-20,-9,2)]
def cam(F):F.rect(-42,-20,84,52,r=8,fill='mgrey',sw=2.4);F.rect(-16,-32,32,14,r=3,fill='mgrey',sw=2.2);F.circle(0,6,18,fill='white',w=2.4);F.circle(0,6,9,fill='mblue',w=2);F.circle(30,-9,4,fill=Y,w=1.6)
def mapp(F):F.path('M-42 -28 L-14 -36 L14 -28 L42 -36 L42 28 L14 36 L-14 28 L-42 36 Z',fill='white',w=2.4);F.line(-14,-36,-14,28,w=1.5);F.line(14,-28,14,36,w=1.5);F.path('M-34 24 C-20 4 -6 26 6 4 C12 -6 20 0 26 -8',w=3,stroke='blue',dash=True);F.path('M26 -8 C14 -24 20 -34 27 -34 C36 -34 40 -24 26 -8 Z',fill='red',w=1.8)
def calc(F):
    F.rect(-28,-40,56,80,r=6,fill='mgrey',sw=2.4);F.rect(-21,-33,42,18,fill='white',sw=1.8);F.text(9,-23,'12',size=14,bold=True,halo=False);[F.rect(-21+q%3*15,-8+q//3*15,11,10,r=2,fill='white',sw=1.4) for q in range(9)]
def tor(F):
    F.path('M0 -24 L-42 -46 L-42 14 L0 -10 Z',fill='#fff3c2',w=1.4)
    with F.at(18,0,.8):mob(F)
grid(F,[('اِتِّصَالٌ',wav),('رَسَائِلُ',msg),('التَّصْوِيرُ',cam),('خَرِيطَةٌ',mapp),('آلَةٌ حَاسِبَةٌ',calc),('مِصْبَاحٌ',tor)],3,130,76,23)
fig('3-04',F,'Six functions of the mobile phone','Six boxes, read from the right, with Arabic words: a call, messages, taking pictures; below: a map with a marked way, a calculator, a lamp.')
# 3-05
F=Figure();F.rect(4,4,392,236,r=10,fill='white',sw=2.6);F.rect(4,4,392,44,r=10,fill='mred',sw=2.6);A(F,284,25,'النَّجْدَةَ!',30);F.text(110,26,'112',size=28,bold=True,halo=False)
for i,(q,e,a) in enumerate((('مَنْ؟','who','اِسْمِي أَمِينَةُ.'),('أَيْنَ؟','where','أَنَا أَمَامَ السُّوقِ الْكَبِيرِ.'),('مَاذَا؟','what','حَدَثَ حَادِثٌ.'))):
    y=58+i*60;F.rect(292,y,96,52,r=6,fill='lblue',sw=1.6);A(F,340,y+25,q,30);F.rect(74,y,210,52,r=6,fill='white',sw=1.6);A(F,181,y+25,a,21);F.text(36,y+26,e,size=17,bold=True,halo=False)
fig('3-05',F,'The emergency card','A card with the number 112 and the Arabic word for help at the top. Below three questions with answers in Arabic: who? My name is Amina. Where? I am in front of the big market. What? An accident has happened.')
# 3-06
F=Figure();F.line(200,40,200,266,w=6);F.path('M150 276 L250 276 L232 262 L168 262 Z',fill='mgrey',w=2.2);F.line(70,48,330,48,w=5);F.circle(200,44,9,fill=Y,w=2.2)
for x,t,e,c,L in((300,'فَوَائِدُ','benefits','lgreen',('hear Arabic','record my voice','find words','call for help')),(100,'أَضْرَارٌ','harms','lred',('too little sleep','lost time','false news','unkind messages'))):
    F.line(x,48,x-76,104,w=1.8);F.line(x,48,x+76,104,w=1.8);F.rect(x-88,104,176,140,r=8,fill=c,sw=2);A(F,x+34,125,t,27);F.text(x-46,126,e,size=16,bold=True,halo=False)
    for i,s in enumerate(L):F.text(x,154+i*23,s,size=15,halo=False)
fig('3-06',F,'The balance of benefits and harms','A balance with two pans. Right pan, benefits: hear Arabic, record my voice, find words, call for help. Left pan, harms: too little sleep, lost time, false news, unkind messages.')
# 3-08
F=Figure()
F.text(200,14,'one line of verse, read from the right',size=15,bold=True)
F.path('M390 40 L390 30 L10 30 L10 40',w=2);A(F,200,48,'بَيْتٌ',24,halo=True)
for j,(a,b) in enumerate((('طَلَعَ الْبَدْرُ عَلَيْنَا','مِنْ ثَنِيَّاتِ الْوَدَاعِ'),('وَجَبَ الشُّكْرُ عَلَيْنَا','مَا دَعَا لِلَّهِ دَاعِ'))):
    y=72+j*58;F.rect(208,y,186,48,r=5,fill='lblue',sw=1.7);A(F,301,y+23,a,23);F.rect(6,y,186,48,r=5,fill='white',sw=1.7);A(F,99,y+23,b,23)
F.text(301,200,'first half',size=15,bold=True);A(F,301,226,'الصَّدْرُ',27);F.text(110,200,'second half',size=15,bold=True);A(F,110,226,'الْعَجُزُ',27)
F.ellipse(99,268,80,20,fill='lred',w=2);A(F,128,267,'الْوَدَاعِ',23);A(F,60,267,'دَاعِ',23);F.text(238,268,'the rhyme:',size=15,bold=True);A(F,328,267,'الْقَافِيَةُ',27)
fig('3-08',F,'The parts of a song','Two lines of the song in two columns. The first half of each line stands in the right column, the second half in the left. Below are the Arabic names: line of verse, first half, second half, and the rhyme with the two words that rhyme.')
# 3-09
F=Figure()
for x,t,e,c,L in((300,'كَانَ','verbs','lblue',(('كَانَ','was'),('صَارَ','became'),('أَصْبَحَ','became'),('لَيْسَ','is not'))),(100,'إِنَّ','particles','lgreen',(('إِنَّ','indeed'),('أَنَّ','that'),('كَأَنَّ','as if'),('لٰكِنَّ','but'),('لَيْتَ','if only'),('لَعَلَّ','perhaps')))):
    F.rect(x-96,4,192,246,r=8,fill='white',sw=1.8);F.rect(x-96,4,192,34,r=8,fill=c,sw=1.8);F.text(x,21,'family of '+('kāna: ' if t=='كَانَ' else 'inna: ')+e,size=14,bold=True,halo=False)
    for i,(a,b) in enumerate(L):A(F,x+46,58+i*34,a,23);F.text(x-44,58+i*34,b,size=15,halo=False)
box(F,300,284,192,48,'كَانَ الْجَوُّ جَمِيلًا.',25,fill='lblue');box(F,100,284,192,48,'إِنَّ الْجَوَّ جَمِيلٌ.',25,fill='lgreen')
F.text(300,324,'second part: fatḥa',size=15,bold=True,color='red');F.text(100,324,'first noun: fatḥa',size=15,bold=True,color='red')
fig('3-09',F,'Two families','Two lists with Arabic words. Family of kana, verbs: was, became, became, is not; example: the weather was beautiful, the second part takes fatha. Family of inna, particles: indeed, that, as if, but, if only, perhaps; example: indeed the weather is beautiful, the first noun takes fatha.')
# 3-10
F=Figure();N=[('speak','lblue'),('read','lgreen'),('translate','white'),('repair','lred')]
P=[];
for r in range(4):
    for c in range(5):P.append((350-c*75 if r%2==0 else 50+c*75,38+r*68))
F.polyline(P,w=8,stroke='mgrey')
for i,(x,y) in enumerate(P):
    if i in(0,19):F.rect(x-34,y-27,68,54,r=8,fill=Y,sw=2.2);F.text(x,y,'start' if i==0 else 'goal',size=17,bold=True,halo=False)
    else:
        t,f=N[(i-1)%4];F.rect(x-34,y-27,68,54,r=8,fill=f,sw=1.8);F.text(x,y-11,str(i),size=15,bold=True,halo=False);F.text(x,y+11,t,size=14,halo=False)
fig('3-10',F,'The board of the game','A path of twenty fields that winds from the upper right to the lower left and back. It begins with start and ends with goal; the eighteen fields between are numbered and carry in turn the words speak, read, translate, repair.')
ST.save()
