import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p4-basic-science-2025']
from y25 import Year
from new import N,ROCK1,ROCK2
from fig import *
Y=Year('p4-basic-science');s='p4-basic-science-';t='p4-basic-technology-'
Y.d['names']=list(dict.fromkeys(['Basic Science and Technology','Basic Science & Technology','BST']+Y.d['names']))
CH,PL,AN,WA,MO,TE,RO,LI,EL,SH,MA,VE=OFF=['Changes in nature','Developmental changes in plants','Growth and changes in animals','Water','The mouth','The teeth','Rocks','Light energy','Basic electricity','Shape construction','Simple machines','Vehicles']
Y.official(OFF)
for o,T,w,c in [(s+'1-01',1,1,CH),(s+'1-02',1,2,CH),(s+'1-04',1,3,CH),(s+'1-05',1,4,PL),(s+'1-07',1,7,AN),(s+'1-08',1,8,AN),(s+'1-09',1,9,AN),(s+'3-01',1,10,WA),
  (s+'3-02',2,1,WA),(s+'3-05',2,2,WA),(s+'3-06',2,3,WA),(s+'2-07',2,5,MO),(s+'2-08',2,6,TE),(s+'2-09',2,7,TE),(t+'2-06',3,6,SH),(t+'2-08',3,8,VE)]:Y.keep(o,T,w,[c])
Y.new(1,5,[PL],N['leaf']);Y.new(1,6,[PL],N['fruit'])
Y.adapt(s+'3-04',2,4,[WA],{'previous_knowledge':'Pupils know the water cycle and that a clear liquid can still have something mixed in it.'})
Y.new(2,8,[RO],ROCK1)
Y.adapt('p5-basic-science-3-01',2,9,[RO],ROCK2,'Read this first: only you use the candle, far from paper and hair. Pupils sit at their places. Break no stones with a hammer: splinters can hit the eyes. Say clearly that nobody plays or swims in a quarry.')
Y.new(2,10,[LI],N['light1'],'Read this first: nobody looks at the sun, not even through a tube. That can blind the eyes. Do not shine the torch into eyes, and choose a room that is a little dark but where nobody can fall.')
Y.new(2,11,[LI],N['light2'],'Read this first: tape the edges of the mirrors and count them at the end. Never catch the sun with a mirror. If a mirror breaks, only you pick up the pieces.')
Y.new(3,1,[EL],N['static'],'Read this first: these tests are safe because the electricity is very weak. Do no test with a socket or a generator. Collect the plastic strips afterwards; nobody pulls plastic over the head.')
Y.new(3,2,[EL],N['current'],'Read this first: use only torch cells. Never show anything on a live socket and never open a cell. Small round batteries burn the throat when swallowed: count the cells and keep them away from small children.')
Y.adapt(t+'1-09',3,3,[SH],{'previous_knowledge':'Pupils can draw with a ruler and know the square, the triangle and the circle.',
 'introduction':[('Let them test it with a corner tester.','Let them test the corners with a corner tester. This is any piece of paper folded two times, so that the first fold lies on itself: it has a true square corner.')],
 'presentation':[('You will use this fold again in third term, when you make wheels for a model car.','You will use this fold again later this term, when you make wheels for a model car.')]})
Y.adapt(t+'2-02',3,4,[SH],{'previous_knowledge':'Pupils know the square and the cube from Mathematics. They can fold and cut paper and use a corner tester.','materials':[('ruler, pencil,','ruler, pencil, corner tester of folded paper,')]})
Y.adapt(t+'2-04',3,5,[SH],{'previous_knowledge':'Pupils can name flat shapes and have folded a square into triangles.'})
Y.new(3,7,[MA],N['lever'],'Read this first: two strong helpers hold the bag. Keep feet and fingers from under the load, and let the plank go down slowly. Try the lever before the lesson, so that the stone cannot roll away.')
Y.adapt(t+'3-01',3,9,[VE],{'previous_knowledge':'Pupils know land, water and air vehicles.'})
Y.adapt(t+'3-02',3,10,[VE],{'previous_knowledge':'Pupils know land vehicles and the triangle as a strong frame. They know from the lamps of a car how riders and drivers warn others.'})
Y.adapt(t+'3-03',3,11,[VE,SH],{'previous_knowledge':'Pupils can find the middle of a paper circle by folding, and they know how the wheels of a bicycle turn.',
 'presentation':[('The axles are the two sticks.','The axles are the two sticks. An axle is the rod that joins two wheels.'),('as in first term','as they learnt in the paper lesson')],
 'conclusion':[('Choose the straightest runner and the best repair.','Choose the straightest runner and the best repair. This is the last model of the year, so ask what it needed from other lessons: folding, a strong body, light sticks and good testing.')]})
Y.save()
S=Set('p4-basic-science-2025');I='p4-basic-science-2025-'
from figs import draw
draw(S,I);S.save()
