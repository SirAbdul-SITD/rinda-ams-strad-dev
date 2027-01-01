"p1-igbo-2025: can run again and again. New lessons: t.txt"
import sys;sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln/tmp/p1-igbo-2025','/work/ln','/work/ln/tmp/p1-igbo']
from pix import *
from ig25 import Iset,nfc
Y=Iset('p1-igbo')
for o,t,w,*c in(('1-01',1,1,11),('1-02',1,2,8),('1-03',1,3,7),('1-04',1,4,0),('1-05',1,6,12),('1-06',1,10,9),('1-08',1,11,9),('1-10',2,1,12),('2-01',2,2,8),('2-02',2,3,9),('2-04',2,4,5),('2-05',2,5,9),('2-08',2,7,9),('3-02',2,9,9),('2-10',2,10,12),('3-07',3,2,5),('3-06',3,3,9)):Y.keep(o,t,w,*c)
Y.adapt('1-07',1,8,[3],{'previous_knowledge':'Pupils know "Nke a bụ ...", the numbers from otu to ise and the command Bilie.'})
Y.adapt('3-04',3,1,[9],{'presentation':[('They wait for us in Primary 2.','We learn them later this term.')]})
Y.adapt('3-10',3,10,[9,7],{'previous_knowledge':'Pupils know the 36 letters, read short words and can speak about themselves.',
 'introduction':'Lay out things from the year on a table: the paper sun, a bottle top, a paper ten-naira note, a letter card, a red tomato. A pupil takes one and tells or shows what we did with it. "Today we put the year into a book!"',
 'conclusion':'Say the rhyme "Nke a bụ isi m" together one last time, with all its movements. Every pupil takes the book home: "Ka ọ dị! See you in Primary 2!"',
 'evaluation':[('with a word, a song or a movement','with a word, a picture or a movement')]})
Y.text('/work/ln/tmp/p1-igbo-2025/t.txt')
def box(F,x,y,w,h,f='white'):F.rect(x,y,w,h,r=6,fill=f,sw=1.6)
# 1-05 school and rules
F=Figure()
for i,(a,b) in enumerate((('Bịa n\'oge!','Come on time!'),('Gee ntị!','Listen!'),('Tụtụrụ ihe mkpofu!','Pick up the rubbish!'))):
    x=4+i*133;box(F,x,6,126,168);F.line(x+6,166,x+120,166,stroke='grey',w=1.4);T(F,x+63,192,a,bold=True,size=14);F.text(x+63,211,b,size=13)
F.rect(66,98,50,68,fill='lred',sw=2);F.path('M60 98 L91 74 L122 98 Z',fill='mred');F.rect(83,126,17,40,fill='grey')
F.circle(36,40,22,fill='white',w=2.4);F.line(36,40,36,26,w=2.4);F.line(36,40,24,48,w=3)
kid(F,34,166,.72,False,'mblue',arms=((-14,-34),(16,-38)),legs=((-13,0),(14,0)))
stick6(F,200,166,1.2,'listen',True,'mred')
kid(F,300,166,.85,False,'mblue',arms=((14,-20),(30,-6)),lean=14);F.polygon([(326,166),(330,154),(342,158),(340,166)],fill='white',w=1.6)
pic(F,'bin',374,134,56)
Y.fig('1-05',F,'Iwu atọ (three rules of our school)','Three pictures. A child walks to the school and a clock hangs above: Bịa n\'oge! A child holds a hand behind the ear: Gee ntị! A child bends down for paper beside a rubbish bin: Tụtụrụ ihe mkpofu!')
# 1-07 book
F=Figure()
F.path('M28 40 L128 40 L128 180 L28 180 Z',fill='mblue',w=2.4);F.path('M28 40 L20 46 L20 186 L28 180 M20 186 L120 186 L128 180',w=1.8);F.rect(40,54,76,26,fill='white',sw=1.6);T(F,78,67,'Ewu m',bold=True,halo=False);F.icon('goat',78,126,70)
F.path('M196 60 C224 44 260 46 288 60 L288 180 C260 166 224 166 196 180 Z',fill='white',w=2);F.path('M288 60 C316 46 352 44 380 60 L380 180 C352 166 316 166 288 180 Z',fill='white',w=2)
F.icon('tree',240,108,82)
for y in(84,100,116,132,148):F.line(304,y,364,y,w=2,stroke='grey')
for t,px,py,tx,ty in(('mkpuchi\n(cover)',60,178,74,214),('eserese\n(picture)',240,140,222,214),('peeji\n(page)',346,166,346,214)):F.label(nfc(t),px,py,tx,ty)
T(F,78,20,'closed',size=14);T(F,288,20,'open',size=14)
Y.fig('1-07',F,'Akụkụ akwụkwọ (the parts of a book)','Left a closed book with a name and a goat on the cover: mkpuchi, cover. Right the same book open: a tree, eserese, picture, and lines of writing on a page: peeji, page.')
# 1-09 exercise book
F=Figure();F.rect(50,34,300,186,r=4,fill='white',sw=2.4)
for i in range(4):F.line(64,84+i*40,336,84+i*40,stroke='blue',w=1.6)
for i in range(3):
    y=68+i*40;F.arrow(86,y,326,y,w=3,stroke='green',size=10)
    if i<2:F.polyline([(332,y+4),(332,y+25),(70,y+25),(70,y+34)],stroke='grey',w=1.6,dash=True)
F.circle(72,68,9,fill='red',w=1.6)
T(F,70,16,'aka ekpe (left)',bold=True,size=15);T(F,330,16,'aka nri (right)',bold=True,size=15)
T(F,200,238,'We begin at the red dot.',size=14)
Y.fig('1-09',F,'Ebe odide na-amalite (where writing begins)','A page of an exercise book with lines. A red dot stands at the left end of the first line. Green arrows go from aka ekpe, left, to aka nri, right. Broken lines lead from the end of a line back to the left end of the next line.')
# 2-06 colours
F=Figure()
L=[('nzu','ọcha','white','white'),('unyi','oji','black','#333333'),('tomato','ọbara ọbara','red','#e2402f'),('mango','edo edo','yellow','#f7d21e'),('leaf','ndụ ndụ','green','#3fa84d')]
for i,(p,a,b,c) in enumerate(L):
    w=126 if i<3 else 126;x=4+i*133 if i<3 else 70+(i-3)*133;y=4 if i<3 else 124;box(F,x,y,w,114)
    F.rect(x+84,y+14,32,46,r=4,fill=c,sw=1.6)
    if p=='nzu':pic(F,'chalk',x+44,y+38,58)
    elif p=='unyi':F.path(f'M{x+18} {y+52} L{x+22} {y+30} L{x+40} {y+20} L{x+60} {y+28} L{x+66} {y+46} L{x+50} {y+58} Z',fill='#333333',w=2);F.path(f'M{x+28} {y+40} L{x+42} {y+32} L{x+54} {y+42}',stroke='grey',w=1.6)
    elif p=='mango':pic(F,'mango',x+44,y+38,54)
    elif p=='leaf':F.path(f'M{x+18} {y+58} C{x+14} {y+26} {x+40} {y+14} {x+68} {y+16} C{x+70} {y+42} {x+50} {y+62} {x+18} {y+58} Z',fill='#3fa84d',w=2);F.line(x+12,y+64,x+62,y+22,w=1.8)
    else:F.icon('tomato',x+44,y+38,58)
    T(F,x+63,y+80,a,bold=True,size=16);F.text(x+63,y+99,b,size=13)
Y.fig('2-06',F,'Agba ise (five colours)','Five boxes with a thing and a field of its colour: chalk, ọcha (white); charcoal, oji (black); tomato, ọbara ọbara (red); mango, edo edo (yellow); leaf, ndụ ndụ (green).')
# 2-08 size
def cook(F,x,y,s):
    with F.at(x,y,s):F.path('M-34 -14 C-40 30 -20 34 0 34 C20 34 40 30 34 -14 Z',fill='mgrey',w=2);F.rect(-38,-20,76,8,r=3,fill='lgrey',sw=2);F.path('M-38 -4 C-50 -4 -50 12 -38 12 M38 -4 C50 -4 50 12 38 12',w=3)
def pencil(F,x,y,w):F.rect(x,y,w-16,12,r=1,fill='#f7d21e',sw=1.8);F.rect(x,y,9,12,r=1,fill='mred',sw=1.8);F.path(f'M{x+w-16} {y} L{x+w} {y+6} L{x+w-16} {y+12} Z',fill='white',w=1.8);F.path(f'M{x+w-6} {y+3.6} L{x+w} {y+6} L{x+w-6} {y+8.4} Z',fill='ink',w=1)
F=Figure();box(F,4,4,192,110);box(F,204,4,192,110);box(F,4,122,192,118);box(F,204,122,192,118)
cook(F,62,50,1.0);cook(F,146,66,.45);T(F,60,98,'ukwu (big)',bold=True,size=14);T(F,146,98,'nta (small)',bold=True,size=14)
pencil(F,222,28,156);T(F,300,54,'ogologo (long)',bold=True,size=14);pencil(F,272,72,50);T(F,300,99,'mkpụmkpụ (short)',bold=True,size=14)
F.circle(58,168,24,fill='mgrey',w=2);F.circle(58,168,17,fill='white',w=1.4);F.icon('orange',138,168,54);T(F,100,222,'okirikiri (round)',bold=True,size=14)
F.line(214,204,386,204,stroke='grey',w=1.4);kid(F,256,204,.74,False,'mblue');kid(F,342,204,.5,True,'mred');T(F,256,222,'Uche',bold=True,size=14);T(F,342,222,'Ada',bold=True,size=14)
Y.fig('2-08',F,'Kedu ka ọ dị? (what does it look like?)','Four boxes: a big pot, ukwu, and a small pot, nta; a long pencil, ogologo, and a short pencil, mkpụmkpụ; a bottle top and an orange, okirikiri, round; Uche is tall and Ada is short.')
# 3-04 seasons
F=Figure();box(F,4,26,192,190,'#dfeaf4');box(F,204,26,192,190,'#fdf3d3');T(F,100,13,'udu mmiri',bold=True,size=17);T(F,300,13,'ọkọchị',bold=True,size=17)
T(F,100,232,'rainy season',size=14);T(F,300,232,'dry season',size=14)
F.rect(5,186,190,29,fill='#7cb86b',sw=0);F.rect(205,186,190,29,fill='#d9b48a',sw=0)
F.path('M30 76 C14 76 14 52 34 54 C38 36 66 36 72 50 C90 38 112 44 112 58 C132 54 136 76 118 76 Z',fill='mgrey',w=2)
[F.line(x,y,x-5,y+14,stroke='blue',w=2) for x,y in((34,88),(56,96),(78,86),(100,96),(122,86),(30,120),(54,128),(172,70),(160,98),(182,110),(28,154),(50,160))]
kid(F,106,196,.66,True,'mred',arms=((-14,-34),(18,-62)))
with F.at(122,122,.9):F.path('M0 -34 L0 32',w=3);F.path('M-46 2 C-44 -46 44 -46 46 2 C38 -8 24 -8 16 2 C10 -8 -10 -8 -16 2 C-24 -8 -38 -8 -46 2 Z',fill='mblue')
[F.path(f'M{x} 198 L{x-4} 182 M{x+4} 198 L{x+4} 180 M{x+8} 198 L{x+13} 183',stroke='green',w=2.2) for x in(20,160,176)]
sun(F,360,64,17);F.path('M232 196 L236 120 M234 150 L214 124 M235 138 L256 108 M236 122 L230 96 M236 122 L246 94',w=4,stroke='#7a5236')
kid(F,310,196,.72,False,'white',arms=((-14,-34),((20,-62),(8,-82))));[F.curve(p,stroke='#b98a4e',w=2) for p in([(252,60),(270,54),(288,60),(306,54)],[(246,80),(262,74),(280,80)])];F.polyline([(330,204),(342,198),(352,206),(366,199)],w=1.6);F.polyline([(216,206),(228,200),(240,208),(254,203)],w=1.6)
Y.fig('3-04',F,'Udu mmiri na ọkọchị (the two seasons)','Two pictures. Udu mmiri, rainy season: rain falls from a cloud, the grass is green and a child walks under an umbrella. Ọkọchị, dry season: the sun shines, a dusty wind blows, the ground has cracks, a tree has no leaves and a child holds a hand over the eyes.')
# 3-05 big vowels
def big(i,L,t,cols,h=58):
    F=Figure();W=(400-4*(cols+1))/cols
    for j,(a,b,w) in enumerate(L):
        x=4+j%cols*(W+4);y=4+j//cols*(h+5);F.rect(x,y,W,h,r=5,sw=1.6);A,B=nfc(a),nfc(b);k=.42 if h<80 else .56;g=12;tot=(wid(A)+wid(B))*k+g;X=x+W/2-tot/2;yb_=y+(h-37 if h>=80 else 34)
        if h<80:yb_=y+45
        letter(F,A,X,yb_,k,False,3);letter(F,B,X+wid(A)*k+g,yb_,k,False,3)
        if w:T(F,x+W/2,y+h-11,w,size=13.5,bold=True)
    Y.fig(i,F,t,'Boxes with a big letter and its small partner'+(': ' if L[0][2] else '. Row by row: ')+'; '.join(f'{a} {b}'+(f', {w}' if w else '') for a,b,w in L)+'.')
big('3-05',[('A','a','Amaka'),('E','e','Enugu'),('I','i','Ikeja'),('Ị','ị','Ị bịala.'),('O','o','Obinna'),('Ọ','ọ','Ọ bụ ụlọ.'),('U','u','Ugonna'),('Ụ','ụ','Ụlọ m')],'Ụdaume ukwu na ụdaume nta (big and small vowels)',4,92)
F=Figure();rows(F,[nfc('AEIỊ'),nfc('OỌUỤ')],k=.95,tail=True);Y.fig('3-05',F,'How to write the big vowels','The big letters A, E, I, Ị, O, Ọ, U and Ụ on writing lines. The body of each letter is pale. A thin line with arrow heads and small numbers shows where each stroke begins and which way it goes.',2)
# 3-06 money
F=Figure()
def note(x,y,n,f):F.rect(x,y,92,42,r=3,fill=f,sw=2);F.circle(x+24,y+21,14,fill='white',w=1.6);F.text(x+24,y+21,'₦',size=16,bold=True,halo=False);F.text(x+66,y+21,str(n),size=20,bold=True,halo=False)
c5,c10,c20='#e9c3c9','#f2cf9a','#bcd9a8'
for i,(L,t,n) in enumerate((([(5,c5)],'naịra ise',5),([(10,c10)],'naịra iri',10),([(10,c10),(5,c5)],'naịra iri na ise',15),([(20,c20)],'naịra iri abụọ',20))):
    y=6+i*60;F.rect(4,y,392,54,r=6,sw=1.5)
    for j,(a,c) in enumerate(L):note(12+j*100,y+6,a,c)
    F.text(238,y+27,str(n),size=22,bold=True);T(F,264,y+27,t,size=16,anchor='start',bold=True)
Y.fig('3-06',F,'Ego: naịra (drawn notes)','Four rows of drawn notes: one five, naịra ise; one ten, naịra iri; a ten and a five, naịra iri na ise, 15; one twenty, naịra iri abụọ.')
# 3-07 consonants
big('3-07',[(c,c.lower(),'') for c in nfc('BDFGHJKLMNṄPRSTVWYZ')],'Mgbochiume ukwu na nta (big and small consonants)',5,66)
# 3-08 two signs
F=Figure()
L=[('ch','soap','ncha','soap'),('gb','hawk','egbe','kite'),('gh','mango','ghọọ','pluck'),('gw','dance','egwu','song, dance'),('kp','cap','okpu','cap'),('kw','nest','akwụ','nest'),('nw','cat','nwamba','cat'),('ny','sun','anyanwụ','sun'),('sh','shr','ịsha','crayfish')]
for i,(l,p,w,m) in enumerate(L):
    x=4+i%3*133;y=4+i//3*94;box(F,x,y,126,89);F.rect(x+5,y+6,42,36,r=4,fill='lblue',sw=1.4);F.text(x+26,y+24,l,size=23,bold=True,halo=False)
    X,Z=x+86,y+(24 if p=='shr' else 27)
    if p=='dance':kid(F,X-18,y+50,.42,False,'mblue',arms=(((-22,-54),(-30,-76)),((22,-70),(32,-52))),legs=(((-14,-18),(-8,0)),((14,-22),(26,-8))));kid(F,X+18,y+50,.42,True,'mred',arms=(((-22,-70),(-32,-52)),((22,-54),(30,-76))))
    elif p=='shr':
        x0_,X,Z=X,0,0
        with F.at(x0_,y+31,.8):
            F.path(f'M{X-30} {Z+14} C{X-34} {Z-16} {X+4} {Z-26} {X+22} {Z-8} L{X+32} {Z-4} L{X+20} {Z+4} C{X+4} {Z-6} {X-12} {Z} {X-14} {Z+14} Z',fill='#f0a890',w=2);F.dot(X+18,Z-4,2);F.path(f'M{X+30} {Z-4} C{X+38} {Z-22} {X+20} {Z-28} {X+6} {Z-28} M{X+30} {Z-4} C{X+42} {Z-14} {X+34} {Z-30} {X+24} {Z-31}',w=1.3);F.path(f'M{X+10} {Z-2} L{X+12} {Z+10} M{X+2} {Z-3} L{X+2} {Z+10} M{X-6} {Z} L{X-8} {Z+12}',w=1.5);F.path(f'M{X-22} {Z+14} L{X-36} {Z+22} M{X-22} {Z+14} L{X-20} {Z+25}',w=3);F.path(f'M{X-18} {Z-12} L{X-10} {Z} M{X-27} {Z-2} L{X-13} {Z+6}',w=1.3)
    elif p=='sun':sun(F,X,Z+1,12)
    elif p=='mango':pic(F,'mango',X,Z+2,44);F.arrow(X+28,Z-16,X+28,Z+16,w=2.2,size=7)
    else:pic(F,p,X,Z,50)
    T(F,x+63,y+63,w,bold=True,size=16);F.text(x+63,y+80,m,size=13)
Y.fig('3-08',F,'Nine letters of two signs','Nine boxes with two signs, a picture and a word: '+'; '.join(f'{l}, {w} ({m})' for l,p,w,m in L)+'.')
# 3-09 alphabet
F=Figure();AL=nfc('a b ch d e f g gb gh gw h i ị j k kp kw l m n ṅ nw ny o ọ p r s sh t u ụ v w y z').split();assert len(AL)==36
for i,l in enumerate(AL):
    x=3+i%9*44;y=4+i//9*56;F.rect(x,y,42,52,fill='lblue' if l in nfc('aeiịoọuụ') else 'white',sw=2.8 if len(l)==2 else 1.4);F.text(x+21,y+26,l,size=23,bold=True,halo=False)
F.text(200,240,'blue = vowel, thick frame = two signs',size=14)
Y.fig('3-09',F,'Abịchịị Igbo: 36 letters','Four rows of nine boxes: a b ch d e f g gb gh; gw h i ị j k kp kw l; m n ṅ nw ny o ọ p r; s sh t u ụ v w y z. The eight vowels are blue, the nine letters of two signs have a thick frame.')
Y.save()
