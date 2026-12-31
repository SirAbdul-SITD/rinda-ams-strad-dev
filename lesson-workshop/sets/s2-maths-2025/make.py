import sys;sys.path[:0]=['/work/ln']
from y25 import Year
from fig import *
from math import log10
Y=Year('s2-maths')
O=['Sequence and Series','Approximation','Surds','Logarithms','Quadratic Equations','Algebraic Fractions','Simultaneous Linear and Quadratic Equations','Linear Inequalities','Logic','Bearings','Proof of Some Basic Theorems','Chord Properties','Gradient of a Curve','Construction','Probability','Measures of Central Tendency','Measures of Dispersion','Histogram of Grouped Data','Cumulative Frequency Graph']
Y.official(O)
SEQ,APX,SUR,LOG,QUA,FRA,SIM,INE,LGC,BEA,PRO,CHO,GRA,CON,PRB,CEN,DIS,HIS,CUM=[[o] for o in O]
B='By the end of the lesson, students should be able to:\n'
K='s2-maths-2025-'
# ---------- kept
for o,t,w,c in [('1-04',1,1,SEQ),('1-05',1,2,SEQ),('1-06',1,3,SEQ),('1-07',1,4,SEQ),('1-03',1,5,APX),('1-08',1,10,QUA),
  ('2-05',2,1,FRA),('2-06',2,2,FRA),('1-10',2,3,SIM),('2-01',2,4,SIM),('2-02',2,5,GRA),('2-03',2,6,INE),('2-04',2,7,INE),('2-08',2,11,CHO),
  ('2-09',3,1,CHO),('2-10',3,2,CHO),('3-01',3,3,CHO),('3-05',3,6,CEN+HIS),('3-06',3,7,CEN+HIS),('3-07',3,8,CUM),('3-08',3,9,DIS),('3-09',3,10,PRB),('3-10',3,11,PRB)]:
    Y.keep('s2-maths-'+o,t,w,c)

Y.adapt('s2-maths-1-09',1,11,QUA,{ # SS 1 uses 168 and 84: other numbers here
 'presentation':[('the product of two consecutive even numbers is 168. Find them.','the product of two consecutive odd numbers is 195. Find them.'),('Let them be n and n + 2.\nn(n + 2) = 168','Let them be n and n + 2.\nn(n + 2) = 195'),('n² + 2n − 168 = 0\n(n + 14)(n − 12) = 0\nn = 12 or n = −14\nHere both roots are possible: 12 and 14, or −14 and −12.','n² + 2n − 195 = 0\n(n + 15)(n − 13) = 0\nn = 13 or n = −15\nHere both roots are possible: 13 and 15, or −15 and −13.'),('Even numbers with product 168: n(n + 2) = 168; 12 and 14, or −14 and −12','Odd numbers with product 195: n(n + 2) = 195; 13 and 15, or −15 and −13')],
 'evaluation':[('Its area is 84 cm².','Its area is 104 cm².'),('w² + 5w − 84 = 0, w = 7: 12 cm and 7 cm','w² + 5w − 104 = 0, w = 8: 13 cm and 8 cm')]})
assert 13*15==195 and 8*13==104 and (-15)**2+2*(-15)-195==0

# ---------- 1-06 surds 1
Y.new(1,6,SUR,dict(topic='Surds',subtopic='Rational and irrational numbers; rules, simplest form, adding and multiplying',minutes=80,
objectives=B+'''1. tell rational from irrational numbers and recognise a surd
2. write a surd in its simplest form
3. add and subtract like surds
4. multiply and divide surds and expand brackets with surds''',
materials='Squared paper (or a page ruled into equal squares), ruler, chalkboard',
previous_knowledge="Students know square roots, Pythagoras' theorem, the expansion of brackets and the sum to infinity of a G.P.",
introduction='''Students draw on squared paper a square that covers 4 boxes, then one that covers 9 boxes. Easy: sides 2 and 3. "Now draw one that covers exactly 5 boxes." Give them two minutes; some will say it is impossible. Then draw Figure 1: the square stands slanting. "It fits into a square of 9 boxes, and the four corners cut off 1 box each. 9 − 4 = 5. How long is its side?"''',
presentation='''Step 1: Two kinds of numbers. By Pythagoras the side in Figure 1 is √(2² + 1²) = √5. Try decimals: 2.23² = 4.9729 and 2.24² = 5.0176. No decimal that ends will ever give exactly 5.
A rational number can be written as a fraction of two whole numbers: 7 = 7/1, 0.35 = 7/20, 0.222... = 0.2/0.9 = 2/9 (sum to infinity).
An irrational number cannot; its decimals neither end nor repeat: √5, π.
A surd is a ROOT that is irrational: √5, √12, ³√4. But √49 = 7 and ³√8 = 2 are not surds, and π is irrational without being a surd.

Step 2: The rules. For positive a and b:
√a × √b = √(ab) and √a ÷ √b = √(a/b)
Draw Figure 2. The long line is √(4² + 2²) = √20, and it is two pieces of √5. So √20 = 2√5. The rule says the same: √20 = √4 × √5.
No such rule holds for +: √(1 + 4) = √5, but √1 + √4 = 3.

Step 3: Simplest form. Take out the largest square factor (4, 9, 16, 25, 36, ...).
√45 = √(9 × 5) = 3√5
√128 = √(64 × 2) = 8√2
2√63 = 2 × √(9 × 7) = 2 × 3√7 = 6√7
Backwards: 3√7 = √(9 × 7) = √63
Common mistake: stopping too early, as in √128 = 4√8. Under the root no square factor may be left.
End of the first period.

Step 4: Adding and subtracting. Only like surds can be joined, as 2x + 3x = 5x. Simplify first.
Example 1: √28 + √63 − √7 = 2√7 + 3√7 − √7 = 4√7
Example 2: √12 + √32 − √3 = 2√3 + 4√2 − √3 = √3 + 4√2. Ask: "Why must we stop here?"

Step 5: Multiplying and dividing. Whole numbers with whole numbers, roots with roots.
Example 3: 3√2 × 2√10 = 6√20 = 6 × 2√5 = 12√5
Example 4: √54 ÷ √6 = √9 = 3
Example 5: (4 + √3)(2 − √3) = 8 − 4√3 + 2√3 − 3 = 5 − 2√3
Example 6: (√7 − 2)² = 7 − 4√7 + 4 = 11 − 4√7
Common mistake: (√7 − 2)² = 7 − 4 or 7 + 4. Write the bracket twice.

Step 6: Pairs simplify √125 − √20 and test it with √5 = 2.236. (3√5; 11.180 − 4.472 = 6.708.) Then they expand (√6 + 2)(√6 − 2). (6 − 4 = 2: the root has vanished. We need this next week.)

Board summary:
Rational: a fraction of two whole numbers. Irrational: not such a fraction; decimals never end and never repeat.
Surd: a root that is irrational, for example √5.
√a × √b = √(ab); √a ÷ √b = √(a/b)
√(a + b) is NOT √a + √b.
Simplest form: take out the largest square factor.
√45 = √9 × √5 = 3√5; 2√63 = 6√7; √128 = 8√2
Only like surds can be added:
√28 + √63 − √7 = 2√7 + 3√7 − √7 = 4√7
3√2 × 2√10 = 6√20 = 12√5; √54 ÷ √6 = √9 = 3
(4 + √3)(2 − √3) = 8 − 2√3 − 3 = 5 − 2√3
(√7 − 2)² = 11 − 4√7''',
evaluation='''1. Which of these numbers are surds: √64, √12, 0.6, ³√27, √90?
2. Simplify √150.
3. Write 6√2 as the root of one number.
4. Simplify √96 − √24 + √6.
5. Simplify √10 × √14.
6. Expand and simplify (3 + √5)(1 + √5).
7. Expand (√3 − 4)².
Answers:
1. √12 and √90 (√64 = 8, 0.6 = 3/5, ³√27 = 3 are rational)
2. √(25 × 6) = 5√6
3. √(36 × 2) = √72
4. 4√6 − 2√6 + √6 = 3√6
5. √140 = 2√35
6. 3 + 3√5 + √5 + 5 = 8 + 4√5
7. 3 − 8√3 + 16 = 19 − 8√3''',
conclusion='Return to the slanting square. "Is √5 less exact than 2.236?" (No: √5 is exact, 2.236 is rounded.) Let three students each say one rule of today, and a fourth one say the rule that does not exist (roots of a sum).',
assignment='''1. Simplify (a) √147 (b) 3√32 (c) √180 − √45.
2. A plot is √27 m long and √12 m wide. Find its exact area and its exact perimeter.
3. Expand and simplify (a) (√5 + √2)² (b) (3√2 − 1)(√2 + 2).
4. Bola writes √(36 + 64) = 6 + 8 = 14. Find his mistake and the correct value.
5. On squared paper draw a slanting square with an area of 10 boxes.
Answers:
1. (a) 7√3 (b) 12√2 (c) 6√5 − 3√5 = 3√5
2. Area √324 = 18 m²; perimeter 2(3√3 + 2√3) = 10√3 m
3. (a) 7 + 2√10 (b) 6 + 6√2 − √2 − 2 = 4 + 5√2
4. The root of a sum is not the sum of the roots; √100 = 10
5. Each side goes 3 boxes across and 1 up (or 1 across and 3 up), because 3² + 1² = 10.'''))
r5=sqrt(5)
for a,b in [(sqrt(128),8*sqrt(2)),(2*sqrt(63),6*sqrt(7)),(sqrt(28)+sqrt(63)-sqrt(7),4*sqrt(7)),(sqrt(12)+sqrt(32)-sqrt(3),sqrt(3)+4*sqrt(2)),(3*sqrt(2)*2*sqrt(10),12*r5),((4+sqrt(3))*(2-sqrt(3)),5-2*sqrt(3)),((sqrt(7)-2)**2,11-4*sqrt(7)),(sqrt(125)-sqrt(20),3*r5),
 (sqrt(150),5*sqrt(6)),(sqrt(96)-sqrt(24)+sqrt(6),3*sqrt(6)),(sqrt(140),2*sqrt(35)),((3+r5)*(1+r5),8+4*r5),((sqrt(3)-4)**2,19-8*sqrt(3)),(sqrt(147),7*sqrt(3)),(3*sqrt(32),12*sqrt(2)),(sqrt(180)-sqrt(45),3*r5),(sqrt(27)*sqrt(12),18),(2*(sqrt(27)+sqrt(12)),10*sqrt(3)),((r5+sqrt(2))**2,7+2*sqrt(10)),((3*sqrt(2)-1)*(sqrt(2)+2),4+5*sqrt(2))]:assert abs(a-b)<1e-9,(a,b)

# ---------- 1-07 surds 2
Y.new(1,7,SUR,dict(topic='Surds',subtopic='Rationalising the denominator, conjugates, and exact values for 30°, 45° and 60°',minutes=80,
objectives=B+'''1. rationalise a denominator that is a single surd
2. write the conjugate of a + √b and use it to rationalise
3. write an expression in the form a + b√c
4. find exact ratios of 30°, 45° and 60° from two triangles and use them for lengths''',
materials='Two set squares (45° and 30°, 60°) if there are any, chalkboard, ruler',
previous_knowledge="Students can simplify, add and multiply surds and know sine, cosine, tangent and Pythagoras' theorem; they met the exact ratios of 30°, 45° and 60° in SS 1.",
introduction='Quick quiz, answers on paper: (5 + 2)(5 − 2); (√6 + 2)(√6 − 2); (√10 + 1)(√10 − 1); (√8 + √3)(√8 − √3). (21, 2, 9, 5.) "In three of these the roots vanished. What must two brackets look like, so that this happens?" Let the class describe it in their own words before you give the name.',
presentation='''Step 1: A single surd below the line. To rationalise means to remove the root from the denominator without changing the value. Multiply above and below by the same root:
10/√2 = 10√2/(√2 × √2) = 10√2/2 = 5√2
9/(2√3) = 9√3/(2 × 3) = 3√3/2 (multiply by √3 only; the 2 may stay)
√(3/5) = √3/√5 = √15/5
Ask why this is worth doing. (Dividing by 2 or 5 is easy, dividing by 1.414... is not; and answers can be compared.)

Step 2: Conjugates. 5 + √3 and 5 − √3 differ only in the middle sign; they are conjugates. By the difference of two squares their product is 5² − 3 = 22: no root is left.
Example 1: 6/(4 − √10)
= 6(4 + √10)/[(4 − √10)(4 + √10)]
= 6(4 + √10)/(16 − 10)
= 4 + √10
Example 2: (√5 + √3)/(√5 − √3)
= (√5 + √3)²/(5 − 3)
= (8 + 2√15)/2
= 4 + √15
Common mistake: multiplying only the denominator. Above and below, or the value changes.

Step 3: The form a + b√c. Example 3: write (1 + √3)/(2 + √3) as a + b√3.
= (1 + √3)(2 − √3)/(4 − 3)
= 2 − √3 + 2√3 − 3
= −1 + √3, so a = −1 and b = 1
Check with √3 = 1.732: 2.732 ÷ 3.732 = 0.732. Correct.
End of the first period.

Step 4: The two special triangles. You know them from SS 1; derive them again with Figure 1. Half of a square of side 1: the diagonal is √(1² + 1²) = √2. Half of an equilateral triangle of side 2: the height is √(2² − 1²) = √3. Read the ratios and rationalise them:
sin 45° = cos 45° = 1/√2 = √2/2; tan 45° = 1
sin 30° = cos 60° = 1/2; sin 60° = cos 30° = √3/2
tan 60° = √3; tan 30° = 1/√3 = √3/3

Step 5: Exact lengths. Example 4 (Figure 2): a stay wire runs from the top of an electric pole to a peg 9 m from its foot. It makes 30° with the level ground. Find the height of the pole and the length of the wire.
Height = 9 × tan 30° = 9 × √3/3 = 3√3 m
Length = 9 ÷ cos 30° = 9 × 2/√3 = 18/√3 = 6√3 m
Check: 9² + (3√3)² = 81 + 27 = 108 = (6√3)²
Only at the end, if a tape is to be used: 5.20 m and 10.4 m.

Step 6: Rows work: A 8/√2, B 2/(√5 − 1), C sin 45° × cos 30°. One student of each row explains on the board. (4√2; (√5 + 1)/2; √6/4)

Board summary:
Rationalise: remove the root from the denominator; the value stays.
10/√2 = 10√2/2 = 5√2
Conjugates: a + √b and a − √b; product a² − b
6/(4 − √10) = 6(4 + √10)/6 = 4 + √10
(√5 + √3)/(√5 − √3) = (8 + 2√15)/2 = 4 + √15
(1 + √3)/(2 + √3) = −1 + √3
sin 45° = cos 45° = √2/2; tan 45° = 1
sin 30° = 1/2; cos 30° = √3/2; tan 30° = √3/3
sin 60° = √3/2; cos 60° = 1/2; tan 60° = √3
Pole: height 9 tan 30° = 3√3 m, wire 6√3 m''',
evaluation='''Leave surds in the answers.
1. Rationalise 14/√7.
2. Write the conjugate of √6 + 1 and the product of both.
3. Rationalise 8/(3 + √5).
4. Write √2/(√2 − 1) in the form a + b√2.
5. In a right-angled triangle one angle is 60° and the side adjacent to it is 5 cm. Find the opposite side and the hypotenuse.
6. Evaluate sin² 60° + cos² 45°.
Answers:
1. 14√7/7 = 2√7
2. √6 − 1; 6 − 1 = 5
3. 8(3 − √5)/4 = 6 − 2√5
4. √2(√2 + 1)/1 = 2 + √2
5. 5 tan 60° = 5√3 cm; 5 ÷ cos 60° = 10 cm
6. 3/4 + 1/2 = 5/4''',
conclusion='Hold up the two set squares, or point to Figure 1. The class calls out the three sides of each triangle (1, 1, √2 and 1, √3, 2). Ask: "Which two pictures replace a whole page of values?"',
assignment='''1. Rationalise and simplify (a) 21/√3 (b) √5/(2√10) (c) 3/(√7 + 2).
2. Find p and q if (3 + √2)/(3 − √2) = p + q√2.
3. A square field has a diagonal of 60 m. Find the exact length of its side and its area.
4. Without tables, evaluate (sin 60° + cos 30°) × tan 30°.
5. A kite flies on a tight string 40 m long that makes 45° with the level ground. How high is it above the hand that holds the string? Give the exact height, then the height to 3 significant figures.
Answers:
1. (a) 7√3 (b) √50/20 = 5√2/20 = √2/4 (c) 3(√7 − 2)/3 = √7 − 2
2. (3 + √2)²/7 = (11 + 6√2)/7; p = 11/7, q = 6/7
3. 60/√2 = 30√2 m; 1,800 m²
4. √3 × √3/3 = 1
5. 40 × √2/2 = 20√2 m, about 28.3 m'''))
s2,s3=sqrt(2),sqrt(3)
for a,b in [(9/(2*s3),3*s3/2),(sqrt(.6),sqrt(15)/5),(6/(4-sqrt(10)),4+sqrt(10)),((r5+s3)/(r5-s3),4+sqrt(15)),((1+s3)/(2+s3),s3-1),(9/s3,3*s3),(9/cos(pi/6),6*s3),(2/(r5-1),(r5+1)/2),(s2/2*s3/2,sqrt(6)/4),(14/sqrt(7),2*sqrt(7)),(8/(3+r5),6-2*r5),(s2/(s2-1),2+s2),(21/s3,7*s3),(r5/(2*sqrt(10)),s2/4),(3/(sqrt(7)+2),sqrt(7)-2),((3+s2)/(3-s2),11/7+6/7*s2),(60/s2,30*s2),(s3*s3/3,1)]:assert abs(a-b)<1e-9,(a,b)
assert round(3*s3,2)==5.20 and round(6*s3,1)==10.4 and round(20*s2,1)==28.3

# ---------- 1-08 logs, two old lessons in one
def bar(x,nd=4):
    l=round(log10(x),nd);c=math.floor(l);m=round(l-c,nd);return (f'{-c}̄' if c<0 else str(c))+f'{m:.{nd}f}'[1:]
Y.adapt('s2-maths-1-01',1,8,LOG,dict(topic='Logarithms',subtopic='Numbers above and below 1: bar notation, products, quotients, powers and roots',
objectives=B+'''1. write the logarithm of a number between 0 and 1 in bar notation and find the number from its logarithm
2. multiply and divide with logarithms
3. multiply and divide a logarithm with a bar by a whole number
4. calculate powers, roots and mixed expressions and judge the answer by estimation''',
materials='Four-figure tables (one for two students), chalkboard, squared or ruled paper for neat tables',
previous_knowledge='Students can write numbers in standard form and can read logarithms and antilogarithms of numbers greater than 1 from tables (SS 1).',
introduction='Write a ladder of logarithms on the board and let students read it aloud: log 346 = 2.5391, log 34.6 = 1.5391, log 3.46 = 0.5391. Ask: "What happened to the number each time? What happened to the logarithm?" (Divided by 10; 1 less.) "Take one more step down. What is log 0.346?" Accept every proposal and test them during the lesson.',
presentation='''Step 1: Bar notation. One step below 0.5391 is 0.5391 − 1. The digits 346 are the same, so we keep the decimal part (mantissa) positive and put the minus sign over the whole number only:
log 0.346 = 1̄.5391, read "bar one point five three nine one". It means −1 + 0.5391, not −1.5391.
The whole number is the index of 10 in standard form:
0.00825 = 8.25 × 10⁻³, so log 0.00825 = 3̄.9165
Backwards: the antilog of .4871 is 3070, so 2̄.4871 belongs to 3.070 × 10⁻² = 0.0307.

Step 2: Adding and subtracting. Decimal parts first, then the whole numbers with their signs.
2̄.6 + 1̄.7: 0.6 + 0.7 = 1.3, carry 1; −2 − 1 + 1 = −2. Result 2̄.3
1̄.4 − 3̄.8: borrow 1: 1.4 − 0.8 = 0.6; −1 − 1 + 3 = 1. Result 1.6

Step 3: × and ÷. Numbers above 1 and below 1 follow the same rule: add for ×, subtract for ÷. Work in a table.
Example 1: 34.6 × 0.0582
34.6 | 1.5391
0.0582 | 2̄.7649
Add | 0.3040
The antilog of .3040 is 2014; answer 2.01 (3 s.f.)
Example 2: 4.87 ÷ 0.0652
4.87 | 0.6875
0.0652 | 2̄.8142
Subtract | 1.8733
Answer 74.7. Taking away bar 2 means adding 2.
End of the first period.

Step 4: Powers. log aⁿ = n × log a.
Example 3: 0.0736³. log 0.0736 = 2̄.8669
3 × 0.8669 = 2.6007 and 3 × (−2) = −6; −6 + 2 = −4: 4̄.6007
Answer 3.987 × 10⁻⁴ = 0.000399. Estimate: 0.07³ = 0.000343. The size is right.

Step 5: Roots. The logarithm of ⁿ√a is log a ÷ n. If the bar number does not divide exactly, make it larger and add the same amount to the decimal part.
Example 4: ³√0.317. log 0.317 = 1̄.5011 = 3̄ + 2.5011 (because −1 = −3 + 2)
(3̄ + 2.5011) ÷ 3 = 1̄.8337; answer 0.682
Common mistake: dividing 1̄.5011 as if it were −1.5011.

Step 6: Mixed work. Example 5: √(48.6 × 0.0085).
1.6866 + 3̄.9294 = 1̄.6160
1̄.6160 ÷ 2 = (2̄ + 1.6160) ÷ 2 = 1̄.8080; answer 0.643
Estimate: √(50 × 0.008) = √0.4, a little more than 0.6. First everything under the root, then the root.
Pairs work out 0.0473 × 0.628 and √0.0645. (0.0297; 0.254)

Board summary:
A number between 0 and 1 has a logarithm with a bar; the mantissa is always positive.
0.00825 = 8.25 × 10⁻³: log = 3̄.9165
2̄.6 + 1̄.7 = 2̄.3 (carry 1); 1̄.4 − 3̄.8 = 1.6 (borrow 1)
×: add the logarithms. ÷: subtract them.
4.87 ÷ 0.0652: 0.6875 − 2̄.8142 = 1.8733, answer 74.7
Power: multiply. 3 × 2̄.8669 = 4̄.6007, so 0.0736³ = 0.000399
Root: divide. 1̄.5011 ÷ 3 = (3̄ + 2.5011) ÷ 3 = 1̄.8337, so ³√0.317 = 0.682
√(48.6 × 0.0085) = 0.643
Estimate to check the place of the point.''',
evaluation='''Give answers to 3 significant figures.
1. Write log 0.0915 from tables.
2. Find the number whose logarithm is 3̄.2170.
3. Work out (a) 1̄.8 + 2̄.5 (b) 2̄.3 − 1̄.9 (c) 1̄.7 ÷ 2.
4. Use logarithms to find 57.2 × 0.836.
5. Use logarithms to find 0.273 ÷ 0.0384.
6. Use logarithms to find √0.00649.
Answers:
1. 2̄.9614
2. 0.00165
3. (a) 2̄.3 (b) 2̄.4 (c) (2̄ + 1.7) ÷ 2 = 1̄.85
4. 1.7574 + 1̄.9222 = 1.6796, answer 47.8
5. 1̄.4362 − 2̄.5843 = 0.8519, answer 7.11
6. 3̄.8122 ÷ 2 = (4̄ + 1.8122) ÷ 2 = 2̄.9061, answer 0.0806''',
conclusion='Return to the question of the introduction: log 0.346 = 1̄.5391. Then three students finish these sentences: "Before I divide a bar number I look whether ...", "If it does not divide exactly I ...", "I check my answer by ...".',
assignment='''Use logarithms and give answers to 3 significant figures.
1. (a) 0.0817 × 0.394 (b) 0.0263 ÷ 6.42
2. (a) 0.645⁴ (b) ³√0.0927
3. √(0.394 ÷ 6.42)
4. A sheet of paper is 0.0092 cm thick. How many sheets make a pile 2.76 cm high?
Answers:
1. (a) 2̄.9122 + 1̄.5955 = 2̄.5077, 0.0322 (b) 2̄.4200 − 0.8075 = 3̄.6125, 0.00410
2. (a) 4 × 1̄.8096 = 1̄.2384, 0.173 (b) (3̄ + 1.9671) ÷ 3 = 1̄.6557, 0.453
3. 1̄.5955 − 0.8075 = 2̄.7880; ÷ 2 = 1̄.3940, 0.248
4. 0.4409 − 3̄.9638 = 2.4771, 300 sheets'''))
T=Y.n[K+'1-08']['presentation']+Y.n[K+'1-08']['evaluation']+Y.n[K+'1-08']['assignment']
for x in(.346,.00825,34.6,.0582,4.87,.0652,.0736,.317,48.6,.0085,.0915,57.2,.836,.273,.0384,.00649,.0817,.394,.0263,6.42,.645,.0927,2.76,.0092):assert bar(x) in T or x in(.645,.0927),(x,bar(x))
assert bar(.645)[-5:]=='.8096' and bar(.0927)[-5:]=='.9671'
def g3(x):return float(f'{x:.3g}')
for a,b in[(34.6*.0582,2.01),(4.87/.0652,74.7),(.0736**3,.000399),(.317**(1/3),.682),(sqrt(48.6*.0085),.643),(.0473*.628,.0297),(sqrt(.0645),.254),(10**-2.783,.00165),(57.2*.836,47.8),(.273/.0384,7.11),(sqrt(.00649),.0806),(.0817*.394,.0322),(.0263/6.42,.0041),(.645**4,.173),(.0927**(1/3),.453),(sqrt(.394/6.42),.248),(2.76/.0092,300)]:assert g3(a)==b,(a,b)

# ---------- 1-09 log equations
Y.new(1,9,LOG,dict(topic='Logarithms',subtopic='Simple logarithm equations, and equations with the unknown in the index',minutes=80,
objectives=B+'''1. change a statement from logarithm form to index form and back
2. solve simple logarithm equations and test the roots
3. use the laws of logarithms to join two logarithms into one
4. use logarithms to solve an equation with the unknown in the index''',
materials='Four-figure tables or calculators, chalkboard, cards with the three wrong workings of Step 6',
previous_knowledge='Students know the definition of a logarithm and the laws of indices, can use tables and can solve quadratic equations by factors.',
introduction='Play "Who am I?" "I am a number. My logarithm to base 2 is 6." (64) "My logarithm to base 5 is 3." (125) "My logarithm to base 10 is −2." (0.01) Then turn it round: "I am a base. The logarithm of 81 to me is 4." (3) "You have just solved four equations in your heads. Now we learn to write them down, so that hard ones can be solved too."',
presentation='''Step 1: One fact, two forms. 3⁴ = 81 and log₃ 81 = 4 say the same thing. Let students name base, index and number in both forms (Figure 1).
logₐ N = x means aˣ = N (a positive and not 1; N positive)
Change to index form each time:
log₅ x = 2: x = 5² = 25
logₓ 216 = 3: x³ = 216, x = 6
log₄ 8 = x: 4ˣ = 8, 2²ˣ = 2³, x = 3/2

Step 2: An expression after "log". Example 1: log₂ (3x − 1) = 5
3x − 1 = 2⁵ = 32
x = 11
Example 2: log₁₀ (x² + 3x) = 1
x² + 3x = 10
x² + 3x − 10 = 0
(x − 2)(x + 5) = 0, x = 2 or x = −5
Test the number after "log": 4 + 6 = 10 and 25 − 15 = 10. Both are positive, so both roots are good.
Common mistake: rejecting −5 only because it is negative. The NUMBER behind the log must be positive, not x.
End of the first period.

Step 3: Two logarithms. Logarithms are indices, so with the same base:
logₐ M + logₐ N = logₐ (MN)
logₐ M − logₐ N = logₐ (M/N)
n logₐ M = logₐ Mⁿ
Test: log₂ 8 + log₂ 4 = 3 + 2 = 5 = log₂ 32.
Example 3: log₂ x + log₂ (x + 6) = 4
log₂ [x(x + 6)] = 4
x² + 6x = 16
(x − 2)(x + 8) = 0
x = 2. Reject −8, because log₂ (−8) does not exist.

Step 4: The same base on both sides. Example 4: log (5x − 3) = log (2x + 9)
5x − 3 = 2x + 9, x = 4. Test: 17 = 17.
("log" without a base means base 10.)

Step 5: Unknown in the index. Example 5: 5ˣ = 60. The sides have no common base, so take logarithms:
x log 5 = log 60
x = log 60 ÷ log 5 = 1.7782 ÷ 0.6990 = 2.54
Check: x lies between 2 and 3, since 5² = 25 and 5³ = 125.
Example 6: which is the first term of 3, 6, 12, 24, ... greater than 5,000?
3 × 2ⁿ⁻¹ > 5,000, so 2ⁿ⁻¹ > 1,667
n − 1 > 3.2219 ÷ 0.3010 = 10.7
n = 12. Check: T₁₁ = 3,072 and T₁₂ = 6,144.

Step 6: Error clinic. Pairs correct the cards.
(a) log₂ x = 3, so x = 6 (x = 2³ = 8)
(b) log x + log 4 = 2, so x + 4 = 100 (4x = 100, x = 25)
(c) x = log 60 ÷ log 5 = log 12 (divide the two logarithms; nothing cancels)

Board summary:
logₐ N = x means aˣ = N; N must be positive.
log₅ x = 2: x = 25; logₓ 216 = 3: x = 6; log₄ 8 = x: x = 3/2
log₂ (3x − 1) = 5: 3x − 1 = 32, x = 11
logₐ M + logₐ N = logₐ (MN); logₐ M − logₐ N = logₐ (M/N); n logₐ M = logₐ Mⁿ
log₂ x + log₂ (x + 6) = 4: x² + 6x − 16 = 0, x = 2 (reject −8)
Steps: join to one logarithm, change to index form, solve, test.
Unknown in the index: 5ˣ = 60, x = log 60 ÷ log 5 = 2.54''',
evaluation='''1. Solve log₃ x = 4.
2. Solve logₓ 49 = 2.
3. Solve log₉ 27 = x.
4. Solve log₂ (5x + 4) = 6.
5. Solve log x + log 5 = 3.
6. Solve log₆ x + log₆ (x − 5) = 2.
7. Solve 3ˣ = 50, to 2 decimal places.
Answers:
1. 3⁴ = 81
2. x² = 49, x = 7 (a base is positive)
3. 3²ˣ = 3³, x = 3/2
4. 5x + 4 = 64, x = 12
5. 5x = 1,000, x = 200
6. x² − 5x − 36 = 0, (x − 9)(x + 4) = 0, x = 9 (reject −4)
7. 1.6990 ÷ 0.4771 = 3.56''',
conclusion='Write log₃ (x + 1) = 2 and 7ˣ = 20 side by side. Ask only for the first line of working of each. (x + 1 = 3²; x log 7 = log 20.) Let the class repeat what is tested at the end of a logarithm equation, and why.',
assignment='''1. Solve (a) log₄ x = −1/2 (b) logₓ 0.001 = −3 (c) log₂ (x² − 4) = 5.
2. Solve log (3x + 10) − log x = 1.
3. Solve 7ˣ = 30, to 2 decimal places.
4. A generator loses 12% of its value every year. After how many full years is it worth less than half of its first price? (log 2 = 0.3010, log 0.88 = 1̄.9445)
Answers:
1. (a) 1/√4 = 1/2 (b) x⁻³ = 10⁻³, x = 10 (c) x² = 36, x = 6 or −6 (both are good, since x² − 4 = 32)
2. (3x + 10)/x = 10, 7x = 10, x = 10/7
3. 1.4771 ÷ 0.8451 = 1.75
4. 0.88ⁿ < 1/2; log 0.88 = −0.0555; n > 0.3010 ÷ 0.0555 = 5.42, so after 6 full years'''))
assert round(1.7782/.6990,2)==2.54==round(log10(60)/log10(5),2) and round(1.699/.4771,2)==3.56==round(log10(50)/log10(3),2) and round(1.4771/.8451,2)==1.75==round(log10(30)/log10(7),2) and round(.301/.0706,2)==4.26 and .85**5<.5<.85**4 and bar(.85)=='1̄.9294' and 3*2**10==3072 and f'{log10(5000/3):.4f}'in('3.2218','3.2219') and f'{log10(60):.4f}'=='1.7782'
print(log10(5000/3),log10(1667))

# ---------- 2-08 logic
Y.adapt('s2-maths-2-07',2,8,LGC,dict(topic='Logic',subtopic='Truth tables, conditional statements and indirect proof',
objectives=B+'''1. write compound statements with the symbols ∧, ∨, ~, ⇒ and ⇔
2. complete truth tables with four and with eight lines
3. show with a table that two statements are equivalent or that a statement is always true
4. draw a valid conclusion from a chain of conditional statements
5. prove a statement indirectly''',
previous_knowledge='Students know simple and compound statements, negation, "and", "or" and "if ... then" (SS 1) and can work with even and odd numbers.',
presentation=[('it rains and the road is wet; ',''),('it rains or the road is wet, or both; ',''),('Students hold up T or F while you call the values of p and q.','Of p ⇒ q the converse is q ⇒ p, the contrapositive is ~q ⇒ ~p: "If the road is not wet, it does not rain."\nStudents hold up T or F while you call the values of p and q.'),
('Two statements need 4 lines, three need 2³ = 8. Write the columns for p and q first (T T F F and T F T F), then one column for every step.','Two statements need 4 lines (p: T T F F, q: T F T F), three need 2³ = 8 (p: T four times, F four times; q: T T F F twice; r: T F four times). Then write one column for every step.'),
('p ∨ ~p is true in every line; such a statement is a tautology. p ∧ ~p is false in every line; it is a contradiction.\nExample 2: is (p ∧ q) ⇒ p a tautology?\np ∧ q: T F F F; p: T T F F; (p ∧ q) ⇒ p: T T T T. Yes.','p ∨ ~p is true in every line: a tautology. p ∧ ~p is false in every line: a contradiction.\n(p ∧ q) ⇒ p: T T T T, a tautology.'),
('\nTurn round with the contrapositive: if the kitchen can cook, the pump has not failed.',''),('Example 3: If the pump fails','Example 2: If the pump fails'),('Draw the empty table and fill it line by line with the class. Figure 1 is the result.','Fill the table line by line with the class (Figure 1).'),
('Step 6: Three statements. Students write the first three columns of a table for p, q, r with 8 lines: p: 4 T, 4 F; q: T T F F twice; r: T F four times. They fill the column for p ∧ (q ∨ r).\n(Result: T T T F F F F F)','''Step 6: Indirect proof. "Suppose Ali was in the shop at 4 o'clock. But at 4 he was in class. So he was not in the shop." We suppose the opposite of the claim and reach something impossible; so the claim is true.
Example 3: prove that if n² is odd, then n is odd.
Suppose n is not odd. Then n is even, n = 2k.
n² = 4k² = 2 × 2k², which is even. But n² is odd: a contradiction.
So n is odd.'''),
('Chain rule: from p ⇒ q and q ⇒ r follows p ⇒ r.','Chain rule: from p ⇒ q and q ⇒ r follows p ⇒ r.\nIndirect proof: suppose the opposite and reach a contradiction.')],
evaluation=[('6. If x > 5, then x > 3. If x > 3, then x > 0. What follows for x > 5?','6. If x > 5, then x > 3. If x > 3, then x > 0. What follows for x > 5?\n7. You want to prove indirectly: "If 5n is even, then n is even." What do you suppose first, and where is the contradiction?'),
('6. If x > 5, then x > 0.','6. If x > 5, then x > 0.\n7. Suppose n is odd. Then 5n is odd × odd, which is odd; but 5n is even.')],
assignment=[('2. Is (p ⇒ q) ∧ p ∧ ~q a contradiction? Show it with a table.','2. Make a truth table with eight lines for p ∧ (q ∨ r).'),
('2. Yes; p ⇒ q: T F T T; with p: T F F F; with ~q: F F F F','2. q ∨ r: T T T F T T T F; p ∧ (q ∨ r): T T T F F F F F'),
('What follows? Give the reason.','What follows? Give the reason.\n5. Prove indirectly: if the sum of two whole numbers is greater than 20, at least one of them is greater than 10.'),
('4. PQRS is not a rectangle and not a square (contrapositive of the chain)','4. PQRS is not a rectangle and not a square (contrapositive of the chain)\n5. Suppose neither is greater than 10. Then the sum is at most 10 + 10 = 20. But it is greater than 20: a contradiction.')]))
import itertools
TF=lambda v:'T' if v else 'F'
E8=list(itertools.product([True,False],repeat=3));assert ' '.join(TF(p and(q or r)) for p,q,r in E8)=='T T T F F F F F' and ' '.join(TF(q or r) for p,q,r in E8)=='T T T F T T T F'

# ---------- 2-09 proofs
Y.new(2,9,PRO,dict(topic='Proof of Some Basic Theorems',subtopic='Parallel lines, the angles of a triangle, congruent triangles and what follows from them',minutes=80,
objectives=B+'''1. set out a proof with "given", "to prove", "construction" and "proof", with a reason for every line
2. prove the theorems on the angle sum and the exterior angle of a triangle
3. state the four conditions for congruent triangles and choose the right one
4. prove a property of the isosceles triangle and of the parallelogram and use it in problems''',
materials='Ruler, coloured chalk, two paper triangles of the same shape but of different size',
previous_knowledge='Students know angles on a straight line, corresponding and alternate angles of parallel lines and the kinds of triangles from junior secondary school, and the chain of conclusions from the lesson on logic.',
introduction='Draw two lines of exactly the same length on the board. Give the first one ordinary arrowheads at both ends. Give the second one short strokes that open outwards like the tail of a fish, also at both ends. "Which line is longer?" Nearly everybody chooses the second. Measure them. "Our eyes were wrong. And a measurement is never exact. If we want to be sure for ever, we need a proof."',
presentation='''Step 1: How a proof is written. Given: what we know. To prove: the claim. Construction: a line that we add. Proof: statements, each with its reason in brackets.
A small one: interior angles on the same side of a transversal add up to 180° (Figure 1).
p = r (alternate angles); q + r = 180° (straight line); so p + q = 180°.

Step 2: Theorem 1. The angles of a triangle add up to 180°.
Given: triangle ABC. Construction: draw the line XAY parallel to BC (Figure 2).
Proof: angle XAB = b (alternate angles, XY parallel to BC)
angle YAC = c (alternate angles)
b + a + c = 180° (angles on the straight line XAY)

Step 3: Theorem 2. The exterior angle of a triangle equals the sum of the two opposite interior angles.
Let the exterior angle at C be e.
e + c = 180° (straight line) and a + b + c = 180° (Theorem 1), so e = a + b.
Example 1: an exterior angle is 128° and the opposite interior angles are 3x and 5x.
8x = 128°, x = 16°; the angles are 48°, 80° and 180° − 128° = 52°.
End of the first period.

Step 4: Congruent triangles are equal in every side and angle. Three facts are enough, but only these:
SSS: three sides
SAS: two sides and the angle BETWEEN them
ASA or AAS: two angles and a matching side
RHS: right angle, hypotenuse and one side
Hold up the two paper triangles: equal angles only (AAA) give the same shape, not the same size.

Step 5: Theorem 3. The angles opposite the equal sides of an isosceles triangle are equal.
Given: AB = AC. Construction: join A to M, the midpoint of BC (Figure 3, left).
Proof: AB = AC (given); BM = CM (M is the midpoint); AM = AM (common side)
Triangles ABM and ACM are congruent (SSS), so angle B = angle C.
Ask: "What else do we get free?" (Angle AMB = angle AMC = 90°.)
Example 2: AB = AC, angle A = 3x and angle B = x + 15°.
3x + 2(x + 15°) = 180°, 5x = 150°, x = 30°; angles 90°, 45° and 45°.

Step 6: Theorem 4. Opposite sides of a parallelogram are equal. Join BD (Figure 3, right) and let the class give the reasons:
angle ABD = angle CDB (alternate angles, AB parallel to DC)
angle ADB = angle CBD (alternate angles, AD parallel to BC)
BD is common
Triangles ABD and CDB are congruent (ASA), so AB = CD and AD = CB. Also angle A = angle C.
Common mistake: "They look equal" as a reason.

Board summary:
Proof: Given, To prove, Construction, Proof with a reason for each line.
1. Angles of a triangle: draw XAY parallel to BC; b + a + c = 180° (alternate angles, straight line)
2. Exterior angle = sum of the two opposite interior angles
Congruent: SSS, SAS, ASA or AAS, RHS (not AAA)
3. AB = AC: join A to the midpoint M; triangles ABM and ACM are congruent (SSS); angle B = angle C
4. Parallelogram: diagonal BD; triangles ABD and CDB are congruent (ASA); opposite sides and angles are equal
Exterior angle 128° = 3x + 5x: x = 16°''',
evaluation='''1. Name the four parts of a written proof.
2. In the proof of Theorem 1, why is angle XAB equal to angle B?
3. An exterior angle of a triangle is 115° and one opposite interior angle is 47°. Find the other two interior angles.
4. The angle between the equal sides of an isosceles triangle is 76°. Find the other angles.
5. In triangles KLM and RST, angle L = angle S = 90°, KM = RT and KL = RS. Which condition shows that they are congruent?
6. In parallelogram PQRS, PQ = 2x + 1, SR = 13 and angle P = 74°. Find x and angle Q.
Answers:
1. Given, to prove, construction, proof
2. They are alternate angles, since XY is parallel to BC.
3. 115° − 47° = 68° and 180° − 115° = 65°
4. (180° − 76°) ÷ 2 = 52° each
5. RHS
6. 2x + 1 = 13, x = 6; angle Q = 180° − 74° = 106° (interior angles on the same side)''',
conclusion='Cover the reasons of the proof of Theorem 3 on the board with a strip of paper. The class supplies them one by one. Ask: "Where did we use that AB = AC? What happens to the proof if we leave it out?" (Then we have only two equal pairs, and nothing follows.)',
assignment='''1. Prove that the angles of any quadrilateral add up to 360°.
2. The angles of a triangle are y, y + 24° and 2y. Find them.
3. A kite ABCD has AB = AD and CB = CD. Prove that the diagonal AC bisects angle BAD.
4. ABCD is a parallelogram whose diagonals meet at O. Prove that AO = OC.
Answers:
1. Draw a diagonal. It makes two triangles; 2 × 180° = 360° (angle sum of a triangle, twice).
2. 4y + 24° = 180°, y = 39°: 39°, 63°, 78°
3. AB = AD, CB = CD (given), AC is common; triangles ABC and ADC are congruent (SSS), so angle BAC = angle DAC.
4. AB = CD (opposite sides); angle OAB = angle OCD and angle OBA = angle ODC (alternate angles); triangles AOB and COD are congruent (ASA), so AO = OC.'''))

# ---------- 2-10 construction
Y.new(2,10,CON,dict(topic='Construction',subtopic='Angles, triangles and quadrilaterals; loci and points that obey two conditions',minutes=80,
objectives=B+'''1. construct angles such as 135° and 150° from 60° and 90° with ruler and compasses
2. construct a quadrilateral from given sides and angles
3. describe and construct the four basic loci
4. find a point that obeys two conditions by crossing two loci''',
materials='Mathematical sets, plain paper, sharp pencils, board compasses or chalk on a string, board ruler',
previous_knowledge='Students can bisect lines and angles, construct 60° and 90° (JSS) and know the angles of parallel lines and congruent triangles.',
introduction='Say: "A radio station in Jos can be heard up to 90 km away. On a map with 1 cm for 10 km, where are the last places that still hear it?" A student shows it on the board with chalk on a string: a circle with radius 9 cm. "Every point of this line obeys one rule: 90 km from Jos. Today we draw such lines for other rules, and with two of them we find one exact place."',
presentation='''Step 1: Angles. Only a ruler and compasses are used; the protractor is for checking. Plan first:
30° = 60° ÷ 2; 45° = 90° ÷ 2; 120° = 60° + 60°
135° = 90° + 45°; 150° = 90° + 60°
Construct 135° (Figure 1): draw a line AOB, construct 90° at O and bisect the right angle on the LEFT side. The bisector makes 45° with OA, so it makes 180° − 45° = 135° with OB.
Every student constructs 135° and measures it. An error of 1° is allowed. All arcs stay on the paper.

Step 2: A quadrilateral. Example 1: construct the trapezium ABCD with AB = 9 cm, angle DAB = 60°, AD = 5 cm and DC = 4 cm parallel to AB.
1. Draw AB = 9 cm.
2. Construct 60° at A and cut off AD = 5 cm.
3. At D construct 120° with DA, on the side of B, because interior angles between parallel lines add up to 180°.
4. Cut off DC = 4 cm on this arm and join BC.
Measure BC and angle ABC. (5 cm and 60°: the trapezium is isosceles.)
Common mistake: drawing DC parallel "by eye".
End of the first period.

Step 3: Loci. A locus is the path of all points that obey a given rule. Draw the four pictures of Figure 2 and let students say the rule:
1. a fixed distance from a point O: a circle round O
2. a fixed distance from a line: two parallel lines, one on each side
3. the same distance from two points A and B: the perpendicular bisector of AB
4. the same distance from two lines that meet: the bisector of the angle between them
Why is number 3 true? For a point P of the bisector the triangles PAM and PBM are congruent (SAS), so PA = PB.

Step 4: Two conditions. Example 2: two roads leave town A at an angle of 60°. School B is on one road, 9 km from A, and market C on the other, 7 km from A. A clinic P is to be equally far from both roads and equally far from A and B. Scale: 1 cm for 1 km.
1. Construct the triangle: AB = 9 cm, angle A = 60°, AC = 7 cm. (BC is about 8.2 cm.)
2. Equally far from both roads: the bisector of angle A.
3. Equally far from A and B: the perpendicular bisector of AB.
4. P is where the two loci cross (Figure 3). Measure PA and PB: both about 5.2 cm, so 5.2 km.

Step 5: Ask further: "Mark all places in the triangle that are nearer to A than to B." (The part on A's side of the perpendicular bisector.) "Less than 4 km from C?" (Inside the circle round C with radius 4 cm.) Students shade the places that fit both rules.

Board summary:
Use only ruler and compasses; leave all arcs; make a rough sketch first.
135° = 90° + 45°; 150° = 90° + 60°; 120° = 60° + 60°
Trapezium: side, angle at A, cut off AD; angle at D = 180° − angle A; cut off DC; join BC.
Locus: the path of all points that obey a rule.
1. Fixed distance from a point: circle
2. Fixed distance from a line: two parallel lines
3. Same distance from two points: perpendicular bisector
4. Same distance from two lines: angle bisector
Two conditions: draw both loci; the point is where they cross.''',
evaluation='''1. Say how 150° is made from angles that you can construct.
2. Construct triangle DEF with DE = 6 cm, angle D = 45° and DF = 6 cm. Measure EF.
3. In a trapezium with AB parallel to DC, angle A = 72°. How large is angle D?
4. What is the locus of a point that is always 3 cm from a long straight line?
5. Which locus helps to find a point that is equally far from two crossing roads?
6. A and B are 8 cm apart. How many points are 5 cm from A and also 5 cm from B? How far are they from the middle of AB?
Answers:
1. 90° + 60° on the same side (or 180° − 30°)
2. About 4.6 cm
3. 108°
4. Two lines parallel to it, 3 cm away, one on each side
5. The bisector of the angle between the roads (crossing roads have two such bisectors, at right angles to each other)
6. Two; √(25 − 16) = 3 cm''',
conclusion='Students exchange papers. The neighbour checks three things with ruler and protractor: angle A = 60° within 1°, PA = PB within 1 mm, all arcs still visible. Collect the compasses with closed points.',
assignment='''1. Construct a rhombus of side 6 cm with one angle of 120°. Measure both diagonals.
2. Construct triangle PQR with PQ = 7 cm, QR = 5 cm and PR = 6 cm. Find by construction the point that is equally far from P, Q and R, and measure this distance.
3. A dog is tied with a 3 m rope to the corner of a large square shed of side 5 m, outside the shed. Sketch and describe the edge of the area that it can reach.
Answers:
1. 6 cm and about 10.4 cm
2. The point where two perpendicular bisectors cross; about 3.6 cm
3. Three quarters of a circle with radius 3 m round the corner; the shed takes away one quarter, and 3 m is shorter than the walls.'''))
A_,B_=(0,0),(9,0);Dp=(2.5,5*s3/2);Cp=(6.5,5*s3/2);assert abs(dist(B_,Cp)-5)<1e-9 and round(sqrt(81+49-63),1)==8.2 and round(4.5/cos(pi/6),1)==5.2 and round(12*sin(radians(22.5)),1)==4.6 and round(6*s3,1)==10.4
assert round(7*5*6/4/sqrt(9*2*4*3),1)==3.6

# ---------- 3-04 sine and cosine rule, two old lessons in one
Y.adapt('s2-maths-3-02',3,4,BEA,dict(topic='Trigonometry',subtopic='The sine rule and the cosine rule; area of a triangle with 1/2 ab sin C',
objectives=B+"""1. find the sine and the cosine of an obtuse angle
2. derive the sine rule and the cosine rule from one figure
3. calculate sides and angles of triangles without a right angle
4. choose the rule that fits the given parts
5. calculate the area of a triangle from two sides and the angle between them""",
materials='Four-figure tables or calculators, protractor, ruler, two strips of cardboard joined with a pin, thread',
previous_knowledge="Students can use sine, cosine and tangent in right-angled triangles, know the signs of the ratios in the four quadrants (SS 1) and know Pythagoras' theorem.",
presentation="""Step 1: Obtuse angles. For an angle between 90° and 180°:
sin θ = sin (180° − θ) and cos θ = −cos (180° − θ)
sin 130° = sin 50° = 0.7660; cos 130° = −cos 50° = −0.6428

Step 2: The sine rule. Draw Figure 1: side a lies opposite angle A, b opposite B, c opposite C; h is the height.
Left: h = b sin A. Right: h = a sin B. So b sin A = a sin B, and with another height:
a/sin A = b/sin B = c/sin C
It needs a side with its opposite angle, and one more part.

Step 3: Using it. Example 1, the river (Figure 2): AB = 60 m, A = 65°, B = 50°. Find AC.
C = 180° − 65° − 50° = 65° lies opposite AB.
AC = 60 × sin 50° ÷ sin 65° = 60 × 0.7660 ÷ 0.9063 = 50.7 m
Width of the river = 50.7 × sin 65° = 46.0 m
Example 2: a = 7 cm, b = 9 cm, B = 70°. Find A.
sin A = 7 × sin 70° ÷ 9 = 0.7309, A = 47.0°
Always test 180° − A too: 133° + 70° is more than 180°, so only 47° is possible. If the sum stays below 180°, there are two triangles.
Common mistake: pairing a side with the angle beside it.
End of the first period.

Step 4: The cosine rule. Open the pinned strips with a thread between their ends: they fix the third side, but the sine rule cannot start. In Figure 1:
a² = h² + (c − x)² = h² + x² + c² − 2cx
h² + x² = b² and x = b cos A, so
a² = b² + c² − 2bc cos A
In the same way for b² and c². For A = 90° it is Pythagoras.

Step 5: Using it. Example 3: b = 7 cm, c = 5 cm, A = 60°.
a² = 49 + 25 − 2 × 7 × 5 × 0.5 = 74 − 35 = 39, a = 6.24 cm
With A = 120°: a² = 74 + 35 = 109, a = 10.4 cm
Multiply before you subtract; 74 − 70 first is wrong.
Example 4: sides 4 cm, 5 cm, 8 cm; find the largest angle (Figure 3). It lies opposite the longest side.
cos θ = (4² + 5² − 8²)/(2 × 4 × 5) = −0.575, θ = 180° − 54.9° = 125.1°

Step 6: Area and choice. The height on side b is a sin C, so area = 1/2 ab sin C. Sides 7 cm and 5 cm with 60° between them: 1/2 × 7 × 5 × 0.8660 = 15.2 cm².
Call out known parts; the class names the rule.

Board summary:
sin θ = sin (180° − θ); cos θ = −cos (180° − θ)
Sine rule: a/sin A = b/sin B = c/sin C
For an angle test 180° − A too.
Cosine rule: a² = b² + c² − 2bc cos A
cos A = (b² + c² − a²)/2bc
b = 7, c = 5, A = 60°: a² = 74 − 35 = 39, a = 6.24 cm
Sides 4, 5, 8: cos θ = −0.575, θ = 125.1°
Area = 1/2 ab sin C
Side with its opposite angle: sine rule. Three sides, or two sides and the angle between them: cosine rule.""",
evaluation="""Give lengths and areas to 3 significant figures and angles to 1 decimal place.
1. Write sin 145° and cos 145° with an acute angle.
2. Triangle ABC: B = 48°, C = 62°, c = 10 cm. Find b.
3. Triangle PQR: P = 80°, p = 9 cm, q = 6 cm. Find Q.
4. Triangle ABC: a = 6 cm, b = 9 cm, C = 50°. Find c.
5. A triangle has sides 6 cm, 7 cm and 10 cm. Find the angle opposite the side of 10 cm.
6. Find the area of a triangle with sides 12 cm and 9 cm and the angle 40° between them.
7. Which rule do you use first if A = 50°, B = 60° and a = 7 cm?
Answers:
1. sin 35°; −cos 35°
2. 10 sin 48° ÷ sin 62° = 8.42 cm
3. sin Q = 6 sin 80° ÷ 9 = 0.6565, Q = 41.0°
4. c² = 117 − 108 × 0.6428 = 47.58, c = 6.90 cm
5. cos θ = (36 + 49 − 100)/84 = −0.1786, θ = 100.3°
6. 54 × 0.6428 = 34.7 cm²
7. The sine rule""",
conclusion='Write three triangles on the board with only their known parts. Students show S or C with a raised arm (straight for S, bent for C) before anybody calculates. Ask why neither rule is needed when there is a right angle (sine, cosine and tangent of right-angled triangles are quicker).',
assignment="""Give answers to 3 significant figures or 1 decimal place of a degree.
1. Triangle ABC: A = 54°, B = 67°, a = 11 cm. Find b and c.
2. Triangle ABC: b = 12 cm, c = 9 cm, A = 70°. Find a.
3. The sides of a triangular plot are 9 m, 10 m and 13 m. Find its largest angle and its area.
4. Triangle ABC: A = 35°, a = 7 cm, b = 11 cm. Find the two possible values of B.
5. Two lorries leave a junction on straight roads that make an angle of 75°. After one hour one has gone 30 km and the other 40 km. How far apart are they?
Answers:
1. b = 12.5 cm; C = 59°, c = 11.7 cm
2. a² = 225 − 216 × 0.3420 = 151.1, a = 12.3 cm
3. cos θ = (81 + 100 − 169)/180 = 0.0667, θ = 86.2°; area = 1/2 × 9 × 10 × sin 86.2° = 44.9 m²
4. sin B = 11 sin 35° ÷ 7 = 0.9013, B = 64.3° or 115.7°
5. d² = 2,500 − 2,400 × 0.2588 = 1,879, d = 43.3 km"""))

# ---------- 3-05 bearings with 16 points
Y.adapt('s2-maths-3-04',3,5,BEA,dict(subtopic='Compass points and three-figure bearings; distances and bearings of journeys',
objectives=[('1. write and draw three-figure bearings and find a back bearing\n2. calculate','1. name the 16 compass points and write a direction as a three-figure bearing\n2. draw bearings and find a back bearing\n3. calculate'),('\n3. use the cosine','\n4. use the cosine')],
presentation=[("""Step 1: Three-figure bearings. A bearing is the angle from north, clockwise, written with three figures: 060°, 125°, 270°. The bearing "of B from A" is measured at A: put the north line at the place after the word "from".
S 40° E means: from south 40° towards east, that is 180° − 40° = 140°. N 30° W is 360° − 30° = 330°.

Step 2: Back bearing. If the bearing of B from A is 060°, the bearing of A from B is 060° + 180° = 240°. Rule: below 180° add 180°, otherwise subtract 180°. Ask for the back bearing of 310° (130°).""",
"""Step 1: Three ways to name a direction. Draw Figure 1: the 4 cardinal points, halfway between them NE, SE, SW and NW, and halfway again 8 more. That makes 16 points, 360° ÷ 16 = 22.5° apart. ENE lies between E and NE; the nearer cardinal point comes first.
Three-figure bearing: the angle from north, clockwise, with three figures. NE = 045°, ENE = 067.5°, SSW = 202.5°.
From N or S: S 40° E means from south 40° towards east, 180° − 40° = 140°. N 30° W is 330°.

Step 2: From and back. The bearing "of B from A" is measured at A: put the north line at the place after the word "from". If it is 060°, the bearing of A from B is 060° + 180° = 240°. Below 180° add 180°, otherwise subtract. Ask for the back bearing of 310° (130°)."""),
('Draw Figure 1.\nAt B','Draw Figure 2.\nAt B'),('to R (Figure 2)','to R (Figure 3)'),
('Groups draw example 2 with 1 cm for 1 km, measure PR and the bearing and compare with the calculation. A difference of 2 mm or 2° is acceptable.','Groups draw example 2 with 1 cm for 1 km and measure PR and the bearing.'),
('Bearing: angle from north, clockwise, three figures.\n','16 compass points, 22.5° apart: N, NNE, NE, ENE, E, ESE, SE, SSE, S, SSW, SW, WSW, W, WNW, NW, NNW\nBearing: angle from north, clockwise, three figures. NE = 045°, ENE = 067.5°\n')],
evaluation=[('1. Write N 25° E, S 70° W and south-east as three-figure bearings.','1. Write N 25° E, S 70° W, south-east and WNW as three-figure bearings.'),('1. 025°, 250°, 135°','1. 025°, 250°, 135°, 292.5°')]))
Y.save()

# ---------- figures
S=Set('s2-maths-2025')
def name(F,P,t,dx,dy,**k):F.text(P[0]+dx,P[1]+dy,t,bold=True,**k)
def add(i,n,F,t,a):S.add(K+i,n,F,t,a)
# 1-06
F=Figure();u=62;x0,y0=107,20;g=lambda a,b:(x0+a*u,y0+(3-b)*u)
V=[g(1,0),g(3,1),g(2,3),g(0,2)];F.polygon(V,fill='lblue',w=2.6,stroke='blue')
for k in range(4):F.seg(g(k,0),g(k,3),w=1.1,stroke='grey');F.seg(g(0,k),g(3,k),w=1.1,stroke='grey')
F.polygon(V,w=2.8,stroke='blue');F.right(V[0],V[1],V[2]);F.text(*g(2.12,.28),'√5',bold=True);F.text(*g(1.5,1.5),'5 boxes',bold=True)
F.text(200,y0+3*u+18,'2');F.text(x0+3*u+12,g(0,.5)[1],'1');F.text(*[g(2,0)[0],0],'') if 0 else None
F.text(200,y0+3*u+40,'9 boxes − 4 corners of 1 box each = 5 boxes')
add('1-06',1,F,'A square that covers 5 boxes','A slanting square inside a square of 3 by 3 boxes. Each corner that is left over is a triangle 2 boxes long and 1 box high. The side of the slanting square is √5.')
F=Figure();u=66;x0,y0=68,20;g=lambda a,b:(x0+a*u,y0+(2-b)*u)
for k in range(5):F.seg(g(k,0),g(k,2),w=1.1,stroke='grey')
for k in range(3):F.seg(g(0,k),g(4,k),w=1.1,stroke='grey')
F.seg(g(0,0),g(4,2),stroke='blue',w=3);[F.dot(*g(*p),4.5) for p in((0,0),(2,1),(4,2))];F.text(*g(.88,.72),'√5',bold=True);F.text(*g(2.88,1.72),'√5',bold=True);F.seg(g(0,0),g(4,0));F.seg(g(4,0),g(4,2));F.right(g(0,0),g(4,0),g(4,2));F.text(*[g(2,0)[0],g(2,0)[1]+16],'4');F.text(g(4,1)[0]+13,g(4,1)[1],'2')
F.text(200,y0+2*u+40,'whole line: √(4² + 2²) = √20 = 2√5',bold=True)
add('1-06',2,F,'√20 is two times √5','On a grid of 4 by 2 boxes a slanting line runs from corner to corner. Its middle lies on a grid point, so it is two equal pieces of length √5. The whole line is √20.')
# 1-07
F=Figure();u=124;x,y=26,172;q=[(x,y),(x+u,y),(x+u,y-u),(x,y-u)];F.polygon([q[0],q[1],q[2]],fill='lblue');F.polyline([q[0],q[3],q[2]],dash=True,w=1.5);F.right(q[0],q[1],q[2]);F.angle(q[1],q[0],q[2],'45°',r=22);F.angle(q[0],q[2],q[1],'45°',r=22)
F.text(x+u/2,y+15,'1');F.text(x+u+12,y-u/2,'1');F.text(x+u/2-14,y-u/2-12,'√2',bold=True)
u=76;x=214;A,Bb,C,M=(x,y),(x+2*u,y),(x+u,y-u*sqrt(3)),(x+u,y);F.polygon([M,Bb,C],fill='lblue');F.polyline([M,A,C],dash=True,w=1.5);F.right(Bb,M,C);F.angle(C,Bb,M,'60°',r=20);F.angle(M,C,Bb,'',r=30);F.label('30°',x+u+7,y-u*sqrt(3)+24,x+u+52,y-u*sqrt(3)+10)
F.text(x+1.5*u,y+15,'1');F.text(x+1.5*u+13,y-u*.87-7,'2',bold=True);F.text(x+u-15,y-52,'√3',bold=True);F.text(88,y+48,'half of a square\nof side 1');F.text(x+u,y+48,'half of an equilateral\ntriangle of side 2')
add('1-07',1,F,'Two triangles that give all exact values','Left: half of a square with sides 1, 1 and √2 and angles of 45°. Right: half of an equilateral triangle with sides 1, √3 and 2 and angles of 60° and 30°.')
F=Figure();k=27;P=(80,200);Q=(80+9*k,200);t_=(Q[0],200-3*sqrt(3)*k);F.line(40,200,370,200);F.line(Q[0],200,Q[0],t_[1]-10,w=7,stroke='grey');F.seg(P,t_,stroke='blue',w=2.4);F.right(P,(Q[0],200),t_);F.angle(Q,P,t_,'30°',r=44);F.dot(*P,4)
F.line(Q[0]-16,t_[1]-4,Q[0]+16,t_[1]-4,w=3);F.text(200,217,'9 m');F.text(78,217,'peg');F.text(Q[0]+34,130,'pole\n3√3 m',bold=True);F.text(170,112,'stay wire 6√3 m',bold=True,rot=30)
add('1-07',2,F,'Electric pole with a stay wire','A right-angled triangle. From a peg on the ground, 9 m from the foot of the pole, a wire runs at 30° to the top. The pole is 3√3 m high and the wire is 6√3 m long.')
# 1-09
F=Figure()
F.rect(14,60,168,62,r=8,fill='lblue');F.rect(218,60,168,62,r=8,fill='lgreen')
F.text(66,96,'3',size=30,halo=False);F.text(84,80,'4',size=19,halo=False);F.text(128,96,'= 81',size=30,halo=False)
F.text(251,92,'log',size=26,halo=False);F.text(279,103,'3',size=17,halo=False);F.text(307,92,'81',size=26,halo=False);F.text(350,92,'= 4',size=26,halo=False)
F.text(98,14,'index form',bold=True);F.text(302,14,'logarithm form',bold=True)
F.label('index',84,71,84,40);F.label('index',360,79,360,40);F.label('base',66,109,48,146);F.label('number',134,109,136,146);F.label('base',279,112,266,146);F.label('number',307,104,330,146);F.arrow(184,91,216,91,both=True)
add('1-09',1,F,'One fact in two forms','Left the index form 3⁴ = 81, right the logarithm form log₃ 81 = 4. In both the base is 3, the index is 4 and the number is 81.')
# 2-09
F=Figure();P1,P2=(210+0,60),(210,170);u=60
ya,yb=60,170;X1=(232,ya);X2=(232-110/tan(radians(u)),yb);F.line(40,ya,360,ya);F.line(40,yb,360,yb);F.parallel((40,ya),(360,ya),t=.12);F.parallel((40,yb),(360,yb),t=.12);d=u;F.seg(pol(*X2,42,d+180),pol(*X1,42,d))
F.angle((360,ya),X1,X2,'p',r=24);F.angle((360,yb),X2,X1,'q',r=24);F.angle((40,yb),X2,X1,'r',r=30)
add('2-09',1,F,'Interior angles between parallel lines','Two parallel lines cut by a slanting line. The angles p and q lie between the parallels on the right side of the slanting line. The angle r lies beside q on the lower line; it is alternate to p.')
F=Figure();A,Bb,C=(165,50),(70,200),(320,200);F.polygon([A,Bb,C],fill='lblue');F.line(40,50,360,50,stroke='red',dash=True);F.parallel((40,50),(360,50),t=.88);F.parallel(Bb,C,t=.6)
F.angle((40,50),A,Bb,'b',r=26);F.angle(A,Bb,C,'b',r=26);F.angle(C,A,(360,50),'c',n=2,r=26);F.angle(Bb,C,A,'c',n=2,r=26);F.angle(Bb,A,C,'a',r=20)
name(F,A,'A',0,-16);name(F,Bb,'B',-13,6);name(F,C,'C',13,6);name(F,(40,50),'X',-12,0);name(F,(360,50),'Y',12,0);F.text(200,232,'b + a + c = 180° on the line XAY',bold=True)
add('2-09',2,F,'Proof: the angles of a triangle add up to 180°','Triangle ABC with the line XAY through A parallel to BC. At A stand an angle equal to b, the angle a and an angle equal to c side by side on the straight line.')
F=Figure();A,Bb,C,M=(88,30),(20,180),(156,180),(88,180);F.polygon([A,Bb,C],fill='lblue');F.seg(A,M,stroke='red',dash=True);F.equal(A,Bb);F.equal(A,C);F.equal(Bb,M,2);F.equal(M,C,2)
name(F,A,'A',0,-13);name(F,Bb,'B',-2,16);name(F,C,'C',2,16);name(F,M,'M',0,16)
A,Bb=(196,180),(328,180);d=(48,-122);C,Dd=(Bb[0]+d[0],Bb[1]+d[1]),(A[0]+d[0],A[1]+d[1]);F.polygon([A,Bb,C,Dd],fill='lblue');F.seg(Bb,Dd,stroke='red',dash=True);F.parallel(A,Bb,t=.45);F.parallel(Dd,C,t=.6);F.parallel(Bb,C,2,t=.55);F.parallel(A,Dd,2,t=.55)
F.angle(A,Bb,Dd,'',r=24);F.angle(C,Dd,Bb,'',r=24);F.angle(A,Dd,Bb,'',n=2,r=26);F.angle(C,Bb,Dd,'',n=2,r=26)
name(F,A,'A',-6,16);name(F,Bb,'B',4,16);name(F,C,'C',10,-10);name(F,Dd,'D',-8,-12)
F.text(88,222,'isosceles triangle');F.text(290,222,'parallelogram')
add('2-09',3,F,'Two proofs with congruent triangles','Left: triangle ABC with AB = AC; the broken line joins A to M, the midpoint of BC. Right: parallelogram ABCD with the diagonal BD; one arc marks one pair of alternate angles, two arcs the other pair.')
# 2-10
cross=lambda P,r,Q,s,up=True:(lambda d,a,h,m:(m[0]+(1 if up else -1)*h*(Q[1]-P[1])/d,m[1]-(1 if up else -1)*h*(Q[0]-P[0])/d))(dist(P,Q),(r*r-s*s+dist(P,Q)**2)/(2*dist(P,Q)),sqrt(r*r-((r*r-s*s+dist(P,Q)**2)/(2*dist(P,Q)))**2),mid(P,Q,(r*r-s*s+dist(P,Q)**2)/(2*dist(P,Q)**2)))
F=Figure();Oo=(215,215);R=88;L,Rr=(Oo[0]-R,Oo[1]),(Oo[0]+R,Oo[1]);F.line(50,215,370,215);T_=cross(L,R*1.5,Rr,R*1.5);F.carc(L,R*1.5,T_);F.carc(Rr,R*1.5,T_);F.seg(Oo,(Oo[0],T_[1]-14),w=1.6)
F.arc(*Oo,R,-8,188,stroke='blue',w=1.6);U=(Oo[0],Oo[1]-R);q=78;W=cross(L,q,U,q);F.carc(L,q,W);F.carc(U,q,W);F.seg(Oo,pol(*Oo,dist(Oo,W)+24,135),stroke='red',w=2.6);assert abs(direction(Oo,W)-135)<1e-6
F.arc(*Oo,34,0,135);F.text(*pol(*Oo,52,60),'135°',bold=True,color='red');F.arc(*Oo,24,135,180);F.text(*pol(*Oo,46,157),'45°');name(F,(50,215),'A',-10,0);name(F,(370,215),'B',10,0);name(F,Oo,'O',0,17)
add('2-10',1,F,'Angle of 135°','A line AOB. Crossing arcs above O give the perpendicular at O. The right angle on the left side is bisected with two more equal arcs. The bisector makes 45° with OA and 135° with OB.')
F=Figure()
F.circle(95,72,46,stroke='red',w=2.4);F.dot(95,72);F.seg((95,72),pol(95,72,46,25));F.text(115,51,'r');F.text(88,87,'O',bold=True);F.text(95,142,'1. from a point:\na circle')
F.line(230,72,380,72);[F.line(230,72+s*34,380,72+s*34,stroke='red',w=2.4) for s in(-1,1)];F.arrow(300,72,300,40,both=True,size=7,w=1.3);F.arrow(300,72,300,104,both=True,size=7,w=1.3);F.text(312,55,'d');F.text(312,89,'d');F.text(305,142,'2. from a line:\ntwo parallel lines')
A,Bb=(40,240),(150,240);P=(95,196);F.seg(A,Bb);F.line(95,185,95,295,stroke='red',w=2.4);F.seg(A,P,dash=True,w=1.5);F.seg(P,Bb,dash=True,w=1.5);F.dot(*P,3.5);name(F,P,'P',14,-6);F.equal(A,(95,240));F.equal((95,240),Bb);F.right(Bb,(95,240),(95,190));name(F,A,'A',-12,0);name(F,Bb,'B',12,0);name(F,(95,240),'M',-10,13);F.text(95,322,'3. from two points:\nperpendicular bisector')
Oo=(240,290);p,q=pol(*Oo,140,60),pol(*Oo,140,0);F.polyline([p,Oo,q]);F.seg(Oo,pol(*Oo,150,30),stroke='red',w=2.4);F.arc(*Oo,34,0,30);F.arc(*Oo,40,30,60);[F.dot(*pol(*Oo,54,a),2.5,'red') for a in(15,45)];F.text(305,322,'4. from two lines:\nangle bisector')
add('2-10',2,F,'The four basic loci','A circle round a point O; two lines parallel to a line; the perpendicular bisector of AB with a point P that is equally far from A and B; the bisector of the angle between two lines.')
F=Figure();k=33;A=(48,250);Bb=(48+9*k,250);C=pol(*A,7*k,60);F.polygon([A,Bb,C]);P=(A[0]+4.5*k,A[1]-4.5*tan(pi/6)*k);assert abs(dist(P,A)/k-5.196)<.01 and abs(dist(P,A)-dist(P,Bb))<1e-9 and abs(dist(Bb,C)/k-8.185)<.01
r_=72;q1,q2=pol(*A,r_,0),pol(*A,r_,60);F.arc(*A,r_,-6,66,stroke='blue',w=1.6);w_=pol(*A,125,30);F.carc(q1,dist(q1,w_),w_);F.carc(q2,dist(q2,w_),w_);F.seg(A,pol(*A,dist(A,P)+42,30),stroke='red')
r2=5.7*k;a1,a2=cross(A,r2,Bb,r2),cross(A,r2,Bb,r2,False);
F.line(P[0],P[1]-95,P[0],A[1]+78,stroke='red');yy=cross(A,5.95*k,Bb,5.95*k);F.carc(A,5.95*k,yy);F.carc(Bb,5.95*k,yy);y2=cross(A,4.9*k,Bb,4.9*k,False);F.carc(A,4.9*k,y2);F.carc(Bb,4.9*k,y2);F.right(Bb,(P[0],A[1]),P);F.equal(A,(P[0],A[1]));F.equal((P[0],A[1]),Bb)
F.dot(*P,5);name(F,P,'P',14,14);name(F,A,'A',-13,6);name(F,Bb,'B',13,6);name(F,C,'C',0,-14);F.text(*[mid(A,C,.62)[0]-24,mid(A,C,.62)[1]-6],'7 cm');F.text(A[0]+2.2*k,267,'9 cm');F.angle(Bb,A,C,'60°',r=30)
add('2-10',3,F,'Place of the clinic P','Triangle ABC with AB = 9 cm, AC = 7 cm and angle A = 60°. The bisector of angle A and the perpendicular bisector of AB cross at P.')
# 3-04 and 3-05: the old drawings at their new numbers
from y25 import old
def carry(i,n,o,m):
    N,f,_=old(o);g=[q for q in N['figures'] if q['n']==m][0];S.add(K+i,n,f[f'{o}-{m}'],g['title'],g['alt'])
carry('3-04',1,'s2-maths-3-03',1);carry('3-04',2,'s2-maths-3-02',2);carry('3-04',3,'s2-maths-3-03',2)
S.meta[K+'3-04'][1]['title']='Triangle ABC with the height h, for both rules'
F=Figure();O_=(200,160);R=96;F.circle(*O_,R,w=1.4,stroke='grey')
for i,t in enumerate('N NNE NE ENE E ESE SE SSE S SSW SW WSW W WNW NW NNW'.split()):
    a=90-22.5*i;big=i%4==0;hf=i%4==2;F.seg(O_,pol(*O_,R+(8 if big else 0),a),w=2.8 if big else 2 if hf else 1.3,stroke='ink' if big else 'blue' if hf else 'red',dash=not(big or hf));deg=22.5*i;s_=('%05.1f'%deg if deg%1 else '%03d'%deg)+'°';P=pol(*O_,R+(24 if abs(cos(radians(a)))<.4 else 34),a)
    x=P[0]+(18 if cos(radians(a))>.3 else -18 if cos(radians(a))<-.3 else 0);F.text(x,P[1],t+(' ' if abs(cos(radians(a)))>.3 else '\n')+s_ if abs(sin(radians(a)))<.95 else t+' '+s_,bold=big)
F.arrow(*O_,*pol(*O_,R+8,90),w=2.8)
add('3-05',1,F,'The 16 compass points and their bearings','A circle with 16 lines from the middle, 22.5° apart. Clockwise from the top: N 000°, NNE 022.5°, NE 045°, ENE 067.5°, E 090° and so on to NNW 337.5°.')
carry('3-05',2,'s2-maths-3-04',1);carry('3-05',3,'s2-maths-3-04',2)
S.save()
