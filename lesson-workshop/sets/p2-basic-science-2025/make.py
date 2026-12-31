"""p2-basic-science-2025: writes out/p2-basic-science-2025.json and figures. Can run again and again."""
import sys
sys.path.insert(0,'/work/ln/tmp/p1-basic-science-2025')
import importlib.util as _iu
_s=_iu.spec_from_file_location('texts2','/work/ln/tmp/p2-basic-science-2025/texts.py');X=_iu.module_from_spec(_s);_s.loader.exec_module(X)
from kitsc import *
B_='p2-basic-science-';T_='p2-basic-technology-';Y=Year('p2-basic-science')
S1='The senses I';S2='The senses II';SO='Soil';FL='Floating and sinking';LM='Measurement of length and mass';MT='Measurement of time';CO='Colours'
PL='Plants';AN='Animals';SD='Forms of energy: sound';ST='Simple technology';DT='Developed technology'
k=lambda o,t,w,*c:Y.keep(B_+o,t,w,c)
# ---- term 1
Y.adapt(B_+'1-01',1,1,[S1],{'previous_knowledge':'Pupils can name the parts of the face and know that we see with the eyes and hear with the ears.'})
k('1-02',1,2,S1);k('1-03',1,3,S1);k('1-04',1,4,S1);k('1-05',1,5,S2)
Y.new(1,6,[S2],X.ROAD,care='Practise only on a chalk road in the class or the yard. If a pupil in the class cannot see or hear well, speak with the child before the lesson and choose the games so that he or she can take part.')
k('1-06',1,7,SO);k('1-07',1,8,SO)
Y.adapt(B_+'1-08',1,9,[SO],{'subtopic':'What we do with each soil; models from clay',
 'objectives':[('2. make a small pot from clay','2. make a model from clay, for example a pot or a tortoise')],
 'presentation':[('Step 4: Make a pot. Each pupil rolls a ball of clay, pushes a thumb into the middle and turns the ball while pressing the wall gently. The wall must not be too thin. Put a mark on the bottom and leave the pots in the shade for some days to dry. Say, "Our pots are not baked, so they are only for looking at. Water makes them soft again."',
  'Step 4: Make a model. "A model is a small copy of a real thing. A clay goat does not eat, but it looks like a goat." Pupils choose.\nA pot: roll a ball, push a thumb into the middle and turn the ball while you press the wall gently. The wall must not be too thin.\nA tortoise: press half a ball flat for the shell, then add a head and four short legs. Wet the places where you join them.\nPut a mark on the bottom and leave the models in the shade for some days to dry. Say, "Our models are not baked, so they are only for looking at. Water makes them soft again."'),
  ('Baked clay is hard.\n(Pupils copy and draw a pot, a block and a plant.)','Baked clay is hard.\nA model is a small copy of a real thing.\n(Pupils copy and draw a pot, a block and a plant.)')],
 'evaluation':[('5. What must be done to a clay pot to make it hard and strong?','5. What must be done to a clay pot to make it hard and strong?\n6. What is a model?'),('5. It is dried and baked in a hot fire','5. It is dried and baked in a hot fire\n6. A small copy of a real thing')],
 'conclusion':[('Show the class the best things about three pots.','Show three models and say what is good about each one.')],
 'assignment':[('2. Draw your clay pot.','2. Draw your clay model.')]})
Y.new(1,10,[FL],X.FLOATW,care='An adult stays with the water from the first minute to the last and empties the bowl at the end. Peel and test the oranges before the lesson. Tape any sharp edge of a tin.')
Y.new(1,11,[FL],X.FLOATA,care='Fly kites only in an open field, far from electric wires, roads, roofs and wells, and not when rain or thunder is near. Use thread, never metal wire. No pupil puts nylon over the face or thread round the neck.')
# ---- term 2
Y.new(2,1,[LM],X.LENG);Y.new(2,2,[LM],X.MASS);Y.new(2,3,[MT],X.SEC)
Y.new(2,4,[MT],X.CLOCK,care='Cut the carton and push the pins through yourself before or during the lesson, and cover each point with cork or thick tape. Count the pins at the beginning and at the end.')
k('1-09',2,5,CO);k('1-10',2,6,CO);k('2-01',2,7,CO);k('2-09',2,8,PL)
Y.adapt(B_+'2-10',2,9,[PL],{'previous_knowledge':'Pupils know four kinds of plants and have looked at stems and leaves on a walk.',
 'presentation':[('Shake off the soil and wash the roots in the bowl. Pupils point to root, stem and leaves.','Shake off the soil and wash the roots in the bowl. Name the parts: root, stem, leaf. Show also a flower and a fruit. Pupils say the names and point.')]})
k('3-01',2,10,PL)
Y.adapt(B_+'3-02',2,11,[PL],{'materials':[('A small tin for watering; Figure 1.','A small tin for watering; Figure 1. For the plant album of next term: lay some fallen leaves between old newspapers and put a heavy book on them.')],
 'presentation':[('Guess what will happen by next week.','Guess how they will look in three days.')],
 'conclusion':[('Promise, "We shall visit the three sisters next week,"','Promise, "We shall look at the three sisters again in three days,"')]})
# ---- term 3
Y.adapt(B_+'3-03',3,1,[PL],{'subtopic':'The parts of plants that we eat; our plant album',
 'objectives':[('3. wash fruits and vegetables before eating','3. wash fruits and vegetables before eating\n4. make a page for a plant album')],
 'materials':[('a bowl of clean water.','a bowl of clean water; for the album a sheet of paper for each group, paste, and leaves that have been lying between old newspapers under a heavy book for a week or longer (press them at the end of the second term); Figures 1 and 2.')],
 'presentation':[('Step 5: Plan a plate. In pairs pupils choose foods from three different baskets for one meal, for example rice (seed), tomato stew (fruit) and spinach (leaf). Four pairs tell the class.',
  'Step 5: Our plant album. "An album is a book of pictures or things that we want to keep." Draw Figure 2. Each group pastes one dry, flat leaf from the school compound on a sheet. Beside it they write or tell four things: the name, where it grows, how it looks and what it gives us, for example food, shade, wood or flowers. Tie all the sheets together with a string: this is the plant album of the class. Leave empty pages for new plants.'),
  ('We wash fruits and vegetables before we eat.\n','We wash fruits and vegetables before we eat.\nOur album shows the plants of our school.\n')],
 'evaluation':[('5. What must we do to fruits before we eat them?','5. What must we do to fruits before we eat them?\n6. Name two things that we write beside a leaf in the album.'),
  ('5. Wash them with clean water','5. Wash them with clean water\n6. Any two: its name, where it grows, how it looks, what it gives us')],
 'assignment':[('3. Draw a carrot under the soil with its leaves above.','3. Look for a fallen leaf of a new plant on your way home with an adult. Bring it for the album.')]},
 care='Paste only leaves from plants that you know. Some leaves are poisonous or make the skin itch. Pupils pick up fallen leaves, put nothing into the mouth and wash their hands afterwards.')
Y.adapt(B_+'3-04',3,2,[AN],{'subtopic':'Animals in our school and what covers their bodies',
 'objectives':[('1. name four kinds of body covering','1. name animals that we see in our school and four kinds of body covering')],
 'previous_knowledge':'Pupils can name many animals and know that animals are living things.',
 'presentation':[('Step 1: Look and touch. Pass round','Step 1: Animals of our school. Stand at the door or walk softly round the compound. "Which animals do you see or hear?" A lizard on the wall, ants, birds, a hen, a goat, a butterfly. Pupils only look. They do not chase or catch an animal.\nStep 2: Look and touch. Pass round'),
  ('Step 2: Four coverings.','Step 3: Four coverings.'),('Step 3: What is it good for?','Step 4: What is it good for?'),('Step 4: Same or different?','Step 5: Same or different?'),
  ('Step 5: Who am I?','Step 6: Who am I?'),('Animals have different body coverings.\n','Animals of our school: lizard, hen, bird, ant\nAnimals have different body coverings.\n')],
 'evaluation':[('5. What do feathers do for a bird?','5. What do feathers do for a bird?\n6. Name two animals that you see in our school.'),('5. They keep it warm and help it to fly','5. They keep it warm and help it to fly\n6. Any two that are true for your school, for example a lizard and a hen')]})
k('3-05',3,3,AN);k('3-06',3,4,AN)
Y.adapt(B_+'3-07',3,5,[AN],{'subtopic':'Animals that help us, animals that harm us, animals on the road',
 'objectives':[('3. tell how to keep safe from animals that harm','3. tell how to keep safe from animals that harm\n4. say what to do when an animal is on the road')],
 'materials':[('Figure 1.','Figures 1 and 2.')],
 'presentation':[('Step 5: Sort it. Pupils put the drawings into the two circles and give the reason. A bee may stand where the circles meet. Ask, "Shall we kill all bees because they sting?" (No. We need them.)',
  'Step 5: Animals on the road. Draw Figure 2. "A cow and a goat cannot read a road sign. They may run in front of a car." The herder leads them along the edge of the road and stops the cars before they cross. Drivers go slowly and wait. Pupils say and act:\nI do not chase an animal near a road.\nMy goat is on the road: I do not run after it. I call an adult.\nI let the cows pass and stand far back.\nStep 6: Sort it. Pupils put the drawings into the two circles and give the reason. A bee may stand where the circles meet, because it helps us and it can sting.'),
  ('Cover your food. Sleep under a net.\n','Cover your food. Sleep under a net.\nI do not run after an animal on the road.\n')],
 'evaluation':[('5. What do you do when you see a snake?','5. What do you do when you see a snake?\n6. Your goat runs onto the road. What do you do?'),('5. Stand back, go away slowly and call an adult','5. Stand back, go away slowly and call an adult\n6. I do not run after it. I call an adult.')]},
 care='Any bite or scratch from a dog, cat or wild animal: an adult washes it at once with soap and much water for 15 minutes and takes the child to a clinic the same day, even if it is small. A snake bite is always an emergency for the hospital.')
Y.adapt(T_+'2-01',3,6,[SD],{'subtopic':'Sound is energy; things that make sound',
 'previous_knowledge':'Pupils know from the first term that a thing shakes when it makes a sound.'})
Y.new(3,7,[SD],X.INSTR,care='Use rubber bands without cracks and keep them away from faces. Check that no bottle or tin has a sharp edge. Beans and small stones go into the bottle, never into the mouth, nose or ear: count them back.')
Y.new(3,8,[ST],X.SIMPLE1,care='No fire in this lesson: the stones and the tin are tested cold. Only you hold the hoe. Put it away before the groups begin to work.')
Y.new(3,9,[ST],X.SIMPLE2)
Y.new(3,10,[DT],X.DEV1,care='Do not bring a lighter, matches or gas to the class. Ask nobody to show one. If a pupil has one in the bag, take it calmly and speak with the parents.')
Y.new(3,11,[DT],X.DEV2)
Y.official([S1,S2,SO,FL,LM,MT,CO,PL,AN,SD,ST,DT]);check(Y);Y.save()
exec(open('/work/ln/tmp/p2-basic-science-2025/figs.py').read())
