from fig import *
S=Set('s2-literature-in-english-2025');P='s2-literature-in-english-2025-'
def T(i,rows,title,alt,widths,**k):
    F=Figure();F.table(rows,w=390,x=5,widths=widths,align='start',size=13,**k);S.add(P+i,1,F,title,alt)
# 1-03 ladder
F=Figure()
for i,(a,b,c) in enumerate((('JUDGEMENT: readers may differ','Was it a brave act?','lgreen'),('INFERENCE: between the lines','Was there really not enough paint?','lblue'),('FACT: on the page','What did she paint?','lgrey'))):
    y=10+i*62;F.rect(95-i*35,y,290+i*5 if 0 else 295,50,r=5,fill=c);F.text(242-i*35,y+16,a,bold=True,size=13,halo=False);F.text(242-i*35,y+35,b,size=13,halo=False)
F.text(200,204,'Each step stands on the one below: page first.',size=13)
S.add(P+'1-03',1,F,'The ladder of questions','Three steps. Bottom: fact, on the page: what did she paint? Middle: inference, between the lines: was there really not enough paint? Top: judgement, readers may differ: was it a brave act? Each step stands on the one below.')
T('1-05',[['Who','Asked or expected','Said or done','Not said','Silence'],['Bolaji','Who touched the radio?','praises the soup','It was I.','fear'],['Mother','take a side','offers water','Leave him in peace.','care'],['Father','scold','laughs, gives meat','I was the same.','care']],'Speech and silence at the supper table','Table. Bolaji is asked who touched the radio, praises the soup, does not say it was I: fear. Mother is expected to take a side, offers water, does not say leave him in peace: care. Father is expected to scold, laughs and gives the meat, does not say I was the same: care.',[.85,1.05,1,1.05,.75],firstcol=True)
# 1-06 doors
F=Figure()
for i,(a,c) in enumerate((('waits\noutside','lgrey'),('knocks,\nruns','lgrey'),('knocks\nhard','lred'),('foot in\nthe door','lblue'),('opens for\na boy','lgreen'))):
    x=6+i*79;y=125-i*26
    F.rect(x,y,72,60,fill=c);F.text(x+36,y+30,a,size=13,halo=False);F.text(x+36,y-10,str(i+1),bold=True)
    F.line(x-2,y+61,x+77,y+61,w=3)
    if i<4:F.line(x+77,y+61,x+77,y+35,w=3)
F.label('turning point:\nher brother is ill',200,135,230,188)
S.add(P+'1-06',1,F,'Lami at five doors','Five doors on rising steps. 1: she waits outside. 2: she knocks and runs. 3: she knocks hard, the turning point, because her brother is ill. 4: she puts her foot in the door. 5: she opens the door for a boy.')
# 1-08
F=Figure()
for x,a,b,c in((70,'THE CHILD','saw: a blue\nriver','lblue'),(200,'THE ADULT','remembers: and\nknows it was brown','lgrey'),(330,'THE WRITER','shapes: keeps\nthe blue','lgreen')):
    F.rect(x-62,10,124,86,r=6,fill=c);F.text(x,28,a,bold=True,size=13,halo=False);F.text(x,64,b,size=13,halo=False);F.arrow(x,98,200+(x-200)*.35,138)
F.rect(90,140,220,40,r=6,fill='white');F.text(200,160,'"Counting Boats": one story',bold=True,size=14)
S.add(P+'1-08',1,F,'Three hands make a story of childhood','Three boxes with arrows to one story. The child saw a blue river. The adult remembers and knows that it was brown. The writer shapes and keeps the blue. Together they make the story Counting Boats.')
# 1-09
F=Figure()
F.rect(8,8,384,212,sw=3);F.text(200,24,'the compound from above',size=13)
F.circle(95,95,34,fill='lgreen');F.text(95,95,'mango\ntree',size=13,halo=False)
F.rect(45,142,110,20,fill='lgrey');F.text(100,152,"men's bench",size=13,halo=False)
for i in range(3):F.rect(290,80+i*24,70,24,fill='lblue')
F.text(325,68,'steps',size=13);F.text(325,166,'the women',size=13)
F.line(215,40,215,212,dash=True,stroke='red',w=3)
F.text(222,46,'the line nobody admits',size=13,anchor='start')
F.arrow(284,128,160,150,stroke='blue',w=3);F.text(252,118,'Ene',size=13,bold=True)
F.arrow(80,178,50,178);F.text(20,196,'Grandfather moves to the left',anchor='start',size=13)
S.add(P+'1-09',1,F,'The invisible border in "The Bench"','A compound from above. Left: a mango tree and the bench of the men. Right: the steps where the women sit. Between them a broken line, the line nobody admits. An arrow shows Ene crossing from the steps to the bench; a small arrow shows Grandfather moving to the left.')
T('1-10',[['Speaker','Position','Answer','What it hides'],['headmaster','has the key','clean books','nobody reads them'],['cleaner','sweeps the room','against rats','he has no say'],['grandmother','has seen much','to have some talk','the town is dull'],['mother','between both sides','so that you keep asking','perhaps a wish']],'One question, a chain of answers','Table for the question Why is the library locked? The headmaster, who has the key, says for clean books; he hides that nobody reads them. The cleaner: against rats; he has no say. Grandmother: to have some talk; the town is dull. Mother: so that you keep asking; perhaps a wish.',[.95,1,1.15,1.15],firstcol=True)
T('2-03',[['Question','"The New Head of the Dyers"','Set play'],['1. Before: what do others say?','a giant who throws merchants into the dye',''],['2. The moment: how does she come?','silent, plain wrapper, kneels, tastes the dye',''],['3. First words: what do they do?','"Too much ash.": she judges the work',''],['The gap','smaller than the rumour, stronger than the rumour','']],'The entrance sheet','Table with three columns: question, practice scene, set play (empty). Before: others tell of a giant who throws merchants into the dye. The moment: she comes silently in a plain wrapper, kneels and tastes the dye. First words: too much ash; she judges the work. The gap: smaller than the rumour and stronger.',[1.1,1.4,.8],firstcol=True)
# 2-05 decision
F=Figure()
F.rect(110,8,180,40,r=6,fill='lblue');F.text(200,28,'Build on through the night?',size=13,bold=True,halo=False)
for x,a,b in((100,'public reason','"saves those who\nsleep behind it"'),(300,'private reason','he wants to be\nremembered')):
    F.arrow(200+(x-200)*.4,50,x,74);F.rect(x-88,76,176,62,r=6,fill='lgrey' if x<200 else 'lred');F.text(x,90,a,bold=True,size=13,halo=False);F.text(x,116,b,size=13,halo=False)
for x,a,b in((100,'who may win','the town'),(300,'who pays','carriers, sister,\nperhaps Sule')):
    F.arrow(x,140,x,158);F.rect(x-88,160,176,58,r=6,fill='white');F.text(x,174,a,bold=True,size=13,halo=False);F.text(x,199,b,size=13,halo=False)
S.add(P+'2-05',1,F,'A decision under the lamp: "The Wall"','At the top the decision: build on through the night? Two arrows lead to the public reason, it saves those who sleep behind it, and the private reason, he wants to be remembered. Below: who may win, the town; who pays, the carriers, his sister, perhaps Sule himself.')
T('2-06',[['We see or hear','It tells','We feel'],['the greeting drum, no answer','something is wrong','we wait'],['red cap in both hands, bare head','the chief will not wear it again','shock, respect'],['flat hand on the drum','the old music is over','silence'],['"Play the other one."','the mourning begins','grief']],'Reading the signs of a scene with four words','Table. The greeting drum gets no answer: something is wrong; we wait. The red cap carried in both hands: the chief will not wear it again; shock. The flat hand on the drum: the old music is over; silence. Play the other one: the mourning begins; grief.',[1.2,1.15,.8])
# 2-08
F=Figure()
F.circle(200,120,46,fill='lblue');F.text(200,120,'EKONG\n"140"',bold=True,halo=False)
for x,y,a,b,s,e in((75,32,'threat','"forgotten"',(105,58),(160,94)),(325,32,'flattery','"a good man"',(295,58),(240,94)),(75,210,'need','"the landlord"',(105,184),(160,146)),(325,210,'example','"I signed"',(295,184),(240,146))):
    F.rect(x-62,y-24,124,48,r=6,fill='lgrey');F.text(x,y-9,a,bold=True,size=13,halo=False);F.text(x,y+10,b,size=13,halo=False);F.arrow(*s,*e,w=3)
S.add(P+'2-08',1,F,'A map of pressure: "The Signature"','Ekong stands in the middle with his number, 140. Four arrows press on him: threat (forgotten), flattery (a good man), need (the landlord) and example (I signed).')
# 2-09
F=Figure()
F.text(95,16,'PAM',bold=True);F.text(305,16,'GYANG',bold=True)
L=[(1,'claims: nobody against it'),(0,'asks: who sat there?'),(1,'makes a rule: absent = agrees'),(0,'the rule becomes absurd'),(1,'demands loyalty'),(0,'returns to the written rule')]
for i,(s,t) in enumerate(L):
    x=200 if s else 5;y=32+i*36;F.rect(x,y,190,28,r=5,fill='lgrey' if s else 'lblue');F.text(x+95,y+14,t,size=13,halo=False)
    if i<5:F.arrow(197 if not s else 203,y+29,203 if not s else 197,y+36) if 0 else None
F.arrow(12,252,388,252) if 0 else None
F.text(200,260,'Reason: Pam leads.   Power: Gyang keeps the table.',size=13)
S.add(P+'2-09',1,F,'The moves in "The Empty Chair"','Two columns, read from top to bottom. Gyang claims that nobody was against it. Pam asks who sat there. Gyang makes a rule: absent means agrees. Pam makes the rule absurd. Gyang demands loyalty. Pam returns to the written rule. By reason Pam leads; by power Gyang keeps the table.')
# 2-10
F=Figure()
F.ellipse(200,120,62,34,fill='white');F.text(200,120,'the decision',bold=True,halo=False)
for x,y,a,b,c in((90,34,'LAW','What is ordered?','lgrey'),(310,34,'LOYALTY','What do I owe others?','lgreen'),(90,206,'SAFETY','What will happen to us?','lred'),(310,206,'CONSCIENCE','Can I still be myself?','lblue')):
    F.rect(x-82,y-26,164,52,r=6,fill=c);F.text(x,y-10,a,bold=True,size=13,halo=False);F.text(x,y+10,b,size=13,halo=False)
    d=1 if y<100 else -1;F.arrow(x+(200-x)*.3,y+28*d,x+(200-x)*.62,120-28*d)
S.add(P+'2-10',1,F,'Four voices in a dilemma','The decision stands in the middle. Four boxes speak to it: law, what is ordered; loyalty, what do I owe others; safety, what will happen to us; conscience, can I still be myself.')
T('3-05',[['Part','"For the Market Tree"','Set poem (lines)'],['1. call','"Who will hold up the noon"(1)'.replace('"(1)','" (1)'),''],['2. praise','"We tied our goats to you" (3)',''],['3. blame','"we were counting money" (6)',''],['4. message to the dead','"Greet the old ones" (7)',''],['5. returning line','"The tree is down" (2, 4, 9)','']],'A listening sheet for a lament','Table with the five parts of a lament, lines of the practice poem For the Market Tree beside them, and an empty column for the set poem: call, praise, blame, message to the dead, returning line.',[1,1.5,.9],firstcol=True)
T('3-06',[['','"Visiting Hours"','Set poem: then','Set poem: now'],['time words','used to / now','',''],['what people do','ask for salt / send a message','',''],['body words','hands / none','',''],['comparison','none','',''],['spoken to','"you", a neighbour','',''],['asks for','the hole in the wall','','']],'A contrast sheet','Table. Rows: time words, what people do, body words, comparison, spoken to, asks for. The column for Visiting Hours is filled: used to and now; ask for salt and send a message; hands and none; none; you, a neighbour; the hole in the wall. Two empty columns, then and now, wait for the set poem.',[.9,1.3,.8,.8],firstcol=True)
# 3-07
F=Figure()
for i,(a,b,c) in enumerate((('PICTURE','silent visitors with keys','lgrey'),('FEELING','guilt more than fear: they nod','lblue'),('MEANING','perhaps: who keeps a gate also decides','lgreen'))):
    y=10+i*68;F.rect(30+i*12,y,340-i*24,46,r=6,fill=c);F.text(200,y+14,a,bold=True,size=13,halo=False);F.text(200,y+32,b,size=13,halo=False)
    if i<2:F.arrow(200,y+48,200,y+66)
S.add(P+'3-07',1,F,"Three layers of a dream poem","Three boxes with arrows from top to bottom. Picture: silent visitors with keys. Feeling: guilt more than fear, they nod. Meaning: perhaps, who keeps a gate also decides.")
# 3-08
F=Figure()
R='abbaabbacdcdcd'
for i,r in enumerate(R):
    y=14+i*16;F.line(40,y,150 if i!=8 else 88,y,w=3,stroke='grey' if i<8 else 'blue')
    if i==8:F.line(100,y,150,y,w=3,stroke='blue')
    F.text(22,y,str(i+1),size=13);F.text(166,y,r,size=13,bold=True)
F.polyline([(184,10),(192,10),(192,130),(184,130)]);F.text(202,62,'octave: the loss',anchor='start',bold=True,size=14);F.text(202,82,'getting and spending',anchor='start',size=13)
F.polyline([(184,138),(192,138),(192,226),(184,226)]);F.text(202,180,'sestet: the wish',anchor='start',bold=True,size=14);F.text(202,200,'to see the sea alive',anchor='start',size=13)
F.text(202,218,'the turn: inside line 9',anchor='start',size=13)
S.add(P+'3-08',1,F,'The plan of the sonnet','Fourteen numbered lines with the rhyme letters a b b a a b b a c d c d c d. Lines 1 to 8 are the octave: the loss, getting and spending. Lines 9 to 14 are the sestet: the wish to see the sea alive. Line 9 is broken: the turn comes inside it.')
# 3-09 balance
F=Figure()
F.line(200,40,200,190,w=4);F.polygon([(165,200),(235,200),(200,182)],fill='lgrey')
F.line(70,50,330,50,w=4);F.dot(200,50)
for x,t,c in((70,['dark','shade','the night','calm'],'lgrey'),(330,['bright','ray','the stars','eloquent'],'white')):
    F.line(x,50,x-50,88);F.line(x,50,x+50,88);F.rect(x-60,88,120,84,r=8,fill=c)
    for i,w in enumerate(t):F.text(x,101+i*19,w,size=13,halo=False)
F.text(200,20,'grace: opposites in balance',bold=True)
S.add(P+'3-09',1,F,'The balance of the poem','A pair of scales that hangs level. In the left pan: dark, shade, the night, calm. In the right pan: bright, ray, the stars, eloquent. Above: grace, opposites in balance.')
T('3-10',[['What people say','Lines for it','Lines against it','Result'],['"Two Buses": she knew at once','7: "I felt it in my bones"','2 and 3: window seat; both the same','she makes a fate of it later'],['Set poem, opinion 1','','',''],['Set poem, opinion 2','','','']],'A check sheet for famous opinions','Table. Opinion on Two Buses: she knew at once. For it: line 7, I felt it in my bones. Against it: lines 2 and 3, window seat, both the same. Result: she makes a fate of it later. Two empty rows for two opinions on the set poem.',[1,1,1,1],firstcol=True)
S.save()
