"""JSS 1 PHE 2025: kept and adapted lessons, texts t1..t3.txt, figures. python3 make.py (may run again and again)"""
import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/phe','/work/ln/tmp/j1-physical-and-health-education-2025']
from phe import *
from y25 import Year
import lib25
A='j1-physical-and-health-education-';B='j2-physical-and-health-education-';C='j3-physical-and-health-education-'
Y=Year('j1-physical-and-health-education');D='/work/ln/tmp/j1-physical-and-health-education-2025/'
lib25.put(Y,[D+f't{i}.txt' for i in(1,2,3)])
PH,SC,PA,PO,FI,BC='Personal Health','School and Community Health','Pathogens','Posture and Postural Defects','Physical Fitness','Body Conditioning'
FN,LJ,HJ,FE,SO,RE,CS,NC='Food and Nutrition','Long Jump','High Jump','Field Events','Soccer','Recreation, Leisure and Dance','Contact Sports','Non-contact Sports'
# ----- term 1
Y.adapt(A+'3-04',1,2,[PH],{'previous_knowledge':"Students know the four groups of things that decide our health. In primary school they learnt to bathe, cut the nails and wash the hands."})
Y.adapt(A+'3-06',1,4,[SC],{'topic':SC,'subtopic':'A healthy community and the way of refuse','previous_knowledge':'Students know what each person can do for his or her own health and how to keep the body clean.'})
Y.adapt(A+'3-09',1,6,[PA],{'topic':PA,'previous_knowledge':'Students know that sewage and dirty hands carry germs and that some diseases pass from person to person.'})
Y.adapt(A+'3-10',1,7,[PA],{'topic':PA,'conclusion':[('Close the year with the sentence','Close with the sentence')]})
Y.adapt(B+'1-02',1,8,[PO],{'previous_knowledge':'Students can stand, sit and walk. From their own back they know the backbone as a row of small bones.',
 'materials':[('(about 3 kg)','(about 2 kg)')],
 'presentation':[('A student of 40 kg: 40 ÷ 10 = 4 kg.','A student of 35 kg: 35 ÷ 10 = 3.5 kg.'),('at most about 1/10 of the body weight (40 kg: 4 kg)','at most about 1/10 of the body weight (35 kg: 3.5 kg)')],
 'evaluation':[('a student of 45 kg?','a student of 38 kg?'),('45 ÷ 10 = 4.5 kg.','38 ÷ 10 = 3.8 kg.')]})
Y.adapt(A+'1-02',1,10,[FI],{'topic':FI,'previous_knowledge':'Students took part in games and exercises in primary school and know what good posture is.'})
# ----- term 2
Y.keep(A+'1-03',2,1,[FI]);Y.keep(A+'1-04',2,2,[BC]);Y.keep(A+'1-05',2,3,[BC]);Y.keep(A+'1-06',2,4,[BC]);Y.keep(A+'3-07',2,5,[FN])
Y.adapt(A+'3-01',2,7,[CS,NC],{'previous_knowledge':'Students have played football and other games in primary school and know how to warm up safely.'})
Y.adapt(A+'2-04',2,11,[LJ],{'topic':'Athletics: Long Jump','subtopic':'The four phases, measuring and a small contest','previous_knowledge':'Students have done the standing long jump, and they can warm up and run safely.'})
# ----- term 3
Y.adapt(B+'2-07',3,1,[HJ],{'topic':'Athletics: High Jump','subtopic':'The scissors style','previous_knowledge':'Students learnt the long jump last term: approach, take-off, flight and landing.',
 'presentation':[('(a) Walk and scissor over a rope at knee height, 5 times. (b) Five steps of run, rope at thigh height, 5 times. (c) Raise the rope by 5 cm at a time. Who fails may go back to a lower height.','(a) Walk and scissor over a rope at the height of the shin, 5 times. (b) Three steps, rope at knee height, 5 times. (c) Five steps, and the rope rises by 5 cm at a time, not higher than the hip. Who fails may go back to a lower height.'),
  ('Bala cleared 1.05 m, 1.10 m and failed three times at 1.15 m. His result is 1.10 m.','Laraba cleared 0.80 m and 0.85 m and failed three times at 0.90 m. Her result is 0.85 m.')],
 'evaluation':[('Titi clears 1.00 m, 1.05 m and 1.10 m and fails three times at 1.15 m. What is her result?','Efe clears 0.75 m, 0.80 m and 0.85 m and fails three times at 0.90 m. What is his result?'),('5. 1.10 m.','5. 0.85 m.')],
 'assignment':[('Heights begin at 0.90 m and rise by 5 cm. Which is the sixth height?','Heights begin at 0.70 m and rise by 5 cm. Which is the fifth height?'),('0.90 m + 5 × 0.05 m = 1.15 m.','0.70 m + 4 × 0.05 m = 0.90 m.')]})
Y.adapt(B+'2-08',3,2,[FE],{'topic':'Athletics: Field Events','subtopic':'Jumps and throws; the shot put from standing','previous_knowledge':'Students know two jumps, the long jump and the high jump, and can measure a jump.',
 'objectives':[('1. describe the shot, the circle and the landing sector.','1. name the field events and describe the shot, the circle and the landing sector.')],
 'materials':[('(1 kg to 2 kg), or shots for the class (about 3 kg) if the school has them','(about 1 kg)')],
 'presentation':[('Step 1: The event. The shot put is a field event','Step 1: The event. Field events are the jumps (long, triple, high, pole vault) and the throws (shot put, discus, javelin, hammer). The shot put is a field event'),
  (' Wet hands and wet shots are dried.',''),(' Check each student before the next step.',''),
  ('In class we use bags of 1 kg to 2 kg.','In JSS 1 we use bags of about 1 kg.'),
  ('Three trials, the best counts: 5.40 m, 5.85 m, foul gives 5.85 m.','Three trials, the best counts: 5.60 m, 5.85 m, foul gives 5.85 m.'),
  ('Board summary:\n','Board summary:\nField events: jumps (long, triple, high, pole vault) and throws (shot put, discus, javelin, hammer)\n')],
 'evaluation':[('Four trials are written: 6.12 m, foul, 6.35 m, 6.08 m. Which counts?','Four trials are written: 4.72 m, foul, 4.95 m, 4.80 m. Which counts?'),('6. 6.35 m, the longest valid put.','6. 4.95 m, the longest valid put.')],
 'assignment':[('Find the average of three puts: 5.40 m, 5.70 m and 6.00 m.','Find the average of three puts: 4.20 m, 4.50 m and 4.80 m.'),('5.40 + 5.70 + 6.00 = 17.10; 17.10 ÷ 3 = 5.70 m.','4.20 + 4.50 + 4.80 = 13.50; 13.50 ÷ 3 = 4.50 m.'),('with 1 kg of sand','with half a kilogram of sand')]})
Y.adapt(C+'1-09',3,3,[FE],{'topic':'Athletics: Field Events','subtopic':'The discus: grip, spin and the standing throw with a ring','previous_knowledge':'Last week students learnt the shot put from standing, the rules of the circle and the calls "Put!" and "Collect!".',
 'objectives':[('2. hold and release a discus or ring correctly.','2. hold and release a ring or light disc correctly.')],
 'materials':'Old bicycle tyres, rubber rings, plastic lids or flat pieces of wood with smooth edges; one real discus to show, if there is one; chalk, rope for the sector, tape, flags.',
 'introduction':'Bring the lid of a plastic bucket. Roll it along the floor like a wheel: it stays upright. Stand it still and let go: it falls over. Ask, "The lid is the same. What did it have the first time?" It turned. "A disc that turns is steady, on the ground and also in the air. Today your first finger learns to give it this spin."',
 'presentation':[('Women throw 1 kg, men 2 kg, students of your age 1 kg or less.','Women throw 1 kg, men 2 kg. In JSS 1 we throw rings, tyres and lids.'),
  ('The ancient Greeks already threw the discus at their games.','People threw the discus at games in Greece more than two thousand years ago.'),
  ('A wet discus is dried. Nobody turns round with a discus today; we throw from standing.','Nobody turns round with the disc; we throw from standing.'),
  ('then roll the discus along the ground like a wheel. It must','then roll the lid along the ground like a wheel. It must'),
  ('First with rings or tyres, then with the discus. Five throws each in groups.','First with rings, then with tyres or lids. Five throws each in groups.')],
 'evaluation':[('fetch the discuses together','fetch the rings together')],
 'conclusion':'Three students throw a last time while the class names the phases aloud: "wind, hip, release". Count the rings and tyres. Ask, "Which has the bigger circle, the shot put or the discus?" The discus, with 2.50 m.',
 'assignment':[('18.40 m, 19.15 m and 18.95 m','11.30 m, 12.05 m and 11.85 m'),('19.15 m; 19.15 - 18.40 = 0.75 m.','12.05 m; 12.05 - 11.30 = 0.75 m.')]},
 care='Read this first: Use rings, tyres or lids; a real discus is only shown, because it can kill. All others stand 10 m behind the thrower, nobody turns round with the disc, and all fetch together on your call only.')
Y.keep(A+'2-05',3,4,[SO]);Y.keep(A+'2-06',3,5,[SO]);Y.keep(A+'2-07',3,6,[SO])
Y.adapt(A+'1-07',3,10,[RE],{'previous_knowledge':'Students know many games and sports, and they can add and subtract hours.'})
Y.keep(A+'1-09',3,11,[RE])
# ----- old figures at new places
f=lib25.fig
f(Y,1,5,1,'s1-health-education-2-09',1);f(Y,1,9,1,B+'1-03',1);f(Y,1,9,2,B+'1-03',2);f(Y,1,9,3,B+'1-04',1)
f(Y,2,6,1,A+'3-08',1);f(Y,2,8,1,A+'3-02',1);f(Y,2,8,2,C+'2-08',1);f(Y,2,8,3,C+'2-08',2)
f(Y,2,9,1,A+'3-03',1);f(Y,2,9,2,A+'3-03',2);f(Y,2,10,1,C+'3-02',1)
Y.official(['Health Promotion',PH,SC,PA,PO,FI,BC,FN,'Food Preservation',CS,NC,LJ,HJ,FE,SO,'First Aid','Disaster and Risk Management',RE])
# ----- corrections of the subject editor (each old text must stand there exactly once)
def fix(ident,ch,care=None):
    i=f'{Y.key}-{ident}';n=Y.n[i]
    for k,v in ch.items():
        for a,b in (v if isinstance(v,list) else [(n[k],v)]):
            assert n[k].count(a)==1,(ident,k,n[k].count(a),a[:60]);n[k]=n[k].replace(a,b)
    if care:
        assert Y.care[i].count(care[0])==1,(ident,Y.care[i]);Y.care[i]=Y.care[i].replace(*care)
fix('1-08',{'introduction':'Draw two stick figures on the board without a word: one with a hanging head and a round back, one upright. "One of them has just lost a match, the other is about to receive a prize. Which is which, and how do you know?" The figures have no faces, and still everybody knows. The way we hold the body speaks, and it also decides how well the body works.',
 'conclusion':'In pairs one student looks at the other from the side and names the five points of the plumb line. Then they change. The class agrees on a short call with which every lesson of this week begins, for example "Feet flat, back to the rest!"',
 'assignment':[('4. Explain why poor sitting makes deep breathing harder.','4. A student always carries the heavy school bag on the same shoulder. Explain what happens to the body and what is better.'),('4. The round back and the pressed belly leave less room for the lungs to open.','4. The body leans to one side, and some muscles pull all the time and hurt. Both straps on both shoulders share the load.')]})
fix('3-01',{'introduction':'"In the long jump you wanted to go far. How would you run and push off if you had to go high and land on your feet?" Two students show a jump upwards after three steps. The others watch the legs: a short, quick run, one foot pushes, the other leg swings up first. "Today the second leg learns to follow the first, like the other blade of a pair of scissors."',
 'evaluation':[('2. From how many feet does the athlete take off?','2. From which side of the bar does a jumper run in who takes off from the left foot?'),('2. One foot.','2. From the right side.')],
 'conclusion':'Four students each show one phase in slow motion, and the class names it. Then each row says one difference from the long jump: approach, take-off, landing or the way the result is found.',
 'assignment':[('1. Draw the scissors style in three stick figures.','1. Draw the area from above: bar, uprights, landing area and the run-up of a jumper who takes off from the right foot.'),('Answers:\n3.','Answers:\n1. The run-up comes from the left side of the bar.\n3.')]})
fix('3-02',{'introduction':'All students press both palms against the wall, first with the elbows far behind the body, then with bent elbows in front of the shoulders and one leg behind. "In which position are you stronger?" In the second one, because the legs help. Show a small heavy bag of sand. "This bag is not thrown like a mango. It is pushed away as you pushed the wall." So we say: the shot is put.',
 'presentation':[('Younger athletes use lighter ones. ',''),('Rule to remember: ',''),('A shot is never put towards people, and never used indoors.','Never put a shot towards people or indoors.'),('Cool down with arm and back stretches. Count the bags and wash hands.','Cool down, count the bags and wash hands.')]})
Y.save()
ID='j1-physical-and-health-education-2025';S=Set(ID)
def add(i,n,F,t,a):S.add(f'{ID}-{i}',n,F,t,a)
# four determinants
F=Figure()
F.rect(140,92,120,46,r=8,fill='lred');F.text(200,115,'our health',bold=True,halo=False)
for x,y,c,t,s,a in((8,8,'lgreen','Heredity','from our parents:\nbody build',(100,72,150,92)),(212,8,'lblue','Environment','air, water, house,\nfamily, friends',(300,72,250,92)),(8,158,'lblue','Behaviour','food, sleep, washing,\nexercise',(100,158,150,138)),(212,158,'lgreen','Health services','clinic, vaccines,\nstaff',(300,158,250,138))):
    F.rect(x,y,180,64,r=8,fill=c);F.text(x+90,y+14,t,bold=True,halo=False);F.text(x+90,y+41,s,halo=False);F.arrow(*a)
add('1-01',1,F,'Four groups of things that decide our health','Four boxes with arrows to a box in the middle, our health: heredity, environment, behaviour and health services, each with examples.')
# cycle of 28 days
F=Figure();n=28;x0,y0,w,h=25,34,50,38
from datetime import date,timedelta
assert date(2026,3,3)+timedelta(28)==date(2026,3,31) and date(2026,6,2)+timedelta(26)==date(2026,6,28) and date(2026,5,5)+timedelta(30)==date(2026,6,4)
F.text(200,14,'Example: a cycle of 28 days',bold=True)
for i in range(n):
    r,c=divmod(i,7);X,Yy=x0+c*w,y0+r*h
    F.rect(X,Yy,w,h,fill='mred' if i<5 else 'white',sw=1.4)
    F.text(X+w/2,Yy+h/2,str(i+1),halo=False,bold=i<5)
F.rect(40,198,18,14,fill='mred',sw=1.2);F.text(66,205,'days 1 to 5: bleeding',anchor='start')
F.text(200,228,'The day after day 28 is day 1 of the next cycle.')
add('1-03',1,F,'Counting the days of a cycle','A table of 28 days in four rows of seven. Days 1 to 5 are coloured: bleeding. The day after day 28 is day 1 of the next cycle.')
# headstand and handstand
F=Figure();y=214;k=.95
F.rect(10,y,380,9,fill='mgreen',sw=1.4)
# headstand: front of the head and both hands
kw=dict(torso=-90,head=-90,leg=(90,90),leg2=(90,90),foot=92,foot2=92,at='hip')
a1=dict(arm=('to',88,y-4,-1),arm2=('to',92,y-4,-1));a2=dict(arm=(-92,-90),arm2=(-86,-89))
h=man(Figure(),112,100,k,**kw,**a2)['head'];man(F,112,100+y-13-h[1],k,**kw,**a1)
h=man(Figure(),292,100,k,**kw,**a2)['hand'];man(F,292,100+y-5-h[1],k,**kw,**a2)
F.text(112,y+26,'headstand',bold=True);F.text(292,y+26,'handstand',bold=True)
F.text(200,y+50,'only on thick mats with a trained teacher\nwho holds the legs')
F.label('hands and head:\na triangle',86,y-8,44,y-62) if 0 else F.text(40,y-58,'hands and\nhead: a\ntriangle');F.text(352,y-58,'arms\nstraight')
add('2-09',3,F,'Headstand and handstand','Left: headstand, the front of the head and the two hands carry the body, which is straight above them. Right: handstand, the body stands on the two straight arms. Both are done only on thick mats with a trained teacher who holds the legs.')
# breaststroke arms from above
F=Figure()
def sw(cx,arms,t):
    F.ellipse(cx,118,17,40,fill='mblue')
    for s in(-1,1):
        P=[(cx+s*14,92)]+[(cx+s*a,b) for a,b in arms]
        F.polyline(P,w=12);F.polyline(P,w=9,stroke=SKIN)
    F.circle(cx,70,13,fill=SKIN)
    for s in(-1,1):
        L=[(cx+s*8,155),(cx+s*8,206)];F.polyline(L,w=13);F.polyline(L,w=10,stroke=SKIN)
    F.text(cx,228,t,bold=True)
F.rect(4,4,392,212,fill='lblue',stroke='none',sw=0)
sw(68,[(12,52),(5,14)],'1. glide');sw(200,[(38,72),(56,44)],'2. pull');sw(332,[(30,108),(7,96)],'3. together')
F.arrow(236,38,262,66,stroke='red');F.arrow(164,38,138,66,stroke='red')
F.arrow(332,48,332,16,stroke='red')
F.text(200,250,'seen from above')
add('2-10',2,F,'The arms in the breaststroke, seen from above','Three pictures of a swimmer from above. 1. Glide: the arms are straight ahead, hands together. 2. Pull: the hands turn out and pull sideways. 3. Together: the hands meet under the chest and go forward again.')
# shock
F=Figure();y=168;ground(F,14,386,y)
F.rect(240,y-34,76,34,r=6,fill='#d8b48c');F.text(278,y-15,'bag',halo=False)
man(F,190,y-13,1.35,torso=180,head=180,arm=(6,0),arm2=(4,0),leg=(24,4),leg2=(20,4),foot=88,foot2=88,at='hip')
F.path(f'M126 {y-26} Q160 {y-34} 200 {y-27} L236 {y-46} L238 {y-26} L200 {y-2} L122 {y-2} Z',fill='lred');F.text(168,y-15,'wrapper',halo=False)
F.label('raise the legs a little,\nif nothing is broken',282,y-48,300,y-104,anchor='middle')
F.label('keep warm',150,y-31,170,y-72);F.label('speak calmly,\nstay',94,y-28,62,y-86,anchor='middle')
F.text(200,y+20,'stop the bleeding, no food or drink, call 112')
add('3-07',1,F,'Help for a person in shock','A person lies on the back with the legs raised a little on a bag and is covered with a wrapper. Words: stop the bleeding, no food or drink, call 112, stay and speak calmly.')
# snake bite: limb tied loosely to a stick
F=Figure();y=100
F.path(f'M10 {y-28} C80 {y-34} 120 {y-26} 170 {y-24} C220 {y-28} 262 {y-20} 292 {y-16} L304 {y-52} C308 {y-62} 324 {y-58} 324 {y-46} L320 {y+10} C318 {y+18} 306 {y+18} 296 {y+17} C240 {y+20} 200 {y+24} 160 {y+20} C110 {y+24} 60 {y+28} 10 {y+28} Z',fill=SKIN)
F.rect(60,y+24,290,13,r=5,fill='#d8b48c')
for x in(90,150,212,268):F.rect(x,y-33,18,74,r=5,fill='white')
F.dot(286,y-4,2.6,color='red') if 0 else None
for d in(-4,4):F.circle(300,y-2+d,2.2,fill='red',stroke='red')
F.label('bite',301,y-2,352,y-22,anchor='start')
F.label('soft cloths, loose:\ntwo fingers fit under',158,y-33,120,y-68,anchor='middle');F.label('stick or rolled newspaper',180,y+37,180,y+60,anchor='middle')
F.label('no shoe, no ring',314,y-56,318,y-82,anchor='middle')
F.text(200,y+84,'keep still, note the time, carry to hospital',bold=True)
add('3-08',1,F,'A bitten leg is kept still','A leg from the side with a bite at the ankle. Four soft cloths tie it loosely to a stick. The shoe is off. Words: keep still, note the time, carry to hospital.')
# risk management
F=Figure();F.cycle(['1 Look:\nfind hazards','2 Weigh:\nchance × harm','3 Act: remove\nor make smaller','4 Check:\nlook again'],title='risk\nmanagement')
add('3-09',1,F,'Four steps of risk management','Four boxes in a ring joined by arrows: 1 look, find the hazards; 2 weigh, chance times harm; 3 act, remove the hazard or make it smaller; 4 check, look again.')
S.save()
