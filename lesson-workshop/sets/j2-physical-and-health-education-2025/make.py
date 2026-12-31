"""JSS 2 PHE 2025: kept and adapted lessons, texts t1..t3.txt, figures. python3 make.py (may run again and again)"""
import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/phe','/work/ln/tmp/j1-physical-and-health-education-2025']
from phe import *
from y25 import Year
import lib25
A='j1-physical-and-health-education-';B='j2-physical-and-health-education-'
Y=Year('j2-physical-and-health-education');D='/work/ln/tmp/j2-physical-and-health-education-2025/'
lib25.put(Y,[D+f't{i}.txt' for i in(1,2,3)])
HL,SH,NC,OF,TT='Healthy Living at Home, School and Community','School Health Programme','Non-communicable Diseases','Track and Field Officiating','Table Tennis'
PE,FA,LT,RE='Issues in Physical Education','First Aid','Life-threatening Signs','Recreation, Leisure and Dance'
# ----- term 1
Y.adapt(A+'3-05',1,2,[SH],{'topic':SH,'subtopic':'Meaning, five parts and the health services of the school','previous_knowledge':'Students know what healthy living at home, in school and in the community means.',
 'presentation':[('We shall study it fully in JSS 2.','We shall look at it closely next week.')]})
Y.adapt(B+'3-07',1,3,[SH],{'topic':SH,'previous_knowledge':'Students know the five parts of the school health programme from last week.'})
Y.keep(B+'3-08',1,4,[HL])
Y.keep(B+'3-09',1,6,[NC])
Y.adapt(B+'3-10',1,7,[NC],{'objectives':[('promise for the holidays','promise for the next four weeks')],
 'presentation':[('one small habit for the holidays that can be counted','one small habit for the next four weeks that can be counted')],
 'conclusion':[('fix a day after the holidays for the report','fix a day in four weeks for the report')]})
Y.keep(A+'1-10',1,8,[OF])
# ----- term 2
Y.adapt(B+'2-01',2,1,[TT],{'previous_knowledge':'From JSS 1 students know that a net keeps the players apart in some non-contact sports, and they can warm up safely.',
 'presentation':[('In this term we learn two of them. Table tennis began','This term we learn table tennis. It began')],
 'assignment':[('Name two differences between table tennis and volleyball and two things that are the same.','Name two differences between table tennis and football and two things that are the same.')]})
Y.keep(B+'2-02',2,2,[TT]);Y.keep(B+'2-03',2,3,[TT])
Y.adapt(B+'1-06',2,5,[PE],{'topic':PE,'subtopic':'Drugs, violence and false age in sport; laws and sport for all','previous_knowledge':'Students know why parents, girls and safe teams matter in school sport.',
 'objectives':[('5. write a code of conduct for the class.','5. tell rules of the game, rules of sport and laws of the country apart.')],
 'presentation':[(' A game without fairness has no meaning, because the result says nothing.',''),
  (' Some drugs build muscles in an unnatural way, others hide tiredness.',''),
  (' Practise a calm answer in pairs. One says, "The referee is blind!" The other breathes out and says, "We play on and speak to the captain after the match."',''),
  ('\n\nBoard summary:\n','''

Step 6: Three kinds of law. Rules of the game say how we play: a table tennis game goes to 11 points. Rules of sport are made by federations and bind all athletes, such as the rules against doping. An athlete can be tested at any time, and to refuse a test counts as an offence too. Laws of the country hold for everybody, also on the field: hitting a referee, false papers, theft or selling drugs can bring a person before a court. Say a case; students call "game", "sport" or "country": handball (game), forbidden pills (sport), a forged birth certificate (sport and country).

Board summary:
'''),
  ('Code of conduct:\n1. Keep the rules.\n2. Respect the referee.\n3. No drugs.\n4. True age.\n5. Nobody is left out.\n6. Shake hands after the match.','Three kinds of law:\n1. rules of the game: how we play\n2. rules of sport: doping, age, bans\n3. laws of the country: hold also on the field\nOur code: keep the rules, respect the referee, no drugs, true age, nobody is left out, shake hands.')],
 'evaluation':[('6. How can a catching game be changed for a student who does not see well?','6. How can a catching game be changed for a student who does not see well?\n7. Rule of the game, rule of sport or law of the country: (a) a ban for doping (b) 11 points for a game of table tennis (c) punishment for forged papers?'),
  ('6. For example: use a ball that makes a sound, and let a partner guide by voice.','6. For example: use a ball that makes a sound, and let a partner guide by voice.\n7. (a) rule of sport (b) rule of the game (c) law of the country.')],
 'conclusion':[('Read the code of conduct together. All who agree sign it on the paper chart, and it is','Read the code on the board together. All who agree sign it on the paper chart, and it is')]})
# ----- term 3
Y.adapt(B+'3-05',3,3,[LT],{'topic':LT,'previous_knowledge':'Students know the red signs and the steps danger, response, call, airway and breathing.'})
Y.adapt(B+'3-03',3,4,[FA],{'topic':FA,'previous_knowledge':'Students know the four first steps and the first-aid box, and from JSS 1 how to press on a heavy bleeding.'})
Y.adapt(B+'3-04',3,5,[FA],{'topic':FA,'previous_knowledge':'Students can treat wounds. They know that bones meet at the joints and that muscles move them.',
 'presentation':[('Sprain: a ligament at a joint is stretched or torn, for example','Sprain: a ligament, a strong band that holds two bones together at a joint, is stretched or torn, for example'),
  ('Strain: a muscle or tendon is stretched or torn, for example','Strain: a muscle or its tendon, the cord that ties it to the bone, is stretched or torn, for example')]})
Y.adapt(B+'1-07',3,8,[RE],{'previous_knowledge':'Students know from JSS 1 what recreation is, and they can give first aid and warm up safely.'})
Y.adapt(B+'1-09',3,9,[RE],{'previous_knowledge':'Students know the meaning of recreation, and many have seen older people play ayo.'})
Y.keep(B+'1-10',3,10,[RE])
f=lib25.fig
f(Y,2,9,1,B+'3-02',1);f(Y,1,10,1,'s2-physical-education-3-01',1)
Y.official([HL,SH,'Environmental Pollution',NC,OF,TT,'Soccer Officiating',PE,'Issues in Health Education','First Responders','Principles of First Response','Responder Safety Techniques','Conventional and Improvised First Aid Items',LT,FA,'Disaster at Home, School and Community',RE,'Nigerian Sports Heroes'])
# ----- corrections of the subject editor (each old text must stand there exactly once)
def fix(ident,ch,care=None):
    i=f'{Y.key}-{ident}';n=Y.n[i]
    for k,v in ch.items():
        for a,b in (v if isinstance(v,list) else [(n[k],v)]):
            assert n[k].count(a)==1,(ident,k,n[k].count(a),a[:60]);n[k]=n[k].replace(a,b)
    if care:
        assert Y.care[i].count(care[0])==1,(ident,Y.care[i]);Y.care[i]=Y.care[i].replace(*care)
fix('1-02',{'introduction':'Read the note of a class teacher aloud: "Monday. Timi holds the book very close to his eyes. Halima has been coughing for three weeks. Four students share one cup. Behind the kitchen lies broken glass." Ask, "Which of these can the class teacher solve alone? Who else is needed?" A school needs one plan for all of it.',
 'evaluation':[('(a) a clean toilet (b) a lesson on drugs (c) a nurse who cleans a wound?','(a) a talk about malaria (b) covered pots of the food sellers (c) measuring the height of all students?'),('5. (a) healthful school environment (b) health education (c) school health services.','5. (a) health education (b) school feeding (c) school health services.'),('6. Why should a student with chickenpox stay at home for a time?','6. Why should a student with measles stay at home for a time?')],
 'conclusion':[('Go back to the five students of the story and let the class say what the school does for each of them.','Go back to the four lines of the note and let the class say what the school does about each of them.')],
 'assignment':[('2. In a class of 48 students, 6 did not see the letters well.','2. In a class of 45 students, 5 did not see the letters well.'),('2. 6/48 = 1/8.','2. 5/45 = 1/9.'),('3. Write a short letter to the head teacher with one kind and useful idea for the health of our school.','3. Write three rules for our class that stop diseases from spreading, and one reason for each.')]})
fix('1-07',{'presentation':[(' Discuss each with an example.',''),(' and signs it with a friend',''),('hospital at once, every minute counts.','hospital at once.'),('may and should do sport','should do sport'),(' Goal: 60.',''),('cold air, strong perfume, running','cold air, running'),('60 minutes a day at your age;','60 minutes a day;')]})
fix('2-01',{'assignment':[('4. Different: size of the ball, bat instead of hands, number of players. Same: a net divides the sides, nobody touches the opponent.','4. For example different: size of the ball, bat instead of feet, number of players, a net between the sides. Same: two sides play against each other with a ball, points or goals are counted, rules and fair play hold.')]})
fix('3-03',{'introduction':[('Most have about 14 to 22 breaths a minute.','Most have about 12 to 20 breaths a minute.')],
 'presentation':[(' Press for 30 seconds: at least 50 times.',''),('chew well, do not talk with a full mouth, no groundnuts','chew well, no groundnuts'),('Remember: "Shout','"Shout'),('never swim alone, only with a lifeguard or good adult swimmer, no unknown water','never swim alone, no unknown water'),('mouth down); watch the breathing','mouth down)'),('until help comes. Do not give anything to drink.','until help comes; nothing to drink.'),('on an adult, hard and fast, 100','on an adult, 100')]})
fix('3-04',{'presentation':[('Finish by putting used cloths into a closed bag and washing the hands.','Then put used cloths into a closed bag and wash the hands.')]})
fix('3-05',{'presentation':[(' Pairs act the scene.',''),('\nDrawing: the arm sling.',''),('give fresh air, keep people away','keep people away'),(', often after sweating','')]})
Y.save()
ID='j2-physical-and-health-education-2025';S=Set(ID)
def add(i,n,F,t,a):S.add(f'{ID}-{i}',n,F,t,a)
def box(F,x,y,w,h,t,s='',c='lblue'):
    F.rect(x,y,w,h,r=7,fill=c)
    if s:F.text(x+w/2,y+15,t,bold=True,halo=False);F.text(x+w/2,y+15+(h-15)/2,s,halo=False)
    else:F.text(x+w/2,y+h/2,t,bold=True,halo=False)
F=Figure();F.listtree(('Healthy living',[('Home',['fresh air, little smoke','safe covered water','treated net at night']),('School',['breakfast, clean hands','play, tell when ill']),('Community',['clean gutters, vaccination','help for neighbours'])]))
add('1-01',1,F,'Healthy living in three places','A tree with three branches. Home: fresh air and little smoke, safe covered water, treated net at night. School: breakfast, clean hands, play, tell when ill. Community: clean gutters, vaccination, help for neighbours.')
F=Figure()
F.text(92,12,'pollutant',bold=True);F.text(308,12,'harms',bold=True)
for i,(a,b) in enumerate((('smoke and dust','lungs and heart'),('sewage in water','gut'),('lead from batteries, ore','brain'),('farm chemicals','skin, nerves, gut'),('noise','ear, sleep, blood pressure'))):
    y=28+i*42;F.rect(6,y,172,32,r=7,fill='lgrey');F.text(92,y+16,a,halo=False);F.arrow(180,y+16,218,y+16);F.rect(222,y,172,32,r=7,fill='lred');F.text(308,y+16,b,halo=False)
add('1-05',1,F,'Pollutants and the parts of the body they harm','Five arrows. Smoke and dust: lungs and heart. Sewage in water: gut. Lead from batteries and ore: brain. Farm chemicals: skin, nerves and gut. Noise: ear, sleep and blood pressure.')
# officials at the finish and at the sand pit
F=Figure()
F.rect(8,40,384,72,fill='#e9d3c0')
for i in range(1,4):F.line(8,40+18*i,392,40+18*i,w=1.2,stroke='white')
F.line(330,40,330,112,w=5,stroke='white');F.line(60,40,60,112,w=3,stroke='white')
F.arrow(150,130,240,130,stroke='blue');F.text(195,145,'running direction',color='blue')
def off(x,y,l,c='lblue'):F.circle(x,y,12,fill=c);F.text(x,y,l,bold=True,halo=False)
off(40,20,'S');off(84,20,'C')
for k in range(3):off(302+28*k,20,'T','lgreen')
off(316,132,'J','lred');off(344,132,'J','lred');off(195,20,'U')
F.text(60,126,'start');F.text(376,126,'finish')
F.rect(150,176,60,34,fill='#e9d3c0');F.rect(210,166,130,54,fill='#f1e2bd');F.line(196,176,196,210,w=5,stroke='white');F.text(275,193,'sand pit')
off(196,232,'F','lred');off(275,240,'F','lred');off(366,193,'R','lgrey')
F.text(200,284,'S starter   C recaller   T timekeepers\nU umpire   J finish judges   F field judges\nR recorder',size=14)
add('1-09',1,F,'Places of the officials','The track and the sand pit from above. At the start stand the starter and the recaller, along the lanes an umpire, at the finish line three timekeepers and two finish judges, at the sand pit two field judges and the recorder.')
F=Figure();y=170
for x,c,t in((110,'white','white flag up:\nvalid, measure'),(290,'mred','red flag up:\nfailure, no measure')):
    ground(F,x-70,x+70,y);R=man(F,x,y,1.3,torso=90,arm=(70,88),arm2=(-95,-88),leg=(-88,-90),leg2=(-94,-92));hx,hy=R['hand'][:2]
    F.line(hx,hy+8,hx,hy-46,w=3.5);F.rect(hx,hy-46,40,26,fill=c);F.text(x,y+24,t)
add('1-09',2,F,'The two flags of the field judge','Left: a judge holds a white flag up, the trial is valid and is measured. Right: a judge holds a red flag up, the trial is a failure and is not measured.')
F=Figure()
F.flowchart({'a':('box','goal, penalty,\nred card or\nwrong player?',0,0),'b':('box','VAR sees a clear mistake\non the screen',0,1),'c':('box','VAR speaks to the referee',0,2),'d':('box','referee looks at the screen\nor accepts the advice',0,3),'e':('oval','referee decides',0,4)},['a b','b c','c d','d e'],cw=250,x=200)
add('1-10',2,F,'How the video assistant referee helps','Five boxes from top to bottom: a matter of goal, penalty, red card or wrong player; the VAR sees a clear mistake on the screen; the VAR speaks to the referee; the referee looks at the screen or accepts the advice; the referee decides.')
F=Figure()
for i,(a,b,c) in enumerate((('1 NO','say it loudly,\nif it is safe','lred'),('2 GO','to a place with\nother people','lblue'),('3 TELL','a trusted adult,\nagain until\nsomebody helps','lgreen'))):
    x=6+i*133;box(F,x,20,120,86,a,b,c)
    if i:F.arrow(x-13,63,x-1,63)
F.text(200,128,'It is never the fault of the victim.',bold=True)
add('2-04',1,F,'Three steps against harassment','Three boxes joined by arrows. 1 No: say it loudly, if it is safe. 2 Go: to a place with other people. 3 Tell: a trusted adult, again until somebody helps. Below: it is never the fault of the victim.')
F=Figure()
for i,(a,b) in enumerate((('promise','job, school,\nfootball'),('journey','a known\nperson leads'),('control','phone and\npapers gone'),('use','begging,\nno pay'))):
    x=4+i*100;box(F,x,16,90,96 if 0 else 78,a,None or b.replace('job, school,','job, school,'),'lred')
    if i:F.arrow(x-10,55,x-1,55)
F.arrow(49,146,49,98,stroke='green');F.text(20,160,'easiest place to break the chain:\nask, check, tell your parents',anchor='start',color='green')
add('2-06',1,F,'The chain of a trafficker','Four boxes joined by arrows: promise of a job, school or football trial; journey with somebody known; control, no phone, no papers, an invented debt; use, begging or work without pay. An arrow points to the first box: here the chain is easiest to break by asking, checking and telling the parents.')
F=Figure();F.listtree(('Gender-based violence',[('Body',['beating, burning']),('Sexual',['forced touch, rape']),('Mind',['threats, insults, locking in']),('Money and rights',['no school, wages taken']),('Harmful customs',['marriage of children, cutting'])]))
add('2-07',1,F,'Forms of gender-based violence','A tree with five branches. Body: beating, burning. Sexual: forced touch, rape. Mind: threats, insults, locking in. Money and rights: no school, wages taken. Harmful customs: marriage of children, cutting.')
F=Figure()
L=['make\nsafe','call','first\naid','first\nresponders','hospital']
for i,t in enumerate(L):
    x=42+i*79
    if i:F.line(x-44,60,x-35,60,w=7,stroke='grey')
    F.rect(x-36,34,72,52,r=18,fill=('lgreen' if i<3 else 'lblue'));F.text(x,60,t,halo=False,size=13)
F.text(121,110,'people at the place',color='green');F.text(320,110,'trained helpers')
add('2-08',1,F,'The chain from the scene to the hospital','Five links of a chain: make safe, call, first aid, done by people at the place; first responders and hospital, trained helpers.')
# road scene from above
F=Figure();F.rect(4,60,392,80,fill='lgrey',stroke='none',sw=0);F.line(4,60,396,60,w=2);F.line(4,140,396,140,w=2);F.line(4,100,396,100,w=2.5,stroke='white',dash='12 10')
F.rect(170,106,52,26,r=6,fill='mblue');F.rect(184,110,22,18,r=3,fill='white');F.text(196,152+0,'car',)
for x,yy in((36,120),(356,80)):F.polygon([(x-13,yy+11),(x+13,yy+11),(x,yy-12)],fill='white',stroke='red',w=3.5) if 0 else F.path(f'M{x-13} {yy+11} L{x+13} {yy+11} L{x} {yy-12} Z',fill='white',stroke='red',w=3.5)
F.dim(50,176,170,176,'about 50 large steps') if 0 else (F.arrow(50,172,168,172,both=True),F.text(109,186,'about 50 large steps'))
F.circle(256,160,7,fill='mred');F.circle(276,166,7,fill='mgreen');F.circle(292,156,7,fill='mgreen')
F.label('injured person and helpers\noff the road',276,174,300,204,anchor='middle')
F.label('warning sign',36,108,46,30,anchor='middle');F.label('warning sign',356,68,346,30,anchor='middle')
for k in range(5):F.circle(150+k*20,20,6,fill='white')
F.text(190,40,'onlookers keep away')
add('2-10',1,F,'A safe place after a road accident, seen from above','A road with a car. Warning signs stand on both sides, about 50 large steps before the car. The injured person and two helpers are off the road. Onlookers keep away on the other side.')
F=Figure();F.table([['from the box','improvised'],['sterile gauze','clean ironed handkerchief'],['glove','clean nylon bag'],['triangular bandage','headscarf, wrapper'],['splint','rolled newspaper, umbrella, cardboard'],['roller bandage','strips of clean cotton cloth'],['stretcher','two poles and two buttoned shirts'],['cold pack','wet cloth']],widths=[2,3])
add('3-01',1,F,'From the box and improvised','A table. Sterile gauze: clean ironed handkerchief. Glove: clean nylon bag. Triangular bandage: headscarf or wrapper. Splint: rolled newspaper, umbrella, cardboard. Roller bandage: strips of clean cotton cloth. Stretcher: two poles and two buttoned shirts. Cold pack: wet cloth.')
F=Figure()
q=['Awake and answers clearly?','Breathes easily?','No heavy bleeding?','Skin warm, pulse usual?']
F.rect(282,20,112,176,r=8,fill='lred');F.text(338,92,'RED',bold=True,halo=False);F.text(338,122,'call 112,\nfirst aid, stay',halo=False)
for i,t in enumerate(q):
    y=20+i*48;F.rect(6,y,206,32,r=7,fill='lblue');F.text(109,y+16,t,halo=False);F.arrow(213,y+16,280,y+16,stroke='red');F.text(246,y+6,'no',color='red')
    F.arrow(109,y+33,109,y+47,stroke='green');F.text(134,y+40,'yes',color='green')
F.rect(6,212,388,32,r=7,fill='lgreen');F.text(200,228,'clinic today, or care at home; look again',halo=False)
add('3-02',1,F,'Four questions in the same order','A chart. Awake and answers clearly? Breathes easily? No heavy bleeding? Skin warm and pulse usual? Each no leads to red: call 112, first aid, stay. Four times yes leads to: clinic today or care at home, look again.')
F=Figure();F.cycle(['1 deep cut','2 does not wake,\nbreathes','3 burn','4 broken arm','5 not breathing\n(cushion)'],title='5 stations\n8 minutes each\n= 40 minutes')
add('3-06',1,F,'Five stations in a ring','Five boxes in a ring joined by arrows: 1 deep cut, 2 does not wake but breathes, 3 burn, 4 broken arm, 5 not breathing, on a cushion. In the middle: 5 stations, 8 minutes each, 40 minutes.')
# house plan
F=Figure();F.rect(60,20,220,140,fill='white',sw=4);F.line(170,20,170,72,w=4);F.line(170,104,170,160,w=4);F.line(60,90,96,90,w=4);F.line(128,90,170,90,w=4)
F.line(210,160,244,160,w=6,stroke='white');F.line(60,112,60,142,w=6,stroke='white')
F.text(115,44,'bedroom');F.text(116,142,'kitchen');F.text(228,60,'sitting room')
F.path('M112 64 L112 126 L30 126',w=2.5,stroke='red') if 0 else None
F.arrow(112,60,112,110,stroke='green');F.arrow(100,126,34,126,stroke='green');F.arrow(138,74+14,200,88,stroke='green') if 0 else F.arrow(150,88+4,150,92) if 0 else None
F.arrow(226,84,226,196,stroke='green')
F.text(30,150,'way\nout 2');F.text(258,184,'way out 1',anchor='start')
F.rect(16,58,20,30,r=6,fill='mred');F.label('gas cylinder\noutside',26,58,30,22,anchor='middle') if 0 else F.text(28,38,'gas\ncylinder')
F.circle(226,222,13,fill='mgreen');F.text(246,222,'meeting point',anchor='start')
F.text(290,112,'keys beside\nthe door',anchor='start');F.line(288,120,248,154,w=1.4)
add('3-07',1,F,'A house with two ways out and a meeting point','A house from above with a bedroom, a kitchen and a sitting room. Way out 1 is the front door, way out 2 the kitchen door. The keys hang beside the front door, the gas cylinder stands outside, and the meeting point is in front of the house.')
F=Figure();F.timeline([(1968,'Olympic football\nteam, T. Balogun helps'),(1994,'S. Keshi: Africa\nCup as captain'),(1996,'Olympic gold: football\nand long jump'),(1997,'S. Bada: world\nindoor champion'),(2000,'relay in Sydney,\ngold given later'),(2013,'S. Keshi: Africa\nCup as coach'),(2016,'Paralympic gold:\nN. Nwosu')],true_scale=False)
add('3-11',1,F,'Time line of Nigerian sports heroes','1968 the Olympic football team prepared with the help of Teslim Balogun; 1994 Stephen Keshi captain of the winners of the Africa Cup; 1996 Olympic gold in football and long jump; 1997 Sunday Bada world indoor champion; 2000 relay in Sydney, gold given later; 2013 Stephen Keshi coach of the winners of the Africa Cup; 2016 Paralympic gold for Ndidi Nwosu.')
S.save()
