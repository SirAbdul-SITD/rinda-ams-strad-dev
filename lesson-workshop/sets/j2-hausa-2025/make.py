import sys;sys.path.insert(0,'/work/ln/tmp/j1-hausa-2025');sys.path.insert(0,'/work/ln')
from y25 import Year
from hb import load,form
from fig import *
D='/work/ln/tmp/j2-hausa-2025/'
Y=Year('j2-hausa');o='j2-hausa-'
Y.official(['Labartawa','Gaisuwa','Bikin Aure da Bikin Suna','Azuzuwan Kalmomi','Ayyukan Kalmomi a cikin Jumla','Kalmomin Korewa','Gina Jumlolin Korewa','Shuɗaɗɗen Lokaci','Lokaci Mai Ci','Lokaci Mai Zuwa','Kalmomi Masu Sarƙaƙiya','Kinin Kalmomi','Kishiyoyin Kalmomi','Kalmomin Aro','Fassara','Fassarar Kalmomi','Hausa da Intanet','Fassara ta Intanet','Kayan Koyo na Intanet','Bincike da Aika Saƙo ta Intanet'])
for t in '123':load(Y,D+f't{t}.txt')
AK='Azuzuwan Kalmomi';SK='Kalmomi Masu Sarƙaƙiya'
Y.keep(o+'1-06',1,3,[AK]);Y.keep(o+'1-07',1,4,[AK])
Y.adapt(o+'1-05',1,2,[AK],{'topic':'Azuzuwan Kalmomi: Suna','presentation':[('Write: "Rukunin kalmomi shi ne','Write: "Rukunin kalmomi, ko ajin kalmomi, shi ne'),('sarki, sarauniya; bunsuru, akwiya; doki, godiya.','sarki, sarauniya; bunsuru, akwiya; doki, goɗiya.')],'evaluation':[('6. sarauniya; godiya','6. sarauniya; goɗiya')]})
Y.adapt(o+'1-09',1,10,['Labartawa'],{'topic':'Labartawa: Tatsuniya','previous_knowledge':'Students can tell an event in good order and know Hausa proverbs and stories from JSS 1.',
 'introduction':[('This is the door of a tale. We may go in.','Last week we told what really happened. This is the door of a tale that nobody saw. We may go in.')]})
Y.adapt(o+'2-04',2,1,['Kalmomin Korewa','Gina Jumlolin Korewa'],{'topic':'Kalmomin Korewa','subtopic':'The words of negation in the statement',
 'previous_knowledge':'Students know the word classes and the three times of the verb with their negative forms.',
 'presentation':[('This lesson is about the first kind; the others follow in the next two weeks.','This lesson is about the first kind and the words that turn it into a no: ba, ba ... ba and babu.'),('Recall from JSS 1 with one verb:','Recall from last term with one verb:')],
 'conclusion':[('Announce the questions of next week.','Say that next week these small words must find their place in longer sentences.')]})
Y.adapt('j1-hausa-3-08',2,3,['Bikin Aure da Bikin Suna'],{'introduction':[('Say, "Last week the whole town was happy together. Today one family opens its door."','Say, "At Sallah or at Argungu a whole town is happy together. Today one family opens its door, and we are the guests."')]})
Y.adapt(o+'2-03',2,5,[SK],{'topic':'Kalmomi Masu Sarƙaƙiya: Haɗaɗɗun Kalmomi da Ninki','subtopic':'Complex words: compounds and doubling',
 'previous_knowledge':'Students know four ways to find the meaning of a difficult word, and how to look at the parts of a word.',
 'conclusion':[('Sum up the three ways of building words: affix, marriage, doubling.','Sum up the two ways of today: marriage and doubling. Whoever sees the parts of a long word has already loosened the knot.')]})
Y.adapt(o+'2-08',2,6,[SK],{'topic':'Kalmomi Masu Sarƙaƙiya a Cikin Labari: Rijiyar Gamji','subtopic':'Difficult words in a story: reading and study',
 'previous_knowledge':'Students can find the meaning of a difficult word from the sentence, from its parts and from a dictionary.',
 'presentation':[('Step 1: New words. Write and explain with short sentences:','Step 1: New words. Write the words. Let students first guess from a short sentence, for example "Rijiya ta ƙafe, sai tulu ya dawo babu ruwa." Then explain:')]})
form(Y);Y.save()
S=Set('j2-hausa-2025')
def add(w,n,F,t,a):S.add('j2-hausa-2025-'+w,n,F,t,a)
F=Figure();F.table([['Gaisuwa','Amsa'],['Sannu da aiki.','Yauwa, sannu.'],['Sannu da zuwa.','Yauwa, sannu.'],['Yaya kasuwa?','Mun gode Allah.'],['Barka da yamma.','Barka dai.'],['Yaya jiki?','Da sauƙi.'],['Allah ya kiyaye hanya.','Amin.']])
add('1-01',1,F,'Gaisuwa da amsarta','A table with two columns. Left six greetings: to a worker, to one who arrives, to a trader, in the evening, to a sick person and to a traveller. Right the answers.')
F=Figure()
W=[('Babban',44,'bayani\n(sifa)'),('kare',118,'mai aiki'),('ya',172,'zagi'),('kori',226,'aikatau'),('ɓarawo',294,'karɓau'),('jiya',362,'bayani')]
for i,(w,x,j) in enumerate(W):
    F.text(x,24,w,bold=True,size=16);y=66 if i%2 else 104
    F.arrow(x,y-14 if i%2 else y-22,x,38);F.text(x,y+(0 if i else 0),j)
add('1-05',1,F,'Aikin kowace kalma','The sentence Babban kare ya kori ɓarawo jiya in one row. An arrow points to each word from its job: bayani, mai aiki, zagi, aikatau, karɓau, bayani.')
F=Figure();F.table([['Mutum','Bayani','Bayyanawa','Korewa'],['ni','na zo','na zo','ban zo ba'],['kai','ka zo','ka zo','ba ka zo ba'],['ke','kin zo','kika zo','ba ki zo ba'],['shi','ya zo','ya zo','bai zo ba'],['ita','ta zo','ta zo','ba ta zo ba'],['mu','mun zo','muka zo','ba mu zo ba'],['ku','kun zo','kuka zo','ba ku zo ba'],['su','sun zo','suka zo','ba su zo ba'],['an','an zo','aka zo','ba a zo ba']],widths=[.9,1,1.25,1.4],firstcol=True)
add('1-06',1,F,'Shuɗaɗɗen lokaci: siffofi uku','A table of the verb zo in the past for ni to su and an: the plain form, the pointing form (kika, muka, kuka, suka, aka) and the negative.')
F=Figure();F.table([['Jiya','Yanzu'],['ya zo','yana zuwa'],['ya tafi','yana tafiya'],['ya ci abinci','yana cin abinci'],['ya sha ruwa','yana shan ruwa'],['ya yi aiki','yana yin aiki'],['ya sayi nama','yana sayen nama'],['ya rubuta wasiƙa','yana rubuta wasiƙa'],['ya wanke kwano','yana wanke kwano'],['ya dafa wake','yana dafa wake']])
add('1-07',1,F,'Yadda aikatau yake canjawa bayan yana','A table of nine verbs. The first six change after yana, for example zo becomes zuwa and ci becomes cin. The last three, rubuta, wanke and dafa, stay the same before a receiver.')
F=Figure();F.table([['Mutum','Zai faru','Ba zai faru ba'],['ni','zan zo','ba zan zo ba'],['kai','za ka zo','ba za ka zo ba'],['ke','za ki zo','ba za ki zo ba'],['shi','zai zo','ba zai zo ba'],['ita','za ta zo','ba za ta zo ba'],['mu','za mu zo','ba za mu zo ba'],['ku','za ku zo','ba za ku zo ba'],['su','za su zo','ba za su zo ba'],['an','za a zo','ba za a zo ba']],widths=[.8,1.2,1.7],firstcol=True)
add('1-08',1,F,'Lokaci mai zuwa','A table of the verb zo in the future for ni to su and for a person not named: positive forms and negative forms with ba at the beginning and at the end.')
F=Figure();F.table([['Kai tsaye','A labarce'],['Ya ce, "Zan zo."','Ya ce zai zo.'],['Ta ce, "Na gaji."','Ta ce ta gaji.'],['Suka ce, "Muna aiki."','Suka ce suna aiki.'],['Na ce, "Ina zuwa."','Na ce ina zuwa.']])
add('1-09',1,F,'Zance kai tsaye da zance a labarce','A table with two columns: direct speech in speech marks at the left, the same reported without marks at the right, with the person word changed.')
F=Figure()
for i,(t,xe) in enumerate((('Audu bai zo ba.',160),('Audu bai zo makaranta ba.',240),('Audu bai zo makaranta da wuri ba.',300),('Audu bai zo makaranta da wuri jiya ba.',332))):
    y=26+i*40;m=t.split(' bai ')[1][:-3-1].strip();x=20;F.text(x,y,'Audu',anchor='start');F.rect(62,y-13,34,26,r=5,fill='lred');F.text(79,y,'bai',bold=True,halo=False)
    F.text(104,y,m,anchor='start');w=len(m)*6.3+116;F.rect(w,y-13,34,26,r=5,fill='lred');F.text(w+17,y,'ba',bold=True,halo=False)
add('2-02',1,F,'"Ba" ta biyu tana rufe jumla','The sentence Audu bai zo ba grows in four lines. The boxes with bai at the front and ba at the end show that the second ba always moves to the end.')
F=Figure();F.flow(['1  Karanta gaba da baya','2  Duba ginin kalma','3  Gwada wata kalma a wurin','4  Tambaya ko duba ƙamus'],w=250)
add('2-04',1,F,'Hanyoyi huɗu na warware kalma','Four boxes from top to bottom joined by arrows: read before and after, look at the parts of the word, try another word in its place, ask or use a dictionary.')
F=Figure();F.table([['Kalma','Kini'],['mako','sati'],['gane','fahimta'],['bari','ƙyale'],['dukiya','arziki'],['rigima','husuma'],['ciniki','kasuwanci'],['ɗalibi','ɗan makaranta'],['gaba ɗaya','baki ɗaya']])
add('2-07',1,F,'Kalmomi da kininsu','A table of eight pairs of words with the same or nearly the same meaning, for example mako and sati, gane and fahimta.')
F=Figure();F.table([['Kalma','Kishiya'],['haske','duhu'],['riba',''],['rani',''],['ilimi',''],['yabo',''],['tuna',''],['saya',''],['mai lafiya','']])
add('2-08',1,F,'Kalmomi da kishiyoyinsu: a cika','A table with eight words at the left. Only the first opposite, duhu for haske, is filled in; the class completes the others.')
F=Figure();F.text(200,16,'KALMOMIN ARO A HAUSA',bold=True)
for x,h,ws,c in((68,'Larabci',['littafi','malami','ilimi','lafiya'],'lgreen'),(200,'Turanci',['mota','fensir','direba','lauya'],'lblue'),(332,'Kanuri',['kasuwa','birni'],'lred')):
    F.rect(x-60,38,120,116,r=8,fill=c);F.text(x,54,h,bold=True,halo=False)
    for i,w in enumerate(ws):F.text(x,76+i*20,w,halo=False)
    F.arrow(x,156,200+(x-200)*.35,188)
F.rect(110,190,180,34,r=8,fill='white');F.text(200,207,'HAUSA',bold=True)
add('2-09',1,F,'Daga ina kalmomin aro suka zo?','Three boxes with loan words, from Arabic: littafi, malami, ilimi, lafiya; from English: mota, fensir, direba, lauya; from Kanuri: kasuwa, birni. Arrows lead from all three into Hausa.')
F=Figure();F.table([['','Bayani','Bayan tambaya','Korewa'],['jiya','sun zo','suka zo','ba su zo ba'],['yanzu','suna zuwa','suke zuwa','ba sa zuwa'],['gobe','za su zo','za su zo','ba za su zo ba']],widths=[.8,1.1,1.3,1.4],firstcol=True)
add('2-10',1,F,'Taswirar siffofi','A table for the person su with three times and three forms: statement, after a question word, and negative.')
F=Figure();F.flow(['1  Karanta ka gane','2  Nemi kalmomi','3  Rubuta','4  Duba: ya cika? Hausa ce mai kyau?'],w=270)
add('3-01',1,F,'Matakan fassara huɗu','Four boxes from top to bottom joined by arrows: read and understand, look for words, write, check.')
F=Figure();F.table([['Turanci',"Ma'ana ta 1","Ma'ana ta 2"],['letter','wasiƙa','harafi'],['right','dama','daidai'],['light','haske','marar nauyi'],['kind','iri','mai kirki'],['well','rijiya','da kyau'],['watch','agogo','kalla']],firstcol=True)
add('3-02',1,F,"Kalma ɗaya, ma'anoni biyu",'A table of six English words, letter, right, light, kind, well and watch, each with two different Hausa meanings.')
F=Figure();F.table([['Turanci','Hausa'],['She washed.','Ta wanke.'],['She is washing.','Tana wankewa.'],['She will wash.','Za ta wanke.'],['She did not wash.','Ba ta wanke ba.'],['She is not washing.','Ba ta wankewa.'],['She will not wash.','Ba za ta wanke ba.']])
add('3-03',1,F,'Lokaci a Turanci da a Hausa','A table with six English sentences with the verb wash and their Hausa translations in the past, present and future, positive and negative.')
F=Figure()
F.ellipse(200,40,92,30,fill='lblue');F.text(200,40,'INTANET\n(yanar gizo)',bold=True,halo=False)
F.arrow(150,72,150,134);F.arrow(250,134,250,72);F.text(142,103,'saukewa',anchor='end');F.text(258,103,'ɗorawa',anchor='start')
F.rect(130,138,140,170,r=14,fill='white');F.rect(142,156,116,116,fill='lgrey')
F.rect(152,164,96,28,fill='white');F.text(200,178,'shafi');F.rect(152,200,96,28,fill='white');F.text(200,214,'manhaja');F.rect(152,236,96,28,fill='white');F.text(200,250,'asusu')
F.circle(200,290,8);F.label('kalmar sirri\n(mabuɗi)',250,250,334,216);F.text(200,324,'waya')
add('3-04',1,F,'Kalmomin intanet','The internet as a cloud above a phone. An arrow down is saukewa, an arrow up is ɗorawa. On the phone stand shafi, manhaja and asusu; the password, kalmar sirri, is the key of the asusu.')
F=Figure()
R=['qwertyuiop','asdfghjkl','zxcvbnm']
P={}
for r,row in enumerate(R):
    x0=200-len(row)*18+18
    for i,c in enumerate(row):
        x=x0+i*36;y=88+r*42;P[c]=(x,y);F.rect(x-16,y-17,32,34,r=4,fill='mred' if c in 'bdk' else 'white');F.text(x,y,c,size=17,halo=False,bold=c in 'bdk')
F.rect(110,195,180,26,r=4,fill='white');F.text(200,208,'wuri')
x,y=P['d'];F.rect(x-34,20,68,34,r=6,fill='white',sw=2.6);F.text(x-16,37,'d',size=17);F.rect(x+1,23,30,28,r=4,fill='lred');F.text(x+16,37,'ɗ',size=17,bold=True,halo=False);F.arrow(x,y-19,x,56)
F.text(x+42,37,'dogon latsi a kan d',anchor='start')
F.text(200,240,'b: ɓ     d: ɗ     k: ƙ',bold=True)
add('3-05',1,F,'Dogon latsi a madannan waya','A phone keyboard with three rows of letters. The keys b, d and k are coloured. Above d a small row with d and ɗ has opened after a long press. Below stand the pairs b ɓ, d ɗ, k ƙ.')
F=Figure();F.flow(['1  Shirya: gajerun jimloli','2  Zaɓi harsuna','3  Fassara: na\'ura tana aiki','4  Bincika: komawa, ƙamus, kunne','5  Gyara: mutum yana aiki'],w=280)
add('3-06',1,F,'Matakan fassara da na\'ura','Five boxes from top to bottom joined by arrows: prepare short sentences, choose the languages, the machine translates, test the result, a human being corrects it.')
F=Figure();F.table([['Tambaya','Alama mai kyau'],['1 Wa ya yi shi?','akwai suna, makaranta'],['2 Yaushe?','sabo ne ko an sabunta'],['3 Ya dace da ajina?','ya bi abin da muke koya'],['4 Akwai misalai?','misalai da amsoshi'],['5 Yana neman kuɗi?',"a'a, ba ya neman sirri"]],widths=[1.3,1.6],align='start')
add('3-07',1,F,'Tambayoyi biyar kafin a yarda da shafi','A table with five questions for a learning page, who made it, when, does it fit my class, are there examples, does it ask for money, and beside each the good sign.')
F=Figure();F.flow(['1  Tambaya','2  Muhimman kalmomi','3  Zaɓi shafi: wa, yaushe?','4  Shaida ta biyu','5  Amsa da kalmominka, da tushe'],w=270)
add('3-08',1,F,'Daga tambaya zuwa amsa','Five boxes from top to bottom joined by arrows: question, key words, choosing a page, a second witness, answer in own words with the source.')
F=Figure();F.rect(50,10,300,250,r=6,fill='white')
for y,a,b in((28,'Zuwa:','manaja@misali.example'),(56,'Take:','Neman izinin ziyara')):F.text(64,y,a,anchor='start',bold=True);F.text(118,y,b,anchor='start');F.line(50,y+14,350,y+14,w=1.4)
for y,t in((90,'Mai girma Manaja,'),(116,'Sunana Rahila Musa ...'),(138,'Muna neman izini ...'),(164,'Mun gode.'),(184,'Rahila Musa')):F.text(64,y,t,anchor='start')
F.line(50,206,350,206,w=1.4);F.text(64,232,'Haɗe: jerin sunaye',anchor='start');F.rect(262,218,74,28,r=5,fill='lblue');F.text(299,232,'AIKA',bold=True,halo=False)
for y,n in((28,1),(56,2),(90,3),(127,4),(174,5),(232,6)):F.circle(26,y,11,fill='white');F.text(26,y,str(n),bold=True,halo=False)
add('3-09',1,F,'Sassan imel','A screen with an e-mail. The numbers show 1 the address, 2 the subject, 3 the greeting, 4 the message, 5 closing and name, 6 the attached paper. A button says Aika.')
F=Figure()
for i,(a,b) in enumerate((('1','Labari'),('2',"Al'ada"),('3','Kalmomi'),('4','Fassara'),('5','Intanet'),('6','Dariya da\nhikima'))):
    x=30+i%3*118;y=12+i//3*116;F.rect(x,y,104,100,fill='white');F.text(x+14,y+16,a,bold=True);F.text(x+52,y+34,b,bold=True)
    for k in range(3):F.line(x+14,y+62+k*12,x+90,y+62+k*12,w=1.4,stroke='grey')
add('3-10',1,F,'Shafuka shida na mujallar aji','Six pages in two rows with their headings: report, custom, words, translation, internet, humour and wisdom.')
S.save()
