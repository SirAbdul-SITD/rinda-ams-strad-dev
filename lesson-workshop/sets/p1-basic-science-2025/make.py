"""p1-basic-science-2025: writes out/p1-basic-science-2025.json and figures. Can run again and again."""
from texts import *
from kitsc import *
B_='p1-basic-science-';T_='p1-basic-technology-';Y=Year('p1-basic-science')
EN='Exploring our environment';RO='Other parts of the surrounding: roads';AS='Air, soil and water';CO='Colour identification';SH='Shapes'
LI='Living things';NL='Non-living things';EG='Energy';TE='Technology';ME='Measuring things';SM='Simple machines'
k=lambda o,t,w,*c:Y.keep(B_+o,t,w,c)
OB='By the end of the lesson, pupils should be able to:\n'
# ---- term 1
k('1-01',1,1,EN);k('1-02',1,2,EN);k('1-03',1,3,EN);k('1-05',1,4,EN);k('1-09',1,5,CO);k('1-10',1,6,CO)
Y.new(1,7,[SH],SHAPES)
Y.new(1,8,[RO],ROADS,care='Make the roads in a tray or in the yard, never beside a real road. If the class goes out to look at a road, take a second adult and stay inside the gate.')
Y.new(1,9,[RO,CO],CROSS,care='Practise only on a chalk road in the class or the yard. A child of this age never crosses alone: say so to the class and also to the parents.')
Y.adapt(B_+'2-01',1,10,[AS],{'previous_knowledge':'Pupils know many things in their environment that they can see and touch, such as trees, books and houses.'})
k('2-02',1,11,AS)
# ---- term 2
Y.adapt(B_+'1-06',2,1,[AS],{'assignment':[('2. Bring a little soil from home in a small nylon or tin for next week\'s lesson.','2. Ask an older person, "What do people do with the soil in our place?" Tell the class in the next lesson.')]})
Y.adapt(B_+'1-08',2,2,[AS],{'previous_knowledge':'Pupils know where soil is found, how it feels and what is in it.',
 'presentation':[('Step 2: Soil for making things. Show the clay pot. "This was made from clay and heated in a fire to make it hard."',
  'Step 2: Soil for making things. Let pupils press a bit of wet clay. "This soil is called clay. It is sticky when it is wet, and it keeps the shape that we give it." Show the clay pot. "This was made from clay and heated in a fire to make it hard."'),
  ('"Blocks are made with sand, cement and water.','"Sand is soil that feels rough and loose. Blocks are made with sand, cement and water.')]})
k('2-03',2,3,AS)
Y.adapt(B_+'2-04',2,4,[AS],{'materials':[('from first term','from the lesson on the uses of soil')]})
k('2-05',2,5,AS);k('2-07',2,6,LI);k('2-08',2,7,LI);k('2-09',2,8,LI);k('3-01',2,9,LI);k('3-03',2,10,NL);k('3-04',2,11,LI,NL)
# ---- term 3
Y.adapt(T_+'3-01',3,1,[EG],{'previous_knowledge':'Pupils know that living things need food and can move, and that wind is moving air.',
 'presentation':[('Step 5: Find the energy. Say a thing and let pupils answer: bicycle (your legs, and they get it from food), lorry (fuel), wall clock (battery), kite (wind), wet clothes on the line that dry (sun and wind).',
  'Step 5: Find the energy. Say a thing and let pupils answer: a goat that jumps (food), motorcycle (fuel), wall clock (battery), flag that waves (wind), wet clothes on the line that dry (sun and wind).'),]})
Y.new(3,2,[EG],ENERGY2,care='Test the warm lid with your own hand first. Nobody looks into the sun. The fire, the iron and the socket are shown only as pictures.')
Y.adapt(T_+'1-01',3,3,[TE],{'topic':'Technology','subtopic':'People make things that help them',
 'previous_knowledge':'Pupils know living and non-living things and many things in the classroom and at home by name.',
 'presentation':[('Step 1: Made or not made? Hold up one thing after the other.','Step 1: Made or not made? Say, "A leaf and a stone are things of nature. We just find them." Hold up one thing after the other.'),
  ('A pencil helps us to write.\n','A pencil helps us to write. A phone, a radio and a car are technology too. So are small things like a needle.\n')]})
Y.adapt(T_+'1-02',3,4,[TE],{'topic':'Technology','subtopic':'What our things do for us and how we care for them',
 'objectives':[('3. match a job with the right thing','3. match a job with the right thing\n4. show two ways of caring for our things')],
 'materials':[('(or pictures of these things), chalk.','(or pictures of these things), a dirty cup, water, a clean cloth, chalk, Figures 1 and 2.')],
 'previous_knowledge':'Pupils know that technology is making and using things that help us.',
 'presentation':[('Step 5: Some things are only for adults.','Step 5: We care for our things. Hold up the dirty cup and put the broom on the floor in the way. "Is the cup happy? Is this a good place for the broom?" Draw Figure 2. Pupils do the work: wash the cup and dry it, hang the broom on its nail, cover the bucket, switch off the torch. "When we care for our things, they stay good for a long time."\nStep 6: Some things are only for adults.'),
  ('\nStep 6: Partner game. One says a job, the other says the thing: "Cook!" "Pot!" Then they change.',''),
  ('chair: sit\n','chair: sit\nWe wash our things and put them in their place.\n')],
 'evaluation':[('5. Name one thing at home that children must not touch.','5. Name one thing at home that children must not touch.\n6. Your cup is dirty. How do you care for it?'),
  ('5. For example the iron, the cooker or the knife','5. For example the iron, the cooker or the knife\n6. I wash it, dry it and put it in its place')],
 'conclusion':[('Say, "Tonight, look round your home and say thank you to the people who use these things for you."','Say, "A thing helps us, and we care for it." Then let pupils put every chair and every book in its place.')]})
Y.new(3,5,[ME],LENGTH)
Y.adapt(T_+'2-06',3,6,[ME],{'topic':'Measuring things','subtopic':'Heavy or light? A little see-saw tells us',
 'objectives':[('1. make a small see-saw','1. use the words heavy and light'),('2. say when it is level and when one side goes down','2. make a small see-saw and say which side is heavier')],
 'previous_knowledge':'Pupils have measured how long and how tall things are.',
 'presentation':[('Step 6: Who uses this? In the market some sellers weigh with a balance. When both sides are level, the buyer gets the right amount.','Step 6: Who uses this? Finding out how heavy a thing is has a name: weighing. In the market some sellers weigh meat or rice with a balance or a scale, so that the buyer gets the right amount. At the clinic the nurse weighs the baby.'),
  ('Same on both sides: level\n','Same on both sides: level\nWe weigh things to know how heavy they are.\n')],
 'conclusion':'All spread their arms like a see-saw. Call out, "A full bucket on the left!" and pupils bend to the left. "A full bucket on the right too!" and they stand straight. "A dry leaf!" and they laugh, because almost nothing happens.'},
 care='Bottle tops are small enough to swallow. Count them out and count them back, and let nobody put one into the mouth. Keep fingers away from under the ruler.')
Y.new(3,7,[ME],TIME)
Y.adapt(T_+'2-04',3,8,[SM],{'materials':[('a board, a pair of blunt scissors, a toy car','a board, a toy car')],'topic':'Simple machines','previous_knowledge':'Pupils know that energy makes things move and that people make things that help them.',
 'conclusion':[('Every week one of them gets a star.','Each of them gets a star when we have tried it.')]})
Y.adapt(T_+'2-05',3,9,[SM],{'topic':'Simple machines','previous_knowledge':'Pupils know that a simple machine makes work easy, and they have made a little see-saw.'})
Y.adapt(T_+'2-08',3,10,[SM],SLOPE)
Y.adapt(T_+'2-10',3,11,[SM],{'topic':'Simple machines',
 'conclusion':[('Say together, "Simple machines make work easy!"','Say together, "Simple machines make work easy!" Then look back at the year: each pupil tells one thing that he or she liked best in science. Clap for the whole class.')]})
# lesson 3-10 shows two old drawings: the slope (T2-07) first, then the wheels (T2-08)
_a,_f,_c=old(T_+'2-07');_b,_g,_c=old(T_+'2-08');_i='p1-basic-science-2025-3-10'
Y.n[_i]['figures']=[dict(_a['figures'][0],n=1),dict(_b['figures'][0],n=2)];Y.f[_i+'-1']=_f[T_+'2-07-1'];Y.f[_i+'-2']=_g[T_+'2-08-1']
Y.official([EN,RO,AS,CO,SH,LI,NL,EG,TE,ME,SM]);check(Y);Y.save()
exec(open('/work/ln/tmp/p1-basic-science-2025/figs.py').read())
