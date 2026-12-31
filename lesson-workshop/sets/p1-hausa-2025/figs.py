import sys;sys.path[:0]=['/work/ln/tmp/p1-hausa-2025']
from art import *
import art
N='p1-hausa-2025';S=Set(N)
def fig(i,F,t,a,n=1):S.add(f'{N}-{i}',n,F,t,a)
# 1-03
F=Figure();g=190;ground(F,4,396,g);F.rect(4,40,96,66,fill='mgreen',sw=3);T(F,52,73,'Aji 1',color='white',size=18)
kid(F,112,g,1.12,True,'mred',arms=((-18,-36),(22,-54)))
for x,gi,c in((222,False,'mblue'),(282,True,'lgreen'),(342,False,'mgreen')):kid(F,x,g,.8,gi,c,arms=((-16,-36),(16,-36)))
balloon(F,128,8,150,34,'Lafiya lau. Ku zauna.',128,82,14);balloon(F,214,50,180,34,'Ina kwana, malama?',286,112,16)
T(F,112,g+16,'malama',bold=True,size=16);T(F,282,g+16,'yara',bold=True,size=16)
fig('1-03',F,'Ina kwana, malama?','A teacher stands before three standing pupils. The pupils say: Ina kwana, malama? The teacher answers: Lafiya lau. Ku zauna.')
# 1-06
F=Figure();F.path('M200 36 C160 14 90 16 30 30 L30 208 C90 196 160 194 200 214 C240 194 310 196 370 208 L370 30 C310 16 240 14 200 36 Z',fill='white');F.line(200,36,200,214)
F.rect(54,48,118,84,r=4,fill='lblue',sw=1.6);sun(F,150,66,8);tree(F,86,130,.6);kid(F,128,130,.52,True,'mred')
T(F,113,154,'hoto (picture)',bold=True)
F.circle(228,64,6,fill='red',stroke='red')
for i in range(4):F.arrow(240,64+i*34,350,64+i*34,w=3,stroke='blue')
for i in range(3):F.path(f'M350 {70+i*34} L236 {92+i*34}',stroke='grey',w=1.4,dash=True)
F.path('M30 208 C90 196 160 194 200 214 C240 194 310 196 370 208 L370 216 C310 204 240 204 200 222 C160 204 90 204 30 216 Z',fill='mred',w=1.8)
T(F,300,236,'shafi (page)',bold=True);T(F,100,236,'bango (cover)',bold=True);F.line(100,226,100,212,w=1.4);F.line(300,226,300,198,w=1.4)
T(F,232,42,'hagu',bold=True);T(F,346,42,'dama',bold=True)
fig('1-06',F,'Littafina','An open book. On the left page there is a picture, hoto. On the right page a red dot shows where we begin; arrows run from left, hagu, to right, dama, line under line. The red edge is the cover, bango.')
# 2-07
F=Figure();grid(F,[('lion','zaki'),('elephant','giwa'),('monkey','biri'),('kura','kura'),('zomo','zomo'),('barewa','barewa')],3,80,y=46,row=122)
fig('2-07',F,'Dabbobin daji','Six pictures with Hausa names: zaki, a lion; giwa, an elephant; biri, a monkey; kura, a hyena; zomo, a hare; barewa, a gazelle.')
# 3-02
F=Figure()
def train(y,parts,p):
    pic(F,p,40,y+4,60);x=84;w=60
    F.path(f'M{x} {y+22} L{x} {y-6} L{x+18} {y-6} L{x+18} {y-24} L{x+44} {y-24} L{x+44} {y+22} Z',fill='mblue');F.rect(x+24,y-18,14,14,fill='white',sw=1.4);F.rect(x+4,y-20,8,14,fill='ink',sw=1)
    for q in(x+11,x+34):F.circle(q,y+25,7,fill='grey',w=1.8)
    for i,t in enumerate(parts):
        a=x+54+i*(w+6);F.line(a-10,y+14,a,y+14,w=3);F.rect(a,y-18,w,38,r=4,fill=('lred','lgreen')[i%2],sw=1.8);T(F,a+w/2,y+1,t,bold=True,size=22)
        for q in(a+15,a+w-15):F.circle(q,y+25,7,fill='grey',w=1.8)
    ground(F,76,396,y+33);T(F,236,y+48,''.join(parts),bold=True,size=18)
PIC['aboki']=lambda F:(kid(F,-20,46,.86,False,'mblue',arms=((-14,-34),(18,-52))),kid(F,22,46,.86,True,'mred',arms=((-18,-52),(14,-34))))
train(34,['ri','ga'],'riga');train(134,['ku','je','ra'],'chair');train(234,['a','bo','ki','na'],'aboki')
fig('3-02',F,'Jirgin gaɓoɓi (a train of syllables)','Three trains with a syllable on each wagon. ri and ga: riga, a shirt. ku, je and ra: kujera, a chair. a, bo, ki and na: abokina, my friend.')
# 3-03
F=Figure()
def cube(x,y,s,c):F.polygon([(x,y),(x+s,y),(x+s,y+s),(x,y+s)],fill=c);F.polygon([(x,y),(x+s*.35,y-s*.35),(x+s*1.35,y-s*.35),(x+s,y)],fill='white');F.polygon([(x+s,y),(x+s*1.35,y-s*.35),(x+s*1.35,y+s*.65),(x+s,y+s)],fill='mgrey')
for i,x,y,m,g in cells(F,("da'ira (circle)","murabba'i (square)",'akwati (box)','dala (pyramid)'),2,192,120,38,size=16):
    if i==0:F.circle(x+56,y+60,40,fill='lblue');F.circle(x+140,y+60,34,fill='white');F.circle(x+140,y+60,22,fill='lgrey',w=1.6);T(F,x+140,y+106,'plate')
    if i==1:F.rect(x+16,y+22,76,76,fill='lgreen');F.rect(x+112,y+26,60,60,fill='white');F.rect(x+118,y+32,48,48,fill='lblue',sw=1.4);F.line(x+142,y+32,x+142,y+80,w=2);F.line(x+118,y+56,x+166,y+56,w=2);T(F,x+142,y+104,'window')
    if i==2:cube(x+12,y+44,56,'lred');cube(x+112,y+42,48,TAN);F.rect(x+130,y+42,12,48,fill='white',sw=1.2);T(F,x+142,y+106,'carton')
    if i==3:
        F.polygon([(x+52,y+20),(x+10,y+92),(x+70,y+102)],fill=YE);F.polygon([(x+52,y+20),(x+70,y+102),(x+94,y+84)],fill=TAN)
        for r in range(4):
            for c in range(4-r):F.ellipse(x+118+r*8+c*16,y+80-r*13,9,7,fill=TAN,w=1.4)
        T(F,x+142,y+102,'pile of bags')
fig('3-03',F,"Siffofi huɗu","Four boxes. Da'ira, a circle, and a plate. Murabba'i, a square, and a window. Akwati, a box, and a carton. Dala, a pyramid, and bags piled up like a pyramid.")
# 3-05
F=Figure()
for i,(p,t) in enumerate((('car',['Ga','mota.']),('m',['Musa','yana','wasa.']),('d',['Mama','tana','dafa','miya.']))):
    y=4+i*104;F.rect(4,y,104,96,r=5,fill='white',sw=1.6);g=y+88
    if p=='car':pic(F,'car',56,y+50,78)
    if p=='m':kid(F,44,g,.8,False,'mblue',legs=((-8,0),(16,-8)),arms=((-18,-46),(18,-50)));F.circle(84,g-9,9,fill='white')
    if p=='d':kid(F,34,g,.86,True,'mred',arms=((-14,-34),(26,-44)));F.path(f'M62 {g-12} C58 {g-20} 68 {g-22} 70 {g-28} C78 {g-20} 88 {g-20} 86 {g-12} Z',fill='red',w=1.4);F.path(f'M56 {g-40} L94 {g-40} C98 {g-16} 88 {g-12} 75 {g-12} C62 {g-12} 52 {g-16} 56 {g-40} Z',fill='mgrey');F.line(58,g-44,70,g-34,w=3)
    w=66;x=116
    for j,q in enumerate(t):F.rect(x+j*(w+5),y+28,w,40,r=5,fill=('lblue','lred','lgreen',YE)[j],sw=1.6);T(F,x+j*(w+5)+w/2,y+48,q,bold=True,size=18)
fig('3-05',F,'Kalma biyu, uku, huɗu','Three pictures with sentences, each word on its own card. A car: Ga mota. A boy with a ball: Musa yana wasa. A woman who cooks: Mama tana dafa miya.')
# 3-07
F=Figure()
for i,(t,s,c) in enumerate((('Musa yana wasa','.','lgreen'),('Musa yana wasa','?','lred'))):
    x=4+i*200;F.rect(x,4,192,210,r=6,fill='white',sw=1.6);g=170;ground(F,x+4,x+188,g)
    if i==0:kid(F,x+60,g,.94,True,'mred',arms=((-14,-34),(26,-52)));kid(F,x+130,g,.8,False,'mblue',legs=((-8,0),(16,-8)),arms=((-18,-46),(18,-50)));F.circle(x+168,g-9,9,fill='white')
    else:kid(F,x+60,g,.94,True,'mred',arms=((-24,-56),(24,-56)));F.rect(x+118,70,58,100,fill='mred');F.dot(x+128,122,3)
    F.rect(x+8,14,176,36,r=16,fill=c,sw=1.6)
    T(F,x+86,32,t,bold=True,size=17);T(F,x+168,31,s,bold=True,size=30,color='red');T(F,x+96,g+24,('It tells.','It asks.')[i],bold=True)
fig('3-07',F,'Faɗi da tambaya','Left a girl points to Musa, who plays with a ball: Musa yana wasa, with a full stop. It tells. Right the girl stands before a closed door with open hands: Musa yana wasa, with a question mark. It asks.')
# 3-09
F=Figure()
for i,x,y,m,g in cells(F,('tuta\n(flag)','tambarin ƙasa\n(coat of arms)','ƙasa: Nijeriya\n(country)','kuɗi: naira\n(money)'),2,192,124,46,size=15):
    if i==0:flag(F,x+62,y+18,90,54,100)
    if i==1:coat(F,m,y+66,.96)
    if i==2:
        with F.at(x+36,y+8,.31):F.map_nigeria()
    if i==3:money(F,m-6,y+44,'₦200',108,46,'lblue',20);money(F,m+10,y+84,'₦100',108,46,'lred',20)
fig('3-09',F,'Alamomin ƙasarmu','Four pictures. Tuta: the green, white and green flag. Tambarin ƙasa: the coat of arms with a red eagle, a black shield with a white Y and two white horses. Ƙasa: a map of Nigeria. Kuɗi: two play notes with the words 200 naira and 100 naira.')
# 3-10
F=Figure()
def room(x,g):F.rect(x-34,g-66,68,66,fill='lblue');F.rect(x-20,g-50,40,50,fill='white')
for i,x,y,m,g in cells(F,('Ga Ladi. Ga kare.','Kare ya gudu.','Ina kare?','Kare yana ɗaki!','Ladi ta yi dariya.'),2,192,108,34,n=True,size=15):
    ground(F,x+3,x+189,g);L=lambda q,a,**k:kid(F,q,g,.84,True,'mred',arms=a,**k)
    if i==0:L(x+66,((-16,-36),(22,-40)));pic(F,'dog',x+130,g-26,62)
    if i==1:
        L(x+52,((-16,-40),(24,-54)),mouth='o')
        with F.at(x+148,g-28,1,8):pic(F,'dog',0,0,60)
        for q in(0,12,24):F.line(x+92,g-34+q,x+110,g-34+q,w=2,stroke='blue')
    if i==2:L(m,((-26,-56),(26,-56)),mouth='o');tree(F,x+34,g,.6);T(F,x+150,y+44,'?',bold=True,size=34,color='red')
    if i==3:
        F.path(f'M{x+92} {g-72} L{x+138} {g-98} L{x+184} {g-72} Z',fill='mred');F.rect(x+98,g-72,80,72,fill='lblue');F.rect(x+112,g-54,52,54,fill='white');pic(F,'dog',x+138,g-22,46);L(x+56,((-14,-34),(24,-48)))
    if i==4:L(x+70,((-24,-62),(24,-62)));pic(F,'dog',x+132,g-26,58);T(F,x+36,y+44,'ha!',bold=True);T(F,x+112,y+26,'ha!',bold=True)
fig('3-10',F,'Karen Ladi','Five pictures. 1 Ladi stands beside her dog. 2 The dog runs away. 3 Ladi looks for it with open hands. 4 The dog sits in a room behind an open door. 5 Ladi laughs, the dog is with her.')
# 3-11
F=Figure();g=214;ground(F,4,396,g)
for x,gi,c,p in((66,False,'mblue','banana'),(200,True,'mred','ball'),(334,False,'mgreen','orange')):
    kid(F,x,g,.92,gi,c,arms=((-16,-36),(20,-52)));pic(F,p,x+34,g-66,34)
balloon(F,4,8,150,46,'Ina son ayaba.\nKe fa?',66,116,16);balloon(F,170,30,126,46,'Ina son wasa.\nKai fa?',204,116,16);balloon(F,304,8,92,34,'Ni ma!',336,116,16)
fig('3-11',F,'Abin da nake so','Three children talk. A boy with a banana: Ina son ayaba. Ke fa? A girl with a ball: Ina son wasa. Kai fa? A boy with an orange: Ni ma!')
S.save()
