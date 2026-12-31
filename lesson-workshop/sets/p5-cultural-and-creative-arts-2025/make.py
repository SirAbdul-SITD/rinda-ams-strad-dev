import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p5-cultural-and-creative-arts-2025']
from y25 import Year
from load import load
Y=Year('p5-cultural-and-creative-arts');s='p5-cultural-and-creative-arts-'
Y.official('Technology in art;Forms of arts;Still life and landscape;Mosaic;Sculpture;Beadwork;Calabash decoration;Principles of arts;Card making;Music practice;The clef'.split(';'))
for o,n,c in (('1-01','1-05','Still life and landscape'),('1-02','1-06','Still life and landscape'),('1-03','1-08','Still life and landscape'),('1-04','1-09','Card making'),('1-05','1-10','Card making'),
 ('2-04','2-01','Mosaic'),('2-05','2-02','Mosaic'),('3-09','2-10','Calabash decoration'),
 ('1-06','3-03','Music practice'),('1-07','3-04','Music practice'),('1-08','3-05','Music practice'),('1-09','3-06','Music practice'),('1-10','3-07','Music practice')):
    Y.keep(s+o,int(n[0]),int(n[2:]),c.split(';'))
Y.adapt(s+'2-01',3,8,['Music practice'],{'materials':[('The note cards of last term','The note cards of the last lesson')]})
Y.adapt(s+'3-10',2,11,['Calabash decoration'],{'subtopic':'We paint; our exhibition',
 'presentation':[('Choose the works: cards, woven mats, mosaics, painted bowls, landscapes, models of houses.','Choose the works: cards, still lifes, landscapes, mosaics, beadwork, reliefs, carton animals, spinning discs, painted bowls.'),
  ('On a small stage the class can show its song, the dance "The Farming Year" and a scene from a play. Give each pupil one job: guide, performer, music, order or welcome.','Put reliefs where light falls from the side, and carton animals where people can walk round them. Give each pupil one job: guide, writer of labels, order or welcome.'),
  ('Our exhibition shows art to see, songs, dance and drama.','Our exhibition shows works of fine art and applied art.')],
 'evaluation':[('mosaics, woven mats, the class dance','mosaics, beadwork, painted bowls')],
 'conclusion':[('what was heavy this year, what was light','what was heavy in these two terms, what was light')],
 'assignment':[('about the work of this year that you like best','about the work of these two terms that you like best')]})
for i,(c,n,care) in load('/work/ln/tmp/p5-cultural-and-creative-arts-2025/new.txt').items():Y.new(int(i[0]),int(i[2:]),c,n,care)
Y.save()
from fig import *
S=Set('p5-cultural-and-creative-arts-2025')
from figs import draw
draw(S,'p5-cultural-and-creative-arts-2025-');S.save()
