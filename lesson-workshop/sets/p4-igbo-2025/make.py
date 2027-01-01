"p4-igbo-2025: can run again and again. New lessons: t.txt"
import sys;sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln/tmp/p4-igbo','/work/ln/tmp/p1-igbo','/work/ln']
from draw import *
import pix
from pix import pic,kid,stick6,sun
sys.path.insert(0,'/work/ln/tmp/p1-igbo-2025')
from ig25 import Iset,nfc,ig as num
Y=Iset('p4-igbo')
for o,t,w,*c in(('1-01',1,1,13),('1-07',1,2,2),('1-06',1,4,0),('2-01',1,6,14),('2-06',1,8,0),('1-02',1,9,8),('1-08',1,10,1),('3-01',2,3,8),('2-08',2,5,2)):Y.keep(o,t,w,*c)
Y.adapt('1-09',2,8,[14],{'subtopic':'Buying and selling: goods, prices and sums'})
Y.adapt('3-02',3,4,[5],{'subtopic':'Reading and understanding II: my grandfather\'s farm','previous_knowledge':'Pupils know nna nna, ọka and ala, and have read the text about a day at nna ochie\'s home.',
 'presentation':[('izu ụka = a week of seven days','onye ọrụ ugbo = farmer; ọgụ = hoe\nizu ụka = a week of seven days'),('"Which proverb fits the story?" (Ihe onye kụrụ ka ọ ga-aghọ.)','Teach the proverb that fits the story: "Ihe onye kụrụ ka ọ ga-aghọ." (What a person has planted, that will he or she harvest.) Ask, "Is it only about maize?"')]})
Y.adapt('3-10',3,10,[13,2],{'subtopic':'Guided composition and class show: what I have learnt','materials':[('(cap, tin, paper money)','(cap, paper money, a letter)')],
 'previous_knowledge':'Pupils have written "Onwe M" and "Enyi M", letters and stories, and have learnt the poem "Osisi" and numbers to 500.',
 'presentation':[('1. Write the figure: otu narị na iri abụọ na ise. (125)','1. Write the figure: narị atọ na iri ise na abụọ. (352)'),
  ('4. Finish: Ihe onye kụrụ ... (ka ọ ga-aghọ)\n5. Gwa m ihe nwere olu, ma o nweghị isi. (Karama.)\n6. Who had the pot of wisdom? (Mbe.)\n7. What does ọkpụ ite make? (Ite.)','4. Finish: Ihe onye kụrụ ... (ka ọ ga-aghọ)\n5. Which part of a tree drinks water? (Mgbọrọgwụ.)\n6. Put into the past: Obi na-agba bọọlụ. (Obi gbara bọọlụ.)\n7. What is the last part of a letter? (Aha.)'),
  ('10. What do we say after a quarrel? (Ndo. Gbaghara m.)','10. How do you greet several people? (Ndewonụ!)'),
  ('Amụtara m ilu asaa. (I learnt seven proverbs.)','Amụtara m ide leta. (I learnt to write a letter.)'),
  ('Enwere m ike ịgụ ọnụ ruo narị abụọ. (I can count to 200.)','Enwere m ike ịgụ ọnụ ruo narị ise. (I can count to 500.)'),
  ('Amụtara m abụ na agwụgwa. Enwere m ike ịgụ ọnụ ruo narị abụọ. Akụkọ Mbe na-atọ m ụtọ.','Amụtara m abụ na leta. Enwere m ike ịgụ ọnụ ruo narị ise. Akụkọ Nkechi na-atọ m ụtọ.'),
  ('greeting, poem "Osisi", three riddles, the work song, one text read aloud, thanks','greeting, poem "Osisi", a letter, a story about a match, good wishes, thanks'),
  ('3. Agwụgwa = riddles\n4. Egwu = song\n5. Ọgụgụ = reading','3. Leta = letter\n4. Akụkọ = story\n5. Ọchịchọ ọma = good wishes')],
 'evaluation':[('"I can count to 200."','"I can count to 500."'),('4. Write in Igbo: 160.\n5. Finish: Isi kote ebu, ___.','4. Write in Igbo: 460.\n5. Complete: Daalụ ___ leta gị.'),('ịgụ ọnụ ruo narị abụọ.','ịgụ ọnụ ruo narị ise.'),('4. otu narị na iri isii\n5. ọ gbaa ya','4. narị anọ na iri isii\n5. maka'),('Amụtara m agwụgwa.','Amụtara m ide leta.')]})
Y.text('/work/ln/tmp/p4-igbo-2025/t.txt')
# check every number in the numbers lesson
n=Y.Y.n['p4-igbo-2025-2-01'];T=nfc(' '.join(v for v in n.values() if isinstance(v,str)))
for l in T.split('\n'):
    for a,b in re.findall(r'(\d{3})(?:,| =| )\s*((?:otu )?narị[a-zịọụ ]*)',l):
        b=b.strip()
        if a in('417','470') and 'compare' in l.lower():pass
        if num(int(a))!=b and not b.startswith(num(int(a))):print('number?',a,b)
for v in(212,263,354,439):assert num(v) in T,v
for v,w in((271,'narị abụọ na iri asaa na otu'),(310,'narị atọ na iri'),(402,'narị anọ na abụọ'),(366,'narị atọ na iri isii na isii'),(449,'narị anọ na iri anọ na itoolu')):assert num(v)==nfc(w)
def T_(F,x,y,t,**k):F.text(x,y,nfc(t),**k)
# 1-03 tree
F=Figure();F.line(20,178,380,178,w=1.6,stroke='grey')
for p in('M186 178 C180 196 150 200 122 214','M194 178 C192 200 180 212 172 228','M206 178 C208 200 222 212 232 228','M214 178 C222 196 250 200 280 212'):F.path(p,w=5,stroke='#7a5236')
F.path('M184 180 C190 150 188 130 186 104 L214 104 C212 130 210 150 216 180 Z',fill='#b98a5e',w=2)
F.path('M190 108 C170 92 150 84 124 78 M200 106 L200 60 M210 108 C232 92 252 84 276 76',w=6,stroke='#7a5236')
for x,y in((110,70),(140,56),(172,44),(200,36),(232,44),(262,54),(290,68),(132,86),(268,88)):F.ellipse(x,y,26,17,fill='mgreen',w=1.6)
for x,y in((150,72),(216,62),(250,80),(178,66)):F.circle(x,y+8,9,fill='#f7d21e',w=1.8)
for t,px,py,tx,ty in(('akwụkwọ\n(leaf)',92,70,56,40),('mkpụrụ\n(fruit)',256,92,340,96),('alaka\n(branch)',172,100,54,126),('ogwe osisi\n(trunk)',208,146,324,146),('mgbọrọgwụ\n(root)',132,210,66,208)):F.label(nfc(t),px,py,tx,ty)
Y.fig('1-03',F,'Akụkụ osisi (the parts of a tree)','A mango tree with five names: mgbọrọgwụ, root; ogwe osisi, trunk; alaka, branch; akwụkwọ, leaf; mkpụrụ, fruit.')
# 1-05 wheel
F=Figure();cx,cy=200,128
for i,(s_,w,m) in enumerate((('ka','aka','hand'),('la','ala','ground'),('kpa','akpa','bag'),('gba','agba','colour'),('kwa','akwa','cloth'),('nya','anya','eye'))):
    x=(70,200,330)[i%3];y=34 if i<3 else 222
    F.line(cx+(x-cx)*.16,cy+(y-cy)*.24,cx+(x-cx)*.62,y+(30 if i<3 else -30),w=1.8)
    F.rect(x-62,y-29,124,58,r=6,fill='white',sw=1.8);F.rect(x-58,y-24,44,48,r=5,fill='lgreen',sw=1.4);T_(F,x-36,y,s_,bold=True,size=17,halo=False);T_(F,x+23,y-9,w,bold=True,size=17,halo=False);F.text(x+23,y+12,m,size=14,halo=False)
F.circle(cx,cy,27,fill='lblue',w=2.4);F.text(cx,cy,'a',size=30,bold=True,halo=False)
Y.fig('1-05',F,'Otu ụda agbanweela (one beat changes)','The beat a stands in the middle. Six boxes around it add a beat: aka, hand; ala, ground; akpa, bag; agba, colour; akwa, cloth; anya, eye.')
# 1-07 table
F=Figure();table(F,[['','isi nri\n(cooking)','ịza ụlọ\n(sweeping)','ịsa efere\n(plates)'],['Mọnde','nna','Ada','Tamuno'],['Tuzde','nne','Tamuno','nna'],['Wenezde','nna','nne','Ada'],['Tọọzde','nne','nna','Tamuno'],['Fraịde','nna na Ada','Tamuno','nne']],x=6,y=8,w=388)
Y.fig('1-07',F,'Ọrụ otu izu ụka (the work of one week in Tamuno\'s family)','A table. Cooking: Monday nna, Tuesday nne, Wednesday nna, Thursday nne, Friday nna and Ada. Sweeping: Ada, Tamuno, nne, nna, Tamuno. Washing plates: Tamuno, nna, Ada, Tamuno, nne.')
# 2-01 tins
F=Figure()
for i,(a,k,w,c) in enumerate((('narị',2,'narị abụọ','lblue'),('iri',4,'iri anọ','lgreen'),('otu',8,'asatọ','lred'))):
    x=70+i*130;F.rect(x-46,34,92,96,r=4,fill=c,sw=2);F.ellipse(x,34,46,9,fill='white',w=2);T_(F,x,14,a,bold=True,size=17)
    for j in range(k):F.circle(x-27+j%4*18,66+j//4*24,7.5,fill='mgrey',w=1.6)
    T_(F,x,114,str((200,40,8)[i]),bold=True,size=16,halo=False);F.text(x,156,str(k),size=26,bold=True);T_(F,x,182,w,size=16,bold=True)
    if i<2:T_(F,x+65,182,'na',size=15,bold=True,color='red')
T_(F,200,216,'248 = '+num(248),size=17,bold=True)
Y.fig('2-01',F,'Mkpọ atọ: 248 (three tins)','Three tins with bottle tops. Narị, hundreds: 2. Iri, tens: 4. Otu, ones: 8. Together 248, narị abụọ na iri anọ na asatọ.')
# 2-02 vowels
F=Figure()
for x,t,L,c,W in((100,'Otu nke mbụ','aịọụ','lblue',('akwa','ọka','ụlọ','ịgba')),(300,'Otu nke abụọ','eiou','lgreen',('efere','osisi','ube','egwu'))):
    F.rect(x-96,6,192,214,r=10,fill=c,sw=2);T_(F,x,26,t,bold=True,size=17,halo=False)
    for i,l in enumerate(nfc(L)):F.circle(x-66+i*44,68,19,fill='white',w=2);F.text(x-66+i*44,68,l,size=25,bold=True,halo=False)
    for i,w in enumerate(W):T_(F,x-46+i%2*92,118+i//2*50,w,size=19,bold=True,halo=False);F.text(x-46+i%2*92,139+i//2*50,{'akwa':'cloth','ọka':'maize','ụlọ':'house','ịgba':'drum','efere':'plate','osisi':'tree','ube':'pear','egwu':'song'}[w],size=14,halo=False)
Y.fig('2-02',F,'Ụdaume n\'otu abụọ (the vowels in two groups)','Two boxes. Otu nke mbụ, first group: a, ị, ọ, ụ with akwa, ọka, ụlọ, ịgba. Otu nke abụọ, second group: e, i, o, u with efere, osisi, ube, egwu.')
# 2-04 bank
F=Figure();F.line(6,206,394,206,w=1.6,stroke='grey');F.rect(96,62,290,144,fill='white',sw=2.2);F.rect(90,44,302,22,fill='mblue',sw=2);T_(F,241,55,'ỤLỌ AKỤ',bold=True,size=16,halo=False)
F.rect(110,96,48,110,fill='lgrey',sw=2);F.stick(342,206,1.02,shirt='lgreen',mouth='smile');F.rect(300,142,72,64,fill='lred',sw=2);F.line(294,142,378,142,w=4)
for x,g,c in((268,True,'mred'),(228,False,'mblue'),(188,True,'lgreen')):kid(F,x,206,.82,g,c)
F.stick(70,206,.92,shirt='mgrey',mouth='smile');F.path('M57 126 L83 126 L80 117 L60 117 Z',fill='ink');[F.rect(300+k*3,133-k*4,24,7,fill='mgreen',sw=1.2) for k in range(3)]
for t,px,py,tx,ty in(('onye nche\n(guard)',70,112,58,76),('ahịrị\n(line)',228,118,228,86),('onye ọrụ\n(worker)',342,106,342,84)):F.label(nfc(t),px,py,tx,ty)
T_(F,134,222,'ọnụ ụzọ (door)',size=14)
T_(F,336,222,'ego (money)',size=14)
Y.fig('2-04',F,'N\'ụlọ akụ (at the bank)','A bank. Onye nche, a guard, stands outside beside the door, ọnụ ụzọ. Inside three people stand in a line, ahịrị, before a counter. Behind it a worker counts ego, money.')
# 2-06 persons
F=Figure();P=cells(F,['']*6,cols=3,h=116,ph=10,num=False)
D=(('m','I, my',1),('gị','you, your',1),('ya','him, her; his, her',1),('anyị','we, our',3),('unu','you, your',3),('ha','they, their',3))
for i,((x,y),(w,m,n)) in enumerate(zip(P,D)):
    for j in range(n):
        X=x+(j-(n-1)/2)*26+(0 if i%3 else 0);a={0:((-14,-34),(5,-52)),1:((-14,-34),(28,-56)),2:((-14,-34),(14,-34))}[i%3]
        kid(F,X-(16 if i%3==1 else 0),y-30,.52,(j+i)%2==1,('mblue','mred','lgreen')[j],arms=a)
    if i%3==1:F.arrow(x+26 if n==1 else x+34,y-58,x+50,y-58,w=2.2,size=7)
    if i%3==2:F.arrow(x+(18 if n==1 else 40),y-92,x+(18 if n==1 else 40),y-72,w=2.2,size=7)
    T_(F,x,y-17,w,bold=True,size=18,halo=False);F.text(x,y+1,m,size=13,halo=False)
Y.fig('2-06',F,'Okwu isii (six little words)','Six pictures. One child points to itself: m, I, my. One points to you: gị, you, your. One is shown by an arrow: ya, him, her. The same with groups of three: anyị, we, our; unu, you, your; ha, they, their.')
# 2-07 family tree
F=Figure()
def nb(x,y,a,b,f,w=92):F.rect(x-w/2,y-21,w,42,r=6,fill=f,sw=1.8);T_(F,x,y-8,a,bold=True,size=15,halo=False);T_(F,x,y+10,b,size=13,halo=False)
F.line(192,30,288,30,w=2);F.line(240,30,240,68,w=2);F.line(142,68,338,68,w=2);F.line(142,68,142,88,w=2);F.line(338,68,338,88,w=2)
F.line(142,130,142,150,w=2);F.line(50,150,234,150,w=2);[F.line(x,150,x,172,w=2) for x in(50,142,234)];F.line(338,130,338,172,w=2)
nb(142,30,'nna ochie','grandfather','lblue',100);nb(338,30,'nne ochie','grandmother','lred',100);nb(142,108,'nne m','my mother','lred',100);nb(338,108,'Uju','nwanne nne m','lred',112)
nb(50,194,'nwanne m','brother','white',88);F.rect(106,173,72,42,r=6,fill='lgreen',sw=1.8);T_(F,142,194,'Nkechi',bold=True,size=15,halo=False);nb(234,194,'nwanne m','brother','white',88);nb(338,194,'ụmụ Uju','three children','white',108)
Y.fig('2-07',F,'Osisi ezinaụlọ Nkechi (Nkechi\'s family tree)','Nna ochie, grandfather, and nne ochie, grandmother, at the top. Below them their children: the mother of Nkechi and Uju, nwanne nne m. At the bottom Nkechi with two brothers, nwanne m, and the three children of Uju.')
# 2-09 pairs
F=Figure()
for i,(a,b,ma,mb,pa,pb) in enumerate((('ebe','egbe','place','kite',None,'hawk'),('aka','akwa','hand','cloth','hand',None),('ịga','ịgwa','to go','to tell',None,None),('anụ','aṅụ','meat','bee','meat','bee'))):
    x=4+i%2*199;y=6+i//2*116;F.rect(x,y,193,110,r=6,sw=1.8);F.line(x+96,y+6,x+96,y+104,w=1.4,stroke='grey',dash=True)
    for X,w,m,p in((x+48,a,ma,pa),(x+145,b,mb,pb)):
        if p:pic(F,p,X,y+36,54)
        elif m=='to go':kid(F,X-10,y+62,.56,False,'mblue',legs=((-13,0),(14,0)));F.arrow(X+12,y+36,X+38,y+36,w=2.4,size=8)
        elif m=='to tell':
            kid(F,X-24,y+62,.56,True,'mred',arms=((-14,-34),(22,-50)));F.path(f'M{X-4} {y+24} L{X+2} {y+12} L{X+40} {y+12} L{X+40} {y+34} L{X+2} {y+34} Z',fill='white',w=1.8);[F.line(X+8,y+19+k*8,X+34,y+19+k*8,w=2,stroke='blue') for k in range(2)]
        elif m=='place':F.path(f'M{X} {y+62} C{X-26} {y+34} {X-18} {y+10} {X} {y+10} C{X+18} {y+10} {X+26} {y+34} {X} {y+62} Z',fill='mred',w=2);F.circle(X,y+29,7,fill='white',w=1.8)
        else:F.path(f'M{X-28} {y+16} L{X+28} {y+12} L{X+26} {y+54} C{X+10} {y+48} {X-8} {y+62} {X-26} {y+56} Z',fill='lblue',w=2);[F.line(X-26,y+26+k*10,X+26,y+22+k*10,w=2,stroke='blue') for k in range(3)]
        T_(F,X,y+77,w,bold=True,size=18,halo=False);F.text(X,y+97,m,size=14,halo=False)
Y.fig('2-09',F,'Otu ụda dị iche (one sound is different)','Four pairs of words with pictures: ebe, place, and egbe, kite; aka, hand, and akwa, cloth; ịga, to go, and ịgwa, to tell; anụ, meat, and aṅụ, bee.')
# 2-10 letter
F=Figure();F.rect(8,6,274,234,r=3,fill='white',sw=2)
for t,x,y,a in(('Ụlọ Akwụkwọ Udo, Nsụka.',270,26,'end'),('5 Machị, 2027.',270,48,'end'),('Ezigbo enyi m, Danjuma,',20,78,'start'),('Kedu ka i mere? Ahụ dị m mma.',32,104,'start'),('Nne m mụrụ nwa. Aha ya bụ Somto.',20,126,'start'),('Biko, bịa leta anyị n\'ezumike.',20,148,'start'),('Enyi gị,',180,186,'start'),('Chika',180,212,'start')):T_(F,x,y,t,anchor=a,size=14)
for y,t,e in((20,'1 adreesị','address'),(53,'2 ụbọchị','date'),(86,'3 ekele','greeting'),(122,'4 ahụ leta','body'),(180,'5 mmechi','closing'),(214,'6 aha','name')):F.line(282,y,294,y,w=2,stroke='blue');T_(F,298,y-1,t,anchor='start',bold=True,size=14.5);F.text(314,y+15,e,anchor='start',size=13)
Y.fig('2-10',F,'Akụkụ isii nke leta (the six parts of a letter)','A short letter from Chika to Danjuma. Beside it the six parts: 1 adreesị, address; 2 ụbọchị, date; 3 ekele, greeting; 4 ahụ leta, body; 5 mmechi, closing; 6 aha, name.')
# 3-01 plan
F=Figure();P=cells(F,['elekere asatọ','ogige anụmanụ','oge nri','lọta n\'ụlọ'],h=116,ph=26)
x,y=P[0];floor(F,x,y);F.icon('bus',x,y-32,92)
x,y=P[1];floor(F,x,y);pic(F,'elephant',x+4,y-38,84)
x,y=P[2];floor(F,x,y);F.icon('tree',x-52,y-38,76);kid(F,x+6,y,.6,True,'mred',arms=((-14,-34),(18,-50)));kid(F,x+48,y,.6,False,'mblue',arms=((-18,-50),(14,-34)));F.circle(x+26,y-32,6,fill='#f7d21e',w=1.6)
x,y=P[3];floor(F,x,y);F.icon('school',x+34,y-36,78);kid(F,x-50,y,.6,False,'mblue',legs=((-13,0),(14,0)));kid(F,x-26,y,.6,True,'mred',legs=((-13,0),(14,0)))
Y.fig('3-01',F,'Atụmatụ njem anyị (the plan of our trip)','Four numbered pictures: 1 elekere asatọ, eight o\'clock, the bus leaves; 2 ogige anụmanụ, the animal park with an elephant; 3 oge nri, time to eat under a tree; 4 lọta n\'ụlọ, the children walk back to the school.')
# 3-03 plan of a letter
F=Figure();box(F,200,24,180,36,'ahụ leta (body)','lblue',True,size=17)
for i,(a,b,c,d) in enumerate((('1 ajụjụ','question','Kedu ka Somto mere?','lgreen'),('2 akụkọ','news','Nna m zụtara ewu abụọ.','lred'),('3 daalụ','thanks','Daalụ maka leta gị.','lgrey'))):
    y=54+i*62;F.arrow(200,y-12,200,y,w=2.2,size=7);F.rect(10,y+2,380,46,r=6,fill=d,sw=1.8);T_(F,24,y+17,a,bold=True,size=16,halo=False,anchor='start');F.text(24,y+36,b,size=13.5,halo=False,anchor='start');T_(F,246,y+25,c,size=16,halo=False)
Y.fig('3-03',F,'Echiche atọ maka leta (three ideas for a letter)','Ahụ leta, the body of a letter, in three parts: 1 ajụjụ, a question: Kedu ka Somto mere? 2 akụkọ, news: Nna m zụtara ewu abụọ. 3 daalụ, thanks: Daalụ maka leta gị.')
# 3-05 match
F=Figure();P=cells(F,['Ọka ikpe fụrụ opi.','Ha gbara goolu.','Obi gbara goolu!','Anyị kelere ha.'],h=118,ph=26)
def goal(x,y,w=46,h=50):F.polyline([(x,y),(x,y-h),(x+w,y-h),(x+w,y)],w=3);[F.line(x+k,y-h,x+k,y,w=.8,stroke='grey') for k in range(8,int(w),8)];[F.line(x,y-h+k,x+w,y-h+k,w=.8,stroke='grey') for k in range(8,h,8)]
x,y=P[0];floor(F,x,y);kid(F,x-10,y,.8,False,'#333333',arms=((-18,-34),((18,-58),(6,-75))));F.rect(x-7,y-64,12,6,fill='#f7d21e',sw=1.2);F.ball(x+48,y-8,8);[F.curve([(x+12+k*7,y-74),(x+16+k*7,y-66),(x+12+k*7,y-58)],w=1.6,stroke='blue') for k in range(3)]
x,y=P[1];floor(F,x,y);goal(x+30,y);F.ball(x+50,y-16,8);kid(F,x-34,y,.72,False,'mred',arms=((-26,-88),(26,-88)))
x,y=P[2];floor(F,x,y);goal(x-78,y);F.ball(x-56,y-22,8);kid(F,x-6,y,.72,False,'mblue',arms=((-26,-88),(26,-88)));kid(F,x+46,y,.72,True,'mblue',arms=((-26,-88),(26,-88)))
x,y=P[3];floor(F,x,y);kid(F,x-26,y,.8,True,'mblue',arms=((-14,-34),(28,-46)));kid(F,x+26,y,.8,False,'mred',arms=((-28,-46),(14,-34)))
Y.fig('3-05',F,'Egwuregwu bọọlụ n\'eserese anọ (the match in four pictures)','Four numbered pictures: 1 the referee blows the whistle; 2 a player in red has scored a goal; 3 Obi in blue has scored and a girl of his team is glad; 4 a girl in blue and a boy in red shake hands.')
# 3-06 bridges
F=Figure()
for i,(a,w,b,m,c) in enumerate((('mụ','na','gị','you and I','lblue'),('Daalụ','maka','nri.','Thank you for the food.','lgreen'),('Nne nọ','n\'','ụlọ.','Mother is in the house.','lred'))):
    y=8+i*78
    for x,t in((70,a),(330,b)):F.rect(x-62,y+4,124,40,r=6,fill='white',sw=1.8);T_(F,x,y+24,t,bold=True,size=18,halo=False)
    F.path(f'M132 {y+36} C160 {y+6} 240 {y+6} 268 {y+36} L268 {y+44} L132 {y+44} Z',fill=c,w=2);T_(F,200,y+31,w,bold=True,size=18,halo=False);F.text(200,y+60,m,size=14)
Y.fig('3-06',F,'Na, maka, n\' (three little words that join)','Three bridges between words: mụ na gị, you and I; Daalụ maka nri, thank you for the food; Nne nọ n\'ụlọ, mother is in the house.')
# 3-08 matching
F=Figure();P=cells(F,['']*6,cols=3,h=112,ph=10,letters=True)
x,y=P[0];floor(F,x,y,100);kid(F,x,y,.84,False,'mblue',arms=((-26,-44),(24,-62)),legs=(((-10,-22),(-30,-12)),((14,-22),(20,0))),lean=6)
x,y=P[1];floor(F,x,y,100);stick6(F,x-6,y,.86,'sit',False,'mred');F.path(f'M{x+10} {y-46} L{x+24} {y-50} L{x+38} {y-46} L{x+38} {y-34} L{x+24} {y-38} L{x+10} {y-34} Z',fill='lblue',w=1.8)
x,y=P[2];bed(F,x,y,.84);F.circle(x-34,y-46,10,fill='white',w=2);F.path(f'M{x-24} {y-40} C{x} {y-54} {x+30} {y-46} {x+46} {y-36} Z',fill='mgreen',w=1.8);T_(F,x+14,y-76,'z z z',bold=True,size=15)
x,y=P[3];floor(F,x,y,100);kid(F,x-22,y,.78,True,'mred',arms=((-14,-34),(20,-84)));kid(F,x+24,y,.78,False,'mblue',arms=((-20,-84),(14,-34)))
x,y=P[4];floor(F,x,y,100);kid(F,x,y,.86,True,'lgreen',arms=((-14,-34),((22,-58),(14,-72))));F.rect(x+7,y-71,11,13,fill='mblue',sw=1.6)
x,y=P[5];floor(F,x,y,110);stick6(F,x-28,y,.72,'kick',False,'mblue');F.ball(x+8,y-12,8);kid(F,x+40,y,.72,False,'mred',arms=((-22,-50),(20,-56)))
Y.fig('3-08',F,'Kedu eserese kwesịrị? (which picture fits?)','Six pictures with letters: A a boy runs; B a child sits and reads a book; C a child sleeps in bed; D two children wave to each other; E a girl drinks water from a cup; F two boys play football.')
# 3-09 vehicles
F=Figure();box(F,200,24,180,36,'ụgbọ','lblue',True,size=20)
for i,(a,b,c) in enumerate((('ụgbọala','ala = ground','car'),('ụgbọ mmiri','mmiri = water','boat'),('ụgbọ elu','elu = up above','aeroplane'))):
    x=68+i*132;F.line(200,42,x,64,w=1.8);F.rect(x-62,64,124,154,r=6,sw=1.8)
    if i==0:F.icon('car',x,112,86)
    elif i==1:F.icon('boat',x,108,86);F.curve([(x-50,142),(x-34,137),(x-18,142),(x,137),(x+18,142),(x+34,137),(x+50,142)],stroke='blue',w=2)
    else:pic(F,'jet',x,112,96)
    T_(F,x,166,a,bold=True,size=17);F.text(x,186,c,size=14);T_(F,x,205,b,size=13.5)
Y.fig('3-09',F,'Ezinaụlọ ụgbọ (the family of ụgbọ)','Ụgbọ at the top. Three boxes: ụgbọala, car, ala is ground; ụgbọ mmiri, boat, mmiri is water; ụgbọ elu, aeroplane, elu is up above.')
# 3-10 programme
F=Figure();F.rect(40,4,320,232,r=6,fill='white',sw=2.2);T_(F,200,24,'Ngosi Igbo',bold=True,size=20)
for i,(a,b) in enumerate((('Ekele','greeting'),('Abụ: Osisi','poem'),('Leta','a letter'),('Akụkọ: Egwuregwu Bọọlụ','story'),('Ọchịchọ ọma','good wishes'),('Daalụnụ!','thanks'))):
    y=54+i*30;F.circle(64,y,11,fill='lblue',w=1.6);F.text(64,y,str(i+1),bold=True,halo=False);T_(F,86,y,a,bold=True,size=16,anchor='start');F.text(346,y,b,size=14,anchor='end')
Y.fig('3-10',F,'Usoro ngosi (the programme of our show)','A programme with the title Ngosi Igbo and six parts: 1 Ekele, greeting; 2 Abụ: Osisi, poem; 3 Leta, a letter; 4 Akụkọ: Egwuregwu Bọọlụ, story; 5 Ọchịchọ ọma, good wishes; 6 Daalụnụ, thanks.')
Y.save()
