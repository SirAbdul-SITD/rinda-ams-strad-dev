# makes out/s1-geography-2025.json: kept, adapted and new lessons, then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-geography-2025']
from y25 import Year
from lib25 import load
H='/work/ln/tmp/s1-geography-2025/'
Y=Year('s1-geography');Y.official([o['topic'] for o in json.load(open('/work/newcur/cmp/s1-geography.json'))['official']])
P,E,R,L,W,M,A='Physical Features of the Immediate Environment','The Earth and the Solar System','Rotation and Revolution','Latitudes and Longitudes','Weather and Climate','Basic Concepts in Map Reading','Economic Activities in the Immediate Environment'
k=lambda o,t,w,*c:Y.keep(o.replace('/','-geography-'),t,w,list(c))
k('s1/1-01',1,1,'Concept of Geography');k('s1/1-02',1,4,P,'Population and Settlement of Nigeria');k('s1/1-03',1,5,P,A);k('s1/1-04',1,6,E);k('s1/1-05',1,7,R);k('s1/1-06',1,8,R);k('s1/1-07',1,9,L);k('s1/1-08',1,10,L)
k('s1/2-02',2,1,M);k('s2/2-01',2,2,M);k('s1/2-04',2,3,M);k('s1/2-08',2,4,W);k('s1/2-09',2,5,W);k('s1/2-10',2,7,W);k('s1/3-01',2,8,W);k('s1/3-02',2,10,'Nigeria: Location, Position and Size')
k('s1/3-07',3,7,A);k('s1/3-09',3,9,'Geospatial Technologies')
for f in('new.txt','adapt.txt'):load(Y,H+f)
Y.save()
try:import figs
except ModuleNotFoundError as e:print('no figs',e)
