import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p1-cultural-and-creative-arts-2025']
from y25 import Year
from load import load
Y=Year('p1-cultural-and-creative-arts');s='p1-cultural-and-creative-arts-'
Y.official('Arts;Scribbling and drawing;Letters and numbers;Colours;Crafts;Decorative artwork;Paper crafts;Lines;Shapes and texture;Art materials and tools;Culture;Ceremonies in Nigeria;Body beautification;Cultural rhymes;Folktales;Songs'.split(';'))
for o,n,c in (('1-01','1-01','Arts'),('1-02','1-04','Lines;Scribbling and drawing'),('1-03','1-05','Shapes and texture'),('1-04','1-07','Colours'),('1-05','1-09','Colours'),('1-10','1-11','Scribbling and drawing'),
 ('1-06','2-03','Arts'),('1-07','2-04','Decorative artwork'),('2-01','2-05','Crafts'),('2-02','2-06','Crafts'),('2-03','2-07','Crafts'),('2-04','2-08','Crafts'),('2-05','2-09','Paper crafts'),('2-07','2-10','Scribbling and drawing'),('1-08','2-11','Cultural rhymes'),
 ('3-05','3-03','Ceremonies in Nigeria'),('3-08','3-04','Body beautification'),('3-09','3-05','Body beautification'),('1-09','3-06','Cultural rhymes'),('2-10','3-09','Folktales')):
    Y.keep(s+o,int(n[0]),int(n[2:]),c.split(';'))
Y.adapt(s+'3-04',3,2,['Ceremonies in Nigeria'],{'previous_knowledge':'Pupils know their own names and know that greetings and songs belong to our culture.'})
Y.adapt(s+'2-09',3,8,['Folktales'],{'topic':'Folktales',
 'objectives':[('1. sit','1. say what a folktale is.\n2. sit'),('2. say who','3. say who'),('3. answer','4. answer')],
 'presentation':[('In our villages, people have told stories in the evening for a very long time."','A folktale is an old story of our people. Nobody knows who told it first. Grandparents told it in the evening, and the children told it again." Pupils say, "Folktale!" Our story today is new, but it is made like a folktale, with animals that talk.'),
  ('Step 5: What do we learn? Let','Step 5: What do we learn? Say, "The good lesson of a story is called its moral." Let'),
  ('Board summary:\nA story has','Board summary:\nA folktale is an old story of our people.\nA story has'),('We bring back what we borrow.\nWe say sorry.','The moral:\nWe bring back what we borrow.\nWe say sorry.')],
 'evaluation':[('1. Whose','1. What is a folktale?\n2. Whose'),('2. What did T','3. What did T'),('3. What h','4. What h'),('4. What did T','5. What did T'),('5. What did he','6. What did he'),
  ('1. Hen\'s','1. An old story of our people.\n2. Hen\'s'),('2. To b','3. To b'),('3. The r','4. The r'),('4. He d','5. He d'),('5. "I','6. "I')]})
for i,(c,n,care) in load('/work/ln/tmp/p1-cultural-and-creative-arts-2025/new.txt').items():Y.new(int(i[0]),int(i[2:]),c,n,care)
Y.save()
from fig import *
S=Set('p1-cultural-and-creative-arts-2025')
from figs import draw
draw(S,'p1-cultural-and-creative-arts-2025-');S.save()
