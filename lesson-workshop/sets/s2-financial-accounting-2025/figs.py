import sys
sys.path.insert(0,'/work/ln/tmp/s1-financial-accounting')
from acc import *
S_=Set('s2-financial-accounting-2025');I='s2-financial-accounting-2025-'
def tt(F,x,y,l,**k):F.text(x,y-5,l,halo=False,**k)
def box(F,x,y,w,h,s,fill='lblue',b=True):
    F.rect(x,y,w,h,fill=fill,sw=1.5)
    L=s.split('\n')
    for i,l in enumerate(L):tt(F,x+w/2,y+h/2+5+(i-(len(L)-1)/2)*17,l,size=14,anchor='middle',bold=b and i==0)
F=Figure()
box(F,110,4,180,40,'General meeting\nof shareholders','lblue');box(F,110,84,180,40,'Board of directors','lblue')
box(F,4,164,122,44,'Audit committee','lgreen');box(F,150,164,122,44,'Management','lblue')
box(F,4,248,122,44,'Internal auditor','lgreen');box(F,150,248,122,44,'Storekeeper,\nclerks, workers','lblue')
box(F,296,150,100,58,'External\nauditor','lred')
F.arrow(200,44,200,84);tt(F,210,70,'elects',size=13,anchor='start')
F.arrow(150,124,80,164);F.arrow(212,124,212,164);F.arrow(212,208,212,248)
F.arrow(290,24,346,150);tt(F,334,64,'appoints',size=13,anchor='start')
F.arrow(65,248,65,208);tt(F,76,233,'reports',size=13,anchor='start')
S_.add(I+'1-02',1,F,'Who controls whom in a company','Boxes with arrows. The general meeting of shareholders elects the board of directors and appoints the external auditor. The board forms the audit committee and directs the management, which directs the workers. The internal auditor reports to the audit committee.')
F=Figure()
F.poly([(6,52),(200,8),(394,52)],fill='lred',w=1.5);tt(F,200,43,'Safe savings and trust',size=14,anchor='middle',bold=True)
for i,(a,b) in enumerate([('Regulation,\nsupervision','CBN\nwith NDIC'),('Lender of\nlast resort','CBN'),('Deposit\ninsurance','NDIC'),('Resolution\nof failing\nbanks','NDIC\nwith CBN')]):
    x=8+i*98;F.rect(x,58,90,150,fill='lblue',sw=1.5)
    tt(F,x+45,78,str(i+1),size=15,anchor='middle',bold=True)
    for j,l in enumerate(a.split('\n')):tt(F,x+45,99+17*j,l,size=14,anchor='middle',bold=True)
    for j,l in enumerate(b.split('\n')):tt(F,x+45,170+17*j,l,size=14,anchor='middle')
F.rect(4,212,392,30,fill='lgreen',sw=1.5);tt(F,200,232,'True accounts',size=14,anchor='middle',bold=True)
S_.add(I+'1-03',1,F,'Four pillars of the financial safety net','A house on four pillars: 1 regulation and supervision (CBN with NDIC), 2 lender of last resort (CBN), 3 deposit insurance (NDIC), 4 resolution of failing banks (NDIC with CBN). The ground is called true accounts, the roof safe savings and trust.')
F=Figure();y,d=T(F,6,'Bad debts account',[('Mar 18','Uche',9000),('Oct 5','Lami',6000),('Dec 31','Idris',8000)],[('Dec 31','Profit and loss',23000)],bal=None)
y,d=T(F,y,'Provision for doubtful debts account',[],[('Jan 1','Balance b/d',11000),('Dec 31','Profit and loss',4000)],on=('Dec 31','Jan 1'));assert d==-15000
S_.add(I+'1-09',1,F,'Bad debts are emptied, the provision stays',F.alt)
F=Figure();y,d=T(F,6,'Rent account',[('Jan 1','Prepaid b/d',30000),('Dec','Bank',390000)],[('Dec 31','Profit and loss',385000)],bal='Prepaid',on=('Dec 31','Jan 1'));assert d==35000
y,d=T(F,y,'Electricity account',[('Dec','Bank',148000)],[('Jan 1','Owing b/d',12000)]+[] ,bal=None) if 0 else (y,0)
y,d=T(F,y,'Electricity account',[('Dec','Bank',148000),('31','Owing c/d',17000)],[('Jan 1','Owing b/d',12000),('Dec 31','Profit and loss',153000)],bal=None)
S_.add(I+'1-09',2,F,'A prepaid and an owing expense',F.alt+' The rent prepaid, 35,000, opens the new year on the debit side; the electricity owing, 17,000, opens it on the credit side.')
R=[('Balance',0,0),('Sales',45000,0),('Purchases',0,28000),('Transport',0,6500),('Sales',39000,0),('Wages',0,12000)];b=20000;rows=[];D=['1 May','3 May','6 May','9 May','14 May','28 May']
for i,(w,a,c) in enumerate(R):
    b+=a-c;rows.append([str(i+2),D[i],w,f(a) if a else '',f(c) if c else '',f(b)])
assert b==57500
rows=[['','A','B','C','D','E'],['1','Date','Details','In (₦)','Out (₦)','Balance (₦)']]+rows+[['8','','Totals','84,000','46,500','']]
F=Figure();F.table(rows,w=390,widths=[.35,.95,1.2,1,1,1.35],firstcol=True,fills={(3,5):'lgreen',(8,3):'lred',(8,4):'lred'})
h=30*len(rows)
S_.F9=F
tt(F,6,h+24,'E3 (green):  =E2+C3-D3',size=14,anchor='start');tt(F,6,h+46,'C8 and D8 (red):  =SUM(C3:C7)  =SUM(D3:D7)',size=14,anchor='start')
S_.add(I+'3-09',1,F,'Cash book of Keffi Cosmetics as a spreadsheet','A page with columns A to E and rows 1 to 8: date, details, in, out, balance. Opening balance 20,000; in 45,000; out 28,000; out 6,500; in 39,000; out 12,000; closing balance 57,500. Totals 84,000 and 46,500. Formulas: E3 is E2+C3-D3; C8 is the sum of C3 to C7.')
F=Figure();C=[90,75,60,45,30];X0,Y0=50,230
for p in range(0,101,20):
    yy=Y0-p*2;F.line(X0,yy,392,yy,w=.8);tt(F,X0-6,yy+5,f'{p}%',size=13,anchor='end')
for i,c in enumerate(C):
    x=X0+16+i*66;F.rect(x,Y0-2*c,42,2*c,fill='lblue',sw=1.3);F.rect(x,Y0-200,42,200-2*c,fill='lgreen',sw=1.3)
    tt(F,x+21,Y0-c+5,str(c),size=14,anchor='middle',bold=True);tt(F,x+21,Y0-200+(200-2*c)/2+5,str(100-c),size=14,anchor='middle',bold=True);tt(F,x+21,Y0+18,f'Year {i+1}',size=13,anchor='middle')
F.rect(70,262,14,14,fill='lblue',sw=1);tt(F,90,274,'cash',size=14,anchor='start');F.rect(170,262,14,14,fill='lgreen',sw=1);tt(F,190,274,'electronic payment',size=14,anchor='start')
S_.add(I+'3-10',1,F,'How customers of a shop paid','Stacked bars for five years. Cash: 90, 75, 60, 45, 30 per cent of sales; electronic payment: 10, 25, 40, 55, 70 per cent. Invented figures.')
F=Figure()
box(F,130,6,140,44,'Wallet firm\n(issuer)','lred');box(F,4,110,110,44,'Customer','lblue');box(F,286,110,110,44,'Trader','lblue');box(F,115,196,170,44,'Bank: separate account\nfor customers','lgreen')
F.arrow(40,110,130,30);tt(F,2,72,'1 pays in ₦',size=13,anchor='start')
F.arrow(145,50,90,110);tt(F,128,92,'2 e-money',size=13,anchor='start')
F.arrow(114,132,286,132);tt(F,179,126,'3 pays with e-money',size=13,anchor='middle')
F.arrow(247,50,247,196);tt(F,254,176,'₦ kept safe',size=13,anchor='start')
F.arrow(330,110,268,50);tt(F,308,76,'4 gives it back',size=13,anchor='start')
F.arrow(285,218,350,154);tt(F,332,196,'5 gets ₦',size=13,anchor='start')
S_.add(I+'3-11',1,F,'The way of e-money','A circle. The customer pays naira to the wallet firm and receives e-money; the naira is kept in a separate bank account; the customer pays a trader with e-money; the trader gives it back and receives naira.')
F=Figure();y,d=T(F,6,'Sapele Snacks: wallet account',[('Jun 1','Bank',50000),('12','Sales',84000)],[('Jun 18','Supplier',60000),('18','Payment charges',300),('27','Bank',40000)],on=('30','Jul 1'));assert d==33700
S_.add(I+'3-11',2,F,'The wallet in the ledger',F.alt)
# editor: new numbers and names, not those of SS 3
F=Figure();x=64;k=290/920;y=30
tt(F,6,y+21,'Cash',anchor='start');F.rect(x,y,800*k,32,fill='lgreen',sw=1.8);tt(F,x+400*k,y+21,'cash price 800',anchor='middle');y+=52
tt(F,6,y+15,'Hire',anchor='start');tt(F,6,y+32,'purchase',anchor='start',size=13);X=x
for v,l,c in((200,'deposit 200','lgreen'),(240,'240','lblue'),(240,'240','lblue'),(240,'240','lblue')):F.rect(X,y,v*k,36,fill=c,sw=1.8);tt(F,X+v*k/2,y+23,l.split()[0] if v==200 else l,size=13,anchor='middle') if v!=200 else (tt(F,X+v*k/2,y+16,'deposit',size=13,anchor='middle'),tt(F,X+v*k/2,y+32,'200',size=13,anchor='middle'));X+=v*k
tt(F,x+560*k,y+56,'three instalments, end of years 1, 2, 3',size=13,anchor='middle')
F.arrow(x+800*k,24,x+920*k,24,both=True,w=1.6);tt(F,x+860*k,16,'interest 120',size=13,anchor='middle');F.line(x+920*k,18,x+920*k,y,w=1,dash=True)
S_.add(I+'3-01',1,F,'Cash price and hire purchase price in ₦000','Upper bar: cash price 800. Lower bar: deposit 200 and three instalments of 240, together 920. The lower bar is longer by the interest of 120.')
A=dict(dates=False)
F=Figure();y,d=T(F,6,'Hire vendor account, Year 1',[('Bank, deposit',200),('Bank, instalment',240),('Balance c/d',420)],[('Machine',800),('Hire purchase interest',60)],bal=None,**A)
y,d=T(F,y,'Year 2',[('Bank, instalment',240),('Balance c/d',220)],[('Balance b/d',420),('Hire purchase interest',40)],bal=None,**A)
y,d=T(F,y,'Year 3',[('Bank, instalment',240)],[('Balance b/d',220),('Hire purchase interest',20)],bal=None,**A)
S_.add(I+'3-01',2,F,"The hire vendor's account in the buyer's books",'Three years. Credit: cash price of the machine 800 and interest 60, 40 and 20. Debit: deposit 200 and three instalments of 240. Balances 420 and 220; after the third instalment nothing is owed. In thousand naira.')
F=Figure()
box(F,4,40,132,92,'CONSIGNOR\nMrs Udo, Aba\nowns the goods\nbears the risk','lblue');box(F,264,40,132,92,'CONSIGNEE\nAlhaji Garba,\nSokoto\nsells as agent','lgreen')
for yy,l,q in((57,'goods',1),(81,'pro forma invoice',1),(105,'account sales',0),(129,'money',0)):
    F.arrow(*((140,yy,260,yy) if q else (260,yy,140,yy)),w=2,stroke='ink' if q else 'red');tt(F,200,yy-7,l,size=13,anchor='middle')
S_.add(I+'3-02',1,F,'Consignor and consignee','Two boxes. The consignor Mrs Udo in Aba owns the goods and bears the risk; she sends goods and a pro forma invoice. The consignee Alhaji Garba in Sokoto sells as an agent and sends back the account sales and the money.')
F=Figure();y,d=T(F,6,'Consignment to Sokoto account',[('Goods sent on consignment',1600),('Bank: carriage and insurance',120),('Garba: storage and delivery',65),('Garba: commission',115),('Profit to profit and loss',400)],[('Garba: sales',2300)],bal=None,**A)
y,d=T(F,y,'Alhaji Garba (consignee) account',[('Consignment: sales',2300)],[('Consignment: expenses',65),('Consignment: commission',115),('Bank: advance',800),('Bank: balance',1320)],bal=None,**A)
S_.add(I+'3-02',2,F,'The accounts in the books of the consignor','Consignment account: debit goods 1,600, own expenses 120, expenses of the consignee 65, commission 115 and profit 400; credit sales 2,300. Account of the consignee: debit sales 2,300; credit expenses 65, commission 115, advance 800 and balance 1,320. In thousand naira.')
F=Figure();y,d=T(F,6,'Memorandum joint venture account',[('Purchases (Hauwa)',1500),('Carriage (Hauwa)',70),('Rent (Femi)',80),('Advertising (Femi)',50),('Profit: Hauwa 3/5',360),('Profit: Femi 2/5',240)],[('Sales (Hauwa)',900),('Sales (Femi)',1400)],bal=None,**A)
y,d=T(F,y,"In Hauwa's books: joint venture with Femi",[('Bank: purchases',1500),('Bank: carriage',70),('Profit and loss: my share',360)],[('Bank: sales',900),('Bank: received from Femi',1030)],bal=None,**A)
y,d=T(F,y,"In Femi's books: joint venture with Hauwa",[('Bank: rent',80),('Bank: advertising',50),('Profit and loss: my share',240),('Bank: paid to Hauwa',1030)],[('Bank: sales',1400)],bal=None,**A)
S_.add(I+'3-03',1,F,'Three accounts of one joint venture',"Memorandum account: costs 1,500, 70, 80 and 50, sales 900 and 1,400, profit 360 for Hauwa and 240 for Femi. In Hauwa's books the account closes with 1,030 received from Femi, in Femi's books with 1,030 paid to Hauwa. In thousand naira.")
S_.save()
