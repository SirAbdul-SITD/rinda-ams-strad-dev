"""p5-yoruba-2025: can run again and again"""
import sys;sys.path[:0]=['/work/ln/tmp/p1-yoruba-2025']
from yy import *
s=Yset('p5-yoruba');k=s.keep;H='/work/ln/tmp/p5-yoruba-2025/';o='p5-yoruba-'
k(o+'1-05',1,5,9);k(o+'1-10',1,7,12);k(o+'3-03',3,3,0);k(o+'3-02',3,5,3)
s.adapt(o+'2-06',1,10,(4,),{'objectives':[('4. tell a proverb and an idiom apart','4. say what a proverb is')],'previous_knowledge':'Pupils know the word ọmọlúwàbí and its qualities and have heard proverbs at home and in tales.',
 'presentation':[(' Remind them: an idiom is a piece of a sentence that changes with the person, a proverb is a whole wise saying.',' Remind them: a proverb is a whole wise saying. We do not change its words, but we choose the right moment for it.')]})
s.adapt(o+'2-10',2,2,(5,),{'previous_knowledge':'Pupils know olùtajà, oníbàárà and the words for buying and selling and can write short sentences about a thing.'})
s.adapt(o+'2-09',2,3,(10,),{'previous_knowledge':'Pupils can read a dialogue with two voices and calculate change. Write three number words first: igba (200), àádọ́ta (50) and ọ̀ọ́dúnrún (300).'})
s.adapt(o+'2-04',2,5,(6,),{'previous_knowledge':'Pupils know workers such as àgbẹ̀, aránṣọ and olùtajà and can say with ń what somebody is doing.'})
s.adapt(o+'3-08',2,8,(13,),{'previous_knowledge':'Pupils know ilé, igi, ajá, òsì and ọ̀tún and can say that a thing is on or under another one.'})
s.text(H+'t1.txt');s.text(H+'t2.txt')
YE='#f2c832';CL='#c98a5e'
def boxt(F,x,y,w,h,L,f,size=16,sub=14):
    F.rect(x,y,w,h,r=7,fill=f,sw=1.8);n=len(L)
    for i,q in enumerate(L):tx(F,x+w/2,y+h/2+(i-(n-1)/2)*20,q,size if i==0 else sub,i==0)
# 1-01
F=Figure()
for i,(a,b,e,c) in enumerate((('iyán','ọbẹ̀ ẹ̀gúsí','melon seed soup','#e8c35a'),('àmàlà','ewédú àti gbẹ̀gìrì','leaf soup and bean soup','#7fb36a'),('ẹ̀bà','ẹ̀fọ́ rírò','vegetable soup','#4c9a4f'),('ìrẹsì','ọbẹ̀ ata','pepper stew','#cc4b32'),('ẹ̀kọ','àkàrà','bean cakes','#d98a4b'))):
    y=2+i*62;F.rect(2,y,396,56,r=7,fill='white',sw=1.6)
    F.path(f'M14 {y+30} C16 {y+50} 58 {y+50} 60 {y+30} Z',fill='lgrey',w=2)
    F.path(f'M18 {y+30} C20 {y+8} 54 {y+8} 56 {y+30} Z',fill=('white','#8a6248','#f0d27a','white','#f7efe0')[i],w=2)
    tx(F,104,y+28,a,18);tx(F,160,y+28,'pẹ̀lú',15,False)
    if i<4:F.path(f'M190 {y+24} C192 {y+48} 236 {y+48} 238 {y+24} Z',fill='white',w=2);F.ellipse(214,y+24,24,8,fill=c,w=2)
    else:[F.ellipse(200+q*14,y+32-(q%2)*9,10,8,fill=c,w=1.8) for q in range(3)]
    tx(F,320,y+20,b,16);tx(F,320,y+40,e,13.2,False)
s.fig('1-01',1,F,'Foods and their partners','Five rows with a plate and a bowl: iyán pẹ̀lú ọbẹ̀ ẹ̀gúsí, melon seed soup; àmàlà pẹ̀lú ewédú àti gbẹ̀gìrì, leaf soup and bean soup; ẹ̀bà pẹ̀lú ẹ̀fọ́ rírò, vegetable soup; ìrẹsì pẹ̀lú ọbẹ̀ ata, pepper stew; ẹ̀kọ pẹ̀lú àkàrà, bean cakes.')
# 1-02
F=Figure();Q=cells(F,['Rẹ ẹ̀wà.\nsoak','Bó èèpo.\ntake off the skins','Lọ ẹ̀wà.\ngrind','Pò ó.\nadd salt and mix','Dín in.\nfry','Jẹ ẹ́.\neat'],cols=3,h=138,ph=44,num=True,size=17)
def bean(x,y,c='#b5764a',k=1):F.ellipse(x,y,7*k,4.6*k,fill=c,w=1.6)
def basin(x,y,c):F.path(f'M{x-44} {y-34} C{x-38} {y} {x+38} {y} {x+44} {y-34} Z',fill='lgrey',w=2.4);F.ellipse(x,y-34,44,10,fill=c,w=2.2)
x,y=Q[0];basin(x,y,'lblue');[bean(x+a,y-34+b) for a,b in((-24,0),(-6,3),(12,-2),(27,2))]
x,y=Q[1];[bean(x+a,y-b,'white',1.4) for a,b in((-40,14),(-20,20),(-34,34))];[F.path(f'M{x+a} {y-b} Q{x+a+8} {y-b-10} {x+a+16} {y-b}',w=2.4,stroke='#b5764a') for a,b in((14,12),(34,20),(20,34))];F.arrow(x-8,y-58,x+22,y-46,w=2)
x,y=Q[2];F.path(f'M{x-50} {y-4} L{x-44} {y-20} L{x+46} {y-26} L{x+52} {y-4} Z',fill='mgrey',w=2.4);F.ellipse(x-4,y-34,27,12,fill='lgrey',w=2.4);F.path(f'M{x+26} {y-24} L{x+48} {y-26} L{x+46} {y-34} L{x+32} {y-32} Z',fill='#f3dfb0',w=1.6);F.arrow(x-30,y-56,x+22,y-56,both=True,w=2) if 0 else F.arrow(x-26,y-58,x+22,y-58,w=2)
x,y=Q[3];basin(x,y,'#f3dfb0');F.line(x+4,y-34,x+30,y-80,w=5,stroke=CL)
x,y=Q[4];F.path(f'M{x-42} {y-40} L{x+42} {y-40} C{x+38} {y-16} {x-38} {y-16} {x-42} {y-40} Z',fill='mgrey',w=2.4);F.line(x+42,y-38,x+60,y-46,w=4);F.ellipse(x,y-40,42,8,fill=YE,w=2);[F.ellipse(x+a,y-42,10,6.5,fill=CL,w=1.8) for a in(-22,0,22)];F.icon('fire',x,y-10,22)
x,y=Q[5];F.ellipse(x-22,y-14,34,9,fill='white',w=2.2);[F.ellipse(x-22+a,y-b,11,8,fill=CL,w=1.8) for a,b in((-14,20),(8,20),(-3,32))];kid(F,x+38,y,.84,True,'mred',arms=((-26,-50),(20,-34)),mouth='laugh')
s.fig('1-02',1,F,'From the bean to the àkàrà','Six pictures. 1: beans in water, Rẹ ẹ̀wà. 2: beans without skins, Bó èèpo. 3: a grinding stone, Lọ ẹ̀wà. 4: a bowl with a stirrer, Pò ó. 5: a pan with oil over a fire, Dín in. 6: a child eats, Jẹ ẹ́.')
# 1-03
F=Figure();F.path('M110 34 C140 18 260 18 290 34 L290 52 C260 66 140 66 110 52 Z',fill=YE,w=2.4);tx(F,200,41,'Ọ̀rọ̀ mi',18)
for x,x2 in((128,70),(200,200),(272,330)):F.line(x,58,x2,104,w=7,stroke=CL)
for x,a,b,c,e,f in((68,'Èrò','opinion','Iyán dára ju\nìrẹsì lọ.','','lblue'),(200,'Ìdí','reason','nítorí pé ó máa\nń yó wa pẹ́','','lgreen'),(332,'Àpẹẹrẹ','example','Bàbá mi máa ń\njẹ iyán.','','lred')):
    F.rect(x-65,104,130,104,r=8,fill=f,sw=1.8);tx(F,x,122,a,18);tx(F,x,142,b,14,False);[tx(F,x,168+i*20,q,15,False) for i,q in enumerate(c.split('\n'))]
s.fig('1-03',1,F,'A speech is a stool with three legs','A stool with the words Ọ̀rọ̀ mi, my speech. Its three legs stand on: Èrò, opinion, Iyán dára ju ìrẹsì lọ; Ìdí, reason, nítorí pé ó máa ń yó wa pẹ́; Àpẹẹrẹ, example, Bàbá mi máa ń jẹ iyán.')
# 1-06
F=Figure();Q=cells(F,['Ó mu omi odò.','Inú rírun mú un.','Ẹ se omi!','Ẹ fi ọṣẹ fọ ọwọ́!'],cols=2,h=150,ph=28,num=True,size=16)
x,y=Q[0];F.path(f'M{x+2} {y} C{x+14} {y-26} {x+30} {y-28} {x+50} {y-28} L{x+92} {y-28} L{x+92} {y} Z',fill='lblue',w=2);[F.path(f'M{x+a} {y-b} Q{x+a+8} {y-b-5} {x+a+16} {y-b} Q{x+a+24} {y-b+5} {x+a+32} {y-b}',w=1.6,stroke='blue') for a,b in((30,12),(52,22))];kid(F,x-30,y,.92,False,'mblue',arms=((18,-60),(14,-64)));F.path(f'M{x-20} {y-66} L{x-10} {y-66} L{x-12} {y-54} L{x-18} {y-54} Z',fill='lblue',w=1.6)
x,y=Q[1];kid(F,x-26,y,.95,False,'mblue',arms=((2,-40),(8,-38)),mouth='sad');who(F,x+36,y,1.06,shirt='mgreen',hat='cap',arms=((-30,-62),(20,-34)),mouth='sad')
x,y=Q[2];pic(F,'pot',x,y-46,62);F.icon('fire',x,y-12,26);[F.path(f'M{x+a} {y-80} Q{x+a-6} {y-88} {x+a} {y-96} Q{x+a+6} {y-103} {x+a} {y-110}',w=2) for a in(-16,0,16)]
x,y=Q[3];tapp(F,x+34,y,1.15);kid(F,x-22,y,.95,False,'mblue',arms=((26,-44),(28,-50)));F.icon('soap',x-66,y-20,34)
s.fig('1-06',1,F,'Kúnlé and the water','Four pictures. 1: Kúnlé drinks at the river, Ó mu omi odò. 2: he holds his stomach, his father stands beside him, Inú rírun mú un. 3: a pot of water boils on the fire, Ẹ se omi! 4: he washes his hands with soap, Ẹ fi ọṣẹ fọ ọwọ́!')
# 1-08
F=Figure();c=46
def cw(x,y,t,f='white'):F.rect(x,y,c,c,fill=f,sw=2);tx(F,x+c/2,y+c/2,t,18)
tx(F,60,14,'A',18);[cw(20+i*c,30,t,YE if i==0 else 'white') for i,t in enumerate(('ì','kò','kò'))];[cw(20,30+i*c,t) for i,t in((1,'rẹ'),(2,'sì'))]
tx(F,290,14,'B',18);[cw(220+i*c,30,t,YE if i==2 else 'white') for i,t in enumerate(('à','kà','bà'))];cw(220+2*c,30+c,'tà')
pic(F,'pot',124,112,50);F.icon('rice',38+58,162-6,1) if 0 else F.icon('rice',112,156,44)
pic(F,'zip',0,0,1) if 0 else None
F.line(236,92,236,166,w=3);F.line(262,92,262,166,w=3);[F.line(236,100+q*14,262,100+q*14,w=2.4) for q in range(5)];F.icon('shoe',334,152,48)
s.fig('1-08',1,F,'Two crosswords of syllables','Each box holds a syllable. A: ì-kò-kò across and ì-rẹ-sì down share ì; beside them a pot and a bowl of rice. B: à-kà-bà across and bà-tà down share bà; beside them a ladder and a shoe.')
# 1-09
F=Figure();F.path('M176 250 C190 200 186 150 184 118 L216 118 C214 150 210 200 224 250 Z',fill=CL,w=2.4);F.line(20,250,380,250,w=2)
for x,y in((74,150),(110,70),(290,70),(326,150)):F.path(f'M200 {y+52} Q{(200+x)/2} {y+44} {x} {y+10}',w=6,stroke=CL)
F.line(200,120,200,50,w=6,stroke=CL)
for x,y,a,e in((200,30,'òtítọ́','truth'),(78,78,'ọ̀wọ̀','respect'),(322,78,'ìrẹ̀lẹ̀','humility'),(72,158,'iṣẹ́','work'),(328,158,'ìrànlọ́wọ́','help')):F.ellipse(x,y,66,29,fill='lgreen',w=2);tx(F,x,y-8,a,18);tx(F,x,y+12,e,14,False)
F.rect(132,256,136,30,r=6,fill='white',sw=1.6);tx(F,200,271,'ìwà rere',18)
s.fig('1-09',1,F,'The tree of good character','A tree with the root ìwà rere and five leaves: òtítọ́, truth; ọ̀wọ̀, respect; ìrẹ̀lẹ̀, humility; iṣẹ́, work; ìrànlọ́wọ́, help.')
# 2-01
F=Figure()
for i,(t,a,b,r,w,f) in enumerate((('ọsàn','600','800','800 − 600 = 200','ÈRÈ','lgreen'),('tòmátò','500','350','500 − 350 = 150','ÀDÁNÙ','lred'))):
    y=2+i*134;F.rect(2,y,396,128,r=7,fill='white',sw=1.6);F.icon(('orange','tomato')[i],46,y+48,56);tx(F,46,y+100,t,16)
    boxt(F,96,y+14,88,56,['rà','₦'+a],'lgrey',17,16);F.arrow(190,y+42,218,y+42,w=2.6);boxt(F,224,y+14,88,56,['tà','₦'+b],'lgrey',17,16)
    tx(F,204,y+98,r,18);F.rect(320,y+72,70,48,r=6,fill=f,sw=1.8);tx(F,355,y+96,w,15)
    F.arrow(355,(y+62 if i==0 else y+16),355,(y+16 if i==0 else y+62),w=4,stroke=('green','red')[i])
s.fig('2-01',1,F,'Profit and loss','Two rows. Oranges, ọsàn: bought, rà, for ₦600, sold, tà, for ₦800; 800 − 600 = 200, èrè, arrow up. Tomatoes, tòmátò: bought for ₦500, sold for ₦350; 500 − 350 = 150, àdánù, arrow down.')
# 2-04
F=Figure()
for i,(a,b) in enumerate((('Ta ni ó ń sọ̀rọ̀?','Túndé àti Àìná'),('Níbo ni wọ́n wà?','ní ibùdókọ̀'),('Kí ni ìṣòro náà?','owó ọkọ̀ sọnù'),('Kí ni wọ́n ṣe?','Àìná yá a ní owó'),('Báwo ni ó ṣe parí?','wọ́n jọ lọ sí ilé'))):
    y=2+i*48;F.circle(20,y+20,15,fill='lgrey',w=1.8);tx(F,20,y+20,str(i+1),16);F.rect(42,y,172,40,r=6,fill='lblue',sw=1.6);tx(F,128,y+20,a,16);F.arrow(216,y+20,236,y+20,w=2);F.rect(240,y,158,40,r=6,fill='white',sw=1.6);tx(F,319,y+20,b,16,False)
s.fig('2-04',1,F,'The outline of a dialogue','Five questions with key words: 1 Ta ni ó ń sọ̀rọ̀, Túndé àti Àìná; 2 Níbo ni wọ́n wà, ní ibùdókọ̀; 3 Kí ni ìṣòro náà, owó ọkọ̀ sọnù; 4 Kí ni wọ́n ṣe, Àìná yá a ní owó; 5 Báwo ni ó ṣe parí, wọ́n jọ lọ sí ilé.')
# 2-06
F=Figure();tx(F,96,14,'ní àtijọ́',17);tx(F,304,14,'lónìí',17)
def tractor(x,y):
    F.circle(x+20,y-20,20,fill='mgrey',w=2.6);F.circle(x+20,y-20,7,fill='white',w=2);F.circle(x-30,y-11,11,fill='mgrey',w=2.6);F.rect(x-40,y-42,44,20,fill='red',sw=2.2);F.path(f'M{x+4} {y-30} L{x+4} {y-64} L{x+34} {y-64} L{x+34} {y-40}',w=3);F.line(x-28,y-42,x-28,y-56,w=3)
for i,(a,ea,b,eb) in enumerate((('ọkọ́','hoe','tírákítọ̀','tractor'),('abẹ́rẹ́','needle','ẹ̀rọ ìránṣọ','sewing machine'),('kànga','well','ẹ̀rọ omi','water pump'),('ẹsẹ̀','feet','ọkọ̀','vehicle'))):
    y=28+i*84;F.rect(2,y,186,78,r=6,fill='white',sw=1.6);F.rect(212,y,186,78,r=6,fill='white',sw=1.6);F.arrow(190,y+39,210,y+39,w=2.4)
    tx(F,136,y+30,a,17);tx(F,136,y+52,ea,14,False);tx(F,344,y+30,b,16);tx(F,344,y+52,eb,14,False)
    if i==0:hoe(F,48,y+40,.8) if 0 else pic(F,'hoe',48,y+40,60);tractor(258,y+72)
    if i==1:F.path(f'M24 {y+62} L74 {y+16}',w=3.4);F.ellipse(72,y+18,5,3,fill='white',w=1.6);F.path(f'M72 {y+18} C94 {y+10} 84 {y+50} 60 {y+58}',w=1.8,stroke='red');F.rect(222,y+58,62,6,fill=CL);F.path(f'M230 {y+58} L230 {y+26} L276 {y+26} L276 {y+40} L262 {y+40} L262 {y+58} L254 {y+58} L254 {y+40} L244 {y+40} L244 {y+58} Z',fill='mgrey',w=2.2)
    if i==2:F.icon('well',48,y+40,62);F.rect(232,y+24,14,46,fill='mgrey',sw=2);F.path(f'M246 {y+30} L268 {y+30} L268 {y+40}',w=5);F.line(239,y+24,262,y+10,w=4);F.line(268,y+44,268,y+58,w=2.4,stroke='blue');F.path(f'M256 {y+58} L280 {y+58} L277 {y+72} L259 {y+72} Z',fill='lblue',w=2)
    if i==3:who(F,48,y+74,.66,shirt='mblue',legs=((-14,0),(13,0)));F.icon('bus',252,y+44,66)
s.fig('2-06',1,F,'In old times and today','Four rows. Ọkọ́, hoe, and tírákítọ̀, tractor. Abẹ́rẹ́, needle, and ẹ̀rọ ìránṣọ, sewing machine. Kànga, well, and ẹ̀rọ omi, water pump. Ẹsẹ̀, feet, and ọkọ̀, vehicle.')
# 2-07
F=Figure();F.rect(24,14,82,140,r=10,fill='#444',sw=2.4);F.rect(32,28,66,96,fill='lblue',sw=1.6);F.circle(65,139,7,fill='white',w=1.8);[F.rect(38+q%3*20,36+q//3*28,14,20,r=3,fill=('lred','lgreen',YE)[(q+q//3)%3],sw=1.4) for q in range(9)]
F.rect(174,10,168,104,r=5,fill='#444',sw=2.4);F.rect(184,20,148,84,fill='white',sw=1.6);[F.line(194,36+q*14,(320,300,314,270)[q],36+q*14,w=2,stroke='blue') for q in range(4)];F.rect(244,114,28,14,fill='mgrey',sw=1.6);F.rect(180,132,156,30,r=3,fill='lgrey',sw=2);[F.rect(186+q*12.3,136+r*8,10,6,fill='white',sw=.9) for q in range(12) for r in range(3)];F.ellipse(364,150,13,17,fill='lgrey',w=2);F.line(364,133,364,146,w=1.4)
for x,a,L in((82,'fóònù',('A ń fi pe ènìyàn.','We call people.')),(288,'kọ̀ǹpútà',('A ń fi kọ̀wé.','We write.'))):tx(F,x,182,a,20);tx(F,x,206,L[0],16);tx(F,x,226,L[1],14,False)
s.fig('2-07',1,F,'The telephone and the computer','Left a mobile telephone, fóònù: A ń fi pe ènìyàn, we call people. Right a computer with screen, keys and mouse, kọ̀ǹpútà: A ń fi kọ̀wé, we write.')
# 2-09
F=Figure();F.rect(40,20,320,190,fill='white',sw=2.4);F.polygon([(40,210),(360,210),(396,256),(4,256)],fill='#ead9c4',w=2.4)
F.rect(70,120,20,1,fill='white') if 0 else None
F.rect(150,44,66,56,fill='lblue',sw=2.4);F.line(183,44,183,100,w=2);F.line(150,72,216,72,w=2)
F.rect(292,84,50,126,fill=CL,sw=2.4);F.dot(302,150,3.4);F.ellipse(252,84,18,26,fill='lgrey',w=2.6);F.line(244,76,256,94,w=1.4)
F.line(110,20,110,34,w=2);F.circle(110,43,10,fill=YE,w=2)
F.rect(22,186,122,18,fill='mblue',sw=2.2);F.rect(14,150,10,82,fill=CL,sw=2);F.line(144,186,144,226,w=5);F.rect(20,204,126,10,fill=CL,sw=2);F.ellipse(46,178,20,10,fill='white',w=2.2)
F.rect(176,176,70,8,fill=CL,sw=2);F.line(184,184,184,234,w=4);F.line(238,184,238,234,w=4)
F.line(262,150,262,236,w=4);F.rect(262,192,34,7,fill=CL,sw=2);F.line(294,198,294,236,w=4)
F.label('gíloòbù',104,38,72,4);F.label('fèrèsé',183,50,196,4);F.label('dígí',254,62,268,4);F.label('ìlẹ̀kùn',330,96,364,-6) if 0 else F.label('ìlẹ̀kùn',330,100,344,4)
F.label('ibùsùn',90,196,60,282);F.label('ìrọ̀rí',40,176,46,132) if 0 else F.label('ìrọ̀rí',44,172,72,110);F.label('tábìlì',210,184,196,282);F.label('àga',278,196,304,282)
s.fig('2-09',1,F,'A room with labels','A room: gíloòbù, light bulb, hangs from the ceiling; fèrèsé, window; dígí, mirror on the wall; ìlẹ̀kùn, door on the right; ibùsùn, bed on the left with ìrọ̀rí, pillow; tábìlì, table; àga, chair.')
# 2-10
F=Figure();Q=cells(F,['Fọ eyín rẹ\nlẹ́ẹ̀mejì.','Dín súùtì kù.','Lọ rí\ndókítà eyín.'],cols=3,h=150,ph=0,num=True) if 0 else None
F=Figure();Q=cells(F,['']*3,cols=3,h=158,ph=48,num=True)
for (x,y),t in zip(Q,('Fọ eyín rẹ\nlẹ́ẹ̀mejì.','Dín súùtì kù.','Lọ rí\ndókítà eyín.')):[tx(F,x,y+24+(j-t.count(chr(10))/2)*20,q,16) for j,q in enumerate(t.split(chr(10)))]
def tooth(x,y,k=1):
    with F.at(x,y,k):F.path('M-26 -22 C-26 -40 -10 -38 0 -32 C10 -38 26 -40 26 -22 C26 -4 18 0 16 20 C14 34 6 32 4 14 C2 6 -2 6 -4 14 C-6 32 -14 34 -16 20 C-18 0 -26 -4 -26 -22 Z',fill='white',w=2.6)
x,y=Q[0];tooth(x-18,y-46,.95);F.rect(x+12,y-84,12,70,r=3,fill='mblue',sw=2);F.rect(x+2,y-84,10,24,fill='white',sw=1.8);[F.line(x+2,y-80+q*5,x+12,y-80+q*5,w=1.2) for q in range(5)]
x,y=Q[1]
for a,b,f in((-24,30,'mred'),(22,56,YE)):F.polygon([(x+a-12,y-b),(x+a-26,y-b-11),(x+a-26,y-b+11)],fill=f,w=2);F.polygon([(x+a+12,y-b),(x+a+26,y-b-11),(x+a+26,y-b+11)],fill=f,w=2);F.circle(x+a,y-b,13,fill=f,w=2.2)
F.arrow(x+44,y-34,x+44,y-6,w=4,stroke='red')
x,y=Q[2];who(F,x+24,y,1.06,shirt='white',arms=((-34,-58),(20,-34)));tooth(x-28,y-52,.8);F.circle(x-22,y-64,4,fill='ink',w=1)
s.fig('2-10',1,F,'Three rules for healthy teeth','Three pictures. 1: a tooth and a brush, Fọ eyín rẹ lẹ́ẹ̀mejì. 2: two sweets and an arrow down, Dín súùtì kù. 3: a dentist points to a tooth with a black hole, Lọ rí dókítà eyín.')
# 3-01
F=Figure();tab(F,2,2,[142,122,132],[['Ọdún','Níbo? / Ta ni?','Kí ló dé?'],['Ọdún Ọ̀ṣun','Òṣogbo','ìrántí, ẹ̀sìn'],['Iṣu Tuntun','many towns','ìkórè (harvest)'],['Ọdún Eégún','Yoruba towns','ìrántí, ẹ̀sìn'],['Ọdún Iléyá','Muslims','ẹ̀sìn (religion)'],['Kérésìmesì','Christians','ẹ̀sìn (religion)'],['Ọjọ́ Òmìnira','all Nigeria','orílẹ̀-èdè (nation)']],hs=38,size=15,fills=[['lgrey']*3]+[[c]*3 for c in('lblue','lgreen','lblue','lblue','lblue',YE)])
s.fig('3-01',1,F,'A table of festivals','A table with name, place or people, and reason. Ọdún Ọ̀ṣun, Òṣogbo, ìrántí and ẹ̀sìn. Iṣu Tuntun, many towns, ìkórè, harvest. Ọdún Eégún, Yoruba towns, ìrántí and ẹ̀sìn. Ọdún Iléyá, Muslims, ẹ̀sìn. Kérésìmesì, Christians, ẹ̀sìn. Ọjọ́ Òmìnira, all Nigeria, orílẹ̀-èdè, nation.')
# 3-02
F=Figure();Q=cells(F,['Wọ́n gbá ọ̀nà.','Wọ́n gbé iṣu wá.','Ọba jẹ iṣu.','Wọ́n gún iyán.','Wọ́n kó pàǹtírí jọ.'],cols=3,h=134,ph=30,num=True,size=14)
x,y=Q[0];who(F,x-16,y,.9,shirt='mblue',arms=((10,-42),(26,-40)));F.line(x+6,y-52,x+20,y-22,w=3);F.path(f'M{x+16} {y-24} L{x+26} {y-20} L{x+44} {y-2} L{x+18} {y-2} Z',fill=YE,w=2)
x,y=Q[1];who(F,x,y,.88,shirt='mgreen',arms=((-16,-88),(16,-88)),legs=((-14,0),(12,0)));F.icon('yam',x,y-90,44)
x,y=Q[2];who(F,x-16,y,.92,shirt='red',arms=((-20,-34),(12,-70)));F.polygon([(x-32,y-86),(x-34,y-102),(x-24,y-95),(x-16,y-106),(x-8,y-95),(x+2,y-102),(x,y-86)],fill=YE,w=2);F.icon('yam',x+36,y-22,46);F.ellipse(x-2,y-66,5,4,fill='white',w=1.6)
x,y=Q[3];who(F,x-34,y,.9,dress='mred',hat='tie',arms=((24,-66),(26,-60)));pic(F,'mortar',x+8,y-22,46);kid(F,x+44,y,.7,False,'mblue',arms=((-24,-80),(24,-80)),mouth='laugh')
x,y=Q[4];kid(F,x-26,y,.88,True,'mgreen',arms=((-20,-34),(28,-48)));F.path(f'M{x+10} {y-34} L{x+52} {y-34} L{x+45} {y} L{x+17} {y} Z',fill=CL,w=2.2);[F.polygon([(x+a,y-34),(x+a+7,y-42),(x+a+12,y-35)],fill='white',w=1.6) for a in(14,30)]
s.fig('3-02',1,F,'The day of the new yam','Five pictures. 1: a man sweeps the road. 2: a farmer brings a yam on his head. 3: the king with a crown eats a piece of yam. 4: a woman pounds yam and a child dances. 5: a girl gathers rubbish in a basket.')
# 3-04
F=Figure();tab(F,2,2,[104,146,146],[['','Orin ìbílẹ̀','Orin òde òní'],['Who made it?','often unknown','one singer, a band'],['We hear it','from people','from machines'],['Instruments','',''],['It tells of','joy, love, work, advice','joy, love, work, advice']],hs=[32,40,40,96,40],size=14)
F.icon('drum',142,142,48);pic(F,'gourd',210,142,52)
tx(F,176,184,'gángan, ṣẹ̀kẹ̀rẹ̀',14);F.ellipse(296,152,17,14,fill=CL,w=2.2);F.ellipse(296,134,12,10,fill=CL,w=2.2);F.circle(296,148,5,fill='ink');F.line(296,124,296,98+20,w=5);F.rect(326,124,58,34,fill='white',sw=2);[F.line(326+q*9.6,124,326+q*9.6,158,w=1.4) for q in range(1,6)];[F.rect(332.5+q*9.6,124,6,20,fill='ink',sw=0) for q in(0,1,3,4)]
tx(F,325,184,'gìtá, píánò',14)
s.fig('3-04',1,F,'Old and new songs','A table. Orin ìbílẹ̀: often unknown who made it, heard from people, gángan and ṣẹ̀kẹ̀rẹ̀. Orin òde òní: one singer or a band, heard from machines, gìtá and píánò. Both tell of joy, love, work and advice.')
# 3-06
F=Figure();F.rect(2,2,396,250,r=8,fill='white',sw=1.6);F.line(10,196,390,196,w=1.6)
def fam(x,y,man):
    who(F,x,y,1.62,shirt='white' if man else 'lblue',dress=None if man else 'lblue',arms=((-20,-34),(20,-34)) if man else ((-14,-46),(14,-46)))
fam(96,196,True)
F.polygon([(80,88),(112,88),(124,142),(68,142)],fill='lblue',w=2.4);F.rect(82,142,12,46,fill='mblue',sw=2);F.rect(98,142,12,46,fill='mblue',sw=2)
F.path('M80 50 L82 30 C94 26 104 26 112 34 L112 50 Z',fill='mblue',w=2.4)
fam(284,196,False);F.rect(254,136,60,52,fill='mblue',sw=2.4);gele(F,284,44,1.5,'mblue')
F.ellipse(284,120,27,12,fill='white',w=2.4);F.circle(308,114,10,fill='#f0d3bd',w=2.2)
F.label('fìlà: dé',108,40,152,24);F.label('bùbá: wọ',114,112,152,96);F.label('ṣòkòtò: wọ',108,170,152,176);F.label('gèlè: wé',300,34,338,20);F.label('aṣọ funfun',312,118,338,92) if 0 else None;F.label('ìró: ró',312,164,342,170)
tx(F,96,216,'Bàbá ọmọ',17);tx(F,284,216,'Ìyá ọmọ àti ọmọ',17);tx(F,200,238,'aṣọ funfun fún ọmọ: soft and white',14,False)
s.fig('3-06',1,F,'A family on the naming day','Left Bàbá ọmọ, the father: fìlà, dé; bùbá, wọ; ṣòkòtò, wọ. Right Ìyá ọmọ, the mother, with the baby in a white cloth: gèlè, wé; ìró, ró.')
# 3-07
F=Figure();panel(F,2,2,396,246);F.line(10,238,390,238,w=1.6);who(F,72,238,1.18,shirt='mblue',arms=((-20,-34),(26,-52)));who(F,330,238,1.18,dress='mred',hat='tie',arms=((-28,-56),(20,-34)));tablef(F,204,238,150) if 0 else None
F.rect(136,190,132,8,fill=CL,sw=2);F.line(146,198,146,238,w=4);F.line(258,198,258,238,w=4);[F.icon('tomato',164+q*26,180,26) for q in range(4)];F.icon('tomato',177,160,26);F.icon('tomato',203,160,26);F.icon('tomato',229,160,26)
say(F,10,10,184,48,'Ó ti wọ́n jù, mà.\nẸ jọ̀ọ́, ẹ dín in kù.',(78,112),bold=True);say(F,210,10,180,48,'Ó dára, ẹ mú\nẹgbẹ̀rin náírà wá.',(322,100),bold=True)
tx(F,202,110,'₦1000',18);F.line(172,110,232,110,w=3,stroke='red');tx(F,202,134,'₦800',18)
tx(F,82,262,'oníbàárà (customer)',15);tx(F,316,262,'olùtajà (seller)',15)
s.fig('3-07',1,F,'A friendly bargain','A customer, oníbàárà, and a seller, olùtajà, at a stall with tomatoes. The price ₦1000 is crossed out, below stands ₦800. The customer: Ó ti wọ́n jù, mà. Ẹ jọ̀ọ́, ẹ dín in kù. The seller: Ó dára, ẹ mú ẹgbẹ̀rin náírà wá.')
# 3-08
F=Figure()
for x,t,e,G,B,f in((2,'Eré ìta','games outside',('gives strength','we meet friends'),('rain','one can fall'),'lgreen'),(204,'Eré orí fóònù','games on the telephone',('in the house','some teach sums'),('tired eyes','costs data'),'lblue')):
    F.rect(x,2,194,250,r=8,fill=f,sw=1.8);tx(F,x+97,20,t,18);tx(F,x+97,40,e,14,False)
    if x<50:F.icon('ball',x+97,76,46)
    else:F.rect(x+80,52,34,50,r=5,fill='#444',sw=2);F.rect(x+85,59,24,32,fill='white',sw=1.2)
    for i,(q,g) in enumerate([(q,1) for q in G]+[(q,0) for q in B]):
        y=114+i*34;F.rect(x+8,y,178,28,r=5,fill='white',sw=1.3);tx(F,x+24,y+14,'+' if g else '−',20);tx(F,x+106,y+14,q,15,False)
s.fig('3-08',1,F,'Reasons for both sides','Two columns. Eré ìta, games outside: plus gives strength, we meet friends; minus rain, one can fall. Eré orí fóònù, games on the telephone: plus in the house, some teach sums; minus tired eyes, costs data.')
# 3-09
F=Figure();F.path('M4 212 C60 206 90 60 200 56 C310 60 340 206 396 212 Z',fill='lgreen',w=2.2)
for x,y,a,e,f in((58,196,'ìkíni','greeting','lblue'),(104,118,'ìṣòro','problem','lred'),(200,40,'ìbéèrè àti ìdáhùn','question and answer',YE),(296,118,'ojútùú','solution','white'),(342,196,'ìdágbére','goodbye','lblue')):
    w=178 if x==200 else 112;F.rect(x-w/2,y-23,w,46,r=8,fill=f,sw=1.8);tx(F,x,y-8,a,17);tx(F,x,y+12,e,14,False)
F.arrow(72,170,84,146,w=2.4);F.arrow(122,92,140,68,w=2.4);F.arrow(260,68,278,92,w=2.4);F.arrow(316,146,328,170,w=2.4)
s.fig('3-09',1,F,'The hill of a dialogue','A hill with five signs: ìkíni, greeting; ìṣòro, problem; on the top ìbéèrè àti ìdáhùn, question and answer; ojútùú, solution; ìdágbére, goodbye.')
# 3-10
F=Figure();T_=(('Oúnjẹ àti\nìlera','lgreen'),('Ìwà','lblue'),('Kárà-\nkátà','lred'),('Ìmọ̀-ẹ̀rọ','lgrey'),('Àṣà àti\nọ̀rọ̀',YE))
for i,(t,f) in enumerate(T_):
    x=2+i*79.2;F.rect(x,2,77,50,r=5,fill=f,sw=1.8);[tx(F,x+38.5,27+(j-t.count(chr(10))/2)*18,q,14.5) for j,q in enumerate(t.split(chr(10)))]
    for r in range(3):F.rect(x,58+r*54,77,48,r=5,fill='white',sw=1.8);tx(F,x+38.5,82+r*54,str(r+1),24)
s.fig('3-10',1,F,'The board of the quiz','Five columns: Oúnjẹ àti ìlera, Ìwà, Kárà-kátà, Ìmọ̀-ẹ̀rọ, Àṣà àti ọ̀rọ̀. Under each three fields with 1, 2 and 3 points.')
s.save()
