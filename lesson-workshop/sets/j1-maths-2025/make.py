import sys;sys.path.insert(0,'/work/ln')
from y25 import Year
from fig import *
Y=Year('j1-maths');K='j1-maths-'
O=['Whole Numbers','Lowest Common Multiple','Highest Common Factor','Counting in Twos','Conversion of base ten numerals to binary','Fractions','Addition and Subtraction','Addition and Subtraction of Fractions','Multiplication and Division of Fractions','Estimation','Approximation','Addition of numbers in base two','Subtraction of numbers in base two','Multiplication of numbers in base two','Use of Symbols','Use of Symbols (continued)','Simplification of algebraic expressions','Simple Equations','Plane Shapes','Three-dimensional Figures','Construction','Angles','Need for Statistics','Data representation']
Y.official(O)
for t,w,o,c in((1,1,'1-01',[0]),(1,2,'1-02',[0]),(1,3,'1-03',[1]),(1,4,'1-04',[1]),(1,5,'1-05',[2]),(1,6,'1-06',[3]),(1,8,'1-08',[5]),(1,9,'1-09',[5]),(1,10,'1-10',[7]),(1,11,'2-01',[8]),
 (2,1,'2-02',[8]),(2,2,'2-03',[6]),(2,3,'2-04',[6]),(2,4,'2-05',[10]),(2,5,'2-06',[9]),(2,6,'2-07',[11,12]),(2,7,'2-08',[13]),(2,8,'2-09',[14,15]),(2,9,'2-10',[16]),(2,10,'3-01',[16]),(2,11,'3-02',[17]),
 (3,1,'3-03',[18]),(3,2,'3-04',[18]),(3,3,'3-05',[18]),(3,5,'3-06',[19]),(3,6,'3-07',[21]),(3,7,'3-08',[20]),(3,8,'3-09',[22]),(3,9,'3-10',[23])):Y.keep(K+o,t,w,[O[i] for i in c])
Y.adapt(K+'1-07',1,7,[O[4]],{'subtopic':'Changing base 10 numbers to base 2 and back; base 2 in logic gates and programs',
'objectives':[('3. check a conversion by working backwards','3. check a conversion by working backwards\n4. state where base two is used and give the result of an AND, an OR and a NOT gate')],
'presentation':[('Step 5: Partner check. Each student chooses a number between 20 and 40 and changes it to base two on a slip of paper. A neighbour changes it back to base ten. If the numbers do not agree, the two find the error together. Go round and help.','''Step 5: Partner check. Each student changes a number between 20 and 40 to base two. A neighbour changes it back.

Step 6: Base two at work. A computer is full of tiny switches, off (0) or on (1). So it keeps numbers, letters, pictures and the instructions of a program as rows of 0s and 1s.
A logic gate takes in 0s and 1s and gives out 0 or 1 by a rule. Draw Figure 1.
AND: gives 1 only if both inputs are 1.
OR: gives 1 if at least one input is 1.
NOT: turns its one input round: 1 becomes 0, 0 becomes 1.
Two students are the inputs (hand up: 1, hand down: 0); a third is the gate.'''),
('Show that the places are powers of 2:','The places are powers of 2:'),('This proves that Example 2 is correct.\n',''),('Ask why the zeros must be written (they keep the places of 8 and 2).','The zeros keep the places of 8 and 2.'),(' Call different students for each line.\n','\n'),
('Explain why it works: the first remainder is the stick left over after grouping in twos, so it is the units digit. The last remainder is the largest bundle.','The first remainder is the stick left over after grouping in twos, so it is the units digit.'),
('Check every answer by changing it back.','Uses: computers store numbers and programs as 0 (off) and 1 (on).\nLogic gates: AND: 1 only if both are 1. OR: 1 if at least one is 1. NOT: turns 1 into 0 and 0 into 1.')],
'evaluation':[('What mistake did he make?','What mistake did he make?\n7. The inputs of a gate are 1 and 0. What does it give out if it is (a) an AND gate (b) an OR gate?'),
('The correct answer is 1100₂.','The correct answer is 1100₂.\n7. (a) 0 (b) 1')]})
Y.adapt('j2-maths-3-08',3,4,[O[18]],{'topic':'Area of a Circle','subtopic':'The formula A = πr²; semicircles, rings and shaded parts','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. explain where the formula A = πr² comes from
2. calculate the area of a circle from its radius or its diameter
3. calculate the area of a semicircle
4. find the area of a ring and of other shaded parts by subtraction""",
'materials':'A paper circle for each group, scissors or careful tearing, a sheet of 1 cm squared paper, a pair of compasses, a round lid',
'previous_knowledge':'Students can calculate the circumference C = 2πr with π = 22/7 or 3.14 and the area of rectangles and parallelograms.',
'introduction':"""Draw round a lid on squared paper and hold it up. "How many square centimetres does the lid cover?" Let groups count the whole squares and put the broken ones together. Write the different answers on the board. "All of you are nearly right, and it took five minutes. Suppose the lid were as big as a village well. We need a formula.\"""",
'presentation':"""Step 1: From circle to parallelogram. Groups fold a paper circle in half four times, open it and cut along the folds into 16 slices. They lay the slices with the points up and down in turn, as in Figure 1. The new shape is nearly a parallelogram. Its height is the radius r. Its base is half of the circumference, because half of the round edge lies at the bottom and half at the top:
half of 2πr = πr
Area = base × height = πr × r = πr²
Ask: "Did we lose any paper?" (No, so the area has not changed.)

Step 2: Using the formula. r² means r × r. Work it out first.
Example 1: r = 3.5 cm, π = 22/7
A = 22/7 × 3.5 × 3.5
= 11 × 3.5
= 38.5 cm²
Example 2: r = 10 cm, π = 3.14
A = 3.14 × 10 × 10 = 314 cm²
Example 3: a round mat has a diameter of 2.8 m. The radius is half: 2.8 ÷ 2 = 1.4 m.
A = 22/7 × 1.4 × 1.4 = 6.16 m²
Common mistakes: using the diameter in place of the radius; working out 2 × r in place of r × r; writing cm in place of cm².

Step 3: From the area back to the radius. Example 4: a circle has an area of 154 cm². Take π = 22/7.
22/7 × r² = 154
r² = 154 × 7/22 = 49
Which number times itself gives 49? r = 7 cm.
End of the first period.

Step 4: Half a circle. Example 5: a window has the shape of a semicircle with a diameter of 1.4 m. The radius is 0.7 m.
Full circle: 22/7 × 0.7 × 0.7 = 1.54 m²
Semicircle: 1.54 ÷ 2 = 0.77 m²

Step 5: Subtracting. Draw Figure 2.
Example 6 (left): a circle is cut from a square of side 14 cm. How much is left over? The radius is 7 cm.
Square: 14 × 14 = 196 cm²
Circle: 22/7 × 7 × 7 = 154 cm²
Left over: 196 - 154 = 42 cm²
Example 7 (right): a round flower bed of radius 7 m has a path round it. The outer edge of the path has a radius of 10.5 m.
Outer circle: 22/7 × 10.5 × 10.5 = 346.5 m²
Bed: 154 m²
Path: 346.5 - 154 = 192.5 m²
Ask: "May we subtract the radii first, 10.5 - 7, and square the answer?" (No: 22/7 × 3.5 × 3.5 is only 38.5 m².)

Step 6: Back to the lid. Groups measure the diameter of their lid, calculate the area and compare it with the number of squares they counted.

Board summary:
Area of a circle: A = πr² (π is about 22/7 or 3.14)
r² means r × r. If the diameter is given, halve it first.
r = 3.5 cm: A = 22/7 × 3.5 × 3.5 = 38.5 cm²
Diameter 2.8 m: r = 1.4 m, A = 6.16 m²
Backwards: A = 154 cm²: r² = 154 × 7/22 = 49, r = 7 cm
Semicircle: half of πr²
Shaded part = larger area - smaller area
Square of side 14 cm less its circle: 196 - 154 = 42 cm²
Ring with radii 10.5 m and 7 m: 346.5 - 154 = 192.5 m²
Circumference (2πr) is a length: cm, m. Area (πr²) is a surface: cm², m².""",
'evaluation':"""Take π = 22/7.
1. Write the formula for the area of a circle.
2. Find the area of a circle of radius 14 cm.
3. Find the area of a circle of diameter 42 cm.
4. Find the area of a semicircle of radius 7 cm.
5. The area of a circle is 616 cm². Find r² and then r.
6. A round hole of radius 7 cm is cut in a board 20 cm by 30 cm. What area of board is left?
Answers:
1. A = πr²
2. 616 cm²
3. r = 21 cm: 1,386 cm²
4. 77 cm²
5. r² = 196, r = 14 cm
6. 600 - 154 = 446 cm²""",
'conclusion':'Call out six things and let students answer "circumference" or "area": a wire round a pot (circumference), a cloth over a round table (area), one turn of a wheel (circumference), grass inside a round field (area), a rubber ring round a lid (circumference), paint on a round sign (area).',
'assignment':"""Take π = 22/7.
1. A sheep is tied to a post with a rope 5.6 m long. On what area can it graze?
2. A round tray has a diameter of 35 cm. Find its area.
3. A ring has an outer radius of 14 cm and an inner radius of 7 cm. Find its area.
4. Two small pizzas have a radius of 7 cm each and one big pizza has a radius of 14 cm. Which gives more to eat, the two small ones or the big one?
Answers:
1. 22/7 × 5.6 × 5.6 = 98.56 m²
2. 22/7 × 17.5 × 17.5 = 962.5 cm²
3. 616 - 154 = 462 cm²
4. Two small ones: 308 cm²; the big one: 616 cm². The big one gives twice as much."""})
Y.new(3,10,[O[23]],{'topic':'Everyday Statistics','subtopic':'Arranging data in order and finding the median','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. arrange data in order of size
2. find the median of an odd and of an even number of values
3. find the median from a frequency table or a bar chart
4. explain when the median describes a group well""",
'materials':'Slips of paper, chalk, a ruler, the bar chart of Figure 2 on the board',
'previous_knowledge':'Students can make a frequency table, draw and read a bar chart and compare numbers.',
'introduction':"""Call seven students of different heights to the front. "Which one of them can stand for the height of the whole group: the tallest, the shortest or somebody else?" Let them stand in order of height. Ask the shortest and the tallest to sit down, then again the shortest and the tallest of those left, and again. One student remains. "Three were shorter, three were taller. He or she is in the middle." """.strip(),
'presentation':"""Step 1: What the median is. The median is the middle value when the data are arranged in order of size. Half of the other values are below it and half are above it. One number then speaks for the whole group.

Step 2: An odd number of values. Example 1: the times in minutes that seven students need to walk to school:
12, 25, 8, 40, 15, 20, 10
Arrange: 8, 10, 12, 15, 20, 25, 40
Draw Figure 1. Cross out one value at each end until one is left: the median is 15 minutes.
Where is it? With n values the median stands at place (n + 1) ÷ 2. Here (7 + 1) ÷ 2 = 4, the 4th value.
Common mistake: taking the middle of the list as it was given. There the 4th number is 40, which is the largest!

Step 3: An even number of values. Example 2: eggs collected on six days:
14, 9, 11, 17, 8, 12
Arrange: 8, 9, 11, 12, 14, 17
Two values stand in the middle, 11 and 12. The median lies half-way between them:
(11 + 12) ÷ 2 = 23 ÷ 2 = 11.5 eggs
The place rule says the same: (6 + 1) ÷ 2 = 3.5, between the 3rd and the 4th. The median need not be one of the values.
End of the first period.

Step 4: From a frequency table. Example 3: 19 students were asked how many brothers and sisters they have.
Number: 1 | 2 | 3 | 4 | 5
Frequency: 3 | 5 | 6 | 4 | 1
The table is already in order: three 1s, then five 2s, then six 3s and so on. The median is at place (19 + 1) ÷ 2 = 10.
Count: the 1s reach place 3; with the 2s we reach place 3 + 5 = 8; with the 3s we reach place 8 + 6 = 14. Place 10 lies among the 3s. The median is 3.
Common mistake: taking the middle of the frequencies.

Step 5: From a bar chart. Draw Figure 2, which shows the same data. Add the heights from the left until you reach place 10. That bar gives the median.

Step 6: Why the median is useful. Example 4: five traders earned in one day ₦3,000, ₦3,500, ₦4,000, ₦4,500 and ₦40,000. The median is ₦4,000. If they put all the money together, ₦55,000, and shared it equally, each would get ₦11,000. Ask: "Which number tells you better what a trader on this row earns?" (₦4,000; four of the five earn less than ₦5,000.) One very large value does not move the median.
Groups now collect the number of letters in the first names of nine students and find the median.

Board summary:
Median: the middle value when the data are in order of size.
Steps: arrange, count the values, find the middle.
Place of the median: (n + 1) ÷ 2
Odd number: 8, 10, 12, 15, 20, 25, 40: median = 15
Even number: 8, 9, 11, 12, 14, 17: median = (11 + 12) ÷ 2 = 11.5
Frequency table: add the frequencies from the left until you reach the place of the median.
Number: 1 | 2 | 3 | 4 | 5
Frequency: 3 | 5 | 6 | 4 | 1 (19 values, 10th value, median 3)
One very large or very small value does not change the median.""",
'evaluation':"""1. What is the median?
2. Find the median of 7, 3, 9, 5, 4.
3. Find the median of 20, 14, 18, 25, 16, 19, 30.
4. Find the median of 6, 2, 10, 4.
5. There are 25 values in order. At which place is the median?
6. Shoes sold: size 38: 4, size 39: 6, size 40: 3, size 41: 2. Find the median size.
Answers:
1. The middle value when the data are arranged in order of size.
2. 3, 4, 5, 7, 9: 5
3. 14, 16, 18, 19, 20, 25, 30: 19
4. 2, 4, 6, 10: (4 + 6) ÷ 2 = 5
5. The 13th.
6. 15 values, the 8th value: size 39""",
'conclusion':'Write 5, 1, 9 on the board and ask for the median. If somebody says 1, let the class explain the mistake (the numbers were not in order; the median is 5). Repeat the three words together: arrange, count, middle.',
'assignment':"""1. Find the median: (a) 31, 27, 45, 38, 29 (b) 102, 98, 110, 95 (c) 0.7, 0.4, 0.9, 0.5, 0.6.
2. The rainy days in ten months were 2, 0, 5, 9, 14, 17, 12, 15, 11, 3. Find the median.
3. A die was thrown 11 times. Results: 1 once, 2 twice, 3 twice, 4 three times, 5 once, 6 twice. Find the median.
4. Ask nine people how many cups of water they drank yesterday. Arrange the numbers and find the median.
Answers:
1. (a) 31 (b) (98 + 102) ÷ 2 = 100 (c) 0.6
2. 0, 2, 3, 5, 9, 11, 12, 14, 15, 17: (9 + 11) ÷ 2 = 10
3. The 6th value: 4
4. Answers vary. The median is the 5th value."""})
Y.new(3,11,[O[22]],{'topic':'Everyday Statistics','subtopic':'Chance: an experiment with a die and making predictions','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. describe events as impossible, possible or certain
2. carry out an experiment with a die and record the results
3. compare the results of a few throws with those of many throws
4. use collected data to make a prediction and say why it may be wrong""",
'materials':'One die for each group, or a cube folded from stiff paper with the net of Figure 1, a tin or cup for shaking, exercise books',
'previous_knowledge':'Students can make a tally table and a bar chart, know the net of a cuboid and can work out a fraction of a quantity.',
'introduction':"""Hold a closed fist and say, "Will it rain on our sports day?" Then: "How does the farmer decide when to plant, although nobody can tell him the day of the first rain?" Lead students to see that he remembers many years. "He has collected data in his head. Statistics cannot tell the future, but it helps us to guess wisely. Today we shall see how much we can trust such a guess.\"""",
'presentation':"""Step 1: Words for chance. Read these; students answer impossible, possible or certain.
"The day after Monday is Tuesday." (certain)
"A visitor will come to our class this week." (possible)
"A student will jump over the roof of the school." (impossible)
Let each row name one possible thing that is very likely and one that is not likely.

Step 2: The die. A die (two or more: dice) has six faces with 1 to 6 dots. Groups without a die draw the net of Figure 1 with sides of 3 cm, cut it out, fold it and close it with paste. The dots on opposite faces always add up to 7. If the die is well made, each of the six numbers has the same chance. We say: the chance of a 4 is 1 out of 6.

Step 3: Guess first. Ask: "If we throw 60 times, how many 4s do you expect?" One out of six means 1/6 of 60:
60 ÷ 6 = 10
So we expect about 10 of each number. Everybody writes down: "Will it be exactly 10?"

Step 4: The experiment. Each group shakes the die in a cup, throws it 60 times and keeps a tally. If time is short, use these results and Figure 2:
Number: 1 | 2 | 3 | 4 | 5 | 6
Frequency: 9 | 11 | 8 | 12 | 10 | 10
Total = 60
Ask: "Which number came most often?" (4.) "Does this mean that 4 is a lucky number?" (No. In the next 60 throws it may be another one.)
End of the first period.

Step 5: Few and many. Compare the first 6 throws of each group: hardly anybody has each number once. Now add the results of all groups on the board. With five groups there are 300 throws, and we expect 300 ÷ 6 = 50 of each. The bars are now nearly equal in height. Rule: a few results tell us little; many results can be trusted more.
The die has no memory. After three 6s in a row the chance of another 6 is still 1 out of 6. Whoever puts money on a "sure" number can lose all of it.

Step 6: Predicting from data. Example 1: a trader wrote down that out of 50 customers 30 bought bread. Tomorrow she expects 80 customers. About how many loaves will be needed?
Fraction: 30/50 = 3/5
3/5 × 80 = 48
She predicts about 48 customers who want bread.
Example 2: in 40 school days the bus was late on 8 days. In the next 60 days we expect 8/40 × 60 = 1/5 × 60 = 12 late days.
Ask: "When would this prediction be wrong?" (If the road is repaired, if the rains begin, if a new driver comes.) A prediction is good only if things stay as they were and if enough data were collected.

Board summary:
Chance: impossible, possible (not likely, likely) or certain.
A die has six numbers with the same chance: 1 out of 6 for each.
Expected number in 60 throws: 60 ÷ 6 = 10 of each number.
Results of 60 throws: 1: 9, 2: 11, 3: 8, 4: 12, 5: 10, 6: 10
Few throws: the results jump about. Many throws: they come close to what we expect.
Prediction: a wise guess from data.
30 of 50 customers bought bread. Of 80 customers we expect 30/50 × 80 = 48.
A prediction can be wrong if the data are few or if things change.""",
'evaluation':"""1. Impossible, possible or certain? (a) A goat will write a letter. (b) The next baby born in our town is a girl. (c) March comes after February.
2. How many different numbers can a die show?
3. A die is thrown 120 times. About how many 5s do you expect?
4. Look at the results of the 60 throws. How often did an even number come?
5. Out of 25 students 10 come by bicycle. How many of 200 students would you expect to come by bicycle?
6. Why can we trust 300 throws more than 6 throws?
Answers:
1. (a) impossible (b) possible (c) certain
2. 6
3. About 20
4. 11 + 12 + 10 = 33 times
5. 10/25 × 200 = 80 students
6. With few throws the results jump about; with many throws they come close to what we expect.""",
'conclusion':'Let every group read out how many 4s it got in 60 throws and mark the numbers on a line around 10. Ask two students to say in one sentence each why we need statistics: one with the word "plan", one with the word "predict".',
'assignment':"""1. Write two events that are certain, two that are impossible and two that are possible.
2. Throw a coin 40 times and keep a tally. How many heads did you expect? How many did you get?
3. A nurse saw 60 patients last week, and 24 of them had malaria. This week she expects 90 patients. About how many with malaria should she prepare for?
4. A radio seller asked 4 people, and 3 wanted a red radio. He now wants to buy 300 red radios out of 400. What would you tell him?
Answers:
2. Expected: about 20 heads; results vary.
3. 24/60 × 90 = 36
4. Example: Four people are too few. He should ask many more people before he buys."""})
Y.save()
S=Set('j1-maths-2025');I='j1-maths-2025-'
F=Figure()
for k,(g,T) in enumerate((('AND',[['A','B','out'],['0','0','0'],['0','1','0'],['1','0','0'],['1','1','1']]),('OR',[['A','B','out'],['0','0','0'],['0','1','1'],['1','0','1'],['1','1','1']]),('NOT',[['A','out'],['0','1'],['1','0']]))):
    x=66+k*134
    F.gate(g,x=x,y=36,ins=('A','B') if g!='NOT' else ('A',),out='')
    w=108 if g!='NOT' else 80
    F.table(T,x=x-w/2,y=92,w=w)
S.add(I+'1-07',1,F,'Three logic gates and their results','The signs of an AND, an OR and a NOT gate with a table under each. AND gives 1 only for 1 and 1. OR gives 1 for 0 and 1, 1 and 0, 1 and 1. NOT turns 0 into 1 and 1 into 0.')
# circle
def lw(R,x,y):pass
F=Figure();k=120/14
F.rect(30,30,120,120,fill='mgrey');F.circle(90,90,60,fill='white');F.dot(90,90,3);F.line(90,90,150,90);F.text(119,78,'7 cm');F.dim((30,150),(150,150),'14 cm',off=20)
q=75/10.5;F.circle(300,90,75,fill='mgreen');F.circle(300,90,7*q,fill='white');F.dot(300,90,3)
a=pol(300,90,7*q,30);F.seg((300,90),a);F.text(309,64,'7 m');b=pol(300,90,75,-60);F.seg((300,90),b);F.text(282,113,'10.5 m')
F.text(300,208,'path (shaded)');F.text(90,208,'left over (shaded)')
S.add(I+'3-04',2,F,'Subtracting areas','Left: a square of side 14 cm with a circle of radius 7 cm cut out; the four corners are shaded. Right: a round bed of radius 7 m with a shaded path up to the radius 10.5 m.')
# median
F=Figure();V=[8,10,12,15,20,25,40]
for i,v in enumerate(V):
    x=40+i*53;m=i==3;F.rect(x-20,40,40,36,r=5,fill='mblue' if m else 'none',sw=3 if m else 2);F.text(x,58,str(v),size=17,bold=m,halo=False)
    if not m:F.line(x-15,72,x+15,44,w=1.6,stroke='red')
F.arrow(199,108,199,80);F.text(199,120,'median = 15',bold=True);F.text(93,20,'three values below');F.text(305,20,'three values above')
S.add(I+'3-10',1,F,'The median of seven values','Seven numbers in order: 8, 10, 12, 15, 20, 25, 40. The three on each side are crossed out; 15 in the middle is the median.')
D={'1':3,'2':5,'3':6,'4':4,'5':1};L=[int(a) for a,b in D.items() for _ in range(b)];assert len(L)==19 and sorted(L)[9]==3
F=Figure();F.barchart(D,ylabel='Number of students',xlabel='Brothers and sisters',values=True,step=1)
S.add(I+'3-10',2,F,'Brothers and sisters of 19 students','A bar chart with the heights 3, 5, 6, 4 and 1 for one, two, three, four and five brothers and sisters.')
# die
F=Figure();a=62;X=76;Y0=10
def face(x,y,n,h):
    F.rect(x,y,a,a,fill='lblue' if 0 else 'none')
    P={1:[(0,0)],2:[(-1,-1),(1,1)],3:[(-1,-1),(0,0),(1,1)],4:[(-1,-1),(1,-1),(-1,1),(1,1)],5:[(-1,-1),(1,-1),(0,0),(-1,1),(1,1)],6:[(-1,-1),(-1,0),(-1,1),(1,-1),(1,0),(1,1)]}[n]
    for p,q in P:F.circle(x+a/2+p*17,y+a/2+q*17,5,fill='ink')
F.polygon([(X+a,Y0),(X+a+8,Y0-0),(X+2*a-8,Y0),(X+2*a,Y0)],fill='none',stroke='white') if 0 else None
for (i,j),n in {(1,0):2,(0,1):3,(1,1):1,(2,1):4,(3,1):6,(1,2):5}.items():face(X+i*a,Y0+14+j*a,n,0)
def tab(p,q,out):
    (x1,y1),(x2,y2)=p,q;dx,dy=(x2-x1),(y2-y1);ox,oy=out;F.polygon([p,(x1+dx*.15+ox*12,y1+dy*.15+oy*12),(x1+dx*.85+ox*12,y1+dy*.85+oy*12),q],fill='lgrey')
T=Y0+14
tab((X+a,T),(X+2*a,T),(0,-1))
tab((X,T+a),(X+a,T+a),(0,-1));tab((X+2*a,T+a),(X+3*a,T+a),(0,-1));tab((X,T+2*a),(X+a,T+2*a),(0,1));tab((X+2*a,T+2*a),(X+3*a,T+2*a),(0,1))
tab((X,T+a),(X,T+2*a),(-1,0));tab((X+a,T+3*a),(X+2*a,T+3*a),(0,1))
F.text(308,T+20,'grey: flaps\nfor the paste');F.dim((X+3*a,T+2*a),(X+4*a,T+2*a),'3 cm',off=16)
S.add(I+'3-11',1,F,'The net of a die','Six squares joined in the shape of a cross with 1 to 6 dots and grey flaps for paste. In the folded cube 1 is opposite 6, 2 opposite 5 and 3 opposite 4.')
R={'1':9,'2':11,'3':8,'4':12,'5':10,'6':10};assert sum(R.values())==60 and 11+12+10==33
F=Figure();F.barchart(R,ylabel='Number of times',xlabel='Number on the die',values=True,step=2)
S.add(I+'3-11',2,F,'Results of 60 throws of a die','A bar chart. The heights for the numbers 1 to 6 are 9, 11, 8, 12, 10 and 10, all near 10.')
S.remove(I+'3-04',2) if 0 else None
S.save()
from fractions import Fraction as Q
import statistics as st
A=lambda r:Q(22,7)*Q(str(r))**2
c=lambda r,v:(_ for _ in ()).throw(AssertionError((r,float(A(r))))) if A(r)!=Q(str(v)) else None
for r,v in((3.5,38.5),(1.4,6.16),(7,154),(.7,1.54),(10.5,346.5),(14,616),(21,1386),(5.6,98.56),(17.5,962.5)):c(r,v)
assert 346.5-154==192.5 and 616-154==462
for d,m in(([12,25,8,40,15,20,10],15),([14,9,11,17,8,12],11.5),([7,3,9,5,4],5),([20,14,18,25,16,19,30],19),([6,2,10,4],5),([38]*4+[39]*6+[40]*3+[41]*2,39),([31,27,45,38,29],31),([102,98,110,95],100),([.7,.4,.9,.5,.6],.6),([2,0,5,9,14,17,12,15,11,3],10),([1,2,2,3,3,4,4,4,5,6,6],4),([3000,3500,4000,4500,40000],4000)):assert st.median(d)==m,(d,st.median(d))
assert 3000+3500+4000+4500+40000==55000 and Q(30,50)*80==48 and Q(8,40)*60==12 and Q(10,25)*200==80 and Q(24,60)*90==36
