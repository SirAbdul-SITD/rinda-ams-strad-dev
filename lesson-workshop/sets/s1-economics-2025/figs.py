import sys;sys.path.insert(0,'/work/ln')
from fig import *
S=Set('s1-economics-2025')
def add(i,n,F,t,a):S.add('s1-economics-2025-'+i,n,F,t,a)
F=Figure()
B=[(200,30,'Households\nsave'),(325,120,'Bank keeps\nand lends'),(265,225,'Producer buys\na machine'),(105,225,'More goods\nand jobs'),(75,120,'More\nincome')]
for x,y,t in B:F.rect(x-55,y-24,110,48,r=6,fill='lblue');F.text(x,y,t,halo=False)
for a,b in(((255,40),(310,94)),((318,146),(285,199)),((208,225),(162,225)),((97,200),(80,146)),((88,95),(143,42))):F.arrow(*a,*b,w=3)
F.text(200,122,'the circle\nof savings',bold=True)
add('1-09',1,F,'How savings help the economy','Five boxes in a circle joined by arrows: households save; the bank keeps and lends; a producer buys a machine; more goods and jobs; more income; and back to the households.')
F=Figure();F.table([['','Business name','Private limited company'],['Owners','one person or partners','one or more shareholders'],['In law','same person as the owner','separate legal person'],['Liability','unlimited','limited'],['Cost and duties','low, simple','higher, more papers'],['Every year','annual return','annual return']],widths=[1,1.4,1.5],firstcol=True)
add('2-06',1,F,'Business name and private limited company','A table with three columns. Business name: one person or partners, same person as the owner in law, unlimited liability, low cost. Private limited company: one or more shareholders, separate legal person, limited liability, higher cost. Both send an annual return.')
F=Figure()
for y,t,l,r in((40,'Import','Nigeria','other country'),(120,'Export','Nigeria','other country')):
    F.rect(20,y-20,110,40,r=6,fill='lgreen');F.text(75,y,l,halo=False);F.rect(270,y-20,110,40,r=6,fill='lgrey');F.text(325,y,r,halo=False)
    if t=='Import':F.arrow(268,y,132,y,w=3)
    else:F.arrow(132,y,268,y,w=3)
    F.text(200,y-14,t,bold=True)
F.text(200,54,'machines');F.text(200,134,'cocoa')
F.rect(6,196,100,44,r=6,fill='lgrey');F.text(56,218,'country A',halo=False);F.rect(150,196,100,44,r=6,fill='lgreen');F.text(200,218,'port\ncountry B',halo=False);F.rect(294,196,100,44,r=6,fill='lgrey');F.text(344,218,'country C',halo=False)
F.arrow(107,218,148,218,w=3);F.arrow(251,218,292,218,w=3);F.text(200,180,'Entrepot',bold=True);F.text(200,258,'the same goods come in and go out again')
F.text(200,8,'The arrows show the way of the goods')
add('3-09',1,F,'Import, export and entrepot trade','Import: machines come from another country to Nigeria. Export: cocoa goes from Nigeria to another country. Entrepot: goods go from country A to the port of country B and on to country C.')
F=Figure()
L=[('collect','five prices','human being'),('store','list or file','machine'),('calculate','mean, change','machine'),('show','table, graph','machine'),('decide','where to buy','human being')]
for i,(a,b,c) in enumerate(L):
    y=24+i*56;F.rect(20,y-19,120,38,r=6,fill='lblue' if c=='machine' else 'lgreen');F.text(80,y,a,bold=True,halo=False);F.text(155,y,b,anchor='start');F.text(290,y,c,anchor='start')
    if i<4:F.arrow(80,y+19,80,y+36,w=3)
add('3-10',1,F,'From data to decision','Five boxes from top to bottom: collect (human being), store, calculate and show (machine), decide (human being), each with an example from the garri prices.')
F=Figure();A=F.axes((0,90),(0,450),10,100,h=240,xlabel='Bottles a day',ylabel='Price (₦)')
d=lambda q:5*(90-q);s=lambda q:10*q
A.plot(d,0,90,'D',80);A.plot(s,0,45,'S',42)
assert d(30)==s(30)==300 and d(50)==200 and s(20)==200
A.point(30,300,'E','n',guide=True);A.join([(20,200),(50,200)],stroke='red',dash=True);A.point(20,200);A.point(50,200);A.text(35,175,'shortage 30')
add('3-11',1,F,'The market for zobo','The falling demand line and the rising supply line cross at E, 30 bottles and 300 naira. At 200 naira supply is 20 and demand 50; the gap is marked shortage 30.')
S.save()
