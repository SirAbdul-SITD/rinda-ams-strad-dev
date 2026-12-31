import sys,json;sys.path.insert(0,'/work/ln')
from fig import *
from math import sin,cos,pi
B='s1-home-management';I=B+'-2025-';S=Set(B+'-2025')
OLD=json.load(open(f'/work/ln/out/{B}.figures.json'));ON={n['id']:n for n in json.load(open(f'/work/ln/out/{B}.json'))['notes']}
def t(F,x,y,s,a='start',b=False,z=None,**k):F.text(x,y,s,anchor=a,bold=b,size=z,halo=False,**k)
def tab(note,n,rows,title,alt,**k):
    F=Figure();k.setdefault('w',386);F.table(rows,**k);S.add(I+note,n,F,title,alt)
tab('1-02',2,[['Day','Afternoon','Evening'],['Mon','Musa: water\nLami: market','cook: Father\nwash up: Lami'],['Tue','Lami: football\nMusa: washing','cook: Musa\nwash up: Father'],['Wed','Mother: clinic\nLami: iron','cook: Mother\nwash up: Musa'],['Thu','Musa: study group','cook: Lami\nthen free'],['Fri','worship; visit\nGrandmother','cook: Father\nwash up: Mother'],['Sat','all: mopping,\nyard, drains','cook: all\ntogether'],['Sun','rest, homework','family talk:\nnext plan']],'A weekly plan for one family','A table of the week of the Danjuma family with names for each task; heavy tasks are spread over the week, Thursday evening is free after supper and the next plan is made on Sunday.',widths=[.6,1.6,1.6],firstcol=True)
# needs, stairs from below
F=Figure();L=[('Body','food, water, sleep','lblue'),('Safety','roof, health, no fear','lgreen'),('Belonging','family, friends, love','lblue'),('Respect','thanks, being heard','lgreen'),('Growth','learning, own ideas','lblue')]
for i,(a,b,c) in enumerate(L):
    x=8+34*i;y=250-54*i;F.rect(x,y,392-x-6,50,fill=c);t(F,x+12,y+17,a,b=True,z=15);t(F,x+12,y+35,b)
S.add(I+'1-03',1,F,'Needs that move people','Five steps from below: body (food, water, sleep), safety (roof, health, no fear), belonging (family, friends, love), respect (thanks, being heard), growth (learning, own ideas).')
# family tree
F=Figure()
def bx(x,y,s,c,w=84):F.rect(x-w/2,y-17,w,34,r=5,fill=c);t(F,x,y,s,'middle')
def mar(x1,x2,y):F.line(x1,y-2.5,x2,y-2.5,w=1.6);F.line(x1,y+2.5,x2,y+2.5,w=1.6)
mar(162,238,40);F.line(200,42.5,200,85);F.line(158,85,330,85);F.line(158,85,158,118);F.line(330,85,330,118)
mar(100,116,135);F.line(108,137.5,108,185);F.line(60,185,158,185);F.line(60,185,60,213);F.line(158,185,158,213)
bx(120,40,'Garba','lblue');bx(280,40,'Halima','lgreen');bx(58,135,'Rakiya','lgreen');bx(158,135,'Ibrahim','lblue');bx(330,135,'Hauwa','lgreen');bx(60,230,'Musa','lblue');bx(158,230,'Amina','lgreen')
t(F,392,66,'double line: marriage','end');t(F,392,230,'children','end',True);t(F,392,175,'parents, aunt','end',True);t(F,392,12,'grandparents','end',True)
S.add(I+'1-05',1,F,'A family tree of three generations','Garba and Halima, joined by a double line, have two children, Ibrahim and Hauwa. Ibrahim and Rakiya have two children, Musa and Amina.')
o=[g for g in ON[B+'-2-03']['figures'] if g['n']==1][0];S.add(I+'1-05',2,OLD[B+'-2-03-1'],o['title'],o['alt'])
tab('1-06',1,[['Kind','Needs','How it shows'],['Physical','food, water, clothing, shelter, sleep, health care, safety','hunger, tiredness, illness'],['Social','friends, neighbours, school, worship, a place in the community','being alone, feeling useless'],['Emotional','love, being listened to, respect, privacy, praise','silence, anger, clinging, tears']],'Three kinds of family needs','A table: physical needs such as food and shelter, social needs such as friends and school, emotional needs such as love and respect, and the signs when each is missing.',widths=[1,1.8,1.4],firstcol=True,align='start')
F=Figure();F.barchart({'nuts':25,'beans':22,'fish':18,'eggs':13,'rice':7,'milk':3,'yam':2},values=True,ylabel='grams of protein in 100 g of food',h=190);t(F,200,262,'nuts: groundnuts; beans and rice: dry, not cooked','middle')
S.add(I+'2-01',1,F,'Protein in 100 g of some foods','Bars: groundnuts 25 g, dry beans 22 g, fish 18 g, eggs 13 g, dry rice 7 g, milk 3 g, yam 2 g.')
tab('2-02',1,[['Who','Needs most','Good on the plate'],['0 to 6 months','breast milk only','nothing else, no water'],['6 months to 2 years','energy, protein, iron in small meals','breast milk; thick pap with groundnut paste, soft egg, mashed fruit'],['Children','protein, calcium','three meals, healthy snacks'],['Adolescents','energy, protein, calcium, iron','large helpings, beans, greens, small fish, milk'],['Adults','as much as their work needs','less fat, salt, sugar'],['Pregnant and nursing','iron, folic acid, protein, calcium','greens, beans, fish, fruit, more to drink'],['Older people','protein, fibre, water','soft food, little salt'],['Sick people','water, light food','small meals often']],'Who needs what','A table of eight groups from babies to sick people with what each needs most and good foods for the plate.',widths=[1.05,1.3,1.6],firstcol=True,align='start')
F=Figure();F.circle(200,130,112,fill='white');F.sector(200,130,92,90,270,fill='lgreen');F.sector(200,130,92,0,90,fill='lred');F.sector(200,130,92,270,360,fill='lblue')
t(F,155,122,'vegetables\nand fruit','middle',True);t(F,237,95,'protein','middle',True);t(F,238,160,'staple','middle',True);F.circle(353,60,22,fill='lblue');t(F,353,96,'water','middle')
t(F,200,262,'ugu, okro, tomato, pawpaw  |  beans, fish, egg  |  yam, rice, eba','middle',z=13)
S.add(I+'2-03',1,F,'The family plate','A round plate: the left half is vegetables and fruit, one quarter protein food, one quarter staple; a cup of water stands beside it.')
tab('2-03',2,[['','Monday','Tuesday','Wednesday'],['Morning','pap,\nboiled egg','boiled yam, ugu sauce with egg','pap,\nakara'],['Noon','rice, tomato stew, fish','beans and rice mixed','yam, vegetable sauce with fish'],['Evening','beans porridge with ugu','yam pottage with fish and spinach','jollof rice with beans and carrots'],['Fruit','oranges','pawpaw','bananas']],'A menu for three days','A table of morning, noon and evening meals and a fruit for Monday, Tuesday and Wednesday; every day has a protein food, vegetables and a fruit.',widths=[.85,1.2,1.3,1.3],firstcol=True)
# table setting, seen from above
F=Figure();F.rect(20,20,360,215,r=8,fill='lgrey');F.circle(200,140,62,fill='white');F.circle(200,140,42,w=1.2)
F.rect(116,82,7,112,r=3,fill='white');[F.line(112+5*i,82,112+5*i,60,w=1.8) for i in range(4)];F.path('M112 82 L127 82')
F.path('M277 60 Q290 62 288 118 L277 118 Z',fill='white');F.rect(277,118,7,76,r=2,fill='white');F.ellipse(308,75,8,16,fill='white');F.rect(305,91,6,103,r=2,fill='white')
F.circle(66,72,28,fill='white');F.circle(66,72,18,w=1.2);F.circle(262,44,17,fill='lblue');F.circle(345,58,21,fill='white');F.circle(345,58,15,fill='mred',w=1.2);F.path('M364 50 Q378 50 376 60 Q374 68 364 66')
F.circle(66,170,30,fill='white');F.circle(66,170,22,fill='lblue',w=1.2)
F.label('bowl for soup',66,95,66,118);F.label('dinner plate',200,190,200,222);F.label('fork',119,190,135,213);F.label('knife',281,190,268,213);F.label('spoon',308,190,322,213);F.label('glass',262,29,262,8);F.label('cup',345,38,345,8);F.label('hand water',66,198,66,222)
S.add(I+'2-04',1,F,'Table ware for one person, seen from above','Dinner plate in the middle, fork on the left, knife and spoon on the right, glass and cup above on the right, a bowl for soup above on the left and a bowl of hand water below it.')
# cuts
F=Figure()
def bg(x,y,s,d):F.rect(x-90,y-52,180,104,r=8);t(F,x,y+66,s,'middle',True);t(F,x,y+83,d,'middle')
bg(98,58,'Slice','flat pieces')
for i in range(4):F.ellipse(48+33*i,58,13,30,fill='lgreen');F.path(f'M{48+33*i} 28 L{56+33*i} 28 Q{70+33*i} 58 {56+33*i} 88 L{48+33*i} 88',w=1.4)
bg(302,58,'Dice','small equal cubes')
for i,(x,y) in enumerate([(235,45),(275,35),(315,48),(350,34),(250,82),(292,78),(338,80)]):
    F.rect(x-9,y-6,18,18,fill='lred',w=1) if 0 else F.polygon([(x-9,y-6),(x+9,y-6),(x+9,y+12),(x-9,y+12)],fill='lred');F.polyline([(x-9,y-6),(x-3,y-13),(x+15,y-13),(x+9,y-6)]);F.polyline([(x+15,y-13),(x+15,y+5),(x+9,y+12)])
bg(98,218,'Shred','long thin strips')
for i in range(8):F.curve([(24,180+11*i),(60,175+11*i),(105,184+11*i),(168,178+11*i)],stroke='green',w=5)
bg(302,218,'Chop','small uneven pieces')
import random;R=random.Random(4)
for i in range(18):
    x=236+26*(i%6)+R.uniform(-6,6);y=190+27*(i//6)+R.uniform(-6,6);F.polygon([(x+R.uniform(5,10)*cos(a),y+R.uniform(4,8)*sin(a)) for a in(0,1.6,3,4.6)],fill='lgreen',w=1.4)
S.add(I+'2-05',1,F,'Four ways to cut food','Four pictures: slices are flat pieces, dice are small equal cubes, shreds are long thin strips, chopped pieces are small and uneven.')
tab('2-06',1,[['Question','Look at','Example'],['Who?','age, size, skin, movement, faith','baby: soft, wide, washable'],['What for?','school, work, worship, feast, sleep','farm: boots, long sleeves'],['Which weather?','heat, rain, harmattan','heat: light cotton, loose'],['Which care?','washing, ironing, colour, price','travel: few creases, dries fast']],'Four questions before choosing clothes','A table with the questions who, what for, which weather and which care, what to look at for each, and an example.',widths=[1.1,1.6,1.7],firstcol=True,align='start')
F=Figure()
def leg(x,y,h,two=False):
    F.path(f'M{x} {y} L{x+62} {y} L{x+58} {y+h} L{x+8} {y+h} Z',fill='lblue');F.line(x,y+12,x+61,y+12,w=1.4)
leg(20,30,210);F.line(46,60,44,238,dash=True,w=1.3);F.arrow(98,215,98,70);t(F,56,262,'1','middle',True,18);t(F,60,292,'crease on crease,\nlegs together','middle')
F.path('M160 30 L222 30 L220 135 L166 135 Z',fill='lblue');F.line(160,42,222,42,w=1.4);F.path('M163 58 L218 58 L219 135 L166 135 Z',fill='lgreen');F.arrow(240,122,240,84);t(F,191,262,'2','middle',True,18);t(F,195,292,'hems up to\nthe waist','middle')
F.rect(300,72,62,62,r=6,fill='lgreen');F.line(300,119,362,119,w=1.3);F.line(300,127,362,127,w=1.3);t(F,331,262,'3','middle',True,18);t(F,331,292,'fold once more,\nlay flat','middle')
S.add(I+'2-06',2,F,'Folding trousers in three steps','Step 1: the trousers lie flat, crease on crease, legs together. Step 2: the hems are folded up to the waist. Step 3: folded once more into a small flat packet.')
F=Figure();F.tree(('Textile fibres',[('Natural',[('from plants',['cotton','linen','raffia']),('from animals',['wool','silk'])]),('Man-made',[('from plant matter',['rayon']),('from oil',['nylon','polyester','acrylic'])])])) if 0 else F.table([['Natural','','Man-made',''],['from plants','from animals','from plant matter','from oil'],['cotton\nlinen\nraffia','wool\nsilk','rayon (viscose)','polyester\nnylon\nacrylic']],w=386,widths=[1,1,1.1,1])
S.add(I+'2-07',1,F,'Kinds of textile fibres','A table: natural fibres from plants are cotton, linen and raffia, from animals wool and silk; man-made fibres from plant matter: rayon; from oil: polyester, nylon and acrylic.')
# leaf print
F=Figure()
def leaf(x,y,k=1,fill='lgreen',rot=0):
    with F.at(x,y,k,rot):
        F.path('M0 34 C-26 18 -22 -16 0 -34 C22 -16 26 18 0 34 Z',fill=fill);F.line(0,46,0,-30,w=1.5)
        for q in(-14,0,14):F.line(0,q+8,-13,q-3,w=1.2);F.line(0,q+8,13,q-3,w=1.2)
def cell(i,s):
    x=68+132*(i%3);y=66+178*(i//3);F.rect(x-58,y-56,116,112,r=6);F.circle(x-46,y-44,11,fill='lblue');t(F,x-46,y-44,str(i+1),'middle',True);t(F,x,y+76,s,'middle');return x,y
x,y=cell(0,'iron the\nwashed cloth');F.rect(x-42,y-10,84,50,fill='white');F.path(f'M{x-22} {y+8} Q{x-18} {y-18} {x+24} {y-18} L{x+30} {y+8} Z',fill='lgrey');F.path(f'M{x-8} {y-18} Q{x-4} {y-34} {x+10} {y-32} Q{x+20} {y-30} {x+20} {y-18}')
x,y=cell(1,'plan the\nplaces');F.rect(x-30,y-40,72,84,fill='white');[F.circle(x+6+17*a,y+2+20*b,5,dash='3 3',w=1.4) for a in(-1,1) for b in(-1,1)]
x,y=cell(2,'dab paint on\nthe veined side');leaf(x,y+2);F.rect(x+20,y-34,26,20,r=5,fill='mred')
x,y=cell(3,'lay down, cover,\npress');F.rect(x-46,y+10,92,8,fill='white');F.rect(x-30,y+3,60,5,fill='lgreen');F.rect(x-36,y-6,72,7,fill='lgrey');F.arrow(x,y-42,x,y-10);t(F,x+30,y-28,'palm','middle');t(F,x,y+33,'cloth','middle')
x,y=cell(4,'lift off,\ndry flat');F.rect(x-32,y-40,80,84,fill='white');[leaf(x+8+18*a,y+2+21*b,.4,'mred') for a in(-1,1) for b in(-1,1)]
x,y=cell(5,'iron on the\nwrong side');F.rect(x-46,y+18,92,14,fill='white');F.path(f'M{x-26} {y+16} Q{x-22} {y-12} {x+22} {y-12} L{x+30} {y+16} Z',fill='lgrey');F.path(f'M{x-10} {y-12} Q{x-6} {y-30} {x+8} {y-28} Q{x+18} {y-26} {x+18} {y-12}')
S.add(I+'2-07',2,F,'Printing with a leaf','Six pictures: iron the washed cloth, plan the places, dab paint on the veined side of the leaf, lay it down, cover and press, lift it off and dry the cloth flat, iron it on the wrong side.')
tab('2-08',1,[['Craft','Tools','What happens','What it gives'],['Knitting','two pins, yarn','loops through loops','stretches: caps, socks'],['Crochet','one hook, yarn','one loop after another','firm or lacy: mats, bags'],['Embroidery','needle, thread, cloth','stitches decorate','caps, kaftans, table cloths'],['Sewing','needle or machine, thread','stitches join pieces','clothes, curtains, bags']],'Four needle crafts compared','A table of knitting, crochet, embroidery and sewing with tools, what happens and what it gives.',widths=[1.15,1.1,1.1,1.25],firstcol=True)
# flower
F=Figure();cx,cy=110,70
def pet(cx,cy,a,L=32,w=13,c='red',tick=True):
    with F.at(cx,cy,1,a):
        F.path(f'M3 0 C{L*.4} {-w} {L} {-w*.9} {L} 0 C{L} {w*.9} {L*.4} {w} 3 0',stroke=c,w=2.2)
        if tick:F.line(L-3,0,L+7,0,stroke=c,w=2.4)
for i in range(5):pet(cx,cy,90+72*i)
F.circle(cx,cy,2.5,fill='ink')
P=[(110,112),(113,150),(106,190),(110,250)]
F.curve(P,stroke='green',w=1,dash='3 4')
Q=[(110+4*sin((y-112)/22),y) for y in range(114,250,13)]
for a,b in zip(Q,Q[1:]):F.line(a[0]-2.5,a[1]-3,b[0]+2.5,b[1]+3,stroke='green',w=3)
pet(112,170,35,50,16,'green');pet(108,205,150,50,16,'green')
F.dim((30,114),(30,250),'stalk 6 cm',off=0) if 0 else None
F.arrow(40,182,40,114,both=False);F.arrow(40,182,40,250);t(F,34,264,'6 cm','middle')
t(F,300,16,'Stem stitch','middle',True)
F.line(215,58,390,58,dash='3 4',w=1,stroke='grey')
for i in range(4):F.line(224+30*i,63,272+30*i,53,stroke='green',w=3.2)
F.dot(224,63);t(F,216,82,'start');F.arrow(300,92,348,92);t(F,322,106,'work this way','middle')
t(F,300,146,'Detached chain stitch','middle',True)
with F.at(236,200,2.2,0):F.path('M0 0 C12 -13 42 -12 42 0 C42 12 12 13 0 0',stroke='red',w=2.6);F.line(38,0,50,0,stroke='red',w=2.8)
F.dot(236,200);F.label('come up and go in\nat the same hole',236,200,250,250);F.label('small stitch\nholds the loop',345,200,350,163) if 0 else F.label('holding stitch',338,200,345,168)
S.add(I+'2-08',2,F,'A flower in two stitches','Left a flower with five petals, a stalk of 6 cm and two leaves. Right the two stitches: slanting stem stitches along a line, and a loop held by a small stitch at the tip.')
# weaves
F=Figure()
def weave(x0,y0,f,name,sub):
    n=8;s=20
    for i in range(n):F.rect(x0+i*s+1.5,y0-10,s-3,n*s+20,fill='mblue',sw=1)
    for j in range(n):
        F.rect(x0-10,y0+j*s+1.5,n*s+20,s-3,fill='white',sw=1)
        for i in range(n):
            if not f(i,j):F.rect(x0+i*s+1.5,y0+j*s-1.5,s-3,s+3,fill='mblue',sw=1)
    t(F,x0+n*s/2,y0+n*s+30,name,'middle',True);t(F,x0+n*s/2,y0+n*s+48,sub,'middle')
weave(20,24,lambda i,j:(i+j)%2==0,'Plain weave','over 1, under 1');weave(220,24,lambda i,j:(i-j)%4<2,'Twill','over 2, under 2, one on')
t(F,200,262,'dark: warp (lengthwise)   white: weft (crosswise)','middle')
S.add(I+'2-09',1,F,'Plain weave and twill','Two woven samples of eight dark warp strips and eight white weft strips. In plain weave dark and white change like a chess board; in twill two and two change and form slanting lines.')
tab('2-09',2,[['Problem','Likely cause','Remedy'],['Upper thread breaks','too tight; wrongly threaded; poor thread','loosen a little; thread again'],['Needle breaks','bent; loose; cloth is pulled','new needle, screw firm; guide only'],['Stitches jump','needle blunt, wrong size or not pushed up','new needle of the right size'],['Loops below','no upper tension; thread beside the disc','lift the foot, thread again'],['Cloth does not move','feed down or full of lint; stitch length 0','raise feed, brush clean, set length'],['Heavy and noisy','lint, no oil, thread caught','clean; one drop of oil as the maker says']],'Six machine problems and their remedies','A table of six problems of the sewing machine, each with the likely cause and the remedy.',widths=[1.1,1.5,1.5],firstcol=True,align='start')
# houses
F=Figure()
def cap(x,y,s):t(F,x,y,s,'middle',True)
def door(x,y,w=16,h=30):F.rect(x-w/2,y-h,w,h,fill='mgrey',sw=1.5)
def win(x,y,w=15,h=14):F.rect(x-w/2,y-h/2,w,h,fill='lblue',sw=1.4)
g=112;F.line(8,g,392,g,w=1.4)
F.rect(30,72,44,40,fill='lred');F.polygon([(22,72),(82,72),(52,28)],fill='mgrey');door(52,g,13,26);F.rect(98,80,36,32,fill='lred');F.polygon([(91,80),(141,80),(116,46)],fill='mgrey');door(116,g,11,22);cap(80,130,'earth houses\nin a compound')
F.rect(160,74,84,38,fill='lgrey');F.polygon([(150,74),(254,74),(232,48),(172,48)],fill='mred');door(202,g,15,29);win(179,92);win(226,92);cap(202,130,'bungalow')
F.rect(290,38,76,74,fill='lgrey');F.polygon([(281,38),(375,38),(355,14),(301,14)],fill='mred');F.line(290,75,366,75);door(328,g,15,28);[win(a,b) for a,b in((305,55),(328,55),(351,55),(305,94),(351,94))];cap(328,130,'storey building')
g=290;F.line(8,g,250,g,w=1.4)
F.rect(28,166,96,124,fill='lgrey');[F.line(28,197+31*i,124,197+31*i,w=1.5) for i in range(3)];[win(x,182+31*i,13,13) for i in range(4) for x in(44,64,88,108) if not(i==3 and 60<x<90)];door(76,g,18,26);cap(76,308,'block of flats')
F.rect(142,244,104,46,fill='lred');F.polygon([(136,244),(252,244),(246,226),(142,226)],fill='mgrey');[door(160+34*i,g,13,28) for i in range(3)];[win(x,262,8,10) for x in(177,211)];cap(196,308,'rooms with a\nshared yard')
F.rect(290,214,74,38,fill='lred');F.polygon([(280,214),(374,214),(327,180)],fill='mgrey');door(318,252,13,26);win(345,232,13,12);[F.line(x,252,x,296,w=3) for x in(296,327,358)];F.line(306,252,300,288);F.line(314,252,308,288);[F.line(306-1.6*k,260+9*k,314-1.6*k,260+9*k,w=1.4) for k in range(3)]
for y in(284,294):F.curve([(264+16*i,y+(3 if i%2 else -3)) for i in range(9)],stroke='blue',w=1.8)
cap(327,316,'house on stilts')
S.add(I+'3-01',1,F,'Six types of houses','Earth houses with thatched roofs in a compound, a bungalow, a storey building, a block of flats, rooms in a row with a shared yard, and a house on stilts above the water.')
# room plan: 3 m x 4 m, 1 m = 84 units
F=Figure();k=84;x0,y0=32,36;W,H=4*k,3*k
F.rect(x0,y0,W,H,sw=5)
F.rect(x0+3,y0+3,2*k,1.4*k,fill='lblue');F.rect(x0+7,y0+12,36,1.4*k-18,r=6,fill='white',sw=1.4);t(F,x0+k+20,y0+.7*k,'bed\n2 m × 1.4 m','middle')
F.line(x0+2.45*k,y0,x0+3.65*k,y0,stroke='white',w=5);F.line(x0+2.45*k,y0-2,x0+3.65*k,y0-2,w=1.4);F.line(x0+2.45*k,y0+2,x0+3.65*k,y0+2,w=1.4);t(F,x0+3.05*k,y0-14,'window','middle')
F.rect(x0+2.55*k,y0+4,k,.6*k,fill='lgreen');t(F,x0+3.05*k,y0+4+.3*k,'table\n1 m × 60 cm','middle',z=13)
F.rect(x0+2.8*k,y0+.72*k,.5*k,.5*k,r=4,fill='lgrey');t(F,x0+3.05*k,y0+.97*k,'chair','middle')
F.rect(x0+3,y0+H-.4*k-3,k,.4*k,fill='lgreen');t(F,x0+.5*k,y0+H-.2*k-3,'shelf','middle')
F.line(x0+2.6*k,y0+H,x0+3.5*k,y0+H,stroke='white',w=6);F.path(f'M{x0+2.6*k} {y0+H} L{x0+2.6*k} {y0+H-.9*k} Q{x0+3.4*k} {y0+H-.85*k} {x0+3.5*k} {y0+H}',w=1.6);t(F,x0+3.05*k,y0+H+14,'door','middle')
F.dim((x0+2*k+3,y0+1.72*k),(x0+4*k,y0+1.72*k),'',off=0) if 0 else None
t(F,x0+1.55*k,y0+2.15*k,'free way,\nmore than 60 cm','middle');F.dim((x0,y0+H),(x0+2.4*k,y0+H),'',off=16) if 0 else None
t(F,x0+1*k,y0+H+14,'4 m','middle',True);t(F,14,y0+H/2,'3 m','middle',True,rot=90)
S.add(I+'3-03',1,F,'Plan of a room, 3 m by 4 m','Plan from above: the bed stands along the wall in one corner, table and chair under the window, a shelf at the other wall, the door is free and a way of more than 60 cm leads through the room.')
tab('3-04',1,[['Problem','Answer'],['little money to start','begin small; save; join a savings group or cooperative'],['no steady light','work by daylight; share a generator or solar panel'],['bad roads, dear transport','sell near home; carry goods together'],['little training','learn with a good craftsperson; short courses'],['money and goods mixed with the home','two purses, a record book'],['many sellers of the same thing','be better in one point: clean, quick, friendly']],'Problems of small businesses and answers','A table of six problems of entrepreneurs in Nigeria, such as little money, no steady light and bad roads, each with a practical answer.',widths=[1.2,1.8],align='start')
F=Figure();F.rect(20,40,360,34,r=4,fill='lblue');t(F,200,57,'my small textile business','middle',True,16)
for i,s in enumerate(['skill','customers','money','place','tools and materials','time and rules']):
    x=50+60*i;F.rect(x-8,74,16,170,fill='lgreen');F.text(x+20,159,s,rot=90,bold=True)
F.line(10,244,390,244,w=2.5)
S.add(I+'3-05',1,F,'Six feet under one table','A table called my small textile business stands on six feet: skill, customers, money, place, tools and materials, time and rules.')
tab('3-07',1,[['Skill','At home','In a business'],['seeing chances','fruit is cheap today','children wait alone after school'],['creative thinking','old towel, new cloths','a bag from a flour sack'],['planning','a rota','orders by date'],['money skills','a budget','cost, price, record'],['communication','family talk','listen, explain, bargain'],['leading, teamwork','share tasks','each does what he does best'],['solving problems','no water today','light fails: iron in the morning'],['small, counted risk','a new recipe','five pieces first, not fifty']],'Eight enterprise skills','A table of eight skills, from seeing chances to taking a small counted risk, with an example at home and one in a business.',widths=[1.2,1.1,1.6],firstcol=True,align='start')
r=[('Mon','balance','','',5000),('Mon','curtains, deposit',9000,'',0),('Tue','cloth','',6500,0),('Wed','two pillow cases',4400,'',0),('Thu','thread','',900,0),('Fri','wage of the owner','',3000,0)];b=5000;R=[['Day','What','In (₦)','Out (₦)','Balance (₦)'],['Mon','brought forward','','','5,000']]
for d,w_,i_,o_,_ in r[1:]:b+=(i_ or 0)-(o_ or 0);R.append([d,w_,f'{i_:,}' if i_ else '',f'{o_:,}' if o_ else '',f'{b:,}'])
assert b==8000
tab('3-08',1,R,'A cash record for one week','A cash record: 5,000 naira brought forward; in 9,000 and 4,400; out 6,500, 900 and 3,000; balance on Friday 8,000 naira.',widths=[.7,1.8,1,1,1.2])
tab('3-09',1,[['I have the right to','so it is my duty to'],['basic needs','use water, light and food without waste'],['safety','follow instructions; report dangerous goods'],['information','ask and read the label'],['choose','compare before I buy'],['be heard','speak politely and tell the truth'],['redress (repair, exchange, money back)','keep the receipt; complain soon'],['consumer education','learn and teach others'],['a healthy environment','keep it clean; choose what lasts']],'Eight rights, eight duties','A table of eight consumer rights, such as safety, information and redress, each with the matching duty.',widths=[1.3,1.7],align='start')
tab('3-10',1,[['Source','Speaks for','Trust it how far?'],['label, manual','the maker','facts yes; praise no'],['seller','the shop','ask, then compare'],['friends','themselves','honest, one case only'],['advertisement','the maker','good side only'],['news','the public','good, if not a paid advert'],['internet','anybody','look who writes'],['experts','their trade','good in their own field'],['public agency','the public','best for safety']],'Who speaks, and how far to trust','A table of eight sources of consumer information, whom each speaks for and how far it can be trusted.',widths=[1.1,1.1,1.6],firstcol=True,align='start')
F=Figure();F.cycle(['1 name the\nproblem','2 look for\ncauses','3 collect\nways','4 choose','5 try, look\nback'],title='Solving a\nproblem')
S.add(I+'3-11',1,F,'Five steps to solve a problem','A ring of five steps: name the problem, look for causes, collect ways, choose, try and look back; then it can begin again.')
S.save()
