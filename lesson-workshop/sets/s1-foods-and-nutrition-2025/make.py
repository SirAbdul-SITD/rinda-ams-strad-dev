import sys;sys.path.insert(0,'/work/ln/tmp/s1-foods-and-nutrition-2025')
from run25 import *
H='/work/ln/tmp/s1-foods-and-nutrition-2025/'
Y,k=start('s1-foods-and-nutrition')
k('1-01',1,1,1);k('1-02',1,2,1)
for w in range(3,9):k(f'1-0{w}',1,w,2)
k('2-03',2,1,2);k('2-04',2,2,2)
k('2-08',2,5,5);k('2-09',2,6,5);k('2-10',2,8,7);k('3-01',2,9,6)
k('3-03',3,1,7);k('3-04',3,2,7);k('3-06',3,4,3);k('3-08',3,5,3,7)
load(Y,H+'t.txt')
Y.save()
import os
if os.path.exists(H+'figs.py'):import figs
