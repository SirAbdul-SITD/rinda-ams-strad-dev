import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025','/work/ln/tmp/p4-french']
from fk import *
from f25 import bubble
S=Set('s2-french-2025');N='s2-french-2025'
def fig(w,F,t,a,n=1):S.add(f'{N}-{w}',n,F,fr(t),fr(a))
def L(F,x,y,t,s=15,b=False):F.text(x,y,t,anchor='start',halo=False,size=s,bold=b)
def num_(F,x,y,t,r=12):F.circle(x,y,r,fill='white',w=1.6);tx(F,x,y,t,14)
# 1-01
F=Figure();F.rect(4,4,392,266,fill='none',sw=2);F.line(4,240,396,240,w=2)
num_(F,24,24,'A');num_(F,220,24,'B');F.line(200,4,200,240,w=1.4,dash='5 5')
x=100;F.path('M90 156 L84 238 M110 156 L116 238',w=8,stroke='ink');F.rect(80,84,40,78,r=8,fill='mblue',sw=2.2);F.path('M82 92 L62 128 L70 158 M118 92 L138 128 L130 158',w=5)
F.ellipse(100,52,20,25,fill='white',w=2.2);F.dot(92,48,2.6);F.dot(108,48,2.6);F.path('M80 54 Q84 84 100 90 Q116 84 120 54 Q112 66 100 64 Q88 66 80 54 Z',fill='lgrey',w=1.8);F.path('M93 70 Q100 75 107 70',w=1.8)
F.path('M128 158 L160 132 L172 176 L150 200 Z',fill='none',w=1.6);[F.line(130+8*k,157-6.5*k,151+5*k,197-5*k,w=1) for k in range(1,5)];[F.line(133+5*k,166+8*k,163+3*k,140+9*k,w=1) for k in range(0,4)]
F.path('M282 214 L282 238 M312 214 L312 238',w=7);F.path('M268 142 Q298 130 328 142 Q346 184 342 218 L254 218 Q250 184 268 142 Z',fill='lred',w=2.2);F.path('M268 148 L248 178 L266 194 M328 148 L350 176 L332 194',w=5)
F.rect(308,178,28,26,r=4,fill='white',sw=1.8);[F.circle(a,175,4,fill='#d9b38c',w=1.2) for a in(314,322,330)]
F.circle(298,92,35,fill='lgrey',w=2);F.circle(298,104,27,fill='white',w=2.2);F.circle(287,102,9.5,fill='none',w=2.4);F.circle(310,102,9.5,fill='none',w=2.4);F.dot(287,102,2.6);F.dot(310,102,2.6);F.path('M288 119 Q298 127 309 119',w=2)
tx(F,102,256,'Monsieur Balogun',15);tx(F,298,256,'Madame Ekong',15)
fig('1-01',F,'Deux voisins (inventés)',"Two invented people. A, Monsieur Balogun: tall, thin, bald, a grey beard, with a fishing net. B, Madame Ekong: small, rather stout, white hair, big round glasses, groundnuts in her pocket.")
# 1-02
F=Figure();F.polygon([(40,40),(200,6),(360,40)],fill='lred',w=2.2);tx(F,200,28,'HÔTEL DU FLEUVE',15)
for k,(e,R) in enumerate((('3e',('312','315','318')),('2e',('204','208','211')),('1er',('102','104','109')))):
    y=40+k*62;F.rect(40,y,320,62,fill='white',sw=2.2);F.rect(40,y,50,62,fill='lblue',sw=2.2);tx(F,65,y+31,e,18)
    for j,t in enumerate(R):F.rect(102+j*84,y+8,78,54,fill='lgrey',sw=1.8);tx(F,141+j*84,y+22,t,16)
tx(F,225,141,'Mme Lawal',14,False)
F.rect(40,226,320,70,fill='white',sw=2.2);F.rect(40,226,50,70,fill='lblue',sw=2.2);tx(F,65,261,'0',18);F.rect(178,238,64,58,fill='#d9b38c',sw=2);tx(F,210,262,'entrée',14);tx(F,134,261,"l'accueil",15);tx(F,300,261,'le restaurant',15)
F.line(4,296,396,296,w=3);tx(F,200,314,'0 = le rez-de-chaussée',14,False)
fig('1-02',F,"Le plan de l'hôtel (inventé)","An invented hotel. Ground floor, le rez-de-chaussée: reception, entrance, restaurant. First floor: rooms 102, 104, 109. Second floor: 204, 208 with Madame Lawal, 211. Third floor: 312, 315, 318.")
# 1-03
F=Figure()
def P_(x,y,t,f,w=92):F.rect(x-w/2,y,w,46,r=16 if f else 0,fill='lred' if f else 'lblue',sw=2);tx(F,x,y+23,t,15)
P_(88,8,'Babatunde',False,96);P_(220,8,'Folake',True);F.line(136,31,174,31,w=3,stroke='red')
F.polyline([(155,31),(155,84)],w=2);F.polyline([(155,84),(64,84),(64,112)],w=2);F.polyline([(155,84),(220,84),(220,112)],w=2)
P_(64,112,'Wale',False);P_(220,112,'Kemi',True);P_(346,112,'Jonas',False);F.line(266,135,300,135,w=3,stroke='red')
F.polyline([(283,135),(283,188)],w=2);F.polyline([(283,188),(220,188),(220,216)],w=2);F.polyline([(283,188),(346,188),(346,216)],w=2);P_(220,216,'Lola',True);P_(346,216,'Luc',False)
F.line(266,239,300,239,w=1.6,dash='4 4');F.text(283,274,'les jumeaux',size=14,halo=False)
F.line(14,222,44,222,w=3,stroke='red');L(F,52,222,'mariés',14);F.rect(14,240,22,18,fill='lblue',sw=1.6);L(F,44,249,'homme',14);F.rect(14,266,22,18,r=7,fill='lred',sw=1.6);L(F,44,275,'femme',14)
fig('1-03',F,'La famille Adeyemi-Dossou (inventée)',"An invented family tree. Babatunde and Folake are married; their children are Wale and Kemi. Kemi is married to Jonas; their children are the twins Lola, a girl, and Luc, a boy.")
# 1-04
F=Figure();Q=cells(F,['']*4,cols=2,h=150,ph=12)
for i,(x,y) in enumerate(Q):
    y-=4;num_(F,x-80,y-122,str(i+1))
    if i==0:
        F.rect(x-50,y-106,100,92,r=5,fill='white',sw=2.2);F.rect(x-50,y-106,100,26,r=5,fill='mred',sw=2.2);tx(F,x,y-93,'janvier',15);tx(F,x,y-46,'1er',34)
    if i==1:
        F.circle(x-18,y-46,32,fill='none',w=8,stroke='#d6a520');F.circle(x+20,y-46,32,fill='none',w=8,stroke='#d6a520');F.polygon([(x+20,y-80),(x+8,y-94),(x+14,y-104),(x+26,y-104),(x+32,y-94)],fill='lblue',w=2)
    if i==2:
        F.rect(x-58,y-100,116,76,fill='white',sw=2.2);F.rect(x-52,y-94,104,64,fill='none',sw=1.2);tx(F,x,y-80,'DIPLÔME',16);F.line(x-38,y-62,x+38,y-62,w=1.6);F.line(x-38,y-50,x+10,y-50,w=1.6);F.polygon([(x+22,y-34),(x+18,y-8),(x+28,y-16),(x+38,y-8),(x+34,y-34)],fill='mred',w=1.6);F.circle(x+28,y-42,14,fill='mred',w=1.8)
    if i==3:
        F.rect(x-14,y-74,28,66,fill='white',sw=2.2);F.line(x,y-74,x,y-84,w=2);F.path(f'M{x} {y-112} Q{x+14} {y-94} {x} {y-84} Q{x-14} {y-94} {x} {y-112} Z',fill='#f2c14e',w=1.8);F.ellipse(x,y-8,34,8,fill='lgrey',w=2)
fig('1-04',F,'Quatre occasions',"Four pictures. 1: a calendar sheet, 1er janvier. 2: two wedding rings. 3: a diploma with a seal. 4: a burning candle in memory of a dead person.")
# 1-05
F=Figure()
for x,w,t,s,c in((6,178,'aider','stem of the future','lblue'),(216,178,'ais','ending of the imperfect','lgreen')):F.rect(x,10,w,48,r=6,fill=c,sw=2.2);tx(F,x+w/2,34,t,22);tx(F,x+w/2,74,s,14,False)
tx(F,200,34,'+',22)
F.table([['','aider','venir','être'],['je','aiderais','viendrais','serais'],['tu','aiderais','viendrais','serais'],['il / elle','aiderait','viendrait','serait'],['nous','aiderions','viendrions','serions'],['vous','aideriez','viendriez','seriez'],['ils / elles','aideraient','viendraient','seraient']],y=94,firstcol=True,widths=[1,1.2,1.25,1.1])
fig('1-05',F,'Construire le conditionnel présent',"Two boxes: aider, stem of the future, plus ais, ending of the imperfect. Below a table of the present conditional of aider, venir and être with all persons.")
# 1-06
F=Figure();tx(F,200,14,'Festival des Arts, Calabar : samedi',16);X=lambda h:62+(h-10)*27.4
for h in range(10,23,2):F.line(X(h),40,X(h),262,w=1,stroke='#999999');tx(F,X(h),32,f'{h} h',14)
for j,(n,a_,b,l,c) in enumerate((('le défilé',10,11.5,'10 h - 11 h 30','lred'),('la cuisine',12.25,14,'12 h 15 - 14 h','lgreen'),('le théâtre',14.5,16,'14 h 30 - 16 h','lblue'),('le match',15,17,'15 h - 17 h','lgrey'),('le concert',19,21.5,'19 h - 21 h 30','lred'))):
    y=46+j*43;F.rect(X(a_),y,X(b)-X(a_),34,fill=c,sw=2)
    if j<3:F.text(X(b)+8,y+10,n,anchor='start',size=15,bold=True);F.text(X(b)+8,y+27,l,anchor='start',size=14)
    else:F.text(X(a_)-8,y+10,n,anchor='end',size=15,bold=True);F.text(X(a_)-8,y+27,l,anchor='end',size=14)
fig('1-06',F,'Le programme du festival (inventé)',"The invented programme of a festival from 10 h to 22 h. Le défilé 10 h to 11 h 30; le concours de cuisine 12 h 15 to 14 h; le théâtre 14 h 30 to 16 h; le match 15 h to 17 h; le concert 19 h to 21 h 30.")
# 1-07
F=Figure();tx(F,200,12,'La météo de demain',16);m=F.map_nigeria(states=False,scale=False,x=14,y=24)
for n,lo,la,ic,d in(('Sokoto',5.24,13.06,'sun','38 °C'),('Jos',8.89,9.92,'cloud','24 °C'),('Abuja',7.49,9.06,'shower','31 °C'),('Port Harcourt',7.03,4.82,'storm','28 °C')):
    a,b=m.p(lo,la);F.dot(a,b,4.5,fill='red')
    ix,iy,tx0,ty,an={'Sokoto':(a+38,b+36,a+8,b+8,'start'),'Jos':(a+46,b-22,a+10,b+10,'start'),'Abuja':(a-70,b+4,a-8,b-16,'end'),'Port Harcourt':(a+4,b-64,a,b-15,'middle')}[n]
    cl=lambda x,y,k=1,c='lgrey':F.path(f'M{x-22*k} {y+10*k} Q{x-34*k} {y+8*k} {x-28*k} {y-4*k} Q{x-22*k} {y-14*k} {x-12*k} {y-8*k} Q{x-6*k} {y-22*k} {x+8*k} {y-16*k} Q{x+18*k} {y-12*k} {x+18*k} {y-4*k} Q{x+32*k} {y-4*k} {x+28*k} {y+6*k} Q{x+26*k} {y+10*k} {x+20*k} {y+10*k} Z',fill=c,w=2)
    if ic=='sun':
        for q in range(8):F.seg(pol(ix,iy,15,45*q),pol(ix,iy,23,45*q),w=2.4,stroke='#d6a520')
        F.circle(ix,iy,12,fill='#f2c14e',w=2)
    else:cl(ix,iy,1,'mgrey' if ic=='storm' else 'lgrey')
    if ic in('shower','storm'):[F.line(ix+q,iy+14,ix+q-4,iy+24,w=2.4,stroke='blue') for q in(-16,-4,8,18)]
    if ic=='storm':F.polygon([(ix+2,iy+8),(ix-6,iy+22),(ix+1,iy+22),(ix-4,iy+34),(ix+11,iy+17),(ix+4,iy+17),(ix+9,iy+8)],fill='#f2c14e',w=1.4)
    F.text(tx0,ty,n,anchor=an,size=15,bold=True);F.text(*{'sun':(ix+30,iy),'cloud':(ix+34,iy),'shower':(ix-4,iy+36),'storm':(ix+34,iy)}[ic],d,anchor='middle' if ic=='shower' else 'start',size=16,bold=True)
fig('1-07',F,'La météo de demain (inventée)',"A map of Nigeria with an invented forecast. Sokoto: sun, 38 degrees. Jos: cloudy, 24 degrees. Abuja: showers, 31 degrees. Port Harcourt: thunderstorm, 28 degrees.")
# 2-09
F=Figure();V=126;E=238;Hh=64;r=30;F.rect(4,4,392,396,fill='#f4ead2',sw=1.6)
ro=lambda x,y,w,h:F.rect(x,y,w,h,fill='white',stroke='none',sw=0)
ro(V-15,49,30,347);ro(46,E-15,E,30) ;ro(282,E-15,112,30);ro(V,Hh-15,E-V+63,30);ro(271,Hh-15,30,325)
F.circle(286,E,32,fill='white',stroke='none',w=1);F.circle(286,E,13,fill='mgreen',w=1.8)
def ln(*P):F.polyline(list(P),w=2)
ln((V-15,396),(V-15,E+15),(46,E+15));ln((46,E-15),(V-15,E-15),(V-15,49),(301,49),(301,E-28));ln((V+15,396),(V+15,E+15),(258,E+15));ln((258,E-15),(V+15,E-15),(V+15,79),(271,79),(271,E-28));ln((271,E+28),(271,374));ln((301,E+28),(301,374));ln((314,E-15),(394,E-15));ln((314,E+15),(394,E+15))
def B(x,y,w,h,t,c='white',s=15):
    F.rect(x,y,w,h,fill=c,sw=2);l=t.split('\n');[tx(F,x+w/2,y+h/2+(j-(len(l)-1)/2)*17,q,s) for j,q in enumerate(l)]
B(150,262,112,44,'le marché','lgreen');B(178,90,90,40,'la clinique','lred',14);B(308,90,84,50,'la station-\nservice','lblue',14);B(50,262,56,44,"l'école",'lred',14)
F.path('M14 262 L20 232 M34 262 L30 232',w=3);F.rect(8,204,34,28,r=6,fill='mblue',sw=2);F.text(8,186,"le château\nd'eau",size=14,anchor='start',bold=True)
F.rect(144,186,14,36,r=4,fill='ink',sw=1);[F.circle(151,192+11*k,4,fill=c,w=.6) for k,c in enumerate(('#d8492f','#f2c14e','#5aa55a'))];F.text(164,204,'les feux',anchor='start',size=14,bold=True)
F.text(318,272,'le\nrond-point',anchor='start',size=14,bold=True);F.text(148,384,'Départ',anchor='start',size=14,bold=True);F.arrow(V,390,V,340,w=3,stroke='red')
fig('2-09',F,"Le plan pour aller à la clinique (ville inventée)","Plan of an invented town. From Départ a street goes straight up to the traffic lights. To the left at the end are the school and the water tower. To the right the street runs along the market to a roundabout. From there a street to the left goes up between the clinic and the petrol station. Above the lights the next street to the right also leads to the clinic.")
S.save()
