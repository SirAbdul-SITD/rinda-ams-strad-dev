import sys,json;sys.path.insert(0,'/work/ln')
from y25 import Year,old
from fig import *
K='j1-business-studies-';Q='j2-business-studies-';J='j3-business-studies-'
Y=Year('j2-business-studies')
O=[o['topic'] for o in json.load(open('/work/newcur/cmp/j2-business-studies.json'))['official']]
(NEED,RIGHT,SHOP,TRADE,MARK,CMS,DIST,FIN,BANK,DEPO,CSR,GREEN,PMIX,ECOM,CORR,DOCS,DATA,INFO,LED,PETTY,CASH,PTAX,EVA,PLAN)=O
def G(*l):return 'By the end of the lesson, students should be able to:\n'+'\n'.join(f'{i}. {t}' for i,t in enumerate(l,1))
def N(topic,sub,m,obj,mat,prev,intro,pres,ev,con,ass):
    return dict(topic=topic,subtopic=sub,minutes=m,objectives=obj,materials=mat,previous_knowledge=prev,introduction=intro.strip(),presentation=pres.strip(),evaluation=ev.strip(),conclusion=con,assignment=ass.strip())
