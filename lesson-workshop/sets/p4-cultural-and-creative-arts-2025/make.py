import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p4-cultural-and-creative-arts-2025']
from y25 import Year
from load import load
Y=Year('p4-cultural-and-creative-arts');s='p4-cultural-and-creative-arts-'
Y.official('Art;Nigerian arts;Drawing;Printing;Modelling;Crafts and design;Weaving;Art tools and equipment;Carving;Professionals in the arts;Elements of design;Principles of design;Musical instruments;Music;Dance;Drama;Culture;Cultural values in a child'.split(';'))
for o,n,c in (('1-01','1-01','Art'),('1-03','1-02','Art'),('1-05','1-06','Elements of design'),('1-06','1-07','Elements of design'),('1-07','1-08','Principles of design'),('1-08','1-09','Principles of design'),('3-01','1-10','Drawing'),('3-02','1-11','Drawing'),
 ('2-06','2-02','Printing'),('3-09','2-09','Modelling'),('1-09','2-11','Cultural values in a child'),
 ('1-10','3-01','Music'),('2-07','3-03','Musical instruments'),('2-08','3-04','Musical instruments'),('2-09','3-05','Musical instruments'),('3-05','3-06','Dance'),('3-06','3-07','Dance'),('3-03','3-08','Drama'),('3-04','3-09','Drama')):
    Y.keep(s+o,int(n[0]),int(n[2:]),c.split(';'))
Y.adapt(s+'1-04',1,3,['Nigerian arts'],{'previous_knowledge':'Pupils know visual art, flat and round works, and things of clay, stone and metal.'})
Y.adapt(s+'2-05',2,1,['Printing'],{'previous_knowledge':'Pupils know repetition, rhythm and unity of design. Some have rubbed a leaf under paper with a crayon in a lower class.'})
Y.adapt(s+'3-10',2,10,['Modelling'],{
 'objectives':[('present a work of the year','present a work of the two terms')],
 'materials':[('the pictures and crafts of the year','the pictures and crafts of this year so far')],
 'presentation':[('Third term','Second term'),('Use what the class has made this year: colour wheel, mood pictures, tortoise of textures, leaf and thumb prints, still life, instruments, pencil holders, paper fruits.','Use what the class has made this year: posters, still life, leaf and thumb prints, bag tags, woven mats and bands, clay heads, soap fish and paper fruits.')],
 'assignment':[('3. Name one work from each class of the arts that we did this year: visual, performing, literary.','3. Name one flat work and one round work of our exhibition. Say for each whether it was drawn, printed, woven, modelled or carved.'),
  ('3. For example thumb print; the piece "Rain" or the play "The Only Umbrella"; the lines we wrote for the play','3. For example flat: a thumb print, printed; round: a soap fish, carved')]})
for i,(c,n,care) in load('/work/ln/tmp/p4-cultural-and-creative-arts-2025/new.txt').items():Y.new(int(i[0]),int(i[2:]),c,n,care)
_k=s[:-1]+'-2025-2-10-1'
assert Y.f[_k].count('Third term')==1
Y.f[_k]=Y.f[_k].replace('Third term','Second term')
Y.save()
from fig import *
S=Set('p4-cultural-and-creative-arts-2025')
from figs import draw
draw(S,'p4-cultural-and-creative-arts-2025-');S.save()
