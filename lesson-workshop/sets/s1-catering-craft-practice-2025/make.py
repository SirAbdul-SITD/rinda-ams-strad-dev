import sys;sys.path.insert(0,'/work/ln/tmp/s1-foods-and-nutrition-2025')
from run25 import *
H='/work/ln/tmp/s1-catering-craft-practice-2025/'
Y,k=start('s1-catering-craft-practice')
for o,t,w,*c in [('1-01',1,1,1),('1-02',1,2,1,3),('1-03',1,3,1),('1-04',1,4,1),('1-05',1,5,3),('1-06',1,6,5),('1-07',1,7,8),('1-08',1,8,8),('1-09',1,9,7),('1-10',1,10,7),
 ('2-01',2,1,2),('2-02',2,2,2),('2-05',2,5,4),('2-07',2,6,4),('2-08',2,7,4),('2-09',2,8,4),
 ('3-01',3,1,11),('3-02',3,2,11),('3-03',3,3,11),('3-04',3,4,6,10),('3-05',3,6,11),('3-06',3,7,11),('3-07',3,8,11)]:k(o,t,w,*c)
load(Y,H+'t.txt')
Y.save()
import os
if os.path.exists(H+'figs.py'):sys.path.insert(0,H);import runpy;runpy.run_path(H+'figs.py')
