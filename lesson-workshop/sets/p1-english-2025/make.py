"""p1-english-2025: writes out/p1-english-2025.json and figures. Can run again and again."""
from kit25 import *
from texts import *
from fig import *
from letters import *
from pics import *
from pics import P as PIC
O='p1-english-';Y=Year('p1-english')
k=lambda o,t,w,c:Y.keep(O+o,t,w,c)
WR='Writing of letters A to Z';HA='Handwriting';GR='Guided reading';CO='Comprehension'
# ---- term 1
k('1-01',1,1,['Common greetings','Simple commands'])
Y.new(1,2,['Introduction of self and others'],FRIEND)
Y.adapt(O+'1-02',1,3,['Concept of print (1)','Concept of print (2)'],{
 'presentation':[('We look at pictures. We read words.','We look at pictures. We read words. Some books are not made of paper. People read them on a phone or a tablet. Such a book is called an e-book. It has a front and pages, too, and we begin at the top on the left.')],
 'evaluation':[('\nAnswers:\n1. The side','\n6. Where can we read an e-book?\nAnswers:\n1. The side'),('back to the left, one line down.','back to the left, one line down.\n6. On a phone or a tablet')]})
k('1-03',1,4,[HA,WR])
Y.adapt(O+'1-04',1,5,['Phonological awareness','Syllable and word structure'],{
 'subtopic':'Sounds around us, whole words and the parts of a word',
 'objectives':[('3. clap the parts of a word','3. clap the parts of a word\n4. put two words together to make one new word')],
 'materials':[('Figure 1.','Figures 1 and 2.')],
 'presentation':[('Step 2: Loud and soft. Clap loudly, then softly. Pupils stretch up tall for a loud sound and bend down for a soft one. Then a pupil makes the sound and the others show with their bodies what they hear.\nStep 3: Count the words.','Step 2: Count the words.'),
  ('Step 4: Clap the parts.','Step 3: Clap the parts.'),('Step 5: Clap my name.','Step 4: Clap my name.'),
  ('Stand up!"\n','Stand up!"\nStep 5: Two words make one. Hold up your left fist: "sun". Hold up your right fist: "flower". Bring the fists together: "sunflower! Two little words make one long word." Do the same with "bed" and "room", then with "book" and "shop". Pupils do it with their own fists. Show Figure 2 and say each row together. Then ask, "Say sunflower. Now take away sun. What is left?" (flower)\n'),
  ('banana: * * *\nI listen.','banana: * * *\nsun + flower = sunflower\nI listen.')],
 'evaluation':[('6. Clap your own name.\n','6. Put "bed" and "room" together. What is the new word?\n7. Clap your own name.\n'),('6. Say the name','6. bedroom\n7. Say the name')]})
k('1-05',1,6,[GP,WR]);k('1-06',1,7,[GP,WR,'Phonological awareness']);k('1-07',1,8,['Identification of common objects'])
Y.new(1,9,['Sounds of animals and things'],SOUNDS)
k('1-08',1,10,[GP,WR]);k('1-10',1,11,[GP,WR,GR,CO])
# ---- term 2
k('2-01',2,1,[GP,WR])
Y.adapt(O+'1-09',2,2,['Phonemic awareness (songs and rhymes)','Songs and rhymes'],{
 'objectives':[('1. say a short rhyme with actions','1. say two short rhymes with actions')],
 'presentation':[('Say the rhymes with the drum.','Say the rhymes with the drum.\nStep 6: A rhyme for work. Say it while pupils tidy the classroom together. They sweep, rub and lift as the rhyme says.\n"One can sweep and two can scrub,\nThree can wash the big red tub.\nFour can carry, five can sing,\nWorking together is a happy thing!"\nAsk, "Which words rhyme?" (scrub and tub, sing and thing) "What is better, one pair of hands or many?"')],
 'evaluation':[('\nAnswers:\n1. Any','\n6. In our work rhyme, which word rhymes with "scrub"?\nAnswers:\n1. Any'),('fat, rat','fat, rat\n6. tub')]})
k('2-02',2,3,['Nouns and pronouns']);k('2-03',2,4,[GP,WR]);k('2-04',2,5,['Singular and plural'])
k('2-06',2,6,[CO,'Retelling stories']);k('2-07',2,7,[GP,WR]);k('2-08',2,8,['Articles']);k('2-09',2,9,[GP,WR])
Y.new(2,10,['Identification of common objects'],SHAPES)
k('2-10',2,11,['Making polite requests'])
# ---- term 3
k('3-01',3,1,[WR,'Concept of print (1)'])
Y.adapt(O+'3-02',3,2,['Introducing simple verbs'],VERBS)
k('3-03',3,3,[WR]);k('3-04',3,4,[HA]);k('3-07',3,5,[GR])
Y.new(3,6,['Common signs and symbols'],SAFE,care='Play the traffic game in the school yard, never on or beside a road. Do not bring real sockets, wires or bottles with poison to class. Say clearly: a child who sees a danger sign stays away and tells a grown-up.')
k('3-08',3,7,['Sound clusters',GP])
Y.new(3,8,['Sound clusters'],CLUST)
Y.new(3,9,['Common signs and symbols'],MRMRS)
k('3-06',3,10,[GR,CO])
Y.adapt(O+'3-10',3,11,['Concept of print (2)'],{
 'objectives':[('2. show the title and the name of the writer on the front','2. show the title, the author and the illustrator on the front')],
 'presentation':[('The person who writes a book is the writer.','The person who writes a book is the author, or the writer. The person who draws the pictures is the illustrator. Under your name write "pictures by" and your name again, because today you do both.'),('Leave room for a drawing of your face.','Leave room for a drawing of your face. Then hold up a story book from the school. Pupils look for the title, the author and the illustrator on its cover.'),('My Book\nby ...\n','My Book\nby ... (author)\npictures by ... (illustrator)\n')],
 'evaluation':[('2. Who is the writer of your book?','2. Who is the author of your book?'),('\nAnswers:\n1. My','\n6. What does an illustrator do?\nAnswers:\n1. My'),('5. With a full stop','5. With a full stop\n6. An illustrator draws the pictures.')]})
Y.official([GP,'Phonemic awareness (songs and rhymes)','Phonological awareness','Sounds of animals and things','Sound clusters','Syllable and word structure','Concept of print (1)','Concept of print (2)',GR,CO,'Identification of common objects','Common signs and symbols','Songs and rhymes','Simple commands','Making polite requests','Introduction of self and others','Common greetings','Retelling stories','Introducing simple verbs','Nouns and pronouns','Singular and plural','Articles',WR,HA])
check(Y);Y.save()
# ---- figures
N='p1-english-2025';S=Set(N)
def fig(i,n,F,t,a):S.add(f'{N}-{i}',n,F,t,a)
def frame(x,y,w,h,F,**a):F.rect(x,y,w,h,r=6,fill='white',sw=1.6,**a)
F=Figure();ground(F,20,380,196)
kid(F,80,196,1.05,True,'mred',arms=((-16,-36),(-20,-30)));kid(F,200,196,1.3,True,'#f7d978',arms=((-40,-52),(40,-52)));kid(F,320,196,1.05,False,'mblue',arms=((20,-30),((-24,-50),(-22,-80))))
F.text(80,214,'Eno',bold=True);F.text(200,214,'the teacher');F.text(320,214,'Sadiq',bold=True)
balloon(F,18,2,166,42,'This is Eno.\nShe is my friend.',182,84);balloon(F,216,2,170,42,'This is Sadiq.\nHe is my friend.',220,84)
fig('1-02',1,F,'This is my friend','The teacher stands between a girl and a boy and shows them with open hands. Her two balloons say: This is Eno. She is my friend. This is Sadiq. He is my friend.')
F=Figure()
for r,(a,b,c) in enumerate((('sun','flower','sunflower'),('bed','table2','bedroom'),('book','market','bookshop'))):
    y=42+r*104
    if r==1:
        pic(F,'bed',56,y,64);F.path(f'M{168} {y+32} L{168} {y-26} L{232} {y-26} L{232} {y+32} Z',fill='white');F.rect(180,y-14,20,20,fill='lblue',sw=1.6);F.rect(208,y-8,16,40,fill='mred',sw=1.6)
        F.path(f'M300 {y+34} L300 {y-32} L388 {y-32} L388 {y+34} Z',fill='white');F.rect(312,y-24,20,18,fill='lblue',sw=1.6);pic(F,'bed',344,y+12,58)
    elif r==0:
        pic(F,'sun',56,y,64);pic(F,'flower',200,y,64)
        x=344;F.path(f'M{x} {y+8} L{x} {y+38}',w=4,stroke='green');F.path(f'M{x} {y+32} C{x+8} {y+18} {x+22} {y+18} {x+26} {y+20} C{x+20} {y+32} {x+10} {y+34} {x} {y+32} Z',fill='mgreen',w=1.6)
        for j in range(14):
            q=pol(x,y-8,25,j*360/14);F.ellipse(*q,9,5,rot=-j*360/14,fill='#f7d978',w=1.4)
        F.circle(x,y-8,18,fill='#c98a6c')
    else:
        pic(F,'book',56,y,64);pic(F,'market',200,y,70)
        x=344;F.rect(x-40,y-10,80,44,fill='white');F.path(f'M{x-46} {y-10} L{x-38} {y-34} L{x+38} {y-34} L{x+46} {y-10} Z',fill='mred');F.line(x-36,y+14,x+36,y+14,w=2.4)
        for j,cx in enumerate(('mblue','#f7d978','mgreen','lred','mblue')):F.rect(x-32+j*13,y-4,10,18,fill=cx,sw=1.4)
        pic(F,'book',x,y+24,22)
    F.text(128,y,'+',size=26,bold=True);F.text(272,y,'=',size=26,bold=True)
    for x,t in((56,a),(200,{'table2':'room','market':'shop'}.get(b,b)),(344,c)):F.text(x,y+48,t,bold=x>300,size=16)
fig('1-05',2,F,'Two words make one','Three rows of pictures: sun and flower make sunflower, bed and room make bedroom, book and shop make bookshop.')
F=Figure()
for i,(p,t) in enumerate((('cow','moo'),('goat','meh'),('dog','woof'),('cat','meow'),('hen','cluck'),('bird','tweet'))):
    x=68+i%3*132;y=74+i//3*160;pic(F,p,x,y+14,74);balloon(F,x-2,y-70,62,30,t,x+14,y-20,16);F.text(x,y+62,p,bold=True)
fig('1-09',1,F,'Animals talk','Six animals with balloons: the cow says moo, the goat says meh, the dog says woof, the cat says meow, the hen says cluck, the bird says tweet.')
def clock2(F,x,y,r):
    F.circle(x,y,r,fill='white',w=3);[F.seg(pol(x,y,r-7,a),pol(x,y,r-3,a),w=1.8) for a in range(0,360,30)];F.line(x,y,x,y-r*.62,w=2.6);F.line(x,y,x+r*.42,y+r*.2,w=3.2)
F=Figure()
for i,(p,t) in enumerate((('bell','ding-dong'),('clock','tick-tock'),('door','knock-knock'),('phone','ring-ring'),('rain','pit-pat'),('drum','boom'))):
    x=68+i%3*132;y=40+i//3*124
    if p=='clock':clock2(F,x,y,33)
    elif p=='phone':
        F.rect(x-18,y-34,36,68,r=6,fill='ink');F.rect(x-14,y-26,28,48,fill='lblue',sw=1)
        for g in(-1,1):
            for q in(26,34):F.path(f'M{x+g*q} {y-12} Q{x+g*(q+6)} {y} {x+g*q} {y+12}',w=2.2,stroke='red')
    else:pic(F,p,x,y,70)
    F.text(x,y+48,p,bold=True);F.text(x,y+66,t,color='red')
fig('1-09',2,F,'Things talk, too','Six things with their sounds: bell ding-dong, clock tick-tock, door knock-knock, phone ring-ring, rain pit-pat, drum boom.')
F=Figure()
for x,y,w in((4,4,192),(204,4,192)):frame(x,y,w,130,F);frame(x,y+138,w,86,F)
pic(F,'ball',100,56,84);F.text(100,118,'a big ball',bold=True);pic(F,'ball',300,82,28);F.text(300,118,'a small ball',bold=True)
F.rect(22,172,156,9,fill='#c98a6c',r=4);F.text(100,206,'a long stick',bold=True);F.rect(276,172,48,9,fill='#c98a6c',r=4);F.text(300,206,'a short stick',bold=True)
fig('2-10',1,F,'Big, small, long, short','Four boxes: a big ball, a small ball, a long stick and a short stick.')
F=Figure()
for i,(t,o) in enumerate((('circle','plate'),('square','window'),('rectangle','door'),('triangle','flag'))):
    x=52+i*99;y=46
    if i==0:F.circle(x,y,34,fill='mblue')
    elif i==1:F.rect(x-32,y-32,64,64,fill='mred')
    elif i==2:F.rect(x-22,y-36,44,72,fill='mgreen')
    else:F.polygon([(x-36,y+32),(x+36,y+32),(x,y-34)],fill='#f7d978')
    F.text(x,98,t,bold=True);y=150
    if i==0:F.circle(x,y,32,fill='white');F.circle(x,y,22,w=1.6)
    elif i==1:F.rect(x-30,y-30,60,60,fill='#c98a6c');F.rect(x-24,y-24,48,48,fill='lblue',sw=1.6);F.line(x,y-24,x,y+24,w=2);F.line(x-24,y,x+24,y,w=2)
    elif i==2:F.rect(x-20,y-36,40,70,fill='#c98a6c');F.circle(x+12,y,3,fill='ink')
    else:F.line(x-28,y-36,x-28,y+36,w=4);F.polygon([(x-26,y-34),(x-26,y+10),(x+36,y-12)],fill='mred')
    F.text(x,200,o)
fig('2-10',2,F,'Four shapes','Above: a circle, a square, a rectangle and a triangle. Below things with these shapes: a round plate, a square window, a door like a rectangle, a flag like a triangle.')
F=Figure()
for i,(a,t) in enumerate((('Yesterday','Ladi washed\nher cup.'),('Every day','Ladi washes\nher hands.'),('Tomorrow','Ladi will wash\nher dog.'))):
    x=4+i*133;F.text(x+63,12,a,bold=True,size=16);F.rect(x,26,126,130,sw=1.6,fill='white');ground(F,x+2,x+124,148);F.text(x+63,190,t)
    if i==0:kid(F,x+38,148,.86,True,'mred',arms=((-15,-36),(28,-48)));F.path(f'M{x+70} 118 L{x+114} 118 L{x+108} 146 L{x+76} 146 Z',fill='mblue');pic(F,'cup',x+80,96,30)
    if i==1:kid(F,x+38,148,.86,True,'mred',arms=((26,-44),(30,-50)));F.path(f'M{x+66} 118 L{x+118} 118 L{x+112} 146 L{x+72} 146 Z',fill='mblue');[F.circle(x+a_,b_,c_,fill='white',w=1.4) for a_,b_,c_ in((74,104,5),(84,110,6),(94,106,4))];pic(F,'soap',x+106,100,24)
    if i==2:
        kid(F,x+32,148,.7,True,'mred',arms=((-15,-36),(24,-60)));pic(F,'bucket',x+66,132,28);pic(F,'dog',x+98,124,46)
        balloon(F,x+48,30,74,32,'tomorrow',x+44,84,14)
F.arrow(20,170,380,170,w=3)
fig('3-02',2,F,'Yesterday, every day, tomorrow','Three pictures over an arrow. Yesterday Ladi washed her cup. Every day Ladi washes her hands. Tomorrow Ladi will wash her dog.')
F=Figure();F.line(90,150,90,208,w=8,stroke='grey');F.rect(56,6,68,146,r=10,fill='grey')
for y,f,a,b in((32,'red','red','Stop.'),(79,'#f5c518','yellow','Get ready to stop.'),(126,'green','green','Go.')):
    F.circle(90,y,19,fill=f);F.arrow(138,y,172,y,w=2.4);F.text(184,y-10,a,anchor='start',bold=True,size=17);F.text(184,y+11,b,anchor='start',size=17)
ground(F,50,130,208)
fig('3-06',1,F,'The traffic light','A traffic light with three lights: red at the top, stop; yellow in the middle, get ready to stop; green at the bottom, go.')
F=Figure()
for i,t in enumerate(('Stop!','Children','Danger!','No fire')):
    x=102+i%2*196;y=62+i//2*166;frame(x-94,y-58,188,158,F)
    if i==0:F.sign('stop',x,y,s=96)
    elif i==1:
        F.sign('warning',x,y-2,s=104);kid(F,x-10,y+37,.42,False,'mblue');kid(F,x+13,y+37,.36,True,'mred')
    elif i==2:F.sign('warning',x,y-2,s=104);F.polygon([(x+4,y-14),(x-13,y+18),(x-1,y+18),(x-6,y+38),(x+13,y+8),(x+2,y+8),(x+8,y-14)],fill='#f5c518',w=1.8)
    else:F.sign('no',x,y,icon='fire',s=96)
    F.text(x,y+66,t,bold=True,size=17);F.text(x,y+86,('Every car stops.','Drivers go slowly.','Do not touch!','Do not make a fire.')[i])
fig('3-06',2,F,'Four signs','A red sign with eight sides and the word STOP; a triangle with a red edge and two children; a triangle with a flash, danger; a red ring with a bar over a fire, no fire.')
F=Figure()
for r,(p,b) in enumerate((('frog',0),('plus',0),('lamp',2),('tent',2))):
    y=34+r*82
    if p=='plus':F.path(f'M44 {y-22} L44 {y+22} M22 {y} L66 {y}',w=9,stroke='red')
    elif p=='lamp':
        F.path(f'M30 {y+26} L58 {y+26} L54 {y+12} L34 {y+12} Z',fill='mblue');F.path(f'M34 {y+12} C24 {y-4} 32 {y-22} 38 {y-24} L50 {y-24} C56 {y-22} 64 {y-4} 54 {y+12} Z',fill='white');F.path(f'M44 {y+8} C36 {y} 42 {y-6} 45 {y-14} C50 {y-4} 50 {y+4} 44 {y+8} Z',fill='#f5c518',w=1.6);F.rect(36,y-31,16,7,fill='mblue',sw=1.6)
    elif p=='tent':F.path(f'M10 {y+26} L44 {y-26} L78 {y+26} Z',fill='mred');F.path(f'M32 {y+26} L44 {y-8} L56 {y+26} Z',fill='grey')
    else:pic(F,p,44,y,60)
    M=boxes(F,list(p),196,y-25,mw=42);word(F,p,350,y+12,.42,3.2)
    F.path(f'M{M[b]-16} {y+29} L{M[b]-16} {y+37} L{M[b+1]+16} {y+37} L{M[b+1]+16} {y+29}',stroke='red',w=2.2);F.arrow(M[-1]+28,y,M[-1]+50,y,w=2.2)
fig('3-08',1,F,'Four boxes, four sounds','Four rows with a picture, four letter boxes and the word: frog, plus, lamp, tent. A line under the boxes joins the two sounds that stand side by side: fr, pl, mp, nt.')
F=Figure();y=4
for a,b,c in(('&','and','Ade & Sons'),('₦','naira','₦50'),('%','per cent','100%')):
    F.rect(4,y,92,70,sw=1.6,fill='lblue');F.text(50,y+36,a,size=38,bold=True,halo=False);F.rect(96,y,130,70,sw=1.6,fill='white');F.text(161,y+36,b,size=18);F.rect(226,y,170,70,sw=1.6,fill='white')
    if a=='₦':F.rect(246,y+12,130,46,fill='lgreen',r=3)
    if a=='%':
        F.rect(250,y+17,56,34,r=4,fill='mgreen');F.rect(306,y+27,7,14,fill='ink');F.text(348,y+36,c,size=17,bold=True)
    else:F.text(311,y+36,c,size=20,bold=True,halo=False)
    y+=70
fig('3-09',1,F,'One sign, one word','A table with three signs, the word and an example: & and, Ade & Sons; naira sign, 50 naira; % per cent, a full battery with 100%.')
F=Figure()
for i,t in enumerate(('happy','sad','surprised','tired')):
    x=52+i*99;y=44;F.circle(x,y,38,fill='#f7d978')
    if i<3:F.dot(x-13,y-9,4);F.dot(x+13,y-9,4)
    if i==0:F.path(f'M{x-19} {y+10} Q{x} {y+32} {x+19} {y+10}',w=3)
    if i==1:F.path(f'M{x-16} {y+23} Q{x} {y+6} {x+16} {y+23}',w=3);F.path(f'M{x+15} {y-2} C{x+10} {y+6} {x+20} {y+6} {x+15} {y-2} Z',fill='mblue',w=1.2)
    if i==2:F.ellipse(x,y+17,8,10,fill='white',w=2.6);F.path(f'M{x-20} {y-20} Q{x-13} {y-26} {x-6} {y-20} M{x+6} {y-20} Q{x+13} {y-26} {x+20} {y-20}',w=2.2)
    if i==3:F.path(f'M{x-20} {y-7} Q{x-13} {y-1} {x-6} {y-7} M{x+6} {y-7} Q{x+13} {y-1} {x+20} {y-7}',w=3);F.ellipse(x,y+17,6,5,fill='white',w=2.4);F.text(x+32,y-38,'z z',bold=True)
    F.text(x,y+56,t,bold=True,size=16)
fig('3-09',2,F,'Picture faces','Four round faces: happy with a mouth that goes up, sad with a mouth that goes down and a tear, surprised with a round mouth, tired with closed eyes.')
S.save()
