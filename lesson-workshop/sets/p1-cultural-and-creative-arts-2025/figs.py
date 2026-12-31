"own drawings, Primary 1 CCA 2025"
import sys,math
sys.path[:0]=['/work/ln','/work/ln/tmp/p1-social-studies','/work/ln/tmp/j1-cultural-and-creative-arts']
from fig import *
from lib import who,T,pic,bubble
import ccapics as C
YE='#f7d21e';OR='#ef8f2f';PU='#8a5aa8';GR='#3f9a49';RE='#d6362b';BL='#2f6fb5'
def crayon(F,x,y,k=1,rot=0,fill='mred'):
    "tip at x,y, body goes up"
    with F.at(x,y,k,rot):F.path('M0 0 L-8 -16 L8 -16 Z',fill=fill);F.rect(-10,-70,20,54,fill=fill,sw=2);F.line(-10,-26,10,-26,w=1.6);F.line(-10,-60,10,-60,w=1.6)
def pen(F,x,y,k=1,rot=0):
    with F.at(x,y,k,rot):F.path('M0 0 L-7 -18 L7 -18 Z',fill='white');F.path('M0 0 L-3 -7 L3 -7 Z',fill='ink',w=1);F.rect(-7,-76,14,58,fill='mgreen',sw=2);F.line(0,-76,0,-18,w=1.2);F.rect(-7,-86,14,10,fill='mred',sw=2)
def brush(F,x,y,k=1,rot=0,fill='mblue'):
    with F.at(x,y,k,rot):F.path('M0 0 C-10 -10 -8 -18 -7 -24 L7 -24 C8 -18 10 -10 0 0 Z',fill=fill);F.rect(-7,-36,14,12,fill='mgrey',sw=2);F.path('M-5 -36 L-3 -92 L3 -92 L5 -36 Z',fill='lred')
def box(F,x,y,w,h,t='',**k):
    F.rect(x,y,w,h,r=6,fill='white',sw=1.6)
    if t:T(F,x+w/2,y+h-13,t,**k)
def draw(S,I):
    def add(i,F,t,a,n=1):S.add(I+i,n,F,t,a)
    # 1-02 tools and materials
    F=Figure();T(F,200,14,'Tools',bold=True)
    for i,t in enumerate(('pencil','crayon','brush')):box(F,6+i*132,26,124,130,t)
    pen(F,82,126,1,28);F.curve([(52,130),(63,125),(73,131),(82,126)],w=1.8)
    crayon(F,214,122,1.15,28);F.curve([(174,118),(188,128),(200,114),(214,122)],stroke='red',w=5)
    brush(F,346,122,1,28);F.curve([(308,118),(326,127),(346,122)],stroke='blue',w=8)
    T(F,200,176,'Materials',bold=True)
    for i,t in enumerate(('paper','paint','clay')):box(F,6+i*132,188,124,116,t)
    F.rect(40,198,52,68,fill='lblue',sw=2,);F.rect(48,206,52,68,fill='white',sw=2)
    F.path('M170 222 L170 266 C176 276 224 276 230 266 L230 222 Z',fill='mblue');F.ellipse(200,222,30,9,fill=BL)
    F.path('M296 270 C284 246 306 222 332 226 C362 228 374 254 362 270 Z',fill='#c98f5e');F.path('M308 250 Q322 240 336 246',w=1.6)
    add('1-02',F,'Tools and materials for art','Upper row, tools: a pencil, a crayon and a brush, each drawing a line. Lower row, materials: paper, a pot of paint and a lump of clay.')
    # 1-03 scribble -> bird
    P=[(70,40),(30,70),(24,120),(70,150),(120,120),(112,64),(66,58),(44,100),(80,134),(118,92)]
    def scrib(x,col=()):
        with F.at(x,0,.98):
            for c,r in col:F.ellipse(*c,fill=r,stroke='none',w=0)
            F.curve([(70,30),(24,60),(20,120),(72,152),(120,116),(108,62),(60,60),(40,100),(76,130),(112,90),(90,40),(50,30)],w=2.8)
    F=Figure()
    for i,t in enumerate(('scribble','colour','a bird!')):
        F.panel(4+i*133,8,126,176,i+1,t);x=4+i*133;c=x+62
        def lp(cx,cy,rx,ry,rot,fill):F.ellipse(cx,cy,rx,ry,rot=rot,fill=fill,w=2.8)
        f=['white','white','white'] if i==0 else ['lblue','lred',YE]
        lp(c-4,104,44,34,0,f[0]);lp(c-14,110,24,15,-15,f[1]);lp(c+22,64,22,20,20,f[2])
        F.curve([(c-46,96),(c-52,70),(c-34,84),(c-54,112),(c-30,126)],w=2.8);F.curve([(c+8,74),(c+20,92),(c+34,80)],w=2.8)
        if i==2:
            F.circle(c+27,59,5.5,fill='white',w=1.8);F.dot(c+28,59,2.6);F.polygon([(c+43,58),(c+60,65),(c+42,71)],fill=OR)
            for q in(-12,8):F.line(c+q,137,c+q,162,w=3);F.line(c+q-7,164,c+q,160,w=2.4);F.line(c+q+8,164,c+q,160,w=2.4)
    add('1-03',F,'A scribble becomes a bird','Three pictures. 1: a scribble of round lines. 2: three rooms between the lines are coloured. 3: with an eye, a beak and two legs the scribble is a bird.')
    # 1-06 rough smooth
    F=Figure()
    for i,(h,L) in enumerate((('rough',('mat','bark')),('smooth',('plate','egg')))):
        T(F,102+i*196,14,h,bold=True)
        for j,t in enumerate(L):box(F,8+i*196+j*96,26,90,112,t)
    for a in range(6):
        for b in range(6):F.rect(20+a*11,38+b*11,11,11,fill='lgreen' if (a+b)%2 else 'mgreen',sw=1.2)
    for a in range(7):F.line(20+a*11,104,20+a*11,110,w=1.4)
    F.path('M122 34 L176 34 L180 110 L118 110 Z',fill='#c98f5e');
    for a,b in((128,42),(146,40),(162,46),(134,64),(152,66),(168,70),(126,86),(144,90),(162,92)):F.path(f'M{a} {b} Q{a-5} {b+8} {a} {b+16} M{a} {b} Q{a+7} {b+8} {a} {b+16}',w=1.6)
    F.ellipse(249,72,38,38,fill='white');F.ellipse(249,72,25,25,fill='lblue',w=1.4);F.path('M345 36 C364 36 374 66 374 80 C374 98 362 108 345 108 C328 108 316 98 316 80 C316 66 326 36 345 36 Z',fill='#f3dcc0')
    add('1-06',F,'Rough things and smooth things','Two rough things: a woven mat and the bark of a tree. Two smooth things: a plate and an egg.')
    # 1-08 mixing
    F=Figure()
    for i,(a,b,c,t) in enumerate(((YE,BL,GR,('yellow','blue','green')),(RE,YE,OR,('red','yellow','orange')),(RE,BL,PU,('red','blue','purple')))):
        y=38+i*88
        for x,f,w,k in((60,a,t[0],24),(180,b,t[1],24),(320,c,t[2],30)):F.circle(x,y,k,fill=f);T(F,x,y+(38 if k==24 else 42),w)
        T(F,120,y,'and',bold=True);F.arrow(222,y,274,y,w=3,size=13)
    add('1-08',F,'Two first colours make a new colour','Yellow and blue make green. Red and yellow make orange. Red and blue make purple. The names stand under the colour spots.')
    # 1-10 parts of picture
    F=Figure();F.rect(70,8,260,190,fill='white')
    F.curve([(74,160),(110,152),(150,160),(200,154),(260,160),(326,152)],w=2)
    F.circle(112,46,20);[F.line(*pol(112,46,26,a),*pol(112,46,36,a),w=2) for a in range(0,360,45)]
    F.rect(146,92,72,64,fill='white');F.polygon([(134,94),(182,52),(230,94)],fill='white');F.rect(172,122,20,34);F.rect(154,104,14,14);F.rect(198,104,14,14)
    F.path('M272 158 L276 100 L292 100 L296 158 Z',fill='white')
    for a,b in((278,110),(286,118),(279,128),(287,136),(279,146)):F.line(a,b,a+4,b+6,w=1.8)
    F.curve([(284,34),(262,40),(250,58),(252,80),(268,98),(284,100),(302,98),(316,80),(316,56),(304,40)],closed=True,fill='white')
    for a,b in((270,56),(286,48),(300,60),(262,74),(278,72),(294,78),(308,74),(274,88),(290,92)):F.line(a,b,a+5,b+4,w=1.8);F.line(a+5,b+4,a+9,b-1,w=1.8)
    F.curve([(172,157),(162,172),(150,184),(140,197)],w=2.6);F.curve([(192,157),(190,172),(182,184),(178,197)],w=2.6)
    T(F,192,26,'triangle');F.arrow(186,36,183,52,w=1.6)
    T(F,34,46,'round');F.arrow(56,46,76,46,w=1.6);T(F,34,180,'lines');F.arrow(54,180,146,180,w=1.6);T(F,366,128,'rough');F.arrow(344,128,300,128,w=1.6)
    add('1-10',F,'Find the line, the shape and the rough part','A picture without colour in a frame: a round sun, a house with a triangle roof, a road of two wavy lines, a tree with many small marks. Words point to round, triangle, lines and rough.')
    # 2-01 letter A
    F=Figure()
    for i,t in enumerate(('trace','make it fat','dress it up')):F.panel(4+i*133,8,126,150,i+1,t)
    for a,b in(((67,34),(32,142)),((67,34),(102,142)),((46,102),(88,102))):
        n=int(dist(a,b)//11);[F.dot(*mid(a,b,j/n),2.8) for j in range(n+1)]
    out=[(184,30),(212,30),(248,146),(222,146),(214,118),(182,118),(174,146),(148,146)];inn=[(198,62),(187,98),(209,98)]
    F.polygon(out,fill='white',w=2.8);F.polygon(inn,fill='white',w=2.8);F.polyline([(161,144),(198,40),(235,144)],w=1.2,dash='4 4');F.line(172,108,224,108,w=1.2,dash='4 4')
    o=[(x+133,y) for x,y in out];n_=[(x+133,y) for x,y in inn];F.polygon(o,fill='lred',w=2.8);F.polygon(n_,fill='white',w=2.8)
    for y in range(60,146,17):
        e=(y-30)/116*36;F.line(317-e+2,y,317-e+24-(0 if y<100 else 4),y,stroke='blue',w=5)
    for q in range(6):
        y=52+q*17;e=(y-30)/116*36;F.dot(345+e-11,y,4.5,c='red') if 0 else F.circle(345+e-11,y,4.2,fill=YE,w=1.4)
    F.line(318,108,342,108,stroke='red',w=5)
    add('2-01',F,'Trace the A, make it fat, dress it up','1: the letter A made of dots. 2: a fat outline round the thin A. 3: the fat A with stripes on one leg and dots on the other.')
    # 2-02 numbers
    F=Figure()
    for i,t in enumerate(('1 is a tree','2 is a duck','8 is a child')):box(F,4+i*133,6,126,196,t,bold=True)
    c=67;F.line(c,70,c,164,w=11)
    for a in(-165,-140,-40,-15,30,150):
        x2,y2=pol(c,68,48,a);F.path(f'M{c} 68 Q{(c+x2)/2} {(68+y2)/2-20} {x2} {y2} Q{(c+x2)/2} {(68+y2)/2-6} {c} 68 Z',fill='mgreen',w=1.8)
    F.circle(c-7,77,6,fill=OR,w=1.6);F.circle(c+8,78,6,fill=OR,w=1.6);F.line(20,166,114,166,w=2)
    F.curve([(172,62),(180,40),(202,36),(214,54),(206,82),(184,112),(166,142),(172,150),(232,150)],w=10)
    F.path('M176 134 C192 104 226 112 244 124 C240 148 210 146 176 146 Z',fill=YE,w=2);F.path('M196 130 Q214 118 230 130 Q214 140 196 130 Z',fill=OR,w=1.6)
    F.polygon([(171,54),(150,62),(170,69)],fill=OR);F.circle(192,54,5.5,fill='white',w=1.6);F.dot(191,54,2.4);F.curve([(146,166),(164,160),(182,166),(200,160),(218,166),(240,160)],stroke='blue',w=2.4)
    x=333;F.circle(x,62,23,fill='white',w=7);F.circle(x,118,32,fill='lred',w=7);F.dot(x-7,58,2.6);F.dot(x+7,58,2.6);F.path(f'M{x-8} 68 Q{x} 77 {x+8} 68',w=2.2)
    F.line(x-30,106,x-50,90,w=3.4);F.line(x+30,106,x+50,90,w=3.4);F.line(x-12,152,x-14,172,w=3.4);F.line(x+12,152,x+14,172,w=3.4)
    add('2-02',F,'Three numbers in disguise','The number 1 is the trunk of a palm tree, the number 2 is a duck on the water, the number 8 is a child with head, body, arms and legs.')
    # 3-01 culture
    F=Figure();T(F,8,14,'We can touch:',anchor='start',bold=True);T(F,8,172,'We do or say:',anchor='start',bold=True)
    for i,t in enumerate(('pot','cap','drum','song','greeting','story')):box(F,4+(i%3)*133,26+(i//3)*158,126,124,t)
    C.pot(F,67,80,.95);F.path('M160 98 C158 64 172 48 202 46 C232 48 244 64 240 98 C216 108 184 108 160 98 Z',fill='mblue');F.path('M160 88 C184 98 216 98 240 88',w=1.8);F.polyline([(168,84),(176,70),(184,86),(192,72),(200,88),(208,72),(216,86),(224,70),(232,84)],w=1.8)
    C.drum(F,333,78,.95)
    who(F,60,286,.85,dress='lgreen',hat='bun',mouth='open',arms=((-26,-44),(26,-44)));C.note(F,98,232,4,8);C.note(F,26,238,4,8)
    who(F,174,286,.85,shirt='lblue',hat='hair',arms=((-14,-36),(22,-46)));who(F,228,286,.85,dress='lred',hat='bun',arms=((-22,-46),(14,-36)))
    who(F,300,286,.85,shirt='lgreen',hat='grey',mouth='open',arms=((-16,-36),(28,-52)),seat=True)
    for x in(352,380):who(F,x,286,.5,shirt='lred' if x<360 else 'lblue',hat='hair',arms=((-12,-36),(12,-36)))
    add('3-01',F,'Parts of our culture','Upper row, things we can touch: a pot, a cap, a drum. Lower row, things we do or say: a song, a greeting, a story told by an old person.')
    # 3-07 greetings
    F=Figure()
    for i,(l,g) in enumerate((('Yoruba','E kaaro!'),('Hausa','Ina kwana?'),('Igbo','Ututu oma!'))):
        x=4+i*133;F.rect(x,4,126,178,r=6,fill='white',sw=1.6);T(F,x+63,168,l,bold=True);bubble(F,x+8,14,110,30,g,(x+62,56))
    with F.at(67,152,.9):
        who(F,0,0,1,hat='bun',dress='lred',legs=(((14,-18),(-6,0)),((20,-16),(6,0))),arms=((-14,-36),(14,-36)),lean=3)
    with F.at(200,152,.9):
        F.polyline([(0,-22),(22,-28),(8,0)],w=4);F.polyline([(0,-22),(14,-22),(-4,0)],w=4)
        who(F,0,12,1,shirt='lblue',hat='cap',legs=((0,-34),(0,-34)),arms=(((8,-46),(24,-34)),((4,-44),(22,-32))),lean=6)
    who(F,330,152,.9,shirt='lgreen',hat='hair',lean=13,arms=(((4,-46),(14,-32)),((14,-44),(20,-30))))
    add('3-07',F,'Good morning in three languages','Three children greet. The Yoruba girl bends her knees and says E kaaro. The Hausa boy squats a little and says Ina kwana. The Igbo child bows a little and says Ututu oma.')
    # 3-10 songs
    F=Figure()
    for i,t in enumerate(('play song','work song','goodbye song')):F.panel(4+i*133,8,126,150,i+1,t)
    for a,(x,y) in((150,(27,102)),(90,(67,92)),(30,(107,102))):who(F,x,y,.55,shirt='lblue' if a==90 else 'lred',hat='hair',mouth='open')
    for x in(28,106):who(F,x,154,.55,shirt='lgreen',hat='hair',mouth='open')
    F.circle(67,140,9,fill=YE)
    who(F,176,150,.8,shirt='lblue',hat='hair',lean=16,mouth='open',arms=(((12,-46),(24,-18)),((20,-44),(30,-20))));who(F,236,150,.8,dress='lred',hat='bun',lean=-14,mouth='open',arms=(((-12,-46),(-22,-18)),((-18,-44),(-28,-20))))
    for x,y in((192,150),(214,152),(204,143)):F.polygon([(x-6,y),(x,y-7),(x+8,y-3),(x+3,y+4)],fill='white',w=1.4)
    who(F,316,150,1,dress='lgreen',hat='bun',mouth='open',arms=((-20,-36),((22,-78),(30,-98))));F.arc(346,50,12,-40,60,w=1.8);F.arc(346,50,19,-30,50,w=1.8)
    add('3-10',F,'Three songs, three pictures','1: children in a ring roll a ball. 2: two children pick up paper from the floor. 3: a girl waves goodbye. All of them sing.')
    # 3-11 call and answer
    F=Figure();bubble(F,14,8,178,32,'The yam is ready!',(70,64),bold=True);bubble(F,206,8,186,32,'Come, come, come!',(282,72),bold=True)
    who(F,72,172,1.05,dress='lred',hat='tie',mouth='open',arms=((-20,-34),(34,-70)));T(F,72,190,'leader',bold=True)
    C.drum(F,142,146,.62)
    for i in range(5):who(F,206+i*41,172,.86,shirt=('lblue','lgreen','lred')[i%3],hat='hair' if i%2 else 'bun',mouth='open',arms=((-17,-70 if i%2 else -44),(17,-72 if i%2==0 else -44)))
    T(F,290,190,'all',bold=True)
    add('3-11',F,'One calls, all answer','A leader with a head tie stands beside a drum and sings: The yam is ready! Five children answer: Come, come, come!')
