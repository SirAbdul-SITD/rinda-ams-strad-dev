import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p5-basic-science-2025']
from y25 import Year
from new1 import N
from new2 import D
from fig import *
Y=Year('p5-basic-science');s='p5-basic-science-';t='p5-basic-technology-'
Y.d['names']=list(dict.fromkeys(['Basic Science and Technology','Basic Science & Technology','BST']+Y.d['names']))
EN,ER,FL,AP,WP,SP,NP,WD,BO,JO,PL,RE,AB,CI,MG,DI,LE,MV,CL,EI,AE,CK,BE,MT,SA,DT,PT=OFF=['Changes in the environment','Erosion','Flooding','Air pollution','Water pollution','Soil pollution','Noise pollution','Waste and its disposal','Bones','Joints','Plants','Reproduction in plants','Acids and bases','Simple electric circuits','Magnetism','Drawing instruments','Levers','Motor vehicle parts','Classification of drones and remote control','External and internal components','Basic aerodynamics','Checks before a flight','Benefits of drones','Maintenance of drones','Safety and privacy','Drone technology','Products and types of drones']
Y.official(OFF)
for o,T,w,c in [(s+'1-01',1,1,EN),(s+'1-02',1,2,ER),(s+'1-03',1,3,FL),(s+'1-06',1,9,WD),(s+'2-01',1,10,BO),(s+'2-02',1,11,BO),
  (s+'2-03',2,1,JO),(s+'2-05',2,3,RE),(s+'2-06',2,4,RE),(s+'2-07',2,5,RE),(s+'3-04',2,6,AB),(s+'3-08',2,8,CI),(t+'2-02',3,3,MV),(t+'2-03',3,4,MV)]:Y.keep(o,T,w,[c])
Y.adapt(s+'1-05',1,8,[WD],{'presentation':[('After about six weeks they dig it out with a hoe and look.','After about six weeks, in the first week of the second term, they dig it out with a hoe and look.')],
 'conclusion':[('Choose the day for digging out the test and write it on the wall.','Write on the wall: "First week of the second term: we dig out our test."')]})
Y.adapt(s+'1-09',1,4,[AP],N['air'],'Read this first: do not make smoke for this lesson and burn nothing. Hang up the cards yourself, away from the traffic. Say the generator rule twice: it saves lives.')
Y.new(1,5,[WP],N['water'],'Read this first: stay in the classroom; do not take pupils to a river or a deep gutter. Use palm oil only, no engine oil. Nobody drinks from the test cups. Pour the oily water into a bin with sand, not into the gutter.')
Y.new(1,6,[SP],N['soil'],'Read this first: use clean soil from the garden and tins without sharp edges. Pupils do not collect glass, batteries or oily things. All wash their hands with soap after touching soil.')
Y.new(1,7,[NP],N['noise'],'Read this first: beat the tin softly and never close to an ear. Do not test loud sound on pupils. If a child often does not hear you, talk with the parents about a hearing test.')
Y.new(2,2,[PL],N['plants'],'Read this first: tie the bag only over leaves and take it off after the lesson. Pupils do not play with plastic bags: a bag over the head can kill. Use no unknown or stinging plants. Wash hands after touching soil.')
Y.adapt(s+'3-05',2,7,[AB],{'subtopic':'A colour test with zobo, and uses of acids and bases',
 'objectives':[('4. tell from a colour whether a thing is acidic or basic','4. tell from a colour whether a thing is acidic or basic\n5. give uses of acids and bases')],
 'presentation':[('a colour made from small plants called lichens.','a colour made from lichens, small living things that grow on stones and bark.'),('and do not eat or drink during the work.\n','''and do not eat or drink during the work.
Step 6: Uses. Put a spoon of lime juice into a green cup and wait, then add more. The colour goes back towards red. An acid and a base take away each other's strength. This is called neutralisation. Toothpaste, a base, works against the acid in the mouth. Medicine for stomach acid does the same. Vinegar keeps vegetables from going bad. Wood ash or lime powder makes a sour soil better; the lime powder is spread by adults only.
'''),('We never taste a thing to find out.','Uses: vinegar keeps food, soap cleans, toothpaste works against acid, wood ash helps sour soil\nAn acid and a base together: they neutralise each other.\nWe never taste a thing to find out.')],
 'evaluation':[('\nAnswers:','\n7. Give one use of an acid and one use of a base.\nAnswers:'),('\n6. Neutral','\n6. Neutral\n7. For example vinegar keeps vegetables from going bad; soap cleans, or toothpaste works against acid in the mouth')]})
Y.adapt(t+'3-08',2,9,[CI],{'previous_knowledge':'Pupils have lit a bulb with a cell and know that a circuit must be closed.'})
Y.adapt(t+'3-09',2,10,[MG],{'subtopic':'Poles, strength and direction of a magnet','previous_knowledge':'Pupils have seen a magnet pull small iron things. They know metals and the four directions.',
 'objectives':[('3. use a hanging magnet','3. state how like and unlike poles act on each other.\n4. use a hanging magnet')],
 'materials':[('A bar magnet for the teacher','Two bar magnets for the teacher')],
 'presentation':[('Remind pupils: magnets pull','Explain: magnets pull'),('Let one pupil test five things as a quick check.','Let pupils guess and then test five things.'),
  ('\nBoard summary:\n','''
Step 6: Two magnets. Draw Figure 3 on the board. Bring the N end of one magnet slowly to the S end of the other: they pull each other. Now N to N, then S to S: they push each other away. Rule: unlike poles attract, like poles repel. Magnets work in loudspeakers, electric motors and the doors of refrigerators.

Board summary:
'''),('A broken magnet has two poles in each piece.','A broken magnet has two poles in each piece.\nUnlike poles (N and S) attract. Like poles (N and N, S and S) repel.'),
  (' Collect ideas. A fair way: hang clips',' Hang clips'),(' With a compass sailors, pilots and hunters find their way at night and in fog. Check with the sun: it rises in the east.',' With a compass sailors and pilots find their way at night and in fog.')],
 'evaluation':[('\nAnswers:','\n7. What happens when two north poles come near each other?\nAnswers:'),('6. A small magnet needle that can turn','6. A small magnet needle that can turn\n7. They repel, that is, they push each other away')]})
Y.adapt(t+'1-07',2,11,[DI],{'previous_knowledge':'Pupils have drawn with ruler and pencil and know square corners and circles.'})
Y.adapt(t+'1-09',3,1,[DI],N['draw2'],'Read this first: the point of the compasses is sharp. Hand compasses out closed, count them, and let pupils sit while they use them. The point is turned to the paper, never to a person.')
Y.new(3,2,[LE],N['levers'],'Read this first: use pliers, opener and scissors only for showing, and close them after each show. Keep fingers out of the jaws. Pupils test with ruler and bottle tops only.')
R='Read this first: use a paper model only; no real drone is needed. In Nigeria an adult must have permission before flying a drone. '
Y.new(3,5,[CL,PT],D['kinds'],R+'In the acting game pupils walk slowly, and nobody plays near steps.')
Y.new(3,6,[EI],D['parts'],R+'Cut the thick carton yourself before the lesson. Do not open a real drone or its battery.')
Y.new(3,7,[AE],D['air'],R+'Stand on the ground when you drop the parachute, and nobody looks up from below it.')
Y.new(3,8,[DT],D['tech'],R+'Stay beside the pupil whose eyes are covered. Clear the floor of the grid.')
Y.new(3,9,[BE],D['benefits'],R+'The story of the nurse is invented; say so.')
Y.new(3,10,[CK,MT],D['checks'],R+'A swollen or wet drone battery can catch fire: no child touches one.')
Y.new(3,11,[SA],D['safety'],R+'Take no pictures of pupils without the yes of their parents.')
Y.save()
S=Set('p5-basic-science-2025');I='p5-basic-science-2025-'
from figs import draw
draw(S,I);S.save()
