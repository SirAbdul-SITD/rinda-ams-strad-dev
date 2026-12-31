# makes out/s1-economics-2025.json: kept, adapted and new lessons (t.txt), then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-economics-2025']
from y25 import Year
from lib25 import load
B='s1-economics';H=f'/work/ln/tmp/{B}-2025/'
Y=Year(B);Y.official([o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']])
k=lambda o,t,w,*c:Y.keep('s1-economics-'+o,t,w,list(c))
CE,TP,BO,ST,DS='Concepts of Economics','Theory of Production','Business Organization','Structure of Nigerian Economy','Theory of demand and Supply'
k('1-01',1,1,CE);k('1-02',1,2,CE);k('1-03',1,3,CE);k('1-04',1,4,'Basic Economic Problems');k('1-05',1,5,'Economic systems')
k('1-06',1,6,'Basic Economic Tools');k('1-07',1,7,'Basic Economic Tools');k('3-08',1,8,'Money');k('1-08',1,10,TP)
k('1-09',2,1,TP)
Y.adapt('s1-economics-1-10',2,2,[TP],{'conclusion':[('Preview next term, when the class will see what happens to output as more workers are added.','Tell students that next week the class will ask where a firm should place its factory.')]})
k('2-07',2,3,BO);k('2-08',2,4,BO);k('2-09',2,5,BO);k('2-10',2,7,BO)
k('3-01',2,8,'Population I','Population II');k('3-02',2,9,'Population I');k('3-05',2,10,ST);k('3-06',2,11,'Agriculture')
k('3-07',3,1,ST)
for w,o in enumerate(('2-02','2-03','2-04','2-05','2-06','3-03'),2):k(o,3,w,DS)
k('3-10',3,8,'Distributive trade')
load(Y,H+'t.txt')
sys.path.insert(0,'/work/ln/tmp');from edrev import review;review(Y,H+'review.txt')   # corrections of the editor
Y.save()
import figs
