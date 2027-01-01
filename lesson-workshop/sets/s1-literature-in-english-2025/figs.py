from fig import *
S=Set('s1-literature-in-english-2025');P='s1-literature-in-english-2025-'
# 1-11 threads
F=Figure()
X=[150,205,260,315,370]
for x,a in zip(X,['quarrel','storm','ladder','at work','evening']):F.text(x,16,a,size=13);F.line(x,26,x,190,dash=True,stroke='grey',w=1)
for y,n,pts,c in((55,'Theme A (main)\npeace by one act',[0,1,2,3,4],'blue'),(110,'Theme B\nwatchers',[0,1],'red'),(165,'Theme C\nempty promise',[1,3],'green')):
    F.text(8,y,n,anchor='start',size=13,bold=n[6]=='A')
    F.line(X[pts[0]],y,X[pts[-1]],y,stroke=c,w=5 if pts[1:]==[1,2,3,4] else 2,dash=pts!=[0,1,2,3,4])
    for i in pts:F.circle(X[i],y,6,fill=c,stroke=c)
F.text(205,206,'All three threads meet in the storm.',size=14)
S.add(P+'1-11',1,F,'Three threads through "The Ladder"','Five moments stand along the top: quarrel, storm, ladder, at work, evening. The thread of theme A, peace by one act, is thick and has a dot at all five. Theme B, the watchers, has dots at quarrel (nobody asks why) and storm (all stand at their doors). Theme C, the empty promise, has dots at the storm and at work. All three meet in the storm.')
# 2-04 three tools
F=Figure()
F.table([['Tool','In "The White Shirt"','Question that proves it'],['Foreshadowing: looks forward','the umbrella; one drop; "full stop"','Does it fit what comes later?'],['Dramatic irony: a gap in knowledge','the letter under the rice bag','Who knows what?'],['Symbol: a thing carries an idea','the shirt = his hope; the spot = the end of it','Does it return, change and matter?']],w=390,x=5,widths=[1.1,1.2,1.1],firstcol=True,align='start',size=13)
S.add(P+'2-04',1,F,'Three quiet tools beside each other','Table. Foreshadowing looks forward: umbrella, one drop, full stop; does it fit what comes later? Dramatic irony is a gap in knowledge: the letter under the rice bag; who knows what? Symbol, a thing that carries an idea: the shirt is his hope, the spot the end of it; does it return, change and matter?')
# 2-06 stage plan
F=Figure()
F.rect(5,10,390,210,sw=2)
F.rect(40,70,100,45,fill='lgrey');F.text(90,92,'table, book',halo=False,size=13)
F.circle(90,45,12,fill='lblue');F.text(108,42,'CLERK: office, paper',anchor='start',size=13)
F.circle(165,92,12,fill='lgrey');F.text(183,86,'GUARD: force',anchor='start',size=13);F.text(183,103,'(looks at the ground)',anchor='start',size=13)
F.circle(110,150,12,fill='lred');F.text(128,140,'ADAMA: words',anchor='start',size=13)
for i in range(8):F.circle(60+i*40,195,9,fill='lgreen')
F.arrow(122,156,200,184,stroke='red',both=True);F.text(206,166,'"What is my name?" "Adama."',anchor='start',size=13)
F.text(200,236,'VILLAGERS: followers and witnesses',size=13)
S.add(P+'2-06',1,F,'Who holds power in "The New Name"','The stage from above. The clerk sits behind a table with a book: office and paper. The guard stands beside it: force, but he looks at the ground. Adama stands before the table: words. She has turned to the row of villagers; an arrow goes both ways between them: What is my name? Adama.')
# 2-07 tracker
F=Figure()
F.table([['Place','Who','Exact words (ten at most)','What is new here?'],['opening','Clerk','"Too long for the line."','a name is made small by the office'],['middle','Adama','"The table does not know me."','she refuses the small name'],['turning','Villagers','"Adama."','many voices protect the name'],['end','Adama','"where my name stands in it"','she asks the law itself']],w=390,x=5,widths=[.85,.9,1.35,1.4],align='start',size=13)
S.add(P+'2-07',1,F,'A theme tracker: "a name is a person"','Table with the theme followed through the practice scene The New Name. Opening: the clerk shortens the name. Middle: Adama refuses. Turning: the villagers say the name. End: she asks where her name stands in the law. In the set play the first column holds the page number.')
# 2-08 stages
F=Figure()
for i,(a,b,c,f) in enumerate((('Stage 1','chapters 1 to 19','marshes, forge,\nSatis House','lgreen'),('Stage 2','chapters 20 to 39','London:\na gentleman','lblue'),('Stage 3','chapters 40 to 59','London, the river,\nhome, abroad','lgrey'))):
    x=8+i*131;F.rect(x,10,122,112,r=6,fill=f)
    F.text(x+61,28,a,bold=True,halo=False);F.text(x+61,50,b,size=13,halo=False);F.text(x+61,90,c,size=13,halo=False)
F.line(20,160,380,160,w=3)
for n in (1,8,18,27,39,49,57,59):
    x=20+360*(n-1)/58;F.dot(x,160)
    if n!=59:F.text(x-(3 if n==57 else 0),180,str(n),size=13)
F.text(383,142,'59',size=13);F.text(200,204,'chapters that everybody reads',size=13)
S.add(P+'2-08',1,F,'The novel in three stages, with a reading plan','Three boxes. Stage 1, chapters 1 to 19: marshes, forge, Satis House. Stage 2, chapters 20 to 39: London, a gentleman. Stage 3, chapters 40 to 59: London, the river, home, abroad. Below, a line of 59 chapters with dots at the chapters that everybody reads: 1, 8, 18, 27, 39, 49, 57, 59.')
# 2-09
F=Figure()
F.table([['Question','Pip believes (18 to 38)','The truth (from 39)'],['Who pays?','Miss Havisham','Magwitch, the convict'],['Why?','to make him fit for Estella','thanks for food and a file'],['Who is Estella?','a born lady','the child of Magwitch (found out in 50)'],['What makes a gentleman?','money and clothes','faithfulness: Joe had it all along']],w=390,x=5,widths=[1,1.25,1.35],firstcol=True,align='start',size=13)
S.add(P+'2-09',1,F,'What Pip believes and what is true','Table. Who pays: Pip believes Miss Havisham; in truth Magwitch. Why: to make him fit for Estella; in truth thanks for food and a file. Who is Estella: a born lady; in truth the child of Magwitch. What makes a gentleman: money and clothes; in truth faithfulness, which Joe had all along.')
# 2-10 map
F=Figure()
c=(200,150)
N=[('Joe','love without a bill',70,40,'lgreen'),('Magwitch','a hungry love',330,40,'lblue'),('Miss Havisham','a false hope',66,150,'lgrey'),('Estella','longing and shame',334,150,'lred'),('Herbert','friendship',70,260,'lgreen'),('Biddy','honest words',330,260,'lgreen')]
for n,t,x,y,f in N:F.line(200,150,x,y,w=2,stroke='grey')
for n,t,x,y,f in N:
    F.rect(x-62,y-24,124,48,r=6,fill=f);F.text(x,y-9,n,bold=True,size=13,halo=False);F.text(x,y+10,t,size=13,halo=False)
F.circle(200,150,30,fill='white');F.text(200,150,'PIP',bold=True,halo=False)
S.add(P+'2-10',1,F,'What each person gives to Pip','Pip in the middle of a ring of six boxes. Joe: love without a bill. Magwitch: a hungry love. Miss Havisham: a false hope. Estella: longing and shame. Herbert: friendship. Biddy: honest words.')
# 2-11 symbols
F=Figure()
F.table([['Symbol','Beginning','Middle','End','Idea'],['Clocks','8: stopped at 20 to 9','11: another stopped clock','49: her dress burns: the dead hour ends','time refused'],['Iron','1: leg-iron; 2: the file','16: the leg-iron as weapon','57: Joe, the man of the forge, comes','what binds, what is forged'],['Mist','3: thick at dawn','19: mists have risen','59: evening mists rise','hiding and seeing']],w=394,x=3,widths=[.85,1.1,1.1,1.25,1],firstcol=True,align='start',size=13)
S.add(P+'2-11',1,F,'Three symbols followed through the chapters','Table with chapter numbers. Clocks: stopped at twenty to nine in 8, another in 11, in 49 her dress burns; idea: time refused. Iron: leg-iron in 1, file in 2, the leg-iron as weapon in 16, Joe of the forge in 57; idea: what binds and what is forged. Mist: 3, 19, 59; idea: hiding and seeing.')
# 3-08
F=Figure()
for i,(l,t) in enumerate((('1 to 4','You do not kill those you strike.'),('5 to 8','Sleep is your picture, and sleep is sweet.'),('9 to 10','You are a slave in bad company.'),('11 to 12','Drugs and charms do your work too.'),('13 to 14','We shall wake, and you will die.'))):
    y=10+i*46;w=300-i*36
    F.rect(90,y,w if i<4 else 300,34,r=5,fill='lgrey' if i<4 else 'lblue') if 0 else F.rect(90,y,300,34,r=5,fill='lgrey' if i<4 else 'lblue')
    F.text(8,y+17,l,anchor='start',bold=True,size=13);F.text(240,y+17,t,size=13,halo=False)
    if i<4:F.arrow(240,y+35,240,y+45)
F.text(8,246,'lines',anchor='start',size=13)
S.add(P+'3-08',1,F,'Five blows against the pride of death','Five boxes under each other with line numbers. 1 to 4: you do not kill those you strike. 5 to 8: sleep is your picture, and sleep is sweet. 9 to 10: you are a slave in bad company. 11 to 12: drugs and charms do your work too. 13 to 14: we shall wake, and you will die.')
# 3-09
F=Figure()
F.table([['What I look for','"Rules for the Well"','Set poem (line numbers)'],['commands','draw, bend, leave (1, 2, 3)',''],['word for use','draw (1)',''],['word for misuse','drain (1)',''],['pictures','the night has a share (3)',''],['sounds','d, d (1); refrain (1, 5)',''],['who is "we", "ours"?','all who draw','']],w=390,x=5,widths=[1,1.3,1.1],firstcol=True,align='start',size=13)
S.add(P+'3-09',1,F,'The pair sheet','Table with three columns: what I look for, the practice poem Rules for the Well, and an empty column for the set poem. Rows: commands, word for use, word for misuse, pictures, sounds, and who is meant by we or ours. The practice column is filled with line numbers.')
# 3-10
F=Figure()
F.table([['Form','What it is','Good for'],['e-book','a book as a file','search, large letters'],['audiobook','a book read aloud','blind readers, journeys'],['digital library','many works with a catalogue','rare and old texts'],['recorded performance','a play or a storyteller on film','voice and gesture'],['online magazine','new writing in parts','young writers'],['story with choices','the reader chooses the way','play and surprise']],w=390,x=5,widths=[1.1,1.4,1.2],firstcol=True,align='start',size=13)
S.add(P+'3-10',1,F,'Six digital forms of literature','Table. E-book: a book as a file. Audiobook: a book read aloud. Digital library: many works with a catalogue. Recorded performance: a play or storyteller on film. Online magazine: new writing in parts. Story with choices: the reader chooses the way. The third column says what each is good for.')
S.save()
