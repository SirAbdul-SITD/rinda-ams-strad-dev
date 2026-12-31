"""p4-yoruba-2025: can run again and again"""
import sys;sys.path[:0]=['/work/ln/tmp/p1-yoruba-2025','/work/ln/tmp/p4-yoruba-2025']
from yy import *
s=Yset('p4-yoruba');k=s.keep;H='/work/ln/tmp/p4-yoruba-2025/';o='p4-yoruba-';q5='p5-yoruba-'
k(o+'1-03',1,1,5,9);k(o+'1-05',1,5,0);k(o+'1-06',1,6,4);k(o+'1-09',1,9,7);k(o+'2-07',2,1,0);k(o+'2-08',2,2,4);k(o+'2-04',2,5,5);k(o+'3-02',2,9,8);k(o+'3-03',2,10,8)
import rep_p4 as R
s.adapt(q5+'1-04',1,8,(7,),R.A108)
s.adapt(q5+'3-04',2,8,(7,),{'previous_knowledge':'Pupils know from last term that a simple sentence has one verb, and they can use kò, ń, ti and máa.',**R.A208})
s.adapt(q5+'3-01',3,3,(2,),R.A303)
s.adapt(q5+'2-02',3,8,(8,),R.A308)
s.text(H+'t.txt')
YE='#f2c832';CL='#c98a5e'
def note(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-10 12 L-10 -18 L12 -24 L12 6',w=3);F.ellipse(-15,13,6,5,fill='ink');F.ellipse(7,7,6,5,fill='ink')
# 1-02
F=Figure()
def nd(x,y,a,b,f,w=122):F.rect(x-w/2,y,w,46,r=7,fill=f,sw=1.8);tx(F,x,y+16,a,15);tx(F,x,y+34,b,13.5,False)
F.line(66,48,66,86,w=2);F.line(326,48,326,86,w=2);F.line(66,86,150,86,w=2);F.line(250,86,326,86,w=2)
F.line(60,86,60,104,w=2);F.line(150,86,150,104,w=2);F.line(250,86,250,104,w=2);F.line(340,86,340,104,w=2);F.line(326,86,340,86,w=2)
nd(100,2,'bàbá àgbà','ìyá àgbà','lgrey');nd(300,2,'bàbá àgbà','ìyá àgbà','lgrey')
nd(52,104,'ẹ̀gbọ́n bàbá','older','lred',100);nd(155,104,'bàbá','father','lblue',92);nd(250,104,'màmá','mother','lblue',86);nd(347,104,'àbúrò màmá','younger','lred',100)
F.line(201,127,207,127,w=2);F.line(204,127,204,190,w=2);F.line(110,190,298,190,w=2);[F.line(x,190,x,206,w=2) for x in(110,204,298)]
nd(110,206,'ẹ̀gbọ́n mi','older','white',88);nd(204,206,'èmi','I','mgreen',88);nd(298,206,'àbúrò mi','younger','white',88)
s.fig('1-02',1,F,'A family tree','A tree of boxes. On top bàbá àgbà and ìyá àgbà on both sides. Below: ẹ̀gbọ́n bàbá, older, and bàbá; màmá and àbúrò màmá, younger than mother. At the bottom: ẹ̀gbọ́n mi, èmi and àbúrò mi.')
# 1-03
F=Figure();F.rect(2,2,194,262,r=8,fill='lblue',sw=1.8);F.rect(204,2,194,262,r=8,fill='lgreen',sw=1.8)
tx(F,99,20,'A lè fọwọ́ kàn án.',16);tx(F,99,40,'we can touch it',14,False);tx(F,301,20,'A kò lè fọwọ́ kàn án.',16);tx(F,301,40,'we cannot touch it',14,False)
fila(F,52,86,1.4,'mred');tx(F,52,114,'fìlà',16);F.icon('drum',146,84,52);tx(F,146,122,'ìlù',16)
F.rect(20,150,64,46,fill='white',sw=1.8);[F.line(20,150+q,84,150+q,w=2,stroke='mred') for q in(10,20,30,40)];tx(F,52,212,'aṣọ òkè',16);F.icon('rice',146,176,60);tx(F,146,212,'oúnjẹ',16)

bubble(F,214,56,84,36,'Ẹ káàárọ̀!',(238,106),bold=True);tx(F,252,122,'ìkíni, èdè',16);note(F,350,82,1.1);tx(F,350,122,'orin',16)
kneel(F,240,206,.62);who(F,276,206,.68,shirt='mblue');tx(F,254,224,'ọ̀wọ̀',16)
bubble(F,310,148,80,44,'Ní ọjọ́\nkan ...',(330,206));tx(F,350,224,'ìtàn',16)
s.fig('1-03',1,F,'Two groups of culture','Left, what we can touch: fìlà cap, ìlù drum, aṣọ òkè woven cloth, oúnjẹ food in a bowl. Right, what we cannot touch: ìkíni and èdè, a balloon with Ẹ káàárọ̀; orin, a music note; ọ̀wọ̀, a girl kneels before an elder; ìtàn, a balloon with Ní ọjọ́ kan.')
# 1-04
F=Figure();e=tab(F,2,2,[72,108,110,106],[['','Oúnjẹ\n(food)','Aṣọ\n(clothes)','Ìkíni\n(greeting)'],['Yorùbá','iyán àti\nẹ̀fọ́','agbádá,\ngèlè','Ẹ káàárọ̀'],['Hausa','tuwo','babban riga','Ina kwana?'],['Igbo','ofe onugbu','isi agu','Ụtụtụ ọma'],['Wa\n(ours)','','','']],hs=[48,52,46,46,50],size=15)
s.fig('1-04',1,F,'A chart of culture','A table. Columns: Oúnjẹ, food; Aṣọ, clothes; Ìkíni, greeting. Yorùbá: iyán àti ẹ̀fọ́; agbádá, gèlè; Ẹ káàárọ̀. Hausa: tuwo; babban riga; Ina kwana? Igbo: ofe onugbu; isi agu; Ụtụtụ ọma. The last row, Wa, ours, is empty.')
# 1-07
F=Figure();Q=cells(F,['Ẹ káàbọ̀!','Ẹ kú ilé!','Ẹ kú ìjókòó!','Ẹ kú ìsinmi!','Ẹ kú ewu ọmọ!','Ẹ kú oríire!'],cols=3,h=132,ph=30,num=True,size=16)
x,y=Q[0];who(F,x-24,y,.88,dress='mred',hat='tie',arms=((-20,-34),(26,-58)));who(F,x+30,y,.88,shirt='mblue',legs=((-14,0),(12,0)));F.rect(x+42,y-26,18,26,fill='mgreen',sw=1.8)
x,y=Q[1];F.rect(x+4,y-90,50,90,fill='lgrey',sw=2);F.dot(x+12,y-44,3);who(F,x-22,y,.88,shirt='mblue',legs=((-14,0),(12,0)))
x,y=Q[2];who(F,x-34,y,.86,shirt='mgreen',seat=True);who(F,x+18,y,.86,dress='mred',hat='tie',seat=True);F.line(x-46,y-26,x-22,y-26,w=3);F.line(x+6,y-26,x+32,y-26,w=3)
x,y=Q[3];F.rect(x-50,y-20,100,8,fill=CL);F.line(x-46,y-12,x-46,y,w=3);F.line(x+46,y-12,x+46,y,w=3);F.rect(x-10,y-36,54,16,r=6,fill='mblue',sw=2);F.circle(x-28,y-34,14,fill='white',w=2.4);F.line(x-36,y-36,x-31,y-36,w=2);F.line(x-25,y-36,x-20,y-36,w=2);tx(F,x+6,y-60,'z z z',14,False)
x,y=Q[4];who(F,x,y,.98,dress='mred',hat='tie',arms=((-14,-46),(14,-46)));F.ellipse(x,y-50,19,9,fill='white',w=2);F.circle(x+15,y-54,7,fill='white',w=2)
x,y=Q[5];kid(F,x,y,.9,True,'mgreen',arms=((-24,-84),(24,-84)),mouth='laugh');pic(F,'star',x+44,y-70,26);pic(F,'star',x-44,y-70,26)
s.fig('1-07',1,F,'Six occasions, six greetings','Six pictures. 1 a woman welcomes a traveller, Ẹ káàbọ̀! 2 a man comes in at the door, Ẹ kú ilé! 3 two people sit, Ẹ kú ìjókòó! 4 a man lies on a bed, Ẹ kú ìsinmi! 5 a mother holds a baby, Ẹ kú ewu ọmọ! 6 a girl lifts her arms, Ẹ kú oríire!')
# 1-10
F=Figure()
for i,(h_,t,e,f,p) in enumerate(((56,'Mo fẹ́ràn ẹ̀bà.','I like','lblue','pot'),(106,'... ju ... lọ','more than','lgreen','rice'),(160,'... jù lọ','most of all',YE,'banana'))):
    x=4+i*131;F.rect(x,268-h_,130,h_,fill=f,sw=2);tx(F,x+65,268-h_+20,t,16);tx(F,x+65,268-h_+40,e,14,False);F.icon(p,x+65,268-h_-32,54)
tx(F,69,286,'ẹ̀bà',16);tx(F,200,286,'ìrẹsì',16);tx(F,331,286,'dòdò',16)
s.fig('1-10',1,F,'Three steps of liking','Three steps. The low step with ẹ̀bà: Mo fẹ́ràn ẹ̀bà, I like. The middle step with ìrẹsì: ju ... lọ, more than. The top step with dòdò: jù lọ, most of all.')
# 2-03
W5=['Kó àwọn nǹkan\nkúrò nílẹ̀.','Wọ́n omi díẹ̀\nsí ilẹ̀.','Gbá ilẹ̀.','Kó ìdọ̀tí sínú\napẹ̀rẹ̀.','Fọ ọwọ́ rẹ.']
F=Figure();Q=cells(F,['']*5,cols=3,h=150,ph=44,num=True)
for (x,y),t in zip(Q,W5):[tx(F,x,y+21+(j-t.count(chr(10))/2)*19,q,15) for j,q in enumerate(t.split(chr(10)))]
def dirt(x,y,xs):[F.polygon([(x+a,y),(x+a+7,y-7),(x+a+12,y-1)],fill='white',w=1.6) for a in xs]
x,y=Q[0];F.icon('chair',x+32,y-30,54);kid(F,x-18,y,.9,False,'mblue',arms=((-20,-34),(28,-50)));dirt(x,y,(-56,4))
x,y=Q[1];kid(F,x-22,y,.9,True,'mred',arms=((-20,-34),(28,-52)));F.icon('bucket',x+38,y-16,32);[F.circle(x+a,y-b,2.4,fill='blue',w=0) for a,b in((8,34),(16,26),(22,40),(4,20),(14,12))]
x,y=Q[2];kid(F,x-20,y,.9,False,'mgreen',arms=((10,-42),(26,-40)));F.line(x+4,y-52,x+18,y-22,w=3);F.path(f'M{x+14} {y-24} L{x+24} {y-20} L{x+42} {y-2} L{x+16} {y-2} Z',fill=YE,w=2);dirt(x,y,(44,))
x,y=Q[3];kid(F,x-24,y,.9,True,'mred',arms=((-20,-34),(30,-50)));F.path(f'M{x+10} {y-36} L{x+54} {y-36} L{x+46} {y} L{x+18} {y} Z',fill=CL);dirt(x,y-38,(16,32));dirt(x,y-52,(2,))
x,y=Q[4];tapp(F,x+22,y,1.0);kid(F,x-30,y,.9,False,'mblue',arms=((26,-44),(28,-50)))
s.fig('2-03',1,F,'How we sweep','Five pictures. 1: a boy takes a chair and papers away, Kó àwọn nǹkan kúrò nílẹ̀. 2: a girl sprinkles water, Wọ́n omi díẹ̀ sí ilẹ̀. 3: a boy sweeps, Gbá ilẹ̀. 4: a girl puts waste into a basket, Kó ìdọ̀tí sínú apẹ̀rẹ̀. 5: hands under the tap, Fọ ọwọ́ rẹ.')
# 2-04
F=Figure()
for i,(t,e) in enumerate((('ẹ̀kọ́ ilé','at home'),('ẹ̀kọ́ iṣẹ́','with a master'),('ẹ̀kọ́ ìwé','at school'))):
    x=2+i*133;F.rect(x,2,130,196,r=6,fill='white',sw=1.6);tx(F,x+65,154,t,18);tx(F,x+65,178,e,14,False);F.line(x+8,136,x+122,136,w=1.4)
x=67;who(F,x-28,136,.98,dress='mred',hat='tie',seat=True);F.line(x-44,103,x-14,103,w=3);kid(F,x+28,136,.74,True,'mblue');bubble(F,x-34,8,84,34,'Kí àgbà.',(x-20,54),bold=True)
x=200;who(F,x-32,136,1.0,shirt='mgreen',arms=((-20,-34),(26,-46)));F.rect(x-8,86,60,6,fill=CL);F.line(x-2,92,x-2,136,w=3);F.line(x+46,92,x+46,136,w=3);F.path(f'M{x+4} 86 L{x+4} 62 L{x+36} 62 L{x+36} 74 L{x+26} 74 L{x+26} 86 Z',fill='mgrey',w=2);F.rect(x+22,80,28,6,fill='mred',sw=1.4)
kid(F,x+20,136,.01) if 0 else None
x=333;F.rect(x-54,30,60,40,fill='#3c4d44',sw=2);F.text(x-24,51,'1 + 1',size=16,color='white',bold=True);who(F,x+22,136,1.0,shirt='mblue',arms=((-28,-74),(20,-34)));kid(F,x-34,136,.68,False,'mred')
s.fig('2-04',1,F,'Three kinds of learning','Three pictures. Ẹ̀kọ́ ilé, at home: a woman teaches a child to greet elders, Kí àgbà. Ẹ̀kọ́ iṣẹ́, with a master: a tailor at a sewing machine. Ẹ̀kọ́ ìwé, at school: a teacher at the board with a child.')
# 2-06
F=Figure();Q=cells(F,['ìkòkò amọ̀\nclay pot','fìtílà\noil lamp','ọlọ\ngrinding stone','igbá\ncalabash','owó ẹyọ\ncowries','ẹní\nmat'],cols=3,h=138,ph=44,size=17)
x,y=Q[0];pic(F,'clay pot',x,y-40,76)
x,y=Q[1];F.path(f'M{x-36} {y-26} C{x-30} {y-4} {x+24} {y-4} {x+30} {y-26} L{x+46} {y-34} L{x+30} {y-34} L{x-36} {y-34} Z',fill=CL,w=2.4);F.rect(x-14,y-8,24,7,fill=CL,sw=2);F.path(f'M{x+44} {y-36} C{x+34} {y-50} {x+46} {y-58} {x+46} {y-68} C{x+56} {y-54} {x+54} {y-42} {x+44} {y-36} Z',fill=YE,w=2)
x,y=Q[2];F.path(f'M{x-50} {y-4} L{x-44} {y-22} L{x+46} {y-28} L{x+52} {y-4} Z',fill='mgrey',w=2.4);F.ellipse(x-4,y-36,27,12,fill='lgrey',w=2.4);[F.circle(x+a,y-27+b,3,fill='red',w=1) for a,b in((28,-2),(34,1),(-36,0))]
x,y=Q[3];F.path(f'M{x-44} {y-50} C{x-42} {y+8} {x+42} {y+8} {x+44} {y-50} Z',fill=YE,w=2.6);F.ellipse(x,y-50,44,12,fill='white',w=2.4)
x,y=Q[4]
for a,b in((-34,24),(0,52),(34,24),(-2,16)):F.ellipse(x+a,y-b,17,12,fill='white',w=2.2);F.line(x+a-12,y-b,x+a+12,y-b,w=2);[F.line(x+a+q,y-b-3.5,x+a+q,y-b+3.5,w=1.5) for q in(-8,-3,3,8)]
x,y=Q[5];F.path(f'M{x-52} {y-8} L{x-22} {y-58} L{x+52} {y-58} L{x+24} {y-8} Z',fill='lgreen',w=2.4);[F.line(x-52+q*15,y-8,x-22+q*14.8,y-58,w=1.6) for q in range(1,5)];[F.line(x-52+r*7.5,y-8-r*12.5,x+24+r*7,y-8-r*12.5,w=1.2) for r in(1,2,3)]
s.fig('2-06',1,F,'Six old things','Six pictures: ìkòkò amọ̀, clay pot; fìtílà, oil lamp with a flame; ọlọ, a grinding stone with pepper; igbá, a calabash; owó ẹyọ, four cowries; ẹní, a mat.')
# 2-07
F=Figure();F.rect(8,186,132,70,fill=CL,sw=2);F.rect(2,176,144,12,fill='lgrey',sw=2);pic(F,'clay pot',74,126,100)
F.rect(164,20,232,210,r=6,fill='white',sw=2.2);tx(F,280,40,'ÀKỌLÉ (label)',16);F.line(174,54,386,54,w=1.6)
for i,(a,b) in enumerate((('Orúkọ:','ìkòkò amọ̀'),('Ohun tí wọ́n fi ṣe é:','amọ̀'),('Ìwúlò:','ó ń tọ́jú omi'),('Ẹni tí ó ni ín:','Ìyá àgbà Bọ́lá'))):tx(F,176,72+i*41,a,14,anchor='start');tx(F,188,91+i*41,b,16,False,anchor='start')
F.arrow(162,120,124,120,w=2)
s.fig('2-07',1,F,'A thing and its label','A clay pot stands on a stand. Beside it hangs a label: Orúkọ, ìkòkò amọ̀; Ohun tí wọ́n fi ṣe é, amọ̀; Ìwúlò, ó ń tọ́jú omi; Ẹni tí ó ni ín, Ìyá àgbà Bọ́lá.')
# 3-01
F=Figure();Q=cells(F,['ìsọmọlórúkọ\nnaming','ọjọ́ ìbí\nbirthday','ìgbéyàwó\nwedding','ìṣílé\nnew house','ọdún\nyearly feast'],cols=3,h=144,ph=44,num=True,size=17)
x,y=Q[0];who(F,x,y,.94,dress='mred',hat='tie',arms=((-14,-46),(14,-46)));F.ellipse(x,y-47,19,9,fill='white',w=2);F.circle(x+15,y-51,7,fill='white',w=2)
x,y=Q[1];pic(F,'cake',x,y-36,74)
x,y=Q[2];who(F,x-22,y,.9,shirt='mblue',hat='cap');who(F,x+22,y,.9,dress='mred',hat='tie')
x,y=Q[3];F.icon('house',x,y-40,80);pic(F,'star',x-46,y-62,22);pic(F,'star',x+46,y-62,22)
x,y=Q[4];F.icon('drum',x+34,y-28,48);kid(F,x-22,y,.92,False,'mgreen',arms=((-24,-80),(24,-80)),mouth='laugh')
s.fig('3-01',1,F,'Five kinds of celebrations','Five pictures: ìsọmọlórúkọ, a mother with a baby; ọjọ́ ìbí, a cake; ìgbéyàwó, a man and a woman in fine dress; ìṣílé, a new house with stars; ọdún, a dancer and a drum.')
# 3-02
F=Figure();Q=cells(F,['omi\neverybody needs it','oyin\nit is sweet','iyọ̀\nit gives taste','obì\nit drives evil away'],cols=2,h=140,ph=44,size=18)
x,y=Q[0];pic(F,'cup of water',x,y-40,76)
x,y=Q[1];F.path(f'M{x-28} {y-54} L{x+28} {y-54} L{x+32} {y-6} L{x-32} {y-6} Z',fill='#e8a93a',w=2.4);F.rect(x-31,y-66,62,13,r=3,fill='lgrey',sw=2);pic(F,'bee',x+62,y-56,38)
x,y=Q[2];F.path(f'M{x-46} {y-30} C{x-40} {y} {x+40} {y} {x+46} {y-30} Z',fill='lblue',w=2.4);F.path(f'M{x-42} {y-30} C{x-20} {y-66} {x+20} {y-66} {x+42} {y-30} Z',fill='white',w=2.4);[F.dot(x+a,y-b,1.4) for a,b in((-14,40),(0,48),(12,38),(20,42),(-4,36))]
x,y=Q[3]
for a,b,c in((-24,26,-20),(24,26,20),(0,50,0)):
    with F.at(x+a,y-b,1,c):F.ellipse(0,0,22,15,fill='#b5534a',w=2.4);F.path('M-20 0 C-8 6 8 -6 20 0',w=1.8)
s.fig('3-02',1,F,'Four things with a message','Four pictures: omi, a cup of water, everybody needs it; oyin, a jar of honey and a bee, it is sweet; iyọ̀, a bowl of salt, it gives taste; obì, kola nuts, it drives evil away.')
# 3-04
F=Figure();F.line(10,236,390,236,w=2);F.rect(92,236,216,24,fill='mgrey',sw=2.4);F.rect(104,130,192,106,fill='#e2b48c',sw=2.4);F.polygon([(84,130),(316,130),(276,58),(124,58)],fill='mred',w=2.4);[F.line(124+q*30,60,84+q*46,130,w=1.4) for q in range(1,5)]
F.rect(172,164,48,72,fill='lblue',sw=2.4);F.dot(212,202,3);F.rect(120,156,36,34,fill='white',sw=2.2);F.line(138,156,138,190,w=1.6);F.rect(240,156,36,34,fill='white',sw=2.2);F.line(258,156,258,190,w=1.6)
F.label('òrùlé\n(roof)',280,90,350,40);F.label('fèrèsé\n(window)',276,170,337,150);F.label('ògiri\n(wall)',112,205,50,150);F.label('ìlẹ̀kùn\n(door)',206,226,200,292);F.label('ìpìlẹ̀\n(foundation)',110,250,70,290)
s.fig('3-04',1,F,'The parts of a house','A house with labels: òrùlé, roof; fèrèsé, window; ògiri, wall; ìlẹ̀kùn, door; ìpìlẹ̀, the foundation in the ground.')
# 3-05
F=Figure();Q=cells(F,['mọ́ṣáláṣí\nmosque','ṣọ́ọ̀ṣì\nchurch','ojúbọ\nshrine'],cols=3,h=146,ph=44,size=17)
x,y=Q[0];F.icon('mosque',x,y-44,88)
x,y=Q[1];F.icon('church',x,y-44,88)
x,y=Q[2];F.rect(x-32,y-38,64,38,fill='#e2b48c',sw=2.2);F.polygon([(x-46,y-38),(x+46,y-38),(x,y-80)],fill=YE,w=2.2);F.rect(x-9,y-26,18,26,fill='white',sw=2)
F.rect(20,156,360,42,r=9,fill='lgreen',sw=1.8);tx(F,200,177,'Ẹ̀sìn wa yàtọ̀, ṣùgbọ́n ọ̀rẹ́ ni wá.',17)
s.fig('3-05',1,F,'Places of worship in our community','Three buildings of the same size: mọ́ṣáláṣí, mosque; ṣọ́ọ̀ṣì, church; ojúbọ, shrine, a small round house with a grass roof. Below: Ẹ̀sìn wa yàtọ̀, ṣùgbọ́n ọ̀rẹ́ ni wá.')
# 3-06
F=Figure();F.polygon([(200,60),(176,226),(224,226)],fill='mgrey',w=2.2);F.rect(150,226,100,12,fill='mgrey',sw=2);F.line(76,60,324,60,w=5);F.circle(200,60,8,fill='red')
for x,t,e,L,f in((98,'Ojúṣe òbí','parents',('oúnjẹ àti aṣọ','ilé-ìwé','ìtọ́jú'),'lblue'),(302,'Ojúṣe ọmọ','children',('ọ̀wọ̀','ìwé kíkà','ìrànlọ́wọ́ ní ilé'),'lgreen')):
    F.line(x,60,x-60,98,w=1.8);F.line(x,60,x+60,98,w=1.8);F.rect(x-84,98,168 if x<200 else 168,118,r=8,fill=f,sw=2);tx(F,x,114,t,17);tx(F,x,133,e,14,False);[tx(F,x,155+i*21,q,16,False) for i,q in enumerate(L)]
tx(F,200,20,'Ta ni iṣẹ́ rẹ̀ pọ̀ jù?',18);tx(F,200,40,'Who has more work?',14,False)
s.fig('3-06',1,F,'The balance of duties','A balance with two pans. Left, Ojúṣe òbí, parents: oúnjẹ àti aṣọ, ilé-ìwé, ìtọ́jú. Right, Ojúṣe ọmọ, children: ọ̀wọ̀, ìwé kíkà, ìrànlọ́wọ́ ní ilé. Above: Ta ni iṣẹ́ rẹ̀ pọ̀ jù? Who has more work?')
# 3-09
F=Figure()
for i,(a,b,e) in enumerate((('ewúro','ó korò','it is bitter'),('ariwo','mo ń kàwé','I am reading'),('ata','ó ta','it burns'))):
    y=4+i*96;F.rect(2,y,396,90,r=7,fill=('lgreen','lblue','lred')[i],sw=1.6);kid(F,50,y+84,.76,i!=1,('mred','mblue','mgreen')[i],mouth='sad');tx(F,152,y+22,'N kò fẹ́ràn',16);tx(F,152,y+70,a,17)
    tx(F,232,y+45,'nítorí pé',15);F.arrow(200,y+60,264,y+60,w=2);tx(F,332,y+34,b,17);tx(F,332,y+58,e,14,False)
    x_,y_=(152,y+46)
    if i==0:F.icon('leaf',x_,y_,30)
    if i==1:F.icon('drum',x_,y_,30)
    if i==2:F.path(f'M{x_-18} {y_-4} C{x_-6} {y_-10} {x_+8} {y_-6} {x_+20} {y_+10} C{x_+4} {y_+10} {x_-12} {y_+8} {x_-18} {y_-4} Z',fill='red',w=1.8);F.line(x_-18,y_-4,x_-26,y_-9,w=3,stroke='green')
s.fig('3-09',1,F,'I do not like it, because ...','Three rows with a child who shakes the head. N kò fẹ́ràn ewúro nítorí pé ó korò, bitter leaf, it is bitter. N kò fẹ́ràn ariwo nítorí pé mo ń kàwé, noise, I am reading. N kò fẹ́ràn ata nítorí pé ó ta, pepper, it burns.')
# 3-10
F=Figure();F.rect(2,2,396,216,r=14,fill='#555',sw=2.6);F.rect(14,14,372,192,r=8,fill='white',sw=2)
for i,(a,b,c) in enumerate((('Ta ni?','who','ọmọ kíláàsì kẹrin'),('Kí ni ó ṣẹlẹ̀?','what','wọ́n gbin igi mẹ́ta'),('Níbo?','where','ní ọgbà ilé-ìwé'),('Nígbà wo?','when','ní ọjọ́ Ẹtì'),('Báwo ni ó ṣe parí?','the end','igi náà ń dàgbà'))):
    y=20+i*37;F.rect(20,y,152,32,r=5,fill=('lblue','lred','lgreen','lgrey','lblue')[i],sw=1.5);tx(F,96,y+16,a,15);tx(F,200,y+16,b,14,False);tx(F,304,y+16,c,16,False)
F.line(150,218,130,240,w=4);F.line(250,218,270,240,w=4)
s.fig('3-10',1,F,'Five questions for the news','A television with five rows. Ta ni, who: ọmọ kíláàsì kẹrin. Kí ni ó ṣẹlẹ̀, what: wọ́n gbin igi mẹ́ta. Níbo, where: ní ọgbà ilé-ìwé. Nígbà wo, when: ní ọjọ́ Ẹtì. Báwo ni ó ṣe parí, the end: igi náà ń dàgbà.')
R.figs(s,Figure,tx,pol)
s.save()
