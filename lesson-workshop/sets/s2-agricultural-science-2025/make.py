# makes out/s2-agricultural-science-2025.json: kept, adapted and new lessons, then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-agricultural-science-2025']
from y25 import Year
from lib25 import load
H='/work/ln/tmp/s2-agricultural-science-2025/'
Y=Year('s2-agricultural-science');Y.official([o['topic'] for o in json.load(open('/work/newcur/cmp/s2-agricultural-science.json'))['official']])
k=lambda o,t,w,*c:Y.keep('s2-agricultural-science-'+o,t,w,list(c))
k('1-02',1,6,'Plant Nutrients and Nutrient Cycling')
k('1-04',2,2,'Drainage System')
k('2-06',2,10,'Weed Management')
k('2-05',2,11,'Crop Pests')
k('2-04',3,1,'Crop Diseases')
k('1-05',3,2,'Agricultural Pollution')
k('2-07',3,4,'Classification of Farm Animals')
k('2-08',3,5,'Anatomy and Physiology of Farm Animals')
k('2-09',3,6,'Anatomy and Physiology of Farm Animals')
k('2-10',3,7,'Animal Reproduction')
for f in('t1.txt','t2.txt','t3.txt'):load(Y,H+f)
Y.save()
import os
if os.path.exists(H+'figs.py'):import figs
