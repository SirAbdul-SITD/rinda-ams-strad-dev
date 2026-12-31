SET_=Set('s2-health-education-2025')
def fig(i,F,t,a,n=1,K=K,SET_=SET_):
    if not isinstance(F,str):
        w=F.check()
        if w:print(i,n,w)
        x=F.crossings()
        if x:print('  look',i,n,x)
    SET_.add(K+i,n,F,t,a)
def box(F,x,y,w,h,t,f='lblue',b=False,z=13.4,**k):
    F.rect(x-w/2,y-h/2,w,h,r=6,fill=f,sw=2,**k);F.text(x,y,t,size=z,bold=b,halo=False)
def num(F,n,x,y):F.circle(x,y,10,fill='ink',w=1);F.text(x,y+.5,str(n),color='white',bold=True,halo=False)
def eq(a,b,e=1e-6):assert abs(a-b)<=e,(a,b)
f1=old('s3-biology-2-01')[1]['s3-biology-2-01-1'];f2=old('j2-basic-science-1-08')[1]['j2-basic-science-1-08-2']
# 1-01
F=Figure();F.table([['Organisation','Main work for health education'],['WHO, since 1948','Advice, standards, help in outbreaks'],['UNICEF','Children and mothers: vaccines, water, schools'],['Nigerian Red Cross','Volunteers, first aid, talks in the village'],['Ministries and agencies','Plans, health workers, vaccination'],['Training schools','Health educators, environmental health officers'],['Associations','Meet, write, advise']],widths=[1.15,2],align='start',firstcol=True)
fig('1-01',F,'Organisations that work for health education','Table of six kinds of organisations with their main work: World Health Organization, UNICEF, Nigerian Red Cross, ministries and agencies, training schools, professional associations.')
fig('1-02',f1,'Human reproductive organs from the front','Above, man: testes with epididymis in the scrotum, sperm ducts, seminal vesicles, prostate gland, urethra through the penis, bladder. Below, woman: ovaries, oviducts, uterus with thick wall and lining, cervix, vagina.')
fig('1-03',f2,'The two circuits of the blood','Broken blue lines: blood poor in oxygen flows from the body to the right side of the heart and on to the lungs. Full red lines: blood rich in oxygen flows from the lungs to the left side of the heart and on to the body.')
eq(70*72,5040);eq(5040*60,302400)
# 1-04
F=Figure();box(F,200,24,120,30,'Diseases','lblue',True)
box(F,72,92,128,40,'communicable\n(germs, parasites)','lred',True,13);box(F,262,92,170,40,'non-communicable','lgreen',True)
F.line(200,39,200,56);F.line(72,56,262,56);F.line(72,56,72,72);F.line(262,56,262,72);F.text(72,130,'malaria, cholera,\nmeasles, ringworm',size=13)
F.line(262,112,262,128) if 0 else None;F.line(168,112,168,268)
F.line(168,112,177,112) if 0 else F.line(168,92,177,92)
F.line(168,92,168,268)
for j,(a,b) in enumerate([('deficiency','scurvy, rickets'),('inherited','sickle cell disease'),('way of life and wear','stroke, most diabetes'),('surroundings, work','lead poisoning'),('mental','depression')]):
    y=136+33*j;F.line(168,y,180,y);F.text(186,y-7,a,anchor='start',bold=True,size=13.4);F.text(186,y+8,b,anchor='start',size=13)
fig('1-04',F,'Diseases grouped by cause','Tree: diseases divide into communicable ones, such as malaria and cholera, and non-communicable ones. These are deficiency, inherited, way of life and wear, surroundings and work, and mental diseases, each with an example.')
F=Figure();P=[(20,170),(60,169),(110,167),(150,150),(190,92),(230,52),(265,60),(300,112),(335,155),(385,167)]
F.line(16,176,392,176,w=2);F.arrow(16,176,16,24,w=2);F.text(24,18,'how ill the person feels',anchor='start',size=13)
for x in(58,140,196,284):F.line(x,30,x,176,w=1.2,stroke='grey',dash='5 4')
F.curve(P,stroke='red',w=3);F.arrow(40,120,40,164,w=2.2)
for n,x in((1,38),(2,100),(3,168),(4,240),(5,338)):num(F,n,x,192)
F.text(200,222,'1 germs enter    2 incubation: feels well, may pass on germs',size=13);F.text(200,240,'3 first signs    4 full illness    5 recovery',size=13)
fig('1-04',F,'The course of an infection','A curve shows how ill a person feels in five stages: 1 germs enter, 2 incubation, the curve stays flat, 3 first signs, it rises, 4 full illness, it is highest, 5 recovery, it falls.',2)
# 1-10
eq(36/120*100,30);eq(19/380*100,5);eq(36+19,55);eq(925/25,37);eq(225/25,9);eq(37/925*1000,40)
F=Figure();F.barchart({'Well A: 36 of 120':30,'Other wells: 19 of 380':5},ylabel='ill persons in %',step=10,top=40,values=True)
fig('1-10',F,'Attack rates at the wells','Bar chart: of the people who drink from well A 30 percent fell ill, of the people who use other wells 5 percent.')
# 1-11
eq(2000/2/50,20);eq(26/40*100,65);eq(78/120*100,65)
F=Figure()
for x,t,f in((62,'SOURCE\nsick person','lred'),(200,'WAY\nwater, air, insect','lgrey'),(338,'PERSON\nstill healthy','lgreen')):box(F,x,40,112,44,t,f,False,13.4)
F.arrow(120,40,142,40,w=3);F.arrow(258,40,280,40,w=3)
for x,t in((62,'find early\ntreat\nisolate\nnotify'),(200,'safe water, latrine\nhand washing\nnets\nairy rooms'),(338,'vaccination\ngood food\nknowledge\nquarantine of contacts')):
    F.arrow(x,96,x,66,stroke='blue',w=2.2);F.text(x,136,t,size=13.4)
F.text(200,186,'One good cut stops the chain; several cuts are safer.',size=13.4,bold=True)
fig('1-11',F,'Three places to stop a disease','Three boxes joined by arrows: source, way, person. Under the source: find early, treat, isolate, notify. Under the way: safe water, latrine, hand washing, nets, airy rooms. Under the person: vaccination, good food, knowledge, quarantine of contacts.')
# 2-02
F=Figure()
for j,(t,g) in enumerate([('Factory','NAFDAC inspects\nand registers'),('Lorry and store','checked for heat,\ndates, false goods'),('Pharmacy','Pharmacy Council:\nlicensed shop, trained staff'),('Doctor, nurse','their Councils:\ntraining and conduct'),('Patient','checks packet,\ncomplains, reports')]):
    y=26+50*j;box(F,86,y,140,32,t,'lblue' if j<4 else 'lgreen',True);F.line(158,y,196,y,dash='4 4',w=1.6,stroke='red');F.text(204,y,g,anchor='start',size=13.4)
    if j<4:F.arrow(86,y+17,86,y+33,w=2.4)
fig('2-02',F,'The way of a medicine and its guards','On the left a chain from factory to lorry and store, pharmacy, doctor or nurse and patient. On the right the guard of each place: NAFDAC, checks of store and dates, Pharmacy Council, councils of doctors and nurses, and the patient who checks and complains.')
eq(2/40*100,5);eq(6/150*100,4)
# 2-03
eq(45/60*100,75);eq(round(44/60*100),73);eq(2500*12,30000);eq(1800*16,28800)
F=Figure()
for y,n,t in((40,45,'with drops: 45 of 60 well'),(126,44,'with coloured water: 44 of 60 well')):
    F.text(18,y-22,t,anchor='start',bold=True,size=13.4)
    for i in range(60):F.circle(24+(i%30)*12.2,y+(i//30)*15,4.8,fill='mblue' if i<n else 'white',w=1.4)
    F.text(18,y+36,f'{n} ÷ 60 = {round(n/60*100)}%',anchor='start',size=13.4)
F.text(382,y+36,'one person difference: no proof',anchor='end',size=13.4,color='red')
fig('2-03',F,'A fair test of the drops','Two rows of 60 small circles, filled for well after a week. With drops 45 of 60, that is 75 percent; with coloured water 44 of 60, that is 73 percent. The difference is one person.')
# 2-04
eq(5*12000,60000);eq(3*9000+280000,307000);eq(60000+2700,62700)
F=Figure();L=['1 Join\nand pay','2 Choose\na clinic','3 Get\nthe card','4 When ill:\nthis clinic first','5 Treated there\nor referred','6 The fund\npays the bill']
for j,t in enumerate(L):
    x=68+132*(j%3);y=36+82*(j//3) if j<3 else 118;box(F,x,y,112,46,t,'lblue' if j<3 else 'lgreen')
    if j%3<2:F.arrow(x+57,y,x+75,y,w=2.4)
F.polyline([(332,60),(332,77),(68,77)],w=2.2);F.arrow(68,77,68,94,w=2.2)
box(F,200,172,376,30,'Emergency: nearest hospital first, then tell the scheme','lred',False,13)
fig('2-04',F,'From joining to treatment','Six boxes: join and pay, choose a clinic, get the card, when ill go to this clinic first, be treated there or referred, the fund pays the bill. Below: in an emergency go to the nearest hospital at once and inform the scheme soon.')
F=Figure();F.barchart({'Year with an operation':[307,62.7],'Healthy year':[0,60]},series=['without insurance','with insurance'],ylabel='thousand naira',step=100,top=400,values=True)
fig('2-04',F,'Cost for a family of five in two different years','Bar chart in thousand naira. Year with an operation: 307 without insurance, 62.7 with insurance. Healthy year: 0 without, 60 with insurance. The prices are invented.',2)
# 2-05
eq(40000*.5/1000,20);eq(20-10-6,4);eq(3*45000*30,4050000)
F=Figure()
for j,(t,d) in enumerate([('Generation','make less'),('Storage','bin with lid'),('Collection','twice a week\nor more'),('Transport','covered lorry'),('Treatment','sort, recycle,\ncompost'),('Disposal','sanitary\nlandfill')]):
    r,c=divmod(j,3);x=68+132*c;y=30+96*r;box(F,x,y,112,30,f'{j+1} {t}','lblue' if j<5 else 'lgrey',True);F.text(x,y+32,d,size=13)
    if c<2:F.arrow(x+57,y,x+75,y,w=2.4)
F.polyline([(332,80),(332,92),(68,92)],w=2);F.arrow(68,92,68,109,w=2)
fig('2-05',F,'Six stages of waste management','Six boxes in order: 1 generation, make less; 2 storage in a bin with a lid; 3 collection twice a week or more; 4 transport in a covered lorry; 5 treatment: sort, recycle, compost; 6 disposal in a sanitary landfill.')
F=Figure();x=20;sc=18
for w,t,f,h in((10,'10 t\ncompost','lgreen',None),(6,'6 t\nrecycling','lblue',45),(4,'4 t\nrest','mgrey',None)):
    F.rect(x,26,w*sc,54,fill=f,sw=2.2);F.text(x+w*sc/2,53,t,halo=False,bold=True);x+=w*sc
F.dim((20,26),(380,26),'20 tonnes a day',-10)
for i in range(4):F.icon('bus',44+52*i,130,40) if 0 else F.rect(24+50*i,116,40,24,fill='mgrey' if i==0 else 'white',sw=2) or F.circle(33+50*i,142,4.5,fill='ink') or F.circle(55+50*i,142,4.5,fill='ink') or F.text(44+50*i,128,'5 t',size=13,halo=False)
F.text(228,122,'without sorting: 4 lorries',anchor='start',size=13);F.text(228,140,'with sorting: 1 lorry (grey)',anchor='start',size=13)
fig('2-05',F,'Where the 20 tonnes can go','A bar of 20 tonnes in three parts: 10 tonnes for compost, 6 tonnes for recycling, 4 tonnes rest. Without sorting four lorries of 5 tonnes are needed each day, with full sorting one.',2)
# 2-07
eq(3.6*3,10.8);eq(10.8/4,2.7)
F=Figure();F.line(10,196,392,196,w=2.4);F.polygon([(108,196),(108,96),(276,96),(276,196)],fill='lblue',w=2.6);F.polygon([(92,98),(192,40),(292,98)],fill='lred',w=2.6);F.line(192,96,192,196,w=2)
F.rect(124,120,34,30,fill='white');F.line(141,120,141,150);F.rect(222,136,30,60,fill='white')
for x in(120,142,164):F.rect(x-8,176,17,13,r=2,fill='white',sw=1.6)
F.rect(332,142,40,54,fill='lgrey',sw=2.2);F.polygon([(326,142),(378,134),(378,142)],fill='white');F.rect(344,158,16,38,fill='white',sw=1.8)
F.icon('tap',52,172,44)
num(F,1,52,136);num(F,2,352,120);num(F,3,142,163);num(F,4,192,72);num(F,5,237,122)
F.text(200,216,'1 safe water   2 improved toilet   3 not more than 3 in a room',size=13);F.text(200,234,'4 lasting building, safe place   5 right to stay (key of the door)',size=13)
fig('2-07',F,'Five questions about a home','A house from the front, cut open, with five numbers: 1 a tap with safe water, 2 a toilet, 3 a room with three beds, 4 the roof and walls, 5 the door, which stands for the right to stay.')
# 2-08
F=Figure();F.table([['Moment','Aim','Motorcycle','Hot pot and child'],['Before','It does not happen','brakes, light, sober, slow','handle turned in, child kept away'],['During','It harms less','helmet, shoes, long trousers','clothing off quickly if not stuck'],['After','Nobody dies who could live','warn, 112 or 122, first aid','cool water 20 minutes, clinic']],widths=[.8,1.1,1.35,1.4],align='start',firstcol=True)
fig('2-08',F,'Three moments of an accident','Table with before, during and after. For a motorcycle: good brakes, light and slow riding; helmet and shoes; warn traffic, call, first aid. For a hot pot: handle turned in; wet clothing off quickly if it does not stick; cool water for 20 minutes and clinic.')
def stopw(v):u=v/3.6;return u,u*u/14
F=Figure()
for j,v in enumerate((30,60,90)):
    u,bz=stopw(v);y=30+48*j;k=4.2;F.text(56,y+11,f'{v} km/h',anchor='end',size=13.4,bold=True);F.rect(64,y,u*k,22,fill='lred',sw=1.8);F.rect(64+u*k,y,bz*k,22,fill='white',sw=1.8);F.hatch([(64+u*k,y),(64+(u+bz)*k,y),(64+(u+bz)*k,y+22),(64+u*k,y+22)],gap=7);F.text(64+(u+bz)*k+8,y+11,f'{round(u+bz)} m',anchor='start',bold=True,size=13.4) ;print(v,round(u+bz))
F.rect(64,176,18,12,fill='lred',sw=1.4);F.text(88,182,'one second before braking',anchor='start',size=13);F.rect(262,176,18,12,sw=1.4);F.hatch([(262,176),(280,176),(280,188),(262,188)],gap=5);F.text(286,182,'braking',anchor='start',size=13)
fig('2-08',F,'Way to stop on a dry road','Three bars. At 30 kilometres an hour a vehicle needs about 13 metres to stop, at 60 about 37 metres, at 90 about 70 metres. The first part of each bar is the way in the one second before braking, the second the braking.',2)
# 2-09
F=Figure()
def bone(F,x,y,flip=1,dx=0):
    pass
def joint(x,mode):
    d=16 if mode==2 else 0
    # upper bone
    F.path(f'M{x-11} 24 L{x-11} 78 Q{x-26} 88 {x-22} 100 Q{x} 112 {x+22} 100 Q{x+26} 88 {x+11} 78 L{x+11} 24 Z',fill='white',w=2.4)
    a=x+(34 if mode==2 else 0);t=108 if mode<2 else 94
    F.path(f'M{a-24} {t+4} Q{a} {t+14} {a+24} {t+4} Q{a+26} {t+18} {a+11} {t+28} L{a+11} {t+84} L{a-11} {t+84} L{a-11} {t+28} Q{a-26} {t+18} {a-24} {t+4} Z',fill='white',w=2.4)
for x,m,t in((66,0,'healthy'),(200,1,'sprain'),(330,2,'dislocation')):
    joint(x,m);F.text(x+(12 if m==2 else 0),212,t,bold=True)
for s in(-1,1):F.line(66+s*25,86,66+s*25,126,w=5,stroke='red')
F.line(175,86,175,126,w=5,stroke='red');F.line(225,84,228,100,w=5,stroke='red');F.line(222,112,225,128,w=5,stroke='red')
F.line(305,86,328,106,w=4,stroke='red');F.line(355,86,389,108,w=4,stroke='red') if 0 else None
F.label('ligament',91,106,118,60);F.label('torn',227,106,256,62);F.label('bone out of\nits place',364,104,386,60) if 0 else F.text(378,62,'bone out\nof place',size=13)
fig('2-09',F,'Healthy joint, sprain and dislocation','Three simple joints of two bones. Healthy: red ligaments hold the bones on both sides. Sprain: one ligament is torn, the bones are still in place. Dislocation: the lower bone has slipped sideways out of the joint.')
# 2-10
F=Figure();F.table([['Agency','What it does'],['Red Cross, St John','volunteers; first aid at events and crashes; courses'],['FRSC (122)','rescue after road crashes'],['Fire service','fire, trapped people, wells, buildings'],['NEMA, SEMA','floods and other disasters; bring helpers together'],['Hospital, ambulance','treatment on the way and in the emergency unit'],['Police, Civil Defence','secure the place, keep the road free']],widths=[1.05,2],align='start',firstcol=True)
fig('2-10',F,'Who gives help and rescue','Table of agencies and their work: Red Cross and St John, Federal Road Safety Corps with the number 122, fire service, NEMA and state agencies, hospital and ambulance, police and Civil Defence.')
F=Figure()
for j,(t,f) in enumerate([('1\nmake\nsafe','lgreen'),('2\ncall\n112','lgreen'),('3\nfirst\naid','lgreen'),('4\nambu-\nlance','lblue'),('5\nhospital','lblue')]):
    x=42+79*j;F.ellipse(x,52,36,38,fill=f,w=2.6);F.text(x,52,t,halo=False,bold=True,size=13.4)
    if j<4:F.ellipse(x+39.5,52,11,7,fill='white',w=2.4)
F.brace((6,96),(236,96),'') if 0 else None
F.line(10,104,232,104,w=2.4);F.text(120,120,'people at the place: you',size=13.4);F.line(246,104,394,104,w=2.4,stroke='blue');F.text(320,120,'trained agencies',size=13.4,color='blue')
fig('2-10',F,'The chain of help','Five links of a chain: 1 make safe, 2 call 112, 3 first aid, 4 ambulance, 5 hospital. The first three are done by the people at the place, the last two by trained agencies.',2)
# 2-11
F=Figure();F.flow(['1 Cool down','2 One speaks, the other repeats','3 Name the problem, not the person','4 Look for three ways','5 Agree on one; look again in a week'],w=270)
F.text(200,236,'Violence? No talking first: safety and help.',bold=True,color='red',size=13.4) if 0 else None
fig('2-11',F,'Five steps out of a quarrel','Five boxes from top to bottom: cool down; one speaks and the other repeats; name the problem, not the person; look for three ways; agree on one and look again in a week.')
F=Figure();box(F,200,110,104,44,'family in\ndifficulty','lred',True)
for x,y,t in((68,26,'relative,\nneighbour'),(200,26,'religious\nleader'),(332,26,'school\ncounsellor'),(60,110,'health\ncentre'),(340,110,'social\nwelfare'),(110,194,'family court,\nlegal aid'),(290,194,'police, 112\nin danger')):
    box(F,x,y,108,40,t,'lblue' if '112' not in t else 'white')
    a,b=(200+(x-200)*.0,110);dx,dy=x-200,y-110
    s=min(54/abs(dx) if dx else 9,24/abs(dy) if dy else 9);e=min(56/abs(dx) if dx else 9,22/abs(dy) if dy else 9)
    F.arrow(200+dx*s,110+dy*s,x-dx*e,y-dy*e,w=2)
fig('2-11',F,'Doors of help for a family','In the middle a family in difficulty. Arrows lead to relative or neighbour, religious leader, school counsellor, health centre, social welfare, family court and legal aid, and in danger police, 112.',2)
# 3-02
eq(6000+24000+8000+12000,50000);eq(50000/20,2500);eq(42000/14,3000)
F=Figure();F.icon('house',38,64,54);F.icon('clinic',362,64,60)
for j,(t,c) in enumerate([('deciding','know the signs;\nshe may go at once'),('reaching','driver, savings,\nstay near'),('getting care','ask before;\nblood donors')]):
    x=104+88*j;num(F,j+1,x,36);F.text(x,62,t,bold=True,size=13.4);F.text(x+(0),122+(0 if j!=1 else 34),c,size=13,color='blue');F.line(x,86,x,(106 if j!=1 else 140),stroke='blue',w=1.4)
F.arrow(68,82,334,82,w=2.6);F.text(38,102,'home',size=13);F.text(364,102,'hospital',size=13)
fig('3-02',F,'Three delays on the way to help','From home to hospital there are three delays: 1 deciding, 2 reaching the place, 3 getting care there. Below each its cure: know the danger signs; driver and savings; ask before which place is ready and find blood donors.')
F=Figure();F.line(24,60,388,60,w=2.6);X=lambda d:30+d*8.2
for d0,d1,t,y in((0,1,'within\n24 hours',104),(2,3,'day 2 to 3',24),(7,14,'second week\n(day 7 to 14)',104),(35,42,'week six',24)):
    F.rect(X(d0),50,max(8,(d1-d0)*8.2),20,fill='lred',sw=1.8);m=(X(d0)+X(d1))/2;F.line(m,70 if y>60 else 50,m,86 if y>60 else 34,w=1.2);F.text(max(m,34),y,t,size=13.4,bold=True)
for w in range(1,7):F.line(X(7*w),56,X(7*w),64,w=1.6);F.text(X(7*w),78 if w not in(1,2) else 78,str(w*7) if w not in(1,2) else '',size=13)
F.text(X(24),104,'days after birth',size=13)
fig('3-02',F,'Contacts after birth','Line of six weeks after birth with four marks: within 24 hours, on day 2 to 3, in the second week from day 7 to 14, and in week six.',2)
# 3-03
eq(60000*.42,25200);eq(60000*.16/40,240);eq(60*37,2220);assert ceil(2220/175)==13;eq(45000*.16/40,180);eq(30000*.15/45,100);eq(1400/175,8)
F=Figure()
def pyr(cx,v,t):
    for (l,p,h),y in zip(v,(126,60,34)):
        w=p*1.55;hh=h;F.rect(cx-w,y,w,hh,fill='lblue',sw=2);F.rect(cx,y,w,hh,fill='lred',sw=2);F.text(cx,y+hh/2,f'{p}%',size=13.4,bold=True)
    F.text(cx,178,t,bold=True);F.text(cx-42,18,'men',size=13);F.text(cx+42,18,'women',size=13)
pyr(118,[('',42,34),('',55,66),('',3,26)],'Town A: many children');pyr(304,[('',18,34),('',64,66),('',18,26)],'Town B: many old people') if 0 else None
F=Figure()
def pyr(cx,v,t):
    # height of a bar = years: 0-14 (15), 15-64 (50), 65+ (20 drawn); width = percent for each year
    y=182
    for (p,yr) in v:
        h=yr*1.75;w=p/yr*30/2*1.1;y-=h;F.rect(cx-w,y,w,h,fill='lblue',sw=2);F.rect(cx,y,w,h,fill='lred',sw=2);F.text(cx+(0 if w>20 else w+22),y+h/2,f'{p}%',size=13.4,bold=True)
    F.text(cx,214,t,size=13.4,bold=True);F.text(cx-28,20,'men',size=13);F.text(cx+30,20,'women',size=13)
pyr(134,[(42,15),(55,50),(3,20)],'Town A');pyr(318,[(18,15),(64,50),(18,20)],'Town B')
for y,t in((169,'0 to 14'),(112,'15 to 64'),(51,'65 and\nover')):F.text(36,y,t,size=13)
F.text(200,234,'The width shows how many people there are for each year of age.',size=13)
fig('3-03',F,'Population pyramids of two towns','Town A has a broad foot: 42 percent are under 15, 55 percent from 15 to 64, 3 percent 65 and over. Town B has straight sides: 18, 64 and 18 percent. Men on the left, women on the right.')
# 3-06
F=Figure()
for j,(t,d,f) in enumerate([('STOP','count to ten,\nbreathe out long','lred'),('NAME','"I am angry"','lblue'),('THINK','Is it true?\nWhat follows?','lblue'),('ACT','speak, walk,\nask, let go','lgreen')]):
    x=52+99*j;y=150-30*j;F.rect(x-46,y-14,92,28,fill=f,sw=2.2);num(F,j+1,x-34,y);F.text(x+10,y,t,bold=True,halo=False);F.text(x,y+(34 if j!=1 else 27),d,size=13)
    if j<3:F.arrow(x+20,y-17,x+50,y-30,w=2.2)
fig('3-06',F,'Four steps for a strong feeling','Four steps that go upwards: 1 stop, count to ten and breathe out long; 2 name the feeling; 3 think whether the thought is true and what follows; 4 act: speak, walk, ask or let go.')
F=Figure()
for j,(l,t,r,p) in enumerate([('likes the\nknown','openness','curious',.7),('easy-going','care for duty','orderly',.45),('quiet','outgoing nature','lively',.25),('critical','kindness','trusting',.6),('feels quickly\nand strongly','steadiness','calm',.5)]):
    y=30+44*j;F.line(106,y,308,y,w=2.4);F.line(207,y-6,207,y+6,w=1.4);F.circle(106+202*p,y,7,fill='mblue');F.text(98,y,l,anchor='end',size=13);F.text(316,y,r,anchor='start',size=13);F.text(207,y-16,t,bold=True,size=13.4)
F.text(207,238,'An invented person. No end is good or bad.',size=13)
fig('3-06',F,'Five traits of personality','Five lines with a ring for an invented person: openness between likes the known and curious; care for duty between easy-going and orderly; outgoing nature between quiet and lively; kindness between critical and trusting; steadiness between feels quickly and strongly and calm.',2)
# 3-08
F=Figure();box(F,54,66,92,44,'SENDER\nnurse','lblue',False);box(F,200,66,108,44,'CHANNEL\nradio, poster','lgrey',False);box(F,346,66,92,44,'RECEIVER\nmother','lgreen',False)
F.arrow(101,66,145,66,w=2.6);F.arrow(255,66,299,66,w=2.6);F.text(123,52,'message',size=13)  if 0 else F.text(123,34,'message',size=13)
F.line(123,42,123,60,w=1.2)
F.polyline([(346,89),(346,130),(54,130)],w=2.2,dash='6 4',stroke='blue');F.arrow(54,130,54,92,w=2.2,stroke='blue');F.text(200,144,'feedback: question, answer, face',color='blue',size=13.4)
F.polyline([(262,8),(274,20),(266,24),(278,44)],stroke='red',w=2.4);F.text(284,14,'noise: language,\nfear, rumour',anchor='start',size=13,color='red')
fig('3-08',F,'The way of a health message','Sender, for example a nurse, sends a message through a channel such as radio or poster to the receiver, a mother. A broken arrow brings feedback back to the sender. Noise, such as another language, fear or rumour, disturbs the way.')
eq(8000*.6,4800);eq(4800*.75,3600);eq(3600/3,1200);eq(1200/8000,.15);eq(5000*.8*.5*.25,500)
F=Figure()
for j,(v,t) in enumerate([(8000,'all mothers'),(4800,'reached'),(3600,'understood'),(1200,'came')]):
    w=v/8000*230;y=12+40*j;F.rect(200-w/2,y,w,30,fill='lblue' if j<3 else 'mgreen',sw=2);F.text(200,y+15,f'{v:,}'.replace(',',' ') if 0 else f'{v:,}',bold=True,halo=False,size=13.4);F.text(322,y+15,t,anchor='start',size=13.4)
F.text(200,184,'1,200 of 8,000 = 15%',bold=True)
fig('3-08',F,'From all mothers to those who came','Four bars that become shorter: 8,000 mothers, 4,800 reached, 3,600 understood, 1,200 came. That is 15 percent of all.',2)
# 3-09
eq(5+15+10+10,40);eq(800*6/(800*.2),30);eq(8+12+15+10,45)
F=Figure()
sc=[('1','5 s','"Diarrhoea? No ORS\npacket yet? Do this."'),('2','15 s','1 litre clean water, sugar 6,\nsalt ½ level teaspoon'),('3','10 s','"Stir. Small sips.\nGo on with breast milk."'),('4','10 s','"Blood, sunken eyes, cannot\ndrink? Clinic at once."')]
for j,(n,s,w) in enumerate(sc):
    x=6+198*(j%2);y=8+136*(j//2);F.rect(x,y,190,78,fill='white',sw=2.4);num(F,n,x+14,y+14);F.text(x+172,y+13,s,bold=True,size=13.4);F.text(x+95,y+104,w,size=13)
F.icon('person',92,50,52);F.icon('drop',122,44,22) if 0 else None
F.icon('bottle',262,48,48);F.text(262,80,'',size=13);F.icon('spoon',312,46,44)
F.icon('cup',84,184,46);F.icon('spoon',118,178,40)
F.icon('clinic',300,184,60)
fig('3-09',F,'Storyboard of a film of 40 seconds','Four scenes with time and words. 1, 5 seconds: a child is ill. 2, 15 seconds: one litre of clean water, six level teaspoons of sugar, half a level teaspoon of salt. 3, 10 seconds: stir and give small sips. 4, 10 seconds: danger signs, clinic at once.')
# 3-10
eq(sum(5**i for i in range(1,5)),780);eq(sum(4**i for i in range(1,5)),340)
F=Figure();F.circle(200,20,8,fill='mred')
l1=[(40+80*i,64) for i in range(5)]
for x,y in l1:F.line(200,28,x,y-7,w=1.6);F.circle(x,y,7,fill='lred',w=1.8)
for x,y in l1:
    for k in range(5):q=x-30+15*k;F.line(x,y+7,q,102,w=1);F.circle(q,106,4.4,fill='lred',w=1.2)
for i in range(125):F.dot(8.0+i*3.08,136,1.15)
F.rect(6,158,384,8,fill='mred',sw=1)
for y,t in((20,'1 sender'),(64,'')):F.text(214,y-2,t,anchor='start',size=13) if t else None
F.text(200,184,'5     25     125     625:   together 780 people',bold=True)
fig('3-10',F,'How a message runs','One sender sends to 5 people, each of them to 5 others: 5, 25, 125 and 625 people in four rounds. Together 780 people have the message.')
F=Figure()
for j,(t,d) in enumerate([('TRUTH','checked facts, source, date'),('NO HARM','no doses, no dares, no frightening pictures'),('CONSENT','ask before; a child: parent or guardian too'),('PRIVACY','no name, face, class or village'),('RESPECT','no mocking of illness, tribe or faith')]):
    y=22+38*j;box(F,64,y,104,28,t,'lblue',True);F.text(126,y,d,anchor='start',size=13.4)
box(F,200,214,384,28,'One answer is "no" or "I do not know": do not send.','lred',True,13.4)
fig('3-10',F,'Five words before you press send','Truth: checked facts with source and date. No harm. Consent: ask before. Privacy: no name, face, class or village. Respect. If one answer is no or I do not know, the message is not sent.',2)
# 3-11
st=[5200,6100,4800,7500,8000,3900,6500];eq(sum(st),42000);eq(sum(st)/7,6000);eq(3/75,.04);eq(40/1000,.04)
F=Figure();F.rect(158,10,56,40,fill='lgrey',sw=2);F.rect(158,130,56,40,fill='lgrey',sw=2);F.rect(142,44,88,92,r=14,fill='white',sw=3);F.text(186,74,'pulse 78',bold=True,size=14);F.text(186,98,'960 steps',bold=True,size=14);F.text(186,192,'front',size=13)
F.rect(312,10,56,40,fill='lgrey',sw=2) if 0 else None
F.rect(286,44,88,92,r=14,fill='lgrey',sw=3);F.circle(330,90,20,fill='white',w=2);F.circle(330,90,8,fill='mgreen',w=1.6);F.text(330,192,'side on the skin',size=13)
F.label('light sensor:\npulse',330,98,336,162) if 0 else F.text(330,154,'green light: pulse',size=13);F.line(330,110,330,146,w=1.2)
F.text(60,64,'motion sensor\ninside:\nsteps, sleep',size=13);F.line(104,64,146,84,w=1.2);F.text(60,128,'place finder:\nway, speed',size=13);F.line(104,128,146,112,w=1.2)
fig('3-11',F,'A watch that measures','Left the front of a watch with the values pulse 78 and 960 steps; inside are a motion sensor for steps and sleep and a place finder for way and speed. Right the side on the skin with a green light that finds the pulse.')
F=Figure();F.barchart(dict(zip(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],st)),ylabel='steps',step=2000,top=10000,values=True)
fig('3-11',F,"Zainab's steps in one week",'Bar chart: Monday 5,200, Tuesday 6,100, Wednesday 4,800, Thursday 7,500, Friday 8,000, Saturday 3,900, Sunday 6,500 steps. The mean is 6,000.',2)
SET_.save()
