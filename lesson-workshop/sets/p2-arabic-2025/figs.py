"figures of p2-arabic-2025 (helpers: ../p1-arabic/adraw.py)"
import sys,math
sys.path.insert(0,'/work/ln/tmp/p1-arabic')
from adraw import *
from adraw import _pts,_along
ST=Set('p2-arabic-2025')
def fig(i,F,t,a,n=1):ST.add('p2-arabic-2025-'+i,n,F,t,a)
DG='٠١٢٣٤٥٦٧٨٩';ad=lambda n:''.join(DG[int(c)] for c in str(n))
def R(F,x,y,t,s=24,**k):ar(F,x,y,t,s,**k)
def box(F,x,y,w,h,**k):F.rect(x-w/2,y,w,h,r=6,fill='none',sw=1.5,**k)
# houses with numbers
def house(F,x,g,n,w=66):
    rows=[min(n,5)]+([n-5] if n>5 else []);up=34*len(rows)+6;top=g-50-up
    F.rect(x-w/2,top,w,g-top,fill='white',sw=2);F.path(f'M{x-w/2-5} {top} L{x} {top-26} L{x+w/2+5} {top} Z',fill='mred',w=2)
    for r,m in enumerate(rows):
        for j in range(m):
            k=11.6;F.rect(x+(j-(m-1)/2)*k-4,top+10+r*34,8,20,fill='mblue',sw=1.2)
    F.rect(x-19,g-46,38,46,fill=YE,sw=2);F.text(x,g-24,ad(n),size=29,halo=False);F.text(x,g+16,str(n),bold=True,size=16)
def street(a):
    F=Figure();G=190 if a>5 else 156;ground(F,4,396,G)
    for i in range(5):house(F,rtl(i,5),G,a+i)
    F.arrow(262,G+38,140,G+38,w=2.2);F.text(330,G+38,'begin here');return F
fig('1-05',street(1),'The street with the houses 1 to 5','Five houses in a row, read from right to left. The doors carry the Arabic figures one to five, and each house has as many windows as its number. Below each house stands the English figure.')
fig('1-08',street(6),'The street with the houses 6 to 10','Five houses in a row, read from right to left. The doors carry the Arabic figures six to ten. Each house has five windows in the upper row and one, two, three, four or five in the lower row.')
# strokes of the figures: start point, then the way of the pen; base line y=0, 60 high
NUM={1:'M-3 -60 L3 0',2:'M24 -62 C24 -42 -2 -42 -8 -62 L2 0',3:'M30 -62 C30 -44 14 -44 11 -60 C10 -44 -6 -44 -12 -62 L0 0',4:'M14 -60 C-16 -60 -18 -36 8 -35 C-24 -32 -22 2 18 0',5:'M0 -50 C-26 -40 -28 0 0 0 C28 0 26 -40 0 -50',
6:'M-16 -58 C-6 -52 2 -52 10 -58 L14 0',7:'M-20 -60 L0 0 L20 -60',8:'M-20 0 L0 -60 L20 0',9:'M12 -44 C12 -64 -16 -64 -16 -45 C-16 -28 10 -30 12 -44 L16 0'}
def pens(L):
    F=Figure();n=len(L);K=1.05
    F.line(4,96,396,96,w=1.6);F.line(4,96-62*K,396,96-62*K,w=1,stroke='grey',dash='6 5')
    for i,c in enumerate(L):
        x=rtl(i,n)
        if c==0:F.circle(x,70,5.5,fill=PALE,stroke='none');F.dot(x,70,3.4,'red')
        else:
            with F.at(x,96,K):
                d=NUM[c];F.path(d,w=10,stroke=PALE);F.path(d,w=1.6);Q=_pts(d);q,a=_along(Q,.995);a=_along(Q,.95)[1];F.head(q[0],q[1],a,9);F.dot(*Q[0],3.6,'red')
                if c not in(1,):q,a=_along(Q,.45);F.head(q[0],q[1],a,7)
        R(F,x,128,ad(c),30);F.text(x,156,str(c),bold=True,size=16)
    return F
fig('1-05',pens((1,2,3,4,5)),'How to write 1 to 5','The Arabic figures one to five from right to left, pale and large on a line. A red dot shows the start and arrows show the way of the pen. Below them the printed figure and the English figure.',2)
fig('1-08',pens((6,7,8,9,0)),'How to write 6 to 9 and zero','The Arabic figures six to nine and zero from right to left, pale and large on a line. A red dot shows the start and arrows show the way of the pen; zero is only a dot. Below them the printed figure and the English figure.',2)
# 2-01
F=Figure()
for i,(t,t2,e,m) in enumerate((('سَعِيدٌ','سَعِيدَةٌ','happy','h'),('حَزِينٌ','حَزِينَةٌ','sad','s'),('مُتْعَبٌ','مُتْعَبَةٌ','tired','t'))):
    x=rtl(i,3);box(F,x,6,124,212);y=62;F.circle(x,y,40,fill=('mblue' if False else '#f7e2a8'),w=2.2)
    if m=='t':
        for s in(-1,1):F.line(x+s*22,y-6,x+s*8,y-6,w=2.6);F.path(f'M{x+s*22} {y-1} Q{x+s*15} {y+4} {x+s*8} {y-1}',w=1.6)
        F.ellipse(x,y+17,9,12,fill='mred',w=2);F.text(x+50,20,'z',size=18,bold=True);F.text(x+40,34,'z',size=14,bold=True)
    else:
        for s in(-1,1):F.dot(x+s*14,y-8,3.6)
        F.path(f'M{x-18} {y+10} Q{x} {y+32} {x+18} {y+10}' if m=='h' else f'M{x-16} {y+24} Q{x} {y+6} {x+16} {y+24}',w=2.6)
        if m=='s':F.path(f'M{x-16} {y} C{x-22} {y+10} {x-10} {y+10} {x-16} {y} Z',fill='mblue',w=1.4)
    F.text(x,122,e,bold=True,size=16);R(F,x,152,t,28);R(F,x,190,t2,28)
fig('2-01',F,'Three faces: happy, sad, tired','Three faces from right to left: a smiling face, a sad face with a tear and a face that yawns with closed eyes. Below each stand the English word and the Arabic word for a boy and for a girl.')
# 2-02
@new('grapes')
def _(F):
    F.path('M0 -30 C2 -40 8 -44 12 -46',w=3.4);F.path('M2 -32 C16 -50 38 -40 34 -26 C22 -18 10 -22 2 -32 Z',fill='mgreen',w=2)
    for r,n in enumerate((4,3,2,1)):[F.circle((j-(n-1)/2)*18,-18+r*17,10,fill='mred' if True else '',w=1.8) for j in range(n)]
@new('earp')
def _(F):F.icon('ear',0,0,100)
F=Figure()
for i,(p,t,Q) in enumerate((('pencil','قَلَمٌ',('قَ','لَ','مٌ')),('grapes','عِنَبٌ',('عِ','نَ','بٌ')),('earp','أُذُنٌ',('أُ','ذُ','نٌ')),('monkey','قِرْدٌ',('قِ','رْ','دٌ')))):
    y=6+i*82;F.rect(4,y,392,76,r=6,fill='none',sw=1.4);pic(F,p,358,y+38,58);R(F,264,y+36,t,34);F.line(210,y+10,210,y+66,w=1.2,stroke='grey')
    for j,q in enumerate(Q):
        x=172-j*58;z=q=='رْ';F.rect(x-25,y+10,50,54,r=5,fill='mblue' if z else 'white',sw=2.6 if z else 1.6);R(F,x,y+36,q,30)
fig('2-02',F,'Four words and their signs','Four rows with a picture, the Arabic word and its letters one by one with their signs: pencil, grapes, ear, monkey. In the last row the letter rā stands in a blue box; it carries the ring and rests.')
# 2-05
F=Figure()
def chain(F,x1,y):
    F.path(f'M{x1+6} {y} L{x1-136} {y}',w=1.8)
    for j in range(10):F.circle(x1-j*14.4,y,6.6,fill='mblue',w=1.5)
for i,(t,o) in enumerate(((1,1),(1,3),(1,6),(1,9),(2,0))):
    y=6+i*58;F.rect(4,y,392,52,r=6,fill='none',sw=1.4);n=10*t+o;F.rect(330,y+5,58,42,r=5,fill='lblue',sw=1.5);F.text(359,y+27,ad(n),size=30,halo=False);F.text(26,y+27,str(n),bold=True,size=17)
    X=66+129.6;chain(F,X,y+(26 if t==1 else 15))
    if t==2:chain(F,X,y+37)
    for j in range(o):F.circle(222+(j%5)*18,y+(26 if o<6 else 16+(j//5)*20),7,fill='mred',w=1.5)
fig('2-05',F,'Chains of ten and single beads','Five rows. At the right the Arabic figures eleven, thirteen, sixteen, nineteen and twenty. Beside them the beads: a chain of ten blue beads at the left and one, three, six or nine single red beads at the right of it; for twenty two chains and no single bead.')
# 2-08
@new('mountain')
def _(F):F.path('M-46 36 L-14 -26 L4 6 L16 -14 L46 36 Z',fill='lgrey',w=2.4);F.path('M-24 -6 L-14 -26 L-4 -8 L-10 -12 L-16 -4 L-19 -10 Z',fill='white',w=1.8)
@new('moon')
def _(F):F.path('M10 -40 C-30 -34 -34 30 8 40 C-10 22 -12 -20 10 -40 Z',fill=YE);[F.dot(x,y,2.4) for x,y in((26,-20),(34,10),(18,24))]
@new('dates')
def _(F):
    F.path('M-34 -36 C-10 -30 10 -26 30 -38',w=3)
    for x,y in((-22,-8),(0,-2),(22,-8),(-10,20),(12,20)):F.line(x,y-14,x*.8,-31,w=1.8);F.ellipse(x,y,8,14,fill='#b9794f',w=1.8)
F=Figure()
for i,(p,L,t) in enumerate((('moon','قمر','قَمَرٌ'),('mountain','جبل','جَبَلٌ'),('dates','تمر','تَمْرٌ'),('boy','ولد','وَلَدٌ'))):
    y=6+i*80;F.rect(4,y,392,74,r=6,fill='none',sw=1.4);pic(F,p,40,y+37,56)
    for j,c in enumerate(L):
        x=364-j*52;F.rect(x-22,y+12,44,48,r=5,fill='lblue',sw=1.7);R(F,x,y+34,c,31)
    F.arrow(224,y+37,196,y+37,w=2.4);R(F,136,y+36,t,35)
fig('2-08',F,'Three letters make a word','Four rows, read from right to left: three letter cards, an arrow, the joined word with its signs and a picture: moon, mountain, dates, boy.')
# 2-09
F=Figure()
for r,(a,b) in enumerate(((['إِلَى أَيْنَ تَذْهَبِينَ','يَا مَرْيَمُ؟'],['أَذْهَبُ إِلَى السُّوقِ.']),(['مَتَى نَلْعَبُ؟'],['نَلْعَبُ فِي الْمَسَاءِ.']))):
    y=4+r*(196);h=64 if r==0 else 42;G=y+h+126;ground(F,14,386,G)
    kid(F,330,G,.92,False,'mblue',arms=((-26,-54),(18,-34)));kid(F,70,G,.92,True,'mred',arms=((-18,-34),(26,-54)))
    balloon(F,298,y+h/2+4,176,h,a,326,y+h+20,22);balloon(F,102,y+h/2+4,176,42 if r else h,b,74,y+h+20,22)
    F.mark(388,y+10,2*r+1);F.mark(12,y+10,2*r+2)
    if r==0:pic(F,'basket',108,G-22,44);F.arrow(180,G-40,226,G-40,w=2.2) if False else None
F.text(330,G+16,'Musa',bold=True);F.text(70,G+16,'Maryam',bold=True)
fig('2-09',F,'Musa and Maryam meet on the way','Two rows with four balloons. 1 Musa asks where Maryam is going. 2 Maryam, with a basket, is going to the market. 3 Musa asks when they play. 4 Maryam says that they play in the evening.')
# 2-10
F=Figure()
S3=(('دُخُولٌ','entrance'),('خُرُوجٌ','exit'),('قِفْ','stop'),('سُوقٌ','a market'),('مَكْتَبَةٌ','a library'))
for i,(t,e) in enumerate(S3):
    x=rtl(i,3) if i<3 else rtl(i-3,2);y=8 if i<3 else 160;w=116 if i<3 else 170
    if i==2:
        q=[pol(x,y+52,54,22.5+45*k) for k in range(8)];F.polygon(q,fill='red',w=2.4);F.polygon([pol(x,y+52,47,22.5+45*k) for k in range(8)],fill='white',w=1.2);R(F,x,y+50,t,40)
    elif i<2:
        F.rect(x-w/2,y+8,w,88,r=6,fill='lblue',sw=2.4);R(F,x,y+34,t,32)
        F.rect(x-46,y+58,26,32,fill='white',sw=1.8);F.arrow(*((x+34,y+74,x-28,y+74) if i==0 else (x-32,y+74,x+34,y+74)),w=3)
    else:
        F.rect(x-w/2,y,w,48,r=6,fill='lblue',sw=2.2);R(F,x,y+23,t,31)
        if i==3:
            for d,c in((-44,'tomato'),(0,'orange'),(44,'banana')):pic(F,c,x+d,y+76,34)
            F.line(x-74,y+96,x+74,y+96,w=3)
        else:
            [F.rect(x-54+j*16,y+58+(j%3)*4,12,38-(j%3)*4,fill=('mred','mblue')[j%2],sw=1.6) for j in range(7)];F.line(x-66,y+97,x+66,y+97,w=3)
    F.text(x,y+(120 if i<3 else 114),e,bold=True,size=16)
fig('2-10',F,'Five signs','Five signs, read from right to left. Above: entrance with an arrow into a door, exit with an arrow out of a door, and a sign with eight corners that says stop. Below: market with fruit on a stall and library with books on a shelf.')
# 3-01
@new('leafp')
def _(F):F.path('M-40 26 C-36 -22 6 -40 42 -32 C40 6 8 36 -40 26 Z',fill='mgreen');F.path('M-48 34 L36 -26 M-16 10 L-18 -12 M4 -4 L2 -24 M-6 2 L18 6',w=1.8)
@new('ravenp')
def _(F):
    F.path('M-46 20 C-30 4 -22 -14 4 -20 C6 -36 30 -36 32 -20 L48 -14 L32 -11 C30 12 10 24 -10 22 C-22 22 -34 18 -46 20 Z',fill='#3a3a3a');F.dot(24,-23,2.6,'white');F.path('M-20 12 C-10 14 4 8 8 -6',w=1.8,stroke='white');F.path('M0 21 L-2 40 L-10 42 M-2 40 L6 42 M10 18 L12 40 L4 42 M12 40 L20 42',w=2.4)
@new('dovew')
def _(F):F.path('M-46 14 C-30 6 -20 -6 0 -10 C4 -30 28 -32 32 -16 L44 -12 L32 -7 C30 12 14 22 -8 20 C-22 20 -34 16 -46 14 Z',fill='white');F.dot(22,-18,2.4);F.path('M-26 10 C-20 -6 -2 -8 8 -2 C4 10 -12 14 -26 10 Z',fill='white',w=2);F.path('M-2 20 L-2 34 L-8 36 M8 18 L8 34 L2 36',w=2.4)
@new('ballr')
def _(F):F.circle(0,0,36,fill='mred');F.path('M-36 0 C-14 12 14 12 36 0 M0 -36 C12 -14 12 14 0 36',w=1.8)
F=Figure()
for i,(p,t,e) in enumerate((('banana','الْمَوْزُ أَصْفَرُ.','yellow'),('ravenp','الْغُرَابُ أَسْوَدُ.','black'),('leafp','الْوَرَقَةُ خَضْرَاءُ.','green'),('dovew','الْحَمَامَةُ بَيْضَاءُ.','white'),('ballr','الْكُرَةُ حَمْرَاءُ.','red'))):
    y=6+i*70;F.rect(4,y,392,64,r=6,fill='none',sw=1.4);pic(F,p,352,y+32,54);R(F,206,y+31,t,28);F.text(48,y+32,e,bold=True,size=16)
fig('3-01',F,'Five things and their colours','Five rows with a picture, an Arabic sentence and the colour in English: the bananas are yellow, the crow is black, the leaf is green, the dove is white, the ball is red.')
# 3-02
F=Figure();y=50
F.rect(56,y,288,116,fill=YE,sw=2.6)
for k in range(4):F.rect(76+k*50,y+14,38,38,fill='mblue',sw=2)
F.rect(290,y+14,40,90,fill='white',sw=2)
for x in(118,244):F.circle(x,y+118,27,fill='lgrey',w=2.6)
F.line(84,y,84,y-46,w=3);F.polygon([(84,y-46),(84,y-16),(126,y-31)],fill='mred');ground(F,10,390,y+146)
for i,(t,e) in enumerate((('مُسْتَطِيلٌ','rectangle'),('مُرَبَّعٌ','square'),('دَائِرَةٌ','circle'),('مُثَلَّثٌ','triangle'))):
    x=rtl(i,4);Y0=y+182;box(F,x,Y0-18,92,112)
    if i==0:F.rect(x-28,Y0-7,56,28,fill=YE,sw=2)
    if i==1:F.rect(x-15,Y0-8,30,30,fill='mblue',sw=2)
    if i==2:F.circle(x,Y0+7,16,fill='lgrey',w=2)
    if i==3:F.polygon([(x-18,Y0+21),(x+18,Y0+21),(x,Y0-10)],fill='mred')
    R(F,x,Y0+44,t,21);F.text(x,Y0+76,e,bold=True)
fig('3-02',F,'A bus of shapes','A bus built of shapes: a large rectangle as body and another one as door, four square windows, two circles as wheels and a triangle as flag. Below, the four shapes from right to left with their Arabic and English names.')
# 3-03
F=Figure();MISS=(7,14,23,28,36,41,45);c=39
for n in range(1,51):
    x=395-((n-1)%10+1)*c;yy=6+(n-1)//10*46;F.rect(x,yy,c,46,fill='lblue' if n%10==0 else 'white',sw=1.5)
    if n not in MISS:F.text(x+c/2,yy+24,ad(n),size=25,halo=False)
fig('3-03',F,'The board of fifty','A board with five rows of ten boxes. The Arabic figures run from one at the top right to fifty at the bottom left. Seven boxes are empty. The last column at the left shows ten, twenty, thirty, forty and fifty.')
# 3-04
F=Figure()
def road(F,x,y,w):
    F.polygon([(x-w*.5,y+36),(x+w*.5,y+36),(x+w*.32,y-36),(x-w*.32,y-36)],fill='lgrey');[F.line(x,y+30-j*24,x,y+18-j*24,w=2.4,stroke='ink') for j in range(3)] if w>60 else None
for i,(t,e) in enumerate((('الْحَبْلُ طَوِيلٌ.','long'),('الْقَلَمُ قَصِيرٌ.','short'),('الطَّرِيقُ وَاسِعٌ.','wide'),('الطَّرِيقُ ضَيِّقٌ.','narrow'))):
    x=rtl(i%2,2);y=6+(i//2)*152;box(F,x,y,188,146);m=y+48
    if i==0:F.path(f'M{x-82} {m+10} C{x-60} {m-26} {x-40} {m+36} {x-14} {m+4} C{x+8} {m-26} {x+30} {m+34} {x+52} {m+4} C{x+62} {m-10} {x+74} {m-8} {x+82} {m+2}',w=6,stroke='ink');F.path(f'M{x-82} {m+10} C{x-60} {m-26} {x-40} {m+36} {x-14} {m+4} C{x+8} {m-26} {x+30} {m+34} {x+52} {m+4} C{x+62} {m-10} {x+74} {m-8} {x+82} {m+2}',w=3,stroke=YE)
    if i==1:F.rect(x-18,m-7,26,14,fill=YE);F.polygon([(x+8,m-7),(x+24,m),(x+8,m+7)],fill='white');F.rect(x-27,m-7,9,14,fill='mred')
    if i==2:road(F,x,m,150)
    if i==3:road(F,x,m,30)
    if i>1:[F.path(f'M{x+s*(84 if i==2 else 32)} {m+34} L{x+s*(84 if i==2 else 32)} {m+18}',w=3) or F.circle(x+s*(84 if i==2 else 32),m+8,9,fill='mgreen',w=1.6) for s in(-1,1)]
    R(F,x,y+108,t,26);F.text(x,y+133,e,bold=True,size=16)
fig('3-04',F,'Long, short, wide, narrow','Four pictures from right to left with Arabic sentences: a long rope, a short pencil, a wide road, a narrow road between trees.')
# 3-05
F=Figure();G=214;ground(F,20,380,G)
F.line(200,G,200,40,w=6);F.polygon([(170,G),(230,G),(200,G-26)],fill='lgrey')
a=14;A1=(200+120*math.cos(math.radians(a)),46+120*math.sin(math.radians(a)));A2=(200-120*math.cos(math.radians(a)),46-120*math.sin(math.radians(a)))
F.line(*A2,*A1,w=6);F.dot(200,46,5)
def pan(x,y):F.path(f'M{x} {y} L{x-44} {y+62} M{x} {y} L{x+44} {y+62}',w=1.8);F.path(f'M{x-48} {y+62} C{x-36} {y+80} {x+36} {y+80} {x+48} {y+62} Z',fill='mblue',w=2)
pan(*A1);pan(*A2)
x,y=A1;F.path(f'M{x-20} {y+62} C{x-26} {y+46} {x-10} {y+36} {x+4} {y+38} C{x+20} {y+40} {x+24} {y+52} {x+19} {y+62} Z',fill='grey',w=2.2)
x,y=A2;F.path(f'M{x-34} {y+20} L{x+34} {y+20} L{x+26} {y+62} L{x-26} {y+62} Z',fill=YE,w=2.2);F.line(x-31,y+34,x+31,y+34,w=1.6);F.line(x-28,y+48,x+28,y+48,w=1.6);[F.line(x+d,y+20,x+d*.78,y+62,w=1.4) for d in(-17,0,17)]
F.text(A1[0],G+18,'heavy: down',bold=True,size=16);F.text(A2[0],G+18,'light: up',bold=True,size=16);R(F,302,G+50,'الْحَجَرُ صَغِيرٌ وَثَقِيلٌ.',22);R(F,100,G+50,'السَّلَّةُ كَبِيرَةٌ وَخَفِيفَةٌ.',22)
fig('3-05',F,'Small and heavy, big and light','A balance. At the right a small stone pulls its side down; at the left a big empty basket hangs high. Below each side stands the Arabic sentence.')
# 3-06
F=Figure()
for i,(t,e) in enumerate((('كُرَةُ الْقَدَمِ','football'),('لُعْبَةُ الْحَبْلِ','rope game'),('سِبَاقٌ','a race'))):
    x=rtl(i,3);box(F,x,6,126,214);g=152;ground(F,x-58,x+58,g)
    if i==0:kid(F,x+26,g,.9,False,'mblue',arms=((-26,-50),(24,-48)));F.circle(x-34,g-13,13,fill='white',w=2);F.polygon([pol(x-34,g-13,5.5,90+72*k) for k in range(5)],fill='ink');F.path(f'M{x-12} {g-22} L{x-20} {g-18} M{x-10} {g-12} L{x-18} {g-11}',w=1.8)
    if i==1:
        kid(F,x,g-16,.86,True,'mred',arms=((-28,-42),(28,-42)));F.path(f'M{x-25} {g-52} C{x-74} {g-30} {x-44} {g-3} {x} {g-4} C{x+44} {g-3} {x+74} {g-30} {x+25} {g-52}',w=2.6,stroke='blue')
    if i==2:
        kid(F,x+34,g,.74,False,'mgreen',arms=((-24,-48),(20,-26)));kid(F,x-8,g,.74,True,YE,arms=((-24,-48),(20,-26)));F.line(x-48,g,x-48,g-104,w=3);F.polygon([(x-48,g-104),(x-20,g-95),(x-48,g-86)],fill='mred')
    R(F,x,178,t,24);F.text(x,206,e,bold=True,size=16)
fig('3-06',F,'Three games','Three pictures from right to left: a boy with a football, a girl who jumps over a rope, and two children who run to a flag. Below each stands the Arabic and the English name of the game.')
# 3-07
F=Figure()
H4=(('people',(('boy','مُوسَى'),('girlp','مَرْيَمُ'))),('animals',(('lion','أَسَدٌ'),('hen','دَجَاجَةٌ'))),('things',(('book','كِتَابٌ'),('key','مِفْتَاحٌ'))),('places',(('school','مَدْرَسَةٌ'),('market','سُوقٌ'))))
for i,(n,L) in enumerate(H4):
    x=rtl(i%2,2);y=46+(i//2)*178;F.path(f'M{x-97} {y} L{x} {y-42} L{x+97} {y} Z',fill=('mred','mblue','mblue','mred')[i],w=2);F.text(x,y-15,n,bold=True,halo=False,size=16);F.rect(x-90,y,180,120,fill='white',sw=2)
    for j,(p,t) in enumerate(L):X=x+44-j*88;pic(F,p,X,y+42,62);R(F,X,y+96,t,25)
fig('3-07',F,'Four houses of names','Four houses, read from right to left. People: Musa and Maryam. Animals: a lion and a hen. Things: a book and a key. Places: a school and a market. Each picture has its Arabic name.')
# 3-08
F=Figure()
def act(i,x,g):
    if i==0:kid(F,x+10,g,.84,False,'mblue',arms=((-20,-64),(16,-34)),mouth='laugh');pic(F,'bread',x-24,g-62,30)
    if i==1:kid(F,x+30,g,.84,False,'mgreen',arms=((-28,-50),(16,-34)));F.rect(x-78,g-96,72,54,fill='white',sw=2.4);R(F,x-44,g-74,'بَابٌ',24);F.line(x+2,g-46,x-8,g-54,w=4);F.line(x-70,g-42,x-76,g,w=3);F.line(x-16,g-42,x-10,g,w=3)
    if i==2:kid(F,x+40,g,.84,False,YE,arms=((-20,-44),(20,-44)));F.arrow(x+14,g-26,x-24,g-26,w=2.4);F.icon('house',x-56,g-32,64)
    if i==3:kid(F,x+30,g,.84,False,'mred',arms=((-26,-76),(18,-34)));pic(F,'ballr',x-34,g-76,34);F.path(f'M{x-10} {g-98} C{x-18} {g-108} {x-26} {g-106} {x-30} {g-102}',w=1.6)
for i,(t,e) in enumerate((('أَكَلَ','he ate'),('كَتَبَ','he wrote'),('ذَهَبَ','he went'),('لَعِبَ','he played'))):
    x=rtl(i%2,2);y=6+(i//2)*182;box(F,x,y,188,176);g=y+118;ground(F,x-86,x+86,g);act(i,x,g);R(F,x+34,y+148,t,32);F.text(x-46,y+148,e,bold=True,size=16)
fig('3-08',F,'Four doing words','Four pictures from right to left: a boy eats bread, a boy writes on a board, a boy goes to a house, a boy plays with a ball. Below each stands the Arabic doing word and its meaning.')
# 3-09
F=Figure()
def bask(x,g,w=56,h=34):F.path(f'M{x-w/2} {g-h} L{x+w/2} {g-h} L{x+w/2-8} {g} L{x-w/2+8} {g} Z',fill=YE,w=2.2);[F.line(x-w/2+3+k*2,g-h+10+k*11,x+w/2-3-k*2,g-h+10+k*11,w=1.5) for k in(0,1)];[F.line(x+d,g-h,x+d*.75,g,w=1.3) for d in(-14,0,14)]
def chairp(x,g,s=1):F.rect(x-22,g-38,44,7,fill='mred',sw=2);F.line(x-19,g-31,x-19,g,w=3.4);F.line(x+19,g-31,x+19,g,w=3.4);F.rect(x+15 if s>0 else x-22,g-82,7,44,fill='mred',sw=2)
def bl(x,y):F.circle(x,y,13,fill='mblue',w=2);F.path(f'M{x-13} {y} Q{x} {y+7} {x+13} {y}',w=1.4)
for i,(t,s,e) in enumerate((('فِي','الْكُرَةُ فِي السَّلَّةِ.','in'),('عَلَى','الْكُرَةُ عَلَى الْكُرْسِيِّ.','on'))):
    x=rtl(i,2);box(F,x,6,188,176);g=118;ground(F,x-84,x+84,g)
    if i==0:bl(x-28,g-38);bask(x-28,g)
    else:chairp(x-28,g);bl(x-32,g-51)
    R(F,x+52,58,t,34);F.text(x+52,92,e,bold=True,size=17);R(F,x,154,s,20)
box(F,200,190,384,150);g=296;ground(F,16,384,g);bask(320,g);chairp(104,g,-1);bl(200,g-92);F.arrow(300,g-44,218,g-86,w=2.2);F.arrow(182,g-86,116,g-44,w=2.2)
R(F,354,g-62,'مِنْ',30);F.text(354,g-86,'from',bold=True,size=16);R(F,42,g-62,'إِلَى',30);F.text(42,g-86,'to',bold=True,size=16);R(F,200,g+24,'مِنَ السَّلَّةِ إِلَى الْكُرْسِيِّ',23)
fig('3-09',F,'The ball and the small words','Above right: the ball is in the basket. Above left: the ball is on the chair. Below: the ball flies from the basket at the right to the chair at the left; the words for from and to stand beside them.')
# 3-10
F=Figure();y=70
W=(('ذَهَبَ','فِعْلٌ','doing word','mred'),('مُوسَى','اِسْمٌ','name word','mblue'),('إِلَى','حَرْفٌ','joining word','mgreen'),('السُّوقِ','اِسْمٌ','name word','mblue'))
for i,(t,k,e,c) in enumerate(W):
    x=rtl(i,4);F.rect(x-43,y,86,62,r=5,fill='white',sw=2.4);R(F,x,y+29,t,28);F.rect(x-43,y+62,86,7,fill=c,sw=1.6)
    for d in(-24,24):F.circle(x+d,y+78,11,fill='lgrey',w=2.2)
    if i<3:F.line(x-43,y+64,x-55,y+64,w=4)
    R(F,x,y+112,k,25);F.text(x,y+138,e,bold=True,size=14)
x=rtl(0,4);F.rect(x+14,y-34,20,34,fill='mred',sw=2);[F.circle(x+26-d*14,y-46-d*9,7+d*2,fill='white',w=1.6) for d in range(3)]
F.line(4,y+90,396,y+90,w=2);F.arrow(250,y-26,120,y-26,w=2.2);F.text(185,y-42,'read this way')
fig('3-10',F,'The word train','A train with four wagons, read from right to left: he went, Musa, to, the market. Under each wagon stands the kind of word: doing word, name word, joining word, name word.')
ST.save()
