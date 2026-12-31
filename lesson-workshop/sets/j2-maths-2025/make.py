import sys;sys.path.insert(0,'/work/ln')
from y25 import Year
from fig import *
Y=Year('j2-maths');K='j2-maths-'
O=['Whole Numbers','Square and square root','Fractions','Commercial Arithmetic','Approximation','Multiplication and division of directed numbers','Algebraic Expressions','Simple Equations','Linear Inequalities','Graphs','Plane Figures','Angles','Bearing','Construction','Data Presentation','Probability']
Y.official(O)
for t,w,o,c in((1,1,'1-01',0),(1,2,'1-02',0),(1,3,'1-03',1),(1,4,'1-04',2),(1,5,'1-05',2),(1,6,'1-06',4),(1,7,'1-07',5),(1,9,'1-08',3),(1,10,'1-09',3),(1,11,'1-10',3),
 (2,1,'2-01',6),(2,2,'2-02',6),(2,4,'2-03',6),(2,5,'2-04',7),(2,6,'2-05',7),(2,7,'2-06',8),(2,8,'2-07',8),(2,9,'2-08',9),(2,10,'2-09',9),(2,11,'2-10',9),
 (3,1,'3-01',11),(3,2,'3-02',10),(3,3,'3-03',11),(3,4,'3-04',10),(3,5,'3-05',11),(3,6,'3-06',12),(3,7,'3-07',13),(3,8,'3-09',14),(3,10,'3-10',15)):Y.keep(K+o,t,w,[O[c]])
Y.new(1,8,[O[5],O[1]],{'topic':'Tables and Schedules','subtopic':'Tables of squares and square roots; timetables and price lists','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. read the square of a number with three digits from a table
2. read a square root and choose the right part of the table
3. place the decimal point for numbers outside the table
4. read a timetable and a price schedule and answer questions on them""",
'materials':'Figures 1, 2 and 3 on the board or on a cardboard sheet, a ruler to follow the rows, mathematical tables if the school has them',
'previous_knowledge':'Students can find the square roots of perfect squares, write numbers in standard form, round decimals and multiply directed numbers.',
'introduction':"""Ask for √49 (7) and √64 (8). Then ask for √50. Nobody knows it exactly. "It is a little more than 7, but how much more?" Let students guess and test 7.1 × 7.1 = 50.41, too much. "People got tired of such work, so they did it once for all numbers and wrote the answers in a table. Whoever can read a table need not calculate." """.strip(),
'presentation':"""Step 1: How a table is built. Draw Figure 1, a piece of the table of squares. The first two digits of the number stand at the left of a row, the third digit stands at the top of a column. The answer is where the row and the column meet.
Example 1: find 4.23². Go to the row 4.2 and along it to the column 3. The answer is 17.89.
Check with a rough estimate: 4 × 4 = 16 and 5 × 5 = 25, so 17.89 is sensible. The exact value is 17.8929; the table gives four digits.
Students read 4.05² (16.40) and 4.4² (19.36, column 0).

Step 2: Numbers outside the table. Example 2: find 42.3².
42.3 = 4.23 × 10, so 42.3² = 4.23² × 10² = 17.89 × 100 = 1,789
Example 3: 0.423 = 4.23 ÷ 10, so 0.423² = 17.89 ÷ 100 = 0.1789
Rule: when the number is multiplied by 10, its square is multiplied by 100.

Step 3: Directed numbers. A square is a number times itself, so the sign disappears: (-4.23) × (-4.23) = +17.89. Therefore a number such as 17.89 has two square roots, about 4.23 and about -4.23. The sign √ stands for the positive one.
End of the first period.

Step 4: Tables of square roots. Such a table has two parts, as Figure 2 shows.
Example 4: √4.23. First part, row 4.2, column 3: 2.057
Example 5: √42.3. Second part, row 42, column 3: 6.504
The digits are the same, the roots are not. To choose, estimate: √4.23 is a little more than 2, √42.3 lies between 6 and 7.
Example 6: √423. Mark off pairs of digits from the decimal point: 4 23. This is 4.23 × 100, so √423 = 2.057 × 10 = 20.57.
Example 7: √4,230 = √(42.3 × 100) = 6.504 × 10 = 65.04
Common mistake: moving the point one place under the root. 100 is a perfect square, 10 is not.

Step 5: Timetables. A schedule tells when something happens or how much must be paid. Draw Figure 3, a bus timetable (invented). A column is one bus, a row is one town.
When does Bus 2 leave Bida? (10:45.) How long does Bus 1 need from Minna to Ilorin? From 06:30 to 12:15 is 5 hours 45 minutes. Hassan must be in Ilorin by 4 o'clock in the afternoon, 16:00. Which bus is the last for him? (Bus 2, which arrives at 15:00.)

Step 6: Price schedules. Parcels on these buses cost (invented):
Weight: up to 2 kg | over 2 to 5 kg | over 5 to 10 kg | over 10 to 20 kg
Price: ₦800 | ₦1,500 | ₦2,600 | ₦4,500
Example 8: a parcel of 5 kg costs ₦1,500, one of 5.1 kg costs ₦2,600.
Example 9: Aisha sends 3 kg and 8 kg. Two parcels: 1,500 + 2,600 = ₦4,100. One parcel of 11 kg: ₦4,500. Two are cheaper by ₦400.

Board summary:
Table of squares: first two digits at the left, third digit at the top. 4.23² = 17.89
42.3² = 17.89 × 100 = 1,789; 0.423² = 17.89 ÷ 100 = 0.1789
(-4.23)² = 17.89
Table of square roots: two parts, 1 to 9.99 and 10 to 99.9. Estimate first.
√4.23 = 2.057; √42.3 = 6.504
√423 = √(4.23 × 100) = 20.57; √4,230 = √(42.3 × 100) = 65.04
Schedule: a table of times, prices or payments. Find the row, find the column, read where they meet.
"up to 5 kg" includes 5 kg; "over 5 kg" does not.""",
'evaluation':"""Use Figures 1, 2 and 3 and the parcel prices.
1. Read 4.14² from the table.
2. Use the table to find 41.4².
3. Read √4.12.
4. Read √41.2.
5. Find √412.
6. At what time does Bus 3 reach Jebba?
7. What does a parcel of 10 kg cost?
Answers:
1. 17.14
2. 1,714
3. 2.030
4. 6.419
5. 2.030 × 10 = 20.30
6. 17:15
7. ₦2,600""",
'conclusion':'Return to √50. In a full table we look at the second part, row 50, column 0, and read 7.071. Let the class say why it cannot be in the first part (50 is larger than 9.99). Ask where else they meet schedules: school timetable, tax and fee lists, football fixtures, clinic days.',
'assignment':"""Use the tables and schedules of the lesson.
1. Read from the tables: (a) 4.32² (b) √4.31 (c) √43.1.
2. Find: (a) 43.2² (b) 0.432² (c) √431 (d) √4,310.
3. Bus 1 is 40 minutes late from Mokwa onwards. When does it reach Ilorin?
4. What do three parcels of 1.5 kg, 5 kg and 12 kg cost together?
5. Make a schedule for the cleaning of your classroom: days at the left, duties at the top, names inside.
Answers:
1. (a) 18.66 (b) 2.076 (c) 6.565
2. (a) 1,866 (b) 0.1866 (c) 20.76 (d) 65.65
3. 12:55
4. 800 + 1,500 + 4,500 = ₦6,800
5. Schedules differ. Every day needs one name for each duty."""})
Y.adapt('j3-maths-1-10',2,3,[O[6]],{'topic':'Algebraic Expressions','subtopic':'Factorising quadratic expressions of the form x² + bx + c',
'objectives':"""By the end of the lesson, students should be able to:
1. say what a quadratic expression is
2. find two numbers with a given product and a given sum
3. factorise a quadratic expression with positive and with negative terms
4. take out a common factor first and check every answer by expanding""",
'materials':'Paper pieces for each group: 1 large square (x by x), 7 strips (x by 1) and 10 small squares (1 by 1); coloured chalk',
'previous_knowledge':'Students can expand two brackets, collect like terms, take out a common factor and multiply directed numbers.',
'introduction':"""Give each group the 18 paper pieces. "Put all of them together so that they form one rectangle without holes." After some trying the pieces fit: the large square, 5 strips at one side, 2 strips at the other, 10 small squares in the corner. "The area is x² + 7x + 10. How long is it and how wide?" (x + 5 and x + 2.) "You have just factorised with your hands. Now we do it with the head.\"""",
'presentation':"""Step 1: What we want. An expression in which the highest power of the letter is 2, such as x² + 7x + 10, is called a quadratic expression. To factorise it means to write it as a product of two brackets. Draw Figure 1 and compare with expanding:
(x + 2)(x + 5) = x² + 5x + 2x + 10 = x² + 7x + 10
The 7 is the sum of 2 and 5, the 10 is their product. So for x² + bx + c we look for two numbers with
product = c and sum = b

Step 2: All signs plus. Example 1: x² + 11x + 24
List the pairs with the product 24: 1 and 24 (sum 25), 2 and 12 (14), 3 and 8 (11), 4 and 6 (10).
The pair 3 and 8 has the sum 11.
x² + 11x + 24 = (x + 3)(x + 8)
Always write the list. The order of the brackets does not matter.

Step 3: Middle term minus, last term plus. The product is positive and the sum negative, so both numbers are negative.
Example 2: x² - 10x + 16
Pairs: -1 and -16 (-17), -2 and -8 (-10), -4 and -4 (-8). Take -2 and -8.
x² - 10x + 16 = (x - 2)(x - 8)
End of the first period.

Step 4: Last term minus. The product is negative, so one number is positive and the other negative.
Example 3: x² + 4x - 21
Pairs: 7 and -3 (sum 4), -7 and 3 (sum -4). Take 7 and -3.
x² + 4x - 21 = (x + 7)(x - 3)
Draw Figure 2 and add the four fields: x² - 3x + 7x - 21 = x² + 4x - 21.
Example 4: x² - 7x - 18
Numbers with the product -18 and the sum -7: 2 and -9.
x² - 7x - 18 = (x + 2)(x - 9)
Common mistake: writing (x - 2)(x + 9). Expand it: the middle term becomes +7x. One quick test finds the mistake.

Step 5: Common factor first. Example 5: 5x² + 20x + 15
All terms can be divided by 5: = 5(x² + 4x + 3)
Product 3, sum 4: 1 and 3.
= 5(x + 1)(x + 3)

Step 6: Sorting game. Write on the board: x² + 15x + 54, x² - 15x + 54, x² + 3x - 54, x² - 3x - 54. The numbers are always 6 and 9; only the signs differ. Pairs find the four answers: (x + 6)(x + 9), (x - 6)(x - 9), (x + 9)(x - 6), (x - 9)(x + 6).

Board summary:
Quadratic expression: the highest power of the letter is 2: x² + 7x + 10
x² + bx + c = (x + p)(x + q), where p × q = c and p + q = b
Steps: 1. common factor? 2. list the pairs with the product c 3. choose the pair with the sum b 4. write the brackets 5. check by expanding
x² + 11x + 24 = (x + 3)(x + 8)
x² - 10x + 16 = (x - 2)(x - 8)
x² + 4x - 21 = (x + 7)(x - 3)
x² - 7x - 18 = (x + 2)(x - 9)
5x² + 20x + 15 = 5(x + 1)(x + 3)
Signs: c positive: both numbers have the sign of b. c negative: one plus, one minus.""",
'evaluation':"""1. Find two numbers with the product 21 and the sum 10.
2. Find two numbers with the product -30 and the sum 7.
3. Factorise x² + 9x + 18.
4. Factorise x² - 7x + 10.
5. Factorise x² + 2x - 24.
6. Factorise y² - 2y - 35.
7. Factorise 2x² + 18x + 28.
Answers:
1. 3 and 7
2. 10 and -3
3. (x + 3)(x + 6)
4. (x - 2)(x - 5)
5. (x + 6)(x - 4)
6. (y + 5)(y - 7)
7. 2(x² + 9x + 14) = 2(x + 2)(x + 7)""",
'conclusion':'Write x² + 10x + 9 and let one student name the pairs, the next choose the pair, the third write the brackets, (x + 1)(x + 9), and the fourth check by expanding. Point out that a factorisation can always be proved, so nobody has to ask whether it is right.',
'assignment':"""1. Factorise: (a) x² + 12x + 27 (b) x² - 13x + 30 (c) x² + x - 42.
2. Factorise: (a) x² - 4x - 45 (b) m² + 6m + 9 (c) 4x² - 24x + 32.
3. The area of a rectangle is x² + 12x + 20 and its length is x + 10. Find its width.
4. Correct the mistake: x² - 2x - 48 = (x - 6)(x + 8).
Answers:
1. (a) (x + 3)(x + 9) (b) (x - 3)(x - 10) (c) (x + 7)(x - 6)
2. (a) (x + 5)(x - 9) (b) (m + 3)² (c) 4(x² - 6x + 8) = 4(x - 2)(x - 4)
3. x + 2, because (x + 10)(x + 2) = x² + 12x + 20
4. (x + 6)(x - 8); the given product is x² + 2x - 48."""})
Y.new(3,9,[O[14]],{'topic':'Everyday Statistics','subtopic':'Ordered data, quartiles, interquartile range and box plots','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. arrange data in order and find the range and the median
2. find the lower and the upper quartile and the interquartile range
3. draw a box plot from the five numbers
4. compare two groups with their box plots""",
'materials':'11 slips of paper with the numbers of Example 1, squared paper or lines ruled by hand, rulers',
'previous_knowledge':'Students can arrange data in a frequency table, read charts and find the median of a set of numbers.',
'introduction':"""Say: "Two bus drivers wrote down how long each trip to town took. For both, the median is 30 minutes. The first needed from 28 to 32 minutes, the second from 15 to 70 minutes. You have an examination at 9 o'clock. With whom do you travel?" Students choose the first. "So the middle is not everything. We must also know how far the values are spread out.\"""",
'presentation':"""Step 1: Order, range, median. Example 1: eleven students wrote down how many minutes they spent on homework:
30, 12, 45, 20, 60, 18, 35, 25, 15, 40, 32
Eleven students take the slips and stand in order of size:
12, 15, 18, 20, 25, 30, 32, 35, 40, 45, 60
Range = largest value - smallest value = 60 - 12 = 48 minutes
Median (Q₂): the middle value. With 11 values it is the 6th: 30 minutes.

Step 2: Quartiles. The quartiles cut each half once more, so that we get four parts. Leave the median out:
lower half: 12, 15, 18, 20, 25. Its middle is the lower quartile, Q₁ = 18
upper half: 32, 35, 40, 45, 60. Its middle is the upper quartile, Q₃ = 40
Draw Figure 1.
Interquartile range (IQR) = Q₃ - Q₁ = 40 - 18 = 22 minutes
It tells how widely the middle half of the values is spread. One very large value changes the range, but not the IQR.

Step 3: An even number of values. Example 2: the masses of 8 tubers of yam in kg:
5, 3, 9, 4, 2, 8, 3, 6
In order: 2, 3, 3, 4 | 5, 6, 8, 9
Median = (4 + 5) ÷ 2 = 4.5
Four values in each half: Q₁ = (3 + 3) ÷ 2 = 3 and Q₃ = (6 + 8) ÷ 2 = 7
IQR = 7 - 3 = 4 kg; range = 9 - 2 = 7 kg
End of the first period.

Step 4: The box plot. A box plot is a picture of five numbers: smallest value, Q₁, median, Q₃, largest value. For Example 1 they are 12, 18, 30, 40, 60. Draw Figure 2:
1. Rule a number line with an even scale, here from 0 to 60.
2. Above it mark the five numbers with short upright strokes.
3. Draw a box from Q₁ to Q₃. The median is a line across the box.
4. Draw a line from the box to the smallest and one to the largest value. These lines are called whiskers.
The box holds the middle half of the data, each whisker about a quarter. A longer whisker means a wider spread, not more students.

Step 5: Comparing. Draw Figure 3: marks out of 30 in two classes. The five numbers of each class are
JSS 2A: 8, 14, 18, 22, 28
JSS 2B: 4, 12, 19, 26, 30
Medians: 18 and 19, nearly the same.
IQR: 22 - 14 = 8 and 26 - 12 = 14.
The middle is about the same, but the marks in 2B are spread much wider: about a quarter of 2B has 12 marks or fewer.

Step 6: Own data. Groups count the letters of their full names and draw the box plot.

Board summary:
First arrange the data in order.
Range = largest - smallest
Median Q₂: the middle value
Lower quartile Q₁: the middle of the lower half. Upper quartile Q₃: the middle of the upper half. (With an odd number of values leave the median out of both halves.)
Interquartile range IQR = Q₃ - Q₁
12, 15, 18, 20, 25, 30, 32, 35, 40, 45, 60: Q₁ = 18, Q₂ = 30, Q₃ = 40, IQR = 22, range = 48
Box plot (Figure 2): scale, box from Q₁ to Q₃, line at the median, whiskers to the smallest and the largest value.
Long box: values widely spread. Short box: values close together.""",
'evaluation':"""1. What are the five numbers of a box plot?
2. Arrange and find the median: 9, 4, 12, 7, 15, 6, 10.
3. Find Q₁, Q₃ and the interquartile range of the data in number 2.
4. Find the range of the data in number 2.
5. A box plot has Q₁ = 25 and Q₃ = 42. Find the IQR.
6. Which part of a box plot holds the middle half of the data?
7. Why is the IQR sometimes better than the range?
Answers:
1. Smallest value, lower quartile, median, upper quartile, largest value.
2. 4, 6, 7, 9, 10, 12, 15: median 9
3. Q₁ = 6, Q₃ = 12, IQR = 6
4. 15 - 4 = 11
5. 17
6. The box
7. One very large or very small value changes the range, but not the IQR.""",
'conclusion':'Go back to the two bus drivers and let a student sketch both box plots in the air: a short box and a very long one. Ask the class to finish the sentence: "The median tells us ..., the interquartile range tells us ..." (the middle; how widely the middle half is spread).',
'assignment':"""1. The ages of 11 players are 14, 17, 15, 13, 18, 14, 16, 15, 19, 13, 16. Find the median, Q₁, Q₃ and the IQR.
2. Draw the box plot for number 1 with a scale from 12 to 20.
3. The rain on 8 days in mm: 4, 0, 12, 7, 20, 3, 9, 5. Find the five numbers and the IQR.
4. Shop A sells between 20 and 40 loaves a day with an IQR of 4; shop B sells between 10 and 60 with an IQR of 25. Which shop can plan its baking more easily? Why?
Answers:
1. In order: 13, 13, 14, 14, 15, 15, 16, 16, 17, 18, 19. Median 15, Q₁ = 14, Q₃ = 17, IQR = 3
2. Whiskers end at 13 and 19, box from 14 to 17, line at 15.
3. In order: 0, 3, 4, 5, 7, 9, 12, 20. The numbers are 0, 3.5, 6, 10.5, 20; IQR = 7
4. Shop A: its sales hardly change from day to day."""})
Y.save()
S=Set('j2-maths-2025');I='j2-maths-2025-'
sq=lambda x:f'{x*x+1e-12:.2f}';rt=lambda x:f'{sqrt(x)+1e-12:.3f}'
T1=[['']+[str(c) for c in range(7)]]+[[f'{4+r/10:.1f}']+[sq(4+r/10+c/100) for c in range(7)] for r in range(6)]
F=Figure();F.table(T1,firstcol=True,w=392,x=4,widths=[1]+[1.02]*7,fills={(3,4):'mblue'})
F.text(200,F.b[3]+16,'row 4.2, column 3: 4.23² = 17.89',bold=True)
S.add(I+'1-08',1,F,'A piece of the table of squares','Rows 4.0 to 4.5 and columns 0 to 6. The number in row 4.2 and column 3, 17.89, is shaded.')
F=Figure();F.text(200,12,'numbers from 1 to 9.99',bold=True)
F.table([['']+[str(c) for c in range(5)]]+[[f'{4+r/10:.1f}']+[rt(4+r/10+c/100) for c in range(5)] for r in range(4)],firstcol=True,y=26,w=340,x=30,fills={(3,4):'mblue'})
y=F.b[3]+20;F.text(200,y,'numbers from 10 to 99.9',bold=True)
F.table([['']+[str(c) for c in range(5)]]+[[str(40+r)]+[rt(40+r+c/10) for c in range(5)] for r in range(4)],firstcol=True,y=y+14,w=340,x=30,fills={(3,4):'mblue'})
S.add(I+'1-08',2,F,'Two pieces of the table of square roots','Above, the rows 4.0 to 4.3 for numbers from 1 to 9.99; row 4.2, column 3 shows 2.057. Below, the rows 40 to 43 for numbers from 10 to 99.9; row 42, column 3 shows 6.504.')
def tm(a,m):h=a//60;return f'{(a+m)//60:02d}:{(a+m)%60:02d}'
OFF=[0,90,210,255,345];ST=[390,555,780]
F=Figure();F.table([['Leaves / arrives','Bus 1','Bus 2','Bus 3']]+[[t]+[tm(s,o) for s in ST] for t,o in zip(['Minna','Bida','Mokwa','Jebba','Ilorin'],OFF)],firstcol=True,widths=[1.7,1,1,1],w=360,x=20)
S.add(I+'1-08',3,F,'A bus timetable','A table with the towns Minna, Bida, Mokwa, Jebba and Ilorin in rows and three buses in columns. Bus 1 runs from 06:30 to 12:15, Bus 2 from 09:15 to 15:00, Bus 3 from 13:00 to 18:45.')
assert [sq(x) for x in(4.23,4.05,4.4,4.36,4.14,4.32)]==['17.89','16.40','19.36','19.01','17.14','18.66'],[sq(x) for x in(4.23,4.05,4.4,4.36,4.14,4.32)]
assert [rt(x) for x in(4.23,42.3,4.12,41.2,4.31,43.1,50)]==['2.057','6.504','2.030','6.419','2.076','6.565','7.071'],[rt(x) for x in(4.23,42.3,4.12,41.2,4.31,43.1,50)]
assert tm(555,90)=='10:45' and tm(390,345)=='12:15' and tm(555,345)=='15:00' and tm(780,255)=='17:15' and tm(390,345+40)=='12:55'
# factorising
F=Figure();u=20;X=6.2*u;x0=90;y0=34
F.rect(x0,y0,X,X,fill='mblue');F.text(x0+X/2,y0+X/2,'x²',size=20,bold=True,halo=False)
for i in range(5):F.rect(x0+X+i*u,y0,u,X,fill='lgreen')
for j in range(2):
    F.rect(x0,y0+X+j*u,X,u,fill='lred')
    for i in range(5):F.rect(x0+X+i*u,y0+X+j*u,u,u,fill='white')
F.text(x0+X/2,y0-12,'x',bold=True);F.text(x0+X+2.5*u,y0-12,'5',bold=True);F.text(x0-12,y0+X/2,'x',bold=True);F.text(x0-12,y0+X+u,'2',bold=True)
for _x,_y,_t in((x0+X+2.5*u,y0+X/2,'5x'),(x0+X/2,y0+X+u,'2x'),(x0+X+2.5*u,y0+X+u,'10')):F.rect(_x-15,_y-12,30,24,r=4,fill='white',sw=1.4);F.text(_x,_y,_t,size=17,bold=True,halo=False)
F.text(200,y0+X+2*u+22,'area = x² + 5x + 2x + 10 = (x + 5)(x + 2)')
S.add(I+'2-03',1,F,'x² + 7x + 10 as a rectangle','A rectangle made of one large square x², five upright strips, two lying strips and ten small squares. Its sides are x + 5 and x + 2.')
F=Figure()
for (i,j),(t,f) in {(0,0):('x²','mblue'),(1,0):('−3x','lred'),(0,1):('7x','lgreen'),(1,1):('−21','lgrey')}.items():F.rect(130+i*100,40+j*60,100,60,fill=f);F.text(180+i*100,70+j*60,t,size=18,bold=True,halo=False)
F.text(180,24,'x',size=18,bold=True);F.text(280,24,'−3',size=18,bold=True);F.text(112,70,'x',size=18,bold=True);F.text(108,130,'7',size=18,bold=True)
F.text(200,184,'x² − 3x + 7x − 21 = x² + 4x − 21')
S.add(I+'2-03',2,F,'The box for x² + 4x − 21','A box with x and −3 above and x and 7 at the side. The fields are x², −3x, 7x and −21.')
# quartiles
import statistics as st
def five(L):
    L=sorted(L);n=len(L);h=n//2;return [L[0],st.median(L[:h]),st.median(L),st.median(L[-h:]),L[-1]]
E1=[30,12,45,20,60,18,35,25,15,40,32];assert five(E1)==[12,18,30,40,60]
assert five([5,3,9,4,2,8,3,6])==[2,3,4.5,7,9] and five([9,4,12,7,15,6,10])==[4,6,9,12,15] and five([14,17,15,13,18,14,16,15,19,13,16])==[13,14,15,17,19] and five([4,0,12,7,20,3,9,5])==[0,3.5,6,10.5,20]
F=Figure();v=sorted(E1)
for i,a in enumerate(v):
    x=26+i*34.8;q=i in(2,5,8);F.rect(x-15,30,30,32,r=4,fill={2:'lgreen',5:'mblue',8:'lgreen'}.get(i,'none'),sw=3 if q else 2);F.text(x,46,str(a),size=15,bold=q,halo=False)
    if q:F.arrow(x,96,x,66);F.text(x,108,{2:'Q₁ = 18',5:'median = 30',8:'Q₃ = 40'}[i],bold=True)
for a,b,t in((0,4,'lower half'),(6,10,'upper half')):
    xa,xb=26+a*34.8-15,26+b*34.8+15;F.line(xa,22,xb,22);F.line(xa,22,xa,27);F.line(xb,22,xb,27);F.text((xa+xb)/2,10,t)
S.add(I+'3-09',1,F,'Eleven values, the median and the quartiles','The numbers 12, 15, 18, 20, 25, 30, 32, 35, 40, 45, 60 in a row. 30 is the median. 18, the middle of the lower half, is Q₁; 40, the middle of the upper half, is Q₃.')
def scale(F,lo,hi,step,y,x=30,w=340):
    f=lambda a:x+(a-lo)/(hi-lo)*w
    F.line(x,y,x+w,y)
    a=lo
    while a<=hi:F.line(f(a),y-5,f(a),y+5);F.text(f(a),y+18,str(a));a+=step
    return f
def box(F,f,D,y,h=40,fill='lblue'):
    a,b,c,d,e=map(f,D);F.line(a,y,b,y);F.line(d,y,e,y);F.line(a,y-10,a,y+10);F.line(e,y-10,e,y+10);F.rect(b,y-h/2,d-b,h,fill=fill);F.line(c,y-h/2,c,y+h/2,w=4)
F=Figure();f=scale(F,0,60,10,150);box(F,f,[12,18,30,40,60],90)
for a,t,y in((12,'smallest\n12',38),(18,'Q₁\n18',38),(30,'median\n30',38),(40,'Q₃\n40',38),(60,'largest\n60',38)):
    dx=-22 if a==12 else 8 if a==18 else 0;F.text(f(a)+dx,y,t);F.line(f(a)+dx*.7,y+18,f(a),(78 if a in(12,60) else 69),w=1.2,dash='3 3')
F.text(200,188,'minutes of homework')
S.add(I+'3-09',2,F,'Box plot of the homework times','A scale from 0 to 60 minutes. Above it a box from 18 to 40 with a thick line at 30; whiskers go to 12 at the left and to 60 at the right.')
F=Figure();f=scale(F,0,30,5,160,x=64,w=310);box(F,f,[8,14,18,22,28],36,h=36);box(F,f,[4,12,19,26,30],104,h=36,fill='lgreen')
F.text(28,36,'JSS 2A',bold=True);F.text(28,104,'JSS 2B',bold=True);F.text(219,196,'marks out of 30')
S.add(I+'3-09',3,F,'Marks of two classes','Two box plots over one scale from 0 to 30. JSS 2A: 8, 14, 18, 22, 28. JSS 2B: 4, 12, 19, 26, 30; its box and whiskers are longer.')
S.save()
# factorising checked by expanding
def ex(k,p,q):return (k,k*(p+q),k*p*q)
for c,(k,p,q) in {(1,7,10):(1,2,5),(1,11,24):(1,3,8),(1,-10,16):(1,-2,-8),(1,4,-21):(1,7,-3),(1,-7,-18):(1,2,-9),(1,7,-18):(1,-2,9),(5,20,15):(5,1,3),(1,15,54):(1,6,9),(1,-15,54):(1,-6,-9),(1,3,-54):(1,9,-6),(1,-3,-54):(1,-9,6),(1,9,18):(1,3,6),(1,-7,10):(1,-2,-5),(1,2,-24):(1,6,-4),(1,-2,-35):(1,5,-7),(2,18,28):(2,2,7),(1,10,9):(1,1,9),(1,12,27):(1,3,9),(1,-13,30):(1,-3,-10),(1,1,-42):(1,7,-6),(1,-4,-45):(1,5,-9),(1,6,9):(1,3,3),(4,-24,32):(4,-2,-4),(1,12,20):(1,10,2),(1,-2,-48):(1,6,-8),(1,2,-48):(1,-6,8)}.items():assert ex(k,p,q)==c,(c,k,p,q)
assert 10+-3==7 and 10*-3==-30 and 1500+2600==4100 and 800+1500+4500==6800
