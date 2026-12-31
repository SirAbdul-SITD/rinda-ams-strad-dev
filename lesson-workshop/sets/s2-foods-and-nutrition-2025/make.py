import sys;sys.path.insert(0,'/work/ln/tmp/s1-foods-and-nutrition-2025')
from run25 import *
H='/work/ln/tmp/s2-foods-and-nutrition-2025/'
Y,k=start('s2-foods-and-nutrition')
k('1-07',1,5,1);k('1-08',1,6,1);k('3-06',1,7,2);k('3-08',3,10,10)
load(Y,H+'t1.txt');load(Y,H+'t2.txt')
Y.save()
import os
if os.path.exists(H+'figs.py'):import runpy;runpy.run_path(H+'figs.py')
