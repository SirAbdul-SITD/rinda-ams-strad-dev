"figures of j1-arabic-2025. People and small helpers: the first part of ../p4-arabic-2025/figs.py"
_h=open('/work/ln/tmp/p4-arabic-2025/figs.py',encoding='utf-8').read()
exec(_h.split('# 1-02\n')[0].replace("Set('p4-arabic-2025')","Set('j1-arabic-2025')").replace("'p4-arabic-2025-'","'j1-arabic-2025-'"))
def take(*n):
    for x in n:exec(next(l for l in _h.split('\n') if l.startswith(f'def {x}(F)')),globals())
take('mob','meat')
def A(F,x,y,t,s=24,**k):ar(F,x,y,t+('\u200f' if t[-1]=='،' else ''),s,**k)
def box(F,x,y,w,h,t,s=24,fill='white',dash=False,sw=1.6,en=None):
    F.rect(x-w/2,y-h/2,w,h,r=6,fill=fill,sw=sw,dash=dash);A(F,x,y-(9 if en else 0),t,s)
    if en:F.text(x,y+h/2-12,en,size=13,halo=False)
# 1-01
def medal(F):F.path('M-16 -44 L-2 -6 L14 -6 L24 -44 L10 -44 L4 -22 L-2 -44 Z',fill='mred',w=2);F.circle(4,16,24,fill=Y,w=2.4);F.circle(4,16,14,fill='none',w=1.8)
def rings(F):
    for s in(-1,1):F.circle(s*13,10,21,fill='none',w=6);F.circle(s*13,10,21,fill='none',w=3,stroke='#f2c838')
    F.path('M-13 -14 L-22 -27 L-4 -27 Z',fill='white',w=1.8)
def baby(F):F.path('M-40 12 C-40 46 40 46 40 12 L40 4 L-40 4 Z',fill=BR,w=2.4);F.ellipse(6,2,34,15,fill='lblue',w=2);F.circle(-22,-6,14,fill=BR,w=2.2);F.path('M-29 -7 q3 3 6 0 M-20 -7 q3 3 6 0 M-25 1 q3 3 6 0',w=1.5);F.path('M-44 42 Q0 52 44 42',w=3)
def feast(F):
    F.path('M-46 -34 Q0 -8 46 -34',w=2)
    for i,(a,b) in enumerate(((-34,-28),(-16,-21),(4,-20),(24,-25))):F.path(f'M{a} {b} l14 0 l-7 15 Z',fill=('mred','mgreen','mblue',Y)[i],w=1.6)
    with F.at(0,20,.62):PIC['gift'](F)
F=Figure()
grid(F,[('نَجَاحٌ',medal),('عُرْسٌ',rings),('مَوْلُودٌ',baby),('عِيدٌ',feast)],2,128,78,26)
fig('1-01',F,'Four occasions for joy','Four boxes, read from the right, with Arabic words: success with a medal, a wedding with two rings; below a new baby in a cradle, a feast with flags and a gift.')
# 1-04
F=Figure();gl(F,8,392,250);kid(F,300,250,1.15,False,'mblue',arms=((-34,-52),(22,-34)));kid(F,100,250,1.15,True,'mred',arms=((-26,-80),(28,-82)));F.rect(118,118,34,42,fill='white',sw=2);F.text(135,139,'A',size=22,bold=True,halo=False)
for x,t in((300,'أَحْمَدُ'),(100,'مَرْيَمُ')):A(F,x,269,t,25)
bub(F,278,34,228,52,'لِمَاذَا أَنْتِ سَعِيدَةٌ؟',296,128,26);bub(F,112,92,208,44,'نَجَحْتُ فِي الِامْتِحَانِ!',82,138,23)
fig('1-04',F,'The good news','Ahmad at the right asks Maryam in Arabic: why are you happy? Maryam lifts her arms, holds a sheet with the mark A and answers: I passed the examination!')
# 1-05
F=Figure();gl(F,8,392,250)
F.rect(20,196,206,18,r=3,fill='lblue',sw=2);F.line(26,214,26,250,w=4);F.line(220,214,220,250,w=4);F.rect(14,140,12,110,r=3,fill=BR,sw=2);F.rect(28,176,50,22,r=8,fill='white',sw=2)
F.circle(64,166,22,fill=BR,w=2.2);F.path('M42 162 C42 134 86 134 86 162 C76 152 52 152 42 162 Z',fill='ink',w=1);F.dot(57,166,2.2);F.dot(71,166,2.2);F.path('M58 177 Q64 173 70 177',w=2)
F.path('M84 196 C90 166 120 172 150 178 L214 184 C222 186 224 196 224 200 L84 200 Z',fill='mgreen',w=2.2)
kid(F,312,250,1.15,False,'mred',arms=((-32,-46),(22,-34)));[F.circle(a,b,10,fill='#f0a24a',w=2) for a,b in((262,196),(278,196),(270,182))];F.path('M248 200 L292 200 L286 216 L254 216 Z',fill=BR,w=2)
bub(F,300,40,150,50,'سَلَامَتَكَ!',310,128,28);bub(F,106,84,188,48,'أَنَا أَحْسَنُ الْيَوْمَ.',72,136,25)
A(F,312,269,'يُوسُفُ',24);A(F,120,269,'بِلَالٌ',24)
fig('1-05',F,'A visit to a sick friend','Bilal lies in bed at the left and says in Arabic: I am better today. Yusuf stands at the right with a basket of oranges and says: get well!')
# 1-06
F=Figure()
for i,(t,e,L) in enumerate((('فَرَحٌ','joy',('مُبَارَكٌ!','أَحْسَنْتَ!','عِيدٌ سَعِيدٌ!')),('حُزْنٌ','sorrow',('قَلْبِي مَعَكُمْ.','أَحْسَنَ اللهُ عَزَاءَكُمْ.','الْبَقَاءُ لِلَّهِ.')))):
    x=298-i*196;F.rect(x-94,4,188,226,r=8,fill='lgreen' if i==0 else 'lblue',sw=1.8);A(F,x+30,30,t,30);F.text(x-46,31,e,size=17,bold=True,halo=False)
    for j,s in enumerate(L):box(F,x,82+j*52,182,44,s,21 if 'عَزَاء' in s else 25)
fig('1-06',F,'Words for joy, words for sorrow','Two boxes. Under joy stand three Arabic expressions: congratulations, well done, a happy feast. Under sorrow: my heart is with you, may God give you good comfort, what remains belongs to God.')
# 1-07
F=Figure();F.map_nigeria(states=False,rivers=True,scale=False,x=36,w=328);k=328/(12.05*.988);P=lambda lo,la:(36+(lo-2.66)*.988*k,16+(13.9-la)*k)
for t,lo,la,dx,dy in(('أَبُوجَا',7.49,9.06,36,-4),('لَاغُوسُ',3.39,6.45,-4,18),('كَانُو',8.52,12.0,0,-17),('إِبَادَانُ',3.9,7.38,34,-2),('كَادُونَا',7.44,10.52,42,-2)):
    x,y=P(lo,la)
    if t=='أَبُوجَا':F.polygon([pol(x,y,9 if q%2==0 else 4,90+q*36) for q in range(10)],fill='red',w=1.4)
    else:F.circle(x,y,4,fill='ink')
    A(F,x+dx,y+dy,t,23,halo=True)
A(F,*P(5.9,11.1),'نَهْرُ النَّيْجَرِ',21,halo=True);A(F,*P(11.5,10.25),'نَهْرُ بِنُوِي',21,halo=True)
for x,y,t in((200,6,'شَمَالٌ'),(214,306,'جَنُوبٌ'),(374,118,'شَرْقٌ'),(22,90,'غَرْبٌ')):A(F,x,y,t,21)
fig('1-07',F,'Nigeria in Arabic','A map of Nigeria with Arabic names: Abuja marked with a star, Kano and Kaduna in the north, Ibadan and Lagos in the south-west, the River Niger coming from the north-west and the River Benue from the east. The four directions stand round the map.')
# 1-08
F=Figure();F.rect(146,10,36,92,fill='#3f9a55',sw=0.1,stroke='none');F.rect(182,10,36,92,fill='white',sw=0.1,stroke='none');F.rect(218,10,36,92,fill='#3f9a55',sw=0.1,stroke='none');F.rect(146,10,108,92,fill='none',sw=2);F.line(144,6,144,150,w=4)
A(F,318,34,'عَلَمُنَا',27);A(F,318,74,'أَخْضَرُ وَأَبْيَضُ',23)
gl(F,8,392,214)
for i,(g,c) in enumerate(((0,'mblue'),(1,'mred'),(0,'white'),(1,Y),(0,'mgreen'),(1,'lblue'))):kid(F,60+i*56,214,.78,bool(g),c,arms=((-28,-44),(28,-44)))
for i,t in enumerate(('الْهَوْسَا','الْيُورُبَا','الْإِيبُو','الْفُولَانِيَّةُ')):box(F,346-i*98,240,92,38,t,22,fill='lgreen')
A(F,60,40,'وَطَنُنَا',28);A(F,60,78,'مَعًا',28)
fig('1-08',F,'Many peoples, one homeland','The green and white flag of Nigeria with the Arabic words: our flag, green and white. Below six children hold hands. Under them stand four languages in Arabic: Hausa, Yoruba, Igbo, Fulfulde.')
# 1-10
F=Figure()
def bridge(F,y,AR,EN,links,t):
    "Arabic words from right to left above, English below, lines between partners"
    for x,w,s,f in AR:box(F,x,y,w,42,s,26,fill=f)
    for x,w,s,f in EN:F.rect(x-w/2,y+86,w,34,r=6,fill=f,sw=1.6,dash=f=='white');F.text(x,y+103,s,size=17,bold=True,halo=False)
    for a,b in links:F.line(AR[a][0],y+22,EN[b][0],y+85,w=2,stroke='grey')
bridge(F,28,[(284,130,'الْكِتَابُ','lblue'),(122,120,'جَدِيدٌ','lgreen')],[(66,104,'The book','lblue'),(182,50,'is','white'),(286,90,'new.','lgreen')],[(0,0),(1,2)],0)
bridge(F,188,[(326,110,'هٰذَا','lred'),(200,110,'كِتَابٌ','lblue'),(74,110,'جَدِيدٌ','lgreen')],[(50,76,'This','lred'),(120,40,'is','white'),(200,70,'a new','lgreen'),(296,90,'book.','lblue')],[(0,0),(1,3),(2,2)],0)
fig('1-10',F,'The words change places','Two Arabic sentences above, read from the right, and their English translation below, read from the left. Lines join the partners: the book, new; this, a book, new. The English word is stands in a broken box and has no partner.')
# 2-03
def hands(F):F.icon('tap',-14,-16,54);F.path('M-6 18 C4 8 22 8 34 14 C38 20 32 26 22 26 L-4 32 Z',fill=BR,w=2);F.path('M4 30 C14 22 34 22 44 28 C46 34 38 38 30 38 L6 42 Z',fill=BR,w=2);[F.line(-4+q*7,2,-4+q*7,10,w=2,stroke='blue') for q in range(3)]
def family(F):
    kid(F,-34,40,.56);kid(F,34,40,.56,True,'mred');kid(F,0,30,.56,True,'mgreen');F.ellipse(0,26,40,13,fill=BR,w=2.2);F.ellipse(0,24,16,5,fill='white',w=1.6)
def plate(F):F.ellipse(0,6,40,20,fill='white',w=2.4);F.ellipse(0,4,24,11,fill='lblue',w=1.6);F.path('M-10 2 C-6 -12 12 -12 14 2 Z',fill='white',w=1.8)
def platef(F):
    F.ellipse(0,8,42,22,fill='white',w=2.4);F.ellipse(0,6,29,13,fill='lgrey',w=1.4)
    with F.at(-2,2,.5):F.path('M-42 0 C-24 -28 14 -26 28 0 C14 26 -24 28 -42 0 Z',fill='mblue',w=2.4);F.path('M26 0 L46 -18 L42 0 L46 18 Z',fill='mblue',w=2.2);F.dot(-26,-5,3)
def quiet(F):F.circle(0,0,32,fill=BR,w=2.4);F.path('M-32 -4 C-32 -42 32 -42 32 -4 C18 -20 -18 -20 -32 -4 Z',fill='ink',w=1);F.dot(-11,-3,2.8);F.dot(11,-3,2.8);F.path('M-10 15 L10 15',w=3);F.path('M4 30 L4 8 C4 2 12 2 12 8 L12 30 Z',fill=BR,w=2)
def thanks(F):kid(F,-20,42,.78,False,arms=((-20,-34),(28,-56)));kid(F,24,42,.9,True,'mred',arms=((-26,-50),(20,-34)))
def washp(F):F.path('M-42 4 L42 4 L34 38 L-34 38 Z',fill='mblue',w=2.4);F.ellipse(6,-12,26,18,rot=-30,fill='white',w=2.2);[F.circle(a,b,5,fill='white',w=1.5) for a,b in((-26,-2),(-12,-8),(28,0))]
F=Figure();H=('قَبْلَ الْأَكْلِ','الْأَكْلُ','بَعْدَ الْأَكْلِ')
C=[((hands,'أَغْسِلُ يَدَيَّ'),(family,'أَجْلِسُ')),((platef,'آكُلُ'),(quiet,'لَا أَتَكَلَّمُ')),((thanks,'أَشْكُرُ أُمِّي'),(washp,'أَغْسِلُ طَبَقِي'))]
for i in range(3):
    x=330-i*130;F.rect(x-63,4,126,290,r=6,fill=('lblue','white','lgreen')[i],sw=1.6);A(F,x,25,H[i],23);F.line(x-63,46,x+63,46,w=1.6)
    for j,(p,t) in enumerate(C[i]):pic(F,p,x,92+j*124,74);A(F,x,146+j*124,t,21)
fig('2-03',F,'Before, during and after the meal','Three columns, read from the right, with Arabic words. Before eating: I wash my hands, I sit down. Eating: I eat, I do not talk. After eating: I thank my mother, I wash my plate.')
# 2-04
F=Figure()
for j,(t,e) in enumerate((('to a boy','-'),('to a girl','-'))):F.text((240,86)[j],14,t,bold=True,halo=False)
F.text(352,14,'meaning',bold=True,halo=False)
for i,(e,a,b) in enumerate((('you eat','تَأْكُلُ','تَأْكُلِينَ'),('do not eat!','لَا تَأْكُلْ!','لَا تَأْكُلِي!'),('you drink','تَشْرَبُ','تَشْرَبِينَ'),('do not drink!','لَا تَشْرَبْ!','لَا تَشْرَبِي!'))):
    y=30+i*58;f='white' if i%2==0 else 'lgreen'
    F.rect(316,y,80,52,fill=f,sw=1.5);F.text(356,y+26,e,size=13,halo=False);F.rect(164,y,152,52,fill=f,sw=1.5);A(F,240,y+28,a,26);F.rect(4,y,160,52,fill=f,sw=1.5);A(F,84,y+28,b,26)
fig('2-04',F,'From you eat to do not eat','A table. White rows: you eat, you drink in Arabic, to a boy and to a girl. Green rows: do not eat, do not drink. To a boy the last sign becomes sukun; to a girl the last letter nun falls away.')
# 2-06
def sheet(F,L,y0=8,h=300):
    F.path(f'M70 {y0} L330 {y0} L330 {y0+h} L70 {y0+h} Z',fill='white',w=2.4)
F=Figure();sheet(F,0,6,318)
for i,(y,x,t,s) in enumerate(((30,240,'أَبُوجَا، يَوْمُ الْخَمِيسِ',21),(68,258,'عَزِيزِي عُمَرُ،',23),(104,256,'تَحِيَّةً طَيِّبَةً.',23),(160,210,None,0),(246,252,'اُكْتُبْ لِي!',23),(290,146,'صَدِيقُكَ يُوسُفُ',23))):
    if t:A(F,x,y,t,s)
    else:
        A(F,206,138,'كَيْفَ حَالُكَ؟ أَنَا بِخَيْرٍ.',21);A(F,206,168,'عِنْدِي صَدِيقٌ جَدِيدٌ.',21);F.text(206,200,'. . .',size=20,bold=True);F.rect(82,120,234,98,r=6,fill='none',sw=1.3,dash=True)
    F.mark(352,y,i+1)
for y,t in((30,'place, day'),(68,'my dear'),(104,'greeting'),(168,'message'),(246,'end'),(290,'name')):F.text(33,y,t,size=13,halo=False)
fig('2-06',F,'The six parts of a personal letter','A letter in Arabic with six numbered parts: 1 place and day: Abuja, Thursday; 2 my dear Umar; 3 a good greeting; 4 the message; 5 the end: write to me; 6 the name: your friend Yusuf.')
# 2-07
F=Figure();box(F,200,26,260,42,'عَزِيزِي / عَزِيزَتِي',26,fill='lblue')
F.rect(20,64,360,126,r=8,fill='none',sw=1.8,dash=True);A(F,200,84,'الْمَوْضُوعُ',26)
for i,(t,e) in enumerate((('أَنَا','about me'),('خَبَرٌ','my news'),('سُؤَالٌ','my question'))):x=318-i*118;box(F,x,142,108,76,t,26,fill=('lgreen','lred',Y)[i],en=e)
box(F,200,228,260,42,'اُكْتُبْ لِي! / اُكْتُبِي لِي!',23,fill='lblue');F.arrow(200,48,200,62,w=2.2);F.arrow(200,191,200,205,w=2.2)
fig('2-07',F,'The plan of my letter','A plan from top to bottom: my dear (to a boy, to a girl); the message with three boxes, about me, my news, my question; the end: write to me.')
# 2-08
def face(F):F.circle(0,-6,28,fill=BR,w=2.4);F.path('M-28 -10 C-28 -42 28 -42 28 -10 C14 -24 -14 -24 -28 -10 Z',fill='ink',w=1);F.dot(-9,-8,2.4);F.dot(9,-8,2.4);F.path('M-8 6 Q0 12 8 6',w=2);[F.circle(a,b,5,fill='lblue',w=1.6) for a,b in((-24,8),(-16,18),(22,10),(14,20))];F.path('M-34 34 L34 34 L26 46 L-26 46 Z',fill='mblue',w=2)
def teeth(F):F.path('M-36 -20 C-18 -34 18 -34 36 -20 C38 18 -38 18 -36 -20 Z',fill='mred',w=2.4);F.path('M-28 -16 C-12 -24 12 -24 28 -16 L26 -2 C10 4 -10 4 -26 -2 Z',fill='white',w=2);[F.line(a,-19,a,1,w=1.4) for a in(-14,0,14)];F.rect(-2,-10,46,9,r=3,fill='mblue',sw=2);[F.line(a,-1,a,7,w=2.2) for a in(2,7,12,17)]
def shirt(F):V.shirt(F,-6,0,78,'white');F.path('M34 -38 l3 9 l9 3 l-9 3 l-3 9 l-3 -9 l-9 -3 l9 -3 Z',fill=Y,w=1.4)
def sweep(F):kid(F,-14,44,.84,False,'mgreen',arms=((-20,-34),(26,-50)));F.line(10,-6,30,34,w=3.4,stroke='#a97f5b');F.path('M26 30 L36 26 L46 42 L24 46 Z',fill=Y,w=2)
def bin_(F):F.icon('refuse bin',0,0,92)
def dirty(F):pic(F,'water',0,0,86);F.path('M-20 -12 Q-10 -18 0 -12 Q10 -6 20 -12 L16 36 L-16 36 Z',fill='#b09468',w=1.6);[F.dot(a,b,2.6) for a,b in((-8,4),(6,12),(-4,24),(10,26))];F.path('M-34 -34 L34 38 M34 -34 L-34 38',w=4,stroke='red')
F=Figure()
grid(F,[('أَغْسِلُ وَجْهِي',face),('أُنَظِّفُ أَسْنَانِي',teeth),('ثِيَابٌ نَظِيفَةٌ',shirt),('نُنَظِّفُ الْفَصْلَ',sweep),('الْقُمَامَةُ',bin_),('الْمَاءُ الْقَذِرُ',dirty)],3,130,78,20)
fig('2-08',F,'Clean every day','Six boxes, read from the right, with Arabic words: I wash my face, I clean my teeth, clean clothes; below: we clean the classroom, the rubbish into the bin, dirty water crossed out.')
# 2-09
def coach(F,x,y,w,t,f,s=27):
    F.rect(x-w/2,y-26,w,52,r=5,fill=f,sw=2.2);A(F,x,y-1,t,s)
    for d in(-w*.28,w*.28):F.circle(x+d,y+34,8,fill='mgrey',w=2)
def engine(F,x,y,t,w=96):
    F.path(f'M{x-w/2} {y-26} L{x+10} {y-26} L{x+10} {y-36} L{x+24} {y-36} L{x+24} {y-26} L{x+w/2} {y-26} L{x+w/2+10} {y+26} L{x-w/2} {y+26} Z',fill=Y,w=2.2);A(F,x-2,y-1,t,28)
    for d in(-28,28):F.circle(x+d,y+34,9,fill='mgrey',w=2)
F=Figure();gl(F,4,396,72);gl(F,4,396,196)
coach(F,216,29,110,'الْفَصْلُ','lblue');coach(F,84,29,120,'نَظِيفٌ','lgreen');F.line(146,40,160,40,w=3)
engine(F,338,153,'كَانَ');coach(F,216,153,110,'الْفَصْلُ','lblue');coach(F,84,153,120,'نَظِيفًا','lred');F.line(146,164,160,164,w=3);F.line(272,164,289,164,w=3)
F.text(216,92,'-u',size=17,bold=True);F.text(84,92,'-un',size=17,bold=True);F.text(216,216,'-u (no change)',size=15,bold=True);F.text(84,216,'-an',size=17,bold=True,color='red');F.text(338,216,'was',size=17,bold=True)
fig('2-09',F,'The engine kana','Two trains with Arabic words. The first has two coaches: the classroom, clean, with the endings -u and -un. In the second train the engine kana, was, pulls them: the first coach does not change, the last one now ends in -an.')
# tables of verbs
def verb(F,L,w=(150,110,126),h=40):
    for i,(t,e,g) in enumerate(L):
        y=4+i*(h+2);F.rect(4,y,392,h,r=5,fill='white' if i%2 else 'lblue',sw=1.3);A(F,318,y+h/2-1,t,28);F.text(190,y+h/2,e,size=16,halo=False);F.text(64,y+h/2,g,size=13,halo=False)
# 2-10
F=Figure();verb(F,[('كُنْتُ','I was','the speaker'),('كُنْتَ','you were','to a boy'),('كُنْتِ','you were','to a girl'),('كَانَ','he was','a boy, a man'),('كَانَتْ','she was','a girl, a woman'),('كُنَّا','we were','the speakers'),('كَانُوا','they were','others')])
fig('2-10',F,'Kana with seven persons','A table of the verb kana. Arabic form, English meaning and person: I was, you were (to a boy), you were (to a girl), he was, she was, we were, they were.')
# 3-01
def tab(F):F.rect(-40,-30,80,60,r=7,fill='grey',sw=2.4);F.rect(-32,-23,64,46,fill='lblue',sw=1.6);[F.line(-22,q,r,q,w=2) for q,r in((-12,20),(-2,14),(8,20))]
def scr(F):F.rect(-44,-36,88,58,r=4,fill='mgrey',sw=2.4);F.rect(-37,-29,74,44,fill='white',sw=1.6);F.circle(-14,-7,10,fill=Y,w=1.6);F.path('M-34 14 L-8 -4 L8 8 L20 -8 L36 14 Z',fill='mgreen',w=1.6);F.line(0,22,0,36,w=4);F.line(-18,38,18,38,w=4)
def dic(F):F.rect(-30,-38,60,76,r=6,fill='mblue',sw=2.4);F.rect(-22,-29,44,24,fill='white',sw=1.6);F.circle(-4,12,11,fill='white',w=2.4);F.line(4,20,16,32,w=4.5);F.line(-15,-21,15,-21,w=2);F.line(-15,-13,6,-13,w=2)
def app(F):[F.rect(-34+q%2*38,-34+q//2*38,31,31,r=7,fill=('mred',Y,'mgreen','mblue')[q],sw=2.2) for q in range(4)]
F=Figure()
grid(F,[('حَاسُوبٌ',comp),('هَاتِفٌ مَحْمُولٌ',mob),('جِهَازٌ لَوْحِيٌّ',tab),('شَاشَةٌ',scr),('تَطْبِيقٌ',app),('مُعْجَمٌ رَقْمِيٌّ',dic)],3,130,80,22)
fig('3-01',F,'Six digital learning tools','Six boxes, read from the right, with Arabic words: a computer, a mobile phone, a tablet; below a screen, an app, a digital dictionary.')
# 3-02
def shield(F):F.path('M0 -40 L34 -28 C34 8 18 30 0 42 C-18 30 -34 8 -34 -28 Z',fill='mgreen',w=2.4);F.path('M-14 0 L-3 12 L16 -12',w=5,stroke='white')
def grown(F):kid(F,-18,42,.66,False,'mblue');kid(F,20,42,.9,True,'mred',arms=((-26,-40),(20,-34)))
def lock(F):F.path('M-16 -6 L-16 -18 C-16 -42 16 -42 16 -18 L16 -6',w=5);F.rect(-26,-8,52,42,r=5,fill=Y,sw=2.4);F.circle(0,8,5,fill='ink');F.line(0,8,0,22,w=4)
def bookc(F):pic(F,'books',-6,10,74);V.tick(F,28,-26,14)
def own(F):F.rect(-28,-38,56,76,fill='white',sw=2.4);[F.line(-18,q,18,q,w=2) for q in(-24,-12,0)];F.line(-6,26,20,-2,w=6,stroke='#f2c838');F.line(-10,30,-5,25,w=3)
def clock(F):F.circle(0,0,34,fill='white',w=2.6);F.line(0,0,0,-22,w=3.4);F.line(0,0,15,8,w=3.4);[F.dot(*pol(0,0,28,a),1.8) for a in range(0,360,30)]
F=Figure()
for i,(p,a,b) in enumerate(((grown,'An adult knows','what I do online.'),(lock,'No name, picture or','password for strangers.'),(bookc,'I check what I read','with a book or a teacher.'),(own,'I do my own work','and do not just copy.'),(clock,'I switch off in time:','أُغْلِقُ الْهَاتِفَ.'))):
    y=rows(F,i,5,58);F.mark(24,y+29,i+1);pic(F,p,76,y+29,50);F.text(252,y+(13 if i==4 else 19),a,size=16,bold=True,halo=False);(A(F,252,y+41,b,21) if i==4 else F.text(252,y+40,b,size=15,halo=False))
fig('3-02',F,'Five rules for learning with devices','Five rows with pictures: 1 a child with an adult; 2 a lock, no name, picture or password for strangers; 3 books with a tick, I check what I read; 4 a sheet and a pencil, I do my own work; 5 a clock, I switch off in time.')
# 3-03
def miser(F,x,y,k=.8,**a):man(F,x,y,k,'mred',cap='white',**a)
def gen(F,x,y,k=.8,**a):man(F,x,y,k,'lblue',cap='mgreen',**a)
def poor(F,x,y,k=.74,**a):kid(F,x,y,k,False,'mgrey',**a)
def door(F,x,y,op=False):
    if op:F.rect(x-20,y-82,40,82,fill='#fff3c2',sw=2.2);F.path(f'M{x+20} {y-82} L{x+40} {y-90} L{x+40} {y+6} L{x+20} {y} Z',fill=BR,w=2.2)
    else:F.rect(x-20,y-82,40,82,fill=BR,sw=2.2);F.circle(x+12,y-40,3,fill='ink');F.rect(x-14,y-46,14,12,r=2,fill='mgrey',sw=1.5)
F=Figure();h=138
x,y=panel(F,0,h=h);gl(F,x-88,x+88,y+106);door(F,x-60,y+106);miser(F,x-16,y+106,mouth='sad',arms=((-24,-34),(32,-56)));poor(F,x+48,y+106,mouth='sad',arms=((-26,-44),(20,-34)));A(F,x,y+122,'لَا خُبْزَ عِنْدِي.',22)
x,y=panel(F,1,h=h);gl(F,x-88,x+88,y+106);door(F,x-66,y+106,True);gen(F,x-8,y+106,arms=((-24,-34),(32,-50)));poor(F,x+52,y+106,arms=((-26,-48),(20,-34)));pic(F,'bread',x+24,y+62,26);A(F,x,y+122,'تَفَضَّلْ!',23)
x,y=panel(F,2,h=h);gl(F,x-88,x+88,y+106);F.rect(x-84,y+74,98,14,r=3,fill='lred',sw=2);F.line(x-80,y+88,x-80,y+106,w=3.4);F.line(x+10,y+88,x+10,y+106,w=3.4);F.circle(x-66,y+58,14,fill=BR,w=2);F.path(f'M{x-80} {y+55} C{x-80} {y+38} {x-52} {y+38} {x-52} {y+55} Z',fill='white',w=2);F.dot(x-71,y+59,1.8);F.dot(x-61,y+59,1.8);F.path(f'M{x-70} {y+67} q4 -4 8 0',w=1.6);F.path(f'M{x-52} {y+74} C{x-46} {y+54} {x-20} {y+60} {x+12} {y+66} L{x+12} {y+76} L{x-52} {y+76} Z',fill='mred',w=2);gen(F,x+52,y+106,arms=((-30,-46),(24,-34)));pic(F,meat,x+24,y+58,24);A(F,x,y+122,'زَارَهُ الْكَرِيمُ.',22)
x,y=panel(F,3,h=h);gl(F,x-88,x+88,y+106);door(F,x-66,y+106,True);miser(F,x-8,y+106,arms=((-26,-56),(32,-56)));poor(F,x+50,y+106,arms=((-24,-44),(20,-34)));A(F,x,y+122,'بَابُهُ مَفْتُوحٌ.',22)
fig('3-03',F,'The generous man and the miser','Four pictures, read from right to left. 1 The miser sends a poor young man away from his locked door: I have no bread. 2 The generous man gives him bread: please! 3 The miser lies ill and the generous man visits him with food. 4 The door of the miser is open.')
# 3-04
F=Figure()
for i,(t,e) in enumerate((('كَانَ الرَّجُلُ بَخِيلًا.','The man was a miser.'),('مَرِضَ الْبَخِيلُ.','The miser fell ill.'),('زَارَهُ الْكَرِيمُ.','The generous man visited him.'),('أَكَلَ الْبَخِيلُ وَشَكَرَ الْكَرِيمَ.','He ate and thanked him.'),('وَالْآنَ هُوَ كَرِيمٌ.','And now he is generous.'))):
    y=250-i*60;w=390-i*36;F.rect(4,y,w,56,r=5,fill=('lred','white','lblue','white','lgreen')[i],sw=1.7);F.mark(4+w-17,y+28,i+1);A(F,4+(w-30)/2,y+18,t,23);F.text(4+(w-30)/2,y+43,e,size=13,halo=False)
fig('3-04',F,'The story as a stair','A stair with five steps from below to above, each with a short Arabic sentence and its English meaning: the man was a miser; the miser fell ill; the generous man visited him; he ate and thanked him; and now he is generous.')
# 3-05
F=Figure()
F.rect(206,6,190,150,r=6,fill='white',sw=1.6);F.rect(4,6,190,150,r=6,fill='lgreen',sw=1.6)
with F.at(300,62,.9):F.path('M-44 26 C-20 18 20 18 44 26 L44 42 L-44 42 Z',fill='#a97f5b',w=2);F.line(0,22,0,0,w=3,stroke='green');F.path('M0 4 C-20 -2 -22 -18 -18 -20 C-4 -20 2 -8 0 4 C4 -12 18 -18 22 -14 C22 0 8 6 0 4 Z',fill='mgreen',w=1.8)
F.icon('tree',98,58,100);A(F,301,130,'كَانَتْ صَغِيرَةً.',25);A(F,99,130,'صَارَتْ كَبِيرَةً.',25)
for i,(t,e,f) in enumerate((('كَانَ','he was','white'),('صَارَ','he became','lgreen'),('أَصْبَحَ','he became','lgreen'))):box(F,330-i*130,206,122,72,t,32,fill=f,en=e)
F.text(200,262,'noun -u , khabar -an: the same for all sisters',size=15,bold=True)
fig('3-05',F,'Was and became','At the right a small plant in the earth with the Arabic words: it was small. At the left a big tree: it became big. Below stand three sisters: kana, he was; sara and asbaha, he became. All have the same effect on the endings.')
# 3-06
F=Figure();verb(F,[('لَسْتُ','I am not','the speaker'),('لَسْتَ','you are not','to a boy'),('لَسْتِ','you are not','to a girl'),('لَيْسَ','he is not','a boy, a man'),('لَيْسَتْ','she is not','a girl, a woman'),('لَسْنَا','we are not','the speakers')])
fig('3-06',F,'Laysa: is not','A table of the verb laysa. Arabic form, English meaning and person: I am not, you are not (to a boy), you are not (to a girl), he is not, she is not, we are not.')
# 3-07
F=Figure();sheet(F,0,6,352)
L=((28,262,'كَانُو، ٥ مَايُو',21,'place, date'),(66,205,'السَّيِّدُ مُدِيرُ الْمَدْرَسَةِ الْمُحْتَرَمُ،',19,'to whom'),(104,232,'الْمَوْضُوعُ: طَلَبُ كُتُبٍ',21,'subject'),(142,232,'تَحِيَّةً طَيِّبَةً وَبَعْدُ،',21,'greeting'),(204,200,None,0,'request'),(278,200,'مَعَ فَائِقِ الِاحْتِرَامِ',22,'respect'),(326,138,'الطَّالِبَةُ زَيْنَبُ',21,'name'))
for i,(y,x,t,s,e) in enumerate(L):
    if t:A(F,x,y,t,s)
    else:F.rect(80,164,240,86,r=6,fill='none',sw=1.3,dash=True);A(F,200,186,'نَطْلُبُ مِنْكُمْ',22);A(F,200,220,'عَشَرَةَ كُتُبٍ عَرَبِيَّةٍ.',22)
    F.mark(352,y,i+1);F.text(33,y,e,size=13,halo=False)
fig('3-07',F,'The seven parts of an official letter','A letter in Arabic with seven numbered parts: 1 place and date; 2 to the respected head of the school; 3 subject: request for books; 4 a good greeting, and then; 5 the request: we ask you for ten Arabic books; 6 with the highest respect; 7 the name, the student Zaynab.')
# 3-08
F=Figure();sheet(F,0,6,340)
for i,(y,t,x,e) in enumerate(((30,None,0,'place, date'),(72,'السَّيِّدُ الْمُدِيرُ الْمُحْتَرَمُ،',222,'to whom'),(114,'الْمَوْضُوعُ:',282,'subject'),(156,'تَحِيَّةً طَيِّبَةً وَبَعْدُ،',232,'greeting'),(212,None,0,'request'),(270,'مَعَ فَائِقِ الِاحْتِرَامِ',200,'respect'),(318,None,0,'name'))):
    F.mark(352,y,i+1);F.text(33,y,e,size=13,halo=False)
    if t:A(F,x,y,t,21)
    if i==0:F.line(200,y+8,316,y+8,w=1.6,dash=True)
    if i==2:F.line(84,y+8,232,y+8,w=1.6,dash=True)
    if i==4:[F.line(84,q,316,q,w=1.6,dash=True) for q in(194,216,238)]
    if i==6:F.line(84,y+8,210,y+8,w=1.6,dash=True)
fig('3-08',F,'The form of my official letter','An empty letter with seven numbered parts. The fixed Arabic words stand there: to the respected director, subject, a good greeting and then, with the highest respect. Broken lines show where to write the date, the subject, the request and the name.')
# 3-09
F=Figure()
bridge(F,28,[(334,104,'كَتَبَ','lred'),(208,120,'أَحْمَدُ','lblue'),(74,124,'الرِّسَالَةَ','lgreen')],[(66,110,'Ahmad','lblue'),(186,100,'wrote','lred'),(318,130,'the letter.','lgreen')],[(0,1),(1,0),(2,2)],0)
for x,t in((334,'verb'),(208,'doer'),(74,'thing')):F.text(x,60,t,size=13)
bridge(F,188,[(300,150,'أَذْهَبُ','lred'),(104,180,'إِلَى الْمَدْرَسَةِ','lgreen')],[(44,50,'I','lred'),(112,64,'go','lred'),(264,150,'to school.','lgreen')],[(0,0),(0,1),(1,2)],0)
fig('3-09',F,'The verb goes first','Two Arabic sentences above, read from the right, and the English ones below, read from the left. Lines join the partners. Ahmad wrote the letter: in Arabic the verb wrote stands first. I go to school: one Arabic word has two English partners, I and go.')
# 3-10
F=Figure()
S=[('التَّهْنِئَةُ','joy, sorrow',medal),('كُلْ!','manners',plate),('رِسَالَةٌ','letters',lambda F:(F.rect(-38,-26,76,52,r=2,fill='white',sw=2.4),F.path('M-38 -26 L0 6 L38 -26',w=2.2))),('تَرْجَمَةٌ','translation',lambda F:(F.rect(-44,-28,52,34,r=8,fill='lgreen',sw=2),F.rect(-6,-4,52,34,r=8,fill='lred',sw=2),F.text(-18,-11,'A',size=20,bold=True,halo=False))),('كَانَ','kāna, sisters',lambda F:(F.path('M-40 -18 L6 -18 L6 -30 L18 -30 L18 -18 L34 -18 L42 16 L-40 16 Z',fill=Y,w=2.2),F.circle(-20,24,9,fill='mgrey',w=2),F.circle(20,24,9,fill='mgrey',w=2))),('صَحِيحٌ','repair',lambda F:V.tick(F,0,0,28))]
Q=[(338,60),(200,60),(62,60),(62,204),(200,204),(338,204)]
F.path('M338 60 L62 60 L62 204 L338 204',w=12,stroke='mgrey')
for i,((t,e,p),(x,y)) in enumerate(zip(S,Q)):
    F.rect(x-56,y-56,112,112,r=10,fill='white',sw=2);F.mark(x+42,y-42,i+1);pic(F,p,x-4,y-22,48);A(F,x,y+18,t,23);F.text(x,y+42,e,size=13,halo=False)
fig('3-10',F,'The path with six stations','A path that runs from the upper right to the left and back below, with six stations: 1 joy and sorrow, 2 manners, 3 letters, 4 translation, 5 kana and its sisters, 6 repair.')
ST.save()
