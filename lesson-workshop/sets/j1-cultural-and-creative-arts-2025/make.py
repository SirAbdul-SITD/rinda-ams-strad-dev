"""j1-cultural-and-creative-arts-2025; can run again and again"""
from base import *
from t1 import *;from t2 import *;from t3 import *
SET='j1-cultural-and-creative-arts'
Y=Year(SET);J1=SET+'-';J2='j2-cultural-and-creative-arts-'
OFF='''Introduction to Art
Art Tools and Equipment
Drawing
Tie and Dye
Modelling
Carving
Clay
Drama
Music
Fundamentals of Music
Rudiments of Music
Playing Musical Instruments
Dance
Choreography
Music Icons in Nigeria
Craft
Weaving
Collage
Mosaic
Beading
Wood Carving
Apprenticeship and Careers in the Arts
Art Professionals
Culture
Cultural Values in a Child'''.split('\n')
assert len(OFF)==25
k=lambda i,t,w,*c:Y.keep(J1+i,t,w,list(c))
# ---- first term
k('1-01',1,1,'Introduction to Art');k('1-02',1,2,'Introduction to Art')
Y.adapt(J2+'1-05',1,3,['Art Tools and Equipment'],{
'topic':'Art Tools and Equipment','subtopic':'What artists and craftspeople work with',
'objectives':[('name materials and tools for six crafts','name materials and tools for six kinds of art and craft')],
'materials':'Real tools as available (pencil, ruler, paint brush, needle, scissors, mallet), paper, clay, thread, wood scraps, chalkboard, cards for a sorting game.',
'previous_knowledge':'Students know the branches of the arts and some old works of art from Nigeria.',
'introduction':'Put a sheet of paper, a pencil and a small table or drawing board in front of the class. "One of these becomes the work. One stays in my hand. One stays in the studio." Ask students to say which is which, and take these three sentences as the frame for the lesson.',
'presentation':[
('it is used up: clay, wood, thread, leather, dye, glue.','it is used up: paper, paint, clay, wood, thread, glue.'),
('to shape, cut, join or measure: knife, needle, chisel. Equipment is larger and stays in the workshop for a long time: loom, kiln, potter\'s wheel, workbench, sewing machine.','to draw, paint, shape, cut, join or measure: brush, ruler, needle, chisel. Equipment is larger and stays in the studio or workshop for a long time: easel, loom, kiln, potter\'s wheel, workbench.'),
('Is a bead material or tool? Material. Is a broom a tool? For a cleaner, yes.','Is a bead material or tool? Material. Is chalk a tool? It is held like one, but it is used up and stays on the board, so we count it as material.'),
('Step 2: Craft by craft. Fill in the table in Figure 1 with the class and add names in local languages.\n','Step 2: Art by art. Fill in the table in Figure 1 with the class and add names in local languages.\nDrawing: paper, charcoal, ink; tools: pencil, eraser, ruler; equipment: drawing board, table.\nPainting: paint, water, canvas or paper; tools: brushes, palette (a board for mixing colours), palette knife; equipment: easel (a stand for the picture).\n'),
('tools: knife, awl, needle, punch; equipment: cutting board.\nDyeing: cloth, dye, wax or starch; tools: brush, stick, stencil; equipment: vats, pots, drying line.\nMetal work: iron, brass; tools: hammer, tongs, file; equipment: anvil, forge.\n','tools: knife, awl, needle; equipment: cutting board.\n'),
('a flattened nail as a small chisel for soap, a broken comb for combing slip, a stick with a rag as a stamp, a cooking stone as a polisher.','a chewed soft stick as a brush, a tin lid as a palette, a carton as a drawing board, a smooth stone as a polisher.'),
('because clay and glue harden','because paint, clay and glue harden'),
('it is used up, e.g. clay, wood, yarn, leather.','it is used up, e.g. paper, paint, clay, wood, yarn.'),
('Tool: held in the hand to shape, cut, join or measure, e.g. knife, needle, chisel.\nEquipment: larger, stays in the workshop, e.g. loom, kiln, potter\'s wheel.','Tool: held in the hand to draw, paint, shape, cut, join or measure, e.g. pencil, brush, chisel.\nEquipment: larger, stays in the studio or workshop, e.g. easel, loom, kiln, potter\'s wheel.\nEasel: stand for a picture. Palette: board for mixing colours.'),
('table of six crafts (Figure 1)','table of six arts (Figure 1)')],
'evaluation':"""1. What is the difference between a material and a tool?
2. Give two examples of equipment.
3. Who uses (a) a palette (b) a shuttle (c) a kiln?
4. What is an easel?
5. State four rules for the care or safe use of tools.
6. Is paint a material, a tool or equipment? Give a reason.
Answers:
1. A material becomes the work and is used up; a tool is held in the hand to do the work and can be used again.
2. Any two: easel, drawing board, loom, kiln, potter's wheel, workbench.
3. (a) a painter (b) a weaver (c) a potter
4. A stand that holds a picture while it is painted.
5. Any four from the board summary.
6. A material, because it stays on the picture and is used up.""",
'conclusion':[('"Which is the most important tool of a craftsperson?"','"Which is the most important tool of an artist?"')],
'assignment':"""1. Make a table for drawing, painting and one craft with materials, tools and equipment.
2. Visit a tailor, carpenter, sign writer or potter with an adult. Draw two tools and write their use.
3. Describe one tool that you could improvise for drawing or painting, how to make it and how to keep it safe.
4. A good brush costs 1,800 naira and lasts for 3 terms. A cheap one costs 700 naira and lasts for 1 term. Which one is cheaper for three terms, and by how much?
Answers:
4. The cheap ones cost 3 × 700 = 2,100 naira for three terms. The good one costs 1,800 naira, so it saves 300 naira."""})
assert 3*700-1800==300
k('1-04',1,4,'Drawing');k('1-06',1,5,'Fundamentals of Music')
Y.adapt(J2+'2-01',1,6,['Drawing'],{'topic':'Drawing','subtopic':'Perspective: drawing depth with one vanishing point',
'previous_knowledge':'Students can draw a still life with light and dark and can measure and draw lines with a ruler.'})
Y.new(1,7,['Music'],MUSIC);Y.new(1,8,['Drawing'],NATURE)
k('1-03',1,9,'Craft');k('1-09',1,10,'Drama')
Y.adapt(J1+'2-07',1,11,['Drama'],{'topic':'Drama','subtopic':'Elements of drama: plot, character, dialogue, conflict, setting and theme','previous_knowledge':'Students can define drama and theatre and have acted a short scene.'})
# ---- second term
Y.new(2,1,['Clay'],CLAY);Y.new(2,2,['Modelling'],MODEL)
k('1-07',2,3,'Rudiments of Music');k('1-08',2,4,'Rudiments of Music');k('2-01',2,5,'Tie and Dye');k('2-02',2,6,'Tie and Dye');k('1-10',2,7,'Dance')
Y.adapt(J2+'2-10',2,8,['Dance'],{'topic':'Dance','previous_knowledge':'Students know the elements of dance and can make and count a movement phrase.',
'conclusion':[('End the term with a rhythm','End the lesson with a rhythm')]})
Y.adapt(J1+'2-08',2,9,['Drama'],{'topic':'Drama','subtopic':'Forms of drama: tragedy, comedy and others','previous_knowledge':'Students know the six elements of drama and the parts of a plot.'})
k('3-08',2,10,'Choreography')
# ---- third term
Y.adapt(J1+'2-03',3,1,['Collage'],{'materials':[('paper cuttings kept from the paper lesson','paper cuttings')],
'previous_knowledge':'Students can draw simple shapes and plan with light lines, and know near and far in a picture.'})
Y.adapt(J2+'3-02',3,2,['Weaving'],{
'subtopic':'Plain weave on a card loom, twill and leno',
'introduction':[('Eight students can show it','Five students can show it')],
'objectives':[('4. describe two kinds of Nigerian looms and their cloth.','4. describe two kinds of Nigerian looms and their cloth.\n5. distinguish between plain, twill and leno weave.')],
'presentation':[
('Stripes: change the colour after an even number of rows. Example: 6 rows red, 6 rows white. If 5 rows make 1 cm, a mat of 12 cm needs 12 x 5 = 60 rows. That is 60 ÷ 12 = 5 times the two stripes.','Stripes: change the colour after an even number of rows. If 5 rows make 1 cm, a mat of 12 cm needs 12 x 5 = 60 rows.'),
('Step 5: Take it off.','Step 5: Two other weaves. Compare them in Figure 3. In twill the weft goes over two and under two warp threads, and each row begins one thread further, so that slanting lines appear; many school trousers are woven like this. In leno two neighbouring warp threads cross between the rows and hold the weft fast; the cloth is open and light, like a mosquito net.\n\nStep 6: Take it off.'),
(' Mats can be sewn together to a bag. Those who do not finish keep the loom for home.',' Those who do not finish keep the loom for home.'),
(' Join a new thread by letting old and new lie side by side for 3 cm, never by a thick knot in the middle.',' Join a new thread by letting old and new lie side by side for 3 cm.'),
(' Ask who has a woven cap or wrapper at home.',''),(' The last three are knotted together. Trim the fringe.',' The last three are knotted together.'),(' The threads must be tight like the strings of a guitar, but the card must not bend.',' The threads must be tight, but the card must not bend.'),
('Plain weave: over 1, under 1; the next row the other way round.','Plain weave: over 1, under 1; the next row the other way round.\nTwill: over 2, under 2, one thread further in each row; slanting lines.\nLeno: pairs of warp threads cross; open, light cloth.'),
('plain weave (Figure 2).','plain weave (Figure 2), three weaves (Figure 3).')],
'evaluation':[('6. There are 5 rows to 1 cm. How many rows are in 8 cm?\nAnswers:','6. There are 5 rows to 1 cm. How many rows are in 8 cm?\n7. Which weave shows (a) slanting lines (b) open cloth with crossed warp threads?\nAnswers:'),
('6. 8 x 5 = 40 rows.','6. 8 x 5 = 40 rows.\n7. (a) twill (b) leno')]})
Y.adapt(J1+'3-04',3,3,['Playing Musical Instruments'],{'topic':'Playing Musical Instruments','subtopic':'Ways of playing; the recorder and its notes B, A and G',
'objectives':[('1. name the parts of the recorder.','1. state four ways of playing instruments and name the parts of the recorder.')],
'presentation':[
('Step 1: The instrument. The recorder is a wind instrument of wood or plastic which is played by blowing. It belongs to the woodwind family.','Step 1: The instrument. There are four main ways of playing an instrument: we beat it (drum, gong), blow it (flute, trumpet), pluck or bow its strings (guitar, goge) or shake it (shekere). Today we blow. The recorder is a wind instrument of wood or plastic. It belongs to the woodwind family.'),
('\nLet quick students invent four new bars with B, A and G that end on G.',''),(' Sit or stand straight, elbows a little away from the body.',' Sit or stand straight.'),(' Practise "doo, doo, doo, doo" on one long breath with fingers and mouthpiece away from the lips, then on the instrument.',' Practise "doo, doo, doo, doo" on one long breath, then on the instrument.'),
('Board summary:\nThe recorder','Board summary:\nWays of playing: beat, blow, pluck or bow, shake.\nThe recorder')],
'evaluation':[('4. Which of these three notes is the lowest?','4. State the way of playing: (a) drum (b) guitar (c) shekere.'),('4. G.','4. (a) beating (b) plucking (c) shaking')]})
k('3-02',3,4,'Beading');Y.new(3,5,['Music Icons in Nigeria'],ICONS);k('3-03',3,6,'Mosaic')
Y.new(3,7,['Carving','Wood Carving'],CARVE,care='Carving is done in soap with blunt tools only. Watch that every student cuts away from the body and from the holding hand. Sharp tools are shown, not used.')
Y.new(3,8,['Culture','Cultural Values in a Child'],CULT,care='Some students may know harmful customs from home. Do not ask for personal stories in front of the class. Speak of all peoples and faiths with respect. If a child tells of harm, listen quietly and follow the child protection rules of the school.')
Y.new(3,9,['Apprenticeship and Careers in the Arts'],APPR);Y.new(3,10,['Art Professionals'],PROF)
Y.official(OFF);Y.save()
import json
for n in json.load(open(f'/work/ln/out/{SET}-2025.json'))['notes']:
    if n.get('same'):continue
    p=n['presentation'];a,b=p.split('Board summary:');w=len(p.split());bw=len(b.split());s=p.count('\nStep ')+1
    print(n['id'][-4:],n['minutes'],n['topic'],'pres',w,'board',bw,'steps',s,'' if w<=600 and 80<=bw<=200 and s<=6 else '<<<')
import figs
