"""j2-cultural-and-creative-arts-2025; can run again and again"""
from base import *
from t1 import *;from t2 import *;from t3 import *
SET='j2-cultural-and-creative-arts'
Y=Year(SET);J2=SET+'-';J1='j1-cultural-and-creative-arts-';J3='j3-cultural-and-creative-arts-'
OFF='''Elements of Design
Principles of Design
Motif
Improvisation of materials
Painting
Colour
Costume and Make-up
Early Forms of Music
Drama Production
Theatre
Stage
Rudiments of Music
Musical Instruments
Foreign Dance
Choral Singing
Playwrights
Western Music and Musicians
Craft Making
Crocheting
Bead Making
Career Opportunities in Art
Dance as a Career
Tourism'''.split('\n')
assert len(OFF)==23
k=lambda i,t,w,*c:Y.keep(J2+i,t,w,list(c))
# ---- first term
k('1-01',1,1,'Elements of Design');k('1-02',1,2,'Elements of Design');k('1-03',1,3,'Principles of Design');k('1-04',1,4,'Principles of Design')
Y.adapt(J2+'1-08',1,5,['Musical Instruments'],{'topic':'Musical Instruments','subtopic':'The four families of instruments in traditional Nigerian music',
'previous_knowledge':'In JSS 1 students learnt the kinds and forms of music, the ways of playing instruments and the recorder.'})
k('1-06',1,6,'Colour');k('1-07',1,7,'Colour');Y.new(1,8,['Early Forms of Music'],EARLY);k('2-02',1,9,'Painting');k('2-03',1,10,'Painting')
# ---- second term
k('2-04',2,1,'Motif');Y.new(2,2,['Improvisation of materials'],IMPRO);Y.new(2,3,['Rudiments of Music'],RUDI);k('2-08',2,4,'Choral Singing')
Y.adapt(J2+'3-04',2,5,['Choral Singing'],{'topic':'Choral Singing','materials':[('the two-line song of second term','the two-line song "Morning light"')],
'conclusion':[('for the class show at the end of term','for the class show at the end of the year')]})
Y.new(2,6,['Craft Making'],CRAFT,care='Count the needles before and after the lesson. Needles are kept in a piece of cloth, never in clothes or in the mouth.')
Y.new(2,7,['Theatre'],THEAT)
Y.adapt(J2+'3-05',2,8,['Stage'],{'topic':'Stage','subtopic':'Kinds of stage','previous_knowledge':'Students know the areas of a theatre and its personnel, and the principles of design.',
'conclusion':[('because it will be used for the model next week','because it can be used when the class plans its show')]})
Y.adapt(J2+'3-08',2,9,['Stage'],{'topic':'Stage','previous_knowledge':'Students know the kinds of stage and can read a plan seen from above.'})
Y.adapt(J1+'3-07',2,10,['Costume and Make-up'],{
'previous_knowledge':'Students know the nine areas of the stage and have acted the scene of Maro, Baba and the nurse.',
'materials':[('Clothes, scarves, caps, glasses and bags that students bring','The scene of the last lesson; clothes, scarves, caps, glasses and bags that students bring')],
'presentation':[('Students choose one character from their own scripts, draw','Students choose Maro or Baba from the scene of the last lesson, draw'),
('an agbada and beads at a ceremony, a raincoat in July.','coral beads at a ceremony in Benin City, a raincoat in July.'),(' Look from the back of the room: what can still be seen?','')],
'assignment':[('4. List the clothes and accessories you could borrow at home for a play about a market.','4. Make a costume list for the scene of Maro, Baba and the nurse: character, garment, accessory, who can lend it.')]})
# ---- third term
Y.new(3,1,['Playwrights'],PLAYW)
Y.adapt(J1+'3-05',3,2,['Playwrights'],{'topic':'Playwrights','subtopic':'Working as a playwright: how to write a short play',
'previous_knowledge':'Students know several playwrights, and from JSS 1 the elements of drama and the hill of the plot.',
'introduction':'Let three students read the first lines that they wrote on their slips. After each ask, "Who speaks? What does this person want? What happens next?" Then draw a slip from a box with problems, for example, "a phone rings, but whose is it?", and join it to one of the lines. Tell the students that they have begun to work as playwrights.',
'materials':[('a small box with slips for places, characters and problems','the first lines on slips from the last lesson, a small box with slips for problems')],
'presentation':[('Point out the spelling: wright means a maker, as in wheelwright. ',''),('for one of them will be used in the next two lessons.','for one of them will be used when we plan a production.')]})
Y.new(3,3,['Drama Production'],PROD)
Y.adapt(J3+'2-05',3,4,['Crocheting'],{'topic':'Crocheting',
'objectives':[('make a slip knot and a chain of 20 stitches','make a slip knot and a chain of 15 stitches')],
'materials':[('a crocheted cap, bag or table mat','a knitted and a crocheted piece, for example a cap')],
'previous_knowledge':'Students know weaving with warp and weft from JSS 1 and have made a craft product in six stages.',
'presentation':[('That is one chain stitch (ch). Students make 20.','That is one chain stitch (ch). Students make 15.'),
('Make 11 chains. Leave out','Make 13 chains. Leave out'),('Go on to the end: 11 chains give 11 - 1 = 10 double crochets.','Go on to the end: 13 chains give 13 - 1 = 12 double crochets.'),
('Count 10 stitches in every row.','Count 12 stitches in every row.'),('Students work six rows.','Students work eight rows; the piece can later be folded and sewn to a small purse for coins.'),
('11 chains give 10 dc.','13 chains give 12 dc.'),('In knitting many loops wait on the needle.','Knitting uses two needles, and many loops wait on the needle.')],
'evaluation':[('6. You want a row of 16 double crochets.','6. You want a row of 25 double crochets.'),('6. 16 + 1 = 17 chains.','6. 25 + 1 = 26 chains.')],
'assignment':"""1. Finish the piece of 12 double crochets until it is twice as long as it is wide. Fold it and sew two sides to make a coin purse.
2. Make a chain long enough for a bookmark and hang a bead or a button at its end.
3. Write in a table how weaving and crocheting differ in tools, threads, speed and look.
4. A cap needs 9 rows, and each row takes 7 minutes. How long does the cap take in hours and minutes?
Answers:
4. 9 × 7 = 63 minutes = 1 hour 3 minutes."""})
assert 9*7==63 and 25+1==26
k('3-01',3,5,'Bead Making');Y.new(3,6,['Western Music and Musicians'],WEST);Y.new(3,7,['Foreign Dance'],FOREIGN,care='Teach the step first alone. Partners do not have to touch; hands are held only if both agree. A student who cannot or may not dance for health or faith reasons beats the counts or draws the footprints.')
k('3-09',3,8,'Dance as a Career');Y.new(3,9,['Career Opportunities in Art'],CAREER);Y.new(3,10,['Tourism'],TOUR)
Y.adapt(J2+'3-10',3,11,['Drama Production'],{'topic':'Class Arts Show',
'materials':[('instruments, the stage models, a clock','instruments, a clock')],
'previous_knowledge':'Students have made paintings, motifs, coasters, crocheted pieces and bead work, know a class song and the three stages of a production.',
'presentation':[('Repeat the teams from earlier lessons: director','Share out the tasks: director')],
'conclusion':[('"This year I made ..., and next time I will ..."','"This year I made ..., and in JSS 3 I will ..."')]})
Y.official(OFF);Y.save()
import json
for n in json.load(open(f'/work/ln/out/{SET}-2025.json'))['notes']:
    if n.get('same'):continue
    p=n['presentation'];a,b=p.split('Board summary:');w=len(p.split());bw=len(b.split());s=p.count('\nStep ')+1
    print(n['id'][-4:],n['minutes'],n['topic'],'pres',w,'board',bw,'steps',s,'' if w<=600 and 80<=bw<=200 and s<=6 else '<<<')
import figs
