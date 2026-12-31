S=Set('s1-chemistry-2025')
def add(i,n,F,t,a):S.add(K2+i,n,F,t,a)
def box(F,x,y,w,h,t,f='lblue',**k):F.rect(x,y,w,h,5,fill=f);F.text(x+w/2,y+h/2,t,halo=False,**k)
def bottle(F,x,y,f='white',h=34,w=20):F.path(f'M{x-w/2} {y} L{x-w/2} {y-h*.62} L{x-w/5} {y-h*.82} L{x-w/5} {y-h} L{x+w/5} {y-h} L{x+w/5} {y-h*.82} L{x+w/2} {y-h*.62} L{x+w/2} {y} Z',fill=f,w=1.5)
# hazards store
F=Figure();F.rect(12,30,214,250,sw=2.6)
for i,(y,t,f,c) in enumerate(((92,'metals, harmless salts','white',5),(155,'alkalis','lgreen',4),(218,'oxidisers','lgrey',3))):
    F.line(12,y,226,y,w=2.6);[bottle(F,34+j*26,y-1,f) for j in range(c)]
    if i==0:F.text(120,46,t)
    else:F.text(120,y-48,t)
F.path('M22 266 L22 278 L216 278 L216 266',w=2.4);[bottle(F,42+j*30,276,'lred',36,22) for j in range(3)];F.text(178,238,'acids, low\nin a tray')
F.rect(262,30,124,104,fill='lred',sw=3);F.line(324,56,324,134,w=2);F.text(324,43,'metal cupboard',halo=False,size=13);[bottle(F,x,130,'white',44,22) for x in(282,306,342,366)];F.text(324,148,'flammable liquids')
F.rect(262,176,124,104,fill='lgrey',sw=3);[bottle(F,x,276,'white',44,22) for x in(282,310,338)];F.rect(361,220,14,12,fill='ink');F.arc(368,220,5,0,180,w=2);F.text(324,198,'poisons: locked,\nwith a list',halo=False);
F.text(120,16,'open shelves',bold=True);F.text(324,16,'closed cupboards',bold=True)
F.text(200,300,'dry, airy, locked room; no heat, no flame')
add('1-03',1,F,'A safe chemical store','Left open shelves: metals and harmless salts on top, alkalis below, then oxidisers, acids lowest in a tray. Right a closed metal cupboard for flammable liquids and a locked cupboard with a list for poisons.')
F=Figure();box(F,120,10,160,30,'chemical waste','lgrey',bold=True)
Q=(('broken glass?','strong marked box'),('poisonous salt, oil\nor solvent?','labelled waste container,\nlicensed collector'),('dilute acid or alkali?','neutralise first,\nthen drain with water'),('harmless solution?','drain with plenty\nof water'))
y=62;F.polyline([(120,25),(95,25),(95,50)]);F.arrow(95,48,95,60)
for i,(q,a) in enumerate(Q):
    box(F,14,y,162,42,q,'lblue');F.arrow(176,y+21,216,y+21);F.text(196,y+9,'yes',color='green');box(F,218,y,170,42,a,'lgreen')
    if i<3:F.arrow(95,y+42,95,y+64);F.text(110,y+53,'no',color='red')
    y+=66
F.arrow(95,y-24,95,y-4);F.text(110,y-14,'no',color='red');box(F,14,y-2,374,30,'not sure: keep it closed and labelled, ask the teacher','lred')
add('1-03',2,F,'Where does the chemical waste go?','Questions from top to bottom. Broken glass goes into a strong marked box; poisonous salts, oil and solvents into a labelled container; dilute acid or alkali is neutralised and then goes down the drain; harmless solutions go down the drain with plenty of water. If not sure, ask the teacher.')
# plasma
F=Figure();import random;random.seed(4)
F.rect(14,34,170,130,sw=2);F.rect(216,34,170,130,sw=2);F.text(99,18,'gas',bold=True);F.text(301,18,'plasma',bold=True)
for x,y in((44,62),(98,58),(150,72),(60,108),(120,104),(38,142),(96,144),(158,132)):F.circle(x,y,11,fill='mblue',w=1.5)
for x,y in((246,62),(304,58),(356,78),(264,112),(322,110),(244,146),(350,144),(300,150)):F.circle(x,y,11,fill='mred',w=1.5);F.text(x,y,'+',bold=True,halo=False,size=16,ok=True)
for x,y in((274,48),(334,50),(232,86),(286,84),(328,82),(292,128),(368,112),(270,150)):F.circle(x,y,6,fill='white',w=1.3);F.line(x-3,y,x+3,y,w=1.6)
F.arrow(186,99,214,99,w=2.6);F.text(99,182,'whole atoms:\ndoes not conduct');F.text(301,182,'positive ions and free\nelectrons: conducts');F.text(200,216,'very great heat or strong electric field',color='red')
add('1-08',3,F,'From gas to plasma','Left a gas: whole atoms, far apart. Right a plasma: the atoms have lost electrons; positive ions and small free electrons move among one another. Great heat or a strong electric field makes the change.')
# reciprocal
F=Figure();P,H_,O_=(200,40),(80,200),(320,200)
F.seg(P,H_);F.seg(P,O_);F.seg(H_,O_,stroke='red',dash=True,w=2.6)
for (x,y),t,f in((P,'carbon\n3 g','lgrey'),(H_,'hydrogen\n1 g','lblue'),(O_,'oxygen\n8 g','lred')):F.circle(x,y,40,fill=f);F.text(x,y,t,halo=False,bold=True)
F.text(108,112,'methane\nCH₄',anchor='end');F.text(292,112,'carbon dioxide\nCO₂',anchor='start');F.text(200,184,'water, H₂O',color='red');F.text(200,226,'predicted 1 : 8\nfound 2 : 16 = 1 : 8',color='red')
add('2-04',2,F,'The law of reciprocal proportions','A triangle. 3 g of carbon combine with 1 g of hydrogen in methane and with 8 g of oxygen in carbon dioxide. The broken side predicts water: hydrogen to oxygen 1 to 8, as it is found.')
# equilibrium I
F=Figure();A=F.axes((0,5),(0,60),1,10,h=220,x=48,w=300,xlabel='Round',ylabel='Number of beans')
L=beans(60,0,5);A.join(list(enumerate(a for a,b in L)),stroke='blue',w=2.6);A.join(list(enumerate(b for a,b in L)),stroke='red',w=2.6,dash=True)
for i,(a,b) in enumerate(L):F.dot(*A.p(i,a),4,'blue');X,Y_=A.p(i,b);F.rect(X-4,Y_-4,8,8,fill='red',stroke='none')
A.text(4.4,40.5,'bowl B: 36');A.text(4.4,19,'bowl A: 24')
F.text(200,300,'level lines: equilibrium, but beans still move')
add('3-03',1,F,'The bean model reaches equilibrium','Graph of the number of beans against the round. Bowl A falls from 60 to 30, 25 and 24; bowl B rises from 0 to 30, 35 and 36. From round 3 both lines are level.')
F=Figure();F.text(200,14,'2SO₂ + O₂ ⇌ 2SO₃   (forward: exothermic)',bold=True)
F.table([['Change','Shift','Reason'],['more oxygen','right →','oxygen is used up'],['SO₃ taken away','right →','SO₃ is made again'],['higher pressure','right →','3 volumes give 2'],['higher temperature','← left','heat is taken in'],['catalyst','none','both ways faster']],y=30,widths=[1.25,.75,1.35])
add('3-03',2,F,'What shifts the equilibrium of sulphur trioxide','A table for 2SO₂ + O₂ ⇌ 2SO₃. More oxygen, removal of SO₃ and higher pressure shift to the right; higher temperature shifts to the left; a catalyst gives no shift. The reason stands beside each.')
# equilibrium II
F=Figure();F.table([['','Haber process','Contact process'],['Equation','N₂ + 3H₂ ⇌ 2NH₃','2SO₂ + O₂ ⇌ 2SO₃'],['Temperature','about 450 °C','about 450 °C'],['Pressure','about 200 atm','little above 1 atm'],['Catalyst','iron','vanadium(V) oxide'],['Yield in one passage','about 15%','above 95%'],['Trick','unused gases go round again','extra air is added']],widths=[.8,1.15,1.15],firstcol=True)
add('3-04',2,F,'Two processes compared','A table. Haber process: about 450 °C, 200 atm, iron, 15% in one passage, unused gases go round again. Contact process: about 450 °C, little above 1 atm, vanadium(V) oxide, above 95%, extra air.')
N_,f_,_=old('s2-chemistry-1-10');S.add(K2+'3-04',1,f_['s2-chemistry-1-10-1'],N_['figures'][0]['title'],N_['figures'][0]['alt'])
# water pollution
F=Figure();F.path('M3 172 C70 160 130 186 200 172 C270 160 330 186 397 172 L397 222 C330 236 270 210 200 222 C130 236 70 210 3 222 Z',fill='lblue',stroke='blue');F.text(60,197,'river',halo=False,color='blue')
F.arrow(100,197,150,197,stroke='blue')
for x,t,s in((44,'homes','sewage,\nrefuse'),(122,'farm','fertiliser,\ninsecticide'),(200,'factory','acids,\nmetal salts'),(278,'mine','lead,\nmercury'),(356,'garage','engine oil')):
    F.rect(x-36,40,72,34,4,fill='lgrey');F.text(x,57,t,halo=False,bold=True);F.arrow(x,76,x,164,stroke='red',w=2.2);F.text(x,112,s,color='red')
for i,x in enumerate((250,310,365)):
    F.ellipse(x,199,13,6,fill='white',w=1.4);F.polygon([(x-12,199),(x-21,193),(x-21,205)],fill='white',w=1.4);F.line(x+5,196,x+9,200,w=1.2);F.line(x+9,196,x+5,200,w=1.2)
F.text(200,18,'five sources of pollution',bold=True);F.text(200,250,'people fall ill, fish die, wells are spoiled')
add('3-08',3,F,'How a river is polluted','Five boxes stand above a river with dead fish. Arrows go down: sewage and refuse from homes, fertiliser and insecticide from a farm, acids and metal salts from a factory, lead and mercury from a mine, engine oil from a garage.')
# gasification
F=Figure()
for y,a,g,m,f in((20,'a little air\n(O₂ and N₂)','producer gas','CO and N₂:\nlittle heat','lgrey'),(100,'steam\n(H₂O)','water gas','CO and H₂:\nmore heat','lgreen')):
    box(F,10,y,92,48,a);F.arrow(102,y+24,134,y+24);F.arrow(250,y+24,282,y+24);F.rect(284,y-8,106,64,5,fill=f);F.text(337,y+8,g,halo=False,bold=True);F.text(337,y+36,m,halo=False)
F.rect(136,8,114,152,6,fill='lred');F.text(193,84,'red-hot coke\n(carbon)',halo=False,bold=True)
F.text(200,182,'top: 2C + O₂ → 2CO');F.text(200,203,'below: C + H₂O → CO + H₂')
add('3-09',3,F,'Two gases from coke','A little air blown through red-hot coke gives producer gas, carbon monoxide with nitrogen, which gives little heat. Steam gives water gas, carbon monoxide with hydrogen, which gives more heat.')
# business
F=Figure();A=F.axes((0,120),(0,60),20,10,h=230,x=56,w=300,xlabel='Number of boxes',ylabel='Thousand naira')
A.join([(0,12),(120,48)],stroke='red',w=2.4,dash=True);A.join([(0,0),(120,60)],stroke='blue',w=2.6)
F.dot(*A.p(60,30),5);A.text(88,21,'break-even:\n60 boxes');A.text(96,55,'sales',color='blue');A.text(108,40,'cost',color='red')
F.text(200,308,'left of the point: loss; right of it: profit')
add('3-11',1,F,'Break-even point of the chalk business','Two straight lines. Cost starts at 12 thousand naira and rises to 48 thousand at 120 boxes. Sales start at 0 and rise to 60 thousand. They cross at 60 boxes and 30 thousand naira.')
F=Figure();F.table([['Heading','Question to answer'],['1. Need','Who lacks what?'],['2. Product','What do we make, how good is it?'],['3. Chemistry and safety','Which reaction, which danger?'],['4. Costs','Fixed cost, cost for one, price?'],['5. Customers','Who buys, where, how many?'],['6. Rules','Label, registration, waste?']],widths=[1,1.45],align='start')
add('3-11',2,F,'Business plan on one page','A table with six headings and a question for each: need, product, chemistry and safety, costs, customers, rules.')
S.save()
