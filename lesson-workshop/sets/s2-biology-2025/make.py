# makes out/s2-biology-2025.json: kept, adapted and new lessons, then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-biology-2025']
from y25 import Year
from lib25 import load
H='/work/ln/tmp/s2-biology-2025/'
Y=Year('s2-biology');Y.official([o['topic'] for o in json.load(open('/work/newcur/cmp/s2-biology.json'))['official']])
k=lambda o,t,w,*c:Y.keep('s2-biology-'+o,t,w,list(c))
k('1-05',1,9,'Digestive System','Heterotrophic Nutrition')
k('1-07',2,2,'Transport System','Circulatory System');k('1-08',2,3,'Circulatory System');k('1-09',2,4,'Circulatory System')
for f in('t1.txt','t2.txt','t3.txt','t4.txt'):load(Y,H+f)
Y.save()
try:import figs
except ModuleNotFoundError as e:print('no figs',e)
