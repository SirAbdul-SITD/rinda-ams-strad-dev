import sys;sys.path.insert(0,'/work/ln')
from y25 import Year
K=['topic','subtopic','minutes','objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']
def parse(txt):
    """@key value blocks -> dict"""
    d={};k=None
    for l in txt.strip('\n').split('\n'):
        if l.startswith('@'):
            k,_,r=l[1:].partition(' ');assert k in K,k;d[k]=[r] if r else []
        else:d[k].append(l)
    d={k:'\n'.join(v).strip() for k,v in d.items()};d['minutes']=int(d['minutes'])
    o=[x.strip() for x in d['objectives'].split('\n')]
    d['objectives']='By the end of the lesson, students should be able to:\n'+'\n'.join(f'{i}. {x}' for i,x in enumerate(o,1))
    assert set(d)==set(K),set(K)-set(d)
    return d
