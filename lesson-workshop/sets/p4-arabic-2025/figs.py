"figures of p4-arabic-2025. Small pictures: ../p3-arabic/pics.py, ../p4-arabic/vehicles.py; radio, tv, computer as in ../p4-arabic/make.py"
import sys;sys.path[:0]=['/work/ln/tmp/p3-arabic','/work/ln/tmp/p4-arabic','/work/ln/tmp/p4-arabic-2025']
import absd
from pics import *
import vehicles as V
ST=Set('p4-arabic-2025')
def fig(i,F,t,a,n=1):ST.add('p4-arabic-2025-'+i,n,F,t,a)
def rows(F,i,n,h,y0=4,gap=6):
    y=y0+i*(h+gap);F.rect(4,y,392,h,r=6,fill='none',sw=1.5);return y
def panel(F,i,cols=2,h=124,y0=4,num=True):
    w=392/cols;x=396-(i%cols)*w-w/2;y=y0+i//cols*(h+6);F.rect(x-w/2+2,y,w-4,h,r=6,fill='white',sw=1.6)
    if num:F.mark(x+w/2-15,y+14,i+1)
    return x,y
def gl(F,x0,x1,y):F.line(x0,y,x1,y,w=1.6,stroke='grey')
def crown(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-17 -94 L-20 -116 L-9 -106 L0 -120 L9 -106 L20 -116 L17 -94 Z',fill=Y,w=2)
def man(F,x,y,k=1,col='white',mouth='smile',arms=((-24,-34),(24,-34)),legs=((-9,0),(9,0)),king=False,cap=None,beard=True,long=True):
    kid(F,x,y,k,False,col,mouth,arms,legs)
    with F.at(x,y,k):
        if long:
            F.path('M-13 -62 L13 -62 L21 -10 L-21 -10 Z',fill=col,w=2);F.line(0,-58,0,-36,w=1.4)
        if beard:F.path('M-16 -75 C-15 -58 15 -58 16 -75 C11 -67 7 -66 7 -73 L-7 -73 C-7 -66 -11 -67 -16 -75 Z',fill='grey',w=1)
        if cap:F.path('M-17 -88 C-17 -106 17 -106 17 -88 Z',fill=cap,w=2)
    if king:crown(F,x,y,k)
def donkey(F,x,y,k=1,sad=False):
    "looks to the left, feet at y"
    with F.at(x,y,k):
        for a in(-24,-14,26,35):F.path(f'M{a-4} -30 L{a-3} 0 L{a+3} 0 L{a+4} -30 Z',fill='mgrey',w=1.8)
        F.path('M40 -52 C50 -46 48 -30 46 -22',w=3);F.circle(46,-20,3.5,fill='ink')
        F.path('M-34 -62 C-20 -54 26 -60 40 -54 C48 -44 42 -26 32 -24 L-22 -24 C-34 -26 -36 -44 -34 -62 Z',fill='mgrey',w=2.2)
        F.path('M-20 -56 L-38 -88 L-52 -84 L-70 -66 C-72 -58 -64 -54 -56 -58 L-46 -64 L-34 -38 Z',fill='mgrey',w=2.2)
        F.path('M-42 -86 C-48 -104 -42 -114 -38 -112 C-32 -106 -34 -92 -36 -86 Z',fill='lgrey',w=1.8);F.path('M-36 -86 C-36 -102 -28 -110 -25 -106 C-22 -100 -28 -90 -31 -84 Z',fill='lgrey',w=1.8)
        F.dot(-50,-76,2.4);F.dot(-66,-62,1.6);F.path('M-62 -56 Q-58 -60 -54 -58' if sad else 'M-64 -58 Q-58 -54 -53 -60',w=1.5)
def sack(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-10 -38 C-24 -28 -26 0 -18 0 L18 0 C26 0 24 -28 10 -38 Z',fill=BR,w=2.2);F.path('M-10 -38 L-13 -47 L13 -47 L10 -38 Z',fill=BR,w=2);F.line(-11,-38,11,-38,w=3)
def stones(F,L,y):
    for x,r in L:F.path(f'M{x-r} {y} C{x-r} {y-r*1.3} {x+r*.9} {y-r*1.4} {x+r} {y} Z',fill='mgrey',w=1.8)
def comp(F):F.rect(-32,-34,64,42,r=4,fill='mgrey',sw=2.4);F.rect(-26,-28,52,30,fill='lblue',sw=1.6);[F.line(-18,q,r,q,w=1.8) for q,r in((-20,12),(-12,18),(-4,2))];F.path('M-32 10 L32 10 L44 32 L-44 32 Z',fill='white',w=2.2);[F.line(-28-q*3,16+q*5,28+q*3,16+q*5,w=1.6,dash=True) for q in range(3)]
def radio(F):F.line(26,-18,38,-42,w=2.6);F.rect(-40,-18,80,48,r=6,fill='mred',sw=2.4);F.circle(-18,6,15,fill='white',w=2);[F.circle(-18,6,r,w=1.2) for r in(5,10)];F.rect(6,-9,26,11,fill='white',sw=1.6);F.circle(12,17,4.5,fill='white',w=1.6);F.circle(27,17,4.5,fill='white',w=1.6)
def cow(F,x,y,s=44):F.icon('cow',x,y,s)
# 1-02
F=Figure();F.rect(8,4,384,196,r=6,fill='lblue',sw=2.4);gl(F,20,380,160)
man(F,338,160,1.18,'white',arms=((-24,-40),(24,-34)));kid(F,246,160,1.1,True,'mred');kid(F,154,160,.95,True,'mgreen');kid(F,64,160,.7,False,'mblue')
for x,t,e in((338,'أَبِي','my father'),(246,'أُمِّي','my mother'),(154,'أَنَا','I (Ada)'),(64,'أَخِي','my brother')):ar(F,x,181,t,23);F.text(x,217,e,halo=False)
fig('1-02',F,"Ada's family picture",'A picture with four people from right to left: the father in a long white garment, the mother, Ada and her small brother. Below each stands the Arabic word, and under the frame the English one: my father, my mother, I, my brother.')
# 1-03
F=Figure();F.rect(4,4,392,290,r=6,fill='lgreen',sw=1.6)
F.path('M4 44 C60 26 90 62 150 42 C210 24 260 60 396 36 L396 4 L4 4 Z',fill='mblue',w=2);R=lambda x,y,t,s=24:ar(F,x,y,t,s)
R(200,20,'النَّهْرُ');F.rect(4,246,392,48,fill='mgrey',sw=1.6);F.line(14,286,386,286,w=2,stroke='white',dash=True);R(60,264,'الطَّرِيقُ')
F.icon('house',206,146,92);F.icon('tree',206,222,52)
with F.at(300,112):F.path('M-26 0 L-26 24 C-26 34 26 34 26 24 L26 0 Z',fill='mgrey',w=2);F.ellipse(0,0,26,9,fill='mblue',w=2);F.path('M-26 0 L-26 -34 M26 0 L26 -34 M-34 -32 L0 -50 L34 -32 Z',fill=BR,w=2.4);F.line(0,-30,0,-4,w=1.5)
for a in range(3):
    for b in range(4):F.path(f'M{34+b*24} {128+a*26} q-7 -14 0 -16 q7 2 0 16',fill='mgreen',w=1.4)
F.rect(20,104,102,84,r=4,fill='none',sw=2,dash=True)
R(206,90,'الْبَيْتُ');R(300,163,'الْبِئْرُ');R(71,204,'الْحَدِيقَةُ');R(262,226,'شَجَرَةٌ')
fig('1-03',F,'Around the house','A plan of a house and the land round it with Arabic words. The house is in the middle. In front of it, near the road, is a tree. Behind it is a well. At the left is a garden. The river is far away at the top, the road runs at the bottom.')
# 1-05
F=Figure()
def thob(F):F.path('M-12 -46 L-5 -40 L5 -40 L12 -46 L36 -16 L26 -8 L17 -18 L24 44 L-24 44 L-17 -18 L-26 -8 L-36 -16 Z',fill='white',w=2.4);F.line(0,-38,0,-14,w=1.8);F.line(-9,-18,-9,-8,w=1.2)
def trous(F):F.path('M-24 -40 L24 -40 L30 42 L8 42 L0 -10 L-8 42 L-30 42 Z',fill='mblue',w=2.4);F.line(-24,-31,24,-31,w=2)
def dress(F):F.path('M-14 -42 L-6 -34 L6 -34 L14 -42 L26 -24 L14 -18 L12 -4 L34 42 L-34 42 L-12 -4 L-14 -18 L-26 -24 Z',fill='mred',w=2.4);F.line(-12,-4,12,-4,w=2.4);[F.circle(a,b,3,fill='white',w=1.2) for a,b in((-12,18),(8,14),(0,30),(20,32),(-22,34))]
def cap(F):F.path('M-34 18 C-36 -32 36 -32 34 18 Z',fill='mgreen',w=2.4);F.path('M-38 18 C-20 30 20 30 38 18 C34 8 -34 8 -38 18 Z',fill='lgreen',w=2.2);F.path('M-20 -4 L-10 -14 L0 -4 L10 -14 L20 -4',w=2)
grid(F,[('ثَوْبٌ',thob),('قَمِيصٌ',lambda F:V.shirt(F,0,0,80)),('سِرْوَالٌ',trous),('فُسْتَانٌ',dress),('قُبَّعَةٌ',cap),('حِذَاءٌ',lambda F:F.icon('shoe',0,0,92))],3,126,74,25)
fig('1-05',F,'Six pieces of clothing','Six boxes, read from the right, with Arabic words: a long garment, a shirt, trousers; below a dress, a cap and a shoe.')
# 1-06
F=Figure()
def meat(F):F.path('M-36 4 C-40 -26 6 -36 26 -16 C44 4 26 32 -4 30 C-22 30 -34 20 -36 4 Z',fill='mred',w=2.4);F.ellipse(4,0,13,11,fill='lred',w=1.8);F.path('M22 -18 L38 -34',w=7,stroke='grey');F.circle(38,-37,5,fill='white',w=2);F.circle(42,-31,5,fill='white',w=2)
def fish(F):F.path('M-42 0 C-24 -28 14 -26 28 0 C14 26 -24 28 -42 0 Z',fill='mblue',w=2.4);F.path('M26 0 L46 -18 L42 0 L46 18 Z',fill='mblue',w=2.2);F.dot(-26,-5,3);F.path('M-14 -14 Q-6 0 -14 14',w=2);[F.path(f'M{a} -8 q6 8 0 16',w=1.5) for a in(0,10)]
def eggs(F):
    for x,y in((-18,8),(20,8),(1,-10)):F.ellipse(x,y,16,21,fill='white',w=2.3)
def maize(F):F.ellipse(0,-6,14,36,fill=Y,w=2.2);[F.line(-13,q,13,q,w=1) for q in range(-34,24,8)];[F.line(a,-38,a,24,w=1) for a in(-5,5)];F.path('M-2 42 C-34 34 -30 -4 -20 -16 C-20 12 -10 30 0 42 C10 30 20 12 20 -16 C30 -4 34 34 2 42 Z',fill='mgreen',w=2)
def soup(F):F.path('M-40 2 L40 2 C36 42 -36 42 -40 2 Z',fill='lblue',w=2.4);F.ellipse(0,2,40,10,fill='mred',w=2.2);[F.path(f'M{a} -10 q-6 -10 0 -18 q6 -8 0 -16',w=2,stroke='grey') for a in(-14,4,22)]
def rice(F):
    F.path('M-32 0 C-26 -34 26 -34 32 0 Z',fill='white',w=2);[F.line(a,b,a+5,b-3,w=1.6) for a,b in((-18,-8),(-8,-18),(2,-10),(10,-20),(16,-7),(-4,-4))];F.path('M-42 0 L42 0 C36 36 -36 36 -42 0 Z',fill='lred',w=2.4)
grid(F,[('أَرُزٌّ',rice),('لَحْمٌ',meat),('سَمَكٌ',fish),('بَيْضٌ',eggs),('ذُرَةٌ',maize),('حَسَاءٌ',soup)],3,126,76,25)
fig('1-06',F,'Six foods','Six boxes, read from the right, with Arabic words: a bowl of rice, a piece of meat, a fish; below eggs, a maize cob and a bowl of hot soup.')
# 1-08
F=Figure();W=('وَزِيرٌ','مَلِكٌ')
x,y=panel(F,0,h=138);gl(F,x-88,x+88,y+112);stones(F,[(x-70,9),(x-48,6),(x+46,8),(x+72,6)],y+112);man(F,x,y+112,.8,'lblue','sad',king=True,arms=((-26,-44),(24,-34)));F.path(f'M{x-16} {y+100} l-9 -7 m8 1 l-5 -9',w=2,stroke='red');ar(F,x,y+126,'حَجَرٌ',20)
x,y=panel(F,1,h=138);gl(F,x-88,x+88,y+112);man(F,x+34,y+112,.78,'lblue','o',king=True,arms=((-34,-60),(24,-34)))
F.path(f'M{x-78} {y+108} L{x-66} {y+54} L{x-38} {y+54} L{x-8} {y+108} Z',fill=BR,w=2);F.text(x-44,y+84,'?',size=30,bold=True,halo=False);ar(F,x,y+126,'جِلْدٌ',20)
x,y=panel(F,2,h=138);gl(F,x-88,x+88,y+112);man(F,x+34,y+112,.78,'lblue','o',king=True);man(F,x-42,y+112,.76,'mgreen',cap='white',arms=((-24,-34),(34,-50)));F.ellipse(x-10,y+68,10,5,fill=BR,w=1.8);F.ellipse(x-10,y+80,10,5,fill=BR,w=1.8);ar(F,x-4,y+126,'وَزِيرٌ',20)
x,y=panel(F,3,h=138);gl(F,x-88,x+88,y+112);stones(F,[(x-70,8),(x+62,7)],y+112);man(F,x,y+106,.8,'lblue',king=True,arms=((-28,-74),(28,-74)))
for s in(-1,1):F.path(f'M{x+s*3} {y+111} L{x+s*3} {y+103} L{x+s*10} {y+103} L{x+s*19} {y+111} Z',fill=BR,w=2)
ar(F,x,y+126,'حِذَاءٌ',20)
fig('1-08',F,"The king's shoe in four pictures",'Four pictures, read from right to left. 1 A king walks on stones and his foot hurts. 2 He points at the road and wants to cover it with leather. 3 The minister shows two small pieces of leather. 4 The king lifts his arms with joy; he wears shoes.')
# 1-09
F=Figure()
for i,(t,e) in enumerate((('الْجِلْدُ عَلَى الطَّرِيقِ','the plan of the king'),('الْجِلْدُ تَحْتَ الْقَدَمِ','the plan of the minister'))):
    y=rows(F,i,2,128);ar(F,108,y+40,t,25);F.text(110,y+78,e,halo=False);gl(F,212,384,y+112);stones(F,[(226,8),(256,6),(340,8),(372,6)],y+112)
    if i==0:F.path(f'M212 {y+108} C226 {y+92} 240 {y+98} 258 {y+100} C290 {y+106} 320 {y+98} 340 {y+96} C356 {y+96} 376 {y+98} 384 {y+106} L384 {y+114} L212 {y+114} Z',fill=BR,w=2);man(F,298,y+104,.82,'lblue',king=True)
    else:
        man(F,298,y+106,.82,'lblue',king=True)
        for s in(-1,1):F.path(f'M{298+s*2} {y+111} L{298+s*2} {y+103} L{298+s*10} {y+103} L{298+s*19} {y+111} Z',fill=BR,w=2)
fig('1-09',F,'Two plans','Above, the plan of the king: a thick layer of leather covers the whole road with its stones; in Arabic, the leather on the road. Below, the plan of the minister: only two small pieces of leather under the feet; in Arabic, the leather under the foot.')
# 1-10
F=Figure();gl(F,8,392,250);man(F,322,250,1.1,'lblue',king=True,arms=((-28,-50),(24,-34)));man(F,204,250,1.05,'mgreen',cap='white',arms=((-24,-34),(34,-52)));F.path('M232 192 l16 0 l14 8 l-30 0 Z',fill=BR,w=2)
kid(F,100,250,.95,True,'mred');kid(F,58,250,.9,False,'mblue');kid(F,24,250,.72,True,'white')
for x,t in((322,'الْمَلِكُ'),(204,'الْوَزِيرُ'),(64,'النَّاسُ')):ar(F,x,268,t,25)
bub(F,311,30,160,46,'قَدَمِي تُؤْلِمُنِي!',322,106,24);bub(F,202,88,126,44,'عِنْدِي فِكْرَةٌ.',203,130,23);bub(F,70,60,126,44,'هٰذَا كَثِيرٌ!',80,144,24)
fig('1-10',F,'Three roles','The king at the right says in Arabic that his foot hurts. The minister in the middle holds a shoe and says: I have an idea. Three people at the left say: this is a lot!')
# 2-02
F=Figure()
def mob(F):F.rect(-22,-42,44,84,r=7,fill='grey',sw=2.4);F.rect(-17,-33,34,60,r=2,fill='lblue',sw=1.6);F.circle(0,35,4,fill='white',w=1.4);[F.rect(-13+q%3*10,-27+q//3*12,7,7,r=2,fill=('mred',Y,'mgreen')[q%3],sw=1) for q in range(9)]
def net(F):
    F.circle(0,0,34,fill='lblue',w=2.4);F.ellipse(0,0,14,34,w=1.6);F.line(-34,0,34,0,w=1.6);F.path('M-29 -17 Q0 -6 29 -17 M-29 17 Q0 6 29 17',w=1.6);[F.circle(*pol(0,0,34,a),5,fill='mred',w=1.6) for a in(20,95,170,245,320)]
def card(F):
    with F.at(0,0,1,-8):F.rect(-42,-26,84,52,r=5,fill='lgreen',sw=2.4);F.rect(-34,6,60,12,fill='mgrey',sw=1.6);F.rect(-33,-19,12,19,r=3,fill='white',sw=1.6);F.text(8,-10,'100',size=20,bold=True,halo=False)
def cred(F):mob(F);F.rect(-34,-16,68,26,r=5,fill='white',sw=2);F.text(0,-3,'100',size=17,bold=True,halo=False)
grid(F,[('هَاتِفٌ مَحْمُولٌ',mob),('الْإِنْتَرْنِتُ',net),('بِطَاقَةُ شَحْنٍ',card),('رَصِيدٌ',cred)],2,128,82,25)
fig('2-02',F,'What the phone needs','Four boxes, read from the right, with Arabic words: a mobile phone; the internet as a globe with a net of points; below a recharge card with the number 100; phone credit, a phone that shows the amount 100.')
# 2-04
F=Figure()
F.rect(120,22,136,92,r=6,fill='mgrey',sw=2.6);F.rect(129,31,118,72,fill='lblue',sw=1.8);F.icon('house',188,68,54);F.path('M176 114 L200 114 L208 130 L168 130 Z',fill='mgrey',w=2)
F.path('M118 148 L258 148 L272 190 L104 190 Z',fill='white',w=2.4)
for r in range(3):
    for c in range(9):F.rect(122-r*3+c*(14.6+r*.6),153+r*12,11,8,r=1.5,fill='lgrey',sw=1.1)
F.ellipse(312,172,14,20,fill='white',w=2.4);F.line(312,152,312,166,w=1.6);F.path('M312 152 C312 120 280 126 257 110',w=2)
F.rect(20,64,80,48,r=5,fill='mgrey',sw=2.4);F.rect(32,38,56,28,fill='white',sw=2);F.path('M30 100 L90 100 L96 124 L24 124 Z',fill='white',w=2);[F.line(38,q,82,q,w=1.5) for q in(110,117)]
F.rect(290,34,38,64,r=5,fill='mred',sw=2.4);F.circle(309,76,13,fill='white',w=2);F.circle(309,50,6,fill='white',w=2);F.path('M336 54 q10 12 0 26 M346 46 q16 20 0 42',w=2)
L=[(188,8,'الشَّاشَةُ'),(188,211,'لَوْحَةُ الْمَفَاتِيحِ'),(344,206,'الْفَأْرَةُ'),(60,144,'الطَّابِعَةُ'),(330,112,'السَّمَّاعَةُ')]
for x,y,t in L:ar(F,x,y,t,25)
for x,y,t in((188,234,'the keyboard'),(344,230,'the mouse'),(60,167,'the printer')):F.text(x,y,t,halo=False)
fig('2-04',F,'The computer and its helpers','A computer with a screen, a keyboard below it, a mouse at the right, a loudspeaker at the upper right and a printer at the left. Every part has its Arabic name.')
# 2-05
F=Figure()
def pw(F):F.circle(0,0,32,fill='mgreen',w=2.4);F.polyline([pol(0,2,18,130+q*14) for q in range(21)],w=4.5,stroke='white');F.line(0,-20,0,2,w=4.5,stroke='white')
def pw2(F):F.circle(0,0,32,fill='mred',w=2.4);F.polyline([pol(0,2,18,130+q*14) for q in range(21)],w=4.5,stroke='white');F.line(0,-20,0,2,w=4.5,stroke='white')
def press(F):F.rect(-36,10,72,26,r=5,fill='lgrey',sw=2.4);F.rect(-22,-2,44,22,r=4,fill='white',sw=2.2);F.path('M-6 -4 L-6 -34 C-6 -42 6 -42 6 -34 L6 -4 C4 2 -4 2 -6 -4 Z',fill=BR,w=2.2)
def wr(F):F.rect(-40,-30,80,56,r=5,fill='mgrey',sw=2.4);F.rect(-34,-24,68,44,fill='white',sw=1.6);[F.line(a,b,24,b,w=3) for a,b in((-22,-14),(-10,-3),(4,8))];F.line(-4,2,-4,14,w=2.4)
def sv(F):F.path('M-34 -34 L24 -34 L34 -24 L34 34 L-34 34 Z',fill='mblue',w=2.4);F.rect(-20,-34,36,22,fill='white',sw=1.8);F.rect(4,-31,7,15,fill='grey',sw=1);F.rect(-24,0,48,34,fill='white',sw=1.8);[F.line(-17,q,17,q,w=1.6) for q in(9,17,25)]
for i,(t,p,e) in enumerate((('شَغِّلْ!',pw,'switch on'),('اِضْغَطْ!',press,'press'),('اُكْتُبْ!',wr,'write'),('اِحْفَظْ!',sv,'save'),('أَغْلِقْ!',pw2,'switch off'))):
    y=rows(F,i,5,56);F.mark(376,y+28,i+1);pic(F,p,320,y+28,50);ar(F,202,y+27,t,28);F.text(64,y+28,e,halo=False,bold=True)
fig('2-05',F,'Five commands in the right order','Five rows numbered 1 to 5, each with a sign, an Arabic command and the English word: switch on, press, write, save, switch off.')
# 2-06
F=Figure()
def desk(F,x,y,draw):
    F.rect(x-32,y+20,80,54,r=5,fill='mgrey',sw=2.2);F.rect(x-26,y+26,68,42,fill='white',sw=1.6);draw(x+8,y+47);F.path(f'M{x-2} {y+74} L{x+18} {y+74} L{x+22} {y+82} L{x-6} {y+82} Z',fill='mgrey',w=1.8)
L=[('أَكْتُبُ اسْمِي.',lambda x,y:ar(F,x,y,'أَمِينَةُ',22)),('أَرْسُمُ بَيْتًا.',lambda x,y:F.icon('house',x,y,36)),('تَرْسُمُ شَجَرَةً.',lambda x,y:F.icon('tree',x,y,38)),('أَحْفَظُ الْعَمَلَ.',lambda x,y:pic(F,sv,x,y,34))]
for i,(t,d) in enumerate(L):
    x,y=panel(F,i,h=124);desk(F,x-36,y-8,d);kid(F,x+56,y+92,.66,True,'mred' if i!=2 else 'mgreen',arms=((-30,-44),(20,-34)));ar(F,x,y+107,t,24)
fig('2-06',F,'In the computer room','Four pictures, read from right to left, each with a girl at a screen and an Arabic sentence. 1 Amina writes her name. 2 She draws a house. 3 Her friend draws a tree. 4 Amina saves the work.')
# 2-07
F=Figure()
def hasud(F,x,y,k=.72,**a):man(F,x,y,k,'mgreen',cap='grey',**a)
def bakhil(F,x,y,k=.72,**a):man(F,x,y,k,'mred',cap='white',**a)
def kingp(F,x,y,k=.74,**a):man(F,x,y,k,'lblue',king=True,**a)
x,y=panel(F,0,h=128);gl(F,x-88,x+88,y+112);kingp(F,x+50,y+112,arms=((-32,-54),(24,-34)));hasud(F,x-20,y+112,arms=((-24,-34),(26,-54)));bakhil(F,x-64,y+112,arms=((-24,-34),(22,-44)))
x,y=panel(F,1,h=128);gl(F,x-88,x+88,y+112);hasud(F,x+40,y+112,mouth='sad');bakhil(F,x-40,y+112,mouth='sad');F.text(x+1,y+22,'1 ? 2 ?',size=17,bold=True)
x,y=panel(F,2,h=128);gl(F,x-88,x+88,y+112);kingp(F,x+50,y+112);hasud(F,x-26,y+112,mouth='o',arms=((-24,-34),(30,-62)));cow(F,x-66,y+92,44);F.path(f'M{x-82} {y+72} L{x-50} {y+110} M{x-50} {y+72} L{x-82} {y+110}',w=3,stroke='red')
x,y=panel(F,3,h=128);gl(F,x-88,x+88,y+112);hasud(F,x+62,y+112,.62,mouth='sad');bakhil(F,x-30,y+112,.62,mouth='sad')
for a in(28,-60,-78):
    b=y+96 if a!=-78 else y+58
    a=-66 if a==-78 else a if a==28 else -66
    cow(F,x+a,b,34);F.path(f'M{x+a-12} {b-13} L{x+a+12} {b+13} M{x+a+12} {b-13} L{x+a-12} {b+13}',w=2.6,stroke='red')
fig('2-07',F,'The story in four pictures','Four pictures, read from right to left. 1 Two men come to a king. 2 They stand silent; nobody wants to be first. 3 The envious man asks the king to take a cow away; the cow is crossed out. 4 Both are sad: one has lost one cow, the other has lost two.')
# 2-08
F=Figure()
for i,(t,nm,d,l,m) in enumerate((('الْحَسُودُ','the envious man',hasud,1,5),('الْبَخِيلُ','the miser',bakhil,2,5))):
    y=rows(F,i,2,138);d(F,336,y+86,.72,mouth='sad');ar(F,336,y+104,t,23);F.text(336,y+127,nm,size=13,halo=False)
    for j in range(5):
        a=270-j*44;cow(F,a,y+40,40)
        if j>=5-l:F.path(f'M{a-15} {y+24} L{a+15} {y+56} M{a+15} {y+24} L{a-15} {y+56}',w=3,stroke='red')
    F.text(182,y+92,f'5 − {l} = {5-l}',size=22,bold=True,halo=False)
fig('2-08',F,'Who lost how many?','Two rows. The envious man had five cows; one is crossed out: 5 − 1 = 4. The miser had five cows; two are crossed out: 5 − 2 = 3. Both men look sad.')
# 2-09
F=Figure()
for i,(e,c,mo) in enumerate((('the old end',(-1,-2),'sad'),('the new end',(2,2),'smile'))):
    y=rows(F,i,2,130);F.rect(4,y,82,130,r=6,fill='lred' if i==0 else 'lgreen',sw=1.5);F.text(45,y+50,'door',halo=False);F.text(45,y+80,str(i+1),size=30,bold=True,halo=False);F.text(45,y+112,e,size=13,halo=False)
    for q,(d,t) in enumerate(((hasud,'الْأَوَّلُ'),(bakhil,'الثَّانِي'))):
        x=356-q*152;d(F,x,y+100,.74,mouth=mo,arms=((-24,-34),(24,-34)) if i==0 else ((-24,-34),(26,-62)));ar(F,x,y+116,t,22)
        for j in range(abs(c[q])):
            a=x-48-j*36 if abs(c[q])==2 else x-60;b=y+70;cow(F,a,b,34)
            if c[q]<0:F.path(f'M{a-13} {b-14} L{a+13} {b+14} M{a+13} {b-14} L{a-13} {b+14}',w=2.8,stroke='red')
fig('2-09',F,'Two doors, two ends','Door 1, the old end: the first man loses one cow, the second loses two, and both are sad. Door 2, the new end: both men are glad, and each has two new cows.')
# 2-10
F=Figure()
def ribbon(x,y):F.line(x-40,y-76,x-40,y,w=3);F.line(x+10,y-76,x+10,y,w=3)
x,y=panel(F,0,3,190);gl(F,x-60,x+60,y+140);F.line(x-46,y+62,x-46,y+140,w=3);F.path(f'M{x-46} {y+92} q10 6 18 0',w=3,stroke='red');kid(F,x-10,y+140,.72,True,'mred',arms=((-24,-76),(24,-76)),legs=((-20,-4),(16,0)));kid(F,x+40,y+140,.6,True,'mblue',legs=((-18,-4),(14,0)),arms=((-22,-50),(20,-36)));ar(F,x,y+166,'سِبَاقٌ',26)
x,y=panel(F,1,3,190);gl(F,x-60,x+60,y+140);kid(F,x+30,y+140,.72,False,'mgreen',legs=((-26,-10),(9,0)),arms=((-22,-50),(24,-50)));kid(F,x-40,y+140,.66,False,'mred');F.circle(x-6,y+128,9,fill='white',w=2);F.polygon([pol(x-6,y+128,4.5,90+q*72) for q in range(5)],fill='ink',w=1);ar(F,x,y+166,'كُرَةُ الْقَدَمِ',25)
x,y=panel(F,2,3,190);gl(F,x-60,x+60,y+140);F.rect(x-40,y+116,80,24,fill='mgrey',sw=2);F.text(x,y+129,'1',size=17,bold=True,halo=False);kid(F,x,y+116,.68,True,'mred',arms=((-22,-34),(24,-80)))
F.path(f'M{x+8} {y+46} L{x+30} {y+46} C{x+30} {y+64} {x+8} {y+64} {x+8} {y+46} Z',fill=Y,w=2);F.line(x+19,y+59,x+17,y+64,w=3);ar(F,x,y+166,'جَائِزَةٌ',26)
fig('2-10',F,'The sports day','Three pictures, read from right to left, with Arabic words. 1 A race: a girl crosses the finishing line. 2 Football: two boys play. 3 A prize: the winner stands on a block and lifts a cup.')
# 3-02
F=Figure()
def p(i,t):
    x,y=panel(F,i,h=132);gl(F,x-86,x+86,y+100);ar(F,x,y+115,t,22);return x,y+100
x,y=p(0,'أَلْبَسُ ثَوْبًا جَدِيدًا.');man(F,x,y,.8,'mblue',beard=False,cap='mblue',arms=((-34,-52),(34,-52)))
x,y=p(1,'أُمِّي تَطْبُخُ.');kid(F,x+34,y,.84,True,'mred',arms=((-30,-50),(20,-34)));F.path(f'M{x-50} {y-34} L{x-6} {y-34} C{x-8} {y-6} {x-48} {y-6} {x-50} {y-34} Z',fill='mgrey',w=2.2);[F.path(f'M{x-38+q*12} {y-42} q-5 -8 0 -14 q5 -6 0 -12',w=1.8,stroke='grey') for q in range(3)];F.path(f'M{x-44} {y-2} l8 -8 l8 8 l8 -8 l8 8',w=2.4,stroke='red')
x,y=p(2,'الْجِيرَانُ يَزُورُونَنَا.');F.icon('door',x-62,y-38,74);kid(F,x-8,y,.72,True,'mgreen');man(F,x+34,y,.8,'white',arms=((-30,-66),(24,-34)));kid(F,x+70,y,.55,False,Y)
x,y=p(3,'نَأْكُلُ مَعًا.');kid(F,x+58,y,.76,False,'mblue',arms=((-28,-44),(20,-34)));kid(F,x-58,y,.76,True,'mred',arms=((-20,-34),(28,-44)));F.rect(x-38,y-30,76,7,fill=BR,sw=2);F.line(x-28,y-23,x-28,y,w=3);F.line(x+28,y-23,x+28,y,w=3);pic(F,rice,x-16,y-42,30);pic(F,meat,x+18,y-42,28)
fig('3-02',F,'A feast day','Four pictures, read from right to left, each with a sentence of the text in Arabic. 1 I wear a new garment. 2 My mother cooks. 3 The neighbours visit us. 4 We eat together.')
# 3-03
F=Figure();gl(F,8,392,250);F.icon('door',358,186,136);man(F,272,250,1.14,'white',cap='mgreen',arms=((-30,-46),(24,-34)));kid(F,164,250,1,False,'mblue',arms=((-34,-40),(32,-50)))
F.rect(24,190,92,8,fill=BR,sw=2.2);F.line(34,198,34,250,w=3.4);F.line(106,198,106,250,w=3.4);pic(F,rice,50,174,40);pic(F,'water',92,174,34)
bub(F,120,40,218,52,'أَهْلًا وَسَهْلًا، تَفَضَّلْ!',160,146,27);bub(F,296,92,130,46,'كَيْفَ حَالُكَ؟',276,130,25)
F.text(272,266,'Uncle Sani',bold=True);F.text(164,266,'Yusuf',bold=True)
fig('3-03',F,'Uncle Sani visits','Uncle Sani comes in by the door at the right and asks in Arabic: how are you? Yusuf opens his arms and says: welcome, please come in! Behind Yusuf a table with a bowl of rice and a glass of water is ready.')
# 3-05
F=Figure()
for i,(t,a,b) in enumerate((('الْقَرْيَةُ','الْهَوَاءُ نَظِيفٌ','الْحَيَاةُ هَادِئَةٌ'),('الْمَدِينَةُ','الْمُسْتَشْفَى قَرِيبٌ','السُّوقُ كَبِيرَةٌ'))):
    x,y=panel(F,i,2,256,num=False);F.rect(x-94,y,188,38,r=6,fill='lgreen' if i==0 else 'lblue',sw=1.6);ar(F,x,y+19,t,28);gl(F,x-88,x+88,y+162)
    if i==0:F.icon('tree',x+58,y+118,84);F.icon('tree',x-66,y+130,60);F.icon('house',x-10,y+132,60);F.icon('sun',x-14,y+62,34)
    else:
        for a1,w,h,c in((62,40,104,'mgrey'),(18,38,76,'lred'),(-66,38,90,'mblue')):F.rect(x+a1-w/2,y+162-h,w,h,fill=c,sw=2);[F.rect(x+a1-13+q%2*16,y+172-h+q//2*18,9,10,fill='white',sw=1.1) for q in range(2*int((h-16)//18))]
        F.rect(x-42,y+118,40,44,fill='white',sw=2);F.text(x-22,y+134,'H',size=22,bold=True,halo=False);F.rect(x-28,y+148,12,14,fill='mgrey',sw=1.4)
    for q,s in enumerate((a,b)):F.rect(x-88,y+170+q*42,176,37,r=6,fill='white',sw=1.3);ar(F,x,y+188+q*42,s,23)
fig('3-05',F,'Village and town','Two boxes. At the right the village with trees and a house and two reasons in Arabic: the air is clean, life is quiet. At the left the town with high houses and a hospital, marked H, and two reasons: the hospital is near, the market is big.')
# 3-06
F=Figure()
def rider(F,x,y,k,sk,mouth='smile'):
    "sk 'b' sack on the donkey, 's' sack on the shoulder"
    donkey(F,x,y,k,sk=='s')
    if sk=='b':sack(F,x+26*k,y-54*k,.85*k)
    man(F,x-2*k,y-22*k,.92*k,'mgreen',mouth,cap='white',long=False,arms=((-26,-44),(24,-44) if sk=='b' else ((28,-62),(26,-74))),legs=((-9,-6),(9,-6)))
    if sk=='s':sack(F,x+30*k,y-92*k,.85*k)
H=152
x,y=panel(F,0,h=H);gl(F,x-88,x+88,y+126);rider(F,x+6,y+126,.84,'b');ar(F,x,y+137,'حِمَارٌ',21)
x,y=panel(F,1,h=H);gl(F,x-88,x+88,y+126);rider(F,x+6,y+126,.84,'s');ar(F,x,y+137,'كِيسٌ',21)
x,y=panel(F,2,h=H);gl(F,x-88,x+88,y+126);rider(F,x+28,y+126,.72,'s','o');kid(F,x-60,y+126,.7,False,'mblue',arms=((-20,-34),(26,-54)));F.text(x-56,y+40,'?',size=30,bold=True);ar(F,x,y+137,'صَبِيٌّ',21)
x,y=panel(F,3,h=H);gl(F,x-88,x+88,y+126);donkey(F,x+34,y+126,.66);sack(F,x+40,y+92,.6);man(F,x-36,y+126,.78,'mgreen',cap='white',long=False,arms=((-22,-34),(24,-54)),legs=((-14,0),(12,0)));kid(F,x-76,y+126,.6,False,'mblue');ar(F,x,y+137,'ذَكِيٌّ',21)
fig('3-06',F,'The fool and the boy in four pictures','Four pictures, read from right to left. 1 A man rides a donkey with a sack behind him. 2 He still rides, but holds the sack on his own shoulder; the donkey looks tired. 3 A boy stands before him and asks. 4 The man walks beside the boy, and the donkey carries only the sack.')
# 3-07
F=Figure()
for i,(t1,t2) in enumerate((('الرَّجُلُ يَحْمِلُ الْكِيسَ.','الْحِمَارُ مُتْعَبٌ.'),('نَزَلَ الرَّجُلُ','وَضَحِكَ.'))):
    x,y=panel(F,i,2,228);gl(F,x-88,x+88,y+156)
    if i==0:rider(F,x+6,y+156,1,'s')
    else:donkey(F,x+34,y+156,.8);sack(F,x+42,y+114,.74);man(F,x-52,y+156,.95,'mgreen',cap='white',long=False,arms=((-24,-34),(26,-54)),legs=((-12,0),(10,0)))
    ar(F,x,y+178,t1,21);ar(F,x,y+206,t2,21)
fig('3-07',F,'Before and after','Two pictures, read from right to left, with Arabic sentences. 1 The man sits on the donkey and carries the sack on his shoulder; the donkey is tired. 2 The man got down and laughed; the donkey carries only the sack.')
# 3-08
F=Figure()
x,y=panel(F,0,2,190);F.rect(x-94,y+2,90,186,fill='mgrey',sw=0.1,stroke='none');gl(F,x-90,x+90,y+160);F.line(x+66,y+48,x+66,y+160,w=4);F.path(f'M{x+52} {y+50} L{x+80} {y+50} L{x+72} {y+34} L{x+60} {y+34} Z',fill=Y,w=2)
kid(F,x+28,y+160,.84,True,'mred','sad',arms=((-22,-30),(22,-30)));F.circle(x-58,y+154,7,fill=Y,w=2);F.text(x-50,y+124,'coin',bold=True);ar(F,x+38,y+176,'لِمَاذَا؟',22)
x,y=panel(F,1,2,190);gl(F,x-90,x+90,y+160);[F.line(a,b,a-5,b+13,w=2,stroke='blue') for a,b in((x-70,y+24),(x-30,y+16),(x+10,y+22),(x+44,y+18),(x-80,y+66),(x-48,y+54),(x+58,y+58),(x+76,y+96),(x-76,y+108),(x+54,y+118))]
kid(F,x,y+160,.9,False,'mblue','sad',arms=((-22,-34),(30,-50)));F.path(f'M{x+27} {y+62} L{x+36} {y+62} L{x+33} {y+134} L{x+30} {y+134} Z',fill='mred',w=2);F.path(f'M{x+31} {y+62} L{x+31} {y+48} C{x+31} {y+40} {x+42} {y+40} {x+42} {y+48}',w=2.6);ar(F,x,y+176,'لِمَاذَا؟',23)
fig('3-08',F,'Foolish or clever?','Two pictures with the Arabic word for why. 1 A girl looks for a coin under a lamp, but the coin lies in the dark at the left. 2 A boy stands in the rain and holds his umbrella closed.')
# 3-09
F=Figure();cw=78.4
H=[('1','words'),('2','stories'),('3','our own')]
def date_(F):[F.ellipse(a,b,10,17,rot=r,fill='#a9744f',w=2.2) for a,b,r in((-16,6,-14),(16,6,14),(0,-4,0))];F.path('M-12 -12 Q0 -36 0 -42 Q4 -30 14 -12',w=2.4)
def lemon(F):F.path('M-38 0 C-30 -8 -24 -24 0 -24 C24 -24 30 -8 38 0 C30 8 24 24 0 24 C-24 24 -30 8 -38 0 Z',fill=Y,w=2.4);F.path('M0 -24 C8 -40 24 -38 30 -34 C22 -24 10 -22 0 -24 Z',fill='mgreen',w=1.8)
P4=[('مَوْزٌ','banana'),('بُرْتُقَالٌ','orange'),('تَمْرٌ',date_),('لَيْمُونٌ',lemon)]
for j,(t,pp) in enumerate(P4):
    x=396-j*cw-cw/2;F.rect(x-cw/2,4,cw,84,fill='lblue',sw=1.5);pic(F,pp,x,34,46);ar(F,x,72,t,23)
F.rect(4,4,cw,84,fill='lblue',sw=1.5);F.text(4+cw/2,46,'team',bold=True,halo=False)
for i,(a,b) in enumerate(H+[('','points')]):
    y=88+i*44
    for j in range(5):F.rect(396-(j+1)*cw,y,cw,44,fill=Y if i==3 else 'white',sw=1.5)
    if a:F.text(4+cw/2,y+14,'round '+a,size=14,halo=False);F.text(4+cw/2,y+31,b,size=13,halo=False)
    else:F.text(4+cw/2,y+14,'points',size=14,bold=True,halo=False);ar(F,4+cw/2,y+31,'نُقْطَةٌ',18)
fig('3-09',F,'The score table','A table, read from right to left. Four teams have the names of fruits in Arabic: banana, orange, date, lemon. Below are empty boxes for round 1 words, round 2 stories, round 3 our own questions, and the points.')
# 3-10
F=Figure();F.rect(20,4,360,290,r=8,fill='white',sw=2.4);F.rect(20,4,360,46,r=8,fill=Y,sw=2);ar(F,200,26,'حَفْلُ فَصْلِنَا',30)
def fam(F):kid(F,-20,44,.8);kid(F,18,44,.66,True,'mred')
def guest(F):F.icon('door',0,0,92)
def crn(F):F.path('M-36 24 L-42 -22 L-20 0 L0 -32 L20 0 L42 -22 L36 24 Z',fill=Y,w=2.6)
def deb(F):F.rect(-44,-26,50,34,r=8,fill='lgreen',sw=2);F.path('M-30 8 L-34 22 L-18 8',fill='lgreen',w=2);F.rect(-4,-8,48,32,r=8,fill='lred',sw=2);F.path('M30 24 L34 38 L18 24',fill='lred',w=2)
def qu(F):F.circle(0,0,34,fill='lblue',w=2.4);F.text(0,0,'?',size=27,bold=True,halo=False)
for i,(t,e,pp) in enumerate((('أُسْرَتِي','my family',fam),('قِصَّةُ الْمَلِكِ',"the king's story",crn),('ضَيْفٌ فِي بَيْتِنَا','a guest in our house',guest),('الْمَدِينَةُ أَمِ الْقَرْيَةُ؟','town or village?',deb),('سُؤَالٌ وَجَوَابٌ','question and answer',qu))):
    y=75+i*47;F.mark(360,y,i+1);pic(F,pp,322,y,38);ar(F,224,y-2,t,20);F.text(86,y,e,size=13,halo=False)
    if i:F.line(30,y-24,370,y-24,w=1.2,stroke='grey')
fig('3-10',F,'The programme of the class show','A programme with the Arabic title our class show and five parts, each with a small picture: 1 my family, 2 the story of the king, 3 a guest in our house, 4 town or village, 5 question and answer.')
ST.save()
