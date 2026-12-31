# makes out/s2-geography-2025.json: kept, adapted and new lessons, then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-geography-2025']
from y25 import Year
from lib25 import load
H='/work/ln/tmp/s2-geography-2025/'
Y=Year('s2-geography');Y.official([o['topic'] for o in json.load(open('/work/newcur/cmp/s2-geography.json'))['official']])
k=lambda o,t,w,*c:Y.keep(o.replace('/','-geography-'),t,w,list(c))
k('s1/1-09',1,2,'Components of the Earth');k('s1/1-10',1,3,'Rocks');k('s1/2-06',1,4,'Mountains');k('s1/2-07',1,5,'Lowlands');k('s2/1-02',1,7,'River Action');k('s2/1-03',1,8,'River Action');k('s2/1-04',1,9,'Wind Activities');k('s2/1-06',1,10,'Wave Action')
k('s1/2-05',2,1,'Physical and Cultural Features');k('s2/2-02',2,2,'Representation of Relief Forms');k('s2/2-03',2,3,'Representation of Relief Forms','Physical and Cultural Features');k('s1/2-03',2,4,'Map Reduction and Enlargement');k('s3/3-03',2,5,'Physical and Cultural Features');k('s1/3-03',2,6,'Relief and Drainage of Nigeria');k('s1/3-04',2,7,'Climate and Vegetation of Nigeria')
k('s3/3-01',3,9,'Remote Sensing')
for f in('new.txt','adapt.txt'):load(Y,H+f)
Y.save()
try:import figs
except ModuleNotFoundError as e:print('no figs',e)
