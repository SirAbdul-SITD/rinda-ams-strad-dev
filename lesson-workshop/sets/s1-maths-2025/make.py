import sys;sys.path.insert(0,'/work/ln')
from math import log10,sqrt,pi
from y25 import Year
Y=Year('s1-maths')
B1='Number Base System (1)';B2='Number Base System (2)';IN='Laws of Indices';TR='Trigonometry';LG='Logarithms';MO='Modular Arithmetic'
SE='Sets';LO='Logic';EQ='Simple Equations and Variations';QU='Quadratic Equations';ME='Mensuration';DA='Data Presentation'
Y.official([B1,IN,TR,LG,B2,MO,SE,LO,EQ,QU,ME,DA])
O='By the end of the lesson, students should be able to:\n'
def close(a,b,d):
    assert round(a,d)==b,(a,b)
lg=lambda x:round(log10(x),4)
K=lambda o,t,w,*c:Y.keep('s1-maths-'+o,t,w,list(c))
# ---------------- Term 1
K('1-01',1,1,B1);K('1-02',1,2,B1);K('1-04',1,3,IN,LG);K('1-05',1,4,IN)

# T1 W5 logarithm and graph of 10^x
for x,y in((-1,.1),(-.5,.32),(0,1),(.25,1.78),(.5,3.16),(.75,5.62),(1,10)):close(10**x,y,2)
close(10**.3,2.0,1);close(log10(5),.70,2);close(log10(2),.30,2);close(10**.6,4.0,1);close(log10(8),.90,2);close(log10(3),.48,2);close(log10(7),.85,2)
assert 2**6==64 and 3**5==243 and 6**3==216 and 7**2==49 and 4**4==256
Y.new(1,5,[LG],{'topic':'Logarithms','subtopic':'From indices to logarithms: the graph of y = 10ˣ and the meaning of a logarithm','minutes':80,
'objectives':O+"""1. make a table of values of y = 10ˣ with the help of square roots
2. draw the graph of y = 10ˣ and describe it
3. read a power of 10 and a logarithm from the graph
4. change between index form and logarithm form and find simple logarithms""",
'materials':'Graph paper or squared paper, ruler, sharp pencils, square root tables or calculators, a sheet of card with y = 10ˣ written large',
'previous_knowledge':'Students know the laws of indices, fractional and negative indices and standard form, and can plot points.',
'introduction':'',
'presentation':"""Step 1: Table of values. We want y = 10ˣ for x from -1 to 1. Ask for the easy ones: 10⁻¹ = 0.1, 10⁰ = 1, 10¹ = 10.
For the others use last week's rule, that the index 1/2 means a square root:
10^0.5 = √10 = 3.16
10^0.25 = √3.16 = 1.78
10^0.75 = 10^0.5 × 10^0.25 = 3.16 × 1.78 = 5.62
10^(-0.5) = 1/3.16 = 0.32
x: -1 | -0.5 | 0 | 0.25 | 0.5 | 0.75 | 1
y: 0.1 | 0.32 | 1 | 1.78 | 3.16 | 5.62 | 10

Step 2: The graph. Scale: 8 cm for 1 unit on the x-axis, 1 cm for 1 unit on the y-axis. Plot the seven points and join them with one smooth curve. Compare with Figure 1. Ask what students see:
It crosses the y-axis at 1, because 10⁰ = 1.
It always rises, slowly at first and then faster and faster.
It comes near the x-axis on the left but never touches it: a power of 10 is never 0 or negative.
End of the first period.

Step 3: Reading the graph both ways.
From x up to the curve: when x = 0.3, y is about 2. So 10^0.3 = 2, nearly.
From y across to the curve and down: when y = 5, x is about 0.7. So 5 = 10^0.7, nearly. The news reaches 5 people after about 0.7 of a day.
This index, 0.7, is called the logarithm of 5 to base 10. We write log₁₀ 5 = 0.7.
Test: 2 × 5 = 10^0.3 × 10^0.7 = 10¹ = 10. It fits.

Step 4: Definition. The logarithm of a number to a given base is the power to which the base must be raised to give the number.
If aˣ = N, then logₐ N = x.
2⁶ = 64 is the same fact as log₂ 64 = 6.
log₃ 243 = 5 is the same fact as 3⁵ = 243.
Say together: "A logarithm is an index." Pairs change 7² = 49 and log₆ 216 = 3 into the other form.

Step 5: Simple logarithms without a graph. Let the logarithm be x and use index equations.
Example 1: log₄ 256 = x
4ˣ = 256 = 4⁴, so x = 4
Example 2: log₂ (1/8) = x
2ˣ = 1/8 = 2⁻³, so x = -3
Example 3: log₉ 3 = x
9ˣ = 3; 3²ˣ = 3¹; 2x = 1; x = 1/2
From a¹ = a and a⁰ = 1 we get logₐ a = 1 and logₐ 1 = 0.

Step 6: Numbers above 10. The graph ends at 10, but standard form takes us further.
50 = 5 × 10¹ = 10^0.7 × 10¹ = 10^1.7, so log₁₀ 50 is about 1.7.
Let students find log₁₀ 500 (about 2.7) and log₁₀ 20 (about 1.3).
Common mistakes: joining the points with a ruler, and reading log₂ 8 as 8 ÷ 2 = 4. It is 3.

Board summary:
y = 10ˣ
x: -1, -0.5, 0, 0.25, 0.5, 0.75, 1
y: 0.1, 0.32, 1, 1.78, 3.16, 5.62, 10
The curve crosses the y-axis at 1, always rises and never touches the x-axis.
From the graph: 10^0.3 = 2 and 5 = 10^0.7 (nearly), so log₁₀ 5 = 0.7.
If aˣ = N, then logₐ N = x. A logarithm is an index.
2⁶ = 64 means log₂ 64 = 6
logₐ a = 1; logₐ 1 = 0
log₂ (1/8) = -3, because 2⁻³ = 1/8
50 = 5 × 10¹ = 10^1.7, so log₁₀ 50 = 1.7 (nearly)""",
'evaluation':"""1. Where does the graph of y = 10ˣ cross the y-axis, and why?
2. Use your graph to find 10^0.6.
3. Use your graph to find log₁₀ 8.
4. Write 5³ = 125 in logarithm form.
5. Write log₁₀ 0.01 = -2 in index form.
6. Find log₇ 49 and log₂ 32.
7. Find x if log₅ x = 4.
Answers:
1. At y = 1, because 10⁰ = 1
2. About 4.0
3. About 0.9
4. log₅ 125 = 3
5. 10⁻² = 0.01
6. 2; 5
7. x = 5⁴ = 625""",
'conclusion':'Go back to the story: let a student show on the graph after what part of a day 3 people know the news (about 0.48, nearly half a day). Repeat with the class: "A logarithm is an index." Tell them to bring their graph next week: the tables they will use are this curve written down in numbers.',
'assignment':"""1. From your graph find log₁₀ 3 and log₁₀ 7. Then use standard form to give log₁₀ 30 and log₁₀ 700.
2. Find without a graph: (a) log₃ 27 (b) log₂ (1/4) (c) log₁₀ 10,000 (d) log₂₅ 5.
3. Find x: (a) log₂ x = 7 (b) logₓ 81 = 4.
4. Make a table of values of y = 2ˣ for x = -2, -1, 0, 1, 2, 3 and draw the graph. At which point do this curve and y = 10ˣ both cross the y-axis?
Answers:
1. About 0.48 and 0.85; about 1.48 and 2.85
2. (a) 3 (b) -2 (c) 4 (d) 1/2
3. (a) 128 (b) 3
4. y: 1/4, 1/2, 1, 2, 4, 8; both cross at (0, 1)"""})
Y.n['s1-maths-2025-1-05']['introduction']="""Tell this story: "On Monday one student hears a piece of news. On Tuesday 10 students know it, on Wednesday 100 and on Thursday 1,000." Write 10⁰, 10¹, 10², 10³ under the days. "After how many days do 1,000 know it?" (3.) "After how many days do 5 people know it?" Students feel that it is somewhere between 0 and 1. "Today we find that number, first with a drawing.\""""

# T1 W6 tables
for n,v in((3.46,.5391),(34.6,1.5391),(346,2.5391),(3.04,.4829),(52.7,1.7218),(52.74,1.7221),(634,2.8021),(5.06,.7042),(48.2,1.6830),(18.6,1.2695),(763,2.8825),(9.28,.9675),(5200,3.7160),(3000,3.4771)):assert lg(n)==v,(n,lg(n))
for l,v in((2.6120,409.3),(1.7345,54.26),(.4,2.512),(3.2580,1811),(.8,6.310),(1.3502,22.40)):
    assert abs(10**l-v)/v<.0003,(l,v,10**l)
Y.adapt('s1-maths-1-06',1,6,[LG],{
'subtopic':'Characteristic and mantissa; reading logarithm and antilogarithm tables for numbers greater than 1',
'objectives':O+"""1. state the characteristic of the logarithm of a number greater than 1
2. read the logarithm of a number greater than 1 from four-figure tables
3. find the number whose logarithm is given, using antilogarithm tables
4. find and correct mistakes in reading the tables""",
'materials':'Four-figure tables (one for two students), Figure 1 as a large chart on cardboard, the graphs of y = 10ˣ made last week',
'previous_knowledge':'Students know standard form, can explain a logarithm as an index and have read rough logarithms from the graph of y = 10ˣ.',
'introduction':"""Let students take out last week's graph and read log 3.46 from it. Write three or four of the answers on the board: 0.5, 0.54, 0.55. "Whose answer is right? The curve is the same, but our pencils are thick. Long ago people worked out these values once and for all, to four figures, and printed them in rows. Today we learn to read the rows.\"""",
'presentation':"""Step 1: Two parts. Logarithms to base 10 are called common logarithms and are written log N, without the base. Such a logarithm has a whole number part, the characteristic, and a decimal part, the mantissa.
For a number greater than 1, write it in standard form; the index of 10 is the characteristic.
3.46 = 3.46 × 10⁰, so the characteristic is 0.
34.6 = 3.46 × 10¹, so the characteristic is 1.
346 = 3.46 × 10², so the characteristic is 2.
The mantissa comes from the table.

Step 2: Reading the table. Draw Figure 1, three rows of the table. Example 1: log 34.6. Find 34 in the first column and move along to the column headed 6. The figures are 5391.
log 34.6 = 1.5391
Ask at once for log 346 (2.5391) and log 3.46 (0.5391). The mantissa is the same because the digits are the same.
Numbers with one or two figures: read 3,000 as 30 in column 0. log 3,000 = 3.4771.
Example 2: log 3.04. The digits are 304, so take row 30, column 4: 4829. log 3.04 = 0.4829.

Step 3: Four figures. The narrow difference columns on the right serve the fourth figure. Example 3: log 52.74. Row 52, column 7 gives 7218. In the same row the difference column 4 gives 3. Add: 7218 + 3 = 7221.
log 52.74 = 1.7221
Students open their own tables and check all these values.
End of the first period.

Step 4: Antilogarithms. To go from the logarithm back to the number, use the antilogarithm table for the decimal part only. The characteristic fixes the position of the point.
Example 4: find the number whose logarithm is 2.6120.
.612 in the antilog table gives 4093, so the digits are 4.093.
Characteristic 2: 4.093 × 10² = 409.3
Example 5: antilog 1.7345. Row .73, column 4 gives 5420; difference for 5 is 6; total 5426.
Number = 5.426 × 10¹ = 54.26

Step 5: Find the mistake. Write these lines; pairs correct them and name the mistake.
log 3.04 = 0.5315 (row 34 was read; it must be row 30, column 4: 0.4829)
log 5,200 = 2.7160 (5,200 = 5.2 × 10³, so the characteristic is 3: 3.7160)
antilog 0.5391 = 34.6 (characteristic 0 gives 3.46)

Step 6: Practice in pairs. One student gives a number between 1 and 1,000 with three figures. The partner finds the logarithm; the first one finds the antilog and should get the number back.

Board summary:
log N means log₁₀ N.
Logarithm = characteristic (whole number part) + mantissa (decimal part from the table)
Characteristic = index of 10 in standard form.
34.6 = 3.46 × 10¹; log 34.6 = 1.5391
log 346 = 2.5391; log 3.46 = 0.5391
log 3.04 = 0.4829 (row 30, column 4)
log 52.74 = 1.7221 (7218 + difference 3)
Antilog: look up the decimal part, then place the point with the characteristic.
antilog 2.6120 = 4.093 × 10² = 409.3
antilog 1.7345 = 5.426 × 10¹ = 54.26""",
'evaluation':"""1. State the characteristic of log 7,250.
2. Use tables to find log 634.
3. Use tables to find log 5.06.
4. If log 4.82 = 0.6830, write log 48.2 and log 4,820 without tables.
5. Use tables to find the number whose logarithm is 0.4000.
6. Use tables to find the number whose logarithm is 3.2580.
Answers:
1. 3
2. 2.8021
3. 0.7042
4. 1.6830; 3.6830
5. 2.512
6. 1,811""",
'conclusion':'Ask one student to explain to the others how the characteristic of 8.24 differs from that of 824, and why the mantissa does not differ. Let the class say which table leads to the logarithm and which leads back to the number.',
'assignment':"""1. Use tables to find: (a) log 18.6 (b) log 763 (c) log 9.28.
2. Use tables to find the antilogarithm of: (a) 0.8000 (b) 1.3502.
3. Without tables, show that log 634 lies between 2 and 3.
4. log 2 = 0.3010. Write log 20, log 2,000 and the number whose logarithm is 1.3010.
Answers:
1. (a) 1.2695 (b) 2.8825 (c) 0.9675
2. (a) 6.310 (b) 22.40
3. 10² = 100 and 10³ = 1,000, and 634 lies between 100 and 1,000.
4. 1.3010; 3.3010; 20"""})
K('1-07',1,7,LG)

# T1 W8 codes
code=lambda s:' '.join(f'{ord(c):02X}' for c in s)
assert code('KANO')=='4B 41 4E 4F' and code('JOS')=='4A 4F 53' and code('EDE')=='45 44 45' and code('ABA')=='41 42 41' and code('BENIN')=='42 45 4E 49 4E'
assert f'{65:08b}'=='01000001' and 255==0xff and 0b10110110==0xB6 and 0x3C==60==0b00111100 and 0b01001101==77==0x4D and 0x5A==90 and 0b11100101==0xE5==229
PIC=['18','24','42','7E','42','42','42','00'];PIC2=['7E','18','18','18','18','18','18','00'];PIC3=['7E','40','40','7C','40','40','7E','00']
Y.new(1,8,[B2],{'topic':'Number Bases in Computing','subtopic':'Binary and hexadecimal codes for letters, pictures and commands','minutes':80,
'objectives':O+"""1. explain why a computer works with base two and what a bit and a byte are
2. change a byte directly between base two and base sixteen
3. write and read a short word in number code
4. draw a small picture from its hexadecimal code
5. write a simple list of commands in code""",
'materials':'Eight cards with 128, 64, 32, 16, 8, 4, 2, 1 on the front and 0 on the back, squared paper, pencils; no computer is needed',
'previous_knowledge':'Students can convert between base two, base ten and base sixteen and know the digits A to F.',
'introduction':"""Stand at the light switch, or hold up a torch or a card with ON and OFF. "This switch knows only two words. Can I send you the word KANO with it?" Take ideas, such as one flash for A and two for B. "Inside a computer there are only tiny switches, a very great number of them. Yet it shows letters, pictures and games. Today we find out how, with numbers you already know.\"""",
'presentation':"""Step 1: Bits and bytes. A switch is on or off: 1 or 0. That is why computers use base two. One binary digit is a bit; eight bits are a byte. Eight students hold the cards 128, 64, 32, 16, 8, 4, 2, 1 in this order and show the number for 1 and the back for 0. Draw Figure 1.
01000001₂ = 64 + 1 = 65
Ask for the largest number in one byte: 11111111₂ = 255. With 0 that makes 256 different codes.

Step 2: Base sixteen, the short way of writing. 16 = 2⁴, so four bits are exactly one hexadecimal digit. Cut the byte in two halves and change each half.
10110110₂: 1011 = 11 = B and 0110 = 6, so B6₁₆
Backwards: 3C₁₆: 3 = 0011 and C = 12 = 1100, so 00111100₂ = 60
Say: "People write 3C because eight zeros and ones are hard to read. The machine still sees the bits."

Step 3: Letters. Computers all over the world have agreed on one number for each letter: A = 65, B = 66 and so on to Z = 90.
A = 65 = 41₁₆; since the alphabet goes on in order, B = 42, C = 43 ... I = 49, J = 4A, K = 4B ... O = 4F, P = 50, Q = 51.
Example 1: write KANO in code. 4B 41 4E 4F
Example 2: read 4A 4F 53. J, O, S (53₁₆ = 83 = 65 + 18, the 19th letter): JOS.
Pairs write their own names and exchange the codes.
End of the first period.

Step 4: Pictures. A small picture is a grid of squares. In each row 1 means a dark square and 0 a white one, so one row of eight squares is one byte. Draw Figure 2.
Row 1: 00011000 = 18₁₆
Row 4: 01111110 = 7E₁₆
The whole picture is 18 24 42 7E 42 42 42 00: a letter A. Let students shade it row by row on squared paper.

Step 5: Commands. A program is a list of commands, and they are numbers too. Invent a machine code for the class. Two hexadecimal digits make one command: the first says what, the second how many times.
1 = step forward; 2 = quarter turn right; 3 = quarter turn left; F0 = stop
Program: 13 21 12 31 11 F0
Read: 3 steps forward, turn right, 2 steps, turn left, 1 step, stop. A student is the robot and walks it. Groups write a program from the door to the teacher's table and test it. Real machines have other code tables, but they work in this way.
Common mistake: grouping from the left. Always make groups of four from the right and fill up with zeros on the left: 110101₂ = 0011 0101 = 35₁₆.

Board summary:
Bit: one binary digit, 0 or 1. Byte: 8 bits, from 0 to 255 (FF₁₆).
4 bits = 1 hexadecimal digit, because 2⁴ = 16. Group from the right.
10110110₂ = 1011 0110 = B6₁₆
3C₁₆ = 0011 1100₂ = 60
Letters: A = 65 = 41₁₆, B = 42₁₆ ... O = 4F₁₆, P = 50₁₆ ... Z = 5A₁₆
KANO = 4B 41 4E 4F
Pictures: 1 = dark square, 0 = white square; a row of 8 squares is one byte.
Commands: each number stands for one action. A program is a list of commands.
Programmers write in base sixteen because it is short; the machine works in base two.""",
'evaluation':"""1. What are a bit and a byte?
2. Change 11100101₂ to base sixteen.
3. Change 4D₁₆ to base two and to base ten. Which letter has this code?
4. Write the word EDE in hexadecimal code.
5. On a grid of 8 by 8 draw the picture 7E 18 18 18 18 18 18 00. Which letter is it?
6. In the class code, what does the program 12 31 14 F0 make the robot do?
Answers:
1. A bit is one binary digit, 0 or 1. A byte is a group of 8 bits.
2. 1110 0101 = E5₁₆
3. 01001101₂ = 77; M
4. 45 44 45
5. The letter T (one bar of six squares and a stem two squares wide)
6. Two steps forward, a quarter turn left, four steps forward, stop""",
'conclusion':'Flash or clap one letter as eight signals, on or off, and let the class write the byte, change it to base sixteen and name the letter. Ask: "Why do people write 7E and not 01111110?" (It is shorter and there are fewer mistakes.)',
'assignment':"""1. Change to base sixteen: (a) 11001010₂ (b) 1011111₂.
2. Change A7₁₆ to base two and to base ten.
3. Read this town: 42 45 4E 49 4E. Then write ABA in code.
4. Draw the letter E on a grid of 8 by 8 and write its eight bytes in base sixteen.
5. Write a program in the class code that makes the robot walk once round a square with sides of 3 steps.
Answers:
1. (a) CA₁₆ (b) 0101 1111 = 5F₁₆
2. 10100111₂ = 167
3. BENIN; 41 42 41
4. Answers vary, for example 7E 40 40 7C 40 40 7E 00
5. 13 21 13 21 13 21 13 F0 (with 31 in place of 21 the robot walks round the other way)"""})
assert 0b11001010==0xCA and 0b1011111==0x5F and 0xA7==167==0b10100111
K('1-03',1,9,MO)

# T1 W10 practice
def b(s,n):return int(s,n)
assert b('312',5)-b('143',5)==82-48==34==b('114',5)==b('100010',2) and b('13',4)*2==14==b('32',4)
assert abs(16**.75*3**-2/27**(-1/3)-8/3)<1e-9 and 8**4==4**6 and 48//3==16
assert (lg(58.6),lg(3.47))==(1.7679,.5403) and abs(10**1.1541-14.26)<.01 and 5*2%7==3 and 100==8*12+4
assert b('231',4)==45==b('55',8) and b('110',2)*b('101',2)==30==b('110',5) and abs(32**.4*8**(-1/3)-2)<1e-9 and 25**3==5**6 and 125**2==5**6
assert (lg(7.25),lg(46.3))==(.8603,1.6656) and abs(10**(.8603*2)-52.56)<.02 and 7*3%10==1 and -11%8==5
assert b('23',7)==17 and 2**5//8==4 and 60%7==4
Y.new(1,10,[B1,IN,LG,MO],{'topic':'Number Work: Mixed Practice','subtopic':'Bases, indices, logarithms and modular arithmetic: choosing the right rule','minutes':80,
'objectives':O+"""1. recognise which topic a mixed question belongs to and name the rule it needs
2. solve questions that join two topics, writing every line
3. find and correct common mistakes in number work
4. check an answer by a second way""",
'materials':'Eight question cards for each group, copied by hand from Step 5, four-figure tables, one sheet of paper per student for a rule list',
'previous_knowledge':'Students have learnt number bases, indices, logarithms and modular arithmetic this term.',
'introduction':"""Quick quiz, true or false, answered with thumbs up or down: "1000₂ is eight." "5⁰ = 0." "log 5 + log 2 = 1." "-1 is the same as 6 in mod 7." "13₄ + 13₄ = 26₄." Write the answers without comment: true, false, true, true, false. "Two were false. By the end of the lesson everybody can say why." (5⁰ = 1; seven and seven are fourteen, which is 32₄.)""",
'presentation':"""Step 1: What does the question want? In a mixed test nobody tells you the chapter. Write the signs and let the class name the rule.
A small number below the line, as in 312₅: base; go through base ten.
A power, a root or an unknown index: write everything as powers of one base.
log: a logarithm is an index; add for ×, subtract for ÷.
mod, days, clocks, seasons: keep only the remainder.
Each student begins a rule list with these four lines and one example for each.

Step 2: Bases. Example 1: work out 312₅ - 143₅ and give the answer in base two.
Units: 2 - 3, borrow five: 7 - 3 = 4
Fives: 0 - 4, borrow five: 5 - 4 = 1
Twenty-fives: 2 - 1 = 1
Answer 114₅ = 25 + 5 + 4 = 34 = 100010₂
Second way: 82 - 48 = 34. Ask why the 1 of 312 became 0 (it was lent).

Step 3: Indices. Example 2: evaluate 16^(3/4) × 3⁻² ÷ 27^(-1/3).
16^(3/4) = 2³ = 8; 3⁻² = 1/9; 27^(-1/3) = 1/3
8 × 1/9 ÷ 1/3 = 8/9 × 3 = 8/3
Example 3: solve 8^(x + 1) = 4^(2x).
2^(3x + 3) = 2^(4x)
3x + 3 = 4x
x = 3
Second way: 8⁴ = 4,096 and 4⁶ = 4,096.
End of the first period.

Step 4: Logarithms and remainders. Example 4: without tables, log 25 + log 4 = log 100 = 2.
The same law holds for every base: log₂ 48 - log₂ 3 = log₂ 16 = 4.
Example 5: with tables, the square root of 58.6 × 3.47.
1.7679 + 0.5403 = 2.3082
2.3082 ÷ 2 = 1.1541
antilog: 14.26
Second way: 60 × 3.5 = 210, and 14² = 196, 15² = 225. It fits.
Example 6: it is March. Which month is it 100 months from now? 100 = 8 × 12 + 4, so 100 ≡ 4 (mod 12): July.

Step 5: Stations. Groups of four take the cards one after another. The first solves, the second checks by another way, the third names the rule, the fourth writes; then they change places. Go round and collect one good solution and one mistake for the end.
1. Change 231₄ to base eight.
2. 110₂ × 101₂, answer in base five
3. 32^(2/5) × 8^(-1/3)
4. Solve 25ˣ = 125².
5. log₃ 54 - log₃ 2
6. 7.25² with tables
7. Reduce -11 to mod 8.
8. Solve 7x ≡ 1 (mod 10).
Answers for the teacher: 1. 55₈; 2. 110₅; 3. 2; 4. x = 3; 5. log₃ 27 = 3; 6. about 52.6; 7. 5; 8. x = 3.

Board summary:
Base question: go through base ten; borrow and carry the base.
312₅ - 143₅ = 114₅ = 34 = 100010₂
Index question: write powers of one base.
8^(x + 1) = 4^(2x): 3x + 3 = 4x, x = 3
Logarithm: add for ×, subtract for ÷, multiply for a power, divide for a root.
log 25 + log 4 = log 100 = 2
Remainder question: 100 ≡ 4 (mod 12), so 100 months after March is July.
Not true: 5⁰ = 0 (it is 1); 2³ + 2⁴ = 2⁷ (it is 24); log 5 + log 2 = log 7 (it is log 10 = 1)
Always check by a second way.""",
'evaluation':"""1. Which rule do you need for 9^(x - 1) = 27?
2. Solve it.
3. Change 23₇ to base two.
4. Find log₂ 32 - log₂ 8 without tables.
5. Use tables to find 7.25 × 46.3 to 3 significant figures.
6. Today is Friday. Which day is it 60 days from now?
Answers:
1. Write both sides as powers of 3 and make the indices equal.
2. 2x - 2 = 3, x = 5/2
3. 17 = 10001₂
4. log₂ 4 = 2
5. 0.8603 + 1.6656 = 2.5259; 336
6. 60 ≡ 4 (mod 7): Tuesday""",
'conclusion':'Show the good solution and the mistake that you collected, without names. Each student adds to the rule list one mistake that he or she will not make again and keeps the list for the examination.',
'assignment':"""1. Find x if 24ₓ = 1110₂.
2. Evaluate (1/4)^(-1/2) + 7⁰ - 2⁻¹.
3. Solve 3^(2x - 1) = 27.
4. Given log 2 = 0.3010 and log 7 = 0.8451, find log 14 and log 3.5 without tables.
5. A health worker visits a village every 9 days. The first visit is on a Monday. On which day of the week is the fifth visit?
6. Write one mixed question of your own with its full solution.
Answers:
1. 2x + 4 = 14, x = 5
2. 2 + 1 - 1/2 = 5/2
3. 2x - 1 = 3, x = 2
4. 1.1461; 0.5441
5. 4 × 9 = 36 ≡ 1 (mod 7): Tuesday
6. Answers vary."""})
assert abs(7.25*46.3-335.7)<.1 and round(10**2.5259)==336 and 36%7==1

# ---------------- Term 2
K('1-08',2,1,SE);K('1-09',2,2,SE);K('2-06',2,3,LO);K('2-07',2,4,LO);K('1-10',2,5,EQ);K('2-01',2,6,EQ);K('2-02',2,7,EQ)
K('2-03',2,8,QU);K('2-04',2,9,QU)
def roots(a,b_,c):
    D=b_*b_-4*a*c;return round((-b_+sqrt(D))/2/a,2),round((-b_-sqrt(D))/2/a,2)
assert roots(1,8,5)==(-.68,-7.32) and roots(1,-2,-5)==(3.45,-1.45) and roots(3,-12,5)==(3.53,.47) and roots(2,-7,4)==(2.78,.72) and roots(5,2,-4)==(.72,-1.12)
assert roots(1,2,-6)==(1.65,-3.65) and roots(1,-10,18)==(7.65,2.35) and roots(3,4,-2)==(.39,-1.72) and roots(1,12,30)==(-3.55,-8.45) and roots(2,-4,-1)==(2.22,-.22) and roots(1,-7,5)==(6.19,.81) and roots(6,5,-3)==(.40,-1.24)
Y.adapt('s2-maths-1-08',2,10,[QU],{
'subtopic':'Perfect squares, completing the square and the quadratic formula',
'objectives':O+"""1. find the number that makes x² + bx a perfect square
2. solve a quadratic equation by completing the square
3. follow the steps that lead to the quadratic formula
4. solve a quadratic equation with the formula to 2 decimal places""",
'materials':'One paper square and two equal paper strips for Figure 1, the graph of y = x² - 2x - 3 drawn last week, square root tables or calculators',
'previous_knowledge':'Students can solve quadratic equations by factorising and by reading a graph, and can expand (x + 4)².',
'introduction':"""Let students look at last week's graph again. "We solved x² - 2x - 3 = 2, that is x² - 2x - 5 = 0, and read about 3.4 and -1.4. Who can factorise x² - 2x - 5?" Nobody can: no two whole numbers have product -5 and sum -2. "The graph shows that there are two roots, but only roughly. Today we find them as exactly as we like.\"""",
'presentation':"""Step 1: Perfect squares. Expand (x + 4)² = x² + 8x + 16. Ask how 16 comes from 8 (half of 8 is 4, and 4² = 16).
Rule: to make x² + bx a perfect square, add the square of half of b.
Show it with paper (Figure 1): the square x² and two strips 4 by x leave an empty corner of 4 × 4 = 16. We "complete the square".
Oral practice: x² + 12x needs 36; x² - 6x needs 9; x² + 3x needs (3/2)² = 9/4.

Step 2: Solving. Example 1: x² + 8x + 5 = 0
x² + 8x = -5
x² + 8x + 16 = -5 + 16
(x + 4)² = 11
x + 4 = ±√11 = ±3.317
x = -0.68 or x = -7.32 (2 d.p.)
Example 2, the equation of the graph: x² - 2x - 5 = 0
x² - 2x + 1 = 5 + 1
(x - 1)² = 6
x = 1 ± 2.449
x = 3.45 or x = -1.45
Compare with the readings from the graph.
Common mistakes: adding 16 on one side only, and forgetting ±.

Step 3: A number before x². Example 3: 3x² - 12x + 5 = 0. Divide every term by 3 first.
x² - 4x = -5/3
x² - 4x + 4 = -5/3 + 4 = 7/3
(x - 2)² = 2.333
x = 2 ± 1.528
x = 3.53 or x = 0.47
End of the first period.

Step 4: The formula. We do the same steps once with letters, and never need to do them again. Students give the reason for each line.
ax² + bx + c = 0
x² + (b/a)x = -c/a
(x + b/2a)² = b²/4a² - c/a = (b² - 4ac)/4a²
x + b/2a = ±√(b² - 4ac)/2a
x = [-b ± √(b² - 4ac)]/2a
The line of the fraction goes under the whole top, under -b too.

Step 5: Using it. Write a, b and c with their signs first.
Example 4: 2x² - 7x + 4 = 0; a = 2, b = -7, c = 4
b² - 4ac = 49 - 32 = 17
x = (7 ± 4.123)/4
x = 2.78 or x = 0.72
Example 5: 5x² + 2x = 4. First make one side 0: 5x² + 2x - 4 = 0; a = 5, b = 2, c = -4
b² - 4ac = 4 - 4 × 5 × (-4) = 4 + 80 = 84
x = (-2 ± 9.165)/10
x = 0.72 or x = -1.12
If b² - 4ac is negative, there is no real root: the curve does not meet the x-axis.

Step 6: Which way? Pairs choose for x² - 9 = 0, x² + 7x + 10 = 0 and x² + 7x + 9 = 0. (Square root; factors; formula.)

Board summary:
To complete the square of x² + bx, add (b/2)².
x² + 8x + 5 = 0
x² + 8x + 16 = 11
(x + 4)² = 11
x = -4 ± 3.317 = -0.68 or -7.32
If there is a number before x², divide by it first.
Quadratic formula for ax² + bx + c = 0:
x = [-b ± √(b² - 4ac)]/2a
2x² - 7x + 4 = 0: x = (7 ± √17)/4 = 2.78 or 0.72
Write a, b, c with their signs before you begin.
Try factors first; if they are not found quickly, use the formula.""",
'evaluation':"""1. What must be added to x² + 20x to make a perfect square?
2. Write x² - 14x + 49 as a square.
3. Solve x² + 2x - 6 = 0 by completing the square, to 2 decimal places.
4. State a, b and c for 3x² = 5x + 1.
5. Solve 3x² + 4x - 2 = 0 with the formula, to 2 decimal places.
6. Show that x² + 3x + 5 = 0 has no real roots.
Answers:
1. 100
2. (x - 7)²
3. (x + 1)² = 7, x = -1 ± 2.646: 1.65 or -3.65
4. 3x² - 5x - 1 = 0: a = 3, b = -5, c = -1
5. x = (-4 ± √40)/6 = (-4 ± 6.325)/6: 0.39 or -1.72
6. b² - 4ac = 9 - 20 = -11 is negative.""",
'conclusion':'Let one student explain with the paper square and strips what "completing" means. The class says the formula twice, once from the board and once with the board covered.',
'assignment':"""1. Solve by completing the square, to 2 decimal places: (a) x² - 10x + 18 = 0 (b) x² + 12x + 30 = 0 (c) 2x² - 4x - 1 = 0.
2. Solve with the formula, to 2 decimal places: (a) x² - 7x + 5 = 0 (b) 6x² + 5x = 3.
3. Solve x² - 3x - 10 = 0 by factors and with the formula. Do the answers agree?
Answers:
1. (a) (x - 5)² = 7: 7.65 or 2.35 (b) (x + 6)² = 6: -3.55 or -8.45 (c) (x - 1)² = 3/2: 2.22 or -0.22
2. (a) (7 ± √29)/2 = 6.19 or 0.81 (b) (-5 ± √97)/12 = 0.40 or -1.24
3. Yes: 5 and -2; (3 ± 7)/2"""})
K('2-05',2,11,QU)
# ---------------- Term 3
K('3-02',3,1,TR);K('3-03',3,2,TR);K('3-04',3,3,TR);K('3-05',3,4,TR);K('3-06',3,5,ME);K('3-07',3,6,ME);K('3-08',3,7,ME)
P=22/7
assert (100*12-25*6)/3==350 and 100+25+4*.5*15*6.5==320 and abs((9*3-1)/3-8.67)<.01
assert round(P*(60**2-50**2)*70)==242000 and round(2*100+P*70)==420 and round(100*70+P*35*35)==10850
assert abs(8*5.5*.035-1.54)<1e-9 and abs(P*.7**2*1-1.54)<1e-9
assert (144*9-64*6)/3==304 and round(P*(49-25)*14)==1056 and round(P*7*7*10)==1540
assert round(2*40+P*28)==168 and round(40*28+P*14*14)==1736
assert abs((36*4.5-16*3)/3-38)<1e-9 and round(P*(10**2-9**2)*21)==1254 and 20*10-P*49/2==123 and abs(12*7.7*.05/(P*1.4**2)-.75)<1e-9
Y.new(3,8,[ME],{'topic':'Mensuration','subtopic':'Compound shapes, hollow solids and the frustum of a pyramid','minutes':80,
'objectives':O+"""1. find the perimeter and the area of a compound plane shape
2. find the volume and the surface area of a frustum of a square pyramid
3. find the volume of a hollow cylinder
4. solve problems in which one volume is poured into another shape""",
'materials':'Paper pyramid with its top cut off parallel to the base, piece of pipe or a tin open at both ends, tape or string, ruler, calculators or tables',
'previous_knowledge':'Students can find areas of sectors, volumes and surfaces of solids, and the volume of a frustum of a cone.',
'introduction':"""Put the cut paper pyramid, the pipe and a sketch of a running track on the table. "Not one of these has a formula of its own on our list. Yet a builder, a well digger and a games master must measure them." Ask: "Which shapes that you know do you see in them?" (Two pyramids; two cylinders, one inside the other; a rectangle and two half circles.) "Cut, add, subtract: that is the whole secret of today.\"""",
'presentation':"""Step 1: A compound plane shape. Draw Figure 1. Example 1: a running track goes round a field that is a rectangle 100 m by 70 m with a half circle on each short side. Find the length of one round and the area of the field (π = 22/7).
Two half circles of diameter 70 m make one circle of radius 35 m.
One round = 2 × 100 + 22/7 × 70 = 200 + 220 = 420 m
Area = 100 × 70 + 22/7 × 35 × 35 = 7,000 + 3,850 = 10,850 m²
Ask: "Why are the two sides of 70 m not part of the round?" (They lie inside the field.)

Step 2: Frustum of a pyramid. Draw Figure 2. Example 2: a concrete block is a frustum with a square base of side 10 cm, a square top of side 5 cm and a height of 6 cm. Find its volume.
Complete the pyramid. Let the small pyramid cut off have height h. By similar triangles
h/5 = (h + 6)/10
10h = 5h + 30
h = 6 cm
Whole pyramid: base 10 cm, height 6 + 6 = 12 cm
V = 1/3 × 10² × 12 - 1/3 × 5² × 6
= 400 - 50
= 350 cm³

Step 3: Its surface. The four sides are trapeziums. The slant height of the whole pyramid is √(12² + 5²) = 13 cm. The cut is halfway up, so the slant height of each trapezium is 6.5 cm.
One side = 1/2 × (10 + 5) × 6.5 = 48.75 cm²
Total surface = 100 + 25 + 4 × 48.75 = 320 cm²
Common mistake: using the height 6 cm in place of the slant height 6.5 cm.
End of the first period.

Step 4: Hollow cylinder. Draw Figure 3. Example 3: a concrete ring for a well has an outer radius of 60 cm, an inner radius of 50 cm and a height of 70 cm. Find the volume of concrete.
V = πR²h - πr²h = π(R² - r²)h
= 22/7 × (3,600 - 2,500) × 70
= 22 × 1,100 × 10
= 242,000 cm³, or 0.242 m³
Warn: R² - r² is not (R - r)². Here it is 1,100, not 100.

Step 5: The same volume in a new shape. Example 4: 3.5 cm of rain falls on a flat roof 8 m by 5.5 m, and all of it runs into an empty cylindrical tank of radius 70 cm. How deep is the water in the tank?
Change all lengths to metres: 3.5 cm = 0.035 m, 70 cm = 0.7 m.
Water = 8 × 5.5 × 0.035 = 1.54 m³
22/7 × 0.7 × 0.7 × d = 1.54
1.54d = 1.54
d = 1 m
Say: "The shape changes, the volume does not."

Step 6: Measure. Groups measure the pipe or the open tin: outer and inner diameter and length. They calculate the volume of the material and compare.

Board summary:
Compound shape: cut it into shapes you know; add or subtract.
Track: round = 200 + 220 = 420 m; area = 7,000 + 3,850 = 10,850 m²
Frustum of a pyramid: volume of the whole pyramid - volume of the small pyramid
Sides 10 and 5, height 6: h/5 = (h + 6)/10, h = 6
V = 400 - 50 = 350 cm³
Surface = two squares + four trapeziums = 100 + 25 + 195 = 320 cm²
Hollow cylinder: V = π(R² - r²)h
Well ring: 22/7 × 1,100 × 70 = 242,000 cm³
When water or metal changes its shape, the volume stays the same.
Use one unit for all lengths.""",
'evaluation':"""Take π = 22/7.
1. A field is a rectangle 40 m by 28 m with a half circle on each side of 28 m. Find the distance round it.
2. Find the area of the field in number 1.
3. A frustum of a pyramid has square ends of sides 12 cm and 8 cm and a height of 3 cm. Find the height of the small pyramid cut off.
4. Find the volume of the frustum in number 3.
5. A pipe is 14 cm long, with outer radius 7 cm and inner radius 5 cm. Find the volume of its material.
6. A box 22 cm by 14 cm by 5 cm is full of water. The water is poured into a cylinder of radius 7 cm. How deep is it?
Answers:
1. 80 + 88 = 168 m
2. 1,120 + 616 = 1,736 m²
3. h/8 = (h + 3)/12, h = 6 cm
4. 1/3 × 144 × 9 - 1/3 × 64 × 6 = 432 - 128 = 304 cm³
5. 22/7 × 24 × 14 = 1,056 cm³
6. 1,540 ÷ 154 = 10 cm""",
'conclusion':'Hold up the three objects again. For each one a student says what was added and what was subtracted. Remind the class of three habits: a sketch first, one unit for everything, and π in the last line only.',
'assignment':"""Take π = 22/7.
1. A frustum of a pyramid has square ends of sides 6 m and 4 m and a height of 1.5 m. Find its volume.
2. A concrete pipe is 21 cm long. Its outer radius is 10 cm and its wall is 1 cm thick. Find the volume of concrete.
3. A half circle of diameter 14 cm is cut out of a sheet of card 20 cm by 10 cm. Find the area that is left.
4. 5 cm of rain falls on a roof 12 m by 7.7 m and runs into an empty cylindrical tank of radius 1.4 m. How deep is the water?
Answers:
1. h/4 = (h + 1.5)/6, h = 3 m; 1/3 × 36 × 4.5 - 1/3 × 16 × 3 = 54 - 16 = 38 m³
2. Inner radius 9 cm; 22/7 × 19 × 21 = 1,254 cm³
3. 200 - 77 = 123 cm²
4. 4.62 m³ ÷ 6.16 m² = 0.75 m"""})
assert 22*14*5==1540 and abs(P*1.96-6.16)<1e-9 and abs(12*7.7*.05-4.62)<1e-9
Y.adapt('s1-maths-3-09',3,9,[DA],{
'objectives':[('1. organise raw data in a frequency table','1. name ways of collecting data and organise raw data in a frequency table')],
'presentation':[('Step 1: Raw data. The number of brothers','Step 1: Raw data. We collect data by counting, by measuring, by asking people (interview or questionnaire) or from records such as a register. Here is the number of brothers'),
 ('sisters of 30 students:\n2 3 1 4','sisters of 30 students, collected by asking:\n2 3 1 4'),
 ('Raw data are data not yet arranged.','Data are collected by counting, measuring, asking or from records. Raw data are data not yet arranged.')],
'evaluation':[('1. What is meant by raw data?','1. What is meant by raw data? Name two ways of collecting data.'),('1. Data as collected, not yet arranged','1. Data as collected, not yet arranged. Any two of: counting, measuring, asking (interview, questionnaire), records')]})
K('3-10',3,10,DA)
Y.save()

# ---------------- figures
import fig
from fig import *
S=fig.Set('s1-maths-2025')
F=Figure()
nm=['−1' if i==0 else '−0.5' if i==5 else '0' if i==10 else '0.5' if i==15 else '1' if i==20 else '' for i in range(21)]
A=F.axes((-1,1),(0,10),.1,1,x=40,w=310,h=340,edge='xy',xnames=nm,xlabel='x',ylabel='y')
A.plot(lambda x:10**x,-1,1,stroke='blue')
for x in(-1,-.5,0,.25,.5,.75,1):A.point(x,10**x,'','n')
A.line((.7,0),(.7,10**.7),dash=True,stroke='red');A.line((-1,10**.7),(.7,10**.7),dash=True,stroke='red')
A.text(-.45,5.5,'y = 5');A.text(.45,8.6,'y = 10ˣ');A.text(.81,.5,'0.7')
S.add('s1-maths-2025-1-05',1,F,'Graph of y = 10ˣ','A smooth curve through (−1, 0.1), (−0.5, 0.32), (0, 1), (0.25, 1.78), (0.5, 3.16), (0.75, 5.62) and (1, 10). Broken lines go from y = 5 to the curve and down to x = 0.7.')
F=Figure();cw=33;x0=8;R=[None,30,34,52];names=['']+[str(i) for i in range(10)]
for r,row in enumerate(R):
    y=10+r*28
    vals=names if row is None else [str(row)]+[f'{round(log10(row/10+c/100)*1e4):04d}' for c in range(10)]
    for c,v in enumerate(vals):
        X=x0+c*cw if c==0 else x0+c*cw+2
        hit=(row,c-1) in((34,6),(30,4),(52,7))
        F.rect(x0+c*(cw+2),y,cw+2,28,fill='lblue' if (row is None or c==0) else 'lred' if hit else 'none',sw=2.5 if hit else 1)
        F.text(x0+c*(cw+2)+(cw+2)/2,y+14,v,size=13,bold=(row is None or c==0 or hit),halo=False)
S.add('s1-maths-2025-1-06',1,F,'Three rows of the logarithm table','Rows 30, 34 and 52 of a four-figure table with the columns 0 to 9. Marked: row 30, column 4: 4829; row 34, column 6: 5391; row 52, column 7: 7218.')
F=Figure()
pv=[128,64,32,16,8,4,2,1]
for i,p in enumerate(pv):
    on=p in(64,1);X=22+i*45
    F.rect(X,30,40,46,r=5,fill='lblue' if on else 'none');F.text(X+20,53,str(p),halo=False,bold=on);F.text(X+20,96,'1' if on else '0',bold=on,size=18)
F.brace(22,197,112,'0100 = 4');F.brace(202,377,112,'0001 = 1')
F.text(200,14,'One byte: 64 + 1 = 65, the code of the letter A',bold=True)
S.add('s1-maths-2025-1-08',1,F,'One byte: the code of the letter A','Eight cards with 128, 64, 32, 16, 8, 4, 2 and 1. The cards 64 and 1 are on and have 1 below them, the others 0. The halves 0100 and 0001 are 4 and 1, so the byte is 41 in base sixteen.')
F=Figure();s=24
F.text(70+4*s-0,14,'picture',bold=True);F.text(312,14,'bits',bold=True);F.text(375,14,'code',bold=True)
for r,h in enumerate(PIC):
    bits=f'{int(h,16):08b}';y=28+r*s
    F.text(52,y+s/2,str(r+1))
    for c,b_ in enumerate(bits):F.rect(70+c*s,y,s,s,fill='mblue' if b_=='1' else 'none',sw=1.3)
    F.text(312,y+s/2,bits[:4]+' '+bits[4:]);F.text(375,y+s/2,h,bold=True)
F.text(30,28+4*s,'row',rot=90)
S.add('s1-maths-2025-1-08',2,F,'A picture made of eight bytes','A grid of 8 by 8 squares with dark squares that form the letter A. Beside each row stand its bits and its code in base sixteen: 18, 24, 42, 7E, 42, 42, 42, 00.')
F=Figure();k=20;a=70;b_=20;xx=130   # x drawn as 130, 4 drawn as 50
q=130;st=50;X,Yy=90,30
F.rect(X,Yy,q,q,fill='lblue');F.rect(X+q,Yy,st,q,fill='lgreen');F.rect(X,Yy+q,q,st,fill='lgreen')
F.line(X+q+st,Yy+q,X+q+st,Yy+q+st,dash=True);F.line(X+q,Yy+q+st,X+q+st,Yy+q+st,dash=True)
F.text(X+q/2,Yy+q/2,'x²',size=20,halo=False);F.text(X+q+st/2,Yy+q/2,'4x',halo=False);F.text(X+q/2,Yy+q+st/2,'4x',halo=False);F.text(X+q+st/2,Yy+q+st/2,'16',bold=True)
F.text(X+q/2,Yy-13,'x');F.text(X+q+st/2,Yy-13,'4');F.text(X-14,Yy+q/2,'x');F.text(X-14,Yy+q+st/2,'4')
F.label('empty corner:\n4 × 4 = 16',X+q+st-6,Yy+q+st/2,X+q+st+18,Yy+q+st/2-4)
S.add('s1-maths-2025-2-10',1,F,'Completing the square of x² + 8x','A square x² and two strips 4 by x. The empty corner, drawn with broken lines, has the area 4 × 4 = 16 and completes the square with the side x + 4.')
F=Figure();m=2.0;w,h=100*m,70*m;r=35*m;x0,y0=100,20
F.path(f'M{x0} {y0} L{x0+w} {y0}');F.path(f'M{x0} {y0+h} L{x0+w} {y0+h}')
F.arc(x0+w,y0+r,r,-90,90);F.arc(x0,y0+r,r,90,270)
F.line(x0,y0,x0,y0+h,dash=True);F.line(x0+w,y0,x0+w,y0+h,dash=True)
F.text(x0+w/2,y0+14,'100 m');F.text(x0+w/2,y0+h-14,'100 m');F.text(x0+24,y0+r,'70 m');F.text(x0+w-24,y0+r,'70 m')
F.dot(x0+w,y0+r);F.line(x0+w,y0+r,x0+w+r,y0+r,w=1.2);F.text(x0+w+r/2,y0+r-12,'35 m')
S.add('s1-maths-2025-3-08',1,F,'A running track round a field','A rectangle 100 m by 70 m with a half circle of radius 35 m on each short side. The short sides are broken lines, because they lie inside the field.')
F=Figure()   # oblique square pyramid: base 10, top 5, height 6+6
u=15
def pt(x,y,z):return (190+u*x+.45*u*y,230-u*z*.95-.32*u*y)
B=[pt(-5,-5,0),pt(5,-5,0),pt(5,5,0),pt(-5,5,0)];T=[pt(-2.5,-2.5,6),pt(2.5,-2.5,6),pt(2.5,2.5,6),pt(-2.5,2.5,6)];V=pt(0,0,12)
F.polygon([B[0],B[1],T[1],T[0]],fill='lblue');F.polygon([B[1],B[2],T[2],T[1]],fill='lgrey')
F.polygon(T,fill='white')
F.seg(B[2],B[3],dash=True,w=1.3);F.seg(B[3],B[0],dash=True,w=1.3);F.seg(B[3],T[3],dash=True,w=1.3)
for t in T:F.seg(t,V,dash=True,w=1.3)
c0,c1=pt(0,0,0),pt(0,0,6);F.seg(c0,V,dash=True,w=1.3,stroke='red')
F.dot(*c0,2.5);F.dot(*c1,2.5)
F.side(B[0],B[1],'10 cm')
XL=78
for z0,z1,t in((0,6,'6 cm'),(6,12,'h')):
    p,q_=pt(0,0,z0),pt(0,0,z1);F.line(XL-8,p[1],XL+8,p[1],w=1);F.line(XL-8,q_[1],XL+8,q_[1],w=1);F.arrow(XL,p[1],XL,q_[1],both=True,w=1,size=8);F.text(XL-24,(p[1]+q_[1])/2,t)
F.label('5 cm',*mid(T[1],T[2]),318,T[1][1]-34)
F.label('small pyramid\ncut off',*mid(T[1],V,.55),290,62)
F.label('frustum',*mid(B[1],T[2],.6),325,165)
S.add('s1-maths-2025-3-08',2,F,'Frustum of a square pyramid','A block with a square base of side 10 cm, a square top of side 5 cm and a height of 6 cm. Broken lines above it complete the pyramid; the small pyramid cut off has the height h.')
F=Figure();cx=200;R_,r_,H_=120,100,140;e=.32
F.line(cx-R_,60,cx-R_,60+H_);F.line(cx+R_,60,cx+R_,60+H_);F.arc(cx,60+H_,R_,180,360,ry=R_*e)
F.ellipse(cx,60,R_,R_*e,fill='lgrey');F.ellipse(cx,60,r_,r_*e,fill='white')
F.dot(cx,60);F.line(cx,60,*[cx+r_,60],w=1.3);F.text(cx+46,48,'50 cm')
F.arrow(cx-R_-20,60,cx-R_-20,60+H_,both=True,w=1,size=8);F.text(cx-R_-46,60+H_/2,'70 cm')
F.arrow(cx,60+H_+58,cx+R_,60+H_+58,both=True,w=1,size=8);F.text(cx+R_/2,60+H_+72,'60 cm');F.line(cx,60+H_+50,cx,60+H_+66,w=1);F.line(cx+R_,60+H_+4,cx+R_,60+H_+66,w=1)
F.text(cx,60+H_/2+30,'ring of concrete')
S.add('s1-maths-2025-3-08',3,F,'A concrete ring for a well','A hollow cylinder 70 cm high. The outer radius is 60 cm and the radius of the hole is 50 cm.')
S.save()
