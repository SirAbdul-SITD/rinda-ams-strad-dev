"s1-french-2025: old lessons kept (one adapted), new ones from new.txt"
import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025']
from f25 import *
Y=F25('s1-french',["Se présenter et présenter quelqu'un","La salutation (suite)","Se comporter poliment","La date et l'heure","Goûts et préférences","La narration","Se déplacer"],'students')
for o,t,w,c in(('1-01',1,1,'1'),('1-02',1,3,'1,6'),('1-03',1,4,'1,2'),('1-04',1,5,'1'),('1-05',2,2,'5'),('1-06',2,3,'5'),('1-07',2,4,'6'),('1-08',2,6,'6'),('2-01',2,10,'4'),
 ('1-09',3,3,'7'),('1-10',3,4,'7'),('2-02',3,5,'4'),('2-03',3,6,'4'),('2-04',3,7,'4'),('2-06',3,8,'3'),('2-08',3,9,'7')):Y.K('s1-french-'+o,t,w,c)
Y.A('s1-french-2-10',2,9,'6',{'presentation':[('\nThe endings are those of je devrais; only the stem differs.','')]})
Y.N(['/work/ln/tmp/s1-french-2025/new.txt'],{
 '1-02':"Use invented names, numbers and addresses on the slips. Nobody reads out or writes down the real telephone number or address of a classmate.",
 '1-08':"Offers and reasons are invented. Nobody has to explain what he or she does not eat or why there is no money. When a student says a clear no, the others stop at once.",
 '2-07':"The story ends well, but say clearly that nobody goes on a river without an adult and a life jacket.",
 '2-08':"Letters are private. Read one aloud only if the writer agrees, and do not ask for family troubles as a subject."})
Y.save()
import runpy;runpy.run_path('/work/ln/tmp/s1-french-2025/figs.py')
