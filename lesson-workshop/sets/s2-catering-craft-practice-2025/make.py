import sys;sys.path.insert(0,'/work/ln/tmp/s1-foods-and-nutrition-2025')
from run25 import *
H='/work/ln/tmp/s2-catering-craft-practice-2025/'
Y,k=start('s2-catering-craft-practice')
k('1-05',1,2,5,13);k('1-06',1,3,5);k('2-02',1,8,7);k('2-03',1,9,7);k('2-04',1,10,7);k('3-03',3,1,1);k('3-04',3,2,1)
for f in('t1.txt','t2.txt','t3.txt'):load(Y,H+f)
Y.save()
import os
if os.path.exists(H+'figs.py'):import runpy;runpy.run_path(H+'figs.py')
