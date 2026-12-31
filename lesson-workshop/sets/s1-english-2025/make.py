# python3 make.py builds s1-english-2025: lessons (make1, make2), then the new figures
import make2
from make2 import S25
import fig
from fig import *
S=fig.Set('s1-english-2025')
def add(i,n,F,t,a):S.add(S25+i,n,F,t,a)
# stairs
F=Figure()
F.rect(8,150,122,90,fill='lgrey');F.rect(130,100,122,140,fill='lgreen');F.rect(252,50,142,190,fill='lblue')
F.text(69,130,'the old ferry',bold=True);F.text(191,72,'when the old\nferry arrived',bold=True);F.text(323,14,'When the old ferry arrived,\nthe passengers clapped.',size=13,bold=True)
F.text(69,185,'PHRASE\n\nno finite\nverb',halo=False);F.text(191,165,'SUBORDINATE\nCLAUSE\n\nfinite verb,\nbut it waits',halo=False);F.text(323,140,'SENTENCE\n\nsubordinate clause\n+ main clause:\ncomplete sense',halo=False)
add('1-01',1,F,'From phrase to sentence','Three steps of a staircase. First step: the old ferry, a phrase without a finite verb. Second step: when the old ferry arrived, a subordinate clause. Third step: When the old ferry arrived, the passengers clapped, a complete sentence.')
# vowel map
F=Figure()
TL,TR,BR,BL=(75,50),(345,50),(345,265),(185,265)
F.polygon([TL,TR,BR,BL])
def xl(y):return TL[0]+(BL[0]-TL[0])*(y-TL[1])/(BL[1]-TL[1])
V=[('iː','seat',xl(68)+34,72,1),('ɪ','sit',xl(108)+60,108,0),('e','pen',xl(155)+30,155,0),('æ','cat',xl(232)+34,236,0),('ɜː','girl',228,135,1),('ə','ago',228,172,0),('ʌ','cup',262,212,0),('uː','fool',317,72,1),('ʊ','full',282,104,0),('ɔː','port',317,150,1),('ɒ','pot',318,205,0),('ɑː','calm',302,246,1)]
for s,wd,x,y,l in V:F.text(x,y-7,s,bold=True,size=17,color='blue' if l else 'ink');F.text(x,y+9,wd,size=13)
F.text(110,32,'front');F.text(228,32,'middle');F.text(325,32,'back');F.text(34,60,'mouth\nnearly\nclosed');F.text(34,250,'mouth\nopen')
F.arrow(34,95,34,225,w=1.3)
add('1-02',1,F,'Map of the twelve monophthongs','A four-sided map of the mouth, front at the left, back at the right, mouth nearly closed at the top and open at the bottom. Front: seat, sit, pen, cat. Middle: girl, ago, cup. Back: fool, full, port, pot, calm. The five long vowels have two dots.')
F=Figure()
cols=[('glide to /ɪ/',[('eɪ','pain'),('aɪ','pie'),('ɔɪ','coin')]),('glide to /ʊ/',[('əʊ','road'),('aʊ','loud')]),('glide to /ə/',[('ɪə','fear'),('eə','fare'),('ʊə','cure')])]
for c,(h,L) in enumerate(cols):
    x=8+c*130;F.rect(x,10,122,30,fill='lblue');F.text(x+61,25,h,bold=True,halo=False);F.rect(x,40,122,174)
    for r,(s,wd) in enumerate(L):
        y=66+r*56;F.text(x+24,y,s[0],size=20,bold=True);F.arrow(x+36,y,x+62,y,w=1.6);F.text(x+74,y,s[1],size=15);F.text(x+61,y+22,wd)
add('1-02',2,F,'The eight diphthongs','Three columns. To the sound in sit: pain, pie, coin. To the sound in full: road, loud. To the weak sound in ago: fear, fare, cure. An arrow leads from the first part of each diphthong to the second.')
# registers
F=Figure()
rows=[('chat, by phone','cant make it 2day, sry!\nc u 2moro','lgrey'),('speech, to a friend',"Sorry, I can't come today.\nSee you tomorrow!",'lgreen'),('formal, to the teacher','Dear Madam, I regret that I am\nunable to attend the rehearsal today.','lblue')]
for r,(a,b,c) in enumerate(rows):
    y=10+r*68;F.rect(8,y,112,58,fill=c);F.text(64,y+29,a.replace(', ',',\n'),bold=True,halo=False);F.rect(126,y,266,58,r=10);F.text(259,y+29,b,size=13.5)
F.text(200,222,'The message is the same; the reader is not.',italic=True)
add('1-03',1,F,'One message in three registers','Three boxes. Chat by phone: cant make it 2day, sry, c u 2moro. Speech to a friend: Sorry, I cannot come today, see you tomorrow. Formal, to the teacher: Dear Madam, I regret that I am unable to attend the rehearsal today.')
# consonants
F=Figure()
P=[('p','pan','b','ban'),('t','town','d','down'),('k','coat','g','goat'),('f','fan','v','van'),('θ','thigh','ð','thy'),('s','ice','z','eyes'),('ʃ','mission','ʒ','vision'),('tʃ','choke','dʒ','joke')]
F.rect(8,8,190,26,fill='lgrey');F.text(56,21,'voiceless',bold=True,halo=False);F.text(150,21,'voiced',bold=True,halo=False)
for r,(a,b,c,d) in enumerate(P):
    y=34+r*27;F.rect(8,y,95,27,sw=1);F.rect(103,y,95,27,sw=1,fill='lblue')
    F.text(28,y+13,a,bold=True,size=16);F.text(68,y+13,b);F.text(123,y+13,c,bold=True,size=16,halo=False);F.text(163,y+13,d,halo=False)
F.rect(214,8,178,26,fill='lgrey');F.text(303,21,'without a partner',bold=True,halo=False)
Q=[('h','hat','voiceless'),('m','man','voiced, nose'),('n','sin','voiced, nose'),('ŋ','sing','voiced, nose'),('l','lead','voiced'),('r','read','voiced'),('w','we','voiced'),('j','yes','voiced')]
for r,(a,b,c) in enumerate(Q):
    y=34+r*27;F.rect(214,y,178,27,sw=1,fill='none' if r==0 else 'lblue');F.text(230,y+13,a,bold=True,size=16,halo=False);F.text(264,y+13,b,halo=False);F.text(340,y+13,c,size=13,halo=False)
add('1-06',1,F,'The twenty-four consonants','Left: eight pairs, voiceless and voiced: pan, ban; town, down; coat, goat; fan, van; thigh, thy; ice, eyes; mission, vision; choke, joke. Right, without a partner: h, voiceless; m, n and the last sound of sing, through the nose; l, r, w and the first sound of yes.')
# end clusters
F=Figure()
for r,L in enumerate([[('ten','/n/'),('tent','/nt/'),('tents','/nts/')],[('six','/ks/'),('sixth','/ksθ/'),('sixths','/ksθs/')],[('mill','/l/'),('milk','/lk/'),('milks','/lks/')],[('bang','/ŋ/'),('bank','/ŋk/'),('banks','/ŋks/')]]):
    y=36+r*62
    for c,(a,b) in enumerate(L):
        x=12+c*132;F.rect(x,y,112,48,r=6,fill=['none','lgreen','lblue'][c]);F.text(x+56,y+15,a,bold=True,halo=False);F.text(x+56,y+34,b,halo=False)
        if c:F.arrow(x-19,y+24,x-1,y+24,w=1.5,size=8)
F.text(200,16,'Each step adds one sound at the end. Still one syllable!',bold=True,size=13.5)
add('1-09',2,F,'Building clusters at the end of a word','Four rows with arrows: ten, tent, tents; six, sixth, sixths; mill, milk, milks; bang, bank, banks. Under each word stand its last consonant sounds. Every word has one syllable.')
# three registers
F=Figure()
F.table([['Clinic','Bank','Court'],['patient, symptom','customer, account','suspect, accused'],['to examine','to deposit (pay in)','to charge, to sue'],['diagnosis','to withdraw (take out)','witness, evidence'],['prescription, dose','balance, interest','magistrate, judge'],['pharmacist','loan, collateral','verdict: guilty or not'],['to recover','cheque, overdraft','sentence: fine, prison']],x=6,w=388,size=13)
add('2-01',1,F,'Three registers','Table of three columns. Clinic: patient, symptom, examine, diagnosis, prescription, dose, pharmacist, recover. Bank: customer, account, deposit, withdraw, balance, interest, loan, collateral, cheque, overdraft. Court: suspect, accused, charge, sue, witness, evidence, magistrate, judge, verdict, sentence.')
F=Figure()
F.rect(14,46,372,150,r=6,fill='lgreen');F.text(28,62,'EXAMPLE BANK',anchor='start',bold=True,size=13,halo=False);F.text(304,62,'No. 000017',anchor='end',size=13,halo=False)
F.text(304,84,'Date: 4 May',anchor='end',size=13,halo=False)
F.text(28,104,'Pay',anchor='start',size=13,halo=False);F.text(70,103,'Halima Bature',anchor='start',italic=True,halo=False);F.line(62,112,372,112,w=1)
F.text(70,129,'five thousand two hundred naira only',anchor='start',italic=True,halo=False,size=13);F.line(28,138,300,138,w=1);F.rect(306,120,70,24,fill='white');F.text(341,132,'₦5,200',halo=False)
F.curve([(262,176),(272,160),(280,178),(292,162),(302,178),(316,164),(334,174)],w=1.6);F.line(250,184,372,184,w=1)
F.label('payee: receives\nthe money',150,95,166,18);F.label('amount in figures',341,119,341,24)
F.label('amount in words',130,136,104,222);F.label('signature of the drawer:\norders the bank to pay',296,180,296,228)
add('2-01',2,F,'The parts of a cheque','A cheque of an invented bank: number, date, the name of the payee Halima Bature, the amount in words, five thousand two hundred naira only, and in figures, and the signature of the drawer.')
# false message
F=Figure()
F.rect(18,10,200,232,r=16,sw=2.5);F.rect(30,34,176,176,r=4,fill='lgrey',sw=1.2)
F.text(118,22,'New message',size=13)
F.rect(38,44,160,44,r=8,fill='white',sw=1.2);F.text(118,66,'Your parcel is held\nat our office.',size=13.5,halo=False)
F.rect(38,98,160,44,r=8,fill='white',sw=1.2);F.text(118,120,'Pay ₦1,500 today or\nit will be returned.',size=13.5,halo=False)
F.rect(38,152,160,34,r=8,fill='lblue',sw=1.2);F.text(118,169,'Tap here.',bold=True,halo=False)
F.circle(118,226,8,w=1.5)
for y,a,b in((66,'1 It pleases','a present, a prize'),(120,'2 It hurries','today, only ten left'),(169,'3 It orders','tap, pay, send')):
    F.arrow(238,y,202,y,w=1.5,size=8);F.text(246,y-9,a,anchor='start',bold=True);F.text(246,y+9,b,anchor='start',size=13)
F.text(308,220,'STOP. ASK. TELL.',bold=True,color='red',size=16)
add('2-05',1,F,'The three tricks of a false message','A phone with the message: Your parcel is held at our office; pay 1,500 naira today or it will be returned; tap here. Arrows name the tricks: it pleases, it hurries, it orders. Below: stop, ask, tell.')
# email
F=Figure()
F.rect(76,8,312,236,r=4)
L=[('To','library@unitycollege.example'),('Cc','bio.teacher@unitycollege.example'),('Subject','Request for past papers in Biology')]
for r,(a,b) in enumerate(L):
    y=8+r*27;F.rect(76,y,312,27,sw=1,fill='lgrey' if r<2 else 'lblue');F.text(84,y+14,a+':',anchor='start',bold=True,halo=False,size=13);F.text(142,y+14,b,anchor='start',halo=False,size=13)
for y,t in((108,'Dear Mrs Lawal,'),(134,'I am in SS 1 A. Could I please borrow the'),(152,'last three Biology papers until Friday?'),(182,'Yours sincerely,'),(200,'Tola Bassey, SS 1 A')):F.text(84,y,t,anchor='start',size=13)
F.line(76,218,388,218,w=1);F.text(84,231,'Attachment: reading-list',anchor='start',size=13)
for y,t in((21,'receiver'),(48,'copy'),(75,'the point'),(108,'greeting'),(143,'message'),(191,'close,\nname'),(231,'file')):F.text(66,y,t,anchor='end',color='blue',size=13)
add('2-06',1,F,'The parts of an email','An email to an invented library address with the lines To, Cc and Subject: Request for past papers in Biology, then greeting, message, close with full name and class, and an attachment.')
F=Figure()
F.rect(20,10,232,190,r=10);F.circle(42,32,11,fill='mgreen',w=1.2);F.text(60,32,'Unity College Farm Club',anchor='start',bold=True,size=13)
F.rect(30,52,212,26,fill='lblue',sw=1);F.text(136,65,'Fresh vegetables from our farm!',size=13,bold=True,halo=False)
F.text(36,97,'Saturday, 9 to 11 a.m.\nat the school gate.',anchor='start',size=13.5);F.text(36,140,'Bring your own bag.',anchor='start',size=13.5)
F.line(20,166,252,166,w=1);F.text(136,183,'Like     Comment     Share',size=13)
for y,py,t in((65,65,'first line:\nwho and what'),(105,105,'facts: day,\ntime, place'),(143,140,'one thing to do')):F.arrow(284,y,246,py,w=1.3,size=8);F.text(290,y,t,anchor='start')
F.text(200,222,'true?  useful or kind?  permission?  nothing private?',bold=True,size=13.5)
add('2-06',2,F,'A good public post','A post of the farm club: Fresh vegetables from our farm! Saturday, 9 to 11 a.m. at the school gate. Bring your own bag. Arrows name the first line, the facts and the one thing to do. Below stand four tests: true, useful or kind, permission, nothing private.')
# affixes
F=Figure()
for r,(p,b,s,wd) in enumerate([('dis','honour','able','dishonourable'),('un','friend','ly','unfriendly'),('re','place','ment','replacement'),('','child','hood','childhood')]):
    y=36+r*44
    if p:F.rect(8,y,58,32,fill='lred');F.text(37,y+16,p,halo=False,bold=True)
    F.rect(72,y,84,32,fill='lgrey',sw=2.6);F.text(114,y+16,b,halo=False,bold=True)
    F.rect(162,y,66,32,fill='lblue');F.text(195,y+16,s,halo=False,bold=True)
    F.arrow(234,y+16,258,y+16,w=1.5,size=8);F.text(264,y+16,wd,anchor='start')
F.text(37,18,'prefix',bold=True);F.text(114,18,'base',bold=True);F.text(195,18,'suffix',bold=True);F.text(312,18,'new word',bold=True)
add('2-07',1,F,'How words are built','Four rows of blocks: dis, honour, able: dishonourable; un, friend, ly: unfriendly; re, place, ment: replacement; child, hood: childhood, without a prefix.')
# formal letter
F=Figure()
F.letter([('1','r','Unity College,\nPMB 12, Minna,\nNiger State.'),('2','r','2nd June, 2026.'),('3','l','The Librarian,\nTown Library,\nMinna.'),('4','l','Dear Sir,'),('5','c','APPLICATION FOR THE POST\nOF A HOLIDAY ASSISTANT'),('6','p','I wish to apply for the post of a holiday\nassistant, which I saw on your notice board ...'),('7','r','Yours faithfully,\n(signature)\nHadiza Audu')])
add('2-09',1,F,'Layout of a formal letter','Numbered parts: 1 the address of the writer at the right, 2 the date, 3 office and address of the receiver at the left, 4 Dear Sir, 5 the heading in capitals, 6 the body, 7 Yours faithfully, signature and full name.')
# entrepreneur
F=Figure()
B=[('opportunity','hungry evening\nstudents'),('market survey','What? How many?\nWhat price?'),('capital, budget','₦17,000 for food,\ngas, transport'),('production','40 plates\nof beans'),('sale','revenue\n₦24,000'),('profit','₦7,000: save,\nor buy a bigger pot')]
pos=[(8,10),(139,10),(270,10),(270,118),(139,118),(8,118)]
for i,((a,b),(x,y)) in enumerate(zip(B,pos)):
    F.rect(x,y,122,78,r=8,fill='lblue' if i in(0,5) else 'none');F.text(x+61,y+16,a,bold=True,halo=False);F.text(x+61,y+48,b,size=13,halo=False)
F.arrow(130,49,139,49,size=8);F.arrow(261,49,270,49,size=8);F.arrow(331,88,331,118,size=8);F.arrow(270,157,261,157,size=8);F.arrow(139,157,130,157,size=8);F.arrow(69,118,69,88,dash=True,size=8)
F.text(200,103,'the entrepreneur carries the risk',italic=True)
add('2-10',1,F,"Ebiere's business step by step",'Six boxes in a circle with arrows: opportunity, hungry evening students; market survey; capital and budget, 17,000 naira; production, 40 plates of beans; sale, revenue 24,000 naira; profit 7,000 naira, which leads to the next opportunity.')
# cohesion
F=Figure()
def ln(y,seg):
    x=12;out={}
    for t,b in seg:
        w=textwidth(t,14,b)
        if b:F.rect(x-3,y-11,w+6,22,r=4,fill='lblue',sw=1.2)
        F.text(x,y,t,anchor='start',bold=b,halo=False);out[t]=(x-3,x+w/2,x+w+3);x+=w+8
    return out
a=ln(22,[('Baba Tunde',1),('repairs radios in a small shop.',0)]);b=ln(82,[('He',1),('learnt the trade in',0),('Jos.',1)]);c=ln(142,[('There',1),('an old soldier',1),('taught him for three years.',0)]);d=ln(202,[('This teacher',1),('never raised his voice.',0)]);e=ln(262,[('However,',1),('he threw every bad joint away.',0)])
F.arrow(b['He'][1],71,a['Baba Tunde'][1]-14,34,size=8,stroke='red');F.arrow(c['There'][1],131,b['Jos.'][1],94,size=8,stroke='red');F.arrow(d['This teacher'][1],191,c['an old soldier'][1],154,size=8,stroke='red')
F.arrow(e['However,'][1],251,e['However,'][1],214,size=8,stroke='red')
F.text(66,54,'points back',anchor='start',size=13,color='red');F.text(170,112,'points back',anchor='start',size=13,color='red');F.text(134,174,'another word for the same person',anchor='start',size=13,color='red');F.text(56,234,'link: a contrast follows',anchor='start',size=13,color='red')
add('3-02',1,F,'What ties a text together','Five sentences. Arrows go back from He to Baba Tunde, from There to Jos, from This teacher to an old soldier. However joins the last sentence to the one before as a contrast.')
F=Figure()
F.table([['The next sentence ...','Signpost'],['adds something','in addition, also, moreover'],['goes against it','however, but, on the other hand'],['gives the result','therefore, as a result, so'],['gives an example','for example, for instance'],['compares','similarly, in the same way'],['keeps the order','first, then, after that, finally'],['closes','in short, for these reasons']],x=6,w=388,widths=[2,3],align='start')
add('3-02',2,F,'Linking words are signposts','Table of linking words by their work: adding, contrast, result, example, comparison, order and closing, each with two to four words.')
# essay outline
F=Figure()
def box(y,h,t,b,fill,x=70,w=260):F.rect(x,y,w,h,r=6,fill=fill);F.text(x+w/2,y+14,t,bold=True,halo=False);F.text(x+w/2,y+h/2+9,b,size=13,halo=False)
box(8,54,'1 Introduction','street under water; what can we do?','lgrey')
for i,(t,b) in enumerate([('2 Open drains','the water has\nits own road'),('3 Let soil drink','grass, trees,\nbare yard'),('4 Right place','no house in\nits way; plan')]):
    x=6+i*131;F.rect(x,92,125,84,r=6,fill='lblue');F.text(x+62,107,t,bold=True,halo=False,size=13.5);F.text(x+62,133,b,size=13,halo=False);F.text(x+62,164,'+ example',size=13,halo=False,italic=True)
    F.arrow(200+(i-1)*70,62,x+62,92,size=8,w=1.5);F.arrow(x+62,176,200+(i-1)*70,206,size=8,w=1.5)
box(206,54,'5 Conclusion','small work before the rains saves much','lgrey')
add('3-03',1,F,'Outline of an expository essay','Introduction at the top with the question. Three boxes below it: open drains, let the soil drink, build in the right place, each with an example. All three lead to the conclusion.')
# newspaper
F=Figure()
F.rect(92,8,216,262,fill='none');F.text(200,28,'THE RIVER TIMES',bold=True,size=19);F.line(100,44,300,44)
F.text(200,64,'Market Fire Put Out in an Hour',bold=True,size=13);F.text(200,83,'by Ruth Danjuma',italic=True,size=13)
F.rect(104,98,92,70,fill='lgrey');F.polygon([(112,160),(136,122),(160,160)],fill='white',w=1.5);F.path('M160 160 Q154 144 168 126 Q170 138 178 132 Q188 146 182 160 Z',fill='lred',w=1.5)
F.text(150,179,'The burnt store',size=13)
for x0,y0,k in((208,102,15),(104,196,7)):
    for i in range(k):F.line(x0,y0+i*10.5,x0+90,y0+i*10.5,w=1.2,stroke='grey')
for t,px,py,tx,ty,a in(('masthead',116,28,84,28,'end'),('headline',104,64,84,64,'end'),('byline',146,83,84,92,'end'),('caption',104,179,84,179,'end'),('picture',104,130,84,130,'end'),('column',298,190,318,196,'start')):F.label(t,px,py,tx,ty,anchor=a)
add('3-05',1,F,'The first page of an invented newspaper','A page with the masthead The River Times, the headline Market Fire Put Out in an Hour, the byline by Ruth Danjuma, a picture with a caption and two columns of text.')
F=Figure()
C=[('author','writes the\nmanuscript'),('publisher','accepts it, pays,\ncarries the risk'),('editor','improves\nthe text'),('proofreader','finds the last\nerrors'),('printer','prints the\nedition'),('bookseller','sells the\ncopies')]
for i,(a,b) in enumerate(C):
    x=[8,139,270][i if i<3 else 5-i];y=10 if i<3 else 116
    F.rect(x,y,122,68,r=8,fill='lblue' if i in(0,) else 'none');F.text(x+61,y+15,a,bold=True,halo=False);F.text(x+61,y+43,b,size=13,halo=False)
F.arrow(130,44,139,44,size=8);F.arrow(261,44,270,44,size=8);F.arrow(331,78,331,116,size=8);F.arrow(270,150,261,150,size=8);F.arrow(139,150,130,150,size=8);F.arrow(69,116,69,78,dash=True,size=8)
F.text(80,97,'royalty for each copy sold',anchor='start',italic=True)
add('3-05',3,F,'The way of a book','Six boxes with arrows: author, publisher, editor, proofreader, printer, bookseller. A broken arrow leads back to the author: the royalty for each copy sold.')
# debate card
F=Figure()
F.text(200,14,'That every student should learn a trade',bold=True)
F.table([['','FOR (proposers)','AGAINST (opposers)'],['Point','A trade gives an income.','The school day is already full.'],['Because','people always need repairs, clothes and haircuts','tired students learn badly'],['Proof','My brother sews and pays his own transport.','In our hostel the last lesson is the sleepiest.'],['The others will say','He sleeps in class.','A trade wakes us up.'],['Our answer','He sews on Saturday only.','Not after seven lessons.']],x=6,y=28,w=388,widths=[1.1,2,2],size=13,firstcol=True)
add('3-08',1,F,'A debate card for both sides','Table for the motion that every student should learn a trade. For each side stand a point, the reason, a proof, what the others will say and the answer to it.')
# tunes
F=Figure()
F.tunes([('Falling: certain, finished',False,['The yams are cooked.','Bring the ladder.','Where is the key?','What a day!']),('Rising: open, polite',True,['Are the yams cooked?','Could you bring the ladder?','If you see him, ...','Sorry?'])])
add('3-09',1,F,'The falling and the rising tune','Arrows down: The yams are cooked. Bring the ladder. Where is the key? What a day! Arrows up: Are the yams cooked? Could you bring the ladder? If you see him, and Sorry?')
F=Figure()
F.table([['Kind','They go together','Not'],['verb + noun','tell a lie, say a prayer, catch fire, raise money, break a record','say a lie'],['adjective + noun','a close friend, a narrow escape, a light meal','a near friend'],['adverb + adjective','badly injured, fully aware, widely used','heavily injured'],['noun of noun','a bunch of keys, a pinch of salt, a gang of thieves','a group of keys'],['word + preposition','depend on, proud of, congratulate on','congratulate for']],x=6,w=388,widths=[1.25,2.4,1.2],size=13,firstcol=True)
add('3-10',1,F,'Words that go together','Table of five kinds of collocation with examples and one wrong form each: tell a lie, not say a lie; a close friend, not a near friend; badly injured, not heavily injured; a bunch of keys; congratulate on, not congratulate for.')
S.save()
