"""p2-maths-2025: writes out/p2-maths-2025.json and figures. Can run again and again."""
from texts import *
from kit25 import *
O='p2-maths-';Y=Year('p2-maths')
WN,FR,A,B,M,OS,MO,LE,TI,WE,CA,AR,D3,D2,DA=OFF=['Whole numbers 1 to 200','Fractions','Addition','Subtraction','Multiplication','Open sentences','Money','Length','Time','Weight','Capacity','Area','Three-dimensional shapes','Two-dimensional shapes','Data collection and presentation']
for o,t,w,c in [('1-01',1,1,[WN]),('1-02',1,2,[WN]),('1-03',1,3,[WN]),('1-04',1,4,[WN]),('1-05',1,5,[A]),('1-06',1,6,[A]),('1-07',1,7,[B]),('1-08',1,8,[B]),('2-01',1,9,[A]),('2-02',1,11,[A,B]),
 ('1-09',2,1,[FR]),('1-10',2,2,[FR]),('2-03',2,4,[M]),('2-04',2,5,[M]),('2-05',2,6,[M]),('2-06',2,7,[M]),('2-08',2,9,[OS]),('2-09',2,10,[MO]),('2-10',2,11,[MO]),
 ('3-01',3,1,[LE]),('3-02',3,2,[LE]),('3-03',3,4,[TI]),('3-05',3,6,[WE]),('3-06',3,7,[CA]),('3-07',3,8,[AR]),('3-08',3,9,[D3]),('3-09',3,10,[D2]),('3-10',3,11,[DA])]:Y.keep(O+o,t,w,c)
Y.adapt(O+'2-07',2,8,[OS],{'previous_knowledge':[('In Primary 1 they found hidden numbers up to 10.','In Primary 1 they found hidden numbers in small sums.')]})
Y.new(1,10,[A],ADD3)
Y.new(2,3,[FR],THIRD)
Y.adapt('p1-maths-3-06',3,3,[TI],CLOCK)
Y.adapt(O+'3-04',3,5,[TI],{
 'subtopic':'The days of the week, the months of the year and the calendar',
 'objectives':[('1. say the twelve months in order\n2. say how many','1. say the seven days of the week and the twelve months in order\n2. name the day before and the day after\n3. say how many'),('3. find a day','4. find a day')],
 'materials':[('twelve cards with the names of the months','seven cards with the names of the days, twelve cards with the names of the months')],
 'previous_knowledge':'Pupils have heard the names of the days of the week and know numbers up to 31.',
 'presentation':[('Step 1: Twelve months.','Step 1: Seven days. Seven pupils stand in a row with the cards: Sunday, Monday, Tuesday, Wednesday, Thursday, Friday, Saturday. Read them together. "Which day comes after Tuesday?" (Wednesday.) "Which day comes before Friday?" (Thursday.) "Today is ... What was yesterday? What will tomorrow be?" After Saturday comes Sunday again.\nStep 2: Twelve months.'),
  ('Step 2: The ring of months.','Step 3: The ring of months.'),('Step 3: Read a calendar.','Step 4: Read a calendar.'),
  ('(Sunday.)\nStep 4: Weeks. "Go','(Sunday.) "Go'),
  ('Step 5: How many days?','Step 5: How long is a month?'),
  ('Board summary:\n','Board summary:\nSunday, Monday, Tuesday, Wednesday, Thursday, Friday, Saturday\n'),
  ('(Pupils copy the first two lines and the months.)','(Pupils copy the days and the months.)')],
 'evaluation':[('4. How many days are in one week?','4. Which day comes after Friday?'),('4. 7','4. Saturday')]})
Y.official(OFF);check(Y);Y.save()
exec(open('/work/ln/tmp/p2-maths-2025/figs.py').read())
