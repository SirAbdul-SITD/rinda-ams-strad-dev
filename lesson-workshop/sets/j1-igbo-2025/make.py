"j1-igbo-2025: can run again and again. New lessons: t.txt"
import sys;sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln/tmp/p4-igbo','/work/ln/tmp/p1-igbo','/work/ln']
from draw import *
from pix import pic,kid,stick6,sun
sys.path.insert(0,'/work/ln/tmp/p1-igbo-2025')
from ig25 import Iset,nfc
Y=Iset('j1-igbo')
for o,t,w,*c in(('1-01',1,1,3),('1-02',1,2,3),('1-03',1,3,0),('1-04',1,4,3),('1-05',1,5,6),('1-06',1,6,3),('1-07',1,7,6),('1-09',1,9,4),('2-01',2,1,3),('2-03',2,3,3),('3-05',2,5,6),('2-08',2,7,6),('2-10',2,10,3),('3-02',3,3,3),('3-03',3,4,3),('3-06',3,6,7),('3-07',3,7,4),('3-09',3,9,2)):Y.keep(o,t,w,*c)
Y.adapt('2-05',1,8,[6],{'previous_knowledge':'Students know that proverbs belong to oral literature. Last week they heard a tale of Mbe and looked for its lesson.'})
Y.adapt('1-10',1,10,[9],{'previous_knowledge':'Students can write simple sentences, and they know small numbers in Igbo.',
 'conclusion':[('they can now spell, count, tell a tale','they can now spell, build a sentence, tell a tale')]})
Y.adapt('3-01',3,1,[10],{'previous_knowledge':'Students know punctuation, simple sentences and words for the people of a town.'})
Y.adapt('3-10',3,10,[9],{'previous_knowledge':'Students wrote about the family in the first term and described a morning in the second. They know nouns and verbs and can count people and things in Igbo.',
 'presentation':[('Dee 256 n\'okwu. (Narị abụọ na iri ise na isii.)','Kedu oge n\'afọ mmiri na-ezo ọtụtụ oge? (Udu mmiri.)')]})
Y.text('/work/ln/tmp/j1-igbo-2025/t.txt')
def T_(F,x,y,t,**k):F.text(x,y,nfc(t),**k)
# 2-02
F=Figure()
for i,(a,b,c,m,f) in enumerate((('Chi','na-edu','Chinedu','God leads','lblue'),('amara','Chi','Amarachi','grace of God','lgreen'),('ụzọ','ọma','Ụzọma','good way','lred'),('obi','ọma','Obiọma','good heart','lgrey'),('nne','nna','Nnenna','mother of the father','white'))):
    y=6+i*47
    for x,t in((48,a),(146,b)):F.rect(x-40,y,80,34,r=6,fill=f,sw=1.8);T_(F,x,y+17,t,size=16,halo=False)
    F.text(97,y+17,'+',size=20,bold=True);F.arrow(190,y+17,222,y+17,w=2.2,size=7);F.rect(226,y-3,168,41,r=6,sw=2);T_(F,310,y+9,c,bold=True,size=16,halo=False);F.text(310,y+27,m,size=13.5,halo=False)
Y.fig('2-02',F,'Aha nwere okwu n\'ime ya (names with words inside)','Five names in two parts: Chi and na-edu, Chinedu, God leads; amara and Chi, Amarachi, grace of God; ụzọ and ọma, Ụzọma, good way; obi and ọma, Obiọma, good heart; nne and nna, Nnenna, mother of the father.')
# 2-04
F=Figure();P=cells(F,['Ndị ikwu na-abịa.','Okenye na-ekele Chineke.','Okenye na-akpọ aha.','Mmadụ niile na-eri nri.'],h=118,ph=26)
def babe(x,y):F.ellipse(x,y,13,8,fill='lblue',w=1.8);F.circle(x-12,y-5,6.5,fill='white',w=1.8)
x,y=P[0];floor(F,x,y);F.icon('house',x+62,y-30,58)
for k,(d,g,c) in enumerate(((-54,True,'mred'),(-22,False,'mblue'),(10,True,'lgreen'))):kid(F,x+d,y,.72,g,c,legs=((-12,0),(13,0)))
x,y=P[1];floor(F,x,y);kid(F,x-30,y,.84,False,'mgrey',arms=((-22,-84),(22,-84)));kid(F,x+36,y,.78,True,'mred',arms=((-10,-42),(12,-40)));babe(x+36,y-34)
x,y=P[2];floor(F,x,y);kid(F,x-40,y,.84,False,'mgrey',arms=((-14,-34),(28,-50)));kid(F,x+44,y,.78,True,'mred',arms=((-10,-42),(12,-40)));babe(x+44,y-34);F.rect(x-22,y-88,46,21,r=8,fill='white',sw=1.6);T_(F,x+1,y-78,'Ebere',size=14,bold=True,halo=False)
x,y=P[3];floor(F,x,y);kid(F,x-52,y,.76,True,'lgreen',arms=((-14,-34),(24,-46)));kid(F,x+52,y,.76,False,'mblue',arms=((-24,-46),(14,-34)));F.line(x-30,y-28,x+30,y-28,w=4);F.line(x-22,y-28,x-22,y,w=3);F.line(x+22,y-28,x+22,y,w=3);F.path(f'M{x-18} {y-40} L{x+18} {y-40} C{x+14} {y-30} {x-14} {y-30} {x-18} {y-40} Z',fill='mblue',w=1.8);F.ellipse(x,y-41,18,7,fill='#f7d21e',w=1.6)
Y.fig('2-04',F,'Usoro ịgụ nwa aha (one order of a naming ceremony)','Four numbered pictures: 1 relatives come to the house; 2 an elder lifts the hands in thanks beside a mother with a baby; 3 the elder says the name Ebere; 4 people eat together at a table.')
# 2-06
F=Figure();P=cells(F,['']*6,cols=3,h=120,ph=36)
for (x,y),(a,b) in zip(P,(('anyanwụ','sun'),('mmiri ozuzo','rain'),('ikuku','wind'),('urukpuru','cloud'),('amụma','lightning'),('oyi','cold'))):T_(F,x,y+5,a,bold=True,size=16);F.text(x,y+22,b,size=14)
def cloud(x,y,f='lgrey'):F.path(f'M{x-30} {y+10} C{x-46} {y+8} {x-42} {y-12} {x-26} {y-10} C{x-22} {y-26} {x+2} {y-28} {x+8} {y-14} C{x+22} {y-22} {x+36} {y-10} {x+30} {y-2} C{x+42} {y} {x+38} {y+12} {x+28} {y+10} Z',fill=f,w=2)
x,y=P[0];F.circle(x,y-42,16,fill='#f7d21e',w=2);[F.line(x+22*math.cos(a),y-42+22*math.sin(a),x+31*math.cos(a),y-42+31*math.sin(a),w=2.4) for a in[k*math.pi/4 for k in range(8)]]
x,y=P[1];cloud(x,y-50);[F.line(x-26+k*13,y-34+(k%2)*6,x-31+k*13,y-18+(k%2)*6,w=2.4,stroke='blue') for k in range(5)]
x,y=P[2];F.path(f'M{x+14} {y-4} C{x+10} {y-28} {x+16} {y-44} {x+30} {y-54}',w=4,stroke='#7a5236');F.ellipse(x+38,y-60,18,11,fill='mgreen',w=1.8);[F.curve([(x-52,y-56+k*16),(x-34,y-62+k*16),(x-16,y-52+k*16),(x+2,y-58+k*16)],w=2.2,stroke='blue') for k in range(3)]
x,y=P[3];cloud(x+2,y-60,'white');cloud(x+14,y-36)
x,y=P[4];cloud(x,y-56,'mgrey');F.path(f'M{x+4} {y-44} L{x-10} {y-24} L{x} {y-24} L{x-8} {y-4} L{x+14} {y-30} L{x+3} {y-30} L{x+12} {y-44} Z',fill='#f7d21e',w=1.8)
x,y=P[5];kid(F,x,y-8,.72,False,'mblue',arms=((6,-52),(-6,-46)));[F.curve([(x+s*24,y-62),(x+s*29,y-54),(x+s*24,y-46),(x+s*29,y-38)],w=2,stroke='blue') for s in(1,-1)]
Y.fig('2-06',F,'Ọdịdị ihu igwe (kinds of weather)','Six pictures with names: anyanwụ, sun; mmiri ozuzo, rain from a cloud; ikuku, wind bends a small tree; urukpuru, clouds; amụma, lightning; oyi, a child shivers with cold.')
# 2-08
F=Figure()
for i,(t,e,L,f) in enumerate((('Ihe kpatara ya','causes',('anwụrụ ọkụ','(smoke)','igbutu osisi','(cutting trees)'),'lgrey'),('Ihe anyị na-ahụ','effects',('okpomọkụ (heat)','idei mmiri','(flood)','mbuze (erosion)'),'lred'),('Ihe anyị ga-eme','what we do',('ịkụ osisi','(planting trees)','ọwa mmiri dị ọcha','(a clean gutter)'),'lgreen'))):
    x=65+i*135;F.rect(x-61,8,122,216,r=6,fill=f,sw=1.8);T_(F,x,26,t,bold=True,size=14.5,halo=False);F.text(x,44,e,size=13.5,halo=False)
    if i==0:F.rect(x-34,86,26,34,fill='white',sw=1.8);F.rect(x-2,98,34,22,fill='mgrey',sw=1.8);F.rect(x+14,76,9,22,fill='mgrey',sw=1.6);[F.circle(x+20+k*8,68-k*6,5+k,fill='white',w=1.4) for k in range(3)];F.line(x-42,120,x+42,120,w=2)
    if i==1:F.rect(x-22,84,44,34,fill='white',sw=1.8);F.path(f'M{x-28} 84 L{x} 62 L{x+28} 84 Z',fill='mred',w=1.8);[F.curve([(x-50,106+k*9),(x-34,101+k*9),(x-17,106+k*9),(x,101+k*9),(x+17,106+k*9),(x+34,101+k*9),(x+50,106+k*9)],w=2.4,stroke='blue') for k in range(3)]
    if i==2:kid(F,x-22,122,.66,True,'mblue',arms=((-14,-34),(24,-40)));F.line(x+16,122,x+16,90,w=3,stroke='#7a5236');F.ellipse(x+9,94,9,5,fill='mgreen',w=1.4);F.ellipse(x+24,88,9,5,fill='mgreen',w=1.4);F.ellipse(x+16,80,6,8,fill='mgreen',w=1.4);F.line(x-42,122,x+42,122,w=2)
    for k,l in enumerate(L):T_(F,x,146+k*20,l,size=14,halo=False)
    if i<2:F.arrow(x+61,116,x+74,116,w=2.4,size=7)
Y.fig('2-08',F,'Mgbanwe ọdịdị ihu igwe: ihe kpatara ya na ihe anyị ga-eme (causes, effects and action)','Three boxes joined by arrows. Causes: anwụrụ ọkụ, smoke, and igbutu osisi, cutting trees. Effects: okpomọkụ, heat; idei mmiri, flood; mbuze, erosion. What we do: ịkụ osisi, planting trees, and a clean gutter.')
# 2-09
F=Figure();F.path('M200 116 L104 62 M200 116 L296 62 M200 116 L104 178 M200 116 L296 178',w=2)
F.ellipse(200,118,58,24,fill='#f7d21e',w=2.2);T_(F,200,118,'Ụtụtụ',bold=True,size=19,halo=False)
for x,y,a,e,t,f in((98,46,'ahụrụ m','I saw','anyanwụ, igirigi','lblue'),(302,46,'anụrụ m ụda','I heard','olu ọkụkụ, ụgbọala','lgreen'),(98,192,'anụrụ m isi','I smelt','akara, anwụrụ ọkụ','lred'),(302,192,'ahụ m','my body','oyi, ikuku','lgrey')):
    F.rect(x-92,y-38,184,76,r=8,fill=f,sw=1.8);T_(F,x,y-21,a,bold=True,size=16,halo=False);F.text(x,y-2,e,size=14,halo=False);T_(F,x,y+20,t,size=15,halo=False)
Y.fig('2-09',F,'Okwu maka edemede: Ụtụtụ (words for a description)','A word web with Ụtụtụ, morning, in the middle and four branches: ahụrụ m, I saw: anyanwụ, igirigi; anụrụ m ụda, I heard: olu ọkụkụ, ụgbọala; anụrụ m isi, I smelt: akara, anwụrụ ọkụ; ahụ m, my body: oyi, ikuku.')
# 3-02
F=Figure();P=[(67,56),(200,56),(333,56),(133,172),(267,172)]
for (x,y),(w,e,u) in zip(P,(('kọmputa','computer','ide ihe'),('ekwentị','telephone','ise foto'),('redio','radio','ige ntị'),('telivishọn','television','ikiri ihe'),('projektọ','projector','igosi eserese'))):
    F.rect(x-63,y-52,126,110,r=6,sw=1.8);c=y-24
    if w=='kọmputa':F.rect(x-24,c-20,48,30,r=3,fill='lblue',sw=2);F.path(f'M{x-30} {c+18} L{x-24} {c+10} L{x+24} {c+10} L{x+30} {c+18} Z',fill='mgrey',w=1.8)
    if w=='ekwentị':F.rect(x-11,c-22,22,42,r=4,fill='mgrey',sw=2);F.rect(x-8,c-17,16,28,fill='lblue',sw=1.2);F.circle(x,c+15,2,fill='white',w=1)
    if w=='redio':F.line(x+18,c-12,x+30,c-26,w=2.2);F.rect(x-28,c-12,56,30,r=4,fill='lred',sw=2);F.circle(x-13,c+3,9,fill='white',w=1.8);F.circle(x-13,c+3,3,fill='ink',w=1);F.rect(x+4,c-5,18,7,fill='white',sw=1.4);F.circle(x+13,c+10,3.5,fill='white',w=1.4)
    if w=='telivishọn':F.rect(x-30,c-22,60,35,r=3,fill='lblue',sw=2.4);F.line(x-12,c+19,x+12,c+19,w=3);F.line(x,c+13,x,c+19,w=2.4);F.path(f'M{x-6} {c-13} L{x+9} {c-4} L{x-6} {c+5} Z',fill='white',w=1.6)
    if w=='projektọ':F.path(f'M{x-18} {c-2} L{x+24} {c-24} L{x+24} {c+18} Z',fill='#fdf3c0',w=.8);F.rect(x-46,c-10,28,16,r=3,fill='mgrey',sw=2);F.circle(x-20,c-2,4,fill='white',w=1.5);F.rect(x+24,c-24,26,42,fill='white',sw=2);F.circle(x+37,c-8,6,fill='#f7d21e',w=1.4);F.line(x+28,c+8,x+46,c+8,w=1.6)
    T_(F,x,y+10,w,bold=True,size=16,halo=False);F.text(x,y+28,e,size=13.5,halo=False);T_(F,x,y+46,u,size=14.5,halo=False)
Y.fig('3-02',F,'Ngwa nkụzi dijital na ọrụ ha (digital tools and their work)','Five tools: kọmputa, computer: ide ihe, writing; ekwentị, telephone: ise foto, taking a picture; redio, radio: ige ntị, listening; telivishọn, television: ikiri ihe, watching; projektọ, projector: igosi eserese, showing a picture.')
# 3-05
F=Figure();F.path('M20 196 C100 196 90 120 170 120 C250 120 240 56 380 56',w=16,stroke='#c9c9c9');F.path('M20 196 C100 196 90 120 170 120 C250 120 240 56 380 56',w=1.6,stroke='white',dash=True)
F.icon('bus',64,164,64)
for x,y,n,a,e,L,f in((150,212,'1','mmalite','beginning',('onye, ebe, mgbe','(who, where, when)'),'lblue'),(276,150,'2','ahụ edemede','body',('ihe mere, otu otu','(what happened)'),'lred'),(96,62,'3','mmechi','end',('otu o si gwụ','(how it ended)'),'lgreen')):pass
for cx,cy,bx,by,n,a,L,f in((84,186,196,202,'1','mmalite (beginning)','onye, ebe, mgbe','lblue'),(196,117,304,140,'2','ahụ edemede (body)','ihe mere, otu otu','lred'),(276,74,150,40,'3','mmechi (end)','otu o si gwụ, ihe m mụtara','lgreen')):
    F.line(cx,cy,bx,by,w=1.6);F.rect(bx-94,by-24,188,48,r=6,fill=f,sw=1.8);T_(F,bx,by-9,n+'  '+a,bold=True,size=15,halo=False);T_(F,bx,by+11,L,size=14,halo=False)
F.line(374,56,374,16,w=2.4);F.path('M374 16 L350 24 L374 32 Z',fill='mred',w=1.6)
Y.fig('3-05',F,'Ụzọ akụkọ (the road of a story)','A road with a bus at its start and a flag at its end. Three signs: 1 mmalite, beginning: onye, ebe, mgbe; 2 ahụ edemede, body: ihe mere, otu otu; 3 mmechi, end: otu o si gwụ, ihe m mụtara.')
# 3-08
F=Figure();F.line(6,204,394,204,w=1.8,stroke='grey')
for x,g,c in((32,True,'mblue'),(64,False,'lgreen')):kid(F,x,204,.86,g,c,arms=((-24,-88),(24,-88)))
mx=182
F.path(f'M{mx-34} 96 L{mx-66} 74 L{mx-60} 104 L{mx-38} 122 Z',fill='mred',w=2);F.path(f'M{mx+34} 96 L{mx+66} 74 L{mx+60} 104 L{mx+38} 122 Z',fill='mred',w=2)
F.path(f'M{mx-32} 88 L{mx+32} 88 L{mx+44} 158 L{mx-44} 158 Z',fill='mred',w=2)
for k in range(5):F.path(f'M{mx-34+k*14} 102 L{mx-27+k*14} 114 L{mx-20+k*14} 102',w=2,stroke='blue')
F.line(mx-40,130,mx+40,130,w=5,stroke='#d9a400')
for k in range(13):F.line(mx-44+k*7.3,158,mx-52+k*8.6,196,w=3,stroke='#b98a5e')
F.path(f'M{mx-30} 40 C{mx-34} 10 {mx+34} 10 {mx+30} 40',fill='mgreen',w=2);[F.line(mx-20+k*10,20,mx-26+k*13,4,w=3,stroke='red') for k in range(5)]
F.ellipse(mx,58,26,34,fill='white',w=2.4);F.path(f'M{mx-16} 50 L{mx-5} 53 M{mx+16} 50 L{mx+5} 53',w=3);F.path(f'M{mx-16} 40 C{mx-12} 36 {mx-8} 36 {mx-5} 42 M{mx+16} 40 C{mx+12} 36 {mx+8} 36 {mx+5} 42',w=1.8);F.path(f'M{mx} 46 L{mx-4} 66 L{mx+4} 66',w=2);F.ellipse(mx,77,8,3.5,fill='red',w=1.6);[F.line(mx+s*18,62+k*5,mx+s*23,62+k*5,w=1.6) for s in(1,-1) for k in range(3)]
kid(F,292,204,.86,False,'mblue',arms=((-26,-48),(22,-44)));F.path('M256 150 C250 160 250 172 254 184 L272 184 C276 172 276 160 270 150 Z',fill='#b98a5e',w=2);F.ellipse(263,150,8,4,fill='white',w=1.6)
kid(F,354,204,.86,False,'lgreen',arms=((-22,-48),(24,-62)));F.path('M330 142 L342 142 L348 170 L324 170 Z',fill='mgrey',w=2);F.line(376,146,352,158,w=3)
F.label(nfc('ihe nkpuchi ihu\n(mask)'),206,50,308,28);F.label(nfc('akwa mmanwụ\n(costume)'),222,112,308,86)
T_(F,48,222,'ndị na-ekiri',size=14.5);T_(F,182,222,'mmanwụ',size=16,bold=True);T_(F,320,222,'ndị na-akụ egwu',size=14.5)
Y.fig('3-08',F,'Emume mmanwụ (a masquerade display)','A masquerade with a carved mask, ihe nkpuchi ihu, and a costume of cloth and raffia, akwa mmanwụ, dances in the middle. On the left people watch, ndị na-ekiri. On the right two musicians, ndị na-akụ egwu, play a drum and an ogene.')
Y.save()
