import sys,math;sys.path.insert(0,'/work/ln')
from fig import *
ID='s1-foods-and-nutrition-2025-';S=Set('s1-foods-and-nutrition-2025')
def add(i,n,F,t,a):S.add(ID+i,n,F,t,a)
def T(F,x,y,s,**k):k.setdefault('size',14);F.text(x,y,s,**k)
def box(F,x,y,w,h,t,fill='lblue',**k):F.rect(x,y,w,h,r=6,fill=fill,sw=1.8);T(F,x+w/2,y+h/2,t,halo=False,**k)
def tick(F,x,y):F.polyline([(x-8,y),(x-2,y+7),(x+9,y-8)],w=3,stroke='green')
# 2-03 day test
F=Figure();X=[196,248,300,352];cols=[(0,1,1,1),(0,0,1,0),(0,0,0,0),(0,0,0,0)]
rows=[('Energy foods','pap, eba, yam',(1,1,1)),('Body-building foods','a little fish',(0,1,0)),('Protective foods','vegetables, fruits',(0,0,0)),('Fibre','beans, leaves, fruit',(0,0,0)),('Water','safe drinking water',(1,1,1))]
F.rect(6,8,388,34,fill='lgrey',sw=1.8);T(F,14,25,'Parts of the diet',anchor='start',bold=True,halo=False)
for x,t in zip((222,288,354),('morning','noon','night')):T(F,x,25,t,bold=True,halo=False)
for k,(a,b,c) in enumerate(rows):
    y=42+k*50;F.rect(6,y,388,50,fill='lred' if sum(c)<2 else 'white',sw=1.8)
    T(F,14,y+16,a,anchor='start',bold=True,halo=False);T(F,14,y+35,b,anchor='start',halo=False)
    for x,v in zip((222,288,354),c):
        if v:tick(F,x,y+25)
        else:T(F,x,y+25,'?',size=18,color='red',halo=False)
for x in(186,255,321):F.line(x,8,x,292,w=1.4)
T(F,200,310,'? = gap that must be closed')
add('2-03',1,F,'The five parts in the meals of the Abah family','A table of the five parts of the diet and three meals. Energy foods and water have a tick at all three meals, body-building foods only at noon, protective foods and fibre at no meal. A question mark shows each gap.')
# 2-04 need and plate
F=Figure()
box(F,8,8,182,44,'What the body needs','mblue',bold=True);box(F,210,8,182,44,'What reaches the plate','mgreen',bold=True)
L=['age','sex','work and sport','pregnancy, breastfeeding','state of health','climate'];R=['money','season and place','knowledge','faith and custom','time, fuel and tools','family size and sharing']
for k in range(6):box(F,8,60+k*36,182,30,L[k],'lblue');box(F,210,60+k*36,182,30,R[k],'lgreen')
F.arrow(99,276,150,304,w=2.6);F.arrow(301,276,250,304,w=2.6)
box(F,90,306,220,48,'adequate diet:\nneed and plate meet','white',bold=True)
add('2-04',1,F,'Need and plate must meet','Two columns. What the body needs: age, sex, work and sport, pregnancy and breastfeeding, state of health, climate. What reaches the plate: money, season and place, knowledge, faith and custom, time, fuel and tools, family size and sharing. Arrows from both lead to the adequate diet.')
# 2-07 pairs drawn
W='#c89464';CL='#c96f4a'
F=Figure()
T(F,106,14,'local',bold=True);T(F,296,14,'modern',bold=True)
def row(k,t):
    y=24+k*98;F.line(6,y,394,y,w=1.2,stroke='grey');T(F,200,y+49,t,bold=True)
    return y
y=row(0,'grind')
F.path(f'M50 {y+76} C48 {y+52} 90 {y+46} 158 {y+58} L160 {y+76} C130 {y+88} 70 {y+88} 50 {y+76} Z',fill='mgrey',w=2);F.ellipse(104,y+52,26,10,fill='lgrey',rot=8);T(F,104,y+26,'grinding stone')
F.path(f'M270 {y+22} L322 {y+22} L314 {y+62} L278 {y+62} Z',fill='lblue',w=2);F.rect(268,y+14,56,9,r=2,fill='mgrey',sw=1.6);F.rect(274,y+62,44,24,r=4,fill='mgrey',sw=2);F.circle(296,y+74,5,fill='white');F.line(286,y+58,306,y+54,w=2);F.line(286,y+54,306,y+58,w=2);T(F,362,y+50,'blender')
y=row(1,'pound')
F.path(f'M74 {y+36} L134 {y+36} C132 {y+66} 122 {y+70} 116 {y+74} L128 {y+90} L80 {y+90} L92 {y+74} C86 {y+70} 76 {y+66} 74 {y+36} Z',fill=W,w=2);F.ellipse(104,y+36,30,7,fill='#a87444');F.line(110,y+38,132,y+6,w=8,stroke='#8a5a38');T(F,34,y+34,'mortar\nand\npestle')
F.rect(264,y+40,64,46,r=5,fill='mgrey',sw=2);F.path(f'M272 {y+40} L280 {y+16} L312 {y+16} L320 {y+40} Z',fill='lblue',w=2);F.line(296,y+18,296,y+38,w=3);F.line(284,y+34,308,y+34,w=3);F.circle(296,y+64,6,fill='white');T(F,360,y+52,'pounding\nmachine')
y=row(2,'sift')
F.ellipse(104,y+62,44,18,fill='#ead2a0',w=2.4)
for d in range(-32,33,8):
    h=18*math.sqrt(1-(d/44)**2);F.line(104+d,y+62-h,104+d,y+62+h,w=1)
for d in(-10,0,10):
    h=44*math.sqrt(1-(d/18)**2);F.line(104-h,y+62+d,104+h,y+62+d,w=1)
T(F,104,y+22,'raffia sieve')
F.path(f'M258 {y+44} C262 {y+86} 318 {y+86} 322 {y+44} Z',fill='lgrey',w=2);F.hatch([(264,y+46),(316,y+46),(306,y+70),(274,y+70)],gap=6,deg=45);F.ellipse(290,y+44,32,7,fill='white',w=2);F.line(322,y+44,366,y+40,w=5,stroke='grey');T(F,300,y+20,'metal sieve')
y=row(3,'cool\nwater')
F.path(f'M92 {y+28} L116 {y+28} C114 {y+40} 140 {y+44} 140 {y+64} C140 {y+84} 122 {y+92} 104 {y+92} C86 {y+92} 68 {y+84} 68 {y+64} C68 {y+44} 94 {y+40} 92 {y+28} Z',fill=CL,w=2);F.ellipse(104,y+28,16,4.5,fill='#8c4a30');T(F,104,y+12,'clay water pot')
F.rect(268,y+10,52,82,r=4,fill='lblue',sw=2);F.line(268,y+36,320,y+36,w=1.8);F.line(312,y+18,312,y+30,w=3);F.line(312,y+42,312,y+60,w=3);T(F,364,y+50,'refrigerator')
add('2-07',1,F,'Local tools and their modern partners','Four rows. To grind: grinding stone and blender. To pound: mortar with pestle and pounding machine. To sift: round raffia sieve and metal sieve with handle. To cool water: clay water pot and refrigerator.')
# 2-10 ten steps
F=Figure()
st=['1 Plan','2 Read the recipe','3 Collect food\nand tools','4 Wash hands,\nclean table','5 Clean the food','6 Cut','7 Measure\nand mix','8 Cook or\nkeep cold','9 Taste, serve','10 Clear up, store']
ps=[]
for k,s in enumerate(st):
    c=k%2;r=k//2
    if r%2:c=1-c
    x=8+c*204;y=8+r*66;ps.append((x,y))
    box(F,x,y,180,48,s,{3:'mblue',7:'mred'}.get(k,'lgreen' if k>3 else 'white'),bold=k in(3,7))
for k in range(9):
    (x,y),(u,v)=ps[k],ps[k+1]
    if y==v:
        if u>x:F.arrow(x+180,y+24,u,y+24,w=2.2)
        else:F.arrow(x,y+24,u+180,y+24,w=2.2)
    else:F.arrow(x+90,y+48,x+90,v,w=2.2)
T(F,200,348,'Blue: before any food is touched.  Red: the fire comes late.')
add('2-10',1,F,'Ten steps from plan to plate','Ten boxes joined by arrows: 1 plan, 2 read the recipe, 3 collect food and tools, 4 wash hands and clean the table, 5 clean the food, 6 cut, 7 measure and mix, 8 cook or keep cold, 9 taste and serve, 10 clear up and store.')
# 3-06 bars
D={'dried fish':67,'beef':21,'chicken':20,'fresh catfish':18,'giant snail':16,'egg':13,'nono':3};assert round(180/270*100)==67
F=Figure()
for k,(a,v) in enumerate(D.items()):
    y=10+k*34;T(F,112,y+13,a,anchor='end');F.rect(120,y,v*3.5,26,fill='mblue' if k else 'mred',sw=1.6);T(F,126+v*3.5,y+13,f'{v} g',anchor='start')
F.line(120,4,120,246,w=2);T(F,210,266,'protein in 100 g, raw food, about')
add('3-06',1,F,'Protein in local animal foods','Seven bars, protein in 100 g, about: dried fish 67 g, beef 21 g, chicken 20 g, fresh catfish 18 g, giant snail 16 g, egg 13 g, nono 3 g.')
# 3-09 map
F=Figure()
F.map_nigeria(states=False,cities={'tuwo with\nmiyan taushe':(6.6,11.9),'dambu':(11.2,10.8),'pounded yam\nwith egusi':(8.2,8.0),'amala, ewedu,\ngbegiri':(3.9,7.9),'ukwa':(7.4,6.1,'e'),'edikang\nikong':(8.3,4.95,'e')})
add('3-09',1,F,'Six local dishes and where they are at home','A map of Nigeria with six points: tuwo with miyan taushe in the north-west, dambu in the north-east, pounded yam with egusi in the middle belt, amala with ewedu and gbegiri in the south-west, ukwa in the south-east, edikang ikong in the south-south.')
# 3-10 plates
F=Figure()
for cx,good in((100,0),(300,1)):
    F.circle(cx,110,86,fill='white',w=2.4);F.circle(cx,110,64,fill='none',w=1.4,stroke='grey')
F.path('M56 92 C50 50 130 40 158 74 C196 92 176 160 146 166 C120 200 60 176 50 150 C24 130 34 100 56 92 Z',fill='#e8a05a',w=1.8)
F.path('M150 150 C176 150 190 166 172 176 C160 184 146 170 150 150 Z',fill='#e8a05a',w=1.6)
for x,y in((84,90),(110,120),(96,146),(130,100),(74,122)):F.ellipse(x,y,17,8,fill='#f4d66a',rot=x%50)
F.dot(20,72);F.dot(24,80);F.ellipse(22,76,9,6,fill='#e8a05a')
with F.at(262,96,1,18):
    for k in range(4):F.ellipse(0,-30+k*20,24,9,fill='#f4d66a',w=1.6)
F.path('M296 76 C320 66 350 84 350 112 C350 142 322 152 302 142 C288 130 290 90 296 76 Z',fill='#e8a05a',w=1.8)
for x,y in((318,98),(330,112),(316,122)):F.ellipse(x,y,9,4,fill='mgreen',rot=x%60)
F.path('M268 146 C286 140 300 150 302 160 C288 168 272 162 268 146 Z',fill='mgrey',w=1.6)
T(F,100,234,'heaped, sauce on the rim',color='red');T(F,300,234,'side by side, rim clean',color='green')
T(F,206,20,'')
F.label('plantain',256,68,206,16);F.label('sauce',336,84,372,12);F.label('fresh leaf',330,112,326,212);F.label('fish',284,154,262,212)
T(F,200,260,'Both plates cost the same.',bold=True)
add('3-10',1,F,'The same food served twice','Two plates from above. On the left plantain and sauce lie in one heap and sauce runs over the rim. On the right plantain slices lie on one side, sauce with fresh leaf beside them, fish below, and the rim is clean.')
S.save()
