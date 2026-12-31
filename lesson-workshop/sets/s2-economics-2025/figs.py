import sys;sys.path.insert(0,'/work/ln')
from fig import *
S=Set('s2-economics-2025')
def add(i,n,F,t,a):S.add('s2-economics-2025-'+i,n,F,t,a)
def drop(i,*k):[S.remove('s2-economics-2025-'+i,n) for n in k]
def ax(xr,yr,xs,ys,xl,yl,h=230,**k):F=Figure();return F,F.axes(xr,yr,xs,ys,h=h,xlabel=xl,ylabel=yl,**k)
# 1-04 time line
F=Figure();X=lambda y:30+(y-1960)*340/35
F.arrow(20,130,394,130,w=3)
for y in range(1960,1996,10):F.line(X(y),124,X(y),136,w=2);(F.text(X(y),148,str(y),size=13) if y<1990 else None)
for y,t,ty,up in((1967,'1967 Tanzania:\nArusha Declaration',60,1),(1975,'1975 Ethiopia:\nland to the state',20,1),(1983,'1983 Ghana:\nreforms begin',200,0),(1986,'1986 Nigeria and\nTanzania: reforms',84,1),(1991,'after 1991\nEthiopia: reforms',242,0)):
    x=X(y);F.dot(x,130);F.line(x,126 if up else 134,x,ty+18 if up else ty-18,dash='4 4',w=1.4)
    F.text(min(max(x,70),332),ty,t)
add('1-04',1,F,'Turning points of four economies','A time line from 1960 to 1995. 1967 Tanzania: Arusha Declaration. 1975 Ethiopia: land to the state. 1983 Ghana: reforms begin. 1986 Nigeria and Tanzania: reforms. After 1991 Ethiopia: reforms.')
# 1-10
tp=[4,10,18,24,28,30,30,28];ap=[t/(i+1) for i,t in enumerate(tp)];mp=[b-a for a,b in zip([0]+tp,tp)];assert mp==[4,6,8,6,4,2,0,-2]
drop('1-10',1,2)
F,A=ax((0,8),(-4,32),1,4,'Workers','Trays of bread a day',280,edge='x')
A.join([(0,0)]+list(enumerate(tp,1)));A.join(list(enumerate(ap,1)),stroke='green',dash=True);A.join(list(enumerate(mp,1)),stroke='red')
A.text(5.2,30.6,'TP',bold=True,color='blue');A.text(7.4,5.4,'AP',bold=True,color='green');A.text(6.3,-1.8,'MP',bold=True,color='red')
A.point(4,6,'MP = AP','ne');A.point(7,30);A.point(7,0,'MP = 0','ne');A.join([(7,0),(7,30)],dash=True,stroke='grey')
add('1-10',1,F,'Total, average and marginal product of the bakery','TP rises to 30 trays at the sixth and seventh worker and then falls to 28. MP rises to 8 at the third worker, cuts AP at the fourth at 6 trays, is zero at the seventh and negative at the eighth.')
yam=[0,9,16,21,24,25];cl=[0,10,18,24,28,30];P=[(cl[i],yam[5-i]) for i in range(6)];assert P==[(0,25),(10,24),(18,21),(24,16),(28,9),(30,0)]
assert [P[i][1]-P[i+1][1] for i in range(5)]==[1,3,5,7,9]
F,A=ax((0,40),(0,35),10,5,'Cloth (bales)','Yam (tonnes)',250)
A.join(P,curve=True);A.join([(x*1.25,y*1.25) for x,y in P],curve=True,stroke='red',dash=True)
[A.point(x,y) for x,y in P];A.point(12,10,'idle\nresources','e',fill='ink');A.text(12,33.3,'after growth',color='red');A.text(6,21,'today',color='blue')
add('1-10',2,F,'Production possibility curve of the island','A curve through the points (0, 25), (10, 24), (18, 21), (24, 16), (28, 9) and (30, 0) for cloth and yam. It bends outwards. A broken curve further out shows growth. A point inside shows idle resources.')
# 2-10
F=Figure();F.table([['Way of saving','Safe?','Grows?','Quick to use?','Can be lent?'],['Box at home','no','no','yes','no'],['Animals','may die','young ones','must be sold','no'],['Rotating group','trust only','no','by turn','to members'],['Savings account','insured to a limit','a little','yes','yes'],['Fixed deposit','insured to a limit','more','at the date','yes'],['Government bond','quite safe','interest','can be sold','to government']],widths=[1.3,1.2,1,1.1,1.15],firstcol=True,size=13)
assert round(100000*1.12**3,2)==140492.8
add('2-10',1,F,'Old and modern ways of saving compared','A table of six ways of saving: box at home, animals, rotating group, savings account, fixed deposit and government bond. For each it answers: safe, grows, quick to use, can be lent.')
# 3-04
F=Figure();F.tree(('Working age: 100,000',[('Labour force: 62,500',['Working:\n55,000','Looking for\nwork: 7,500']),('Outside: 37,500',['students, retired,\nnot seeking'])]))
add('3-04',1,F,'How people of working age are counted','A tree. Working age 100,000 is divided into labour force 62,500 and outside 37,500. The labour force consists of 55,000 working and 7,500 looking for work.')
# 3-05
F=Figure();B=lambda x,y,t,w=118,f='lblue':(F.rect(x-w/2,y-22,w,44,r=6,fill=f),F.text(x,y,t,halo=False))
B(66,60,'2,000 owners\npay premiums');B(66,190,'about 30 with\na loss',f='lred');B(212,125,'Insurance\nfund',w=96,f='lgreen');B(340,60,'long loans to\nfirms and state',w=112);B(340,190,'banks lend on\ninsured goods',w=112)
F.arrow(108,83,162,118,w=3);F.arrow(163,146,127,172,w=3);F.text(166,176,'claims',size=14);F.text(172,72,'premiums',size=14);F.arrow(261,108,290,82,w=3);F.arrow(261,144,290,168,w=3);F.text(212,20,'2,000 × ₦18,000 = ₦36 million a year')
add('3-05',1,F,'One fund, many uses','2,000 owners pay premiums into the insurance fund, together 36 million naira a year. Claims go to about 30 owners with a loss. The fund also gives long loans to firms and the state, and banks lend on insured goods.')
# 3-06
drop('3-06',1)
F=Figure();F.rect(14,90,100,60,r=6,fill='lblue');F.text(64,120,'Savers:\npersons,\nfunds',halo=False)
F.rect(150,14,100,70,r=6,fill='lgreen');F.text(200,49,'Primary\nmarket:\nnew shares',halo=False)
F.rect(150,156,100,70,r=6,fill='lgreen');F.text(200,191,'Secondary\nmarket:\nold shares',halo=False);B(338,49,'Company or\ngovernment',w=106);B(338,191,'Other savers',w=106)
F.arrow(102,89,148,60,w=3);F.arrow(251,49,284,49,w=3);F.arrow(102,151,148,180,w=3);F.arrow(251,191,284,191,w=3)
F.text(222,104,'money goes to the company');F.text(222,136,'money goes to the seller')
add('3-06',1,F,'Primary and secondary market','Arrows show the money. From savers through the primary market, with new shares, to a company or government. From savers through the secondary market, with old shares, to other savers.')
# 3-07
F=Figure();F.table([['Agency','Watches','Protects'],['CBN','banks and other lenders','money and credit'],['NDIC','banks that may fail','depositors, up to a limit'],['SEC','exchanges, brokers, new shares','buyers of securities'],['NAICOM','insurers and brokers','insured persons'],['PenCom','pension managers','workers and pensioners']],widths=[.8,1.6,1.5],firstcol=True)
add('3-07',1,F,'Five watchmen of the financial system','A table. CBN: banks and other lenders. NDIC: failing banks, protects depositors up to a limit. SEC: exchanges, brokers and new shares. NAICOM: insurers and brokers. PenCom: pension managers.')
# 3-08
drop('3-08',1,2)
assert 60+30==90 and 20+15==35 and 96-35==61 and 8+14==22 and 30-14==16
F=Figure();F.table([['','Without trade','Special-\nised','After trade','Gain'],['Dumara: baskets','60','96','61','+1'],['Dumara: pots','20','8','22','+2'],['Keleni: baskets','30','0','35','+5'],['Keleni: pots','15','30','16','+1'],['Together: baskets','90','96','96','+6'],['Together: pots','35','38','38','+3']],widths=[1.7,1,1,1,.7],firstcol=True)
add('3-08',1,F,'The gain from trade','A table of baskets and pots. Without trade together 90 baskets and 35 pots, specialised 96 and 38. After trade Dumara has 61 and 22, Keleni 35 and 16: both gain.')
D=lambda p:300-2*p;Q=lambda p:p/2;assert D(80)-Q(80)==100 and D(100)-Q(100)==50
F,A=ax((0,200),(0,160),20,20,'Bicycles (thousands)','Price (₦ thousand)',280)
A.poly([(50,80),(50,100),(100,100),(100,80)],fill='lgreen')
A.line((0,150),(200,50),stroke='blue',w=3);A.line((0,0),(75,150),stroke='red',w=3)
A.line((0,80),(195,80),w=2.4);A.line((0,100),(195,100),w=2.4,dash='8 4')
for q,p in((40,80),(140,80),(50,100),(100,100)):A.point(q,p)
A.text(75,90,'revenue\n1,000');A.text(165,107,'with tariff');A.text(17.5,87,'world price')
A.text(188,64,'D',bold=True,color='blue');A.text(67,148,'S',bold=True,color='red')
F.arrow(*A.p(42,62),*A.p(138,62),both=True,w=1.8);A.text(90,55,'imports 100 without tariff')
add('3-08',2,F,'A tariff on imported bicycles','Home demand falls, home supply rises. At the world price of 80 supply is 40 and demand 140, imports 100. With the tariff the price is 100, supply 50, demand 100, imports 50. The coloured rectangle between the two prices is the revenue.')
# 3-09
drop('3-09',1)
assert -150-140-90+260==-120 and 70+30==100
F=Figure();G='lgrey';F.table([['Zamu ($ million)','In','Out','Balance'],['Goods','1,250','1,400','−150'],['Services','180','320','−140'],['Income (net)','','90','−90'],['Transfers (net)','260','','+260'],['Current account','1,690','1,810','−120'],['Investment (net)','70','','+70'],['Loans','110','80','+30'],['Capital account','180','80','+100'],['Overall','1,870','1,890','−20']],widths=[1.8,1,1,1],firstcol=True,fills={(r,c):G for r in(5,8,9) for c in(1,2,3)})
assert 1250+180+260==1690 and 1400+320+90==1810 and 1690+180==1870 and 1810+80==1890
add('3-09',1,F,'Balance of payment of Zamu','A table in millions of dollars. Goods minus 150, services minus 140, income minus 90, transfers plus 260: current account minus 120. Investment plus 70, loans plus 30: capital account plus 100. Overall minus 20.')
# 3-10
drop('3-10',1)
F=Figure();F.line(100,14,100,356,w=4)
L=[('1986','Structural Adjustment Programme'),('2001','private mobile phone networks'),('2004–05','larger banks'),('May 2023','end of the petrol subsidy'),('June 2023','market exchange rate'),('2024','minimum wage ₦70,000;\nnew capital rules for banks'),('Jan. 2026','new tax laws')]
for i,(a,b) in enumerate(L):y=30+i*52;F.dot(100,y,5) if 0 else F.circle(100,y,6,fill='lblue' if i<3 else 'lred');F.text(86,y,a,anchor='end',bold=True);F.text(118,y,b,anchor='start')
F.text(330,4,'not to scale',size=13)
add('3-10',1,F,'Economic reforms in Nigeria since 1986','A time line from top to bottom. 1986 Structural Adjustment Programme; 2001 private mobile phone networks; 2004 to 2005 larger banks; May 2023 end of the petrol subsidy; June 2023 market exchange rate; 2024 minimum wage of 70,000 naira and new capital rules for banks; January 2026 new tax laws.')
# 3-11
F=Figure();R=[['','A','B','C','D','E'],['1','Year','GDP','People','Per head','Growth %'],['2','1','2,400','12','200',''],['3','2','2,640','12.5','211.2','10'],['4','3','2,772','13.2','210','5']]
assert 2640/12.5==211.2 and abs(2772/13.2-210)<1e-9 and abs(2772/2640-1.05)<1e-9
F.table(R,widths=[.4,.8,1,1,1.1,1.2],firstcol=True,fills={(2,4):'lgreen'})
F.text(200,196,'D2:  =B2/C2          E3:  =(B3-B2)/B2*100',bold=True)
add('3-11',1,F,'A small spreadsheet','Columns A to E, rows 1 to 4: year, GDP, people, income per head, growth. Row 2: 2,400, 12, 200. Row 3: 2,640, 12.5, 211.2, 10. Row 4: 2,772, 13.2, 210, 5. Below stand the formulas of D2 and E3.')
F=Figure();F.linegraph({'Year 1':200,'Year 2':211.2,'Year 3':210},ylabel='Income per head (₦ thousand)',base=0,step=50,top=250)
add('3-11',2,F,'Income per head in three years','A line graph with a scale from 0. Income per head is 200, then 211.2, then 210 thousand naira.')
S.save()
