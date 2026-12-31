import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p2-cultural-and-creative-arts-2025']
from y25 import Year
from load import load
Y=Year('p2-cultural-and-creative-arts');s='p2-cultural-and-creative-arts-'
Y.official('Drawing simple objects;Colouring tools and materials;Cutting patterns;Craft methods and materials;Functional arts;Paper decorations;Basic shapes;Lines;Colouring;Print;Make up;Cultural ceremonies in Nigeria;Writing the musical alphabets;Traditional songs;Traditional dance;Storytelling;Morals and values;Playing roles'.split(';'))
for o,n,c in (('1-01','1-01','Basic shapes'),('1-02','1-02','Drawing simple objects'),('1-03','1-03','Basic shapes'),('1-04','1-07','Functional arts'),('1-05','1-09','Functional arts'),('1-06','1-10','Traditional songs'),('1-07','1-11','Traditional songs'),
 ('2-01','2-01','Cutting patterns'),('2-05','2-05','Paper decorations'),('1-08','2-07','Craft methods and materials'),('1-09','2-08','Craft methods and materials'),
 ('1-10','3-01','Cultural ceremonies in Nigeria'),('2-10','3-02','Cultural ceremonies in Nigeria'),('2-06','3-05','Traditional dance'),('2-07','3-06','Traditional dance'),('3-05','3-07','Storytelling'),('3-06','3-09','Playing roles'),('3-07','3-10','Playing roles')):
    Y.keep(s+o,int(n[0]),int(n[2:]),c.split(';'))
Y.adapt(s+'3-01',2,3,['Cutting patterns','Print'],{'assignment':[('3. Keep your template in the art book for the next lesson.','3. Keep your template in the art book. It will help you when we decorate our paper crown.')]})
Y.adapt(s+'3-03',2,4,['Print'],{'topic':'Print','previous_knowledge':'Pupils know what a motif is and can repeat it five times along a line.'})
Y.adapt(s+'3-04',2,6,['Paper decorations'],{'previous_knowledge':'Pupils can repeat a motif, cut along a line and join paper with paste.','presentation':[('8 equal parts, as in the border lesson.','8 equal parts. Count them together.')]})
Y.adapt(s+'3-09',3,3,['Cultural ceremonies in Nigeria'],{'conclusion':[('"Next week we have our own small festival in the class. We will use all four rules."','"At the end of this term we have our own small festival in the class. Then we will use all four rules."')]})
Y.adapt(s+'3-10',3,11,['Cultural ceremonies in Nigeria','Traditional songs','Traditional dance'],{
 'materials':[('The festival box with crowns and shakers','The festival box with the crowns and the strings of clay beads')],
 'previous_knowledge':'Pupils have made patterns, prints, crowns and clay beads and know songs, a dance and a play.',
 'introduction':[('Take out a crown, a shaker and a print.','Take out a crown, a string of beads and a print.')],
 'presentation':[('Music: bring the shakers and the drum.','Music: bring the drum and the tins for the beat.'),('2. Song with shakers: "Who','2. Song with clapping: "Who'),('2. Song with shakers\n','2. Song with clapping\n'),
   ('Guests ask before they touch.','Guests ask before they touch. The strings of beads stay on the table.'),('songs, dances, a play and festivals.','clay beads and stitching,\nsongs, the musical alphabet, a dance, a play and festivals.')],
 'evaluation':[('a shaker from a bottle','a bead from clay')],
 'conclusion':[('Finish with one big shake of all shakers and then silence.','All beat once on their knees with both hands, and then there is silence.')]})
for i,(c,n,care) in load('/work/ln/tmp/p2-cultural-and-creative-arts-2025/new.txt').items():Y.new(int(i[0]),int(i[2:]),c,n,care)
Y.save()
from fig import *
S=Set('p2-cultural-and-creative-arts-2025')
from figs import draw
draw(S,'p2-cultural-and-creative-arts-2025-');S.save()
