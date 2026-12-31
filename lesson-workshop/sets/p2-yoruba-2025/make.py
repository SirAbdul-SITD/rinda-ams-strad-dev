"""p2-yoruba-2025: can run again and again"""
import sys;sys.path[:0]=['/work/ln/tmp/p1-yoruba-2025']
from yy import *
s=Yset('p2-yoruba');k=s.keep;H='/work/ln/tmp/p2-yoruba-2025/';o='p2-yoruba-'
k(o+'1-01',1,1,1);k(o+'1-04',1,5,12);k(o+'2-02',1,8,8);k(o+'2-08',2,6,8);k(o+'2-07',2,7,14);k(o+'3-01',2,8,8);k(o+'2-10',2,9,12)
k(o+'3-05',3,1,9);k(o+'3-06',3,3,17);k(o+'3-09',3,4,10,16);k(o+'2-04',3,7,12);k(o+'3-07',3,9,17)
s.adapt(o+'1-03',1,4,(11,),{'previous_knowledge':'Pupils know bàbá, ìyá and ọmọ, count to méje and can say their name and age.',
 'presentation':[('Teach the word òbí:','Bísí is the oldest child, the ẹ̀gbọ́n. An ẹ̀gbọ́n is an older brother or sister. The twins are younger than Bísí, so they are àbúrò. An àbúrò is a younger brother or sister.\nTeach the word òbí:')]})
s.adapt(o+'2-06',1,6,(15,),{'previous_knowledge':'Pupils know the school days and the word ojúṣe. Teach two short sentences first, with a clean and a dirty hand: "Ó mọ́" (It is clean) and "Ó dọ̀tí" (It is dirty).'})
s.adapt(o+'2-01',1,10,(17,),{'previous_knowledge':'Pupils know jọ̀ọ́, gbà, ẹ ṣé and the greetings of the day.',
 'presentation':[('The seller says a price in tens that he or she knows: mẹ́wàá, ogún, àádọ́ta.','Teach three prices: mẹ́wàá (10), ogún (20), àádọ́ta (50). Each seller writes one of them on a small card and says it.')],
 'conclusion':[('Count the play money in tens together and pack it for another day.','Collect the play money and pack it for another day.')]})
s.adapt(o+'3-02',3,6,(3,),{'previous_knowledge':'Pupils know pẹ̀lẹ́, má bínú and words of thanks and praise.'})
s.adapt(o+'3-10',3,10,(17,),{'conclusion':[('numbers to 50','months, colours')]})
P=y25.old(o+'3-04')[0];p=nfc(P['presentation']);a=p.index('Step 3:');b=p.index('Step 5:');c=p.index('Board summary:')
new3='''Step 3: I do not like. Not every tongue likes the same thing, and that is all right. Shake your head and say:
N kò fẹ́ràn ọ̀gẹ̀dẹ̀. (I do not like bananas.)
We say "mo" when we like and "n kò" when we do not like. Pupils stretch the thumb up for "Mo fẹ́ràn" and move a flat hand to and fro for "N kò fẹ́ràn". Nobody says "Ugh!" about the food of another child.
Step 4: Two friends talk. Read with two voices. Then pairs use their own fruits.
Bọ́lá: Ṣé o fẹ́ràn ìbẹ́pẹ? (Do you like pawpaw?)
Chidi: Rárá, n kò fẹ́ràn ìbẹ́pẹ. Mo fẹ́ràn ọsàn. Ìwọ ńkọ́? (No, I do not like pawpaw. I like oranges. And you?)
Bọ́lá: Bẹ́ẹ̀ ni, mo fẹ́ràn ìbẹ́pẹ. (Yes, I like pawpaw.)
Then go round with the four colours under the fruits in Figure 1: "Ṣé o fẹ́ràn pupa?" "Mo fẹ́ràn àwọ̀ ewé."
'''
board='''Board summary:
èso: fruit
ọsàn: orange
ọ̀gẹ̀dẹ̀: banana
mángòrò: mango
ìbẹ́pẹ: pawpaw
ọ̀pẹ̀yìnbó: pineapple
Mo fẹ́ràn mángòrò. (I like mango.)
N kò fẹ́ràn ọ̀gẹ̀dẹ̀. (I do not like bananas.)
Ṣé o fẹ́ràn ìbẹ́pẹ? (Do you like pawpaw?)
Bẹ́ẹ̀ ni. (Yes.) Rárá. (No.)
Ìwọ ńkọ́? (And you?)
(Pupils draw a fruit that they like and one that they do not like and write a sentence under each.)'''
s.adapt(o+'3-04',3,2,(13,),{'topic':'Mo fẹ́ràn, n kò fẹ́ràn: èso','subtopic':'I like, I do not like: a talk about fruits',
 'objectives':'By the end of the lesson, pupils should be able to:\n1. name five fruits in Yoruba\n2. say which fruit they like and which they do not like\n3. ask "Ṣé o fẹ́ràn ...?" and answer with yes or no\n4. say why we wash fruit',
 'materials':'One or two real fruits, water, Figure 1 on the board.','previous_knowledge':'Pupils know ọsàn, mángòrò, "Mo fẹ́ràn ...", Bẹ́ẹ̀ ni, Rárá and the names of the colours.',
 'presentation':p[:a]+nfc(new3)+p[b:c]+nfc(board),
 'evaluation':'''1. (Point to the pawpaw.) Kí nìyí?
2. Èso wo ni o fẹ́ràn?
3. Say in Yoruba that you do not like oranges.
4. Ask your partner in Yoruba if he or she likes mango.
5. What must we do before we eat a fruit?
6. What does "Ìwọ ńkọ́?" mean?
Answers:
1. Ìbẹ́pẹ nìyí.
2. Mo fẹ́ràn ... (any fruit)
3. N kò fẹ́ràn ọsàn.
4. Ṣé o fẹ́ràn mángòrò?
5. Wash our hands and the fruit
6. And you?''',
 'assignment':'''1. Tell somebody at home one fruit that you like and one that you do not like.
2. Ask two people, "Ṣé ẹ fẹ́ràn ọ̀gẹ̀dẹ̀?" Remember their answers.
3. Draw a basket with three fruits and write their names.'''})
s.text(H+'t.txt')
# --- figures
F=Figure();Q=cells(F,['Ẹ tètè wá sí ilé-ìwé.\ncome early','Ẹ wọ aṣọ ilé-ìwé.\nwear the uniform','Ẹ bọ̀wọ̀ fún olùkọ́.\nrespect the teacher','Ẹ tọ́jú ilé-ìwé wa.\ntake care of our school'],cols=2,h=168,ph=46,num=True,size=16)
x,y=Q[0];pic(F,'school',x+38,y-42,96);kid(F,x-52,y,.9,False,'mblue',legs=((-16,0),(16,0)));clock(F,x-10,y-96,16,7)
x,y=Q[1];kid(F,x-34,y,1.05,True,'mblue');kid(F,x+34,y,1.05,False,'mblue')
x,y=Q[2];kneel(F,x-34,y,.95,dress='mblue');who(F,x+38,y,1.1,shirt='mgreen')
x,y=Q[3];kid(F,x-36,y,1.0,True,'mblue',arms=((-20,-34),(30,-26)));bin_(F,x+34,y,54,50,'lgreen','');F.path(f'M{x-6} {y-40} L{x+6} {y-46} L{x+8} {y-34} Z',fill='white',w=1.6)
s.fig('1-02',1,F,'Four rules of our school','Four pictures. 1: a child walks to school, the clock shows seven. 2: two children in the same blue uniform. 3: a girl kneels to greet the teacher. 4: a girl throws paper into the bin.')
F=Figure();F.rect(20,2,150,206,r=4,fill='#d9b48f',sw=2.4);F.rect(34,16,122,178,fill='white',sw=2);kid(F,95,182,1.45,True,'mred')
for i,(a,b) in enumerate((('Orúkọ mi ni Ṣadé.','name'),('Ọmọ ọdún méje ni mí.','age'),('Mo wà ní kíláàsì kejì.','class'),('Mo ń gbé ní Ìbàdàn.','town'))):
    y=4+i*52;F.rect(186,y,210,44,r=9,fill=('lblue','lred','lgreen','lgrey')[i],sw=1.8);tx(F,291,y+15,a,16);tx(F,291,y+34,b,14,False)
s.fig('1-03',1,F,'The talking picture','A girl, Ṣadé, in a picture frame. Beside her four sentences: Orúkọ mi ni Ṣadé, name; Ọmọ ọdún méje ni mí, age; Mo wà ní kíláàsì kejì, class; Mo ń gbé ní Ìbàdàn, town.')
M=['Ṣẹ́rẹ́','Èrèlè','Ẹrẹ̀nà','Ìgbé','Ẹ̀bibi','Òkúdu','Agẹmọ','Ògún','Owewe','Ọ̀wàrà','Bélú','Ọ̀pẹ̀'];EM='January February March April May June July August September October November December'.split()
F=Figure();Q=cells(F,[a+'\n'+b for a,b in zip(M[:6],EM)],cols=3,h=142,ph=48,num=True,size=18)
def sweaterk(x,y):who(F,x,y,.78,shirt='mred',mouth='open');[F.path(f'M{x+a} {y-60} q0 0 0 0 M{x+a} {y-60} C{x+a+8} {y-66} {x+a+12} {y-54} {x+a+22} {y-60}'.replace(' q0 0 0 0',''),w=1.6,stroke='grey') for a in(-58,30)]
x,y=Q[0];sweaterk(x,y)
x,y=Q[1];F.icon('sun',x,y-42,64)
x,y=Q[2];F.icon('cloud',x,y-46,72)
x,y=Q[3];F.icon('rain',x,y-42,72)
x,y=Q[4];F.icon('maize',x,y-40,72)
x,y=Q[5];F.icon('cloud',x,y-62,74);[F.line(x+a,y-40,x+a-8,y-6,w=2,stroke='blue') for a in(-30,-16,-2,12,26,38)]
s.fig('1-07',1,F,'The first six months','Six boxes: 1 Ṣẹ́rẹ́, January, a person in a warm shirt in the dusty wind; 2 Èrèlè, February, sun; 3 Ẹrẹ̀nà, March, a cloud; 4 Ìgbé, April, rain; 5 Ẹ̀bibi, May, maize; 6 Òkúdu, June, heavy rain.')
F,o3=Figure(),None
for i,(t,e) in enumerate((('sweeps','the cleaner'),('opens the gate','the guard'),('cooks','the food seller'))):
    x=2+i*133;F.rect(x,2,130,150,r=6,fill='white',sw=1.6);F.line(x+8,146,x+122,146,w=1.4);tx(F,x+65,168,e,15);c=x+65
    if i==0:who(F,c-14,146,1.1,dress='mblue',arms=((-20,-34),(24,-44)),hat='tie');pic(F,'broom',c+34,116,52)
    if i==1:who(F,c-22,146,1.1,shirt='mgreen',hat='cap',arms=((-20,-34),(28,-50)));[F.line(c+q,60,c+q,146,w=2.6) for q in(14,26,38,50)];F.line(c+12,74,c+52,74,w=2.6);F.line(c+12,130,c+52,130,w=2.6)
    if i==2:who(F,c-26,146,1.1,dress='mred',hat='tie',arms=((-20,-34),(30,-50)));pic(F,'pot',c+28,120,52)
F.rect(60,186,280,34,r=9,fill='lred',sw=1.8);tx(F,200,203,'Ẹ kú iṣẹ́! Ẹ ṣé! A dúpẹ́!',18)
s.fig('1-09',1,F,'Three helpers of our school','Three pictures: the cleaner with a broom, the guard at the gate, the food seller at a pot. Below: Ẹ kú iṣẹ́! Ẹ ṣé! A dúpẹ́!')
F=Figure();cx,cy=200,206
for i in range(12):
    a=75-i*30;F.sector(cx,cy,196,a-0,a+30,fill=('lblue','lred','lgreen')[i%3],w=1.8)
F.circle(cx,cy,62,fill='white',w=2);tx(F,cx,cy-10,'ọdún kan',18);tx(F,cx,cy+14,'one year',14,False)
for i in range(12):
    x,y=pol(cx,cy,140,90-i*30);tx(F,x,y-20,str(i+1),16);tx(F,x,y,M[i],17);tx(F,x,y+18,EM[i],14 if len(EM[i])<9 else 13.2,False)
s.fig('2-01',1,F,'The ring of the year','A ring with twelve parts, clockwise from the top: '+', '.join(f'{i+1} {M[i]} {EM[i]}' for i in range(12))+'.')
F=Figure();YE='#f2c832';R_=[('róbótó\nyẹ́lò','a yellow circle'),('onígun mẹ́ta\npupa','a red triangle'),('onígun mẹ́rin\nbúlúù','a blue square'),('onígun mẹ́rin gígùn\nàwọ̀ ewé','a green rectangle')]
for i,(a,e) in enumerate(R_):
    x=100+i%2*200;y=i//2*176;F.rect(x-98,y+2,196,170,r=6,fill='white',sw=1.6);c=(x,y+54)
    if i==0:F.circle(*c,40,fill=YE,w=2.6)
    if i==1:F.polygon([(x-46,y+94),(x+46,y+94),(x,y+14)],fill='red',w=2.6)
    if i==2:F.rect(x-39,y+15,78,78,fill='blue',sw=2.6)
    if i==3:F.rect(x-62,y+26,124,58,fill='green',sw=2.6)
    for j,q in enumerate(a.split('\n')):tx(F,x,y+112+j*19,q,16)
    tx(F,x,y+155,e,14,False)
s.fig('2-02',1,F,'Shape and colour together','Four shapes: a yellow circle, róbótó yẹ́lò; a red triangle, onígun mẹ́ta pupa; a blue square, onígun mẹ́rin búlúù; a green rectangle, onígun mẹ́rin gígùn àwọ̀ ewé.')
F=Figure()
for i,(a,b,c,ca,cb,cc,e) in enumerate((('yẹ́lò','búlúù','àwọ̀ ewé',YE,'#3b7fc4','#4c9a4f','yellow and blue: green'),('pupa','yẹ́lò','àwọ̀ ọsàn','#cc3b2b',YE,'#ec8a2c','red and yellow: orange'),('dúdú','funfun','àwọ̀ eérú','#222','white','#9a9a9a','black and white: grey'))):
    y=36+i*126
    for x,t,q in((60,a,ca),(190,b,cb),(335,c,cc)):F.circle(x,y,34,fill=q,w=2.4);tx(F,x,y+48,t,17)
    tx(F,125,y,'àti',17);tx(F,262,y-12,'di',17);F.arrow(238,y+4,290,y+4,w=2.8);tx(F,200,y+70,e,14,False)
s.fig('2-03',1,F,'Two colours become one','Three rows of circles. Yẹ́lò àti búlúù di àwọ̀ ewé, green. Pupa àti yẹ́lò di àwọ̀ ọsàn, orange. Dúdú àti funfun di àwọ̀ eérú, grey.')
F=Figure();Q=cells(F,['Má ṣe é!\ndo not run','Ṣọ́ra!\ntake care','Ṣe é!\nwash your hands','Ọ̀nà nìyí.\nthe way out'],cols=2,h=164,ph=46,size=18)
x,y=Q[0];c=(x,y-56);F.circle(*c,48,fill='white',stroke='red',w=8)
with F.at(x-2,y-24,.62):kid(F,0,0,1,False,'mgrey',arms=(((-18,-54),(-24,-38)),((18,-50),(26,-64))),legs=(((-12,-18),(-32,-14)),((16,-20),(16,0))),lean=8)
F.seg(pol(*c,48,135),pol(*c,48,-45),stroke='red',w=7)
x,y=Q[1];F.polygon([(x-54,y-10),(x+54,y-10),(x,y-104)],fill=YE,w=6);F.line(x,y-72,x,y-40,w=8);F.circle(x,y-24,5,fill='ink')
x,y=Q[2];F.circle(x,y-56,50,fill='blue',w=2.4);F.icon('hand',x+2,y-38,50);F.icon('drop',x-16,y-82,20);F.icon('drop',x+8,y-88,20)
x,y=Q[3];F.rect(x-66,y-96,132,80,fill='green',sw=2.4);F.rect(x+22,y-86,30,60,fill='white',sw=2);F.path(f'M{x-52} {y-62} L{x-16} {y-62} L{x-16} {y-74} L{x+10} {y-56} L{x-16} {y-38} L{x-16} {y-50} L{x-52} {y-50} Z',fill='white',w=1.6)
s.fig('2-04',1,F,'Four signs and what they say','Four signs. A red ring with a line through a running child, Má ṣe é! A yellow triangle with a mark, Ṣọ́ra! A blue circle with a hand and water, Ṣe é! A green board with an arrow to a door, Ọ̀nà nìyí.')
F=Figure();F.rect(30,4,76,196,r=12,fill='#444',sw=2.4);F.rect(62,200,12,70,fill='mgrey')
for j,(c,t,e) in enumerate((('#d4412f','Dúró!','stop'),(YE,'Múra sílẹ̀!','get ready'),('#3f9a4a','Máa lọ!','go on'))):
    y=38+j*62;F.circle(68,y,25,fill=c,w=2);tx(F,122,y-9,t,18,anchor='start');tx(F,122,y+12,e,14,False,anchor='start')
F.polygon([pol(310,54,50,22.5+45*i) for i in range(8)],fill='#d4412f',w=2.4);tx(F,310,54,'STOP',24,color='white');tx(F,310,116,'Dúró!',16)
F.polygon([(256,232),(364,232),(310,138)],fill='white',stroke='red',w=7);kid(F,298,224,.5,False,'mblue');kid(F,322,224,.5,True,'mred');tx(F,310,252,'Ṣọ́ra!',16)
F.line(4,270,396,270,w=2);F.path('M4 278 L396 278 L396 350 L4 350 Z',fill='#8c8c8c');[F.rect(130+q*24,282,14,64,fill='white',sw=1.2) for q in range(6)];tx(F,200,366,'people cross here',14,False)
s.fig('2-05',1,F,'The light, two signs and the crossing','A road light with three lamps: red at the top, Dúró; yellow in the middle, Múra sílẹ̀; green at the bottom, Máa lọ. Beside it a red stop sign with eight corners and a triangle with two children, Ṣọ́ra. Below, white stripes over a road, where people cross.')
F=Figure();F.rect(2,2,396,250,fill='white',sw=2);F.icon('sun',352,40,56);F.line(8,222,392,222,w=2)
bush(F,258,214,1.75);F.rect(80,118,140,104,fill='lred',sw=2.4);F.polygon([(66,118),(234,118),(150,54)],fill='mred',w=2.4);F.rect(136,164,32,58,fill='mblue');F.rect(94,140,28,26,fill='white');F.rect(182,140,28,26,fill='white')
F.icon('dog',290,200,50);kid(F,44,222,.86,True,'mgreen',arms=((-24,-62),(20,-34)));F.icon('ball',68,212,20)
s.fig('2-10',1,F,"The teacher's picture",'A child’s drawing: a house in the middle, a tree behind it on the right, a dog under the tree, a girl with a ball on the left, the sun above.'.replace('’',"'"))
F=Figure();Q=cells(F,['Òjò ń rọ̀.','Efe kò ní agbòjò.','"Jẹ́ kí a jọ lọ."','"O ṣé, ọ̀rẹ́ mi."'],cols=2,h=164,ph=28,num=True,size=16)
def umb(x,y,k=1):
    with F.at(x,y,k):F.path('M-44 0 C-42 -52 42 -52 44 0 C34 -8 24 -8 15 0 C8 -8 -8 -8 -15 0 C-24 -8 -34 -8 -44 0 Z',fill='mblue');F.path('M0 -4 L0 46 C0 56 12 56 12 48',w=3)
def rn(x,y,xs):[F.line(x+a,y-b,x+a-6,y-b+16,w=1.8,stroke='blue') for a,b in xs]
x,y=Q[0];pic(F,'school',x,y-34,86);F.icon('cloud',x-40,y-108,50);F.icon('cloud',x+40,y-110,50);rn(x,y,[(-70,88),(-56,70),(-46,40),(52,40),(64,84),(74,54),(0,96)])
x,y=Q[1];kid(F,x+40,y,.95,False,'mgreen',mouth='sad');kid(F,x-42,y,.95,True,'mred',arms=((-20,-34),(4,-58)));umb(x-38,y-90,.86);tx(F,x-76,y-50,'Títí',14);tx(F,x+76,y-50,'Efe',14)
for q,m in((2,'smile'),(3,'laugh')):
    x,y=Q[q];kid(F,x-24,y,.95,True,'mred',arms=((-20,-34),(20,-58)),mouth=m);kid(F,x+26,y,.95,False,'mgreen',mouth=m);umb(x-4,y-92,1.12);rn(x,y,[(-70,100),(-78,60),(72,96),(66,50)])
s.fig('3-05',1,F,'Títí, Efe and the umbrella','Four pictures. 1: rain falls on the school. 2: Títí has an umbrella, Efe has none and is sad. 3: both stand under the umbrella and Títí says, Jẹ́ kí a jọ lọ. 4: both laugh and Efe says, O ṣé, ọ̀rẹ́ mi.')
F=Figure();V='a e ẹ i o ọ u'.split();x0=50;w=49.5
for j,v in enumerate(V):F.rect(x0+j*w,2,w,34,fill='lblue',sw=1.6);tx(F,x0+j*w+w/2,19,v,19)
for i,c in enumerate(('l','m','s','ṣ')):
    y=36+i*38;F.rect(2,y,48,38,fill='lred',sw=1.6);tx(F,26,y+19,c,20)
    for j,v in enumerate(V):F.rect(x0+j*w,y,w,38,fill='white',sw=1.6);tx(F,x0+j*w+w/2,y+19,c+v,18,False)
for i,(a,b,t,e) in enumerate((('a','lẹ́','alẹ́','night'),('ọ','mọ','ọmọ','child'),('o','ṣù','oṣù','moon, month'),('a','ṣọ','aṣọ','dress'))):
    x=50+i*100;y=236
    if i==0:F.rect(x-34,y-30,68,60,fill='#3a4a66',sw=1.6);F.polygon([pol(x-14,y-8,9 if k_%2==0 else 4,90+36*k_) for k_ in range(10)],fill='white',w=1);F.polygon([pol(x+14,y+8,9 if k_%2==0 else 4,90+36*k_) for k_ in range(10)],fill='white',w=1)
    if i==1:kid(F,x,y+30,.6,False,'mblue')
    if i==2:F.path(f'M{x+8} {y-28} C{x-34} {y-22} {x-34} {y+22} {x+8} {y+28} C{x-14} {y+14} {x-14} {y-14} {x+8} {y-28} Z',fill=YE)
    if i==3:pic(F,'dress',x,y,60)
    tx(F,x,y+46,a+' + '+b,16,False);tx(F,x,y+67,t,18);tx(F,x,y+87,e,14,False)
s.fig('3-08',1,F,'Four new rows and four words','A chart: the vowels a, e, ẹ, i, o, ọ, u at the top and l, m, s, ṣ at the side; in each box both are joined, for example la, mẹ, so, ṣu. Below four pictures: a + lẹ́ alẹ́ night, ọ + mọ ọmọ child, o + ṣù oṣù moon or month, a + ṣọ aṣọ dress.')
s.save()
