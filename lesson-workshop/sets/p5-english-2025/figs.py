from fig import *
K='p5-english-2025-';S=Set('p5-english-2025')
# 1-01 two time lines
F=Figure()
def tl(y,t):
    F.arrow(20,y,382,y);F.text(200,y-46,t,bold=True);F.line(200,y-24,200,y+12,dash=True);F.text(200,y+24,'now');F.text(60,y+24,'before');F.text(340,y+24,'later')
tl(66,'Tanimu repairs shoes.')
for k in range(11):F.circle(50+k*30,66,6,fill='blue')
F.text(200,114,'again and again: simple present')
tl(200,'Tanimu is repairing a red sandal.')
F.rect(160,189,80,22,fill='mred');F.text(200,248,'going on now: present continuous')
S.add(K+'1-01',1,F,'Two ways to speak about the present','Two time lines with now in the middle. Above, many dots along the whole line: Tanimu repairs shoes, again and again. Below, one bar around now: Tanimu is repairing a red sandal.')
# 1-02 tree
F=Figure()
F.table([['Kind','base form','past form','third form'],['Regular: add -ed','plant','planted','planted'],['Irregular 1: all the same','shut','shut','shut'],['Irregular 2: last two the same','send','sent','sent'],['Irregular 3: all different','blow','blew','blown']],widths=[1.7,1,1.05,1.05],firstcol=True)
S.add(K+'1-02',1,F,'Verb families','A table with the three forms of four verbs. Regular: plant, planted, planted. Irregular: shut, shut, shut, all the same; send, sent, sent, the last two the same; blow, blew, blown, all different.')
# 1-03
F=Figure();F.arrow(20,90,382,90);F.rect(70,78,230,24,fill='mblue');F.text(185,90,'we were eating',halo=False)
F.arrow(200,30,200,76,stroke='red',w=3);F.text(200,18,'the light went out',bold=True)
F.text(185,122,'long action: past continuous');F.text(288,46,'short action:\nsimple past');F.text(350,122,'time')
F.text(200,152,'When the light went out, we were eating.',bold=True)
S.add(K+'1-03',1,F,'The long action and the short action','A time line. A long bar says: we were eating, past continuous. A short arrow comes down on it: the light went out, simple past.')
F=Figure();F.table([['','simple','continuous'],['Present','I cook','I am cooking'],['Past','I cooked','I was cooking'],['Future','I will cook','I will be cooking']],widths=[.8,1,1.3],firstcol=True)
S.add(K+'1-03',2,F,'Six tense forms of "cook"','A table with three rows. Present: I cook, I am cooking. Past: I cooked, I was cooking. Future: I will cook, I will be cooking.')
# 1-06
F=Figure();F.table([['Kind','Question','Adverbs'],['Manner','How?','gently, slowly, kindly'],['Time','When?','yesterday, soon, late'],['Place','Where?','outside, away, everywhere'],['Frequency','How often?','always, sometimes, never'],['Degree','How much?','very, too, almost']],widths=[1,1,1.9],firstcol=True)
S.add(K+'1-06',1,F,'Five kinds of adverbs','A table of five kinds with their questions and examples: manner, how; time, when; place, where; frequency, how often; degree, how much.')
# 1-09
F=Figure();F.text(200,16,'Account of Halima',bold=True)
F.table([['Month','Deposit (in)','Withdrawal (out)','Balance'],['April','4,000','','4,000'],['May','','1,500','2,500']],y=32,widths=[.8,1.1,1.3,1])
F.text(200,146,'All amounts in naira. Balance = what is still there');assert 4000-1500==2500
S.add(K+'1-09',1,F,"The record of Halima's account",'A table with month, deposit, withdrawal and balance. April: 4,000 naira in, balance 4,000. May: 1,500 naira out, balance 2,500.')
# 1-10 web of questions
F=Figure()
C=(200,132);Q=[(72,34,'What do\nI need?'),(328,34,'Why do\nI need it?'),(66,140,'How do\nI save?'),(334,140,'What is\nhard?'),(200,232,'How does it end?\nWhat have I learnt?')]
for x,y,t in Q:F.line(C[0],C[1],x,y,w=1.6)
F.rect(134,108,132,48,r=10,fill='mblue');F.text(200,132,'saving for\nsomething I need',halo=False,bold=True)
for x,y,t in Q:
    w=104 if y<200 else 156;F.rect(x-w/2,y-22,w,44,r=8,fill='lblue');F.text(x,y,t,halo=False)
S.add(K+'1-10',1,F,'Questions that find ideas','In the middle a box: saving for something I need. Lines lead to five question boxes: What do I need? Why do I need it? How do I save? What is hard? How does it end, what have I learnt?')
# 2-06 order of adjectives: a train
F=Figure();W=['opinion','size','age','shape','colour','origin','material'];E=['beautiful','small','old','round','red','Hausa','wooden']
for r in range(2):
    pass
def wag(x,y,w,a,b,f='lblue'):
    F.rect(x,y,w,48,fill=f);F.text(x+w/2,y+15,a,halo=False,bold=True);F.text(x+w/2,y+34,b,halo=False)
    F.circle(x+w*.25,y+55,7,fill='lgrey');F.circle(x+w*.75,y+55,7,fill='lgrey')
xs=[8,106,204,302]
for k in range(4):
    wag(xs[k],10,88,f'{k+1} {W[k]}',E[k])
    if k<3:F.line(xs[k]+88,40,xs[k]+98,40,w=3)
F.path('M390 40 L396 40 L396 88 L4 88 L4 130 L8 130',w=3)
for k in range(4,7):
    j=k-4;wag(xs[j],100,88,f'{k+1} {W[k]}',E[k]);F.line(xs[j]+88,130,xs[j]+98,130,w=3)
wag(302,100,88,'noun','stool','mred')
F.text(200,190,'a beautiful old wooden stool',bold=True);F.text(200,210,'Take two or three words, but keep the order.')
S.add(K+'2-06',1,F,'The order of adjectives','Eight joined boxes on wheels like a train: 1 opinion, beautiful; 2 size, small; 3 age, old; 4 shape, round; 5 colour, red; 6 origin, Hausa; 7 material, wooden; and at the end the noun, stool.')
# 3-05 lorry and trailer
F=Figure()
def wh(x,y):F.circle(x,y,13,fill='mgrey');F.circle(x,y,4,fill='white')
F.line(8,120,392,120)
F.rect(30,46,120,58,fill='lblue');F.text(90,75,'The meeting\nbegan',halo=False,bold=True)
F.path('M30 104 L8 104 L8 78 L18 56 L30 56 Z',fill='mblue');F.path('M12 78 L20 60 L27 60 L27 78 Z',fill='white')
for x in(26,86,130):wh(x,107)
F.line(150,98,196,98,w=4);F.circle(172,98,4,fill='ink')
F.rect(196,46,180,58,fill='lred');F.text(286,75,'after the chief\nhad arrived',halo=False,bold=True)
for x in(228,340):wh(x,107)
F.text(86,26,'main clause:\ncan go alone');F.text(286,26,'dependent clause:\nneeds the main clause')
F.text(200,142,'The meeting began after the chief had arrived.')
S.add(K+'3-05',1,F,'The lorry and the trailer','A lorry with the words The meeting began, the main clause, which can go alone. A trailer hangs on it with the words after the chief had arrived, the dependent clause, which needs the main clause.')
# 3-06 a post
F=Figure();x0,x1=104,296
F.rect(x0,8,x1-x0,276,r=14,fill='white',sw=2.4)
F.circle(130,36,13,fill='mblue');F.text(152,36,'Kudi Cooks',anchor='start',bold=True)
F.rect(114,58,172,104,fill='lgrey')
F.icon('bowl' if 0 else 'pot',200,112,70)
F.text(114,180,'Fresh soup today!',anchor='start')
F.line(114,196,286,196,w=1.2);F.text(150,212,'40 likes',size=14);F.text(246,212,'share',size=14);F.line(114,226,286,226,w=1.2)
F.text(114,244,'Obi: It looks tasty.',anchor='start');F.text(114,264,'Rita: Well done!',anchor='start')
F.label('profile\npicture',117,36,64,30);F.label('user name',234,36,326,30);F.label('post: what\nsomebody\nshares',286,110,320,110);F.label('caption',113,180,72,170);F.label('comments',113,254,76,254);F.label('send it on',268,212,322,212)
S.add(K+'3-06',1,F,'The parts of a post','A drawn phone page of the made-up user Kudi Cooks. Labels show the profile picture, the user name, the post with a picture, the caption, the button to share and two comments.')
# 3-08 court plan
F=Figure();F.rect(20,10,360,316,sw=3)
def bx(x,y,w,h,t,f='lblue',b=True):F.rect(x,y,w,h,fill=f,r=4);F.text(x+w/2,y+h/2,t,halo=False,bold=b)
bx(130,22,140,38,'judge','mblue');bx(130,76,140,32,'registrar')
bx(34,112,82,48,'witness\nbox','lred');bx(284,112,82,48,'dock:\naccused','lred')
bx(58,186,124,34,'lawyer');bx(218,186,124,34,'lawyer')
for r in range(2):
    for k in range(8):F.circle(74+k*36,250+r*24,8,fill='lgrey')
F.text(200,304,'public gallery',bold=True)
S.add(K+'3-08',1,F,'A courtroom seen from above','A plan. The judge sits at the top, the registrar in front of the judge. The witness box is on the left and the dock for the accused on the right. Two tables for the lawyers face the judge; behind them are two rows of seats, the public gallery. Rooms can differ.')
# 3-09
F=Figure()
def row(y,t,a,b,f):
    F.text(200,y,t,bold=True);F.rect(10,y+12,166,44,r=6,fill='lgrey');F.text(93,y+34,a,halo=False);F.arrow(180,y+34,222,y+34);F.rect(226,y+12,166,44,r=6,fill=f);F.text(309,y+34,b,halo=False)
F.text(93,12,'the text',color='blue',bold=True);F.text(309,12,'my own words',color='blue',bold=True)
row(34,'1 Other words','The maize withers.','The maize dries up\nand dies.','lblue')
row(114,'2 Another build','Houses are flooded.','Water runs into\nhouses.','lblue')
row(194,'3 Another joining word','We are few, but\nwe can help.','Although we are\nfew, we can help.','lblue')
S.add(K+'3-09',1,F,'Three tools for a paraphrase','Three pairs of boxes, the text on the left and my own words on the right. Other words: withers becomes dries up and dies. Another build: Houses are flooded becomes Water runs into houses. Another joining word: but becomes although.')
S.save()
