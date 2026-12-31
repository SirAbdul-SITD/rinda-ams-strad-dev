# makes out/s1-agricultural-science-2025.json: kept, adapted and new lessons, then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-agricultural-science-2025']
from y25 import Year
from lib25 import load
H='/work/ln/tmp/s1-agricultural-science-2025/'
Y=Year('s1-agricultural-science');Y.official([o['topic'] for o in json.load(open('/work/newcur/cmp/s1-agricultural-science.json'))['official']])
k=lambda o,t,w,*c:Y.keep('s1-agricultural-science-'+o,t,w,list(c))
k('1-01',1,1,'Concepts of Agriculture','Importance of Agriculture')
k('1-02',1,3,'Forms of Farming')
k('1-06',1,6,'Agricultural Laws and Reforms')
k('1-07',1,7,'Agricultural Laws and Reforms')
k('1-04',1,9,'Agricultural Development Programmes','Agricultural Laws and Reforms')
k('1-05',1,11,'Agricultural Agencies')
k('3-07',3,2,'Crop and Animal Farming')
k('3-08',3,3,'Crop and Animal Farming')
k('1-10',3,9,'Agricultural Value Chain')
for f in('t1.txt','t2.txt','t3.txt'):load(Y,H+f)
Y.save()
import os
if os.path.exists(H+'figs.py'):import figs
