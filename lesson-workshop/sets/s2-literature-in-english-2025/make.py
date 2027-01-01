# makes out/s2-literature-in-english-2025.json: kept and adapted here, new lessons in t1, t2, t3.txt, figures in figs.py
import sys,json;B='s2-literature-in-english';H=f'/work/ln/tmp/{B}-2025/';sys.path[:0]=['/work/ln',H]
from y25 import Year
from lib25 import load
Y=Year(B);OFF=[o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']];Y.official(OFF)
def o(w):
    L=[x for x in OFF if w in x];assert len(L)==1,(w,L);return L[0]
PH,DT,QA,MS=map(o,('Purple','Trespass','Amina','Seasons'))
k=lambda i,t,w,*c:Y.keep('s2-literature-in-english-'+i,t,w,list(c))
a=lambda i,t,w,c,ch,**q:Y.adapt(i.replace('s1:','s1-literature-in-english-').replace('s2:','s2-literature-in-english-'),t,w,c,ch,**q)
k('1-01',1,1,PH);k('1-03',1,2,PH);k('1-07',1,4,PH);k('1-05',1,7,DT);a('s2:1-10',1,11,[PH,DT],{'previous_knowledge':[('have collected characters, motifs and style','have collected notes on characters, motifs and places')]})
k('2-01',2,1,QA,MS);k('2-03',2,4,QA)
a('s2:2-08',2,7,[QA],{'previous_knowledge':[('in the note of week 3','in the note of week 4')]})
a('s2:2-10',2,11,[QA,MS],{'previous_knowledge':[('from weeks 1 and 3','from weeks 1 and 4')]})
a('s1:3-07',3,1,[o('Introduction to Oral')],{'previous_knowledge':[('In the first term students learnt','In SS 1 students learnt')]})
Y.keep('s1-literature-in-english-3-08',3,2,[o('Types of')]);Y.keep('s1-literature-in-english-3-09',3,3,[o('Types of')])
a('s2:3-08',3,4,[o('Performance')],{'previous_knowledge':[('In SS 1 students learnt the forms','In the last three weeks students learnt the forms')]})
a('s2:3-07',3,11,[o('Wordsworth'),o('Byron'),o('Frost')],{'previous_knowledge':[('Students compared two stories in the first term (point by point, linking words) and know forms, line breaks and tone.','Students have studied six set poems one by one and know forms, line breaks and tone.')],'assignment':[('3. Compare two poems of your set list under the five points in a table.','3. Compare the poem of Wordsworth with one other set poem of this term under the five points in a table.')]})
for n in '123':load(Y,H+f't{n}.txt')
# 2-02: the cook is renamed, so that nobody mixes her up with Queen Amina
import copy
from y25 import old,P as PARTS
n,f,_=old(B+'-2-06');i=a('s2:2-06',2,2,[QA,MS],{p:n[p].replace('Amina','Halima') for p in PARTS if 'Amina' in n[p]})
Y.n[i]['figures']=[{q:v.replace('Amina','Halima') if isinstance(v,str) else v for q,v in g.items()} for g in copy.deepcopy(n['figures'])]
for g in n['figures']:
    q=f"{i}-{g['n']}";assert 'Amina' in Y.f[q];Y.f[q]=Y.f[q].replace('Amina','Halima')
Y.save()
exec(open(H+'figs.py',encoding='utf-8').read())
