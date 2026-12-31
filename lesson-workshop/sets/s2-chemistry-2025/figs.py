S=Set('s2-chemistry-2025')
def add(i,n,F,t,a):S.add(K2+i,n,F,t,a)
def carry(i,n,o,m):
    N,f,_=old(o);g=[q for q in N['figures'] if q['n']==m][0];S.add(K2+i,n,f[f'{o}-{m}'],g['title'],g['alt'])
def box(F,x,y,w,h,t,f='lblue',**k):F.rect(x,y,w,h,5,fill=f);F.text(x+w/2,y+h/2,t,halo=False,**k)
F=Figure();F.table([['Kind','Food','Elements'],['carbohydrate','yam, rice, sugar','C, H, O'],['fat and oil','palm oil, groundnut','C, H, O'],['protein','beans, egg, fish','C, H, O, N, often S'],['mineral','milk, green leaves','ions: Ca²⁺, Fe²⁺'],['water','fruit, soup','H, O']],widths=[.95,1.15,1.35],firstcol=True)
add('1-01',1,F,'What food is made of','A table. Carbohydrates and fats contain C, H and O; proteins also N and often S; minerals are ions such as Ca²⁺ and Fe²⁺; water contains H and O. A food example stands beside each.')
F=Figure();F.rect(14,8,196,250,10,fill='white',sw=2.4);F.text(112,30,'ORANGE BISCUITS',bold=True);F.line(24,46,200,46)
L=(('wheat flour, sugar, fat',''),('baking soda','raising agent'),('lecithin','emulsifier'),('vitamin E','antioxidant'),('sodium benzoate','preservative'),('orange colour','colour'),('salt',''))
F.text(112,62,'Contents:')
for i,(a,b) in enumerate(L):
    y=86+i*24;F.text(112,y,a)
    if b:F.arrow(284,y,205,y,stroke='blue',w=1.6);F.text(290,y,b,anchor='start',color='blue')
F.text(290,86,'the food itself',anchor='start');F.text(290,230,'taste',anchor='start')
F.text(200,280,'best before ...   NAFDAC number ...   mass 100 g')
add('1-01',2,F,'An invented food label with its additives','A biscuit label lists flour, sugar and fat, then baking soda as raising agent, lecithin as emulsifier, vitamin E as antioxidant, sodium benzoate as preservative and an orange colour. Below: date, NAFDAC number, mass.')
# diagonal
F=Figure();R=[['Li\n1.0','Be\n1.5','B\n2.0','C\n2.5'],['Na\n0.9','Mg\n1.2','Al\n1.5','Si\n1.8']]
col={(0,0):'lblue',(1,1):'lblue',(0,1):'lgreen',(1,2):'lgreen',(0,2):'lred',(1,3):'lred'}
for r in(0,1):
    for c in range(4):
        x=56+c*84;y=44+r*110;F.rect(x-26,y,60,54,5,fill=col.get((r,c),'white'));F.text(x+4,y+27,R[r][c],halo=False,bold=True)
        if r==0:F.text(x+4,24,f'group {c+1}')
for c in range(3):x=56+c*84;F.arrow(x+36,100,x+56,152,both=True,w=2.4,stroke='red')
F.text(200,232,'numbers: electronegativity');F.text(200,254,'joined pairs are alike',color='red')
add('1-03',3,F,'The diagonal relationship','Periods 2 and 3, groups 1 to 4, with electronegativity. Slanting arrows join lithium 1.0 with magnesium 1.2, beryllium 1.5 with aluminium 1.5, boron 2.0 with silicon 1.8.')
# relative density
F=Figure();D=(('H₂',1),('He',2),('CH₄',8),('NH₃',8.5),('N₂',14),('O₂',16),('CO₂',22),('C₃H₈',22),('Cl₂',35.5));X=lambda v:58+v*8.4
for i,(t,v) in enumerate(D):y=36+i*26;F.rect(58,y-8,X(v)-58,16,fill='lblue' if v<14.5 else 'mblue',sw=1.2);F.text(50,y,t,anchor='end');F.text(X(14.5 if v==14 else v)+6,y,str(v),anchor='start')
F.line(58,20,58,262,w=2);F.seg((X(14.5),20),(X(14.5),262),stroke='red',dash=True,w=2.2);F.text(X(14.5),10,'air 14.5',color='red')
F.text(108,276,'rises in air');F.text(290,276,'sinks in air');F.text(200,298,'relative density (hydrogen = 1)',bold=True)
add('1-07',1,F,'Relative density of nine gases','Bars: hydrogen 1, helium 2, methane 8, ammonia 8.5, nitrogen 14, oxygen 16, carbon dioxide 22, propane 22, chlorine 35.5. A broken line at 14.5 stands for air: gases left of it rise, right of it sink.')
F=Figure()
for x,t,u,l in((105,'molarity','moles in 1 dm³\nof solution','fill up with water\nto the 1 dm³ mark'),(295,'molality','moles in 1 kg\nof solvent','add 1 kg of water\nto the solute')):
    F.text(x,14,t,bold=True)
    if x<200:
        F.path('M97 34 L97 92 C60 112 58 176 74 184 L136 184 C152 176 150 112 113 92 L113 34 Z',fill='white',w=2);F.path('M97 66 L97 92 C60 112 58 176 74 184 L136 184 C152 176 150 112 113 92 L113 66 Z',fill='lblue',stroke='none');F.path('M97 34 L97 92 C60 112 58 176 74 184 L136 184 C152 176 150 112 113 92 L113 34',w=2);F.line(90,66,120,66,stroke='red',w=2.2);F.text(126,58,'mark',anchor='start',color='red')
    else:
        F.rect(246,60,40,74,3,fill='lblue');F.text(266,97,'1 kg\nwater',halo=False,size=13);F.text(297,97,'+',bold=True);F.polygon([(308,134),(330,104),(352,134)],fill='lgrey');F.text(330,92,'solute',size=13);F.rect(236,136,124,10,fill='ink');F.rect(262,146,70,38,4,fill='lgrey');F.text(297,165,'balance',halo=False,size=13)
    F.text(x,212,l);F.text(x,252,u,color='blue')
add('1-07',2,F,'Molarity and molality','Left, molarity: a flask is filled up with water to the 1 dm³ mark; moles in 1 dm³ of solution. Right, molality: 1 kg of water is weighed and the solute is added; moles in 1 kg of solvent.')
carry('2-01',3,'s2-chemistry-1-06',2)
carry('2-02',1,'s2-chemistry-1-07',2);carry('2-02',2,'s2-chemistry-1-08',1);carry('2-02',3,'s2-chemistry-1-08',2)
F=Figure();F.barchart({'K':[2,2],'L':[15,3],'M':[11,11],'N':[18,11]},series=['before boiling','after boiling'],ylabel='Drops of soap solution',step=5,top=20,values=True,h=200)
add('2-04',1,F,'Soap needed by four waters','Bar chart of drops of soap solution, before and after boiling: K 2 and 2, L 15 and 3, M 11 and 11, N 18 and 11.')
F=Figure();F.text(200,14,'hard water in',bold=True);F.arrow(200,24,200,50,w=2.6);F.rect(130,54,140,176,8,sw=2.4)
for i in range(4):
    for j in range(3):x=156+j*44;y=78+i*42;F.circle(x,y,15,fill='mred' if i<2 else 'lblue',w=1.4);F.text(x,y,'Ca' if i<2 else 'Na',halo=False,size=13,ok=True)
F.arrow(200,232,200,258,w=2.6);F.text(200,272,'soft water out',bold=True)
F.text(118,99,'used resin\nholds Ca²⁺',anchor='end',color='red');F.text(118,184,'fresh resin\nholds Na⁺',anchor='end',color='blue');F.text(282,40,'Ca²⁺, Mg²⁺',anchor='start');F.text(282,250,'only Na⁺',anchor='start');F.text(282,140,'1 Ca²⁺ stays,\n2 Na⁺ leave',anchor='start')
add('2-04',2,F,'How an ion exchanger softens water','Hard water with Ca²⁺ and Mg²⁺ enters a column of resin beads above. Upper beads already hold Ca²⁺, lower ones still hold Na⁺. For one Ca²⁺ that stays, two Na⁺ leave. Below soft water comes out.')
# flame
F=Figure();F.rect(160,226,60,60,4,fill='lgrey');F.line(190,226,190,196,w=3.5)
F.path('M190 22 C222 82 238 134 230 172 C224 206 156 206 150 172 C142 134 158 82 190 22 Z',fill='lblue',w=2)
F.path('M190 50 C214 98 220 140 214 168 C208 190 172 190 166 168 C160 140 166 98 190 50 Z',fill='lred',w=1.6)
F.path('M190 132 C204 152 206 172 201 184 C198 196 182 196 179 184 C174 172 176 152 190 132 Z',fill='grey',w=1.4);F.line(190,226,190,186,w=3.5)
for y,x,t in((62,206,'outer zone: complete\ncombustion, hottest'),(116,206,'yellow zone: glowing\ncarbon, gives light, soot'),(172,196,'dark zone: wax vapour,\nnot yet burning')):F.line(x,y,248,y,w=1.4);F.text(253,y,t,anchor='start')
F.text(150,214,'wick',anchor='end');F.line(154,214,188,212,w=1.4);F.text(190,260,'candle',halo=False)
add('2-05',3,F,'The zones of a candle flame','A candle flame cut open. At the wick a dark zone with wax vapour that does not burn yet; round it the bright yellow zone with glowing carbon; outside a thin, hardly visible zone with complete combustion, the hottest.')
# benzene
from math import cos,sin,radians
F=Figure();F.tree(('hydrocarbons',[('aliphatic',['alkanes\nC–C','alkenes\nC=C','alkynes\nC≡C']),('aromatic',['with a\nbenzene ring'])])) 
add('3-08',1,F,'The family of hydrocarbons','A tree. Hydrocarbons divide into aliphatic ones, with alkanes, alkenes and alkynes, and aromatic ones, with a benzene ring.')
carry('3-08',2,'s3-chemistry-1-03',1)
F=Figure();F.barchart({'hydrogen':143,'methane':55.6,'propane':50.5,'ethanol':29.8},ylabel='Heat from 1 g (kJ)',step=40,top=160,values=True,h=200)
add('3-10',1,F,'Heat from 1 g of four fuels','Bar chart in kJ for 1 g: hydrogen 143, methane 55.6, propane 50.5, ethanol 29.8.')
# biogas plant
F=Figure();F.line(6,112,394,112,w=2.4,stroke='green')
F.path('M96 112 L96 232 L292 232 L292 112 C270 52 118 52 96 112 Z',fill='white',w=2.6);F.path('M97 142 L291 142 L291 231 L97 231 Z',fill='lgrey',stroke='none');F.line(97,142,291,142,w=1.6)
F.path('M96 112 L96 232 L292 232 L292 112 C270 52 118 52 96 112 Z',w=2.6)
F.rect(16,84,48,40,3,fill='lgrey');F.path('M46 124 L95 210 M64 112 L95 170',w=2.4);F.rect(330,120,54,44,3,fill='lgrey');F.path('M292 214 L340 164 M292 194 L330 154',w=2.4)
F.polyline([(194,67),(194,34),(300,34)],w=3);F.arrow(300,34,334,34,w=3)
F.text(364,34,'stove',bold=True);F.text(194,100,'biogas:\nCH₄ and CO₂',halo=False,bold=True);F.text(194,188,'dung, waste, water;\nbacteria, no air',halo=False)
F.text(50,62,'dung and\nwater in');F.text(348,232,'slurry out:\nfertiliser')
F.text(194,250,'closed tank in the ground')
add('3-10',2,F,'A biogas plant cut open','Dung and water enter at the left into a closed tank in the ground. Bacteria without air make biogas, methane and carbon dioxide, which collects under the dome and goes through a pipe to a stove. Slurry leaves at the right as fertiliser.')
# stand
F=Figure();F.rect(30,14,340,96,4,fill='white',sw=2.4);F.text(200,34,'POSTER: few words, one picture',bold=True);F.text(200,62,'question - test - result');F.text(200,88,'What the chemistry is good for')
F.rect(30,170,340,14,fill='lgrey');F.line(46,184,46,256,w=3);F.line(354,184,354,256,w=3)
for x in(74,100,126):F.rect(x-9,146,18,24,2,fill='lred',sw=1.4)
F.lab('beaker',202,170,k=.38,q=.6);F.lab('beaker',240,170,k=.38,q=.6);F.rect(300,140,46,30,2,fill='lgreen');F.text(323,155,'cards',halo=False,size=13)
F.text(100,128,'product');F.text(221,122,'experiment');F.text(323,128,'to take')
box(F,70,204,120,34,'speaker','lblue');box(F,210,204,120,34,'helper, safety','lblue')
F.text(200,272,'visitors stand in front; water bucket beside')
add('3-11',1,F,'Plan of a stand for the chemistry fair','A table with a poster behind it. On the table a product, two beakers for a one-minute experiment and cards to take away. A speaker and a helper for safety stand at the table, a water bucket beside it.')
F=Figure();F.table([['Career','What the chemist does there'],['pharmacist','prepares and checks medicines'],['water chemist','tests drinking water'],['food technologist','keeps food safe and tasty'],['soil scientist','tells which fertiliser is needed'],['forensic chemist','tests traces for the police'],['petroleum engineer','works with oil and gas'],['dyer','fixes colours in cloth']],widths=[1,1.5],firstcol=True)
add('3-11',2,F,'Careers that need chemistry','A table of seven careers with a task each: pharmacist, water chemist, food technologist, soil scientist, forensic chemist, petroleum engineer, dyer.')
S.save()
