"""j2-history-2025; can run again and again"""
import sys;sys.path.insert(0,'/work/ln')
from y25 import Year
import fig
from fig import *
SET='j2-history'
Y=Year(SET)
H='Hausa Culture (civilisation)';N='Non-centralised States'
I1='Inter-relationships among Nigerian peoples 1';I2='Inter-relationships among Nigerian peoples 2'
Y.new(1,1,[H],{
'topic':'Hausa Culture',
'subtopic':'The Hausa civilisation: towns, houses, crafts and learning',
'minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. explain the word civilisation and name five signs of it.
2. describe how a Hausa family compound was built and used.
3. explain how farming, crafts and trade worked together in Hausaland.
4. state two ways in which writing was used in Hausaland.""",
'materials':'A handful of damp earth on paper, a straw or some dry grass, chalkboard, exercise books, ruler, water and soap for washing hands.',
'previous_knowledge':'In JSS 1 students learnt the names of the Hausa states and saw how a walled city was ruled.',
'introduction':"""Press the damp earth into the shape of a pear and put it on the table. Ask, "Can you build a house with rooms, a flat roof and strong walls from pieces like this, without cement and without iron?" Let the class vote. Then say, "Builders in Hausaland did it for hundreds of years, and some of their work still stands. Today we ask what else these people could do.\"""",
'presentation':"""Step 1: What is a civilisation? Ask, "What does a people need before we call it a civilisation?" Collect answers and sort them into five signs: towns, government, special crafts, trade, and writing or learning. Say clearly that peoples without big towns had rich cultures too; the word tells how a society was organised, not who is better. Let students give one sign that they remember from the Hausa cities.

Step 2: A family compound. Draw Figure 1 and walk through it with a finger. The visitor enters by the zaure, the entrance room. There the head of the house receives guests, and children may learn or men may work there. Then comes an outer yard, and behind it the inner yard with the rooms of the family, the kitchen, the grain store and the well. Ask, "Why may a guest not walk straight into the inner yard?" (The family has its privacy.)

Step 3: How it was built. Show the pear of earth again. Such a sun-dried brick is called tubali. Builders set the bricks in wet earth in rows, laid strong pieces of palm wood, called azara, across the rooms and covered them with earth. Thick walls kept out the heat of the day. The outer wall was plastered, and many rich houses carried patterns pressed or cut into the plaster. Ask, "What is the enemy of such a house?" (Rain. The plaster had to be repaired regularly.)

Step 4: Work through the year. Draw a circle with two halves. Rainy season: planting, weeding, then harvest of millet, guinea corn, beans and cotton. Dry season: weaving, dyeing, leather work, smithing, building and trading journeys. Take cotton as an example: the farmer grew it, women spun much of the thread, a weaver wove narrow strips, a tailor joined them, a dyer coloured the cloth and a trader carried it away. Ask, "How many people worked on one gown?" (At least six.) The dyeing pits of Kofar Mata in Kano are still in use; by tradition they were begun in 1498.

Step 5: Learning. With Islam came schools and the Arabic script. Scholars wrote letters, laws and religious books in Arabic. Later Hausa itself was also written with Arabic letters; this writing is called ajami. Besides books there were praise singers and storytellers, who kept the memory of families and rulers. Hausa became a language of trade in many markets of West Africa. After the lesson everybody who touched the earth washes the hands.

Board summary:
Civilisation: a society with towns, government, special crafts, trade, and writing or learning.
Drawing: plan of a family compound (Figure 1).
Zaure: entrance room for guests. Inner yard: place of the family.
Tubali: sun-dried bricks of earth shaped like a pear. Azara: strong palm wood for the roof.
Rainy season: farming. Dry season: crafts, building and trade.
From cotton to gown: farmer, spinner, weaver, tailor, dyer, trader.
Learning: Arabic books and letters; ajami is Hausa written with Arabic letters.
Praise singers and storytellers kept history without writing.
Hausa became a language of trade in West Africa.""",
'evaluation':"""1. Name the five signs of a civilisation that we used today.
2. What is a zaure, and what is it for?
3. What are (a) tubali (b) azara?
4. Why did a house of earth need care every year?
5. Put these workers in the order of our lesson for a blue gown: dyer, farmer, weaver, trader, spinner, tailor.
6. What is ajami? What else was written in Hausaland?
Answers:
1. Towns, government, special crafts, trade, writing or learning.
2. The entrance room of the compound; guests are received there, so that the family keeps its privacy.
3. (a) sun-dried earth bricks shaped like a pear (b) strong pieces of palm wood for the roof
4. Rain washes the plaster and the earth away.
5. Farmer, spinner, weaver, tailor, dyer, trader.
6. Hausa written with Arabic letters. Letters, laws and religious books were written in Arabic.""",
'conclusion':'Six students stand in a line as the six workers on the gown. Each says one sentence about the work and passes an exercise book on as if it were the cloth. Then the class says which worker could be left out. (None.)',
'assignment':"""1. Copy the plan of the compound and label six parts.
2. Ask an older person how houses were built in your home area before cement was common. Write five sentences about walls, roof and care.
3. A compound had a store with 48 bundles of guinea corn after harvest. The family used 4 bundles a week. For how many weeks did the store last?
4. Choose one of the five signs of civilisation and show in four sentences how it can be seen in your own community today.
Answers:
3. 48 ÷ 4 = 12 weeks.""",
})
assert 48/4==12
for w in range(1,10):Y.keep(f'{SET}-1-{w:02d}',1,w+1,[N])
Y.keep(f'{SET}-2-01',2,1,[I1]);Y.keep(f'{SET}-2-02',2,2,[I1]);Y.keep(f'{SET}-2-03',2,3,[I2]);Y.keep(f'{SET}-2-04',2,4,[I2])
Y.keep(f'{SET}-2-05',2,5,['Ghana','Mali','Songhai']);Y.keep(f'{SET}-2-06',2,6,['Ghana','Mali','Songhai'])
Y.keep(f'{SET}-2-07',2,7,['Ghana']);Y.keep(f'{SET}-2-08',2,8,['Mali']);Y.keep(f'{SET}-2-09',2,9,['Songhai'])
Y.keep(f'{SET}-2-10',2,10,[H]);Y.keep(f'{SET}-3-01',3,1,[H,I2])
for w in range(2,11):Y.keep(f'{SET}-3-{w:02d}',3,w,[I2])
Y.official([H,N,I1,I2,'Ghana','Mali','Songhai'])
Y.save()

S=fig.Set(SET+'-2025')
F=Figure()
# compound: outer wall x 90..310, y 20..330, entrance at the bottom
F.rect(92,20,216,300,fill='lgrey',sw=6)
F.rect(165,262,70,58,fill='lblue');F.rect(186,317,28,8,fill='white',sw=0,stroke='white');F.text(200,292,'1',bold=True,halo=False)
F.rect(190,257,20,10,fill='lblue',stroke='lblue',sw=0)
F.line(95,205,180,205,w=5);F.line(220,205,305,205,w=5)
F.text(130,235,'2',bold=True)
for x,y in((102,30),(168,30),(234,30)):F.rect(x,y,64,46,fill='lred');F.text(x+32,y+24,'4',bold=True,halo=False)
for x in(134,200,266):F.rect(x-8,73,16,6,fill='white',stroke='white',sw=0)
F.text(200,170,'3',bold=True)
F.rect(102,135,48,50,fill='lred');F.text(126,161,'5',bold=True,halo=False)
F.circle(272,115,21,fill='lgreen');F.text(272,116,'6',bold=True,halo=False)
F.circle(272,170,15,fill='lblue');F.text(272,171,'7',bold=True,halo=False)
F.arrow(200,362,200,330,stroke='blue');F.text(200,374,'the visitor comes in here')
F.text(20,402,'1 zaure (entrance room)   2 outer yard   3 inner yard',anchor='start')
F.text(20,424,'4 rooms of the family   5 kitchen   6 grain store   7 well',anchor='start')
S.add(SET+'-2025-1-01',1,F,'Plan of a Hausa family compound (example)','A walled compound seen from above. The visitor enters at the bottom through the zaure, the entrance room, and comes to the outer yard. A wall with an opening leads to the inner yard with three rooms of the family, a kitchen, a round grain store and a well.')
S.save()
