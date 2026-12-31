# makes out/s1-biology-2025.json: kept, adapted and new lessons, then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-biology-2025']
from y25 import Year
from lib25 import load
H='/work/ln/tmp/s1-biology-2025/'
Y=Year('s1-biology');Y.official([o['topic'] for o in json.load(open('/work/newcur/cmp/s1-biology.json'))['official']])
C,E,M,D,CL='Cell Structure and Functions','Basic Ecological Concepts','Micro-organisms Around Us','Common Diseases and Mode of Transmission','Classification of Living Things'
k=lambda o,t,w,*c:Y.keep('s1-biology-'+o,t,w,list(c))
k('1-01',1,1,'Biology as a Scientific Discipline','Characteristics of Living Things')
k('1-02',1,6,CL);k('1-03',1,7,CL);k('1-04',1,8,CL);k('1-05',1,9,CL);k('1-06',1,10,C)
k('1-07',2,1,C);k('1-08',2,2,C);k('1-09',2,3,C);k('2-10',2,7,E);k('3-01',2,9,E,'Feeding Relationships');k('3-02',2,10,'Feeding Relationships');k('3-09',2,11,E)
k('3-04',3,5,M);k('3-05',3,6,M,D);k('3-06',3,8,M,D)
for f in('t1.txt','t2.txt','t3.txt'):load(Y,H+f)
Y.save()
try:import figs
except ModuleNotFoundError as e:print('no figs',e)
