import sys
sys.path.insert(0,'/work/ln/tmp/s1-financial-accounting')
from acc import *
S_=Set('s1-financial-accounting-2025');I='s1-financial-accounting-2025-'
F=Figure();F.table([['','IFRS','IPSAS'],['For whom?','businesses that want profit','governments and public bodies'],['Issued by','IASB','IPSASB'],['Examples','bank, brewery, telephone company','ministry, local council, public hospital'],['In Nigeria','Financial Reporting Council (FRC)','Financial Reporting Council (FRC)']],w=388,widths=[.9,1.5,1.5],firstcol=True)
S_.add(I+'1-05',1,F,'Two families of accounting standards','A table. IFRS: for businesses that want profit, issued by the IASB, for example a bank. IPSAS: for governments and public bodies, issued by the IPSASB, for example a ministry. In Nigeria both are the work of the Financial Reporting Council.')
L=[(40,'exercise books',350),(15,'rulers',200),(6,'boxes of pens',2500)];tot=sum(a*c for a,_,c in L);assert tot==32000
F=Figure();n=len(F.items);F.items.append('')
tx(F,200,24,'INVOICE No. 57','middle',True);tx(F,14,48,'Ekiti Stationers, 9 Station Road',b=True);tx(F,386,48,'4 March','end')
tx(F,14,68,'To: Ado Bookshop');tx(F,386,68,'Order No. 12','end')
y=G(F,82,'',['Quantity','Goods','Price (₦)','Amount (₦)'],[[str(a),b,c,a*c] for a,b,c in L],[.8,1.8,1,1.1],tot=(3,),x=12,w=376)
tx(F,250,y+4,'Less 10% trade discount','end');tx(F,384,y+4,f(3200),'end');F.line(320,y+15,386,y+15,w=1.3)
tx(F,250,y+28,'Net amount','end',True);tx(F,384,y+28,f(tot-3200),'end',True)
tx(F,14,y+54,'Terms: 2% for payment within 10 days');tx(F,14,y+74,'Goods received on delivery note No. 57')
F.rect(3,4,394,y+88,sw=2)
S_.add(I+'1-07',1,F,'An invoice','Invoice No. 57 of Ekiti Stationers to Ado Bookshop, 4 March: 40 exercise books at 350, 14,000; 15 rulers at 200, 3,000; 6 boxes of pens at 2,500, 15,000; total 32,000; less 10% trade discount 3,200; net 28,800 naira; terms 2% within 10 days.')
F=Figure();y,d=T(F,6,'Zaria Tailors: cash book, March',[('Mar 1','Capital',60000),('3','Sales',24500),('9','Sales',31000),('20','Audu',12000)],[('Mar 5','Purchases',18000),('12','Rent',15000),('26','Wages',22000)],on=('31','Apr 1'));assert d==72500
S_.add(I+'2-02',1,F,'A cash book with one column',F.alt)
F=Figure();y=G(F,6,'Zaria Tailors: cash book, April\nDebit side (receipts)',['Date','Details','Folio','Cash (₦)','Bank (₦)'],[['Apr 1','Balance b/d','',72500,''],['2','Cash','C','',50000],['5','Sales','',28000,''],['11','Hadiza','','',40000],['17','Bank','C',10000,''],['25','Ene','','',17500]],[.8,1.7,.6,1.1,1.1],tot=(3,4),lab='Totals',after=[['May 1','Balance b/d','',32000,61500]])
y=G(F,y+4,'Credit side (payments)',['Date','Details','Folio','Cash (₦)','Bank (₦)'],[['Apr 2','Bank','C',50000,''],['8','Purchases','','',36000],['17','Cash','C','',10000],['22','Light and water','',6500,''],['28','Wages','',22000,''],['30','Balance c/d','',32000,61500]],[.8,1.7,.6,1.1,1.1],tot=(3,4),lab='Totals')
assert 72500+28000+10000==110500==50000+6500+22000+32000 and 50000+40000+17500==107500==36000+10000+61500
S_.add(I+'2-02',2,F,'A cash book with cash and bank columns','Debit side above, credit side below. Totals of both sides: cash 110,500, bank 107,500 naira. Balances on 1 May: cash 32,000, bank 61,500. The entries of 2 and 17 April are marked C for contra.')
F=Figure();y,d=T(F,6,'Lagoon Hotel account (sales ledger)',[('Jun 5','Sales',64000)],[('Jun 15','Returns inwards',4000),('18','Bank',57000),('18','Discount allowed',3000)],on=('30','Jul 1'));assert d==0
y,d=T(F,y,'Epe Weavers account (purchases ledger)',[('Jun 10','Returns outwards',9000),('22','Bank',50000)],[('Jun 2','Purchases',81000)],on=('30','Jul 1'));assert d==-22000
S_.add(I+'2-10',1,F,'A customer and a supplier in June',F.alt)
D=[('Cash',1),('Bank',162),('Purchases',81),('Returns inwards',4),('Discount allowed',3),('Rent',25),('Wages',12),('Drawings',2)];C=[('Epe Weavers',22),('Sales',109),('Returns outwards',9),('Capital',150)];assert sum(v for _,v in D)==290==sum(v for _,v in C)
F=Figure();G(F,6,'Badagry Crafts\nTrial balance as at 30 June',['Account','Dr (₦)','Cr (₦)'],[[a,v*1000,''] for a,v in D]+[[a,'',v*1000] for a,v in C],[1.9,1,1],tot=(1,2),x=30,w=340)
S_.add(I+'2-10',2,F,'Trial balance of Badagry Crafts','Debit: cash 1,000, bank 162,000, purchases 81,000, returns inwards 4,000, discount allowed 3,000, rent 25,000, wages 12,000, drawings 2,000. Credit: Epe Weavers 22,000, sales 109,000, returns outwards 9,000, capital 150,000. Both totals 290,000 naira.')
S_.save()
