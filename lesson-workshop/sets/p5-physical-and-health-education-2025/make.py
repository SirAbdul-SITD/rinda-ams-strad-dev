import sys;sys.path.insert(0,'/work/ln/tmp/phe25')
from common import *
import figs
K='p5-physical-and-health-education';o=K+'-';k=K+'-2025';HERE='/work/ln/tmp/'+k
Y=Year(K)
RH,PF,VB,BB,SO,HO,HB,TE,LJ,NU,NF,PL,CD,DA,EM,BU,RS,RL=OFF=['Rhythmic activities','Components of physical fitness','Volleyball','Basketball','Soccer','Hockey','Handball','Tennis','Long jump','Nutrition','Nutrition and fitness','Plants with health benefits','Communicable and non-communicable diseases','Alcohol and drug abuse','Emergencies before the hospital','Burns and scalds','Safety education','Recreation, leisure and dance']
Y.official(OFF)
for a,t,w,c in [('1-02',1,2,[RH]),('1-06',1,5,[PF]),('2-05',1,7,[SO]),('2-01',1,10,[LJ]),('2-09',2,1,[VB]),('2-08',2,3,[BB]),('3-01',2,11,[NU]),
  ('3-02',3,1,[NF,NU]),('3-03',3,3,[NU]),('3-09',3,5,[CD]),('3-07',3,11,[DA])]:Y.keep(o+a,t,w,c)
Y.adapt(o+'1-01',1,1,[RH],{'previous_knowledge':'Pupils have stepped and clapped to a beat and danced in groups of eight counts in lower classes.'})
Y.adapt(o+'1-04',1,3,[PF],{
 'subtopic':'Endurance, strength, speed, suppleness and quickness',
 'objectives':[('explain endurance, strength and speed with examples','explain endurance, strength, speed, suppleness and quickness with examples')],
 'presentation':[('This term we look at three. Draw Figure 1 on the board.','First we look at three. Draw Figure 1 on the board.'),
  ('Step 5: Which one most?','Step 5: Two more. Suppleness is the power of the joints and muscles to bend and stretch far. We need it for tying a lace, dancing or picking fruit. Pupils sit, stretch the legs and reach slowly for the toes. Quickness of movement, also called agility, is the power to change direction or place quickly without falling. We need it to go round a player or to jump over a gutter. Pupils step left, right and back at your sign.\n\nStep 6: Which one most?'),
  ('(endurance and strength, both corners are right).','(endurance and strength, both corners are right). For suppleness they stretch the arms up on the spot, for quickness they hop from side to side: tying a lace, running round five bottles.'),
  ('Three components:','Five components:'),('Example: a sprint\n','Example: a sprint\n4. Suppleness: bending and stretching far. Example: reaching the toes\n5. Quickness (agility): changing direction quickly. Example: running round players\n')],
 'evaluation':[('2. Name three components of fitness.','2. Name five components of fitness.'),('2. Endurance, strength, speed\n','2. Endurance, strength, speed, suppleness, quickness (agility)\n')],
 'assignment':[('3. Which component does each person need most: (a) a goalkeeper who jumps for a ball (b) a farmer who hoes all morning (c) a person who pushes a car?','3. Which component does each person need most: (a) a child who catches a falling cup (b) a farmer who hoes all morning (c) a person who pushes a car (d) a dancer who bends back very far?'),('(a) speed (b) endurance (c) strength','(a) speed (b) endurance (c) strength (d) suppleness')]})
Y.adapt(o+'1-05',1,4,[PF],{'presentation':[('keep it for the lesson of week 8','keep it for the next lessons')]})
Y.adapt(o+'1-07',1,6,[PF],{
 'subtopic':'Measuring speed, quickness and suppleness',
 'objectives':[('3. compare times with decimals and find the difference.','3. compare times with decimals and find the difference.\n4. measure how far they can reach while sitting.')],
 'materials':[('bottles, 10 m of free ground behind the finish','bottles, 10 m of free ground behind the finish, a ruler or tape')],
 'previous_knowledge':'Pupils know the standing start from lower classes and the meaning of speed, quickness and suppleness.',
 'presentation':[('This test also shows how well we can turn: bend the knees','This test also shows quickness of movement, that is, how well we can turn: bend the knees'),
  ('Step 5: Write and calm down. Each pupil writes both results on the slip from the last lessons. Those who wait cheer for all or help as line judges. End with slow walking and stretching of the thighs and lower legs.','Step 5: Sit and reach. Now the muscles are warm. In pairs one sits with straight legs, the heels at a chalk line, and reaches slowly forward over the toes for two seconds. The partner measures from the line to the finger tips. Past the line is plus, before it is minus. Never jerk, never push the back of a partner. Example: Sani reaches 3 cm past the line today and 5 cm in a month, 5 − 3 = 2 cm more.\n\nStep 6: Write and calm down. Each pupil writes the results on the slip from the last lessons. End with slow walking and stretching of the thighs and lower legs.'),
  ('Measuring speed\nReaction','Measuring speed, quickness and suppleness\nReaction'),('Rest at least three minutes between two sprints.\n','Rest at least three minutes between two sprints.\nTest 3: sit and reach, slowly, never jerk; measure in centimetres from the heels to the finger tips\n')],
 'evaluation':[('5. How do we turn quickly at a line?','5. Which component does the sit and reach test measure?'),('5. Knees bent, short steps, then push off','5. Suppleness')]})
Y.adapt(o+'2-06',1,8,[SO],{'previous_knowledge':'Pupils can pass, control and dribble. In Primary 4 they played four against four and tried the work of a goalkeeper.'})
Y.adapt(o+'1-10',1,9,[LJ],{'previous_knowledge':'In Primary 4 pupils jumped from a short run of up to nine steps, taking off from one foot.',
 'presentation':[('Four parts. The long jump has four parts: run-up, take-off, flight and landing. Today we work on the first two.','Four parts. Pupils call out the four parts of the long jump: run-up, take-off, flight and landing. This year we want to jump with a longer run. Today we work on the first two parts.')]})
Y.adapt(o+'1-03',1,11,[RL,RH],{
 'subtopic':'Our group dance in free time: plan, practise, show',
 'objectives':[('3. judge a dance with three fair questions.','3. judge a dance with three fair questions.\n4. explain leisure and recreation and say why dance is good recreation.')],
 'presentation':[('Step 1: Plan on paper.','Step 1: Free time and dance. Leisure is the time that is left after school, duties, meals and sleep. Recreation is what we choose to do in it, because it makes us happy and fresh. Pupils name three kinds that they like. "Dance is recreation for the whole body. It keeps the heart fit, brings friends together, costs nothing and keeps the dances of our peoples alive." Ask, "When do people dance in your family?"\n\nStep 2: Plan on paper.'),
  ('Step 2: Share the jobs.','Step 3: Share the jobs.'),('Step 3: Practise.','Step 4: Practise.'),('Step 4: Show. Each group shows its dance. The others sit in a half circle, are quiet during the dance and clap after it.\n\nStep 5: Judge with three questions. Write them on the board:','Step 5: Show. Each group shows its dance. The others sit in a half circle, are quiet during the dance and clap after it.\n\nStep 6: Judge with three questions. Write them on the board:'),
  ('Our group dance\nA dance has three parts:','Our group dance\nLeisure: free time after school, duties, meals and sleep\nRecreation: what we choose to do in it to be happy and fresh, for example dance\nA dance has three parts:')],
 'evaluation':[('4. Name two jobs in the group.','4. What is recreation? Give two examples.'),('4. Any two: leader, beat, time, dancer','4. What we choose to do in our free time to be happy and fresh, for example dance and reading')]})
Y.adapt(o+'3-08',3,4,[CD],{'previous_knowledge':'Pupils learnt in lower classes that germs are too small to be seen and that soap cuts their road.'})
Y.adapt(o+'3-06',3,10,[DA],{'previous_knowledge':'Pupils know from Primary 4 the three groups of drugs, stimulants and depressants, and that a medicine is given by a health worker or a parent.'})
import re
v,g=50,round(50/3.6);assert g==14 and 28/14==2
Y.adapt('p4-physical-and-health-education-3-08',2,10,[RS],{
 'subtopic':'Road safety: on foot, on a bicycle, in a car',
 'objectives':[('3. tell how to behave in a car, on a motorcycle and near a parked bus.','3. tell how to behave on a bicycle, in a car and on a motorcycle.\n4. explain why a driver cannot stop at once.')],
 'materials':'Chalk or ash for a road on the school ground, a tape or a string of 14 m, cardboard cars or pupils as cars, light and dark cloths, Figure 1.',
 'previous_knowledge':'Pupils know the sign for school children, the zebra crossing and the traffic light. They know the numbers 112 and 122.',
 'introduction':'Lay the string of 14 m on the ground and let the class walk along it. "A car at 50 km an hour goes this whole way in one second. Count: twenty-one. Now it is here." Ask, "A child jumps in front of it at this end. What can the driver do in one second?" Listen to the answers. "Good drivers are not enough. We must help them."',
 'presentation':[(' Ask, "Why not on the other side?" There the cars would come from behind, and we could not see them. We walk in a single line.',' On the other side the cars would come from behind, and we could not see them. We walk in a single line; an older pupil walks last and holds the hand of a small one.'),
  ('Step 2: Cross in five steps. Mark a road of two lines on the school ground. Never cross on a real road for practice.','Step 2: Cross in five steps. Pupils of Primary 5 often take small brothers and sisters along, so they must do it perfectly. Mark a road of two lines on the school ground. Never cross on a real road for practice.'),
  ('Step 3: Hidden danger. A child who runs out between parked cars cannot be seen by the driver. Nor can one who crosses in front of a bus that has just stopped. Wait until the bus has gone. Balls roll onto roads; leave the ball, stop at the edge and look first. No phone or earphones while crossing. If you feel afraid, ask an adult to take you across.','Step 3: The way to stop. A driver sees a child, thinks, and only then brakes. That takes about one second, and at 50 km an hour the car goes about 14 m in it. Then the brakes need about 14 m more on a dry road: 14 + 14 = 28 m. On a wet road it is even longer. Measure 28 m on the field. So never run out between parked cars or in front of a bus that has just stopped, never after a ball, and use no phone or earphones while crossing.'),
  ('Step 4: Be seen. Hold a light and a dark cloth against the shade. Which one do we see from far? In the early morning, in the harmattan haze and in the rain light clothes help drivers to see us.','Step 4: Be seen. Hold a light and a dark cloth against the shade. Which one do we see from far? At dawn, in the harmattan haze and in the rain light clothes and a lamp help drivers to see us.'),
  ('Step 5: Riding. In a car:','Step 5: Riding. On a bicycle: ride on the right side with the traffic, one behind the other, with brakes and a bell that work, and a helmet if there is one; get off and push it over a big road. In a car:'),
  ('Do not go with a stranger who offers a lift.','Do not go with a stranger who offers a lift. After an accident stay away from the road and call an adult and 122.'),
  ('Safe on the way to school\nFootpath','Road safety\nFootpath'),
  ('Never cross between parked cars or in front of a bus that has stopped.\nLight clothes are seen better.\nIn a car:','A car at 50 km an hour needs about 14 + 14 = 28 m to stop.\nNever cross between parked cars or in front of a bus that has stopped.\nLight clothes are seen better.\nBicycle: right side, one behind the other, good brakes. In a car:')],
 'evaluation':'1. On which side of a road without a footpath do we walk, and why?\n2. Say the five steps of crossing.\n3. How far does a car go in one second at 50 km an hour?\n4. Why can a driver not stop at once? Give two reasons.\n5. Kemi rides her bicycle beside her friend and talks. What should they change?\n6. Which number do we call after an accident on the road?\nAnswers:\n1. On the left edge; so we see the vehicles that come towards us\n2. Find a safe place, stop at the edge, look left, right and left again, wait until the road is free, walk straight across\n3. About 14 m\n4. He or she first needs about a second to see and to brake; then the brakes also need time and way\n5. They ride one behind the other on the right side\n6. 122 or 112',
 'conclusion':'Two pupils play an older sister and a small brother and cross the pretend road. The class counts the five steps on the fingers. Lay the string down once more: "This is one second. Do not give it away."',
 'assignment':'1. Draw the way from your home to school. Mark the most dangerous place in red and write how you pass it with a small child.\n2. A car needs 14 m until the driver brakes and 20 m more to stop on a wet road. How long is the whole way?\n3. Look at a bicycle with an adult: brakes, bell, tyres, lamp. Write what is good and what must be repaired.\nAnswers:\n2. 14 + 20 = 34 m'})
addnew(Y,HERE+'/new1.txt');addnew(Y,HERE+'/new2.txt')
# ----- corrections of the subject editor (each old text must stand there exactly once)
def fix(ident,ch,care=None):
    i=f'{Y.key}-{ident}';n=Y.n[i]
    for k,v in ch.items():
        for a,b in (v if isinstance(v,list) else [(n[k],v)]):
            assert n[k].count(a)==1,(ident,k,n[k].count(a),a[:60]);n[k]=n[k].replace(a,b)
    if care:
        assert Y.care[i].count(care[0])==1,(ident,Y.care[i]);Y.care[i]=Y.care[i].replace(*care)
T3='Test 3: sit and reach, slowly, never jerk; measure in centimetres from the heels to the finger tips\n';RO='Run on until 5 m behind the finish line.'
fix('1-06',{'presentation':[('Rest at least three minutes between two sprints.\n'+T3+RO,RO+'\nRest at least three minutes between two sprints.\n'+T3.rstrip())]})
Y.save()
S=Set(k);figs.run(lambda i,n,F,t,a:S.add(f'{k}-{i}',n,F,t,a));final(S,k)
