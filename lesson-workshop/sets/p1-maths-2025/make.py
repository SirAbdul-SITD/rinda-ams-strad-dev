"""p1-maths-2025: writes out/p1-maths-2025.json and figures. Can run again and again."""
from texts import *
from kit25 import *
O='p1-maths-';Y=Year('p1-maths')
k=lambda o,t,w,c:Y.keep(O+o,t,w,c)
A,B='Addition','Subtraction'
import cov
for o,t,w,c in cov.K:k(o,t,w,c)
Y.adapt(O+'3-03',2,5,['Open sentences (1)'],OPEN1)
Y.new(2,9,[A,'Whole numbers 1 to 99'],ADD40)
Y.adapt(O+'2-09',2,10,['Money'],{
 'objectives':[('3. tell which','3. make a picture of a coin by rubbing\n4. tell which')],
 'materials':[('round cardboard pieces for coins,','some coins if you have them (50 kobo, 1 naira, 2 naira) or round cardboard pieces, thin paper,')],
 'presentation':[('100 kobo make 1 naira.','100 kobo make 1 naira. So two coins of 50 kobo make 1 naira.'),
  ('Step 4: Class money. Draw Figure 1.','Step 4: Rub a coin. Lay a coin under thin paper and hold it still. Rub over it softly with the side of a pencil. The picture of the coin comes out like magic! Pupils rub both sides. Without coins they draw round a bottle top and write 50 kobo or ₦1 in the ring. Count all the coins again before you go on.\nStep 5: Class money. Draw Figure 1.'),
  ('Step 5: Which is more?','Step 6: Which is more?'),('\nStep 6: Take care. Money',' Money'),('100 kobo = 1 naira','100 kobo = 1 naira\n50 kobo and 50 kobo make 1 naira.')],
 'evaluation':[('5. How many kobo make 1 naira?','5. How many coins of 50 kobo make 1 naira?'),('5. 100 kobo','5. Two')]},
 care='Coins are small enough to swallow: count them out and count them back, and let nobody put one into the mouth. Collect real notes yourself. Pupils wash their hands afterwards.')
Y.new(3,3,['Quantitative aptitude on ordering'],ORDER)
Y.new(3,4,['Open sentences (2)'],OPEN2)
Y.new(3,5,['Quantitative aptitude on addition and subtraction'],QUANT)
Y.adapt(O+'3-10',3,11,['Data collection'],{
 'objectives':[('3. read a simple picture chart and say which has most and which has fewest','3. read a simple chart and say which has most and which has fewest\n4. make a chart of the ages of a group')],
 'materials':[('chalk.','chalk, Figures 1 and 2.')],
 'presentation':[('Step 5: Groups count. Each group gets a handful of mixed bottle tops or leaves. They sort them, lay them in rows and count each row. One pupil from each group reports: "We have most ... We have fewest ..."',
  'Step 5: How old are we? Ask eight pupils for their age. Lay one bottle top for each answer: a row for 5 years, one for 6 years, one for 7 years. Figure 2 shows another class: 2 pupils are 5 years old, 5 pupils are 6 years old and 1 pupil is 7 years old. "Which age has the most?" (6 years.) Together they are 2 + 5 + 1 = 8 pupils.\nStep 6: Groups collect. Make a chalk line on the wall at the height of one pupil. Each group counts: How many of us are taller than the line? How many are shorter? They lay a row of tops for each answer. One pupil from each group reports: "Most of us are ..." Every height is good. We all grow.'),
  ('4 + 3 + 3 = 10\n(','4 + 3 + 3 = 10\nAge: 5 years 2, 6 years 5, 7 years 1\n(')],
 'evaluation':[('\nAnswers:\n1. 3','\n6. Look at Figure 2. How many pupils are 6 years old?\nAnswers:\n1. 3'),('5. 4','5. 4\n6. 5')]})
Y.official(cov.OFF);check(Y);Y.save()
exec(open('/work/ln/tmp/p1-maths-2025/figs.py').read())
