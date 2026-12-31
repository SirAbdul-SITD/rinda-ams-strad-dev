import sys;sys.path.insert(0,'/work/ln')
from fig import *
S=Set('s2-government-2025')
def add(i,n,F,t,a):S.add('s2-government-2025-'+i,n,F,t,a)
def B(F,x,y,t,w=118,h=44,f='lblue',b=False,size=14):F.rect(x-w/2,y-h/2,w,h,r=6,fill=f);F.text(x,y,t,halo=False,bold=b,size=size)
for i in('3-05','3-06','3-07','3-08','3-09','3-10','3-11'):S.remove('s2-government-2025-'+i,1)
# 1-09 fig 1: one to many, all to all
F=Figure();F.text(95,12,'RADIO',bold=True);F.text(305,12,'SOCIAL MEDIA',bold=True)
for j in range(5):
    x,y=pol(95,120,74,90+72*j);a,b=pol(95,120,30,90+72*j);c,d=pol(95,120,60,90+72*j);F.arrow(a,b,c,d,w=2.4,size=8);F.circle(x,y,13,fill='lgrey')
F.circle(95,120,28,fill='lred');F.text(95,120,'sender',halo=False,size=13)
P=[pol(305,120,74,90+60*j) for j in range(6)]
for i in range(6):
    for j in range(i):
        p,q=mid(P[i],P[j],15/dist(P[i],P[j])),mid(P[j],P[i],15/dist(P[i],P[j]));F.line(*p,*q,w=1.6,stroke='blue')
for x,y in P:F.circle(x,y,13,fill='lblue')
F.line(200,4,200,250,stroke='grey',dash=True,w=1.4)
F.text(95,226,'one speaks,\nmany listen');F.text(305,226,'everybody sends\nand receives')
add('1-09',1,F,'One to many, or all to all','Left, radio: one sender in the middle, arrows go out to five listeners. Right, social media: six users in a ring, each joined to every other one.')
# 1-09 fig 2
v=[1,6,31,156,781];assert v==[sum(5**k for k in range(n+1)) for n in range(5)] and 5+25+125==155
F=Figure();m=170
F.line(40,196,372,196,w=2)
for i,t in enumerate(v):
    x=70+i*66;h=max(1.2,t/781*m);F.rect(x-20,196-h,40,h,fill='lred');F.text(x,196-h-11,str(t),bold=True);F.text(x,211,['start','round 1','round 2','round 3','round 4'][i],size=13)
F.text(150,36,'persons who know the message,\neach sends it to 5 new ones')
add('1-09',2,F,'How a rumour grows','A bar chart. At the start 1 person knows the message, after round 1 there are 6, after round 2 31, after round 3 156 and after round 4 781.')
# 3-05
F=Figure();B(F,200,24,'CONSTITUTION: gives power to both',280,36,'lgreen',True)
B(F,80,112,'FEDERAL\nGOVERNMENT\ndefence, currency',140,64,'lblue');B(F,320,112,'STATE\nGOVERNMENT\nchiefs, markets',140,64,'lred')
F.arrow(130,43,96,78,w=2.6);F.arrow(270,43,304,78,w=2.6);F.line(152,112,248,112,dash=True,w=2);F.text(200,97,'side by side');F.text(200,130,'both: farming,\neducation')
B(F,200,226,'CITIZEN',120,38,'white',True);F.arrow(98,146,160,205,w=2.6);F.arrow(302,146,240,205,w=2.6)
F.text(84,186,'laws, taxes,\nservices');F.text(318,186,'laws, taxes,\nservices')
add('3-05',1,F,'One citizen, two governments','The Constitution stands at the top and gives power to the federal and the state government, which stand side by side. Arrows from both lead to the citizen: laws, taxes and services.')
# 3-06
d=300*.13;r=600-d;s=[r*x for x in(.5268,.2672,.206)];assert d==39 and [round(x,1) for x in s]==[295.5,149.9,115.6] and round(400-13,1)*.206<79.73 and round(387*.206,1)==79.7
assert [round(774*x,1) for x in(.5268,.2672,.206)]==[407.7,206.8,159.4]
F=Figure();B(F,200,24,'FEDERATION ACCOUNT: ₦600 billion',290,36,'lgreen',True)
B(F,70,106,'Derivation\n13% of 300\n= ₦39 billion',124,62,'lred');B(F,262,106,'Rest: 600 − 39\n= ₦561 billion',150,50,'white',True)
F.arrow(110,43,84,73,w=2.6);F.arrow(240,43,254,79,w=2.6);F.text(70,157,'to the states where\nthe oil comes from',size=13)
for x,t in((70,'Federal\n52.68%\n₦295.5 billion'),(200,'36 states\n26.72%\n₦149.9 billion'),(330,'Local councils\n20.60%\n₦115.6 billion')):B(F,x,232,t,122,62,'lblue')
for a,b in((214,106),(262,206),(300,324)):F.arrow(a,132,b,200,w=2.6)
add('3-06',1,F,'The way of the money in an invented month','From the Federation Account of 600 billion naira 39 billion go first as derivation to the oil states. The rest, 561 billion, is divided: federal government 295.5, states 149.9 and local councils 115.6 billion.')
# 3-07: family tree of the East
F=Figure();X=[36,115,198,282,364];R=lambda k:44+k*36;f=['lgreen','lred','lblue','lblue','lblue']
for x,t in zip(X,('1960','1967','1976','1991','1996')):F.text(x,10,t,bold=True)
N=[[('Eastern\nRegion',4)],[('East-\nCentral',2),('South-\nEastern',5.5),('Rivers',7.5)],[('Anambra',.5),('Imo',3.5),('Cross\nRiver',5.5),('Rivers',7.5)],
 [('Anambra',0),('Enugu',1),('Abia',3),('Imo',4),('Cross River',5),('Akwa Ibom',6),('Rivers',7.5)],[('Anambra',0),('Enugu',1),('Ebonyi',2),('Abia',3),('Imo',4),('Cross River',5),('Akwa Ibom',6),('Rivers',7),('Bayelsa',8)]]
L=[{0:(0,1,2)},{0:(0,1),1:(2,),2:(3,)},{0:(0,1),1:(2,3),2:(4,5),3:(6,)},{0:(0,),1:(1,2),2:(2,3),3:(4,),4:(5,),5:(6,),6:(7,8)}]
W=[62,66,64,74,72]
for c,l in enumerate(L):
    for i,js in l.items():
        for j in js:F.line(X[c]+W[c]/2,R(N[c][i][1]),X[c+1]-W[c+1]/2,R(N[c+1][j][1]),w=2)
for c,col_ in enumerate(N):
    for t,k in col_:B(F,X[c],R(k),t,W[c],36 if '\n' in t else 27,f[c],size=13)
F.text(200,R(8)+34,'Akwa Ibom was created in 1987, the other new states of\nthe fourth column in 1991.',size=13)
assert [len(c) for c in N]==[1,3,4,7,9]
add('3-07',1,F,'Family tree of one region: from the East of 1960 to nine states','A tree from left to right. 1960 Eastern Region. 1967 East-Central, South-Eastern, Rivers. 1976 Anambra, Imo, Cross River, Rivers. 1991 Anambra, Enugu, Abia, Imo, Cross River, Akwa Ibom (from 1987), Rivers. 1996 also Ebonyi, from Enugu and Abia, and Bayelsa, from Rivers.')
# 3-08 time line
F=Figure();E=[('Jan 1966','coup; First Republic ends'),('July 1966','second coup; killings and flight'),('Jan 1967','agreement of Aburi, read in two ways'),('27 May 1967','twelve states created'),('30 May 1967','East proclaims Biafra'),('July 1967','war begins'),('Jan 1970','war ends: "no victor, no vanquished"')]
F.line(112,20,112,20+6*38,w=4,stroke='grey')
for i,(a,b) in enumerate(E):y=20+i*38;F.dot(112,y,r=6);F.text(98,y,a,anchor='end',bold=True);F.text(126,y,b,anchor='start')
add('3-08',1,F,'The way into the civil war and out of it','A time line from top to bottom: January 1966 coup; July 1966 second coup, killings and flight; January 1967 agreement of Aburi; 27 May 1967 twelve states; 30 May 1967 Biafra proclaimed; July 1967 war begins; January 1970 war ends.')
# 3-09 table
assert 134+89+73+16==312 and 47+31==78 and 62+31==93 and 62+47==109
F=Figure();F.table([['Party','Year','Best known leader','Main support'],['NNDP','1923','Herbert Macaulay','Lagos'],['NYM','1934','Ernest Ikoli and others','educated youth in towns'],['NCNC','1944','Nnamdi Azikiwe','unions; later mostly the East'],['NEPU','1950','Aminu Kano','common people of the North'],['AG','1951','Obafemi Awolowo','the West'],['NPC','1951','Ahmadu Bello','emirs and officials of the North']],w=396,widths=[.7,.6,1.35,1.5],firstcol=True,size=13)
add('3-09',1,F,'Six early parties','A table with year, best known leader and main support. NNDP 1923 Macaulay, Lagos. NYM 1934 Ikoli and others, youth in towns. NCNC 1944 Azikiwe, unions, later the East. NEPU 1950 Aminu Kano, common people of the North. AG 1951 Awolowo, the West. NPC 1951 Ahmadu Bello, emirs and officials.')
# 3-10 roots
F=Figure();F.text(80,10,'First Republic',bold=True);F.text(310,10,'Second Republic',bold=True)
for i,(a,b) in enumerate((('NPC','NPN: Shagari'),('Action Group','UPN: Awolowo'),('NCNC','NPP: Azikiwe'),('','GNPP: Waziri Ibrahim'),('NEPU','PRP: Aminu Kano'),('','NAP: Braithwaite, 1982'))):
    y=42+i*46
    if a:B(F,80,y,a,124,32,'lred');F.arrow(144,y,216,y,w=2.4)
    B(F,310,y,b,180,32,'lblue')
F.arrow(280,152,280,163,w=2,size=6);F.text(292,157,'split off',anchor='start',size=13);F.text(150,180,'new',size=14);F.text(150,272,'new',size=14)
F.text(200,316,'The arrows show leaders and strongholds; every party\nof 1979 also had members from other groups.',size=13)
add('3-10',1,F,'Old roots, new names','Arrows from parties of the First to parties of the Second Republic: NPC to NPN, Action Group to UPN, NCNC to NPP, NEPU to PRP. The GNPP split off from the NPP; the NAP of 1982 was new.')
# 3-11 life of a party
F=Figure()
for x,y,t,c in((68,34,'1. Citizens\nwith a shared aim','white'),(200,34,'2. Registration\nby INEC','lgreen'),(332,34,'3. Members,\noffices, register','lblue'),(332,120,'4. Primary\nor consensus','lblue'),(200,120,'5. Campaign\nwith a programme','lblue'),(68,120,'6. Election','lgreen'),(68,206,'7. Government\nor opposition','lblue'),(200,206,'8. Accounts,\ncongress, next plan','lblue'),(332,206,'Too few votes and\nseats: may be\nremoved','lred')):B(F,x,y,t,118,54,c,size=13)
for a,b,c,d in((128,34,140,34),(260,34,272,34),(332,62,332,92),(272,120,260,120),(140,120,128,120),(68,148,68,178),(128,206,140,206)):F.arrow(a,b,c,d,w=2.4,size=7)
F.polyline([(100,148),(100,163),(332,163)],w=1.8,dash=True);F.arrow(332,163,332,178,w=1.8,size=7)
add('3-11',1,F,'The life of a party','Eight boxes joined by arrows: citizens with a shared aim, registration by INEC, members, offices and register, primary or consensus, campaign, election, government or opposition, accounts, congress and next plan. A broken arrow leads from the election to: too few votes and seats, may be removed.')
S.save()
