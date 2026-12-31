"""load(file) -> {'1-02':(covers,note,care)}: reads the plain text files new.txt of the four cultural and creative arts sets 2025"""
import re
K={'O':'objectives','M':'materials','P':'previous_knowledge','I':'introduction','S':'presentation','E':'evaluation','C':'conclusion','A':'assignment','CARE':'care'}
def load(f):
    r={}
    for b in re.split(r'^@@ ',open(f,encoding='utf-8').read(),flags=re.M)[1:]:
        h,t=b.split('\n',1);i,cov,top,sub,mi=[x.strip() for x in h.split(' | ')]
        n={'topic':top,'subtopic':sub,'minutes':int(mi)}
        p=re.split(r'^(O|M|P|I|S|E|C|A|CARE):[ \n]',t,flags=re.M)
        for k,v in zip(p[1::2],p[2::2]):
            assert K[k] not in n,(i,k);n[K[k]]=v.strip()
        n['objectives']='By the end of the lesson, pupils should be able to:\n'+n['objectives']
        care=n.pop('care',None);assert i not in r,i
        r[i]=([c.strip() for c in cov.split(' + ')],n,care)
        w=len(n['presentation'].split());assert 280<=w<=600,(i,'words',w)
    return r
