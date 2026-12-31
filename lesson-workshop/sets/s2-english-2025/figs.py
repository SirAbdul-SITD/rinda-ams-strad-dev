import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/fig-common']
from fig import *
S=Set('s2-english-2025');I='s2-english-2025-'
def fig(i,n,F,t,a):S.add(I+i,n,F,t,a)
def T(rows,**k):
    F=Figure();k.setdefault('align','start');F.table(rows,x=6,w=388,**k);return F
fig('1-01',1,T([['word','in one box','in another box'],['menu','restaurant: list of dishes','ICT: list of choices on a screen'],['server','restaurant: person who brings the food','ICT: computer that serves other computers'],['virus','health: tiny germ','ICT: program that does harm'],['field','farm: piece of land for crops','ICT: place for one entry in a form'],['feed','farm: food for animals','ICT: list of new posts on a page']],widths=[1,2.3,2.4],firstcol=True),
 'One word, two registers','Table. Menu: list of dishes, or list of choices on a screen. Server: person who brings food, or computer that serves others. Virus: germ, or harmful program. Field: land, or place for an entry. Feed: food for animals, or list of new posts.')
F=Figure();F.table([['predeterminer','determiner','modifier','HEAD'],['all','my','old','books'],['both','the','tall','girls'],['half','their','stolen','money'],['','this','stone','wall'],['','three','crying','babies']],x=6,w=388,widths=[1.25,1.1,1,.8],fills={(r,3):'lblue' for r in range(1,6)})
fig('1-02',1,F,'Places before the head of a noun phrase','Table with four columns: predeterminer, determiner, modifier, head. All my old books; both the tall girls; half their stolen money; this stone wall; three crying babies.')
F=Figure()
for x,y,w,h,c in((6,20,388,150,'lblue'),(96,52,288,106,'white'),(196,84,178,62,'lblue')):F.rect(x,y,w,h,r=5,fill=c)
F.text(50,95,'the key',bold=True,halo=False);F.text(146,105,'to the door',halo=False);F.text(285,115,'of the store',halo=False)
F.text(66,190,'head of the whole');F.line(50,180,50,108,w=1.4)
F.text(200,222,'The key to the door of the store IS lost.',bold=True)
F.text(200,8,'one long noun phrase')
fig('1-02',2,F,'Boxes in boxes','Three boxes, one inside the other: the key; to the door; of the store. Key, the head of the whole phrase, stands in the outer box. Below: The key to the door of the store is lost.')
F=Figure()
from english import stick
stick(F,200,190,1.15,mouth='smile',shirt='mblue')
for x,y,h,t in((6,14,'1 Looks','two or three\ndetails only'),(264,14,'2 Movement','walks, sits,\neats, waits'),(6,130,'3 Speech','voice, a favourite\nsentence'),(264,130,'4 Effect on others','what they do when\nhe or she comes in')):
    F.rect(x,y,130,76,r=5,fill='lblue');F.text(x+65,y+16,h,bold=True,halo=False,size=13);F.text(x+65,y+46,t,halo=False,size=13)
for a,b in(((138,52),(176,84)),((262,52),(224,84)),((138,168),(174,146)),((262,168),(226,146))):F.line(*a,*b,w=1.6)
fig('1-04',1,F,'Four windows on a person','A person stands in the middle of four boxes: 1 looks, two or three details only; 2 movement, walks, sits, eats, waits; 3 speech, voice and a favourite sentence; 4 effect on others, what they do when he or she comes in.')
def dots(F,x,y,p,g=20):
    for i,c in enumerate(p):F.circle(x+(i-(len(p)-1)/2)*g,y,9 if c=='O' else 4.5,fill='mblue' if c=='O' else 'white')
F=Figure();y=8
for h,R in(('nothing moves',(('CAREful','Oo','CAREfully','Ooo'),('aGREE','oO','aGREEment','oOo'))),('to the syllable before the ending',(('ACtive','Oo','acTIVity','oOoo'),('ATom','Oo','aTOMic','oOo'),('MAgic','Oo','maGIcian','oOo'))),('to the ending itself',(('TRAIN','O','traiNEE','oO'),))):
    F.text(8,y,h,anchor='start',bold=True);y+=30
    for a,p,b,q in R:
        dots(F,80,y,p);F.text(80,y+22,a);F.arrow(150,y+10,214,y+10);dots(F,300,y,q);F.text(300,y+22,b);y+=52
    y-=2
fig('1-05',1,F,'Endings and the place of the stress','Large dot for the strong syllable. Nothing moves: CAREful, CAREfully; aGREE, aGREEment. To the syllable before the ending: ACtive, acTIVity; ATom, aTOMic; MAgic, maGIcian. To the ending itself: TRAIN, traiNEE.')
F=Figure();F.table([['pointing words','near','far'],['one','this','that'],['more than one','these','those']],x=6,w=388,y=8,firstcol=True)
F.table([['joining words','person','thing'],['subject','who, that','which, that'],['object','whom, that','which, that'],['after a preposition','to whom','in which'],['possession','whose','whose']],x=6,w=388,y=118,firstcol=True)
fig('1-08',1,F,'Demonstrative and relative pronouns','Two tables. Near: this, these; far: that, those. Person: who or that as subject, whom or that as object, to whom after a preposition, whose for possession. Thing: which or that, in which, whose.')
F=Figure();F.tree(('instrument',[('string\ninstrument',['goje','guitar']),('wind\ninstrument',['flute','trumpet']),('drum',['talking\ndrum','bongo'])]))
F.text(200,212,'top: hypernym (general word)');F.text(200,232,'below it: hyponyms (kinds)')
fig('1-09',1,F,'A word tree','Tree. Instrument at the top; below it string instrument with goje and guitar, wind instrument with flute and trumpet, drum with talking drum and bongo. The top is the hypernym; the words below it are hyponyms.')
fig('1-09',2,T([['','same sound?','same spelling?','example'],['homophones','yes','no','flour, flower'],['homonyms','yes','yes','bat (animal), bat (stick)'],['neither','no','yes','a tear in the eye, to tear a cloth']],widths=[1.25,.9,1,1.7],firstcol=True),'Two questions for two words','Table. Homophones: same sound, not the same spelling: flour, flower. Homonyms: same sound and same spelling: bat, bat. Neither: not the same sound, but the same spelling: a tear in the eye, to tear a cloth.')
fig('1-11',1,T([['text: "Nobody pays interest and nobody signs a paper."','verdict'],['Nobody pays interest and nobody signs a document.','copied: only one word is new'],['The women do not trust each other enough to sign.','twisted: this is not in the text'],['There are no papers.','a point is missing: the interest'],['There is neither interest nor a written agreement.','good: whole meaning, new words']],widths=[1.5,1]),'Copied, twisted or good?','Table. The sentence Nobody pays interest and nobody signs a paper in four versions: one is copied, one is twisted, one leaves out a point, and one, There is neither interest nor a written agreement, is good.')
fig('2-01',1,T([['family','verbs','example'],['mind','know, believe, understand, remember, mean','I know the way.'],['feeling','like, love, hate, want, need, prefer','She needs salt.'],['having','have, own, belong, contain','It belongs to Zara.'],['senses','see, hear, smell, taste','I hear a lorry.'],['being','be, seem, resemble, cost, weigh','It costs too much.']],widths=[.75,1.7,1.2],firstcol=True),'Five families of stative verbs','Table. Mind: know, believe, understand, remember, mean. Feeling: like, love, hate, want, need, prefer. Having: have, own, belong, contain. Senses: see, hear, smell, taste. Being: be, seem, resemble, cost, weigh. Each with an example.')
fig('2-02',1,T([['','past','present','future'],['simple','mended','mends','will mend'],['progressive','was mending','is mending','will be mending'],['perfect','had mended','has mended','will have mended'],['perfect progressive','had been mending','has been mending','will have been mending']],widths=[1.15,1,1,1.05],firstcol=True),'Twelve forms: three times, four views (she ...)','Table of the verb mend. Simple: mended, mends, will mend. Progressive: was, is, will be mending. Perfect: had, has, will have mended. Perfect progressive: had been, has been, will have been mending.')
F=Figure();F.arrow(10,90,392,90,w=2.4)
for x,t,b in((80,'The ferry\nhad left','earlier past'),(200,'when we\narrived.','past'),(335,'Now we\nare waiting.','now')):
    F.line(x,80,x,100,w=3);F.text(x,46,t);F.text(x,118,b,bold=True)
fig('2-02',2,F,'The earlier of two past actions','A line of time. First, in the earlier past: The ferry had left; then, in the past: when we arrived; at the end, now: we are waiting.')
fig('2-04',1,T([['unfriendly','neutral','friendly'],['skinny','thin','slender'],['stingy','sparing','thrifty'],['stench','smell','fragrance'],['gang','group','team'],['bossy','strict','firm'],['cheap','low in price','good value']],align='middle',fills={**{(r,0):'lred' for r in range(1,7)},**{(r,2):'lgreen' for r in range(1,7)}}),'Nearly the same thing, three faces','Table with unfriendly, neutral and friendly words: skinny, thin, slender; stingy, sparing, thrifty; stench, smell, fragrance; gang, group, team; bossy, strict, firm; cheap, low in price, good value.')
fig('2-09',1,T([['situation','idiom','meaning'],['money','live from hand to mouth','spend at once what one earns'],['','a white elephant','costly and useless thing'],['opinion','change one\'s tune','speak quite differently'],['','see eye to eye','agree'],['trouble','a storm in a teacup','much noise about nothing'],['','out of the frying pan into the fire','from one trouble into a greater one'],['work','cut corners','do it cheaply and badly'],['','a wild-goose chase','hopeless search'],['people',"eat one's words",'admit that one was wrong'],['','keep an eye on','watch']],widths=[.8,1.4,1.5],firstcol=True),'Ten idioms by situation','Table. Money: live from hand to mouth, a white elephant. Opinion: change one\'s tune, see eye to eye. Trouble: a storm in a teacup, out of the frying pan into the fire. Work: cut corners, a wild-goose chase. People: eat one\'s words, keep an eye on; each with its meaning.')
F=Figure();F.tree(('small pieces added\nto a base',[('inflection:\nsame word,\nnew form',['goat-s\nwalk-ed\ntall-er']),('derivation:\nnew word',['prefix:\nun-kind\nre-act','suffix:\nkind-ness\nact-or'])]))
fig('2-10',2,F,'Two kinds of work for a morpheme','Tree. Small pieces added to a base divide into inflection, the same word in a new form: goat-s, walk-ed, tall-er; and derivation, a new word: with a prefix un-kind, re-act, with a suffix kind-ness, act-or.')
fig('3-02',1,T([['subject','verb','example'],['each, every, either, neither, everybody','singular','Each of the buckets leaks.'],['both, many, few, several','plural','Several of the buckets leak.'],['some, all, most, half of + one mass','singular','Most of the oil is gone.'],['some, all, most, half of + plural noun','plural','Most of the tins are gone.'],['money, time, distance as one sum','singular','Two hours is a long time.']],widths=[1.5,.85,1.5]),'Small words and amounts','Table. Each, every, either, neither, everybody: singular verb. Both, many, few, several: plural verb. Some, all, most, half: singular with one mass, plural with a plural noun. Money, time and distance as one sum: singular.')
F=Figure()
def eng(x,y,t='M'):
    F.rect(x,y+14,50,26,fill='mblue');F.rect(x+4,y,20,15,fill='mblue');F.rect(x+36,y+2,8,12,fill='mblue')
    F.text(x+25,y+28,t,bold=True,halo=False)
    for d in(12,38):F.circle(x+d,y+43,6,fill='white')
def coach(x,y):
    F.rect(x,y+10,50,30,fill='lred',dash=True);F.text(x+25,y+26,'S',bold=True,halo=False)
    for d in(12,38):F.circle(x+d,y+43,6,fill='white')
y=10
for nm,parts,t in(('simple','M','The boat came.'),('compound','MM','The boat came, and we got in.'),('complex','MS','We got in because it was late.'),('compound-complex','MSM','The boat, which carries the post, came, and we got in.')):
    F.text(8,y+26,nm,anchor='start',bold=True);x=170
    for i,c in enumerate(parts):
        (eng if c=='M' else coach)(x,y)
        if i<len(parts)-1:F.line(x+50,y+32,x+62,y+32,w=3)
        x+=62
    F.text(8,y+66,t,anchor='start');y+=94
F.text(8,y,'M = main clause (engine), S = subordinate clause (coach)',anchor='start',size=13)
fig('3-03',1,F,'Four trains for four sentence types','Engines M are main clauses, coaches S are subordinate clauses. Simple: one engine. Compound: two engines. Complex: an engine and a coach. Compound-complex: engine, coach, engine. Each with its sentence.')
fig('3-04',1,T([['family','figure','example'],['comparison','simile','Her words fell like cool water.'],['','metaphor','Her words were cool water.'],['','personification','The road waited for us.'],['exchange','metonymy','The palace has spoken.'],['','synecdoche','We need ten more hands.'],['contrast','antithesis','slow to promise and quick to help'],['degree','climax','his cap, his purse and his good name'],['','hyperbole','a million times'],['','litotes','That was no small yam.']],widths=[1,1.25,1.8],firstcol=True),'Families of figures','Table. Comparison: simile, metaphor, personification. Exchange: metonymy, synecdoche. Contrast: antithesis. Degree: climax, hyperbole, litotes; each with an example.')
fig('3-05',1,T([['words of the poem','what they mean'],['The sky, a landlord, grey and proud','dark clouds that give nothing'],['promises he would not keep','clouds come, but no rain'],['a single coin upon the zinc','the first drop on the roofing sheet'],['spent its purse','the heavy rain'],['on every roof','rich and poor get the same']],widths=[1.2,1]),'One picture through the poem','Table. The sky as a landlord: dark clouds that give nothing; promises he would not keep: no rain; a single coin: the first drop; spent its purse: the heavy rain; on every roof: rich and poor get the same.')
F=Figure();P=[(20,206),(80,196),(150,150),(220,96),(262,50),(310,96),(376,150)]
F.arrow(12,226,394,226);F.arrow(12,226,12,16);F.text(18,8,'tension',anchor='start',bold=True);F.text(388,244,'time',anchor='end',bold=True)
F.curve(P,w=3,stroke='blue')
for x,yy,n in((40,204,1),(100,186,2),(185,123,3),(262,50,4),(360,140,5)):F.circle(x,yy,10,fill='blue',w=0,stroke='none');F.text(x,yy,str(n),bold=True,color='white',halo=False,size=13)
for i,t in enumerate(('1 exposition: a shop, a white dress, a brown mark','2 conflict: to hide it or to tell','3 rising tension: "Your boy is so careful."','4 climax: he pulls the cloth away','5 resolution: a flower on the brown mark')):F.text(12,270+i*21,t,anchor='start')
fig('3-06',1,F,'The shape of the scene "The Iron"','A curve of tension over time. 1 exposition: a shop, a dress, a mark; 2 conflict: to hide it or to tell; 3 rising tension; 4 climax at the highest point: he pulls the cloth away; 5 resolution: a flower on the mark.')
F=Figure()
def bx(x,y,w,h,t,c='lblue'):F.rect(x,y,w,h,r=5,fill=c);F.text(x+w/2,y+h/2,t,halo=False)
F.text(8,8,'Primary market (first sale)',anchor='start',bold=True)
bx(6,30,110,50,'company\nor government');bx(284,30,110,50,'investor A')
F.arrow(120,44,280,44);F.text(200,32,'shares, bonds');F.arrow(280,68,120,68);F.text(200,82,'money')
F.line(6,112,394,112,dash=True,w=1.4)
F.text(8,132,'Secondary market (stock exchange)',anchor='start',bold=True)
bx(6,154,110,50,'investor A');bx(284,154,110,50,'investor B')
F.arrow(120,168,280,168);F.text(200,156,'shares, bonds');F.arrow(280,192,120,192);F.text(200,206,'money')
F.text(200,230,'The company receives no money here.')
fig('3-08',1,F,'Two markets','Primary market: the company or government gives shares and bonds to investor A and receives the money. Secondary market: investor A sells them to investor B and receives the money; the company receives nothing.')
F=Figure()
R=[(1,'c',"MINUTES OF THE THIRD MEETING OF\nTHE YOUNG FARMERS' CLUB, HELD IN\nTHE BIOLOGY LABORATORY ON 14TH MAY"),
(2,'l','Attendance. Present: Halima Sule (President),\nTobi Ade (Secretary) and 16 members.\nAbsent with apology: Ngozi Eze.'),
(3,'l','Opening. The President opened the meeting\nat 2.15 p.m.'),
(4,'l','Last minutes. They were read, corrected and\nadopted.'),
(5,'l','Matters arising. The Secretary reported that\nthe hoes had been repaired.'),
(6,'l','New business. 6.1 New project ...'),
(7,'l','Closing. The meeting closed at 3.05 p.m.'),
(8,'l','_________________        _________________\nSecretary                          President')]
y=22;n0=len(F.items);F.items.append('')
for n,p,t in R:
    k=t.count('\n')+1
    if n==8:
        F.line(50,y+14,170,y+14,w=1.4);F.line(230,y+14,350,y+14,w=1.4);F.text(110,y+28,'Secretary',size=13);F.text(290,y+28,'President',size=13);F.circle(15,y+20,9.5,fill='blue',w=0,stroke='none');F.text(15,y+20,'8',bold=True,color='white',halo=False,size=13);y+=46;break
    F.text(214 if p=='c' else 40,y+(k-1)*8.4,t,anchor='middle' if p=='c' else 'start',bold=p=='c',size=13 if p=='c' else 14)
    F.circle(15,y,9.5,fill='blue',w=0,stroke='none');F.text(15,y,str(n),bold=True,color='white',halo=False,size=13)
    y+=k*17+12
F.rect(30,4,366,y-4,fill='white',sw=2);F.items[n0]=F.items.pop()
fig('3-09',1,F,'The page of minutes','A page with numbered parts: 1 heading in capitals; 2 attendance; 3 opening with time; 4 minutes of the last meeting; 5 matters arising; 6 new business; 7 closing with time; 8 signatures of secretary and president.')
F=Figure()
W=[(380,'HEADLINE: calls the reader'),(340,'LEAD: who, what, when, where'),(262,'DETAILS and\nwords of witnesses'),(150,'BACKGROUND')]
E=[(380,350),(350,286),(286,202),(202,110)]
y=10
for (a,b),(_,t),h,c in zip(E,W,(40,52,62,58),('mblue','lblue','white','white')):
    F.polygon([(200-a/2,y),(200+a/2,y),(200+b/2,y+h),(200-b/2,y+h)],fill=c);F.text(200,y+h/2-(3 if 'BACK' in t else 0),t,halo=False,bold='HEAD' in t,size=13 if 'BACK' in t else 14);y+=h
F.text(200,y+18,'the most important first, the least important last')
fig('3-10',1,F,'How a news article is built','A triangle that stands on its point. At the broad top the headline; then the lead with who, what, when and where; then details and words of witnesses; at the point the background. The most important comes first.')
F=Figure();y=8
for i,(q,bad) in enumerate((('1 Who says so?','no name,\n"a top official"'),('2 Where and when?','no place,\nno date'),('3 Who else reports it?','"The radio will\nnot tell you"'),('4 What does it want from me?','hurry, fear,\nforward it'))):
    F.rect(6,y,214,42,r=5,fill='lblue');F.text(113,y+21,q,halo=False,bold=True);F.arrow(224,y+21,262,y+21);F.rect(266,y,128,42,r=5,fill='lred',dash=True);F.text(330,y+21,bad,halo=False,size=13)
    F.arrow(113,y+44,113,y+60);y+=62
F.rect(6,y,214,42,r=5,fill='mgreen');F.text(113,y+21,'Not sure? Do not share.',halo=False,bold=True)
F.text(330,y+21,'signs of fake news',size=13)
fig('3-10',2,F,'Four questions for a message','Four boxes under each other: Who says so? Where and when? Who else reports it? What does it want from me? Beside each stands the bad sign in the message about the schools. At the end: Not sure? Do not share.')
S.save()
