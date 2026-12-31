from fig import Figure,Set,pol
S=Set('s2-commerce-2025');I='s2-commerce-2025-'
def t(F,x,y,s,a='start',b=False,z=14,**k):F.text(x,y,s,anchor=a,bold=b,halo=False,size=z,**k)
def box(F,x,y,w,h,s,c='lblue',b=False,z=14):
    F.rect(x,y,w,h,r=6,fill=c);n=s.split('\n')
    for j,q in enumerate(n):t(F,x+w/2,y+h/2+17*(j-(len(n)-1)/2),q,'middle',b and j==0,z)
F=Figure();F.table([['Principle','In plain words','Broken when'],['Accountability','explain and answer for decisions','nobody asks the managing director'],['Transparency','true reports, in time','accounts come “when they are ready”'],['Fairness','equal treatment for each share','small owners are not heard'],['Responsibility','obey the law, care for people and nature','waste goes into the river'],['Independence','some directors have no ties','the wife checks the husband']],w=388,widths=[1.35,1.6,1.7],align='start',firstcol=True)
S.add(I+'1-04',1,F,'Five principles of corporate governance','A table: accountability, transparency, fairness, responsibility and independence, each in plain words and with an example of how it is broken.')
F=Figure()
box(F,140,10,120,34,'Producer','lgreen',True)
box(F,20,86,110,34,'Distributor');box(F,20,160,110,34,'Retailer');box(F,150,160,100,34,'Retailer');box(F,140,250,120,34,'User','lgreen',True)
F.arrow(160,46,85,84);F.arrow(75,122,75,158);F.arrow(200,46,200,158);F.arrow(75,196,150,248);F.arrow(200,196,200,248)
F.polyline([(262,27),(300,27),(300,267),(268,267)]);F.arrow(290,267,262,267)
t(F,308,146,'direct','start',color='blue');t(F,200,304,'Delivery companies carry the goods on every arrow.','middle',color='grey',z=13.5)
t(F,14,66,'1',b=True,color='blue');t(F,212,100,'2',b=True,color='blue');t(F,308,128,'3',b=True,color='blue')
S.add(I+'1-10',1,F,'Three channels of distribution','Three ways from producer to user: 1 through distributor and retailer, 2 through a retailer only, 3 direct. Delivery companies carry the goods on every way.')
F=Figure();F.table([['Operator','Work'],['Issuing house','plans and leads the issue'],['Solicitor','checks law and contracts'],['Reporting accountant','checks the figures'],['Rating agency','marks the safety of bonds'],['Stockbroker','deals in shares for clients'],['Registrar','list of shareholders, pays dividends'],['Trustee','guards the rights of bondholders'],['Fund manager','invests the money of many savers'],['SEC','licenses and watches all of them']],w=386,widths=[1.2,1.9],align='start',firstcol=True,fills={(9,0):'lgreen',(9,1):'lgreen'})
S.add(I+'3-02',1,F,'Operators of the capital market','A table of eight operators and their work, from the issuing house to the fund manager; the last line shows the SEC, which licenses and watches all of them.')
F=Figure();V=[30,45,20];W=['Ada pays Bayo 30','Bayo pays Chidi 45','Chidi pays Ada 20']
def chain(y,V,c,bad=False):
    k=0
    for i,v in enumerate(V):
        k+=v;x=6+132*i;F.rect(x,y,120,70,r=6,fill=c if not(bad) else 'lred');t(F,x+60,y+14,f'Block {i+1}','middle',True);t(F,x+60,y+34,f'amount {v}','middle');t(F,x+60,y+54,f'check {k}','middle',color='red' if bad else 'blue')
        if i<2:F.arrow(x+121,y+35,x+131,y+35)
    return k
t(F,8,12,'The list as three groups keep it',b=True);assert chain(26,V,'lblue')==95
t(F,8,124,'Somebody changes the first amount to 10',b=True);assert chain(138,[10,45,20],'',True)==75
t(F,200,228,'10, 55, 75 do not agree with 30, 75, 95 in the other copies.','middle')
S.add(I+'3-03',1,F,'A paper blockchain','Above three blocks with the amounts 30, 45, 20 and the checks 30, 75, 95. Below the first amount is changed to 10; the checks become 10, 55, 75 and no longer agree with the other copies.')
F=Figure();N=[('ideas collected',40),('pass the screening',12),('pass the concept test',4),('prototypes',2),('launched',1)]
for i,(n,v) in enumerate(N):
    w=[300,230,170,120,80][i];w2=[230,170,120,80,56][i];y=10+52*i
    F.polygon([(130-w*.4,y),(130+w*.4,y),(130+w2*.4,y+46),(130-w2*.4,y+46)],fill='lblue' if i<4 else 'mgreen');t(F,130,y+24,str(v),'middle',True,16);t(F,262,y+24,n)
S.add(I+'3-04',1,F,'From 40 ideas to one product','A funnel in five steps: 40 ideas collected, 12 pass the screening, 4 pass the concept test, 2 become prototypes, 1 is launched.')
F=Figure();F.table([['Part','Question'],['1 Summary','What is it all about?'],['2 Business','Who are we, where, which legal form?'],['3 Product','What do we offer that is better?'],['4 Market','Who buys, how many, which rivals?'],['5 Marketing','Which price, place, promotion?'],['6 Work','How is it made or done, step by step?'],['7 People','Who does what?'],['8 Money','What do we need and what comes in?'],['9 Risks','What may go wrong, and then?'],['10 Papers','How can we prove it?']],w=386,widths=[1,2.2],align='start',firstcol=True)
S.add(I+'3-05',1,F,'Ten parts of a business plan','A table of the ten parts of a business plan, from the summary to the papers, each with the question that it answers.')
R=[(d,d*25*500//1000-450) for d in(30,36,40)];assert [r for _,r in R]==[-75,0,50]
F=Figure();z=110;t(F,200,14,'Result of a month, thousand naira','middle',True);F.line(30,z,380,z)
for j,(d,r) in enumerate(R):
    x=70+105*j;h=abs(r)*1.1
    if r:F.rect(x,z-h if r>0 else z,60,h,fill='lgreen' if r>0 else 'mred')
    t(F,x+30,z-h-12 if r>=0 else z+h+12,str(r).replace('-','−'),'middle',True)
    t(F,x+30,z+16 if r>=0 else z-14,f'{d} a day','middle')
S.add(I+'3-06',1,F,'Three cases of Pedal Post','Bars in thousand naira: 30 deliveries a day give minus 75, 36 give 0, 40 give plus 50.')
F=Figure();F.table([['Model','Who pays?','For what?'],['Online shop','buyer','goods'],['Market place','seller','commission on each sale'],['Subscription','user, every month','use or content'],['Digital product','buyer, once','file, course, design'],['Freelance service','client','work done'],['Advertising','firms that advertise','attention of users']],w=386,widths=[1.3,1.3,1.6],align='start',firstcol=True)
S.add(I+'3-07',1,F,'Online business models: who pays for what?','A table: online shop, buyer pays for goods; market place, seller pays commission; subscription, user pays monthly; digital product, buyer pays once; freelance service, client pays for work; advertising, firms pay for attention.')
F=Figure();F.table([['Day','Piece','Aim','Person'],['Mon 1','how to wash adire','help','Bose'],['Wed 1','a weaver at work','show people','Audu'],['Fri 1','new cloths and prices','sell','Bose'],['Mon 2','size table','help','Ikenna'],['Wed 2','closed on the holiday','inform','Audu'],['Fri 2','gifts under ₦5,000','sell','Ikenna']],w=386,widths=[.8,2,1.2,.9])
S.add(I+'3-08',1,F,'Content plan for two weeks','A table of six pieces on Monday, Wednesday and Friday of two weeks with the aim (help, show people, sell, inform) and the person who makes it.')
P=[('collectors',400,'mgreen'),('village buyer',350,'lgrey'),('transport',250,'lblue'),('factory',1500,'lgreen'),('advertising, brand',1300,'lred'),('shop',1200,'lblue')];assert sum(p[1] for p in P)==5000
F=Figure();y=30;t(F,120,14,'₦5,000','middle',True,16)
for n,v,c in P[::-1]:
    h=v*.066;F.rect(70,y,100,h,fill=c);t(F,120,y+h/2,f'{v:,}','middle',v==400,13.5);t(F,182,y+h/2,n+(f'  ({v//50}%)'),b=v==400);y+=h
S.add(I+'3-09',1,F,'Who gets what from one jar?','A column of 5,000 naira: shop 1,200 (24%), advertising and brand 1,300 (26%), factory 1,500 (30%), transport 250 (5%), village buyer 350 (7%), collectors 400 (8%).')
F=Figure();F.cycle(['Design','Make','Use','Repair','Collect','Recycle'],title='Materials\ncome back')
S.add(I+'3-10',1,F,'Production in a circle','Six steps in a ring: design, make, use, repair, collect, recycle, and back to design.')
# editor: new numbers and names, not those of SS 3
F=Figure();F.table([['','Who owns?','What changes?','Example'],['Commercial-\nization','the state, as before','way of working: profit, no subsidy','printing press lives from its income'],['Privatization','private persons','owner','state sells 70% of the cement works'],['Deregulation','no matter who','rules on entry or price','all licensed firms may carry parcels']],w=390,widths=[1.15,.9,1.1,1.2],align='start',firstcol=True,size=13)
S.add(I+'1-07',1,F,'Three reforms, three changes','A table. Commercialization: the state stays owner, the way of working changes. Privatization: private persons become owners. Deregulation: the rules on entry or price change. Each with an example from the headlines.')
S.save()
