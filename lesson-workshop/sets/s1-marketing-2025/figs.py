import sys;sys.path.insert(0,'/work/ln/tmp/s1-marketing-2025')
from mk import *
S=Set('s1-marketing-2025');I='s1-marketing-2025-'
F=Figure();E=[('long ago','Barter: goods for goods'),('later','Periodic markets, caravans,\ncowries and manillas'),('coast','Trade with ships;\n19th century: palm oil'),('colonial time','Foreign trading firms,\nrailways, coins'),('from 1947','Marketing boards for\nexport crops'),('after 1960','Nigerian factories,\nwholesalers, agencies'),('1986','Boards closed;\nprivate traders export'),('since 2001','Mobile phone,\nthen the internet')]
F.line(130,20,130,20+46*7+10,w=3)
for i,(a,b) in enumerate(E):
    y=20+46*i;F.circle(130,y,9,fill='lgreen' if i in(0,1) else 'lblue');t(F,114,y,a,'end',True);n=b.split('\n')
    for j,q in enumerate(n):t(F,150,y+16*(j-(len(n)-1)/2),q)
F.arrow(130,350,130,372,w=3);S.add(I+'1-03',1,F,'Eight stages of marketing in Nigeria','A line of time from top to bottom: barter; periodic markets, caravans, cowries and manillas; coastal trade and palm oil; foreign trading firms; marketing boards from 1947; Nigerian factories after 1960; boards closed in 1986; mobile phone since 2001.')
F=Figure()
for x,y,h,L in[(8,8,'Product',['lasts long','refill or repair','fewer harmful','substances']),(206,8,'Price',['refill costs less','money back for','empty bottles']),(8,170,'Place',['short ways','full lorries','refill points']),(206,170,'Promotion',['one true message','can be checked','few leaflets'])]:
    F.rect(x,y,186,104,r=8,fill='lgreen');t(F,x+93,y+15,'Green '+h.lower(),'middle',True,15)
    for j,q in enumerate(L):t(F,x+93,y+35+18*j,q,'middle')
F.rect(90,122,220,38,r=19,fill='white');t(F,200,141,'Less harm to nature','middle',True)
S.add(I+'2-03',1,F,'The green marketing mix','Four boxes, green product, green price, green place and green promotion, with examples for a washing powder. In the middle stands the common aim: less harm to nature.')
F=tab([['Line','Drama club'],['1 Aim','200 tickets at ₦300 sold by the evening before'],['2 Audience','students, parents, neighbours'],['3 Message','“Laugh with us on Friday.”'],['4 Tools and days','1 captains, 5 posters, 10 scene, 15 letters, 18 and 19 gate'],['5 Budget','at most ₦12,000'],['6 Count','tickets sold each day']],[1,2.1])
S.add(I+'2-07',1,F,'A campaign plan in six lines','A table with the six lines aim, audience, message, tools and days, budget and count, filled in for the play of a drama club.')
F=tab([['Kind','Best for'],['1 Social network','news, events, local customers'],['2 Picture platform','photographs of finished work'],['3 Short video','“how it is made” in seconds'],['4 Long video','lessons and repairs, found for years'],['5 Messaging app','orders and talk with regular customers'],['6 Work network','firms look for firms and staff']],[1,1.7])
S.add(I+'2-08',1,F,'Six kinds of platforms','A table of six kinds of social media platforms, from the social network to the work network, and what each is best for.')
F=Figure();F.rect(70,8,260,372,r=18,fill='none',sw=3);F.circle(120,56,28,fill='lgrey');t(F,120,56,'logo','middle')
t(F,160,44,'Name of the firm',b=True,z=15);t(F,160,64,'kind of trade')
for i,(a,b) in enumerate([('Profile text','what, for whom, where, how to order'),('Hours and place','no private address'),('Phone, e-mail','of the firm only')]):
    F.rect(84,98+46*i,232,40,r=4,fill='lblue');t(F,92,109+46*i,a,b=True,z=13.5);t(F,92,127+46*i,b,z=13)
t(F,84,250,'First six posts',b=True)
for i in range(6):
    x=84+79*(i%3);y=262+52*(i//3);F.rect(x,y,74,46,r=3,fill='white');t(F,x+37,y+23,str(i+1),'middle')
S.add(I+'2-09',1,F,'The business page on paper','A form shaped like a telephone screen: logo, name and kind of trade, profile text, hours and place, phone and e-mail of the firm, and six empty boxes for the first posts.')
F=Figure();box(F,140,150,120,46,'CONTENT','lgreen',True,15)
for x,y,s in[(10,20,'Text\npost, article,\nrecipe'),(145,8,'Picture\nphoto, drawing,\nchart'),(280,20,'Sound\nradio talk,\nsong'),(40,250,'Film\nlesson, look into\nthe workshop'),(240,250,'Live\ntalk, show in\nthe market')]:
    box(F,x,y,(110 if y<200 else 124),66,s,'lblue',True,13.5)
for a,b,c,d in[(150,150,75,88),(200,150,200,76),(250,150,325,88),(160,196,110,248),(240,196,295,248)]:F.arrow(a,b,c,d)
S.add(I+'3-01',1,F,'Five forms of content','Content stands in the middle. Arrows lead to five boxes: text, picture, sound, film and live, each with examples.')
F=tab([['Day','Theme','Title','Form','Place','Who'],['Mon','A care','How much air does a tyre need?','chart','shop, post','Doyin'],['Wed','C story','The bicycle that came back','text, photo','post','Kemi'],['Sat','B safety','Seen at night: 3 cheap ways','film 30 s','post','Doyin'],['Sun','free','','','','']],[.8,1.05,1.7,1.05,1,1.05])
S.add(I+'3-02',1,F,'One week of a content calendar','A table with the columns day, theme, title, form, place and who. Monday care, Wednesday story, Saturday safety; Sunday is left empty for something new.')
F=Figure();F.rect(20,8,190,330,r=12,fill='none',sw=3);F.rect(30,20,170,130,fill='lgrey')
F.rect(92,58,46,76,r=6,fill='white');F.rect(97,34,36,24,r=4,fill='lblue');F.line(92,76,138,76);F.path('M138 74 C162 76 162 116 138 118',fill='none')
for y,h,c in[(162,28,'lblue'),(200,78,'white'),(288,34,'lgreen')]:F.rect(30,y,170,h,r=4,fill=c)
for y in(216,232,248,264):F.line(40,y,190 if y<260 else 130,y,stroke='grey')
t(F,115,176,'Soup cold again?','middle',True);t(F,115,305,'See it at Shop 14','middle',True)
for y,a,b in[(85,'1 Picture','stops the eye'),(176,'2 First line','makes curious'),(239,'3 Body','help or proof, price'),(305,'4 Next step','what to do now')]:
    F.line(202,y,232,y);t(F,238,y-9,a,b=True);t(F,238,y+9,b)
S.add(I+'3-03',1,F,'Four parts of a post','A post in a frame: 1 picture of a flask, 2 first line “Soup cold again?”, 3 body with help, proof and price, 4 next step “See it at Shop 14”.')
F=Figure()
def col(x,h,L):
    F.rect(x,8,186,318,r=8,fill='none');t(F,x+93,24,h,'middle',True,15);y=40
    for s,hh,c in L:box(F,x+10,y,166,hh,s,c,True,13.5);y+=hh+6
col(6,'Blog article',[('Title: the question',28,'lgreen'),('Opening: the trouble',28,'lblue'),('Heading 1 + text',32,'white'),('Heading 2 + picture',42,'white'),('Heading 3 + table',42,'white'),('Proof: a test, a number',28,'lblue'),('Answer and next step',28,'lgreen')])
col(208,'E-mail',[('Subject: 8 words',28,'lgreen'),('Greeting with name',28,'lblue'),('One thing only',74,'white'),('Next step: day, place',28,'lblue'),('Name of the firm',28,'lblue'),('How to stop\nthese e-mails',42,'lgreen')])
S.add(I+'3-04',1,F,'Parts of a blog article and of an e-mail','Two columns of boxes. Article: title, opening, three headings with text, picture and table, proof, answer and next step. E-mail: subject, greeting, one thing, next step, name of the firm, how to stop.')
F=Figure();k=12;P=[(0,3,'lred','Hook'),(3,20,'lblue','Help: three steps'),(20,26,'lgreen','Result'),(26,30,'lgrey','')]
for a,b,c,s in P:
    F.rect(20+k*a,40,k*(b-a),46,fill=c)
    if s and b-a>5:t(F,20+k*(a+b)/2,63,s,'middle',True)
for s in(0,3,20,26,30):F.line(20+k*s,86,20+k*s,94);t(F,20+k*s,105,str(s),'middle')
t(F,38,26,'Hook','middle',True);t(F,356,26,'Next step','middle',True);t(F,200,126,'seconds','middle')
W=[('wide','the whole shop'),('middle','the person at work'),('close','the hands')]
for i,(a,b) in enumerate(W):
    x=8+132*i;F.rect(x,150,120,84,fill='white');t(F,x+60,250,a,'middle',True);t(F,x+60,268,b,'middle',z=13.5)
def man(x,y,k):
    F.circle(x,y,7*k,fill='lblue');F.line(x,y+7*k,x,y+26*k);F.line(x-9*k,y+16*k,x+9*k,y+16*k);F.line(x,y+26*k,x-7*k,y+38*k);F.line(x,y+26*k,x+7*k,y+38*k)
F.line(8,222,128,222);F.rect(22,176,50,46,fill='lgrey');F.polygon([(18,176),(76,176),(47,160)],fill='lgrey');man(100,192,.78)
x=200;F.circle(x,172,13,fill='lblue');F.line(x,185,x,222);F.line(x,196,x-24,212);F.line(x,196,x+24,212);F.rect(150,212,100,8,fill='lgrey')
F.ellipse(332,192,38,14,fill='lgrey');F.path('M272 182 C288 180 296 184 308 190 L306 200 C294 196 286 196 272 198 Z',fill='lblue');F.path('M392 182 C376 180 368 184 356 190 L358 200 C370 196 378 196 392 198 Z',fill='lblue')
S.add(I+'3-05',1,F,'Thirty seconds and three distances','Above a bar of 30 seconds: hook 0 to 3, help 3 to 20, result 20 to 26, next step 26 to 30. Below three frames: wide with the whole shop, middle with the person at work, close with two hands.')
F=tab([['Kind','What is new?','Example'],['Product','the good or service','school bag with rain cover'],['Process','the way of making or serving','mould for four blocks at once'],['Marketing','pack, price, place, message','oil in small sachets'],['Organisation','the way of working together','six tailors buy cloth as one']],[1.15,1.4,1.5])
S.add(I+'3-07',1,F,'Four kinds of innovation','A table of product, process, marketing and organisation innovation: what is new in each and one example.')
F=Figure();L=['Retail outlet','Agent','Gatherer and\ngrader','Delivery','Packing and\nlabels','Signs and\ncontent','Market\ninformation','Events and\ndisplays']
box(F,130,140,140,44,'Marketing\nas a business','lgreen',True)
Q=[(8,8),(137,8),(266,8),(280,96),(280,188),(266,276),(137,276),(8,276)]
Q=[(8,14),(137,14),(266,14),(8,139),(284,139),(8,264),(137,264),(266,264)]
for i,((x,y),s) in enumerate(zip(Q,L)):
    w=108 if y==139 else 126;box(F,x,y,w,46,s,'lblue',False)
    cx=x+w/2
    if y==14:F.line(200+(cx-200)*.3,140,cx,60)
    elif y==264:F.line(200+(cx-200)*.3,184,cx,264)
    else:F.line(130 if x<100 else 270,162,x+w if x<100 else x,162)
S.add(I+'3-09',1,F,'Eight small businesses in marketing','In the middle: marketing as a business. Lines lead to eight boxes: retail outlet, agent, gatherer and grader, delivery, packing and labels, signs and content, market information, events and displays.')
WT=[3,2,2,2,1];X={'A':[4,3,2,4,2],'B':[4,4,4,3,3],'C':[5,3,1,1,3]};R={k:sum(a*b for a,b in zip(v,WT)) for k,v in X.items()};assert R=={'A':32,'B':37,'C':28}
q=['Need','Gain','Start','Skill','Rivals'];F=tab([['Question','Weight','A kiosk','B packs','C delivery']]+[[q[i],str(WT[i])]+[f'{X[k][i]} × {WT[i]} = {X[k][i]*WT[i]}' for k in 'ABC'] for i in range(5)]+[['Result','10','32','37','28']],[1.1,.95,1.2,1.2,1.25],{(6,3):'lgreen',(3,4):'lred',(4,4):'lred'})
S.add(I+'3-10',1,F,'Three ideas ranked with weights','A table of points times weight for need, gain, start, skill and rivals. Kiosk 32, groundnut packs 37, delivery 28 points. The two lowest marks of delivery are coloured as warnings.')
S.save()
