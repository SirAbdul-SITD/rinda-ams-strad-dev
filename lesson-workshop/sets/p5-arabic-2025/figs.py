"figures of p5-arabic-2025. Small pictures: ../p3-arabic/pics.py; figure helpers as in ../p4-arabic-2025/figs.py"
import sys;sys.path[:0]=['/work/ln/tmp/p3-arabic','/work/ln/tmp/p4-arabic','/work/ln/tmp/p4-arabic-2025']
import absd
from pics import *
import vehicles as V
ST=Set('p5-arabic-2025')
def fig(i,F,t,a,n=1):ST.add('p5-arabic-2025-'+i,n,F,t,a)
def rows(F,i,h,y0=4,gap=6):y=y0+i*(h+gap);F.rect(4,y,392,h,r=6,fill='none',sw=1.5);return y
def panel(F,i,cols=2,h=124,y0=4,num=True):
    w=392/cols;x=396-(i%cols)*w-w/2;y=y0+i//cols*(h+6);F.rect(x-w/2+2,y,w-4,h,r=6,fill='white',sw=1.6)
    if num:F.mark(x+w/2-15,y+14,i+1)
    return x,y
def gl(F,x0,x1,y):F.line(x0,y,x1,y,w=1.6,stroke='grey')
def man(F,x,y,k=1,col='white',mouth='smile',arms=((-24,-34),(24,-34)),legs=((-9,0),(9,0)),cap=None,beard=True,long=True):
    kid(F,x,y,k,False,col,mouth,arms,legs)
    with F.at(x,y,k):
        if long:F.path('M-13 -62 L13 -62 L21 -10 L-21 -10 Z',fill=col,w=2);F.line(0,-58,0,-36,w=1.4)
        if beard:F.path('M-16 -75 C-15 -58 15 -58 16 -75 C11 -67 7 -66 7 -73 L-7 -73 C-7 -66 -11 -67 -16 -75 Z',fill='grey',w=1)
        if cap:F.path('M-17 -88 C-17 -106 17 -106 17 -88 Z',fill=cap,w=2)
def woman(F,x,y,k=1,col='mred',mouth='smile',arms=((-24,-34),(24,-34)),scarf='mblue'):
    kid(F,x,y,k,True,col,mouth,arms)
    with F.at(x,y,k):
        F.path('M-12 -62 L12 -62 L21 -8 L-21 -8 Z',fill=col,w=2)
        if scarf:F.path('M-19 -84 C-20 -106 20 -106 19 -84 C10 -93 -10 -93 -19 -84 Z',fill=scarf,w=2)
def table(F,x,y,w=76,h=30):F.rect(x-w/2,y-h,w,7,fill=BR,sw=2);F.line(x-w/2+10,y-h+7,x-w/2+10,y,w=3);F.line(x+w/2-10,y-h+7,x+w/2-10,y,w=3)
def cup(F,fill='mblue'):F.path('M-20 -18 L20 -18 L15 24 L-15 24 Z',fill=fill,w=2.4);F.path('M19 -10 C36 -12 34 12 17 10',w=2.4);F.ellipse(0,-18,20,6,fill='white',w=1.8)
def hot(F):cup(F,'white');F.ellipse(0,-18,20,6,fill=BR,w=1.8);[F.path(f'M{a} -28 q-5 -7 0 -13 q5 -6 0 -11',w=1.8,stroke='grey') for a in(-8,7)]
def glass(F):F.path('M-20 -32 L20 -32 L15 32 L-15 32 Z',fill='white',w=2.4);F.path('M-18 -14 L18 -14 L15 32 L-15 32 Z',fill='#f3b04a',w=1.6);F.line(6,-14,18,-44,w=3)
def rice(F):
    F.path('M-32 0 C-26 -34 26 -34 32 0 Z',fill='white',w=2);[F.line(a,b,a+5,b-3,w=1.6) for a,b in((-18,-8),(-8,-18),(2,-10),(10,-20),(16,-7),(-4,-4))];F.path('M-42 0 L42 0 C36 36 -36 36 -42 0 Z',fill='lred',w=2.4)
def porridge(F):F.path('M-40 4 L40 4 C34 36 -34 36 -40 4 Z',fill='lblue',w=2.4);F.path('M-30 4 C-28 -30 28 -30 30 4 Z',fill='white',w=2.4);F.path('M-14 -10 q8 -8 18 -4',w=1.6)
def dates(F):[F.ellipse(a,b,10,17,rot=r,fill='#a9744f',w=2.2) for a,b,r in((-16,6,-14),(16,6,14),(0,-4,0))]
def fish(F):F.path('M-42 0 C-24 -28 14 -26 28 0 C14 26 -24 28 -42 0 Z',fill='mblue',w=2.4);F.path('M26 0 L46 -18 L42 0 L46 18 Z',fill='mblue',w=2.2);F.dot(-26,-5,3);F.path('M-14 -14 Q-6 0 -14 14',w=2)
def box(F):F.rect(-28,-18,56,44,fill='lred',sw=2.4);F.rect(-32,-28,64,12,fill='mred',sw=2.2);F.rect(-5,-28,10,54,fill=Y,sw=1.6);F.path('M0 -28 C-26 -52 -28 -28 0 -28 C26 -52 28 -28 0 -28 Z',fill=Y,w=2)
def scr(F,x,y,w,h):F.rect(x-w/2,y,w,h,r=7,fill='mgrey',sw=2.4);F.rect(x-w/2+7,y+7,w-14,h-14,fill='white',sw=1.6);F.path(f'M{x-12} {y+h} L{x+12} {y+h} L{x+18} {y+h+14} L{x-18} {y+h+14} Z',fill='mgrey',w=2)
# 1-01
F=Figure()
def read(F):kid(F,0,46,.9,True,'mred',arms=((-14,-40),(14,-40)));F.path('M-22 -4 Q-11 -10 0 -4 Q11 -10 22 -4 L22 16 Q11 10 0 16 Q-11 10 -22 16 Z',fill='white',w=2);F.line(0,-4,0,16,w=1.6)
def draw(F):F.rect(-44,-34,44,48,fill='white',sw=2.2);F.circle(-30,-20,6,fill=Y,w=1.6);F.path('M-38 8 L-26 -6 L-10 8 Z',fill='mgreen',w=1.6);kid(F,22,46,.9,arms=((-26,-50),(20,-34)));F.line(-2,-6,-10,-12,w=4,stroke='red')
def foot(F):kid(F,-10,46,.9,False,'mgreen',legs=((-9,0),(24,-8)),arms=((-24,-50),(24,-44)));F.circle(32,34,10,fill='white',w=2);F.polygon([pol(32,34,5,90+q*72) for q in range(5)],fill='ink',w=1)
def cook(F):kid(F,18,46,.9,False,'lblue',arms=((-34,-50),(20,-34)));F.path('M-44 6 L-4 6 C-6 32 -42 32 -44 6 Z',fill='mgrey',w=2.2);F.line(-12,1,-24,20,w=3);[F.path(f'M{a} 0 q-5 -7 0 -13 q5 -6 0 -11',w=1.8,stroke='grey') for a in(-36,-26)];F.path('M-40 44 l8 -10 l8 10 l8 -10 l8 10',w=2.4,stroke='red')
def sew(F):F.path('M-36 -18 L30 -26 L36 24 L-30 32 Z',fill='mred',w=2.4);F.path('M-26 4 L26 -4',w=2.4,dash='7 6');F.line(20,-38,34,2,w=3);F.path('M20 -38 C0 -52 -30 -44 -24 -30 C-20 -18 -2 -24 24 -4',w=1.8,stroke='blue')
grid(F,[('الْقِرَاءَةُ',read),('الرَّسْمُ',draw),('كُرَةُ الْقَدَمِ',foot),('الطَّبْخُ',cook),('الْخِيَاطَةُ',sew)],3,132,86,23)
fig('1-01',F,'Five hobbies','Five boxes, read from the right, with Arabic words: a girl with a book for reading, a boy before a picture for drawing, a boy with a ball for football; below a boy at a pot for cooking, and cloth with needle and thread for sewing.')
# 1-04
F=Figure();F.rect(6,4,388,178,r=6,fill='lblue',sw=2.2);gl(F,16,384,142)
L=[('أَبِي','my father',lambda x:man(F,x,142,.98,'white',beard=False,cap='mblue')),('أُمِّي','my mother',lambda x:woman(F,x,142,.95)),('جَدَّتِي','my grandmother',lambda x:woman(F,x,142,.88,'mgreen',scarf='white')),('أَخِي','my brother',lambda x:kid(F,x,142,.98,False,'mgreen')),('أُخْتِي','my sister',lambda x:kid(F,x,142,.6,True,Y)),('أَنَا','I (Khadija)',lambda x:kid(F,x,142,.78,True,'mred'))]
for i,(t,e,f) in enumerate(L):x=364-i*65.5;f(x);ar(F,x,163,t,23);F.text(x,200+(i%2)*19,e,size=14,halo=False)
fig('1-04',F,"Khadija's family",'Six persons in a picture, from right to left with Arabic words: father, mother, grandmother, brother, small sister, and I, Khadija.')
# 1-06
F=Figure();H=132
def p(i,t):x,y=panel(F,i,h=H);gl(F,x-88,x+88,y+104);ar(F,x,y+118,t,24);return x,y+104
x,y=p(0,'ذَهَبْتُ');F.icon('bus',x-22,y-28,108);kid(F,x+62,y,.72,True,'mred',arms=((-24,-50),(20,-34)))
x,y=p(1,'رَأَيْتُ');F.rect(x-92,y-34,184,34,fill='mblue',sw=1.6);F.line(x-92,y-52,x+92,y-52,w=5);[F.line(x+a,y-52,x+a,y-14,w=5,stroke='grey') for a in(-70,-25,20)];[F.path(f'M{x+a} {y-10} q7 -7 14 0 q7 7 14 0',w=1.8,stroke='blue') for a in(-84,-46,-6)];kid(F,x+62,y,.72,True,'mred',arms=((-26,-62),(20,-34)))
x,y=p(2,'أَكَلْتُ');F.rect(x-60,y-32,76,7,fill=BR,sw=2);F.line(x-50,y-25,x-50,y,w=3);F.line(x+6,y-25,x+6,y,w=3);F.ellipse(x-22,y-36,32,6,fill='white',w=2);pic(F,fish,x-22,y-46,46);kid(F,x+52,y,.74,True,'mred',arms=((-34,-46),(20,-34)))
x,y=p(3,'لَعِبْتُ');F.path(f'M{x-90} {y} C{x-50} {y-16} {x-10} {y-4} {x+30} {y-8} C{x+60} {y-12} {x+80} {y-4} {x+90} {y} Z',fill=Y,w=1.8);F.icon('ball',x-44,y-22,30);kid(F,x+20,y-5,.74,True,'mred',arms=((-26,-56),(26,-56)),legs=((-18,-5),(9,0)));F.icon('sun',x-66,y-78,34)
fig('1-06',F,"Halima's holiday",'Four pictures, read from right to left, each with an Arabic verb. 1 I went: a girl beside a bus. 2 I saw: the girl points to the sea and a long bridge. 3 I ate: a fish on a plate. 4 I played: the girl jumps on the sand beside a ball.')
# 1-07
F=Figure();cx,cy,R=200,150,142
Q=[('who am I?','اِسْمِي','lred'),('who lives\nwith me?','أُسْرَتِي','lblue'),('where do\nI live?','بَيْتِي','lgreen'),('what do\nI like?','هِوَايَتِي','#fbeebb'),('what did\nI do?','ذَهَبْتُ','lgrey')]
for i,(e,a,c) in enumerate(Q):
    a1=126-i*72;F.sector(cx,cy,R,a1-72,a1,fill=c,w=2);X,Y_=pol(cx,cy,95,a1-36);n=e.count('\n');F.text(X,Y_-12-n*4,e,size=14,halo=False);ar(F,X,Y_+19,a,24)
F.circle(cx,cy,35,fill='white',w=2.4);ar(F,cx,cy,'أَنَا',32)
fig('1-07',F,'The wheel of five questions','A wheel with the Arabic word for I in the middle and five parts with a question and an Arabic word each: who am I, my name; who lives with me, my family; where do I live, my house; what do I like, my hobby; what did I do, I went.')
# 1-08
F=Figure()
def gownw(F):F.path('M-12 -42 L-5 -36 L5 -36 L12 -42 L46 -14 L44 16 L30 14 L34 46 L-34 46 L-30 14 L-44 16 L-46 -14 Z',fill='lblue',w=2.4);F.line(0,-34,0,-8,w=1.8);F.path('M-10 -18 L0 -6 L10 -18',w=1.8);F.line(30,14,24,-10,w=1.6);F.line(-30,14,-24,-10,w=1.6)
def turban(F):F.circle(0,14,22,fill=BR,w=2.4);F.dot(-8,14,2.4);F.dot(8,14,2.4);F.path('M-8 25 Q0 31 8 25',w=2);F.path('M-28 6 C-36 -24 -14 -38 0 -36 C18 -38 36 -22 28 6 C16 -4 -16 -4 -28 6 Z',fill='white',w=2.4);[F.path(d,w=1.8) for d in('M-28 -2 C-10 -26 8 -28 22 -26','M-24 2 C-4 -20 16 -18 30 -10','M-14 -32 C0 -20 18 -6 28 4')]
def scarf(F):F.circle(0,8,20,fill=BR,w=2.4);F.dot(-7,8,2.4);F.dot(7,8,2.4);F.path('M-7 18 Q0 23 7 18',w=2);F.path('M-20 4 C-18 -10 18 -10 20 4 C28 24 22 34 12 30 L30 46 L-30 46 L-12 30 C-22 34 -28 24 -20 4 C-32 -40 32 -40 20 4',fill='mred',w=2.4);F.ellipse(0,9,16.5,18,fill=BR,w=2);F.dot(-7,8,2.4);F.dot(7,8,2.4);F.path('M-7 18 Q0 23 7 18',w=2)
def uni(F):kid(F,-20,44,.84,False,'white');kid(F,22,44,.84,True,'mblue');F.rect(-29,20,8,0.1,sw=.1);F.path('M-31 2 L-9 2 L-9 22 L-18 22 L-20 12 L-22 22 L-31 22 Z',fill='mblue',w=1.8);F.path('M14 -8 L22 0 L30 -8',stroke='white',w=3)
def sandal(F):
    for s in(-1,1):
        with F.at(s*17,0,1):F.path('M-11 -18 C-12 -42 12 -42 11 -18 C9 -2 11 10 9 28 C7 42 -7 42 -9 28 C-11 10 -9 -2 -11 -18 Z',fill=BR,w=2.4);F.path('M-11 -10 L0 -26 L11 -10',w=4,stroke='red')
grid(F,[('ثَوْبٌ وَاسِعٌ',gownw),('عِمَامَةٌ',turban),('غِطَاءُ رَأْسٍ',scarf),('الزِّيُّ الْمَدْرَسِيُّ',uni),('نَعْلٌ',sandal)],3,132,84,20)
fig('1-08',F,'Five kinds of dress','Five boxes, read from the right, with Arabic words: a wide gown, a head with a turban, a head with a headscarf; below two children in school uniform and a pair of sandals.')
# 1-09
F=Figure()
def sky(F,x,y,i):
    if i<2:F.icon('sun',x,y+(12 if i==0 else -4),40);F.line(x-28,y+26,x+28,y+26,w=2)
    else:pic(F,'moon',x,y,44)
for i,(t,e,a,b) in enumerate((('الْفَطُورُ','breakfast',('bread','خُبْزٌ'),(hot,'شَايٌ')),('الْغَدَاءُ','lunch',(rice,'أَرُزٌّ'),('water','مَاءٌ')),('الْعَشَاءُ','dinner',(porridge,'عَصِيدَةٌ'),(glass,'عَصِيرٌ')))):
    y=rows(F,i,96);sky(F,356,y+44,i);ar(F,262,y+38,t,29);F.text(262,y+72,e,size=15,halo=False)
    for q,(pp,w) in enumerate((a,b)):X=158-q*92;pic(F,pp,X,y+38,54);ar(F,X,y+80,w,22)
fig('1-09',F,'Three meals','Three rows with Arabic words. Breakfast with the low sun: bread and tea. Lunch with the high sun: rice and water. Dinner with the moon: thick porridge and juice.')
# 1-10
F=Figure()
def yam(F):F.icon('yam',0,0,96)
def zobo(F):F.path('M-20 -32 L20 -32 L15 32 L-15 32 Z',fill='white',w=2.4);F.path('M-18 -14 L18 -14 L15 32 L-15 32 Z',fill='red',w=1.6)
def small(F):F.path('M-22 -10 L22 -10 C20 18 -20 18 -22 -10 Z',fill='white',w=2.4);F.ellipse(0,-10,22,7,fill='#7a4a2b',w=2);[F.path(f'M{a} -20 q-5 -7 0 -13 q5 -6 0 -9',w=1.8,stroke='grey') for a in(-7,7)]
def gcap(F):man(F,0,46,.92,'lgreen',beard=False,cap='mgreen')
def arab(F):
    man(F,0,46,.92,'white',beard=True)
    F.path('M-16 -30 C-18 -50 18 -50 16 -30 C20 -14 24 0 22 10 L14 2 C15 -10 14 -22 11 -32 C4 -38 -4 -38 -11 -32 C-14 -22 -15 -10 -14 2 L-22 10 C-24 0 -20 -14 -16 -30 Z',fill='white',w=2);F.path('M-16 -35 C-8 -42 8 -42 16 -35',w=4)
for i,(t,e,L) in enumerate((('هُنَا','here: Nigeria',((yam,'الْيَامُ'),(zobo,'الْعَصِيرُ'),(gcap,''))),('هُنَاكَ','there: Arab countries',((dates,'التَّمْرُ'),(small,'الْقَهْوَةُ'),(arab,''))))):
    x,y=panel(F,i,2,262,num=False);F.rect(x-94,y,188,40,r=6,fill='lgreen' if i==0 else 'lblue',sw=1.6);ar(F,x,y+20,t,29);F.text(x,y+55,e,size=14,halo=False)
    for q,(pp,w) in enumerate(L[:2]):X=x+46-q*92;pic(F,pp,X,y+102,64);ar(F,X,y+151,w,23)
    pic(F,L[2][0],x,y+214,86)
fig('1-10',F,'Here and there','Two boxes. Right, here in Nigeria: yam, a glass of red juice, and a man with a gown and cap. Left, there in Arab countries: dates, a small cup of coffee, and a man in a long white garment with a headcloth held by a cord.')
# 2-01
F=Figure();gl(F,8,392,206);F.path('M30 20 Q115 60 200 20 Q285 60 370 20',w=2);[F.path(f'M{a} {b} l8 16 l8 -16 Z',fill=c,w=1.6) for a,b,c in((66,33,'mred'),(108,39,Y),(150,33,'mblue'),(234,33,'mgreen'),(276,39,'mred'),(318,33,Y))]
woman(F,244,206,1.2,Y,scarf='mred');man(F,154,206,1.25,'lblue',beard=False,cap='mgreen');[F.circle(a,b,3,fill='red',w=1) for a,b in((234,142),(244,146),(254,142))]
kid(F,330,206,.9,True,'mred',arms=((-26,-46),(20,-34)));pic(F,box,292,164,38);man(F,78,206,1.05,'white',beard=True,cap='white');woman(F,36,206,1,'mgreen')
for x,t,e in((244,'الْعَرُوسُ','bride'),(154,'الْعَرِيسُ','bridegroom'),(60,'الضُّيُوفُ','guests'),(326,'هَدِيَّةٌ','a present')):ar(F,x,226,t,25);F.text(x,250,e,halo=False)
fig('2-01',F,'The wedding party','From right to left with Arabic words: Maryam with a present, the bride in a beautiful garment, the bridegroom with a new cap, and two guests. Flags hang above them.')
# 2-02
F=Figure()
def lant(F):F.path('M-16 -22 L16 -22 L24 20 L-24 20 Z',fill=Y,w=2.4);F.path('M-16 -22 L0 -38 L16 -22 Z',fill='mblue',w=2.2);F.circle(0,-42,4,w=2);F.rect(-20,20,40,9,fill='mblue',sw=2);F.path('M0 12 C-10 0 0 -6 0 -14 C6 -6 10 0 0 12 Z',fill='red',w=1.4);F.line(-5,-22,-9,20,w=1.4);F.line(5,-22,9,20,w=1.4)
def ram(F):F.icon('goat',0,0,92)
def tree_(F):F.path('M0 -42 L18 -18 L10 -18 L26 6 L16 6 L32 30 L-32 30 L-16 6 L-26 6 L-10 -18 L-18 -18 Z',fill='mgreen',w=2.4);F.rect(-6,30,12,14,fill=BR,sw=2);[F.circle(a,b,3.4,fill=c,w=1.2) for a,b,c in((-4,-12,'red'),(8,-2,Y),(-10,12,Y),(12,20,'red'),(-16,24,'white'))]
grid(F,[('عِيدُ الْفِطْرِ',lant),('عِيدُ الْأَضْحَى',ram),('عِيدُ الْمِيلَادِ',tree_),('عِيدُ الِاسْتِقْلَالِ','greenflag'),('مِهْرَجَانٌ','drum')],3,132,80,20)
fig('2-02',F,'Five festive days','Five boxes, read from the right, with Arabic names: a lantern for the feast after the month of fasting, an animal for the feast of sacrifice, a decorated tree for Christmas; below the flag of Nigeria for Independence Day and a drum for a festival.')
# 2-03
F=Figure();T=[('we','نَحْنُ','نَلْبَسُ','نَأْكُلُ','نَشْرَبُ'),('I','أَنَا','أَلْبَسُ','آكُلُ','أَشْرَبُ'),('she','هِيَ','تَلْبَسُ','تَأْكُلُ','تَشْرَبُ'),('he','هُوَ','يَلْبَسُ','يَأْكُلُ','يَشْرَبُ')][::-1]
W=[88,101,101,102];xs=[396];[xs.append(xs[-1]-w) for w in W]
for r in range(5):
    y=4+(0 if r==0 else 36+(r-1)*46);h=36 if r==0 else 46
    for c in range(4):
        F.rect(xs[c+1],y,W[c],h,fill='lgrey' if r==0 else 'lblue' if c==0 else 'white',sw=1.6);X=(xs[c]+xs[c+1])/2
        if r==0:F.text(X,y+18,('who?','to wear','to eat','to drink')[c],bold=True,halo=False)
        elif c==0:ar(F,X+20,y+22,T[r-1][1],23);F.text(X-22,y+23,T[r-1][0],size=14,halo=False)
        else:ar(F,X,y+22,T[r-1][c+1],26)
fig('2-03',F,'The little table of verbs','A table, read from right to left. Rows: he, she, I, we. Columns: to wear, to eat, to drink, with the Arabic forms of each verb.')
# 2-04
F=Figure();gl(F,8,392,222);F.rect(150,70,92,62,fill='lgreen',sw=2.4);ar(F,196,101,'مَكْتَبَةٌ',27)
man(F,98,222,1.2,'lblue',beard=False,arms=((-26,-34),(32,-60)));kid(F,318,222,1,True,'mred',arms=((-22,-34),(16,-108)));table(F,258,222,60,34);pic(F,'books',258,172,32)
bub(F,312,32,156,46,'عِنْدِي سُؤَالٌ.',318,112,26);bub(F,92,32,164,46,'تَفَضَّلِي يَا أَمِينَةُ.',98,94,23);F.text(318,238,'Amina',bold=True);F.text(98,238,'the teacher',bold=True)
fig('2-04',F,'Amina asks','A girl at the right raises her hand and says in Arabic: I have a question. The teacher at the left answers: please, Amina. On the board between them stands the word for library.')
# 2-06
F=Figure();F.rect(20,4,360,300,r=4,fill='white',sw=2.4);ar(F,200,26,'اِخْتِبَارٌ',30);F.line(34,48,366,48,w=1.6)
ar(F,346,68,'١',24);ar(F,300,68,'صِلْ!',26);F.text(200,68,'(join)',halo=False)
for q,(a,b) in enumerate((('كِتَابٌ','house'),('بَيْتٌ','pen'),('قَلَمٌ','book'))):y=98+q*32;ar(F,306,y,a,26);F.dot(262,y);F.dot(142,y);F.text(104,y,b,size=16,halo=False)
F.line(34,186,366,186,w=1.6);ar(F,346,206,'٢',24);ar(F,262,206,'اِمْلَأِ الْفَرَاغَ!',26);F.text(140,206,'(fill in)',halo=False)
ar(F,262,240,'أَذْهَبُ ........ الْمَدْرَسَةِ.',25);ar(F,272,276,'هِوَايَتِي ........ .',25)
for y,t in((240,'(فِي / إِلَى)'),(276,'(الرَّسْمُ / الْمَسَاءُ)')):ar(F,98 if y==276 else 84,y,t,17 if y==276 else 20)
fig('2-06',F,'A little test paper','A test paper with two tasks. Task 1, join: the Arabic words for book, house and pen at the right, and the English words house, pen, book at the left, each with a dot. Task 2, fill in the gap: two Arabic sentences with a gap and two words to choose from.')
# 2-07
F=Figure();F.rect(4,4,392,222,r=6,fill='white',sw=2.2);ar(F,200,28,'مُسَابَقَةُ الْقِرَاءَةِ',28);F.line(4,52,396,52,w=1.6);P=(4,5,3)
def voice(F):F.path('M-30 -10 L-12 -10 L8 -28 L8 28 L-12 10 L-30 10 Z',fill='mblue',w=2.4);[F.arc(8,0,r,-45,45,w=2.4) for r in(18,30)]
def lett(F):ar(F,0,-2,'ع',34)
def stop(F):F.circle(0,0,9,fill='ink');F.circle(0,0,28,w=2.4)
for i,(t,e,pp) in enumerate((('الصَّوْتُ','the voice',voice),('الْحُرُوفُ','the letters',lett),('الْوَقْفُ','the rest',stop))):
    y=76+i*42;pic(F,pp,368,y,34);ar(F,296,y,t,25);F.text(206,y,e,halo=False)
    for q in range(5):F.polygon([pol(144-q*28,y,12 if a%2==0 else 5,90+a*36) for a in range(10)],fill=Y if q<P[i] else 'white',w=1.5)
F.line(4,182,396,182,w=1.6);F.text(200,205,'%d + %d + %d = %d'%(*P,sum(P)),size=22,bold=True,halo=False)
fig('2-07',F,'The sheet of the judges','A sheet with the Arabic title reading competition and three lines with up to five stars: the voice 4, the letters 5, the rest at the full stop 3. Below stands 4 + 5 + 3 = 12.')
# 2-08
F=Figure()
def ph(F,f):F.rect(-24,-42,48,84,r=7,fill='grey',sw=2.4);F.rect(-19,-34,38,62,r=2,fill='white',sw=1.6);F.circle(0,35,4,fill='white',w=1.4);f()
def txt(F):ph(F,lambda:(F.rect(-6,-28,22,16,r=4,fill='lblue',sw=1.4),F.rect(-16,-7,24,16,r=4,fill='lgreen',sw=1.4),[F.line(a,b,a+12,b,w=1.6) for a,b in((-1,-22),(-1,-17),(-11,-1),(-11,4))]))
def voi(F):ph(F,lambda:[F.line(-14+q*4.6,-4-h,-14+q*4.6,-4+h,w=2.6,stroke='blue') for q,h in enumerate((4,9,15,8,18,10,5))])
def mail(F):F.rect(-40,-26,80,54,fill='white',sw=2.4);F.path('M-40 -26 L0 8 L40 -26',w=2.4);F.text(0,16,'@',size=24,bold=True,halo=False)
def vid(F):ph(F,lambda:(F.circle(0,-10,10,fill=BR,w=1.8),F.path('M-11 -12 C-12 -28 12 -28 11 -12 C5 -18 -5 -18 -11 -12 Z',fill='white',w=1.4),F.dot(-4,-9,1.5),F.dot(4,-9,1.5),F.path('M-4 -4 Q0 -1 4 -4',w=1.3),F.path('M-15 14 C-12 0 12 0 15 14 Z',fill='mgreen',w=1.6),F.circle(0,21,4.5,fill='red',w=1)))
def grp(F):[ (F.circle(a,b-14,9,fill=BR,w=2),F.path(f'M{a-15} {b+14} C{a-13} {b-8} {a+13} {b-8} {a+15} {b+14} Z',fill=c,w=2)) for a,b,c in((-24,-4,'mred'),(24,-4,'mblue'),(0,16,'mgreen'))]
grid(F,[('رِسَالَةٌ نَصِّيَّةٌ',txt),('رِسَالَةٌ صَوْتِيَّةٌ',voi),('الْبَرِيدُ الْإِلِكْتُرُونِيُّ',mail),('مُكَالَمَةُ فِيدْيُو',vid),('مَجْمُوعَةٌ',grp)],3,132,82,18)
fig('2-08',F,'Five tools for being in touch','Five boxes, read from the right, with Arabic words: a phone with a text message, a phone with a sound wave for a voice message, an envelope for e-mail; below a phone that shows a grandmother for a video call, and three persons for a group.')
# 2-09
F=Figure();R=[('ض ص ث ق ف غ ع ه خ ح ج د',0),('ش س ي ب ل ا ت ن م ك ط',8),('ئ ء ؤ ر لا ى ة و ز ظ',18)];k=31.4
for r,(s,o) in enumerate(R):
    for c,t in enumerate(s.split()):
        x=6+o+c*(k+1);y=4+r*40;F.rect(x,y,k-1,36,r=4,fill=Y if r==1 and t in 'يبت' else 'lgrey' if r==1 else 'white',sw=1.6);ar(F,x+k/2-.5,y+17,t,24)
F.rect(96,126,208,32,r=4,fill='white',sw=1.8);ar(F,200,141,'مَسَافَةٌ',22)
F.text(200,180,'middle row: grey and yellow',halo=False)
for q,t in enumerate('بيت'):x=340-q*44;F.rect(x-17,198,34,38,r=4,fill=Y,sw=1.8);ar(F,x,216,t,26)
F.arrow(228,217,192,217,w=2.4);F.rect(70,194,112,46,r=4,fill='white',sw=2.2);ar(F,126,216,'بيت',32);F.text(296,252,'press in this order',halo=False);F.text(126,252,'on the screen',halo=False)
fig('2-09',F,'The Arabic keyboard','Three rows of keys with Arabic letters and a long space key below. The middle row is shaded, and the keys for b, y and t are yellow. Below, the three letters of the word for house are pressed from right to left and stand joined on the screen.')
# 2-10
F=Figure();scr(F,214,4,306,284)
for q,(e,t) in enumerate((('1 to whom','إِلَى: الْمُعَلِّمَةِ مَرْيَمَ'),('2 subject','الْمَوْضُوعُ: الْوَاجِبُ'))):y=34+q*36;F.rect(70,y-16,288,32,fill='lblue' if q==0 else 'lgreen',sw=1.4);ar(F,352,y,t,23,anchor='end')
for y,t,c in((114,'صَبَاحُ الْخَيْرِ يَا أُسْتَاذَةُ.',0),(151,'هٰذَا وَاجِبِي فِي اللُّغَةِ الْعَرَبِيَّةِ.',0),(188,'الصُّورَةُ مَعَ الرِّسَالَةِ.',0)):ar(F,352,y,t,22,anchor='end')
ar(F,352,225,'شُكْرًا لَكِ.',22,anchor='end');ar(F,352,258,'بِلَالٌ',23,anchor='end');F.rect(76,226,74,36,r=6,fill='mgreen',sw=2);ar(F,113,243,'أَرْسِلْ',22)
for q,(e,y) in enumerate((('to\nwhom',34),('sub-\nject',70),('text',151),('name',258))):F.text(28,y,e,size=14,bold=True,halo=False);F.line(50,y,66,y,w=1.6)
fig('2-10',F,"Bilal's message on the screen",'A screen with a message in Arabic. Its four parts are named at the left: to whom, the teacher Maryam; subject, the homework; the text with a greeting; the name, Bilal. A green button says send.')
# 3-01
F=Figure();H=138
def p(i,t,s=21):x,y=panel(F,i,h=H);gl(F,x-88,x+88,y+108);ar(F,x,y+123,t,s);return x,y+108
x,y=p(0,'نَضَعُ الْقُمَامَةَ فِي السَّلَّةِ.',18);F.path(f'M{x-58} {y-42} L{x-14} {y-42} L{x-20} {y} L{x-52} {y} Z',fill='mgreen',w=2.4);[F.line(x+a,y-36,x+b,y-5,w=1.4) for a,b in((-46,-44),(-36,-36),(-26,-28))];kid(F,x+36,y,.86,False,'mblue',arms=((-38,-62),(20,-34)));F.path(f'M{x-6} {y-62} l10 -4 l6 8 l-6 9 l-11 -4 Z',fill='white',w=1.8)
x,y=p(1,'نَزْرَعُ الْأَشْجَارَ.',23);F.icon('tree',x-34,y-32,66);F.path(f'M{x-62} {y} C{x-50} {y-10} {x-18} {y-10} {x-6} {y} Z',fill=BR,w=2);kid(F,x+44,y,.86,True,'mred',arms=((-30,-46),(20,-34)));F.tool('watering can',x+10,y-44,34)
x,y=p(2,'نُسَاعِدُ الْجِيرَانَ.',23);woman(F,x-34,y,.9,'mgreen',scarf='white');kid(F,x+40,y,.8,False,'mblue',arms=((-34,-40),(20,-34)));F.tool('basket',x+6,y-24,38)
x,y=p(3,'الشَّارِعُ نَظِيفٌ.',23);F.path(f'M{x-88} {y-2} L{x-22} {y-58} L{x+22} {y-58} L{x+88} {y-2} Z',fill='mgrey',w=2);F.line(x,y-54,x,y-6,w=2.4,stroke='white',dash=True);F.icon('house',x+58,y-60,48);F.icon('tree',x-60,y-60,50)
fig('3-01',F,'What we do','Four pictures, read from right to left, each with an Arabic sentence. 1 We put the rubbish into the bin. 2 We plant trees. 3 We help the neighbours: a boy carries a basket for an old woman. 4 The street is clean.')
# 3-02
F=Figure();H=134
def p(i,t):x,y=panel(F,i,h=H);gl(F,x-88,x+88,y+106);ar(F,x,y+119,t,21);return x,y+106
def tom(F,L,y,k=16):[F.icon('tomato',a,y-k/2,k*1.3) for a in L]
x,y=p(0,'فِي يَوْمٍ مِنَ الْأَيَّامِ');woman(F,x+44,y,.9);kid(F,x-2,y,.74,False,'mblue',arms=((-28,-38),(20,-44)));F.tool('basket',x-32,y-16,38);F.icon('maize',x-68,y-34,68)
x,y=p(1,'فَجْأَةً!');F.icon('goat',x+24,y-30,76);F.tool('basket',x-36,y-20,46);tom(F,(x-64,x-12),y);F.text(x-36,y-66,'!',size=34,bold=True,color='red')
x,y=p(2,'ثُمَّ');kid(F,x+40,y,.8,False,'mblue',arms=((-44,-46),(20,-34)));F.rect(x-62,y-58,62,54,fill=BR,sw=2.4);[F.line(x-62,y-58+q*18,x,y-58+q*18,w=2) for q in(1,2)];F.line(x-62,y-4,x,y-58,w=2);F.line(x-66,y-66,x-66,y,w=5);F.line(x+4,y-66,x+4,y,w=5)
x,y=p(3,'فِي النِّهَايَةِ');woman(F,x+30,y,.9,arms=((-28,-60),(24,-34)));kid(F,x-34,y,.76,False,'mblue',arms=((-26,-62),(26,-62)))
fig('3-02',F,'The story of Adam and the goat','Four pictures, read from right to left, with the leading words in Arabic. 1 One day: Adam and his mother are on the farm with a basket. 2 Suddenly: a goat stands at the tomatoes. 3 Then: Adam shuts the gate. 4 At the end: mother and son laugh.')
# 3-03
F=Figure()
for i,(t,ic,nm) in enumerate((('يَوْمُ الْجُمُعَةِ','mosque','يُوسُفُ'),('يَوْمُ الْأَحَدِ','church','مَارِيَا'))):
    x,y=panel(F,i,2,232,num=False);F.rect(x-94,y,188,36,r=6,fill='lgreen' if i==0 else 'lblue',sw=1.6);ar(F,x,y+18,t,26);gl(F,x-88,x+88,y+198);F.icon(ic,x-34,y+114,118)
    if i==0:
        man(F,x+66,y+198,.86,'white',cap='white');kid(F,x+36,y+198,.72,False,'mblue')
        for a in(-62,-48):F.ellipse(x+a,y+193,5.5,9,rot=0,fill=BR,w=1.8)
    else:woman(F,x+70,y+198,.9,'mgreen',scarf='mred');kid(F,x+38,y+198,.72,True,'mred')
    ar(F,x+44,y+215,nm,23)
fig('3-03',F,'Two friends, two days','Two boxes. Right, Friday: Yusuf and his father before the mosque; a pair of shoes stands at the door. Left, Sunday: Mariya and her mother before the church.')
# 3-04
F=Figure();H=134
def p(i,t):x,y=panel(F,i,h=H);gl(F,x-88,x+88,y+106);ar(F,x,y+120,t,24);return x,y+106
x,y=p(0,'وَقَعَ');F.icon('tree',x-34,y-48,98);
with F.at(x+56,y+19,.8):F.line(-6,-29,-42,-27,w=5);F.line(-42,-27,-43,-35,w=4);F.line(4,-27,-34,-25,w=5);F.line(-34,-25,-35,-33,w=4)
kid(F,x+56,y+19,.8,False,'mblue','sad',arms=((-20,-44),(24,-28)),legs=())
def hasan(F,x,y,k=.76,m='smile',band=True):
    kid(F,x,y,k,False,'mblue',m,arms=(((-22,-46),(-4,-38)),(22,-34)))
    if band:
        with F.at(x,y,k):F.line(-20,-46,-6,-39,w=9,stroke='ink');F.line(-20,-46,-6,-39,w=6,stroke='white')
x,y=p(1,'الْمُسْتَشْفَى');F.icon('clinic',x-38,y-38,82);man(F,x+66,y,.84,'white',beard=False);hasan(F,x+28,y,.68,'sad',False)
x,y=p(2,'الْمُمَرِّضَةُ');kid(F,x-32,y,.9,True,'white',arms=((-20,-34),(36,-42)));F.path(f'M{x-43} {y-88} L{x-21} {y-88} L{x-24} {y-98} L{x-40} {y-98} Z',fill='white',w=2);F.line(x-32,y-96,x-32,y-90,w=2,stroke='red');F.line(x-35,y-93,x-29,y-93,w=2,stroke='red');hasan(F,x+34,y,.76,'sad')
x,y=p(3,'سَلَامَتَكَ!');hasan(F,x+50,y,.76);kid(F,x-14,y,.74,True,'mred',arms=((-20,-34),(28,-46)));kid(F,x-58,y,.74,False,'mgreen');F.icon('orange',x+14,y-38,24)
fig('3-04',F,'Hasan in the hospital','Four pictures, read from right to left, with Arabic words. 1 Hasan sits on the ground under a tree and looks sad. 2 He stands with his father before the hospital. 3 The nurse has cleaned the wound and put a bandage on his arm. 4 Two friends bring an orange and wish him well.')
# 3-05
F=Figure();F.path('M20 84 L200 6 L380 84 Z',fill='lred',w=2.6);ar(F,200,54,'قِصَّتِي',32)
C=[(210,86,'lblue','مَنْ؟','who?'),(40,86,'lgreen','مَتَى؟','when?'),(210,154,'white','أَيْنَ؟','where?'),(40,154,'#fbeebb','مَاذَا حَدَثَ؟','what happened?')]
for x,y,c,a,e in C:F.rect(x,y,150,64,fill=c,sw=2.2);ar(F,x+75,y+23,a,26);F.text(x+75,y+49,e,halo=False)
F.rect(40,222,320,60,fill='lgrey',sw=2.2);ar(F,270,251,'النِّهَايَةُ',28);F.text(130,252,'the end',size=15,halo=False)
fig('3-05',F,'The story house','A house as a plan for a story. In the roof stands in Arabic: my story. Four rooms ask: who, when, where, what happened. The ground floor is the end.')
# 3-06
F=Figure();H=134
def crack(F):F.path('M-24 -2 L-16 -10 L-12 2 L-4 -8 L-6 22 L-22 22 Z',fill='mblue',w=2.2);F.path('M6 22 L4 -4 L12 4 L18 -8 L24 0 L20 22 Z',fill='mblue',w=2.2);[F.path(f'M{a} {b} l9 -5 l2 9 Z',fill='mblue',w=1.6) for a,b in((-42,24),(30,24),(-4,-20))]
x,y=panel(F,0,h=H);gl(F,x-88,x+88,y+108);F.rect(x-74,y+56,52,7,fill=BR,sw=2);F.line(x-66,y+63,x-66,y+108,w=3);F.line(x-30,y+63,x-30,y+108,w=3);pic(F,cup,x-48,y+40,46);kid(F,x+50,y+108,.8,True,'mred',arms=((-28,-52),(24,-34)));F.icon('ball',x+4,y+46,24);ar(F,x,y+121,'الْكُرَةُ وَالْكُوبُ',21)
x,y=panel(F,1,h=H);gl(F,x-88,x+88,y+108);pic(F,crack,x-44,y+96,46);kid(F,x+36,y+108,.8,True,'mred','o');F.icon('ball',x-4,y+98,22);ar(F,x,y+121,'اِنْكَسَرَ الْكُوبُ.',22)
x,y=panel(F,2,h=H);gl(F,x-88,x+88,y+108);kid(F,x+44,y+108,.8,True,'mred','sad');F.ellipse(x-34,y+46,46,34,fill='white',w=1.8);F.circle(x+15,y+58,5,fill='white',w=1.6);F.circle(x+25,y+56,3,fill='white',w=1.4);pic(F,'cat',x-38,y+46,52);F.text(x-4,y+38,'?',size=22,bold=True,halo=False);ar(F,x,y+121,'هَلْ أَقُولُ "الْقِطَّةُ"؟',21)
x,y=panel(F,3,h=H);gl(F,x-88,x+88,y+108);kid(F,x+38,y+108,.8,True,'mred',arms=((-28,-46),(20,-34)));woman(F,x-36,y+108,.9,'mgreen',scarf='white',arms=((-22,-34),(32,-48)));pic(F,'heart',x+2,y+32,24);ar(F,x,y+121,'الصِّدْقُ',24)
fig('3-06',F,'Layla and the cup','Four pictures, read from right to left, with Arabic words. 1 Layla plays with a ball near a cup on a table. 2 The cup is broken. 3 Layla thinks: do I say, the cat? 4 Layla tells the truth, and the grandmother holds out her hand to her.')
# 3-07
def lion(F,x,y,k=1,eye='open',mouth='smile'):
    "looks to the left, feet at y"
    with F.at(x,y,k):
        F.path('M34 -36 C58 -40 56 -14 62 -10',w=3.4);F.ellipse(63,-8,6,5,fill='#a9744f',w=1.6)
        for a in(-18,-6,20,31):F.path(f'M{a-5} -26 L{a-4} 0 L{a+5} 0 L{a+5} -26 Z',fill=Y,w=1.8)
        F.ellipse(8,-34,32,16,fill=Y,w=2.2);head(F,-30,-48,1,eye,mouth)
def head(F,x,y,k,eye,mouth):
    with F.at(x,y,k):
        F.path('M'+' L'.join(f'{a:.1f} {b:.1f}' for q in range(24) for a,b in[pol(0,0,27 if q%2 else 22,q*15)])+' Z',fill='#a9744f',w=1.8);F.circle(0,0,16,fill=Y,w=2)
        if eye=='shut':F.path('M-10 -4 q3 3 6 0 M4 -4 q3 3 6 0',w=1.8)
        else:F.dot(-6,-4,2.2);F.dot(6,-4,2.2)
        F.path('M-4 3 L4 3 L0 7 Z',fill='ink',w=1);F.path('M-6 11 Q0 15 6 11' if mouth=='smile' else 'M-6 13 Q0 8 6 13',w=1.6)
def lying(F,x,y,k=1):
    with F.at(x,y,k):F.path('M44 -10 C62 -12 60 -2 72 -4',w=3.4);F.ellipse(73,-4,6,5,fill='#a9744f',w=1.6);F.path('M-20 0 C-24 -30 40 -38 48 -8 C50 0 46 0 40 0 Z',fill=Y,w=2.2);F.rect(-44,-9,34,9,r=4,fill=Y,sw=2);head(F,-28,-25,.95,'shut','smile')
def mouse(F,x,y,k=1,flip=False):
    "looks to the left"
    with F.at(x,y,k,0,flip):F.path('M12 -5 C26 -2 24 -14 34 -12',w=1.8);F.path('M-16 -5 C-12 -18 12 -20 14 0 L-10 0 C-14 0 -18 -2 -16 -5 Z',fill='mgrey',w=1.8);F.circle(-5,-14,5,fill='lred',w=1.6);F.dot(-10,-7,1.5);F.dot(-17,-5,1.8)
def net(F,x,y,w,h,cut=False):
    for a in range(0,w+h,16):
        F.line(x+max(0,a-h),y+min(a,h),x+min(a,w),y+max(0,a-w),w=1.5);F.line(x+w-max(0,a-h),y+min(a,h),x+w-min(a,w),y+max(0,a-w),w=1.5)
    F.rect(x,y,w,h,r=0,sw=2)
F=Figure();H=140
def p(i,t):x,y=panel(F,i,h=H);gl(F,x-88,x+88,y+112);ar(F,x,y+126,t,23);return x,y+112
x,y=p(0,'كَانَ الْأَسَدُ نَائِمًا.');F.icon('tree',x+56,y-40,72);lying(F,x-16,y,1);mouse(F,x+10,y-25,.9);F.text(x-62,y-62,'z z z',size=16,bold=True)
x,y=p(1,'أَمْسَكَ الْفَأْرَ.');lion(F,x+24,y,.95,mouth='sad');F.path(f'M{x-2} {y-26} C{x-14} {y-22} {x-26} {y-14} {x-34} {y-6}',w=9);F.path(f'M{x-2} {y-26} C{x-14} {y-22} {x-26} {y-14} {x-34} {y-6}',w=5.5,stroke=Y);mouse(F,x-52,y,1,True)
x,y=p(2,'وَقَعَ فِي شَبَكَةٍ.');lion(F,x+2,y-4,.95,mouth='sad');net(F,x-60,y-80,124,80)
x,y=p(3,'قَطَعَ الشَّبَكَةَ.');lion(F,x+24,y,.95);mouse(F,x-50,y,1.1,True);net(F,x-84,y-98,52,32);F.path(f'M{x-80} {y-36} l14 -8 m-4 14 l12 -14 m-2 16 l10 -12',w=1.6)
fig('3-07',F,'The lion and the mouse in four pictures','Four pictures, read from right to left, each with an Arabic sentence. 1 The lion sleeps under a tree and a mouse sits on his back. 2 The lion catches the mouse with his paw. 3 The lion stands behind the lines of a net. 4 The net is cut in pieces, and lion and mouse look at each other.')
# 3-08
F=Figure();F.path('M186 262 C194 220 192 190 186 150 L214 150 C208 190 206 220 214 262 Z',fill=BR,w=2.4);[F.path(d,w=4.5) for d in('M190 176 C150 170 120 160 104 142','M210 176 C250 170 280 160 296 142','M200 152 L200 60','M192 158 C160 120 120 90 104 70','M208 158 C240 120 280 90 296 70')]
for x,y,t,e in((200,40,'الصِّدْقُ','truthfulness'),(314,66,'الْأَمَانَةُ','honesty'),(86,66,'الْمُسَاعَدَةُ','help'),(320,148,'الِاحْتِرَامُ','respect'),(80,148,'الشَّجَاعَةُ','courage')):F.ellipse(x,y,72,31,fill='lgreen',w=2.2);ar(F,x,y-7,t,25);F.text(x,y+17,e,size=13 if len(e)>15 else 14,halo=False)
gl(F,40,360,262)
fig('3-08',F,'The tree of good qualities','A tree with five large leaves, each with an Arabic and an English word: truthfulness at the top, honesty, help, respect and courage.')
# 3-09
F=Figure();scr(F,200,4,300,196);ar(F,200,34,'الْأَسَدُ وَالْفَأْرُ',27);F.line(60,52,340,52,w=1.4);gl(F,70,330,122);lion(F,236,122,.95,mouth='sad');mouse(F,140,122,1.1,True)
for x,f in((90,'n'),(200,'l'),(310,'p')):F.circle(x,166,20,fill='lblue' if f!='l' else Y,w=2)
F.path('M100 166 L82 166 M90 157 L80 166 L90 175',w=3);F.path('M300 166 L318 166 M310 157 L320 166 L310 175',w=3);F.path('M192 162 L197 162 L204 155 L204 177 L197 170 L192 170 Z',fill='ink',w=1.4);F.arc(204,166,8,-50,50,w=2)
for x,t,e in((90,'التَّالِي','next'),(200,'اِسْتَمِعْ!','listen'),(310,'السَّابِقُ','previous')):F.line(x,186,x,224,w=1.2);ar(F,x,238,t,24);F.text(x,261,e,halo=False)
F.text(372,34,'title',halo=False);F.line(290,34,352,34,w=1.2)
fig('3-09',F,'A page of a digital story','A screen with the Arabic title the lion and the mouse and a picture of both. Three buttons below: at the left an arrow to the left for next, in the middle a loudspeaker for listen, at the right an arrow to the right for previous.')
# 3-10
F=Figure();F.rect(4,4,392,278,r=6,fill='none',sw=2.2);F.rect(110,8,180,34,r=6,fill=Y,sw=1.8);ar(F,200,25,'مَعْرِضُ الْقِصَصِ',24)
def tr(F):F.path('M-6 40 L-4 8 L4 8 L6 40 Z',fill=BR,w=2);[F.circle(a,b,16,fill='mgreen',w=2) for a,b in((-18,-2),(18,-2),(0,-20))]
def kb(F):F.rect(-44,-20,88,42,r=5,fill='white',sw=2.4);[F.rect(-39+q%6*13.4,-15+q//6*12,10,9,r=1.5,fill='lgrey',sw=1.2) for q in range(18)]
for (x,y,n,t,e,pp) in ((322,98,1,'أَنَا','about me','girl2'),(322,214,2,'ثَقَافَتُنَا','our culture','gown'),(78,214,3,'الصِّدْقُ','stories with a lesson',tr),(78,98,4,'قِصَّتِي','my own story','chair'),(200,222,5,'الْحَاسُوبُ','computer corner',kb)):
    w=116 if n!=5 else 108;F.rect(x-w/2,y-50,w,98,r=6,fill='white',sw=1.8);F.mark(x+w/2-13,y-38,n);pic(F,pp,x-6,y-20,46);ar(F,x,y+15,t,23);F.text(x,y+37,e if n!=3 else 'with a lesson',size=13,halo=False)
F.curvearrow([(200,150),(226,122),(252,104)],w=2.4);F.text(172,159,'entrance',halo=False);kid(F,186,148,.7,True,'mred');kid(F,156,148,.6,False,'mblue')
fig('3-10',F,'The plan of the fair','A plan with the Arabic title story fair and five stands: 1 about me, 2 our culture, 3 stories with a lesson, 4 my own story, 5 the computer corner. Two children stand in the middle, and an arrow leads to stand 1.')
ST.save()
