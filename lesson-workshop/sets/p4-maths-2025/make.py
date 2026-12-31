import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p4-maths-2025']
from y25 import Year,old
from new import N
import fig
from fig import *
Y=Year('p4-maths');b='p4-maths-'
WH,PV,LCM,FR,AS,AF,AD,M1,M2,DIV='Whole numbers','Place value, ordering and Roman numerals','LCM, HCF and prime numbers','Fractions','Addition and subtraction of whole numbers','Addition and subtraction of fractions','Addition and subtraction of decimals','Multiplication 1','Multiplication 2','Division'
EST,OPEN,MO1,MO2,LEN,WT,TI,AR,CAP,PL,SOL,BAR='Estimation','Open sentences','Money 1','Money 2','Length','Weight','Time','Area','Capacity','Plane shapes','Three-dimensional shapes','Bar graphs'
Y.official([WH,PV,LCM,FR,AS,AF,AD,M1,M2,DIV,EST,OPEN,MO1,MO2,LEN,WT,TI,AR,CAP,PL,SOL,BAR])
for o,t,w,c in [('1-01',1,1,WH),('1-05',1,4,AS),('1-06',1,5,AS),('1-07',1,6,M1),('1-08',1,7,M1),('1-09',1,8,DIV),('1-10',1,9,DIV),
  ('2-02',2,1,LCM),('2-03',2,2,LCM),('2-09',2,4,EST),('2-10',2,5,OPEN),('2-04',2,6,FR),('2-05',2,7,FR),('2-07',2,8,AF),('2-08',2,9,FR),
  ('3-01',3,1,MO1),('3-02',3,3,LEN),('3-03',3,4,AR),('3-04',3,5,WT),('3-05',3,6,CAP),('3-06',3,7,TI),('3-07',3,8,PL),('3-08',3,10,SOL)]:Y.keep(b+o,t,w,[c])
for (t,w),v in N.items():Y.new(t,w,v[0],v[1],v[2] if len(v)>2 else None)
def cut(o,part,a,z,new):
    s=old(b+o)[0][part];assert s.count(a)==1 and s.count(z)>=1,(a,z);i=s.index(a);j=s.index(z,i);return (s[i:j],new)
# Roman numerals
Y.adapt(b+'1-04',1,3,[PV],{'subtopic':'Reading and writing Roman numerals up to 100; the hundreds up to 1,000',
 'objectives':[('1. state the values of the Roman numerals I, V, X, L and C','1. state the values of the Roman numerals I, V, X, L, C, D and M'),('3. change Roman numerals up to C to our everyday numbers','3. change Roman numerals up to C to our everyday numbers\n4. write the hundreds up to 1,000 in Roman numerals')],
 'materials':[('cards with I, V, X, L and C','cards with I, V, X, L, C, D and M')],
 'previous_knowledge':'Pupils can read, write and expand numbers up to 1,000,000.',
 'presentation':[('Step 1: The five letters. Write and say together: I = 1, V = 5, X = 10, L = 50, C = 100.','Step 1: The seven letters. Write and say together: I = 1, V = 5, X = 10, L = 50, C = 100. For big numbers there are two more: D = 500 and M = 1,000.'),
  ('I and X may be repeated, but never more than three times together. V and L are not repeated.','I, X and C may be repeated, but never more than three times together. V, L and D are not repeated.'),
  ('XC = 100 - 10 = 90. Ask','XC = 100 - 10 = 90. In the same way CD = 400 and CM = 900. Ask'),
  ('Step 6: From Roman numerals to our numbers.','Step 6: Back to our numbers, and the hundreds.'),
  ('Pupils do XXXIV in pairs: XXX = 30, IV = 4, so 34.','Pupils do XXXIV in pairs: XXX = 30, IV = 4, so 34. For numbers over 100 split off the hundreds first: 256 = 200 + 50 + 6 = CC, L and VI = CCLVI.'),
  ('I = 1, V = 5, X = 10, L = 50, C = 100\nUnits:','I = 1, V = 5, X = 10, L = 50, C = 100, D = 500, M = 1,000\nUnits:'),
  ('LXXX, XC, C (10 to 100)\n','LXXX, XC, C (10 to 100)\nHundreds: C, CC, CCC, CD, D, DC, DCC, DCCC, CM, M (100 to 1,000)\n'),
  ('Rule 3: do not write I or X more than three times together.','Rule 3: do not write I, X or C more than three times together.'),
  ('LXXVI = 70 + 6 = 76','LXXVI = 70 + 6 = 76\n256 = CC + L + VI = CCLVI')],
 'evaluation':[('1. What is the value of L?','1. What are the values of L and of D?'),('6. What number is XCVI?','6. What number is XCVI?\n7. Write 230 in Roman numerals.'),('1. 50\n','1. 50 and 500\n'),('6. 96','6. 96\n7. CCXXX')],
 'assignment':[('1. Write in Roman numerals: 14; 29; 53; 99.','1. Write in Roman numerals: 14; 29; 53; 99; 600.'),('1. XIV; XXIX; LIII; XCIX','1. XIV; XXIX; LIII; XCIX; DC')]})
# factors, multiples, primes
Y.adapt(b+'2-01',1,11,[LCM],{'topic':'Factors, multiples and prime numbers','subtopic':'Finding factors and multiples; numbers with only two factors',
 'objectives':[('4. tell whether one number is a factor or a multiple of another','4. tell whether one number is a factor or a multiple of another\n5. say what a prime number is and list the prime numbers up to 20')],
 'materials':[('24 bottle tops for each group','12 bottle tops for each group')],
 'presentation':[cut('2-01','presentation','Step 6: Stand or sit game.','Board summary:','''Step 6: Prime numbers. Each group takes 7 bottle tops and makes equal rows. Only 1 row of 7 or 7 rows of 1 is possible. 7 has just two factors, 1 and 7. A number with exactly two different factors, 1 and itself, is a prime number. Groups share the numbers from 2 to 20 and test them. 9 is not prime, because 3 × 3 = 9. Nor is 15: 3 × 5 = 15. The prime numbers up to 20 are 2, 3, 5, 7, 11, 13, 17 and 19. Ask, "Is 1 prime?" No, it has only one factor. "Which prime number is even?" Only 2; every other even number also has the factor 2. Draw Figure 2.
'''),
  ('4 × 7 = 28, so 4 and 7 are factors of 28, and 28 is a multiple of 4 and of 7.','4 × 7 = 28, so 4 and 7 are factors of 28, and 28 is a multiple of 4 and of 7.\nA prime number has exactly two different factors: 1 and itself.\nPrime numbers up to 20: 2, 3, 5, 7, 11, 13, 17, 19\n1 is not a prime number.')],
 'evaluation':'''1. List all the factors of 18.
2. Write the first five multiples of 8.
3. Is 6 a factor of 40? Give a reason.
4. Is 63 a multiple of 9? Give a reason.
5. In one sentence, say what a factor is.
6. What is a prime number?
7. Which of these are prime numbers: 9, 13, 14, 17?
Answers:
1. 1, 2, 3, 6, 9, 18
2. 8, 16, 24, 32, 40
3. No, because 40 ÷ 6 = 6 remainder 4
4. Yes, because 9 × 7 = 63
5. A factor of a number divides that number exactly, with no remainder.
6. A number with exactly two different factors, 1 and itself
7. 13 and 17''',
 'assignment':[('4. Write a number that has only two factors.','4. Which prime numbers are greater than 20 and less than 30?'),('4. Any one of 2, 3, 5, 7, 11, 13 and so on','4. 23 and 29')]})
# bar graphs: one lesson from 3-09 and 3-10
i=Y.adapt(b+'3-10',3,11,[BAR],{'topic':'Bar graphs','subtopic':'Reading a bar graph and drawing one',
 'objectives':'''By the end of the lesson, pupils should be able to:
1. name the parts of a bar graph
2. read numbers from a bar graph with the help of the scale
3. choose a suitable scale for a set of numbers
4. draw a bar graph with title, axes, scale and equal bars''',
 'materials':'Figure 1 drawn on the board before the lesson, squared paper or exercise books ruled in squares, rulers, pencils, 20 bottle tops.',
 'previous_knowledge':'Pupils can read pictograms and can add and subtract whole numbers.',
 'introduction':'Ask, "Which do you like best: mango, orange or banana?" Ten pupils come out one by one and put a bottle top in the column of their fruit on the table. The columns grow side by side. Ask, "Without counting, which fruit is liked most?" Say, "Your columns are already a graph. We shall now read one and draw one."',
 'presentation':'''Step 1: The parts of a bar graph. Point to Figure 1, "Books read by five pupils in a term".
Title: tells what the graph is about.
Horizontal axis: the line along the bottom, with the names.
Vertical axis: the standing line, with the numbers.
Scale: what each space stands for. Here 1 space stands for 2 books.
Bars: equal in width, with equal gaps. The height gives the number.
Step 2: Reading. Lay a ruler from the top of Aisha's bar across to the vertical axis. It meets 8, so Aisha read 8 books. Dayo's bar ends half way between 4 and 6: 5 books. Let pupils read Ben (6), Chika (12) and Efe (9). Then ask:
Who read the most? Chika, the tallest bar.
How many more did Chika read than Ben? 12 - 6 = 6.
How many did they read altogether? 8 + 6 + 12 + 5 + 9 = 40.
Step 3: A scale for new numbers. Now we draw a graph ourselves. The numbers we collect are called data. Here are fruit trees in a school compound: Mango 8, Orange 6, Guava 10, Pawpaw 4, Coconut 7. The greatest number is 10. If 1 square stands for 1 tree, we need 10 squares; if 1 square stands for 2 trees, we need 5 squares. Take 1 square for 2 trees. Ask what scale would suit numbers up to 100. (1 square for 10)
Step 4: Drawing. Work on the board while pupils work in their books.
1. Draw the two axes with a ruler. They meet at 0.
2. Mark 0, 2, 4, 6, 8, 10 on the vertical axis, one square apart.
3. Write the names of the trees under the horizontal axis. Each bar is 1 square wide with 1 square between bars.
4. Draw the bars: mango 4 squares high, orange 3, guava 5, pawpaw 2, coconut 3 and a half.
5. Write what each axis shows: "Kind of tree" and "Number of trees".
6. Write the title on top. The finished graph is Figure 2.
Step 5: Checking. Partners exchange books and tick a list: title, both axes named, equal spaces, equal width, right heights. Then each pupil says one fact that the graph shows, for example: there are 8 - 4 = 4 more mango trees than pawpaw trees; there are 8 + 6 + 10 + 4 + 7 = 35 trees in all.
Board summary:
A bar graph uses bars to show numbers. The height of a bar gives the number.
Parts: title, horizontal axis, vertical axis, scale, bars
Before you read a bar, look at the title and the scale.
Data: information that we collect, such as numbers
How to draw a bar graph:
1. Find the greatest number and choose a scale that fits the page.
2. Draw the two axes and mark equal spaces, starting from 0.
3. Draw bars of the same width with equal gaps.
4. Name the axes and write the title.
Fruit trees: Mango 8, Orange 6, Guava 10, Pawpaw 4, Coconut 7
Scale: 1 square stands for 2 trees. Heights in squares: 4, 3, 5, 2, 3 and a half''',
 'evaluation':'''Use the graph in Figure 3, goats sold in a market, for questions 1 to 4.
1. How many goats does 1 space stand for?
2. How many goats were sold on Wednesday?
3. On which day were the fewest goats sold?
4. How many more goats were sold on Thursday than on Monday?
5. The numbers to be shown are 20, 50, 35 and 45. Which scale is better: 1 square for 1, or 1 square for 10?
6. Draw a bar graph of pupils present: Monday 30, Tuesday 25, Wednesday 40, Thursday 35, Friday 20. Scale: 1 square stands for 10 pupils.
Answers:
1. 10 goats
2. 45
3. Tuesday
4. 50 - 30 = 20
5. 1 square for 10, because the graph then fits on the page
6. Heights in squares: 3, 2 and a half, 4, 3 and a half, 2; check title, axes, equal widths and gaps''',
 'conclusion':'Put two or three good graphs on the wall. Let the class say what each one shows without asking the person who drew it. Ask, "Why must all the bars have the same width?" (A wider bar would look bigger than it really is.) A good graph speaks for itself.',
 'assignment':'''1. Ask 10 people at home or in your street which of these they like best: rice, amala, tuwo, beans. Write down the numbers.
2. Draw a bar graph of your data. Use 1 square for 1 person.
3. Write the title and name the two axes.
4. Write two sentences about what your graph shows.
Answers:
Pupil's own data. Check that the total is 10, that the bars have equal width and that the title and axes are written.'''})
n1,f1,_=old(b+'3-09');n2,f2,_=old(b+'3-10')
Y.n[i]['figures']=[dict(n1['figures'][0],n=1),dict(n2['figures'][1],n=2),dict(n1['figures'][1],n=3)]
Y.f[i+'-1'],Y.f[i+'-2'],Y.f[i+'-3']=f1[b+'3-09-1'],f2[b+'3-10-2'],f1[b+'3-09-2']
Y.save()

S=fig.Set('p4-maths-2025');P='p4-maths-2025-'
# 1-02 place value
F=Figure()
F.rect(5,14,195,30,fill='lblue');F.rect(200,14,195,30,fill='lgreen');F.text(102,30,'family of thousands',bold=True,halo=False);F.text(297,30,'family of units',bold=True,halo=False)
V=['200,000','50,000','6,000','400','10','8']
for j,(h,d) in enumerate(zip(['hundreds','tens','units']*2,'256418')):
    x=5+j*65;F.rect(x,44,65,28);F.text(x+32.5,59,h,size=13);F.rect(x,72,65,46);F.text(x+32.5,96,d,size=28,bold=True);F.text(x+32.5,132,V[j],size=13)
F.line(200,14,200,118,w=5);F.text(200,152,'256,418',bold=True,size=18)
assert sum(int(v.replace(',','')) for v in V)==256418
S.add(P+'1-02',1,F,'256,418 in two families','A chart with six columns. The family of thousands holds 2, 5 and 6, the family of units holds 4, 1 and 8. Under each digit stands its value: 200,000, 50,000, 6,000, 400, 10 and 8.')
# 1-10 calendar
F=Figure();D=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];off=3;u=54;x0=11
F.text(200,16,'November',bold=True,size=18)
for j,d in enumerate(D):F.rect(x0+j*u,30,u,26,fill='lblue');F.text(x0+j*u+u/2,44,d,bold=True,halo=False)
for r in range(5):
    for j in range(7):
        F.rect(x0+j*u,56+r*32,u,32,sw=1.4,fill='lgreen' if j==3 else 'none');q=r*7+j-off+1
        if 1<=q<=30:F.text(x0+j*u+u/2,73+r*32,str(q),halo=False,bold=j==3)
day=lambda q:D[(q-1+off)%7];assert (day(17),day(23),day(25),[q for q in range(1,31) if day(q)=='Sun'])==('Fri','Thu','Sat',[5,12,19,26])
S.add(P+'1-10',1,F,'A calendar page for November','A calendar with the days Sunday to Saturday at the top. The 1st is a Wednesday and the 30th a Thursday. The column of the Wednesdays is shaded: 1, 8, 15, 22, 29.')
# 1-11 primes
F=Figure()
def box(x,y,r,c,t,col):
    for i in range(r):
        for j in range(c):F.circle(x+j*19,y+i*19,7,fill=col)
F.text(110,16,'7 bottle tops',bold=True);F.text(300,16,'9 bottle tops',bold=True)
box(53,46,1,7,'','mblue');F.text(110,76,'1 × 7')
box(224,46,1,9,'','lgreen');F.text(300,76,'1 × 9')
box(281,104,3,3,'','lgreen');F.text(300,168,'3 × 3')
F.text(110,122,'no other way');F.line(200,8,200,220,dash=True,w=1.4)
F.text(110,196,'two factors: 1, 7\nprime',bold=True);F.text(300,196,'three factors: 1, 3, 9\nnot prime',bold=True)
S.add(P+'1-11',2,F,'7 is prime, 9 is not','7 bottle tops can only stand in one row of 7, so 7 has the factors 1 and 7 and is prime. 9 bottle tops can stand in one row of 9 or in 3 rows of 3, so 9 is not prime.')
# 2-03 squares
F=Figure();x=10;u=17
for n in range(1,6):
    w=max(n*u,58);top=20+(5-n)*u;c=x+w/2
    for i in range(n):
        for j in range(n):F.rect(c-n*u/2+j*u,top+i*u,u,u,fill='lblue',sw=1.5)
    F.text(c,122,f'{n} × {n}');F.text(c,142,f'{n}² = {n*n}',bold=True);x+=w+14
S.add(P+'2-03',1,F,'The first square numbers','Five squares made of small squares: 1 by 1, 2 by 2, 3 by 3, 4 by 4 and 5 by 5. They have 1, 4, 9, 16 and 25 small squares.')
# 2-10 decimals
from decimal import Decimal as Q
assert Q('4.60')+Q('2.75')==Q('7.35')
F=Figure();F.rect(159,34,22,116,fill='lblue',stroke='none')
for h,xx in zip(['units','','tenths','','hundredths'],[125,0,215,0,315]):
    if h:F.text(xx,18,h,bold=True)
for r,(y,row) in enumerate([(50,'4.60'),(84,'2.75'),(134,'7.35')]):
    for ch,xx in zip(row,[125,170,215,315]):F.text(xx,y,ch,size=24,bold=True,color='red' if r==0 and xx==315 else 'ink')
F.text(75,84,'+',size=24,bold=True);F.line(60,108,360,108,w=2.4);F.text(125,158,'4 + 2 + 1 = 7',size=13);F.text(215,158,'6 + 7 = 13',size=13);F.text(315,158,'0 + 5 = 5',size=13)
F.label('fill in 0',324,50,356,72)
S.add(P+'2-10',1,F,'4.6 + 2.75 with point under point','The sum 4.60 + 2.75 = 7.35 in columns for units, tenths and hundredths. A light strip shows the points under each other. The 0 of 4.60 is filled in.')
# 2-11 half of three quarters
F=Figure();x0,y0,w,h=80,34,60,52
for j in range(3):F.rect(x0+j*w,y0,w,2*h,fill='lblue',stroke='none')
F.hatch([(x0,y0),(x0+3*w,y0),(x0+3*w,y0+h),(x0,y0+h)],gap=9)
for j in range(4):
    for i in range(2):F.rect(x0+j*w,y0+i*h,w,h)
F.brace(x0,x0+3*w,y0-6,'3/4 of the cake',up=True);F.text(x0-8,y0+h/2,'1/2 of it',anchor='end');F.text(200,y0+2*h+18,'1/2 × 3/4 = 3/8',bold=True)
S.add(P+'2-11',1,F,'A half of three quarters','A cake cut into 4 columns and 2 rows, 8 equal parts. Three columns are shaded: 3/4. The upper row of the shaded part, 3 of the 8 parts, is hatched: 3/8.')
# 3-02 profit and loss
F=Figure();k=.27;x=100
def bar(y,t,v,col):F.text(x-8,y+13,t,anchor='end');F.rect(x,y,v*k,26,fill=col);F.text(x+v*k/2,y+14,f'₦{v:,}',halo=False)
F.text(200,14,'Profit: ₦1,000 − ₦800 = ₦200',bold=True);bar(28,'cost price',800,'lblue');bar(64,'selling price',1000,'lblue')
F.rect(x+800*k,28,200*k,26,dash=True,sw=1.4);F.text(x+900*k,41,'₦200');None
F.text(200,118,'Loss: ₦800 − ₦650 = ₦150',bold=True);bar(132,'cost price',800,'lgreen');bar(168,'selling price',650,'lgreen')
F.rect(x+650*k,168,150*k,26,dash=True,sw=1.4);F.text(x+725*k,182,'₦150',size=13)
S.add(P+'3-02',1,F,'Profit and loss as bars','Above: the bar of the selling price, 1,000 naira, is longer than the bar of the cost price, 800 naira; the extra 200 naira is the profit. Below: the selling price, 650 naira, is shorter than the cost price, 800 naira; the missing 150 naira is the loss.')
# 3-09 quadrilaterals
F=Figure()
P1=F.poly([(12,110),(102,110),(132,50),(42,50)],fill='lblue');F.parallel(P1[0],P1[1]);F.parallel(P1[3],P1[2]);F.parallel(P1[1],P1[2],2);F.parallel(P1[0],P1[3],2)
a=(148,110);q=pol(0,0,64,60);P2=F.poly([a,(212,110),(212+q[0],110+q[1]),(148+q[0],110+q[1])],fill='lgreen')
for m,o in ((0,1),(1,2),(2,3),(3,0)):F.equal(P2[m],P2[o])
P3=F.poly([(268,110),(388,110),(358,52),(298,52)],fill='lred');F.parallel(P3[0],P3[1]);F.parallel(P3[3],P3[2])
F.text(72,134,'parallelogram',bold=True);F.text(196,134,'rhombus',bold=True);F.text(328,134,'trapezium',bold=True)
S.add(P+'3-09',1,F,'Three special quadrilaterals','A parallelogram with arrows on both pairs of parallel sides, a rhombus with a stroke on each of its four equal sides, and a trapezium with arrows on its one pair of parallel sides.')
F=Figure();F.compass(points=4)
S.add(P+'3-09',2,F,'The four cardinal points','Four arrows from one point: north up, east to the right, south down, west to the left.')
S.save()
