# makes out/s2-government-2025.json: kept, adapted (here and t2, t3.txt) and new lessons (t1.txt), then figs.py
import sys,json,copy;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-government-2025']
from y25 import Year,old
from lib25 import load
B='s2-government';H=f'/work/ln/tmp/{B}-2025/'
Y=Year(B);Y.official([o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']])
k=lambda o,t,w,*c:Y.keep(B+'-'+o,t,w,list(c))
a=lambda o,t,w,c,ch:Y.adapt(B+'-'+o,t,w,c,ch)
def also(i,o,n,m):      # the old figure n of lesson o, unchanged, becomes figure m of the new lesson i
    x,f,_=old(o);g=copy.deepcopy(next(g for g in x['figures'] if g['n']==n));g['n']=m
    Y.n[i]['figures'].append(g);Y.f[f'{i}-{m}']=f[f'{o}-{n}']
EP,TE,CE,CD='Electoral Process (election)','Types of Electoral System','Conducting Elections','Constitutional Development in Nigeria'
k('1-01',1,1,EP);k('1-02',1,2,TE);k('1-03',1,3,TE);k('1-04',1,4,CE);k('1-05',1,5,'Electoral Commission and Electoral Officials');k('1-06',1,6,EP,CE)
k('1-07',1,7,'Public Opinion');k('1-08',1,8,'Mass Media');k('1-09',1,10,'Civil Service');k('1-10',1,11,'Civil Service Commission')
for n in '123':load(Y,H+f't{n}.txt')
k('2-05',2,3,'Local Government');k('2-08',2,5,'Pre-colonial Administration');k('3-01',2,7,'Colonial Administration')
a('3-02',2,8,['Colonial Administration'],{'presentation':[("Let students explain from last term's knowledge.",'Let students explain from what they learnt about the emirate, Oyo and the Igbo village.')]})
k('3-03',2,9,'Nationalism')
a('3-04',2,10,['Nationalism'],{'presentation':[('The parties themselves are a topic of SS 3; here we look at the movement as a whole.','The parties themselves are a topic of next term; here we look at the movement as a whole.')]})
k('3-05',2,11,CD)
a('3-06',3,1,[CD],{'presentation':[('(more in SS 3)','(more later this term)')]})
k('3-09',3,3,'1999 Nigerian Constitution')
a('3-10',3,4,['1999 Nigerian Constitution'],{'conclusion':[('End the year with one sentence: "We have learnt how Nigeria was given its constitution; now it is ours to use and improve."','End with a question for the coming weeks: "If power moves to the states, must the money move too?"')]})
K=Y.key+'-';O=B+'-'
also(K+'2-01',O+'2-02',1,2);also(K+'2-02',O+'2-04',1,2);also(K+'2-04',O+'2-07',1,2)
also(K+'2-06',O+'2-10',1,2);also(K+'2-06',O+'2-10',2,3);also(K+'3-02',O+'3-08',1,2)
sys.path.insert(0,'/work/ln/tmp');from edrev import review;review(Y,H+'review.txt')   # corrections of the editor
Y.save()
exec(open(H+'figs.py',encoding='utf-8').read())
