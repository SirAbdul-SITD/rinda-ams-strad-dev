import fig;from fig import Figure,Set,pol
S=Set('s1-commerce-2025');I='s1-commerce-2025-'
def t(F,x,y,s,a='start',b=False,z=14,**k):F.text(x,y,s,anchor=a,bold=b,halo=False,size=z,**k)
# resume
F=Figure();F.rect(30,8,340,392,fill='white')
y=30;t(F,200,y,'HAUWA DANJUMA','middle',True,16)
t(F,200,y+20,'telephone, e-mail, town','middle',color='grey')
rows=[('Aim','a holiday job in a bookshop'),('Education','SS 1, Commerce class, since September'),('Skills','clear writing, sums, typing, Hausa, English'),('Experience','kept the class library list for two terms;\nhelped in my aunt’s shop on Saturdays'),('Interests','chess, reading'),('Referees','class teacher; shop owner (both have agreed)')]
y=76
for h,w in rows:
    F.line(44,y-6,356,y-6,stroke='mblue',w=1)
    t(F,44,y+12,h,b=True,color='blue')
    for j,l in enumerate(w.split('\n')):t(F,44,y+32+18*j,l)
    y+=50+18*(w.count('\n'))
S.add(I+'1-03',2,F,'A first résumé on one page','A page of the invented Hauwa Danjuma with name and contact at the top and then six parts: aim, education, skills, experience, interests and referees.')
# supply chain
F=Figure();L=['Forest','Paper mill','Notebook\nfactory','Wholesaler','School\nshop','Student'];yy=20
for i,n in enumerate(L):
    F.rect(130,yy,140,40,r=6,fill='lblue' if i!=2 else 'lgreen')
    a=n.split('\n');[t(F,200,yy+(20 if len(a)==1 else 12+17*j),q,'middle') for j,q in enumerate(a)]
    if i<5:
        F.arrow(178,yy+42,178,yy+64,stroke='blue');F.arrow(222,yy+64,222,yy+42,stroke='red',dash=True)
    yy+=66
t(F,60,150,'goods go\nforward','middle',color='blue');t(F,340,150,'money and\ninformation\ngo back','middle',color='red')
S.add(I+'1-05',1,F,'Supply chain of an exercise book','Six links from top to bottom: forest, paper mill, notebook factory, wholesaler, school shop, student. Blue arrows downwards are goods; broken red arrows upwards are money and information.')
# ecommerce forms
F=Figure();F.table([['Form','Who sells to whom?','Example'],['B2C','business to consumer','a shop sells shoes to a student'],['B2B','business to business','a mill sells flour to bakeries'],['C2C','consumer to consumer','a used phone on a market page'],['C2B','consumer to business','photographs for a firm'],['B2G','business to government','desks for a ministry']],w=386,widths=[1,2.2,2.8],align='start',firstcol=True)
S.add(I+'2-04',1,F,'Five forms of e-commerce','A table: B2C, business to consumer; B2B, business to business; C2C, consumer to consumer; C2B, consumer to business; B2G, business to government, each with an example.')
# pages
F=Figure()
for x,h in((6,'1  Product page'),(206,'2  Payment page')):
    F.rect(x,30,188,330,r=10,fill='white');t(F,x+94,16,h,'middle',True)
t(F,16,50,'Nnewi Bags (invented)',b=True);F.rect(20,64,72,72,fill='lgrey');F.rect(104,64,72,72,fill='lgrey')
for X in(56,140):
    F.rect(X-20,88,40,36,r=5,fill='mblue');F.arc(X,88,10,0,180)
for j,l in enumerate(['School bag, rain cover','₦7,500','Colours: blue, red','In stock: 14','Delivery 2 days, ₦2,000','Exchange within 7 days','Seller: 5 Market Road','(name, telephone)']):t(F,16,156+19*j,l,b=(j==1))
F.rect(40,316,120,30,r=6,fill='lgreen');t(F,100,331,'ORDER','middle',True)
for j,(l,v) in enumerate([('2 bags × 7,500','15,000'),('Delivery','2,000'),('TOTAL','₦17,000')]):t(F,216,62+24*j,l,b=j==2);t(F,386,62+24*j,v,'end',b=j==2)
F.line(216,98,386,98)
t(F,216,140,'Pay by:',b=True)
for j,l in enumerate(['transfer','card','at the door']):F.circle(224,164+24*j,6,fill='white');t(F,238,164+24*j,l)
t(F,216,244,'Deliver to:',b=True);F.rect(216,256,170,28,fill='white');t(F,222,270,'name, address',color='grey')
F.rect(240,316,120,30,r=6,fill='lgreen');t(F,300,331,'PAY','middle',True)
t(F,300,300,'No PIN by message!','middle',color='red')
S.add(I+'2-05',1,F,'Product page and payment page','Two pages of an invented shop. Left: bag, two pictures, price 7,500 naira, colours, stock, delivery, exchange, seller, order button. Right: 2 bags 15,000, delivery 2,000, total 17,000 naira, ways to pay, address, pay button.')
# stock card
R=[('1 May','balance','','',185),('4 May','delivery note 41','',35,150),('9 May','delivery note 42','',40,110),('15 May','goods received 18',210,'',320),('23 May','delivery note 43','',60,260)]
b=185
for d,p,i,o,q in R:b+=(i or 0)-(o or 0);assert b==q
F=Figure();t(F,200,14,'STOCK CARD: white paint, 4-litre tins','middle',True);t(F,200,34,'Reorder level: 120 tins','middle')
F.table([['Date','Paper','In','Out','Balance']]+[[d,p,str(i),str(o),str(q)] for d,p,i,o,q in R],y=48,w=386,widths=[1.3,2.6,.9,.9,1.4],fills={(3,4):'lred'})
S.add(I+'2-08',2,F,'A stock card','Stock card for white paint with a reorder level of 120 tins. Balances: 185, 150, 110 (marked, below the reorder level), 320 after 210 tins are received, and 260.')
# budget pie
B={'Food':36000,'Rent':15000,'Transport':13500,'Help at home':9000,'Savings':7000,'Clothes, outings':5000,'Phone, data':4500};assert sum(B.values())==90000
F=Figure();F.table([['Line','₦','Share']]+[[k,f'{v:,}',f'{v/900:.1f}%'] for k,v in B.items()]+[['Together','90,000','100%']],w=340,widths=[2,1.2,1.1],fills={(5,0):'lgreen',(5,1):'lgreen',(5,2):'lgreen'});t(F,200,300,'Shares are rounded.','middle',color='grey')
S.add(I+'3-02',1,F,'Blessing’s budget for a month','A table with amounts and shares: food 36,000 naira, 40%; rent 15,000, 16.7%; transport 13,500, 15%; help at home 9,000, 10%; savings 7,000, 7.8%; clothes and outings 5,000, 5.6%; phone and data 4,500, 5%; together 90,000.')
F=Figure();F.table([['Problem','Possible answer'],['Little capital','start small, savings group, cooperative, microfinance'],['Weak power','solar, sharing a generator'],['Bad roads, insecurity','near markets first, shared transport, insurance'],['Many papers and levies','register early, keep receipts, business association'],['Little know-how','training, a mentor, trade fairs'],['Imported or copied goods','quality, service, a trusted name'],['Changing prices','short price lists, a reserve']],w=386,widths=[1.3,2],align='start',firstcol=True)
S.add(I+'3-03',1,F,'Problems of entrepreneurs and possible answers','A table of seven problems, from little capital to changing prices, with one or more answers to each.')
P={'Need':(4,3,5),'Customers pay':(4,4,4),'My skill':(5,2,3),'Little capital':(4,3,2),'Few rivals':(3,1,3)}
T=[sum(v[i] for v in P.values()) for i in range(3)];assert T==[20,13,17]
F=Figure();F.table([['Test (1 to 5 points)','Ironing','Phone covers','Lunch boxes']]+[[k]+[str(x) for x in v] for k,v in P.items()]+[['Total']+[str(x) for x in T]],w=386,widths=[1.7,1,1,1],firstcol=True,fills={(6,1):'lgreen'})
S.add(I+'3-04',1,F,'Three chances compared with points','A table of five tests. Ironing gets 4, 4, 5, 4, 3, total 20. Phone covers 3, 4, 2, 3, 1, total 13. Lunch boxes 5, 4, 3, 2, 3, total 17.')
# start-up plan columns
F=Figure();
def col(x,items,w=130,k=1.6):
    y=290
    for n,v,c in items:
        h=v*k;y-=h;F.rect(x,y,w,h,fill=c)
        if h>=36:t(F,x+w/2,y+h/2-8,n,'middle');t(F,x+w/2,y+h/2+10,f'{v},000','middle')
        else:t(F,x+w/2,y+h/2,f'{n} {v},000','middle',z=13)
t(F,105,18,'Money needed','middle',True);t(F,295,18,'Where it comes from','middle',True)
A=[('oven',65,'lblue'),('fish',40,'lgreen'),('table',15,'lgrey'),('permit',10,'white'),('reserve',20,'lred')];C=[('savings',90,'lgreen'),('cooperative',40,'lblue'),('gift',20,'lgrey')]
assert sum(a[1] for a in A)==sum(a[1] for a in C)==150
col(25,A,160);col(215,C,160)
F.line(10,290,390,290);t(F,105,308,'₦150,000','middle',True);t(F,295,308,'₦150,000','middle',True);t(F,200,308,'=','middle',True)
S.add(I+'3-05',1,F,'The two sides of Rekiya’s start-up plan','Two columns of the same height, 150,000 naira. Needed: oven 65,000, fish 40,000, table and baskets 15,000, permit and packing 10,000, reserve 20,000. Sources: savings 90,000, cooperative loan 40,000, gift 20,000.')
# break-even
F=Figure();A=F.axes((0,400),(0,240),50,40,xlabel='bottles a month',ylabel='thousand ₦',w=300,h=230) if 0 else None
F=Figure();x0,y0,kx,ky=52,250,.8,.9
X=lambda q:x0+q*kx
Yy=lambda v:y0-v*ky
F.arrow(x0,y0,392,y0);F.arrow(x0,y0,x0,14)
for q in(100,200,300,400):F.line(X(q),y0,X(q),y0+5);t(F,X(q),y0+16,str(q),'middle')
for v in(50,100,150,200):F.line(x0-5,Yy(v),x0,Yy(v));t(F,x0-8,Yy(v),str(v),'end')
t(F,60,8,'thousand ₦');t(F,300,y0+36,'bottles a month','middle')
F.line(X(0),Yy(0),X(400),Yy(240),stroke='blue',w=2.5);F.line(X(0),Yy(50),X(400),Yy(190),stroke='red',w=2.5,dash=True)
F.line(X(0),Yy(50),X(400),Yy(50),stroke='grey',dash=True)
F.dot(X(200),Yy(120));F.line(X(200),Yy(120),X(200),y0,stroke='grey',w=1,dash=True)
F.text(X(170),Yy(150),'break-even',bold=True);F.text(X(310),Yy(222),'sales',color='blue');F.text(X(350),Yy(150),'total cost',color='red');F.text(X(330),Yy(37),'fixed costs',color='grey')
S.add(I+'3-06',1,F,'Break-even point of Peace’s soap','Graph of bottles a month and thousand naira. The sales line starts at 0, the broken line of total cost at 50. They cross at 200 bottles and 120 thousand naira.')
c=40;V=[]
for i,o in((120,130),(90,110),(60,95),(200,120)):c+=i-o;V.append(c)
assert V==[30,10,-25,55]
F=Figure();z=150;t(F,200,14,'Closing cash, thousand naira','middle',True)
for j,(m,v) in enumerate(zip(['July','August','September','October'],V)):
    x=50+85*j;h=abs(v)*2;F.rect(x,z-h if v>0 else z,50,h,fill='lgreen' if v>0 else 'mred');t(F,x+25,z-h-12 if v>0 else z+h+12,str(v).replace('-','−'),'middle',True);t(F,x+25,z+16 if v>0 else z-14,m,'middle')
F.line(30,z,385,z)
S.add(I+'3-06',2,F,'Cash at the end of each month','Four bars in thousand naira: July 30, August 10, September minus 25, October 55.')
F=Figure();F.table([['','Share','Bond'],['The holder is','part owner','lender'],['Income','dividend, if declared','fixed interest'],['Vote','yes, with ordinary shares','no'],['Money back','only by selling','at a fixed date'],['If the firm fails','paid last','paid before owners'],['Best year','may gain much','the same interest']],w=386,widths=[1.1,1.5,1.4],firstcol=True)
S.add(I+'3-07',1,F,'Share and bond compared','A table: the shareholder is part owner, gets dividend if declared, may vote and is paid last; the bondholder is a lender, gets fixed interest and the money back at a fixed date and is paid before the owners.')
F=Figure();F.table([['Tool','What it needs','Good for'],['Bank app','smartphone, data','transfers, bills, statement'],['USSD code','any phone, no data','villages, small sums'],['Card and POS','card, terminal','shops; agents give cash'],['Mobile wallet','phone','small payments'],['QR code','smartphone','stalls, buses'],['Payment page','web shop','buyers far away']],w=386,widths=[1.2,1.5,1.8],align='start',firstcol=True)
S.add(I+'3-08',1,F,'Six digital money tools','A table of six tools, bank app, USSD code, card and POS terminal, mobile wallet, QR code and payment page, with what each needs and what it is good for.')
N=[10*2**i for i in range(6)];assert N[-1]==320 and 10*2**9==5120
F=Figure();t(F,200,14,'New members needed in each round','middle',True)
for j,n in enumerate(N):
    h=n*.62;F.rect(26+60*j,240-h,44,h,fill='lblue' if j<5 else 'mred');t(F,48+60*j,240-h-10,str(n),'middle',True);t(F,48+60*j,256,str(j+1),'middle')
F.line(16,240,388,240);t(F,200,276,'round','middle')
S.add(I+'3-09',1,F,'The pyramid that must fall','Bars of the new members needed in rounds 1 to 6: 10, 20, 40, 80, 160, 320. The number doubles each time.')
F=Figure();F.circle(200,150,58,fill='lred');t(F,200,142,'One','middle',True);t(F,200,160,'dishonest deal','middle',True,13)
for x,y,h,w in((70,40,'Buyer','weak wall, danger'),(330,40,'Mason','loses his name'),(70,255,'Honest rivals','lose sales'),(330,255,'Dealer','loses customers\nand licence'),(200,330,'Town','unsafe houses')):
    n=w.count('\n');F.rect(x-64,y-24,128,48+17*n,r=6,fill='lblue');t(F,x,y-9,h,'middle',True);[t(F,x,y+10+17*j,q,'middle') for j,q in enumerate(w.split('\n'))]
F.arrow(158,108,122,68);F.arrow(242,108,278,68);F.arrow(158,192,124,228);F.arrow(242,192,276,228);F.arrow(200,210,200,303)
S.add(I+'3-10',1,F,'Whom one dishonest deal harms','In the middle one dishonest deal; arrows go to the buyer with a weak wall, the mason who loses his name, honest rivals who lose sales, the town with unsafe houses, and the dealer who loses customers and licence.')
# editor: new numbers and names, not those of SS 3
F=Figure();k=250/3250000
for x,L in((20,(('van and equipment',2200000,'lblue'),('stock',760000,'lgreen'),('debtors, cash',290000,'lgreen'))),(210,(('capital owned',2300000,'lred'),('long loan',700000,'lgrey'),('suppliers',250000,'lgrey')))):
    y=290;assert sum(v for n,v,c in L)==3250000
    for n,v,c in L:
        h=v*k;y-=h;F.rect(x,y,170,h,fill=c,sw=1.6)
        if h>34:t(F,x+85,y+h/2-9,n,'middle');t(F,x+85,y+h/2+9,f'₦{v:,}','middle')
        else:t(F,x+85,y+h/2,f'{n} ₦{v:,}','middle',z=13)
t(F,105,20,'what she has','middle',True);t(F,295,20,'whose money it is','middle',True);F.line(10,290,390,290);t(F,200,308,'both columns: ₦3,250,000','middle')
S.add(I+'3-01',1,F,'Two sides of the same capital','Two columns of the same height, 3,250,000 naira. Left: van and equipment 2,200,000, stock 760,000, debtors and cash 290,000. Right: capital owned 2,300,000, long loan 700,000, suppliers 250,000.')
S.save()
