import sys;sys.path.insert(0,'/work/ln/tmp/j1-hausa-2025');sys.path.insert(0,'/work/ln')
from y25 import Year
from hb import load,form
from fig import *
D='/work/ln/tmp/j1-hausa-2025/'
Y=Year('j1-hausa');o='j1-hausa-'
Y.official(["Waƙar Baka","Rubutacciyar Waƙa","Wasan Kwaikwayo","Bukukuwa","Sunayen Dangi","Ayyukan Mutanen Gida","Jinsi","Adadi","Insha'i","Kalmomin Aikatau","Zagin Aikatau","Lokutan Hausa","Shifta","Fihirisa","Alamomin Rubutu","Ƙa'idojin Rubutu","Rubuta Labari","Sauraron Labarai","Wasiƙa"])
load(Y,D+'t.txt')
for a,t,w,c in(('1-09',1,8,'Wasan Kwaikwayo'),('1-10',1,10,"Insha'i"),('2-01',2,4,'Rubuta Labari'),('2-04',2,8,'Wasiƙa'),('2-05',2,9,'Wasiƙa'),('2-06',3,1,'Rubutacciyar Waƙa'),('2-07',3,2,'Rubutacciyar Waƙa'),('2-08',3,5,'Rubuta Labari'),('2-09',3,6,'Rubuta Labari')):Y.keep(o+a,t,w,[c])
Y.adapt(o+'1-02',1,1,["Ƙa'idojin Rubutu"],{'topic':"Ƙa'idojin Rubutu: Baƙaƙe da Haruffa Masu Lanƙwasa",'subtopic':'Spelling: the consonants and the hooked letters',
 'previous_knowledge':'Students can read and write simple Hausa words from primary school and know the five vowels a, i, u, e, o.'})
Y.adapt(o+'1-08',1,7,['Wasan Kwaikwayo'],{'topic':"Wasan Kwaikwayo: Ma'ana da Sassa",'previous_knowledge':'Students know folk tales from home and have seen people act at school, at a feast or on a screen.'})
Y.adapt('j2-hausa-2-02',1,6,['Adadi'],{'topic':"Adadi: Tilo da Jam'i",'subtopic':'Number: one and many, and how Hausa forms the plural',
 'previous_knowledge':'Students know masculine and feminine nouns and use ne and ce, wani and wata correctly.',
 'introduction':[('Tell the class that Hausa has','Write the word "adadi": number. Tell the class that Hausa has')],
 'presentation':[('Write: "Tilo: abu ɗaya.','Write: "Adadi yana nuna yawan abu: ɗaya ko fiye." Then: "Tilo: abu ɗaya.'),('Board summary:\nTilo:','Board summary:\nAdadi yana nuna yawan abu: ɗaya ko fiye.\nTilo:'),("Idan suna ya canja, wakilin suna da sifa ma sukan canja:","Idan suna ya canja, kalmomin da suke tare da shi ma sukan canja:")]})
Y.adapt(o+'1-05',2,3,['Lokutan Hausa'],{'topic':'Lokutan Hausa: Jiya, Yanzu, Gobe','subtopic':'The times of the verb: past, present and future',
 'objectives':[('use the right pronoun for each person in a simple sentence','name the three times shown by the words before a verb'),('correct sentences in which the pronoun does not agree','correct sentences in which the person word or the time is wrong')],
 'previous_knowledge':'Students know zagin aikatau for the eight persons in the past and can take yana and muna apart.',
 'introduction':[('Point out that the small word before the verb tells who did it and when. Today is about these small words.','Say, "Last week the small word before the verb told us who did the work. Today we find its second secret: together with its sign it also tells us when."')],
 'presentation':[('Wakilin suna yana nuna wanda ya yi aiki da lokacin aikin.','Zagin aikatau da alamar lokaci suna nuna wanda ya yi aiki da lokacin aikin.'),('The small word has changed: ya, yana, zai.','The word before the verb has changed: ya, yana, zai.')]})
Y.adapt(o+'3-07',2,5,['Bukukuwa'],{'topic':'Bukukuwa: Hawan Sallah da Kamun Kifi na Argungu','previous_knowledge':'Students have been to a festival or have heard of one, and can write about an event in good order.'})
Y.adapt('j2-hausa-2-09',2,7,['Waƙar Baka'],{'topic':'Waƙar Baka da Kayan Kiɗa','subtopic':'Oral songs and musical instruments',
 'previous_knowledge':'Students have heard songs at work, at play and at festivals such as Sallah and Kalankuwa.',
 'introduction':[('"Mu yi aiki tare!" Make a movement of hoeing','"Mu daka gero tare!" Make a movement of pounding'),('Farmers have known','People who pound and farm have known')],
 'presentation':[('Jagora: Ga shara a filinmu!\nAmshi: Mu share, mu gyara!\nJagora: Ga ciyawa a bakin aji!\nAmshi: Mu share, mu gyara!\nJagora: Tsabta tana kawo lafiya!\nAmshi: Mu share, mu gyara!',
  "Jagora: Rana tana zafi a filinmu!\nAmshi: Mu shuka itace, mu shuka!\nJagora: Inuwa tana da daɗi!\nAmshi: Mu shuka itace, mu shuka!\nJagora: 'Ya'yan itace abinci ne!\nAmshi: Mu shuka itace, mu shuka!"),
  ('Step 5: Comparing with a written poem. Ask, "Waƙar baka da rubutacciyar waƙa: me ya bambanta su?" Collect: the oral song has a chorus and music, and the singer may change words while singing; the written poem has fixed lines and verses. Both have beat and a message.',
   'Step 5: Song and plain talk. Ask, "Waƙar baka da magana ta yau da kullum: me ya bambanta su?" Collect: the song has a beat, a chorus and often instruments; words come back again and again; the singer may change words while singing. Say that next term students meet the sister of this song, the written poem, whose lines are fixed on paper.'),
  ('Misalin amshi: Mu share, mu gyara!','Misalin amshi: Mu shuka itace, mu shuka!')],
 'evaluation':[('6. Faɗi bambanci ɗaya tsakanin waƙar baka da rubutacciyar waƙa.','6. Faɗi bambanci ɗaya tsakanin waƙar baka da magana ta yau da kullum.'),('6. Misali: Waƙar baka tana da amshi da kiɗa; rubutacciya tana da tsayayyun ɗangwaye da baitoci.','6. Misali: Waƙar baka tana da amshi, kari da kiɗa; magana ba ta da su.')],
 'conclusion':'Perform the whole song with the new lines while the class moves as if it dug a hole and planted a tree. Ask, "Hannuwanku sun gaji?" The song made the work short: that is the proof of the lesson.',
 'assignment':[('a kan "Wanke hannu"','a kan "Ruwa mai tsabta"'),('3. Misali: Amshi: Mu wanke hannu! Jagora: Kafin mu ci abinci! Bayan mun yi wasa! Da ruwa da sabulu!','3. Misali: Amshi: Mu tafasa ruwa! Jagora: Ruwan rafi yana da datti! Yara suna son lafiya! Mu rufe tulu da murfi!')]})
Y.adapt(o+'3-02',3,7,['Rubuta Labari'],{'materials':[('strips with proverbs from last term','the strips with the proverbs of week 5')]})
Y.adapt(o+'3-10',3,9,["Insha'i"],{'previous_knowledge':"Students can write descriptions and stories and use saboda, domin and idan when they speak."})
form(Y);Y.save()
S=Set('j1-hausa-2025')
def add(w,n,F,t,a):S.add('j1-hausa-2025-'+w,n,F,t,a)
F=Figure();F.tree(('Kaka Audu da\nKaka Habiba',['Goggo Ladi',('Baba Isa da\nMama Rakiya',['Musa\n(yaya)','NURA\n(ni)','Zainab\n(ƙanwa)']),'Baffa Sani']))
add('1-03',1,F,'Bishiyar dangin Nura','A family tree of three generations. At the top the grandparents Audu and Habiba. Below them their children Ladi, Isa with his wife Rakiya, and Sani. Under Isa and Rakiya their children Musa, Nura and Zainab.')
F=Figure();F.table([['','Musa (15)','Jummai (12)','Ali (7)'],['Safe','ɗebo ruwa','share ɗaki','ba kaji abinci'],['Rana','makaranta','makaranta','makaranta'],['Yamma','kiwon awaki','wanke kwano','tattara kaya'],['Dare','karatu','karatu','karatu']],widths=[.8,1.4,1.4,1.5],firstcol=True)
add('1-04',1,F,'Teburin aikin gida na rana ɗaya','A table of the work of three children aged 15, 12 and 7 in the morning, at noon, in the evening and at night. Each has two tasks at home, school at noon and reading at night.')
F=Figure();F.table([['Namiji','Mace'],['wannan gida ... ne','wannan mota ... ce'],['wani yaro','wata yarinya'],['wancan gida','waccan mota'],['nawa, naka, nasa','tawa, taka, tasa'],['Baƙo ya zo.','Baƙuwa ta zo.']])
add('1-05',1,F,'Kalmomin da suke bin jinsi','A table with two columns, masculine and feminine: wannan with ne or ce, wani and wata, wancan and waccan, nawa and tawa, and ya and ta before the verb.')
F=Figure();F.table([['Mutum','Zagi','Misali'],['ni','na','na tafi'],['kai','ka','ka tafi'],['ke','kin','kin tafi'],['shi','ya','ya tafi'],['ita','ta','ta tafi'],['mu','mun','mun tafi'],['ku','kun','kun tafi'],['su','sun','sun tafi']],firstcol=True)
add('2-02',1,F,'Zagin aikatau na mutum takwas','A table with the eight persons ni to su, the zagi of each in the past, and the example with tafi.')
F=Figure();F.flow(['1  Tattaunawa: me, yaushe, a ina?','2  Kasafin kuɗi','3  Gayyata ko sanarwa','4  Raba aiki','5  Ranar biki','6  Tsabtacewa da godiya'],w=280)
add('2-06',1,F,'Matakan shirya biki','Six boxes from top to bottom joined by arrows: discussion, budget, invitation, sharing the work, the day of the feast, cleaning and thanks.')
F=Figure();F.table([['Tambaya','Labari na 1','Labari na 2'],['Wa?','',''],['Me?','',''],['A ina?','',''],['Yaushe?','',''],['Me ya sa?','','']],firstcol=True)
add('2-10',1,F,'Akwatunan mai sauraro','An empty table for two news items with the five questions who, what, where, when and why.')
F=Figure()
R=[(30,'kafa','harafi ba daidai ba:\nƙafa'),(98,'ya  na','a haɗa: yana'),(166,'zata','a raba: za ta'),(234,'mun  gida','an manta kalma:\nmun je gida')]
for y,a,b in R:F.text(100,y,a,size=20,halo=False);F.arrow(176,y,214,y);F.text(222,y,b,anchor='start')
F.line(77,44,123,44,w=3,stroke='red')
F.path('M91 86 C94 74 108 74 111 86',w=3,stroke='red')
F.line(100,150,100,182,w=3,stroke='red')
F.path('M90 262 L96 246 L102 262',w=3,stroke='red');F.text(96,272,'je',color='red')
add('3-04',1,F,'Alamomin mai gyara','Four signs of a checker in red. A line under a wrong letter, a bow over two parts that are joined, an upright line between two words that are kept apart, and an arrow head from below where a word is missing.')
F=Figure();F.rect(50,8,300,262,fill='white');F.text(200,30,'FIHIRISA',bold=True)
for i,(a,b) in enumerate((('auduga','22'),('dawa','8, 15-17'),('gyaɗa','9'),('gyaɗar ƙasa','duba gyaɗa'),('masara','12-14, 31'),('ruwan sama','5'),('shuka','6-7'),('taki','20'))):F.text(74,60+i*26,a,anchor='start');F.text(326,60+i*26,b,anchor='end')
add('3-08',1,F,'Misalin fihirisa','A page with the heading Fihirisa. Eight words about farming stand in alphabetical order at the left, their page numbers at the right. Beside gyaɗar ƙasa stands: see gyaɗa.')
F=Figure();F.table([['','jiya','yanzu','gobe'],['namiji','Yaro ya zo','Yaro yana zuwa','Yaro zai zo'],['mace','Yarinya ta zo','Yarinya tana zuwa','Yarinya za ta zo'],["jam'i",'Yara sun zo','Yara suna zuwa','Yara za su zo']],widths=[.8,1.3,1.7,1.5],firstcol=True)
add('3-10',1,F,'Jinsi, adadi da lokaci a jimla ɗaya','A table with the sentence the child comes for a boy, a girl and many children, yesterday, now and tomorrow.')
F=Figure();F.table([['Suna','Alama','Misali'],['aya','.','Na gaji.'],['waƙafi',',','gishiri, mai'],['alamar tambaya','?','Kun zo?'],['alamar motsin rai','!','Madalla!'],['ruwa biyu',':','LADI: Na zo.'],['alamar zance','" "','Ya ce, "Zo."'],['karan ɗori','-','sannu-sannu'],['baka biyu','( )','(Ta fita)']],widths=[1.6,.7,1.5])
add('1-09',1,F,'Alamomin rubutu takwas','A table of eight punctuation marks: full stop, comma, question mark, exclamation mark, colon, speech marks, hyphen and brackets, each with its Hausa name and an example.')
F=Figure();F.table([['Ana haɗawa','Ana rabawa'],['jakata, gonarsu','mai shago'],['ina, kana, yana','za ki, za ta, za mu'],['zan, zai','ba zan, ba zai'],['ban, bai','ba ta, ba mu'],["kowa, kowane, ko'ina",'me ya sa, wane ne'],['nakan, takan','ya gan ni, ta ba mu']])
add('3-03',1,F,'Haɗa kalma da raba kalma','A table with two columns. Left, words written as one: possessives, ina and yana, zan and zai, ban and bai, ko-words. Right, words kept apart: mai shago, za ki, ba ta, me ya sa, ya gan ni.')
S.save()
