"figures of p1-arabic-2025 (helpers: ../p1-arabic/adraw.py)"
from adraw import *
ST=Set('p1-arabic-2025')
def fig(i,F,t,a,n=1):ST.add('p1-arabic-2025-'+i,n,F,t,a)
DG='٠١٢٣٤٥٦٧٨٩';ad=lambda n:''.join(DG[int(c)] for c in str(n))
def R(F,x,y,t,s=24,**k):ar(F,x,y,t,s,**k)
def strip(F,x1,y,n,c=22,f='mblue'):
    "ten boxes in two rows of five, from right to left; n stones"
    for j in range(10):
        x=x1-(j%5+1)*c;yy=y+(j//5)*c;F.rect(x,yy,c,c,fill='white',sw=1.4)
        if j<n:F.circle(x+c/2,yy+c/2,c*.34,fill=f if j<5 else 'mred',w=1.5)
# 2-03
F=Figure()
for i,(n,t) in enumerate(((6,'سِتَّةٌ'),(7,'سَبْعَةٌ'),(8,'ثَمَانِيَةٌ'),(9,'تِسْعَةٌ'),(10,'عَشَرَةٌ'))):
    y=6+i*66;F.rect(4,y,392,62,r=6,fill='none',sw=1.4);F.rect(336,y+6,52,50,r=5,fill='lblue',sw=1.5);F.text(362,y+31,ad(n),size=30,halo=False);R(F,268,y+31,t,27);strip(F,186,y+7,n,24);F.text(36,y+31,str(n),size=18,bold=True)
fig('2-03',F,'Six to ten on the strip','Five rows. At the right the Arabic number sign and the number word; beside them a strip of ten boxes, five above and five below, with six, seven, eight, nine and ten stones; at the left the number as in English.')
# 2-06
F=Figure()
def pen(F,x,y,w):
    F.rect(x-w/2,y-7,w-16,14,fill=YE,sw=2);F.path(f'M{x+w/2-16} {y-7} L{x+w/2} {y} L{x+w/2-16} {y+7} Z',fill='white',w=2);F.path(f'M{x+w/2-6} {y-3} L{x+w/2} {y} L{x+w/2-6} {y+3} Z',fill='ink',w=1);F.rect(x-w/2-8,y-7,9,14,fill='mred',sw=1.8)
for i,(t,e) in enumerate((('جَمَلٌ كَبِيرٌ','big'),('ضِفْدَعٌ صَغِيرٌ','small'),('قَلَمٌ طَوِيلٌ','long'),('قَلَمٌ قَصِيرٌ','short'))):
    y=6+i*84;F.rect(4,y,392,78,r=6,fill='none',sw=1.4);R(F,310,y+39,t,27);F.text(34,y+39,e,bold=True,size=16)
    if i==0:pic(F,'camel',150,y+41,68)
    if i==1:pic(F,'frog',150,y+46,28)
    if i==2:pen(F,148,y+39,150)
    if i==3:pen(F,148,y+39,52)
fig('2-06',F,'Big, small, long, short','Four rows with Arabic words at the right: a big camel, a small frog, a long pencil and a short pencil. The size word stands to the left of the thing.')
# 2-11
F=Figure()
def box(i):x=rtl(i,3);F.rect(x-63,6,126,206,r=6,fill='none',sw=1.5);F.mark(x+50,20,i+1);return x
G=164
def door(x):F.rect(x-58,66,40,G-66,fill='mred',sw=2);F.dot(x-26,116,2.6)
x=box(0);door(x);kid(F,x+20,G,.86,False,'mblue',arms=((-30,-60),(16,-34)));[F.line(x-15,G-52+d,x-9,G-54+d*1.6,w=1.6) for d in(-6,0,6)];R(F,x,190,'هَلْ أَدْخُلُ؟',23)
x=box(1);kid(F,x+28,G,.86,True,'mred',arms=((-26,-46),(16,-34)));F.rect(x-46,G-40,38,5,fill='lred',sw=1.6);F.line(x-42,G-35,x-42,G,w=2.6);F.line(x-12,G-35,x-12,G,w=2.6);P['cup of water'](F) if False else pic(F,'cup',x-27,G-55,28);R(F,x,190,'هَلْ أَشْرَبُ؟',23)
x=box(2);kid(F,x+30,G,.86,False,'mgreen',arms=((-22,-44),(16,-34)),mouth='sad');kid(F,x-32,G,.86,True,'mred',arms=((-16,-34),(22,-44)));F.path(f'M{x-1} {G-88} C{x-9} {G-100} {x-21} {G-90} {x-1} {G-72} C{x+19} {G-90} {x+7} {G-100} {x-1} {G-88} Z',fill='mred',w=1.8);F.path(f'M{x-30} {G-12} L{x-8} {G-12} L{x-3} {G-9} L{x-7} {G-6} L{x-2} {G-2} L{x-30} {G-2} Z',fill=YE,w=1.8);F.path(f'M{x+6} {G-16} L{x+10} {G-11} L{x+5} {G-8} L{x+12} {G-4} L{x+24} {G-10} L{x+30} {G-18} L{x+20} {G-19} Z',fill=YE,w=1.8);R(F,x,190,'سَامِحْنِي',25)
ground(F,10,390,G)
fig('2-11',F,'Three children ask','Three pictures from right to left. 1 A boy knocks at a door: May I come in? 2 A girl reaches for a cup on a table: May I drink? 3 A pencil lies broken on the floor and a sad boy gives a girl his hand, with a heart between them: Forgive me.')
# vowel words
def sign(F,x,y,k):
    "a dashed box for any letter with the sign above or below"
    F.rect(x-17,y-15,34,30,fill='white',sw=1.6,dash=True)
    if k=='a':F.line(x+13,y-32,x-13,y-23,w=5)
    if k=='i':F.line(x+13,y+23,x-13,y+32,w=5)
    if k=='u':F.path(f'M{x+6} {y-27} C{x+6} {y-38} {x-7} {y-38} {x-6} {y-30} C{x-5} {y-24} {x+4} {y-25} {x+6} {y-29} C{x+7} {y-22} {x-4} {y-18} {x-14} {y-19}',w=3.4)
def vow(rows,lab):
    F=Figure();y=6
    for (big,snd),L in rows:
        F.rect(322,y,74,118,r=6,fill='lblue',sw=1.8);sign(F,359,y+(40 if big=='i' else 60),big);F.text(359,y+100,snd,size=17,bold=True,halo=False)
        w=312/len(L)
        for i,(p,t,s) in enumerate(L):
            x=316-w*(i+.5);F.rect(x-w/2+3,y,w-6,118,r=6,fill='none',sw=1.5);pic(F,p,x,y+38,60);R(F,x,y+84,t,26);F.text(x,y+108,s,bold=True)
        y+=126
    return F
F=Figure()
for i,(p,t,s) in enumerate((('camel','جَمَلٌ','ja'),('pencil','قَلَمٌ','qa'),('boy','وَلَدٌ','wa'),('tree','شَجَرَةٌ','sha'))):
    x=rtl(i,4);F.rect(x-46,60,92,126,r=6,fill='none',sw=1.5);pic(F,p,x,98,62);R(F,x,146,t,25);F.text(x,173,s,bold=True,size=16)
F.rect(150,-26,100,72,r=6,fill='lblue',sw=1.8);sign(F,200,22,'a');F.text(318,12,'fatḥa: a',bold=True,size=16);
fig('3-01',F,'Fatḥa and four words with a','Above: a dashed box that stands for any letter, with the small slanting stroke fatḥa over it. Below four pictures from right to left with Arabic words and their first sound: camel ja, pencil qa, boy wa, tree sha.')
F=vow([(('i','i'),[('leg','رِجْلٌ','ri'),('crescent','هِلَالٌ','hi')]),(('u','u'),[('bread','خُبْزٌ','khu'),('maize','ذُرَةٌ','dhu')])],0)
fig('3-02',F,'Words with i and words with u','Two rows that begin at the right. Above: kasra, a stroke below a dashed letter box, i; a leg, ri, and a crescent, hi. Below: ḍamma, a small curl above the box, u; bread, khu, and maize, dhu.')
# 3-03
F=Figure()
for i,(n,t) in enumerate(((11,'أَحَدَ عَشَرَ'),(15,'خَمْسَةَ عَشَرَ'),(20,'عِشْرُونَ'))):
    y=6+i*84;F.rect(4,y,392,78,r=6,fill='none',sw=1.4);strip(F,390,y+15,10,24);strip(F,254,y+15,n-10,24)
    F.text(94,y+25,ad(n),size=29);F.text(34,y+25,'= '+str(n),size=16);R(F,68,y+57,t,24)
fig('3-03',F,'Eleven, fifteen and twenty','Three rows. In each row a full strip of ten stones stands at the right. Beside it are one stone, five stones or ten stones. At the left the Arabic number signs and words for 11, 15 and 20.')
# parts of words
def parts(rows,y0=6):
    F=Figure()
    for i,(p,L,t,e) in enumerate(rows):
        y=y0+i*92;F.rect(4,y,392,86,r=6,fill='none',sw=1.4);R(F,346,y+42,t,26)
        n=len(L);w=62
        for j,(a,s,b) in enumerate(L):
            x=268-j*(w+4);F.rect(x-w/2,y+8,w,46,r=5,fill='mblue' if b else 'white',sw=2.4 if b else 1.5);R(F,x,y+30,a,27);F.text(x,y+70,s,bold=b)
        if p:pic(F,p,40,y+42,56)
    return F
F=parts([('crescent',[('هِـ','hi',0),('ـلَا','lā',1),('لٌ','lun',0)],'هِلَالٌ',''),('camel',[('كَـ','ka',0),('ـبِيـ','bī',1),('ـرٌ','run',0)],'كَبِيرٌ',''),('lemon',[('لَيْـ','lay',0),('ـمُو','mū',1),('نٌ','nun',0)],'لَيْمُونٌ','')])
fig('3-04',F,'The long part of a word','Three words from right to left, each cut into three parts: hi-lā-lun, crescent; ka-bī-run, big, with a big camel; lay-mū-nun, lemon. The long middle part stands in a blue box with a thick line.')
# 3-05
F=Figure();F.circle(66,58,36,fill=YE,w=2.4);F.polygon([(140,120),(226,24),(312,120)],fill='mred',w=2.4);F.rect(152,120,148,148,fill='white',sw=2.6);F.rect(182,166,48,48,fill='lblue',sw=2);F.line(8,268,392,268,w=2)
R(F,66,118,'دَائِرَةٌ',27);R(F,226,92,'مُثَلَّثٌ',26);R(F,228,242,'مُرَبَّعٌ كَبِيرٌ',26);R(F,76,190,'مُرَبَّعٌ صَغِيرٌ',23);F.line(134,190,182,190,w=1.4)
fig('3-05',F,'A house of shapes','A house: the roof is a triangle, the wall a big square, the window a small square, and the sun beside it a circle. Each shape has its Arabic name.')
# 3-06
F=parts([(None,[('مَرْ','mar',1),('حَـ','ḥa',0),('ـبًا','ban',0)],'مَرْحَبًا',''),(None,[('شُكْـ','shuk',1),('ـرًا','ran',0)],'شُكْرًا',''),('bread',[('خُبْـ','khub',1),('ـزٌ','zun',0)],'خُبْزٌ','')])
for y,t in((48,'hello'),(140,'thank you')):F.text(40,y,t.replace(' ','\n'),bold=True)
fig('3-06',F,'The quiet letter leans on its friend','Three words from right to left, cut into parts: mar-ḥa-ban, hello; shuk-ran, thank you; khub-zun, bread. The part with the quiet letter stands in a blue box with a thick line.')
# 3-07
F=Figure()
for i,(t,e,c) in enumerate((('أَحْمَرُ','red','red'),('أَصْفَرُ','yellow','#f2d24b'),('أَخْضَرُ','green','green'),('أَزْرَقُ','blue','blue'),('أَبْيَضُ','white','#fff'),('أَسْوَدُ','black','#222'))):
    x=rtl(i%3,3);y=52+(i//3)*168;F.ellipse(x,y,36,42,fill=c,w=2.4);F.path(f'M{x-5} {y+50} L{x} {y+42} L{x+5} {y+50} Z',fill=c,w=1.8);F.curve([(x,y+50),(x+5,y+58),(x-3,y+66)],w=1.6);R(F,x,y+84,t,27);F.text(x,y+108,e,bold=True)
fig('3-07',F,'Six balloons','Six balloons from right to left with Arabic and English colour names. Above: red, yellow, green. Below: blue, white, black.')
# 3-08
F=Figure()
for i,(p,t,L,e) in enumerate((('car','سَيَّارَةٌ',[('سَيْـ','say',1),('ـيَا','yā',1),('رَ','ra',0),('ةٌ','tun',2)],'a car'),('sq','مُرَبَّعٌ',[('مُـ','mu',0),('رَبْـ','rab',1),('ـبَـ','ba',1),('ـعٌ','ʿun',2)],'a square'))):
    y=6+i*150;F.rect(4,y,392,144,r=6,fill='none',sw=1.4);R(F,262,y+34,t,40);F.text(104,y+34,e)
    if p=='sq':F.rect(30,y+14,38,38,fill='lred',sw=2.2)
    else:pic(F,p,48,y+34,56)
    for j,(a,b,c) in enumerate(L):
        x=346-j*97;F.rect(x-42,y+70,84,48,r=5,fill=('white','mblue','lgreen')[c],sw=2.6 if c else 1.5,dash=c==2);R(F,x,y+93,a,30);F.text(x,y+131,b,bold=bool(c))
fig('3-08',F,'The strong letter and the ending','Two words, a car and a square, each cut into four parts from right to left: say-yā-ra-tun and mu-rab-ba-ʿun. The strong letter ends one blue box and begins the next. The last box, with a broken line, holds the double sign at the end.')
# 3-09
F=Figure()
for i,(n,t) in enumerate(((10,'عَشَرَةٌ'),(20,'عِشْرُونَ'),(30,'ثَلَاثُونَ'),(40,'أَرْبَعُونَ'),(50,'خَمْسُونَ'))):
    w=78;x=396-(i+1)*w;h=56+i*46;y=300-h;F.rect(x,y,w,h,fill='lblue' if i%2 else 'white',sw=2);F.text(x+w/2,y+22,ad(n),size=28,halo=False);F.text(x+w/2,y+44,str(n),halo=False,bold=True);R(F,x+w/2,y-17,t,20)
fig('3-09',F,'The ladder of tens','Five steps that rise from right to left. On them stand the numbers 10, 20, 30, 40 and 50 in Arabic signs and as in English; above each step is the Arabic word.')
# 3-10
F=Figure();D=[('الْأَحَدِ','Sunday'),('الِاثْنَيْنِ','Monday'),('الثُّلَاثَاءِ','Tuesday'),('الْأَرْبِعَاءِ','Wednesday'),('الْخَمِيسِ','Thursday'),('الْجُمُعَةِ','Friday'),('السَّبْتِ','Saturday')]
def coach(x,y,i,w=92):
    F.rect(x-w/2,y,w,92,r=6,fill='lblue' if i%2 else 'white',sw=2);R(F,x,y+20,'يَوْمُ',20);R(F,x,y+50,D[i][0],20);F.text(x,y+80,D[i][1],halo=False,bold=True)
    for d in(-26,26):F.circle(x+d,y+100,9,fill='mgrey',w=2)
    F.circle(x+w/2-12,y-13,11,fill='white',w=1.6);F.text(x+w/2-12,y-13,str(i+1),bold=True,halo=False)
F.path('M392 122 L392 82 L366 82 L366 44 L324 44 L324 122 Z',fill='mred',w=2.2);F.rect(331,52,26,24,fill='white',sw=1.8);F.rect(374,64,10,18,fill='grey',sw=1.6);[F.circle(x,130,10,fill='mgrey',w=2) for x in(340,376)]
for i in range(3):x=266-i*106;coach(x,30,i);F.line(x+46,110,x+60,110,w=3)
F.line(4,140,396,140,w=2)
for i in range(3,7):
    x=348-(i-3)*99;coach(x,190,i,90)
    if i>3:F.line(x+45,270,x+54,270,w=3)
F.line(4,300,396,300,w=2)
fig('3-10',F,'The train of the seven days','A train that runs from right to left in two rows. Behind the engine come seven numbered coaches with the Arabic and English names: 1 Sunday, 2 Monday, 3 Tuesday; below 4 Wednesday, 5 Thursday, 6 Friday, 7 Saturday.')
# 3-11
F=Figure();M=['يَنَايِر','فِبْرَايِر','مَارِس','أَبْرِيل','مَايُو','يُونِيُو','يُولِيُو','أَغُسْطُس','سِبْتَمْبَر','أُكْتُوبَر','نُوفَمْبَر','دِيسَمْبَر']
for i,m in enumerate(M):
    a=90-i*30;F.sector(200,200,192,a-15,a+15,fill='lblue' if i%2 else 'white',stroke='ink',w=1.8)
for i,m in enumerate(M):
    a=90-i*30;x,y=pol(200,200,148,a);R(F,x,y-4,m,20);x,y=pol(200,200,92,a);F.text(x,y,str(i+1),bold=True,halo=False)
F.circle(200,200,58,fill='white',w=2);R(F,200,190,'السَّنَةُ',28);F.text(200,222,'the year',halo=False)
fig('3-11',F,'The wheel of the twelve months','A round wheel with twelve parts, numbered like a clock that begins with 1 at the top. Each part has the Arabic name of a month, from January to December; in the middle stands the word for year.')
ST.save()
